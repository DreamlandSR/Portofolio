#!/usr/bin/env bash
# Impor konten dari laptop: sudo portofolio-impor-konten <production|staging> <konten-*.tar.gz> --ya
#
# Arsip dibuat di Windows dengan scripts/ekspor-konten.ps1 (T-21). Isinya: data tabel konten
# (deploy/konten-tabel.txt) + storage media & CV. Akun admin, sesi, pesan kontak, dan statistik
# TIDAK ikut; buat admin di server dengan `php artisan admin:create`.
#
# Alur: periksa isi arsip (hanya berkas yang dikenal, tanpa symlink) -> SHA256SUMS -> migrasi lokal
# harus sama dengan server -> SQL hanya INSERT ke tabel konten -> backup otomatis -> mode
# pemeliharaan -> hapus + isi ulang tabel konten dalam SATU transaksi (sebagai user DB aplikasi,
# yang hanya berhak atas database web) -> ganti storage media & CV (yang lama disimpan sebagai
# *.sebelum-impor-*) -> keluar dari pemeliharaan -> cek kesehatan.
#
# Validasi ini mencegah salah berkas/salah lingkungan; tetap simpan arsip di tempat yang aman
# (arsip berisi CV dan data profil) dan hapus setelah impor.
set -Eeuo pipefail
umask 027
# shellcheck source-path=SCRIPTDIR source=lib.sh
. "$(dirname "$(readlink -f "$0")")/portofolio-lib.sh" 2>/dev/null || . "$(dirname "$0")/lib.sh"

[[ $EUID -eq 0 ]] || gagal "jalankan dengan sudo."
pilih_lingkungan "${1:-}"
ARSIP="${2:-}"
[[ "${3:-}" == "--ya" ]] || gagal "impor MENGGANTI semua konten $ENV (profil, proyek, blog, CV, gambar). Tambahkan --ya untuk melanjutkan."
[[ -f "$ARSIP" ]] || gagal "arsip tidak ditemukan: '$ARSIP'"
[[ -n "$(rilis_aktif)" ]] || gagal "$ENV belum punya rilis aktif; deploy dulu."
kunci

