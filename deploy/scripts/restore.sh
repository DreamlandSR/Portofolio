#!/usr/bin/env bash
# Pulihkan backup: sudo portofolio-restore <production|staging> <direktori-backup> --ya
#
# Contoh: sudo portofolio-restore staging /var/backups/portofolio/staging/20261210-023000 --ya
# Backup dari remote: rclone copy portofolio-backup:production/<waktu> /var/backups/portofolio/restore/<waktu>
#
# Alur: verifikasi SHA256SUMS -> mode pemeliharaan -> hentikan service & queue -> impor DB
# (dump memuat DROP TABLE) -> ganti storage/app (yang lama disimpan sebagai app.sebelum-restore-*)
# -> nyalakan -> keluar dari pemeliharaan -> cek kesehatan.
#
# UU PDP: JANGAN memulihkan backup produksi (berisi data pribadi) ke staging. Uji restore di
# staging memakai backup staging sendiri (lihat docs/OPERASIONAL.md §Uji restore).
set -Eeuo pipefail
umask 027
# shellcheck source-path=SCRIPTDIR source=lib.sh
. "$(dirname "$(readlink -f "$0")")/portofolio-lib.sh" 2>/dev/null || . "$(dirname "$0")/lib.sh"

[[ $EUID -eq 0 ]] || gagal "jalankan sebagai root."
pilih_lingkungan "${1:-}"
SUMBER="${2:-}"
[[ "${3:-}" == "--ya" ]] || gagal "restore MENIMPA database & berkas $ENV. Tambahkan --ya untuk melanjutkan."
[[ -d "$SUMBER" && -f "$SUMBER/SHA256SUMS" ]] || gagal "direktori backup tidak valid: '$SUMBER'"
kunci

akhiran=""; [[ "$ENV" == "staging" ]] && akhiran="_staging"
DB_WEB="portofolio_web${akhiran}"
DB_SVC="portofolio_service${akhiran}"
for f in "$DB_WEB.sql.gz" "$DB_SVC.sql.gz" storage-app.tar.gz; do
    [[ -f "$SUMBER/$f" ]] || gagal "$f tidak ada di $SUMBER (backup lingkungan lain?)."
done

log "Verifikasi checksum"
( cd "$SUMBER" && sha256sum --quiet -c SHA256SUMS ) || gagal "checksum tidak cocok."

artisan() { sebagai_app "$PHP_BIN" "$BASE/current/web/artisan" "$@"; }

pulihkan_layanan() {
    systemctl start "portofolio-service@$ENV" "portofolio-queue@$ENV" || true
    artisan up --quiet || true
}
trap 'log "Restore gagal di tengah jalan; layanan dinyalakan kembali — periksa data!"; pulihkan_layanan' ERR

log "Mode pemeliharaan & hentikan service/queue"
artisan down --retry=60 --quiet
systemctl stop "portofolio-queue@$ENV" "portofolio-service@$ENV"

for db in "$DB_WEB" "$DB_SVC"; do
    log "Impor $db"
    # Dump dibuat dengan --databases (memuat CREATE DATABASE/USE); root via socket.
    gunzip -c "$SUMBER/$db.sql.gz" | mysql
done

log "Ganti storage/app"
lama="$SHARED/storage/app.sebelum-restore-$(date -u +%Y%m%d%H%M%S)"
mv "$SHARED/storage/app" "$lama"
tar -C "$SHARED/storage" -xzf "$SUMBER/storage-app.tar.gz"
chown -R "$APP_USER:$APP_USER" "$SHARED/storage/app"

trap - ERR
systemctl start "portofolio-service@$ENV" "portofolio-queue@$ENV"
artisan up --quiet
cek_kesehatan || gagal "layanan tidak sehat setelah restore."
log "Restore $ENV selesai. storage/app lama: $lama (hapus manual setelah dicek)."
