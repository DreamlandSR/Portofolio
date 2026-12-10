#!/usr/bin/env bash
# Provisioning VM Portofolio (Ubuntu 24.04, ARM64/AMD64). Aman dijalankan ulang.
#
# Pemakaian (dari checkout repo di VM, sebagai root):
#   sudo bash deploy/scripts/provision.sh --domain contoh.id --email admin@contoh.id \
#        --repo git@github.com:PEMILIK/Portofolio.git
#
# Opsi:
#   --domain D       domain produksi (staging = staging.D)                      [wajib]
#   --email E        email untuk Let's Encrypt                                    [wajib kecuali --skip-tls]
#   --repo URL       URL git repo (SSH bila privat; deploy key di /etc/portofolio/deploy_key)
#   --skip-tls       lewati certbot (uji di container / DNS belum siap)
#   --skip-firewall  lewati pengaturan firewall (uji di container)
#
# Yang TIDAK dikerjakan script ini (lihat docs/OPERASIONAL.md): membuat VM & Security List di
# Oracle Cloud, DNS, isi RESEND_API_KEY/ADMIN_NOTIFY_EMAIL, konfigurasi rclone, pemantau uptime.
set -Eeuo pipefail
# File rahasia diberi mode eksplisit (0600/0640); keyring apt harus terbaca user _apt.
umask 022

DOMAIN=""
EMAIL=""
REPO_URL=""
SKIP_TLS=0
SKIP_FIREWALL=0
PHP_VERSION=8.4
NODE_MAJOR=22
LINGKUNGAN=(production staging)

AKAR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"   # folder deploy/

log() { printf '\n==> %s\n' "$*"; }
gagal() { printf 'GAGAL: %s\n' "$*" >&2; exit 1; }

while [[ $# -gt 0 ]]; do
    case "$1" in
        --domain) DOMAIN="${2:-}"; shift 2 ;;
        --email) EMAIL="${2:-}"; shift 2 ;;
        --repo) REPO_URL="${2:-}"; shift 2 ;;
        --skip-tls) SKIP_TLS=1; shift ;;
        --skip-firewall) SKIP_FIREWALL=1; shift ;;
        -h|--help) sed -n '2,20p' "$0"; exit 0 ;;
        *) gagal "opsi tidak dikenal: $1" ;;
    esac
done

[[ $EUID -eq 0 ]] || gagal "jalankan sebagai root (sudo)."
[[ "$DOMAIN" =~ ^[a-z0-9]([a-z0-9.-]*[a-z0-9])?\.[a-z]{2,}$ ]] || gagal "--domain tidak valid: '$DOMAIN'"
[[ $SKIP_TLS -eq 1 || -n "$EMAIL" ]] || gagal "--email wajib untuk Let's Encrypt (atau pakai --skip-tls)."
# shellcheck source=/dev/null
. /etc/os-release
[[ "${ID:-}" == "ubuntu" && "${VERSION_ID:-}" == "24.04" ]] || gagal "hanya untuk Ubuntu 24.04 (terdeteksi ${PRETTY_NAME:-?})."

export DEBIAN_FRONTEND=noninteractive

acak() { openssl rand -hex "${1:-24}"; }

# apt-get install dengan retry: mirror kadang sedang diperbarui (404 sesaat).
pasang() {
    local i
    for i in 1 2 3; do
        if apt-get install -y -q --no-install-recommends -o Acquire::Retries=3 "$@"; then return 0; fi
        echo "apt-get install gagal (percobaan $i); memperbarui indeks lalu mencoba lagi..."
        sleep 10
        apt-get update -q
    done
    gagal "gagal memasang paket: $*"
}

# ---------------------------------------------------------------------------
log "Paket sistem"
# Run sebelumnya yang gagal bisa meninggalkan keyring yang tak terbaca _apt.
[[ -f /etc/apt/keyrings/nodesource.gpg ]] && chmod 0644 /etc/apt/keyrings/nodesource.gpg
apt-get update -q
pasang ca-certificates curl gnupg git unzip software-properties-common \
    build-essential pkg-config cmake openssl apache2-utils cron unattended-upgrades rclone

