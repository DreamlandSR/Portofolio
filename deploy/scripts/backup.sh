#!/usr/bin/env bash
# Backup harian: sudo portofolio-backup <production|staging>
#
# Isi: mysqldump kedua DB (web & service) + arsip storage/app (media, CV, dll.), dengan
# SHA256SUMS. Disimpan di /var/backups/portofolio/<env>/<waktu>/ (root, 0700), retensi 7 hari,
# lalu disalin ke remote rclone 'portofolio-backup:' bila ada (disarankan remote 'crypt'
# di atas Oracle Object Storage agar terenkripsi di sisi klien).
#
# PENTING: pesan kontak dienkripsi dengan APP_KEY. Simpan APP_KEY di pengelola kata sandi
# pemilik; tanpa itu isi pesan di backup tidak bisa dibaca. web.env sengaja TIDAK ikut di-backup.
set -Eeuo pipefail
umask 077
# shellcheck source-path=SCRIPTDIR source=lib.sh
. "$(dirname "$(readlink -f "$0")")/portofolio-lib.sh" 2>/dev/null || . "$(dirname "$0")/lib.sh"

[[ $EUID -eq 0 ]] || gagal "jalankan sebagai root."
pilih_lingkungan "${1:-}"
RETENSI_HARI="${RETENSI_HARI:-7}"
CNF=/root/.my-portofolio-backup.cnf
[[ -f "$CNF" ]] || gagal "$CNF tidak ada (dibuat oleh provision.sh)."

akhiran=""; [[ "$ENV" == "staging" ]] && akhiran="_staging"
WAKTU="$(date -u +%Y%m%d-%H%M%S)"
TUJUAN="/var/backups/portofolio/$ENV/$WAKTU"
install -d -m 0700 "$TUJUAN"
trap 'log "Backup gagal; menghapus $TUJUAN"; rm -rf "$TUJUAN"' ERR

for db in "portofolio_web${akhiran}" "portofolio_service${akhiran}"; do
    log "mysqldump $db"
    mysqldump --defaults-extra-file="$CNF" --single-transaction --quick --no-tablespaces \
        --triggers --hex-blob --set-gtid-purged=OFF --databases "$db" \
        | gzip -6 > "$TUJUAN/$db.sql.gz"
done

log "Arsip storage/app"
tar -C "$SHARED/storage" -czf "$TUJUAN/storage-app.tar.gz" app

( cd "$TUJUAN" && sha256sum -- *.gz > SHA256SUMS )
trap - ERR
log "Lokal: $TUJUAN ($(du -sh "$TUJUAN" | cut -f1))"

# Retensi lokal.
find "/var/backups/portofolio/$ENV" -mindepth 1 -maxdepth 1 -type d -mtime "+$((RETENSI_HARI - 1))" -print0 \
    | xargs -0 -r rm -rf

# Salinan luar VM.
if grep -qx 'portofolio-backup:' < <(rclone listremotes 2>/dev/null); then
    log "Menyalin ke portofolio-backup:$ENV/$WAKTU"
    rclone copy --quiet "$TUJUAN" "portofolio-backup:$ENV/$WAKTU"
    rclone delete --quiet --min-age "${RETENSI_HARI}d" "portofolio-backup:$ENV" || true
    rclone rmdirs --quiet --leave-root "portofolio-backup:$ENV" || true
else
    log "PERINGATAN: remote rclone 'portofolio-backup' belum dikonfigurasi; backup hanya ada di VM."
fi
log "Backup $ENV selesai."