# Daftar tabel konten milik SERVER (bukan dari arsip).
DAFTAR=/usr/local/share/portofolio/konten-tabel.txt
[[ -f "$DAFTAR" ]] || DAFTAR="$(dirname "$(readlink -f "$0")")/../konten-tabel.txt"
[[ -f "$DAFTAR" ]] || gagal "daftar tabel konten tidak ditemukan."
mapfile -t TABEL < <(sed -e 's/[[:space:]]//g' -e '/^#/d' -e '/^$/d' "$DAFTAR")
[[ ${#TABEL[@]} -gt 0 ]] || gagal "daftar tabel konten kosong."
for t in "${TABEL[@]}"; do [[ "$t" =~ ^[a-z][a-z0-9_]*$ ]] || gagal "nama tabel tidak valid di $DAFTAR: '$t'"; done
POLA_TABEL="$(IFS='|'; echo "${TABEL[*]}")"

KERJA="$(mktemp -d /var/tmp/portofolio-impor.XXXXXX)"
trap 'rm -rf "$KERJA"' EXIT

# ------------------------------------------------------------------ isi arsip
log "Memeriksa isi arsip"
while IFS= read -r baris; do
    jenis="${baris:0:1}"
    [[ "$jenis" == "-" || "$jenis" == "d" ]] || gagal "arsip memuat entri selain berkas/direktori (symlink?): $baris"
done < <(tar -tvzf "$ARSIP")
while IFS= read -r nama; do
    nama="${nama#./}"
    [[ -z "$nama" ]] && continue
    [[ "$nama" =~ ^[A-Za-z0-9._/-]+$ ]] || gagal "nama berkas tidak dikenal di arsip: '$nama'"
    [[ "/$nama/" != *"/../"* && "/$nama/" != *"/./"* ]] || gagal "jalur tidak aman di arsip: '$nama'"
    [[ "$nama" =~ ^(SHA256SUMS|MANIFEST|migrations\.txt|konten\.sql)$ \
        || "$nama" =~ ^storage/?$ \
        || "$nama" =~ ^storage/(media|cv)(/[A-Za-z0-9._-]+)*/?$ ]] \
        || gagal "berkas tidak dikenal di arsip: '$nama'"
done < <(tar -tzf "$ARSIP")
tar -xzf "$ARSIP" -C "$KERJA" --no-same-owner --no-same-permissions
for f in SHA256SUMS MANIFEST migrations.txt konten.sql; do
    [[ -f "$KERJA/$f" ]] || gagal "arsip tidak lengkap: $f tidak ada (bukan hasil scripts/ekspor-konten.ps1?)."
done
grep -qx 'format=portofolio-konten/1' <(tr -d '\r' < "$KERJA/MANIFEST") || gagal "format arsip tidak dikenal."

log "Verifikasi checksum"
tr -d '\r' < "$KERJA/SHA256SUMS" > "$KERJA/.sums"
if grep -vqE '^[0-9a-f]{64}  [A-Za-z0-9._/-]+$' "$KERJA/.sums"; then gagal "SHA256SUMS rusak."; fi
( cd "$KERJA" && sha256sum --quiet --strict -c .sums ) || gagal "checksum tidak cocok: arsip rusak atau berubah."
diff <(cut -c67- "$KERJA/.sums" | LC_ALL=C sort) \
     <(cd "$KERJA" && find . -type f ! -name SHA256SUMS ! -name .sums -printf '%P\n' | LC_ALL=C sort) >/dev/null \
    || gagal "ada berkas di arsip yang tidak tercatat di SHA256SUMS."

tr -d '\r' < "$KERJA/MANIFEST" | grep -E '^(dibuat|commit|basis_data|tabel\.|berkas\.)' | sed 's/^/    /' || true

log "Memeriksa SQL (hanya INSERT ke tabel konten)"
tr -d '\r' < "$KERJA/konten.sql" > "$KERJA/.data.sql"
grep -vnE "^(INSERT INTO \`($POLA_TABEL)\` \(.*\);)?$" "$KERJA/.data.sql" > "$KERJA/.ditolak" || true
if [[ -s "$KERJA/.ditolak" ]]; then
    cut -c1-120 "$KERJA/.ditolak" | head -n 3 | sed "s/^/    baris /" >&2 || true
    gagal "konten.sql memuat pernyataan di luar INSERT ke tabel konten."
fi

# ------------------------------------------------------------------ database
DB="$(nilai_env "$SHARED/web.env" DB_DATABASE)"
[[ -n "$DB" ]] || gagal "DB_DATABASE kosong di $SHARED/web.env."
# Kredensial user DB aplikasi lewat berkas sementara (bukan argumen perintah).
install -m 0600 /dev/null "$KERJA/.my.cnf"
{
    echo "[client]"
    h="$(nilai_env "$SHARED/web.env" DB_HOST)"; [[ -n "$h" ]] && echo "host=$h"
    p="$(nilai_env "$SHARED/web.env" DB_PORT)"; [[ -n "$p" ]] && echo "port=$p"
    echo "user=$(nilai_env "$SHARED/web.env" DB_USERNAME)"
    pw="$(nilai_env "$SHARED/web.env" DB_PASSWORD)"; pw="${pw//\\/\\\\}"; echo "password=\"${pw//\"/\\\"}\""
    echo "default-character-set=utf8mb4"
} > "$KERJA/.my.cnf"
sql() { mysql --defaults-extra-file="$KERJA/.my.cnf" "$DB" "$@"; }

log "Membandingkan migrasi lokal dengan $ENV"
if ! diff <(tr -d '\r' < "$KERJA/migrations.txt" | grep -v '^$' | LC_ALL=C sort) \
          <(sql -N -B -e 'SELECT migration FROM migrations' | LC_ALL=C sort) > "$KERJA/.migrasi.diff"; then
    sed 's/^/    /' "$KERJA/.migrasi.diff" >&2
    gagal "migrasi berbeda (< lokal, > $ENV). Deploy commit yang sama dengan laptop, atau jalankan 'php artisan migrate' di laptop, lalu ekspor ulang."
fi

{
    echo "SET NAMES utf8mb4;"
    echo "SET FOREIGN_KEY_CHECKS=0;"
    echo "START TRANSACTION;"
    for t in "${TABEL[@]}"; do echo "DELETE FROM \`$t\`;"; done
    cat "$KERJA/.data.sql"
    echo "COMMIT;"
    echo "SET FOREIGN_KEY_CHECKS=1;"
} > "$KERJA/.impor.sql"

# ------------------------------------------------------------------ backup & impor
log "Backup $ENV sebelum impor"
BACKUP_BIN=/usr/local/sbin/portofolio-backup
[[ -x "$BACKUP_BIN" ]] || BACKUP_BIN="$(dirname "$(readlink -f "$0")")/backup.sh"
"$BACKUP_BIN" "$ENV" | sed 's/^/    /'

artisan() { sebagai_app "$PHP_BIN" "$BASE/current/web/artisan" "$@"; }
trap 'log "Impor gagal; keluar dari mode pemeliharaan. Bila tabel sudah berubah, pulihkan dengan portofolio-restore dari backup di atas."; artisan up --quiet || true' ERR

log "Mode pemeliharaan"
artisan down --retry=60 --quiet

log "Impor tabel konten ke $DB (satu transaksi)"
sql < "$KERJA/.impor.sql"

WAKTU="$(date -u +%Y%m%d%H%M%S)"
ganti_berkas() { # ganti_berkas <nama-di-arsip> <jalur relatif storage/app>
    local tujuan="$SHARED/storage/app/$2"
    if [[ -e "$tujuan" ]]; then mv "$tujuan" "$tujuan.sebelum-impor-$WAKTU"; fi
    mkdir -p "$(dirname "$tujuan")"
    if [[ -d "$KERJA/storage/$1" ]]; then cp -R "$KERJA/storage/$1" "$tujuan"; else mkdir -p "$tujuan"; fi
    chown -R "$APP_USER:$APP_USER" "$tujuan"
    find "$tujuan" -type d -exec chmod 0750 {} +
    find "$tujuan" -type f -exec chmod 0640 {} +
    log "  $2: $(find "$tujuan" -type f | wc -l) berkas"
}
log "Ganti berkas media & CV"
ganti_berkas media public/media
ganti_berkas cv private/cv

artisan cache:clear --quiet
trap - ERR
artisan up --quiet
cek_kesehatan || gagal "layanan tidak sehat setelah impor."
log "Impor konten $ENV selesai. Berkas lama: $SHARED/storage/app/{public/media,private/cv}.sebelum-impor-$WAKTU (hapus setelah dicek)."
log "Hapus arsip setelah selesai (berisi CV & data profil): shred -u '$ARSIP'"
