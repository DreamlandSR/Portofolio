---
name: review-standar-website
description: Gunakan untuk mereview kode, branch, PR, atau website sebelum merge/rilis terhadap standar perusahaan - keamanan OWASP, UU PDP, WCAG 2.2, performa, kualitas kode, dan Definition of Done (Laravel dan Rust).
---

# Review Standar Website

Tujuan: menilai apakah perubahan layak di-merge atau dirilis, dengan bukti nyata.
Jangan mengklaim pemeriksaan lolos tanpa menjalankannya. Jangan memperbaiki kode
secara otomatis kecuali diminta — laporkan dulu.

Terminal pengguna: Windows PowerShell. Jangan memakai `&&`; jalankan perintah satu per satu.

## Langkah 1 — Tentukan cakupan
- Default: perubahan di branch saat ini dibanding `main`:
  `git diff --stat main...HEAD` lalu `git diff main...HEAD`
- Audit penuh bila diminta (abaikan `vendor`, `node_modules`, `target`, `public/build`).
- Catat layanan yang tersentuh: `web/` (Laravel), `service/` (Rust), atau keduanya.
- Baca tugas di `docs/TASKS.md` untuk mengetahui kriteria penerimaannya.

## Langkah 2 — Pemeriksaan otomatis

### web/ (Laravel) — jalankan dari folder web/
- `php vendor/bin/pint --test`
- `php vendor/bin/phpstan analyse --no-progress --memory-limit=1G`
- `php vendor/bin/pest`
- `npm run build`
- `composer audit`
- `npm audit --omit=dev --audit-level=high`

### service/ (Rust) — jalankan dari folder service/
- `cargo fmt --check`
- `cargo clippy --all-targets -- -D warnings`
- `cargo test`
- `cargo deny check` (jika cargo-deny terpasang)

### Umum
- `gitleaks detect --no-banner` (jika terpasang)
- `git ls-files | Select-String -Pattern '(^|/)\.env$'`  → harus kosong

### Pemindaian pola berisiko (PowerShell)
```powershell
# Secret ter-hardcode (semua layanan)
Get-ChildItem -Recurse -File -Include *.php,*.rs,*.js,*.ts,*.vue -Exclude *.min.js |
  Where-Object { $_.FullName -notmatch '\\(vendor|node_modules|target|build)\\' } |
  Select-String -Pattern "(api[_-]?key|secret|password|token)['""]?\s*[:=]\s*['""][^'""]{8,}"

# Laravel
Get-ChildItem web\app, web\routes, web\resources, web\database -Recurse -File |
  Select-String -Pattern '\{!!', 'DB::raw', 'whereRaw', 'selectRaw', '\$guarded\s*=\s*\[\]', '->all\(\)\)', '\bdd\(', '\bdump\(', 'var_dump\(', 'withoutMiddleware'

# Rust (di luar tests/)
Get-ChildItem service\src -Recurse -File -Filter *.rs |
  Select-String -Pattern '\.unwrap\(\)', '\.expect\(', 'unsafe ', 'dbg!', 'println!', 'format!\(.*(SELECT|INSERT|UPDATE|DELETE)'
```
Catat perintah yang tidak tersedia sebagai "tidak dijalankan", bukan "lolos".
Hasil pemindaian adalah kandidat — verifikasi setiap temuan secara manual
(mis. `unwrap()` di `main.rs` saat startup diperbolehkan).

## Langkah 3 — Review manual per kategori

### A. Fungsional
- Semua kriteria penerimaan terpenuhi? Edge case (data kosong, error jaringan,
  input ekstrem, service Rust mati) ditangani?

### B. Keamanan (OWASP)
- Input divalidasi di server (Form Request / crate `validator`)
- Query parameterized (Eloquent/binding / `sqlx::query!`)
- Otorisasi di server per aksi & resource (Policy/Gate); cek IDOR
- Auth: hash password kuat, cookie aman, `throttle` pada login & form publik
- CSRF aktif untuk form web
- Endpoint service (selain /health) memeriksa `SERVICE_TOKEN`
- Tidak ada secret di kode; `.env` tidak ter-commit
- Upload dibatasi tipe/ukuran, disimpan dengan nama acak
- Error ke klien tanpa detail sistem; `APP_DEBUG=false` untuk produksi
- Dependensi baru: ada, terawat, lisensi aman, tanpa CVE

