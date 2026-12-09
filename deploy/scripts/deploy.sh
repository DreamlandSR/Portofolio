#!/usr/bin/env bash
# Deploy satu rilis: sudo portofolio-deploy <production|staging> <git-ref>
#
# Alur: ambil kode -> build di direktori rilis baru (web: composer + vite; service: cargo)
# -> migrasi DB web -> cache Laravel -> pindah symlink current (atomik) -> restart
# -> cek kesehatan. Gagal SEBELUM pindah: rilis aktif tidak tersentuh. Gagal SESUDAH pindah:
# otomatis kembali ke rilis sebelumnya (migrasi DB tidak di-rollback otomatis, lihat OPERASIONAL.md).
set -Eeuo pipefail
umask 027
# shellcheck source-path=SCRIPTDIR source=lib.sh
. "$(dirname "$(readlink -f "$0")")/portofolio-lib.sh" 2>/dev/null || . "$(dirname "$0")/lib.sh"

[[ $EUID -eq 0 ]] || gagal "jalankan dengan sudo."
pilih_lingkungan "${1:-}"
REF="${2:-}"
[[ "$REF" =~ ^[A-Za-z0-9._/-]{1,100}$ ]] || gagal "ref git tidak valid: '$REF'"
kunci

REPO=/srv/portofolio/repo.git
[[ -n "${REPO_URL:-}" ]] || gagal "REPO_URL kosong di /etc/portofolio/deploy.conf."

log "Mengambil $REF dari repo"
export GIT_SSH_COMMAND="ssh -i /etc/portofolio/deploy_key -o IdentitiesOnly=yes -o StrictHostKeyChecking=accept-new"
git -C "$REPO" fetch --quiet --prune --tags "$REPO_URL" "+refs/heads/*:refs/heads/*"
SHA="$(git -C "$REPO" rev-parse --verify "${REF}^{commit}")"
RILIS="$BASE/releases/$(date -u +%Y%m%d%H%M%S)-${SHA:0:7}"
SEBELUM="$(rilis_aktif)"
log "Rilis $RILIS (commit $SHA)"

bersihkan_gagal() {
    log "Build gagal; rilis aktif tetap: ${SEBELUM:-(belum ada)}"
    rm -rf "$RILIS"
}
trap bersihkan_gagal ERR

install -d -m 0750 -o "$APP_USER" -g "$APP_USER" "$RILIS"
# --no-same-permissions: umask 027 berlaku (file 640, dir 750); www-data (grup) hanya bisa membaca.
git -C "$REPO" archive "$SHA" | tar -x --no-same-owner --no-same-permissions -C "$RILIS"
printf '%s\n' "$SHA" > "$RILIS/REVISION"
chown -R "$APP_USER:$APP_USER" "$RILIS"

# Berkas bersama antar-rilis: .env & storage.
rm -rf "$RILIS/web/storage"
ln -s "$SHARED/storage" "$RILIS/web/storage"
ln -s "$SHARED/web.env" "$RILIS/web/.env"

log "web: composer"
sebagai_app composer install --working-dir="$RILIS/web" --no-dev --optimize-autoloader \
    --classmap-authoritative --no-interaction --no-progress --quiet
log "web: npm ci + vite build"
sebagai_app sh -c "cd '$RILIS/web' && npm ci --no-audit --no-fund --loglevel=error && npm run build --silent"
rm -rf "$RILIS/web/node_modules"

log "service: cargo build --release"
sebagai_app sh -c "cd '$RILIS/service' && SQLX_OFFLINE=true CARGO_TARGET_DIR='$SHARED/cargo-target' cargo build --release --locked --quiet"
install -d -m 0750 -o "$APP_USER" -g "$APP_USER" "$RILIS/bin"
install -m 0750 -o "$APP_USER" -g "$APP_USER" "$SHARED/cargo-target/release/service" "$RILIS/bin/service"

log "web: migrasi & cache"
artisan() { sebagai_app "$PHP_BIN" "$RILIS/web/artisan" "$@"; }
# Tautan absolut ke rilis ini (--relative butuh symfony/filesystem); storage/ menunjuk ke shared.
artisan storage:link --force --quiet
artisan migrate --force --no-interaction
artisan optimize --quiet

trap - ERR
log "Pindah ke rilis baru"
pindah_ke "$RILIS"
mulai_ulang

if ! cek_kesehatan; then
    if [[ -n "$SEBELUM" && -d "$SEBELUM" ]]; then
        log "Cek kesehatan gagal: kembali ke $SEBELUM"
        pindah_ke "$SEBELUM"
        mulai_ulang
        cek_kesehatan || log "PERINGATAN: rilis sebelumnya juga tidak sehat — periksa manual."
    fi
    gagal "deploy $SHA ke $ENV gagal cek kesehatan."
fi

# Simpan $SIMPAN_RILIS rilis terbaru (termasuk yang aktif).
mapfile -t semua < <(find "$BASE/releases" -mindepth 1 -maxdepth 1 -type d | sort -r)
for lama in "${semua[@]:$SIMPAN_RILIS}"; do
    [[ "$lama" == "$(rilis_aktif)" ]] || rm -rf "$lama"
done

printf '%s %s %s %s\n' "$(date -u +%FT%TZ)" "$ENV" "$SHA" "$RILIS" >> /var/log/portofolio-deploy.log
log "Deploy $ENV selesai: $SHA"
