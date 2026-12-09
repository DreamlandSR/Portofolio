#!/usr/bin/env bash
# Kembali ke rilis sebelumnya: sudo portofolio-rollback <production|staging> [nama-direktori-rilis]
#
# Tanpa argumen kedua: rilis tepat sebelum yang aktif. Kode saja yang dikembalikan; bila rilis
# yang dibatalkan menjalankan migrasi yang tidak kompatibel, jalankan dulu
#   sudo -u portofolio-<env> php /srv/portofolio/<env>/current/web/artisan migrate:rollback --step=N
# SEBELUM rollback (lihat docs/OPERASIONAL.md §Rollback).
set -Eeuo pipefail
# shellcheck source-path=SCRIPTDIR source=lib.sh
. "$(dirname "$(readlink -f "$0")")/portofolio-lib.sh" 2>/dev/null || . "$(dirname "$0")/lib.sh"

[[ $EUID -eq 0 ]] || gagal "jalankan dengan sudo."
pilih_lingkungan "${1:-}"
kunci

AKTIF="$(rilis_aktif)"
mapfile -t semua < <(find "$BASE/releases" -mindepth 1 -maxdepth 1 -type d | sort)

if [[ -n "${2:-}" ]]; then
    [[ "$2" =~ ^[0-9]{14}-[0-9a-f]{7}$ ]] || gagal "nama rilis tidak valid: '$2'"
    TUJUAN="$BASE/releases/$2"
    [[ -d "$TUJUAN" ]] || gagal "rilis $2 tidak ada."
else
    TUJUAN=""
    for i in "${!semua[@]}"; do
        if [[ "${semua[$i]}" == "$AKTIF" && $i -gt 0 ]]; then TUJUAN="${semua[$((i - 1))]}"; fi
    done
    [[ -n "$TUJUAN" ]] || gagal "tidak ada rilis sebelum $(basename "${AKTIF:-?}")."
fi
[[ "$TUJUAN" != "$AKTIF" ]] || gagal "rilis itu sudah aktif."

log "Rollback $ENV: $(basename "$AKTIF") -> $(basename "$TUJUAN") (commit $(cat "$TUJUAN/REVISION"))"
pindah_ke "$TUJUAN"
mulai_ulang
cek_kesehatan || gagal "rilis $(basename "$TUJUAN") tidak sehat setelah rollback — periksa manual."

printf '%s %s rollback %s\n' "$(date -u +%FT%TZ)" "$ENV" "$TUJUAN" >> /var/log/portofolio-deploy.log
log "Rollback selesai."