if ! grep -rqs "ondrej/php" /etc/apt/sources.list.d/; then
    add-apt-repository -y ppa:ondrej/php
fi
if [[ ! -s /etc/apt/keyrings/nodesource.gpg ]]; then
    install -d -m 0755 /etc/apt/keyrings
    curl -fsSL https://deb.nodesource.com/gpgkey/nodesource-repo.gpg.key \
        | gpg --dearmor --yes -o /etc/apt/keyrings/nodesource.gpg
fi
echo "deb [signed-by=/etc/apt/keyrings/nodesource.gpg] https://deb.nodesource.com/node_${NODE_MAJOR}.x nodistro main" \
    > /etc/apt/sources.list.d/nodesource.list
# apt memverifikasi tanda tangan sebagai user _apt: keyring harus bisa dibaca semua.
chmod 0644 /etc/apt/keyrings/nodesource.gpg /etc/apt/sources.list.d/nodesource.list
apt-get update -q
pasang nginx mysql-server nodejs \
    "php${PHP_VERSION}-fpm" "php${PHP_VERSION}-cli" "php${PHP_VERSION}-mysql" "php${PHP_VERSION}-mbstring" \
    "php${PHP_VERSION}-xml" "php${PHP_VERSION}-curl" "php${PHP_VERSION}-zip" "php${PHP_VERSION}-intl" \
    "php${PHP_VERSION}-opcache" "php${PHP_VERSION}-readline"
if [[ $SKIP_TLS -eq 0 ]]; then
    pasang certbot
fi

# Pembaruan keamanan otomatis.
dpkg-reconfigure -f noninteractive unattended-upgrades >/dev/null

log "Composer"
if ! command -v composer >/dev/null; then
    tmp="$(mktemp -d)"
    curl -fsSL https://getcomposer.org/installer -o "$tmp/installer.php"
    harapan="$(curl -fsSL https://composer.github.io/installer.sig)"
    [[ "$(openssl dgst -sha384 -r "$tmp/installer.php" | cut -d' ' -f1)" == "$harapan" ]] || gagal "checksum installer Composer tidak cocok."
    php "$tmp/installer.php" --quiet --install-dir=/usr/local/bin --filename=composer
    rm -rf "$tmp"
fi

log "Rust (rustup, sistem: /opt/rustup + /opt/cargo)"
export RUSTUP_HOME=/opt/rustup CARGO_HOME=/opt/cargo
if [[ ! -x /opt/cargo/bin/cargo ]]; then
    curl -fsSL https://sh.rustup.rs -o /tmp/rustup-init.sh
    sh /tmp/rustup-init.sh -y --no-modify-path --profile minimal --default-toolchain stable \
        --component rustfmt --component clippy
    rm -f /tmp/rustup-init.sh
else
    /opt/cargo/bin/rustup update stable --no-self-update
fi
# rust-toolchain.toml proyek meminta komponen ini; user aplikasi tidak bisa memasangnya sendiri.
/opt/cargo/bin/rustup component add --toolchain stable rustfmt clippy
chmod -R a+rX /opt/rustup /opt/cargo

# ---------------------------------------------------------------------------
log "User & direktori"
id deploy >/dev/null 2>&1 || useradd --create-home --shell /bin/bash deploy
install -d -m 0700 -o deploy -g deploy /home/deploy/.ssh
touch /home/deploy/.ssh/authorized_keys
chown deploy:deploy /home/deploy/.ssh/authorized_keys
chmod 0600 /home/deploy/.ssh/authorized_keys