### C. Data pribadi (UU PDP)
- Data minimal sesuai tujuan; persetujuan + tautan Kebijakan Privasi pada form
- Data sensitif tidak masuk log (Laravel `Log::`, Rust `tracing`); ada masking
- Tidak ada data pribadi nyata di seeder/factory/fixture/test

### D. Aksesibilitas (WCAG 2.2 AA)
- HTML semantik, `alt`, label input, `lang="id"`, navigasi keyboard, fokus terlihat, kontras

### E. Performa & SEO
- Gambar teroptimasi; tidak ada query N+1 (gunakan eager loading `with()`)
- Title, meta description, responsif 360 px
- Bila ada URL staging: `npx lighthouse <url> --only-categories=performance,accessibility,seo,best-practices --quiet`

### F. Kontrak & arsitektur
- Endpoint service sesuai `docs/api/openapi.yaml`; kontrak diperbarui bila berubah
- web memanggil service hanya lewat `app/Services/ServiceClient.php`
- Tidak ada akses lintas database antar layanan

### G. Kualitas kode
- Mengikuti `AGENTS.md` layanan terkait; nama jelas; tanpa duplikasi berarti
- Controller tipis (Laravel); tidak ada `unwrap()` di jalur request (Rust)
- Test bermakna untuk logika baru; tidak ada test yang di-skip/dilemahkan
- Migrasi bisa di-rollback (`down()` / migrasi reversible sqlx)

### H. Dokumentasi & proses
- README/CHANGELOG/`.env.example` diperbarui bila perlu
- Commit Conventional Commits; PR fokus satu tujuan

## Langkah 4 — Tingkat keparahan
- **Kritis**: celah yang bisa langsung dieksploitasi, kebocoran data/secret, kehilangan data
- **Tinggi**: celah keamanan/otorisasi, pelanggaran UU PDP, fitur inti rusak, test/build gagal
- **Sedang**: aksesibilitas utama, performa buruk, error handling lemah, test kurang
- **Rendah**: gaya kode, penamaan, dokumentasi minor

## Langkah 5 — Format laporan

```markdown
# Laporan Review: <branch/PR/proyek>
Tanggal: <tgl> · Cakupan: <diff vs main | audit penuh> · Layanan: <web | service | keduanya>

## Keputusan: ✅ LAYAK MERGE | ⚠️ PERLU PERBAIKAN | ❌ DITOLAK
<1–2 kalimat alasan>

## Pemeriksaan otomatis
| Layanan | Pemeriksaan | Hasil | Catatan |
|---|---|---|---|
| web | Pint / Larastan / Pest / build / audit | ✅/❌/tidak dijalankan | |
| service | fmt / clippy / test / deny | | |

## Temuan
| # | Tingkat | Kategori | Lokasi (file:baris) | Masalah | Rekomendasi |
|---|---|---|---|---|---|

## Checklist Definition of Done
- [ ] Kriteria penerimaan terpenuhi
- [ ] Semua pemeriksaan otomatis lolos
- [ ] Tidak ada temuan Kritis/Tinggi
- [ ] Aksesibilitas & responsif dicek
- [ ] Dokumentasi & kontrak API diperbarui

## Tidak dapat diverifikasi
<hal yang perlu dicek manual oleh manusia>
```

Aturan keputusan: ada Kritis → DITOLAK; ada Tinggi atau pemeriksaan wajib gagal →
PERLU PERBAIKAN; selain itu → LAYAK MERGE (Sedang/Rendah dicatat sebagai tindak lanjut).

Setelah laporan, tawarkan untuk memperbaiki temuan mulai dari tingkat tertinggi.
