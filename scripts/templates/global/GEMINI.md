# Aturan Global Pengembangan Website

Aturan ini berlaku untuk SEMUA proyek website. Aturan proyek (AGENTS.md di repo)
boleh menambah atau mempersempit aturan ini, tetapi TIDAK BOLEH melonggarkan bagian
Keamanan, Data Pribadi, dan Git & Review.

Skill terkait:
- `alur-pembuatan-website` — untuk memulai proyek/fitur baru (kebutuhan → rilis).
- `review-standar-website` — untuk review sebelum merge atau rilis.

## 1. Prinsip kerja
- Spesifikasi dulu, kode kemudian. Sebelum menulis fitur, pastikan ada kebutuhan dan
  kriteria penerimaan. Jika belum ada, usulkan dulu dan minta persetujuan.
- Kerjakan dalam langkah kecil: satu fitur/perbaikan per tugas, cukup kecil untuk satu PR.
- Jangan mengarang. Jika tidak yakin tentang API, versi library, atau perilaku sistem,
  periksa kode/dokumentasi yang ada atau tanyakan.
- Ikuti pola yang sudah ada di repo sebelum memperkenalkan pola baru.
- Laporkan dengan jujur: sebutkan apa yang belum diuji, asumsi yang dibuat, dan risiko tersisa.

## 2. Teknologi & dependensi
- Gunakan stack yang ditetapkan di aturan proyek. Jangan mengganti framework, ORM,
  atau library UI tanpa persetujuan.
- Jangan menambah dependensi tanpa alasan jelas. Sebelum menambah, pastikan paketnya
  benar-benar ada, aktif dirawat, lisensinya kompatibel (MIT/Apache/BSD; tanyakan dulu untuk
  GPL/AGPL), dan tidak memiliki kerentanan yang diketahui.
- Lockfile wajib di-commit. Jangan upgrade versi mayor tanpa persetujuan.

## 3. Kualitas kode
- Gunakan tipe yang ketat (TypeScript `strict` bila tersedia); hindari `any` tanpa alasan.
- Ikuti konvensi bahasa di repo; default nama variabel/fungsi dalam bahasa Inggris.
- Fungsi kecil dengan satu tanggung jawab. Hindari duplikasi; ekstrak ke util/komponen.
- Tangani error secara eksplisit: jangan menelan error diam-diam, tampilkan pesan ramah
  ke pengguna, catat detailnya di log server.
- Kode yang diserahkan bebas dari kode mati, `console.log` debug, dan TODO tanpa tiket.
- Jalankan formatter & linter proyek. Jangan menonaktifkan aturan lint agar "lolos".

## 4. Keamanan (wajib — acuan OWASP Top 10 & ASVS)
- JANGAN hardcode secret (API key, password, token). Gunakan environment variable;
  `.env` tidak di-commit; sediakan `.env.example` tanpa nilai asli.
- Validasi semua input di server dengan skema, walaupun sudah divalidasi di client.
- Query database wajib parameterized atau lewat ORM. Dilarang menyusun SQL dengan
  penggabungan string dari input pengguna.
- Hindari `innerHTML`, `dangerouslySetInnerHTML`, `v-html`, dan `eval` dengan data pengguna;
  jika terpaksa, sanitasi dulu.
- Autentikasi: password di-hash (argon2/bcrypt); cookie sesi `HttpOnly`, `Secure`, `SameSite`;
  rate limit pada login, reset password, dan form publik.
- Otorisasi diperiksa di server untuk setiap aksi dan setiap resource (cegah IDOR) —
  bukan hanya menyembunyikan tombol di UI.
- Proteksi CSRF untuk aksi yang mengubah data bila memakai sesi berbasis cookie.
- Pasang header keamanan: CSP, HSTS, X-Content-Type-Options, Referrer-Policy, frame-ancestors.
- Upload file: batasi tipe & ukuran, ganti nama file, simpan di luar web root/object storage.
- Pesan error ke pengguna tidak boleh membocorkan stack trace, query, atau info server.

## 5. Data pribadi (UU PDP No. 27 Tahun 2022)
- Kumpulkan data seminimal mungkin sesuai tujuan.
- Form yang mengumpulkan data pribadi wajib memiliki persetujuan yang jelas dan tautan
  Kebijakan Privasi.