install -d -m 0755 /srv/portofolio
install -d -m 0750 /etc/portofolio
for env in "${LINGKUNGAN[@]}"; do
    user="portofolio-$env"
    base="/srv/portofolio/$env"
    id "$user" >/dev/null 2>&1 || useradd --system --home-dir "$base" --shell /usr/sbin/nologin --user-group "$user"
    # Nginx (www-data) perlu membaca public/ & media; user lain tidak.
    usermod -aG "$user" www-data
    install -d -m 0750 -o "$user" -g "$user" "$base" "$base/releases" "$base/shared" "$base/shared/cargo-target" "$base/shared/.cache"
    for d in storage storage/app storage/app/public storage/app/public/media storage/app/private \
             storage/framework storage/framework/cache storage/framework/cache/data \
             storage/framework/sessions storage/framework/views storage/logs; do
        install -d -m 0750 -o "$user" -g "$user" "$base/shared/$d"
    done
done
# Repo bare bersama (dibaca hanya oleh root saat deploy).
install -d -m 0700 /srv/portofolio/repo.git
if [[ ! -f /srv/portofolio/repo.git/HEAD ]]; then
    git init --bare -q /srv/portofolio/repo.git
fi
if [[ -n "$REPO_URL" ]]; then
    printf 'REPO_URL=%q\nDOMAIN=%q\n' "$REPO_URL" "$DOMAIN" > /etc/portofolio/deploy.conf
elif [[ ! -f /etc/portofolio/deploy.conf ]]; then
    printf 'REPO_URL=\nDOMAIN=%q\n' "$DOMAIN" > /etc/portofolio/deploy.conf
    echo "PERINGATAN: --repo belum diberikan; isi REPO_URL di /etc/portofolio/deploy.conf sebelum deploy."
fi
chmod 0600 /etc/portofolio/deploy.conf

# ---------------------------------------------------------------------------
log "MySQL: database & user per layanan per lingkungan (hak minimum)"
cat > /etc/mysql/mysql.conf.d/99-portofolio.cnf <<'CNF'
[mysqld]
bind-address = 127.0.0.1
mysqlx = OFF
local_infile = OFF
character-set-server = utf8mb4
collation-server = utf8mb4_0900_ai_ci
CNF
systemctl enable --now mysql
systemctl restart mysql

# Membuat DB + user bila belum ada; mencetak password baru (kosong bila user sudah ada).
buat_db() {
    local db="$1" user="$2" pass=""
    if [[ -z "$(mysql -N -e "SELECT 1 FROM mysql.user WHERE user='${user}' AND host='localhost'")" ]]; then
        pass="$(acak 24)"
        mysql -e "CREATE USER '${user}'@'localhost' IDENTIFIED BY '${pass}';"
    fi
    mysql -e "CREATE DATABASE IF NOT EXISTS \`${db}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;"
    # Hanya pada DB miliknya; cukup untuk aplikasi + migrasi, tanpa GRANT/FILE/SUPER.
    mysql -e "GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES, CREATE TEMPORARY TABLES, LOCK TABLES ON \`${db}\`.* TO '${user}'@'localhost';"
    printf '%s' "$pass"
}

# Isi KEY=nilai di file env (ganti baris yang ada).
set_env() {
    local file="$1" key="$2" val="$3"
    if grep -q "^${key}=" "$file"; then
        local esc
        esc="$(printf '%s' "$val" | sed 's/[&|\\]/\\&/g')"
        sed -i "s|^${key}=.*|${key}=${esc}|" "$file"
    else
        printf '%s=%s\n' "$key" "$val" >> "$file"
    fi
}

