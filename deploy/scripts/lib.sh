# Fungsi bersama script operasional Portofolio (di-source, bukan dijalankan).
# Dipasang sebagai /usr/local/sbin/portofolio-lib.sh oleh provision.sh.
# shellcheck shell=bash

# Dipakai oleh script yang men-source file ini.
# shellcheck disable=SC2034
PHP_BIN=/usr/bin/php
PHP_FPM_UNIT=php8.4-fpm
# shellcheck disable=SC2034
SIMPAN_RILIS=5

log() { printf '[%s] %s\n' "$(date -u +%H:%M:%S)" "$*"; }
gagal() { printf '[%s] GAGAL: %s\n' "$(date -u +%H:%M:%S)" "$*" >&2; exit 1; }

# Memvalidasi argumen lingkungan & mengisi variabel global ENV, APP_USER, BASE, SHARED.
pilih_lingkungan() {
    case "${1:-}" in
        production|staging) ENV="$1" ;;
        *) gagal "lingkungan harus 'production' atau 'staging' (diberikan: '${1:-}')" ;;
    esac
    APP_USER="portofolio-$ENV"
    BASE="/srv/portofolio/$ENV"
    SHARED="$BASE/shared"
    [[ -d "$BASE/releases" ]] || gagal "$BASE belum diprovision (jalankan deploy/scripts/provision.sh)."
    # shellcheck source=/dev/null
    [[ -f /etc/portofolio/deploy.conf ]] && . /etc/portofolio/deploy.conf
    DOMAIN="${DOMAIN:-}"
    if [[ "$ENV" == "staging" ]]; then HOST="staging.$DOMAIN"; else HOST="$DOMAIN"; fi
}

# Satu proses deploy/rollback/restore per lingkungan.
kunci() {
    exec 9>"/run/lock/portofolio-$ENV.lock"
    flock -n 9 || gagal "operasi lain sedang berjalan untuk $ENV."
}

# Menjalankan perintah sebagai user aplikasi dengan HOME & cache di direktori lingkungannya.
sebagai_app() {
    runuser -u "$APP_USER" -- env -i \
        HOME="$BASE" PATH="/opt/cargo/bin:/usr/local/bin:/usr/bin:/bin" \
        RUSTUP_HOME=/opt/rustup CARGO_HOME="$SHARED/.cache/cargo" \
        npm_config_cache="$SHARED/.cache/npm" COMPOSER_HOME="$SHARED/.cache/composer" \
        LANG=C.UTF-8 "$@"
}

nilai_env() { # nilai_env <file> <KEY>
    grep -E "^$2=" "$1" | tail -n1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//'
}

# Kosong bila belum ada rilis (readlink -f tetap mencetak path untuk symlink yang tidak ada).
rilis_aktif() { if [[ -L "$BASE/current" ]]; then readlink -f "$BASE/current"; fi; }

# Mengganti symlink current secara atomik.
pindah_ke() {
    ln -sfn "$1" "$BASE/current.baru"
    mv -Tf "$BASE/current.baru" "$BASE/current"
}

mulai_ulang() {
    systemctl reload "$PHP_FPM_UNIT"
    systemctl restart "portofolio-service@$ENV"
    systemctl restart "portofolio-queue@$ENV"
}

# Cek /health service (loopback) dan beranda lewat Nginx (HTTPS, Basic Auth untuk staging).
cek_kesehatan() {
    local addr i kode auth=()
    addr="$(nilai_env "$SHARED/service.env" SERVICE_ADDR)"
    for i in $(seq 1 20); do
        if curl -fsS --max-time 3 "http://$addr/health" >/dev/null 2>&1; then break; fi
        [[ $i -eq 20 ]] && { log "service /health tidak merespons"; return 1; }
        sleep 1
    done
    log "service /health OK"

    if [[ -z "$DOMAIN" ]]; then
        log "DOMAIN kosong di /etc/portofolio/deploy.conf: cek beranda dilewati"
        return 0
    fi
    if [[ "$ENV" == "staging" && -f /root/portofolio-staging-basic-auth.txt ]]; then
        auth=(-u "$(cat /root/portofolio-staging-basic-auth.txt)")
    fi
    for i in $(seq 1 10); do
        kode="$(curl -sS -o /dev/null -w '%{http_code}' --max-time 10 "${auth[@]}" \
            --resolve "$HOST:443:127.0.0.1" "https://$HOST/" 2>/dev/null || true)"
        if [[ "$kode" == "200" ]]; then log "beranda https://$HOST/ OK"; return 0; fi
        sleep 2
    done
    log "beranda https://$HOST/ mengembalikan '$kode'"
    return 1
}