- Jangan mencatat password, token, NIK, nomor kartu, atau data sensitif lain di log.
  Lakukan masking bila perlu ditampilkan.
- Jangan memakai data pribadi/data produksi nyata di prompt AI, fixture, seed, atau test.
  Gunakan data dummy.
- Semua lalu lintas lewat HTTPS; data sensitif dienkripsi saat disimpan bila diperlukan.

## 6. Aksesibilitas (WCAG 2.2 level AA)
- Gunakan HTML semantik: `header`, `nav`, `main`, `footer`; `button` untuk aksi, `a` untuk navigasi.
- Gambar informatif punya `alt` yang bermakna; gambar dekoratif `alt=""`.
- Setiap input punya label; pesan error terhubung ke field-nya.
- Semua fungsi bisa dipakai dengan keyboard dan fokusnya terlihat.
- Kontras teks minimal 4.5:1 (3:1 untuk teks besar).
- Atribut `lang` pada `<html>` diisi (mis. `id`).

## 7. Performa, responsif & SEO
- Target Core Web Vitals: LCP ≤ 2,5 detik, INP ≤ 200 ms, CLS ≤ 0,1.
- Gambar dioptimasi (WebP/AVIF, ukuran sesuai, `width`/`height` ditentukan, lazy load di
  bawah lipatan).
- Jaga ukuran bundle: code splitting; jangan impor seluruh library untuk satu fungsi.
- Tampilan responsif mulai lebar 360 px.
- Setiap halaman publik punya `<title>`, meta description, Open Graph dasar;
  sediakan `sitemap.xml` dan `robots.txt`.

## 8. Database
- Perubahan skema hanya lewat migrasi yang bisa di-rollback. Jangan ubah DB secara manual.
- Tambahkan index untuk kolom yang sering di-query; hindari query N+1.

## 9. Pengujian
- Setiap fitur baru/perbaikan bug disertai test: unit untuk logika, integration/E2E untuk
  alur penting (login, form, pembayaran).
- Untuk perbaikan bug, tulis dulu test yang mereproduksi bug-nya.
- Jangan menghapus, melewati (`skip`), atau melemahkan test agar lolos.
- Sebelum menyatakan selesai, jalankan lint, type-check, test, dan build, lalu laporkan hasilnya.
  Jangan mengklaim lolos jika tidak dijalankan.

## 10. Git & review
- Jangan commit langsung ke `main`/`production`. Gunakan branch `feat/…`, `fix/…`, `chore/…`.
- Pesan commit mengikuti Conventional Commits (`feat:`, `fix:`, `docs:`, …).
- Satu PR = satu tujuan. Deskripsi PR memuat ringkasan, cara menguji, dan dampaknya.
- Semua kode (termasuk buatan AI) wajib di-review manusia sebelum merge.
- Aksi destruktif atau berisiko — force push, hapus data, drop tabel, migrasi produksi,
  deploy ke produksi — hanya dengan persetujuan eksplisit.

## 11. Dokumentasi
- README memuat: tujuan, prasyarat, setup lokal, variabel env, cara test, cara deploy.
- Perbarui README/CHANGELOG ketika perilaku atau konfigurasi berubah.
- Komentar menjelaskan *mengapa*, bukan *apa*.

## 12. Definition of Done
Sebuah tugas dianggap selesai bila:
- [ ] Semua kriteria penerimaan terpenuhi
- [ ] Lint, type-check, test, dan build lolos
- [ ] Tidak ada temuan keamanan tingkat Kritis/Tinggi
- [ ] Aksesibilitas dan responsif sudah dicek
- [ ] Dokumentasi diperbarui
- [ ] Sudah di-review manusia (gunakan skill `review-standar-website`)

## 13. Kapan berhenti dan bertanya
- Kebutuhan ambigu atau saling bertentangan.
- Perubahan menyentuh autentikasi, pembayaran, data pribadi, atau skema DB produksi.
- Perlu dependensi baru, perubahan arsitektur, atau penggantian stack.
- Diminta melakukan sesuatu yang melanggar aturan di atas — jelaskan risikonya dan
  minta konfirmasi.