for env in "${LINGKUNGAN[@]}"; do
    user="portofolio-$env"
    base="/srv/portofolio/$env"
    akhiran=""; port=8090; host="$DOMAIN"; situs="${DOMAIN},www.${DOMAIN}"
    if [[ "$env" == "staging" ]]; then
        akhiran="_staging"; port=8091; host="staging.$DOMAIN"; situs="staging.${DOMAIN}"
    fi

    pw_web="$(buat_db "portofolio_web${akhiran}" "portofolio_web${akhiran}")"
    pw_svc="$(buat_db "portofolio_service${akhiran}" "portofolio_service${akhiran}")"

    web_env="$base/shared/web.env"
    svc_env="$base/shared/service.env"
    if [[ ! -f "$web_env" ]]; then
        [[ -n "$pw_web" && -n "$pw_svc" ]] || gagal "user DB $env sudah ada tetapi web.env hilang: pulihkan dari backup atau reset password user DB secara manual."
        token="$(acak 32)"
        install -m 0640 -o root -g "$user" "$AKAR/env/web.env.example" "$web_env"
        install -m 0640 -o root -g "$user" "$AKAR/env/service.env.example" "$svc_env"

        set_env "$web_env" APP_ENV "$env"
        set_env "$web_env" APP_KEY "base64:$(openssl rand -base64 32)"
        set_env "$web_env" APP_URL "https://$host"
        set_env "$web_env" DB_DATABASE "portofolio_web${akhiran}"
        set_env "$web_env" DB_USERNAME "portofolio_web${akhiran}"
        set_env "$web_env" DB_PASSWORD "$pw_web"
        set_env "$web_env" SERVICE_URL "http://127.0.0.1:${port}"
        set_env "$web_env" SERVICE_TOKEN "$token"
        set_env "$web_env" MAIL_FROM_ADDRESS "\"noreply@${DOMAIN}\""
        if [[ "$env" == "staging" ]]; then
            set_env "$web_env" MAIL_MAILER log
        fi

        set_env "$svc_env" SERVICE_ADDR "127.0.0.1:${port}"
        set_env "$svc_env" DATABASE_URL "mysql://portofolio_service${akhiran}:${pw_svc}@127.0.0.1:3306/portofolio_service${akhiran}"
        set_env "$svc_env" SERVICE_TOKEN "$token"
        set_env "$svc_env" SITE_HOSTS "$situs"
        echo "web.env & service.env $env dibuat (rahasia acak; tidak dicetak)."
    fi
done

# User backup: hanya baca + kunci untuk mysqldump.
if [[ -z "$(mysql -N -e "SELECT 1 FROM mysql.user WHERE user='portofolio_backup' AND host='localhost'")" ]]; then
    pw_backup="$(acak 24)"
    mysql -e "CREATE USER 'portofolio_backup'@'localhost' IDENTIFIED BY '${pw_backup}';"
    printf '[client]\nuser=portofolio_backup\npassword=%s\n' "$pw_backup" > /root/.my-portofolio-backup.cnf
    chmod 0600 /root/.my-portofolio-backup.cnf
fi
for db in portofolio_web portofolio_service portofolio_web_staging portofolio_service_staging; do
    mysql -e "GRANT SELECT, LOCK TABLES, SHOW VIEW, TRIGGER ON \`${db}\`.* TO 'portofolio_backup'@'localhost';"
done

# ---------------------------------------------------------------------------
log "PHP ${PHP_VERSION}"
for sapi in fpm cli; do
    install -m 0644 "$AKAR/php/99-portofolio.ini" "/etc/php/${PHP_VERSION}/${sapi}/conf.d/99-portofolio.ini"
done
# Opcache CLI tetap mati; validate_timestamps=0 hanya relevan untuk FPM.
rm -f "/etc/php/${PHP_VERSION}/fpm/pool.d/www.conf"
for env in "${LINGKUNGAN[@]}"; do
    anak=8; [[ "$env" == "staging" ]] && anak=3
    sed -e "s/__ENV__/${env}/g" -e "s/__MAX_CHILDREN__/${anak}/g" "$AKAR/php/pool-template.conf" \
        > "/etc/php/${PHP_VERSION}/fpm/pool.d/portofolio-${env}.conf"
done
"php-fpm${PHP_VERSION}" -t
systemctl enable --now "php${PHP_VERSION}-fpm"
systemctl restart "php${PHP_VERSION}-fpm"

# ---------------------------------------------------------------------------
log "Nginx"
install -m 0644 "$AKAR/nginx/snippets/portofolio-umum.conf" /etc/nginx/snippets/portofolio-umum.conf
install -m 0644 "$AKAR/nginx/snippets/portofolio-tls.conf" /etc/nginx/snippets/portofolio-tls.conf
install -d -m 0755 /var/www/acme
rm -f /etc/nginx/sites-enabled/default

# Basic Auth staging: dibuat sekali, kredensial disimpan untuk root & dicetak sekali.
if [[ ! -f /etc/nginx/portofolio-staging.htpasswd ]]; then
    pw_staging="$(acak 12)"
    htpasswd -bcB /etc/nginx/portofolio-staging.htpasswd staging "$pw_staging" 2>/dev/null
    printf 'staging:%s\n' "$pw_staging" > /root/portofolio-staging-basic-auth.txt
    chmod 0600 /root/portofolio-staging-basic-auth.txt
    echo "Basic Auth staging dibuat: lihat /root/portofolio-staging-basic-auth.txt"
fi
chown root:www-data /etc/nginx/portofolio-staging.htpasswd
chmod 0640 /etc/nginx/portofolio-staging.htpasswd

pasang_vhost() {
    local env="$1"
    sed "s/__DOMAIN__/${DOMAIN}/g" "$AKAR/nginx/portofolio-${env}.conf" > "/etc/nginx/sites-available/portofolio-${env}.conf"
    ln -sfn "/etc/nginx/sites-available/portofolio-${env}.conf" "/etc/nginx/sites-enabled/portofolio-${env}.conf"
}

if [[ $SKIP_TLS -eq 0 ]]; then
    # Tahap 1: vhost HTTP-only sementara untuk tantangan ACME.
    cat > /etc/nginx/sites-enabled/portofolio-acme.conf <<ACME
server {
    listen 80;
    listen [::]:80;
    server_name ${DOMAIN} www.${DOMAIN} staging.${DOMAIN};
    location ^~ /.well-known/acme-challenge/ { root /var/www/acme; }
    location / { return 404; }
}
ACME
    rm -f /etc/nginx/sites-enabled/portofolio-production.conf /etc/nginx/sites-enabled/portofolio-staging.conf
    nginx -t
    systemctl enable --now nginx
    systemctl reload nginx

    certbot certonly --webroot -w /var/www/acme --non-interactive --agree-tos -m "$EMAIL" \
        --keep-until-expiring -d "$DOMAIN" -d "www.$DOMAIN"
    certbot certonly --webroot -w /var/www/acme --non-interactive --agree-tos -m "$EMAIL" \
        --keep-until-expiring -d "staging.$DOMAIN"
    install -d -m 0755 /etc/letsencrypt/renewal-hooks/deploy
    printf '#!/bin/sh\nsystemctl reload nginx\n' > /etc/letsencrypt/renewal-hooks/deploy/reload-nginx.sh
    chmod 0755 /etc/letsencrypt/renewal-hooks/deploy/reload-nginx.sh
    rm -f /etc/nginx/sites-enabled/portofolio-acme.conf
fi

pasang_vhost production
pasang_vhost staging
if [[ $SKIP_TLS -eq 0 ]]; then
    nginx -t
    systemctl reload nginx
else
    echo "TLS dilewati: vhost terpasang tetapi Nginx tidak di-reload (sertifikat belum ada)."
fi

# ---------------------------------------------------------------------------
log "Script operasional, systemd, cron, sudoers"
install -m 0750 "$AKAR/scripts/deploy.sh" /usr/local/sbin/portofolio-deploy
install -m 0750 "$AKAR/scripts/rollback.sh" /usr/local/sbin/portofolio-rollback
install -m 0750 "$AKAR/scripts/backup.sh" /usr/local/sbin/portofolio-backup
install -m 0750 "$AKAR/scripts/restore.sh" /usr/local/sbin/portofolio-restore
install -m 0750 "$AKAR/scripts/impor-konten.sh" /usr/local/sbin/portofolio-impor-konten
install -m 0640 "$AKAR/scripts/lib.sh" /usr/local/sbin/portofolio-lib.sh
install -d -m 0755 /usr/local/share/portofolio
install -m 0644 "$AKAR/konten-tabel.txt" /usr/local/share/portofolio/konten-tabel.txt

install -m 0644 "$AKAR/systemd/portofolio-service@.service" /etc/systemd/system/
install -m 0644 "$AKAR/systemd/portofolio-queue@.service" /etc/systemd/system/
systemctl daemon-reload
for env in "${LINGKUNGAN[@]}"; do
    # Dinyalakan oleh deploy pertama (butuh rilis di current/).
    systemctl enable "portofolio-service@${env}" "portofolio-queue@${env}" >/dev/null
done

install -m 0644 "$AKAR/cron/portofolio" /etc/cron.d/portofolio
install -d -m 0700 /var/backups/portofolio

# Akun deploy (GitHub Actions) hanya boleh menjalankan deploy & rollback.
cat > /etc/sudoers.d/portofolio-deploy <<'SUDO'
deploy ALL=(root) NOPASSWD: /usr/local/sbin/portofolio-deploy, /usr/local/sbin/portofolio-rollback
SUDO
chmod 0440 /etc/sudoers.d/portofolio-deploy
visudo -cf /etc/sudoers.d/portofolio-deploy >/dev/null

# ---------------------------------------------------------------------------
if [[ $SKIP_FIREWALL -eq 0 ]]; then
    log "Firewall: hanya 22, 80, 443"
    if [[ -f /etc/iptables/rules.v4 ]] && command -v netfilter-persistent >/dev/null; then
        # Image Ubuntu Oracle Cloud memakai iptables + REJECT bawaan; ufw bertabrakan dengannya.
        for port in 80 443; do
            # Sisipkan sebelum aturan REJECT pertama (bawaan image), bukan di posisi tetap.
            pos="$(iptables -L INPUT --line-numbers -n | awk '$2 == "REJECT" {print $1; exit}')"
            iptables -C INPUT -p tcp -m state --state NEW --dport "$port" -j ACCEPT 2>/dev/null \
                || iptables -I INPUT "${pos:-1}" -p tcp -m state --state NEW --dport "$port" -j ACCEPT
            ip6tables -C INPUT -p tcp -m state --state NEW --dport "$port" -j ACCEPT 2>/dev/null \
                || ip6tables -I INPUT -p tcp -m state --state NEW --dport "$port" -j ACCEPT 2>/dev/null || true
        done
        netfilter-persistent save >/dev/null
    else
        pasang ufw
        ufw default deny incoming
        ufw default allow outgoing
        ufw allow 22/tcp
        ufw allow 80/tcp
        ufw allow 443/tcp
        ufw --force enable
    fi
    echo "Ingat: buka juga 80/443 di Security List/NSG Oracle Cloud. 8090/8091/3306 hanya loopback."
fi

log "Selesai"
cat <<SELESAI
Langkah berikutnya (docs/OPERASIONAL.md):
  1. Tambah public key GitHub Actions ke /home/deploy/.ssh/authorized_keys.
  2. Bila repo privat: simpan deploy key read-only di /etc/portofolio/deploy_key (chmod 600).
  3. Isi RESEND_API_KEY & ADMIN_NOTIFY_EMAIL di /srv/portofolio/production/shared/web.env.
  4. Deploy pertama: sudo portofolio-deploy staging main ; lalu buat admin: php artisan admin:create.
  5. Konfigurasi rclone remote 'portofolio-backup' (Object Storage) & pemantau uptime.
SELESAI
