# Daftar Tugas: Portofolio
Versi: 0.1 · Tanggal: 2026-12-08 · Mengacu: `docs/PRD.md` v0.1, `docs/ARSITEKTUR.md` v0.1

Aturan:
- Satu tugas = satu branch = satu PR. Branch: `feat/T-xx-…`, `fix/T-xx-…`, `chore/T-xx-…`.
- Tugas dua layanan dipecah: `T-xxa` (service) dikerjakan & di-merge **sebelum** `T-xxb` (web).
- Setiap tugas bisa diuji sendiri: test otomatis (Pest / `cargo test`) memakai data factory/fixture
  dan `Http::fake()` untuk service, sehingga tidak bergantung pada tugas yang belum dikerjakan.
- Pemeriksaan wajib sebelum `review`: web → `pint --test`, `phpstan`, `pest`, `npm run build`;
  service → `cargo fmt --check`, `clippy -D warnings`, `cargo test`, `cargo deny check`.
- Dependensi baru diverifikasi (ada di registri, aktif, lolos audit) di tugas yang pertama memakainya.

## Peta urutan

| Fase | Tugas | Layanan | Bergantung pada |
|---|---|---|---|
| Fondasi | T-01 Standarisasi repo (PHP 8.4, README, lint OpenAPI) | repo | – |
| | T-02 Layout publik, tema, header keamanan, Kebijakan Privasi | web | T-01 |
| | T-03 Login admin + 2FA + layout admin | web | T-02 |
| | T-04a Fondasi service: config, DB, auth token, format error | service | T-01 |
| | T-04b `ServiceClient` dasar | web | T-04a, T-01 |
| Konten inti | T-05 Profil, keahlian, `MarkdownRenderer` | web | T-03 |
| | T-06 Pengalaman & pendidikan | web | T-03, T-05 |
| | T-07 Kelola CV + unduh CV | web | T-03, T-05 |
| | T-08a Endpoint optimasi gambar | service | T-04a |
| | T-08b `MediaService` + foto profil | web | T-08a, T-04b, T-05 |
| | T-09 Kelola proyek + screenshot | web | T-08b |
| | T-10 Halaman proyek publik (daftar, filter, detail) | web | T-09, T-02 |
| | T-11 Beranda & Tentang | web | T-05, T-06, T-07, T-10 |
| | T-12 Kelola blog (artikel, kategori, tag, pratinjau) | web | T-08b |
| | T-13 Blog publik + RSS | web | T-12 |
| Pendukung | T-14 Form kontak publik | web | T-02, T-05 |
| | T-15 Kotak masuk pesan + notifikasi email + retensi | web | T-14, T-03 |
| | T-16a Endpoint pencatatan event | service | T-04a |
| | T-16b Middleware kunjungan + event unduh CV | web | T-16a, T-04b, T-07 |
| | T-17a Endpoint statistik | service | T-16a |
| | T-17b Dashboard statistik admin | web | T-17a, T-03 |
| Polish & rilis | T-18 SEO lengkap: Open Graph, JSON-LD, sitemap, robots | web | T-10, T-13 |
| | T-19 Audit aksesibilitas & performa | web | semua tugas web |
| | T-20 Infrastruktur staging/produksi & deploy | repo | semua |
| Pasca-MVP | T-21 Ekspor konten lokal → impor ke server | repo | T-20 |

Jalur paralel yang aman: service (T-04a → T-08a → T-16a → T-17a) dapat dikerjakan beriringan dengan web (T-02 → T-03 → T-05 …).

---

## Fondasi

## T-01: Standarisasi repo (PHP 8.4, README, lint OpenAPI)
- Status: done
- Layanan: repo (web config + CI)
- Branch: `chore/T-01-standarisasi-repo`
- User story: – (asumsi PRD A-05)
- Kriteria penerimaan:
  - [x] `web/composer.json` → `"php": "^8.4"`; `composer.lock` diperbarui; `web/AGENTS.md` menyebut PHP 8.4.
  - [x] `.github/workflows/web.yml` memakai PHP 8.4 dan tetap hijau.
  - [x] README menyebut port service `8090` (bukan 8080) dan PHP 8.4.
  - [x] `scripts/setup.ps1` aman dijalankan ulang: mensyaratkan PHP 8.4, memakai port 8090, dan tidak menimpa
        `AGENTS.md`, `deny.toml`, `rust-toolchain.toml`, `.env.example` yang sudah ada; template di `scripts/templates/` diselaraskan.
  - [x] Workflow CI baru (atau langkah di workflow yang ada) menjalankan lint `docs/api/openapi.yaml` (mis. Redocly CLI) dan lolos. (`api.yml`; lolos lokal tanpa warning)
  - [x] Semua pemeriksaan web & service lolos (lokal; `cargo deny` hanya di CI).
- Catatan teknis: tidak ada perubahan perilaku aplikasi. Keputusan memasang Laravel Boost (instruksi di `web/CLAUDE.md`) ditanyakan ke pemilik, bukan bagian tugas ini.

## T-02: Layout publik, tema gelap/terang, header keamanan, Kebijakan Privasi
- Status: done
- Layanan: web
- Branch: `feat/T-02-layout-publik`
- User story: US-09, US-11, sebagian US-10
- Kriteria penerimaan:
  - [x] Layout `<x-layouts.public>` dengan header (nav ke Beranda, Tentang, Proyek, Blog, Kontak; menu tampil bila route-nya ada), footer (tautan Kebijakan Privasi), tautan "lompat ke konten", landmark semantik.
  - [x] Menu mobile dapat dibuka/ditutup dengan keyboard (`aria-expanded` benar, Escape menutup); layout benar di 360 px. (diuji pemilik di peramban)
  - [x] Toggle tema: default `prefers-color-scheme`, pilihan disimpan di `localStorage`, tanpa FOUC (skrip inline ber-nonce di `<head>`).
  - [x] Komponen `<x-seo>` dasar: `<title>`, meta description, canonical (dipakai semua halaman publik selanjutnya).
  - [x] Middleware `SecurityHeaders`: CSP dengan nonce, `X-Content-Type-Options`, `Referrer-Policy`, `frame-ancestors 'none'`, `Permissions-Policy`.
  - [x] Halaman `/kebijakan-privasi` (konten statis sesuai PRD US-11: data kontak, retensi 12 bulan, statistik tanpa cookie & tanpa IP).
  - [x] Route sementara `/` menampilkan placeholder agar layout bisa diuji (diganti di T-11).
  - [x] Test Pest: halaman privasi 200 + berisi kata kunci retensi; header keamanan ada; nonce CSP sama dengan nonce skrip.
- Catatan teknis: Tailwind 4 dengan variant `dark` berbasis class pada `<html>`; token warna memenuhi kontras AA di dua mode.

## T-03: Login admin + 2FA + layout admin
- Status: done
- Layanan: web
- Branch: `feat/T-03-auth-admin`
- User story: US-12
- Kriteria penerimaan:
  - [x] Pasang Laravel Fortify (verifikasi kompatibel Laravel 13); fitur registrasi, reset password via email, verifikasi email **dimatikan**; prefix route `admin`.
  - [x] Migrasi menambah `users.is_admin`; Gate `admin`; perintah `php artisan admin:create` (interaktif, password disembunyikan, validasi panjang ≥ 12).
  - [x] Login: rate limit 5/menit per email+IP; pesan gagal generik; session diregenerasi; logout menghapus session.
  - [x] 2FA TOTP: aktifkan (QR + konfirmasi kode), kode pemulihan (lihat/regenerasi butuh `password.confirm`), challenge saat login, rate limit challenge.
  - [x] Middleware `EnsureTwoFactorEnabled`: admin tanpa 2FA terkonfirmasi hanya bisa membuka `/admin/keamanan` dan logout.
  - [x] Halaman `/admin/keamanan`: ganti password (wajib password lama), kelola 2FA.
  - [x] Layout admin (sidebar/nav responsif, `X-Robots-Tag: noindex`) + halaman `/admin` placeholder.
  - [x] Test Pest: tamu → redirect login; registrasi 404; login sukses/gagal; throttle; alur 2FA (pakai `Google2FA` untuk membuat kode di test); user non-admin ditolak 403; `admin:create`.
- Catatan teknis: view Blade sendiri untuk Fortify. Tidak ada data asli; seeder membuat admin dummy hanya di `local`.

## T-04a: Fondasi service (config, DB, auth token, format error)
- Status: done
- Layanan: service
- Branch: `feat/T-04a-fondasi-service`
- User story: prasyarat US-21, US-22
- Kriteria penerimaan:
  - [x] `config.rs`: baca env; `SERVICE_TOKEN` sebagai `SecretString`; start gagal bila kosong atau < 32 karakter.
  - [x] `state.rs` (`AppState` berisi pool MySQL dan token; batas gambar ditambahkan di T-08a) dan `app(state)`; `tests/health.rs` disesuaikan.
  - [x] SQLx (MySQL, migrasi) terpasang; folder `migrations/` + migrasi awal kosong yang reversible; `main.rs` menjalankan migrasi saat start.
  - [x] Middleware auth untuk semua route `/v1/*`: token salah/tidak ada → `401 {"error":{"code":"unauthorized",…}}`; perbandingan constant-time.
  - [x] `error.rs`: `AppError` (thiserror) → format error `openapi.yaml`; detail hanya ke log.
  - [x] Batas body default 64 KB; timeout request 30 detik.
  - [x] CI `service.yml`: service container MySQL 8, `DATABASE_URL`, `SQLX_OFFLINE=true`. (Langkah `cargo sqlx prepare --check` dipindah ke T-16a, saat makro `query!` pertama dipakai.)
  - [x] Test: `/health` tanpa token 200; `/v1/apa-saja` tanpa token / token salah → 401; token benar ke route tak dikenal → 404.
- Catatan teknis: crate baru (`sqlx`, `secrecy`, `thiserror`, `subtle`, `time`) wajib lolos `cargo deny`.

## T-04b: `ServiceClient` dasar
- Status: review
- Layanan: web
- Branch: `feat/T-04b-service-client`
- User story: prasyarat US-13, US-20, US-21
- Kriteria penerimaan:
  - [x] `App\Services\ServiceClient` memakai `config('services.internal.url'|'token')`, header Bearer, timeout per jenis panggilan (event 2 s, stats 5 s, gambar 20 s).
  - [x] Method `health(): bool`; exception domain `ServiceUnavailable` (koneksi gagal/timeout/5xx) dan `ServiceRejected` (4xx, membawa `code` dari body error).
  - [x] Token tidak pernah muncul di log/exception message.
  - [x] Test Pest dengan `Http::fake()`: header Authorization terkirim, 200 → true, timeout → `ServiceUnavailable`, 401/422 → `ServiceRejected` dengan code benar.
- Catatan teknis: method lain (`optimizeImage`, `recordEvent`, `stats`) ditambahkan di tugas pemakainya.

---

## Konten inti

## T-05: Profil, keahlian, dan `MarkdownRenderer`
- Status: done
- Layanan: web
- Branch: `feat/T-05-profil-keahlian`
- User story: US-15, US-18 (tanpa foto)
- Kriteria penerimaan:
  - [x] `MarkdownRenderer` (CommonMark `html_input=strip`, `allow_unsafe_links=false`, highlight sintaks server-side); test unit: `<script>`, `<img onerror>`, `[x](javascript:…)` tidak lolos; blok kode ber-highlight.
  - [x] Migrasi + model `Profile` (1 baris), `Skill` (enum `SkillGroup`), factory, seeder dummy.
  - [x] Admin `/admin/profil` (GET/PUT): field sesuai PRD; URL LinkedIn/GitHub tervalidasi; `bio_html` dirender saat simpan.
  - [x] Admin `/admin/keahlian` CRUD: nama, slug unik, kelompok, level 1–5 opsional, utama, urutan.
  - [x] Form Request + Policy + `Gate::authorize` di setiap aksi; test akses tamu/non-admin ditolak.
  - [x] Test Pest CRUD sukses & validasi gagal.
- Catatan teknis: `tempest/highlight` 2.30.0 (MIT, hanya butuh PHP ^8.4) terverifikasi dan dipasang; integrasi lewat `CodeBlockRenderer` CommonMark, isi kode di-escape. Warna token `hl-*` di app.css (kontras ≥ 6.5:1 di kedua tema).

## T-06: Pengalaman & pendidikan
- Status: done
- Layanan: web
- Branch: `feat/T-06-pengalaman-pendidikan`
- User story: US-16
- Kriteria penerimaan:
  - [x] Migrasi + model + factory `Experience`, `Education`.
  - [x] Admin `/admin/pengalaman` dan `/admin/pendidikan` CRUD; `ended_on` kosong = "sekarang"; validasi selesai ≥ mulai.
  - [x] Deskripsi pengalaman dirender lewat `MarkdownRenderer`.
  - [x] Form Request + Policy; test CRUD, validasi tanggal, otorisasi.

## T-07: Kelola CV + unduh CV
- Status: done
- Layanan: web
- Branch: `feat/T-07-cv`
- User story: US-17, sebagian US-02
- Kriteria penerimaan:
  - [x] Migrasi + model `CvFile`; `CvService` menjaga tepat satu CV aktif (transaksi).
  - [x] Admin `/admin/cv`: upload PDF (validasi `mimes:pdf` + MIME sniffing, maks. 5 MB), riwayat, jadikan aktif, hapus (file ikut terhapus).
  - [x] File disimpan dengan nama acak di disk privat (`local`), bukan `public`.
  - [x] Publik `GET /cv/unduh` mengirim CV aktif sebagai `CV-<Nama-Profil>.pdf`; 404 bila tidak ada CV.
  - [x] Test: upload non-PDF ditolak, aktif hanya satu, unduhan berheader `Content-Disposition` benar, 404 tanpa CV.
- Catatan teknis: pencatatan event unduhan ditambahkan di T-16b.

## T-08a: Endpoint optimasi gambar
- Status: done
- Layanan: service
- Branch: `feat/T-08a-optimasi-gambar`
- User story: US-22
- Kriteria penerimaan:
  - [x] `POST /v1/images/optimize` sesuai `openapi.yaml` (multipart `file`, `max_width`, `thumb_width`).
  - [x] Format dideteksi dari isi file (JPEG/PNG/WebP); lainnya/rusak → 415; > `IMAGE_MAX_BYTES` → 413; > `IMAGE_MAX_PIXELS` → 415/413 tanpa men-decode penuh.
  - [x] Orientasi EXIF diterapkan; output WebP lossy (`IMAGE_WEBP_QUALITY`) tanpa metadata; rasio dipertahankan; tidak upscale.
  - [x] Semaphore `IMAGE_CONCURRENCY`; antrean penuh → 503 + `Retry-After`; proses di `spawn_blocking`.
  - [x] Test dengan fixture (JPG berorientasi EXIF + GPS, PNG transparan, WebP, file teks, file rusak, gambar kecil < 480 px): ukuran keluaran benar, EXIF/GPS hilang, error code sesuai.
- Catatan teknis: crate `image` 0.25.10 (jpeg/png/webp saja), `webp` 0.3.1 tanpa fitur default (encoder `encode_simple`, bukan `encode` yang `unwrap`), `base64` 0.23.1, `validator` 0.21.0; lisensi semua dependensi lolos daftar `deny.toml` (diperiksa via `cargo metadata`; advisory dicek di CI). Build Windows (MSVC) teruji; Linux lewat CI. Fixture test dibuat di kode (tanpa file biner). JPEG terpotong ditolak lewat cek marker EOI karena decoder JPEG toleran.

## T-08b: `MediaService` + foto profil
- Status: done
- Layanan: web
- Branch: `feat/T-08b-media-service`
- User story: US-18 (foto), prasyarat US-13, US-14
- Kriteria penerimaan:
  - [x] `ServiceClient::optimizeImage()` sesuai kontrak.
  - [x] Migrasi + model `Media` (polimorfik, enum `MediaCollection`).
  - [x] `MediaService`: validasi (`mimes:jpg,jpeg,png,webp`, maks. 5 MB), kirim ke service, simpan `full`+`thumb` dengan nama UUID di disk `public`, buat baris `Media`; hapus media → hapus kedua file.
  - [x] Service gagal/tidak tersedia → pesan error jelas ke admin, tidak ada file/baris setengah jadi.
  - [x] Upload foto profil di `/admin/profil` dengan teks `alt` wajib.
  - [x] Test Pest dengan `Http::fake()` (respons contoh dari `openapi.yaml`): file tersimpan, baris dibuat; 503/timeout → error tanpa sisa file; hapus media menghapus file (`Storage::fake`).

## T-09: Kelola proyek + screenshot
- Status: done
- Layanan: web
- Branch: `feat/T-09-kelola-proyek`
- User story: US-13
- Kriteria penerimaan:
  - [x] Migrasi + model `Project` (enum `ProjectType`, `PublishStatus`), pivot `project_skill`, factory.
  - [x] Admin `/admin/proyek` CRUD sesuai field PRD; slug otomatis & unik, bisa diubah; URL demo/repo tervalidasi; `published_at` terisi saat pertama terbit.
  - [x] Teknologi dipilih dari daftar keahlian (multi-pilih).
  - [x] Screenshot: upload lewat `MediaService` (maks. 8, `alt` wajib), ubah urutan, pilih sampul, ubah alt, hapus.
  - [x] Hapus proyek → semua media & file ikut terhapus.
  - [x] Form Request + Policy; test CRUD, batas 8 gambar, slug unik, otorisasi.

## T-10: Halaman proyek publik (daftar, filter, detail)
- Status: done
- Layanan: web
- Branch: `feat/T-10-proyek-publik`
- User story: US-03, US-04
- Kriteria penerimaan:
  - [x] `GET /proyek`: hanya proyek terbit; kartu berisi thumbnail, judul, ringkasan, jenis, teknologi; paginasi 12.
  - [x] Filter `jenis` dan `teknologi[]` lewat form GET (berfungsi tanpa JS), tersimpan di query string; nilai tidak valid diabaikan; state kosong "tidak ada proyek".
  - [x] `GET /proyek/{slug}`: deskripsi, peran, tech stack, galeri (WebP, `alt`, `width`/`height`, lazy-load di luar layar pertama), link demo & repo (`rel="noopener noreferrer"`, `target` bila eksternal).
  - [x] Draf/slug tidak ada → 404.
  - [x] Test: draf tidak tampil di daftar/detail, kombinasi filter benar, paginasi, N+1 dicegah (eager load; uji jumlah query).
  - [x] Cek manual 360 px & keyboard pada filter.

## T-11: Beranda & Tentang
- Status: done
- Layanan: web
- Branch: `feat/T-11-beranda-tentang`
- User story: US-01, US-02
- Kriteria penerimaan:
  - [x] Beranda: nama, headline, intro, foto, keahlian utama (maks. 8), proyek unggulan (maks. 6, sesuai urutan), CTA ke Kontak; bagian kosong disembunyikan.
  - [x] Tentang: bio, pengalaman (terbaru dulu, "sekarang" untuk yang berjalan), pendidikan, tech stack per kelompok, tombol unduh CV (hanya bila ada CV aktif).
  - [x] Tanpa data profil, halaman tetap 200 dengan konten default yang wajar.
  - [x] Test: tiap bagian tampil/tersembunyi sesuai data; urutan benar.

## T-12: Kelola blog (artikel, kategori, tag, pratinjau)
- Status: done
- Layanan: web
- Branch: `feat/T-12-kelola-blog`
- User story: US-14
- Kriteria penerimaan:
  - [x] Migrasi + model `Category`, `Tag`, `Post`, pivot `post_tag`, factory.
  - [x] Admin CRUD kategori & tag (kategori terpakai tidak bisa dihapus, pesan jelas).
  - [x] Admin CRUD artikel: field sesuai PRD, Markdown → `body_html`, `reading_minutes` dihitung, `published_at` saat pertama terbit, sampul opsional via `MediaService`.
  - [x] `POST /admin/markdown/pratinjau` (CSRF, admin saja, throttle) mengembalikan HTML tersanitasi; tab pratinjau di form.
  - [x] Form Request + Policy; test CRUD, penghapusan kategori terpakai ditolak, pratinjau tersanitasi, otorisasi.

## T-13: Blog publik + RSS
- Status: done
- Layanan: web
- Branch: `feat/T-13-blog-publik`
- User story: US-05, US-06, US-07
- Kriteria penerimaan:
  - [x] `/blog` (paginasi 10, terbaru dulu), `/blog/kategori/{slug}`, `/blog/tag/{slug}`, `/blog/{slug}`.
  - [x] Detail: judul, tanggal, waktu baca, kategori, tag; blok kode bisa digulir horizontal di 360 px.
  - [x] Draf tidak muncul di mana pun; slug tidak ada → 404.
  - [x] `/feed`: RSS 2.0 valid, 20 artikel terbit terbaru; `<link rel="alternate">` di halaman blog.
  - [x] Test: draf tersembunyi, filter kategori/tag, struktur XML RSS valid (parse dengan `simplexml`), escape judul di XML.

---

## Fitur pendukung

## T-14: Form kontak publik
- Status: done
- Layanan: web
- Branch: `feat/T-14-form-kontak`
- User story: US-08
- Kriteria penerimaan:
  - [x] Migrasi + model `ContactMessage` (name, email, message cast `encrypted`).
  - [x] `GET/POST /kontak` dengan `ContactRequest` (nama ≤ 100, email valid ≤ 150, pesan 10–5000).
  - [x] Honeypot: terisi → respons sukses palsu, tidak disimpan. Rate limit `contact` 3/10 menit/IP.
  - [x] Error per field terhubung ke input (`aria-describedby`, `aria-invalid`); pesan sukses diumumkan (`role="status"`).
  - [x] Teks persetujuan + tautan Kebijakan Privasi; tautan LinkedIn/GitHub/email dari profil.
  - [x] Data pribadi tidak ditulis ke log.
  - [x] Test: sukses tersimpan terenkripsi (nilai mentah di DB ≠ plaintext), validasi, honeypot, throttle ke-4 → 429.

## T-15: Kotak masuk pesan + notifikasi email + retensi
- Status: done
- Layanan: web
- Branch: `feat/T-15-kotak-masuk`
- User story: US-19
- Kriteria penerimaan:
  - [x] Admin `/admin/pesan`: daftar terbaru dulu + penanda belum dibaca, jumlah belum dibaca di menu; detail (otomatis dibaca); tandai dibaca/belum; hapus dengan konfirmasi.
  - [x] Notifikasi `NewContactMessage` (queued, database queue) ke `ADMIN_NOTIFY_EMAIL`: nama pengirim, cuplikan, tautan ke panel. Gagal kirim tidak menghapus pesan.
  - [x] Konfigurasi mailer `resend`/`smtp`/`log` lewat env; `.env.example` diperbarui (tanpa nilai asli).
  - [x] `ContactMessage` memakai `MassPrunable` (> 12 bulan); `model:prune` dijadwalkan harian di `routes/console.php`.
  - [x] Test: `Notification::fake` terkirim saat pesan dibuat; prune menghapus pesan > 12 bulan dan menyisakan yang lebih baru; otorisasi.

## T-16a: Endpoint pencatatan event
- Status: done
- Layanan: service
- Branch: `feat/T-16a-event-kunjungan`
- User story: US-21
- Kriteria penerimaan:
  - [x] Migrasi `events` dan `daily_salts` sesuai ARSITEKTUR §5.2 (reversible).
  - [x] `.sqlx/` di-commit (`cargo sqlx prepare`) dan CI menjalankan `cargo sqlx prepare --check` (pasang `sqlx-cli` di workflow).
  - [x] `POST /v1/events` sesuai kontrak; validasi (`validator`) → 422 dengan `fields`.
  - [x] `visitor_hash = HMAC-SHA256(salt_hari_ini, ip ‖ user_agent)`; salt dibuat acak bila belum ada untuk hari ini (UTC), aman dari race (insert-ignore lalu select).
  - [x] Deteksi bot → `{"recorded": false}`; parse device/browser; referrer → host saja, referrer domain sendiri → null.
  - [x] IP tidak tersimpan di tabel mana pun dan tidak muncul di log (uji dengan capture `tracing`).
  - [x] Tugas retensi harian: hapus event > `EVENTS_RETENTION_DAYS` dan salt selain hari ini.
  - [x] Test: unit hash/UA/referrer; integrasi `#[sqlx::test]`: event tersimpan, bot diabaikan, dua event IP+UA sama di hari sama → hash sama, beda hari → beda; retensi.

## T-16b: Middleware kunjungan + event unduh CV
- Status: done
- Layanan: web
- Branch: `feat/T-16b-catat-kunjungan`
- User story: US-21, US-02
- Kriteria penerimaan:
  - [x] `ServiceClient::recordEvent()` sesuai kontrak.
  - [x] Middleware `RecordPageView` di grup route publik: hanya GET dengan respons 200 HTML; tidak untuk `/admin`, `/feed`, `/sitemap.xml`, `/robots.txt`, aset; dikirim lewat `defer()`; path tanpa query string.
  - [x] `/cv/unduh` mengirim event `cv_download` (bukan `pageview`).
  - [x] Service mati/timeout → halaman tetap 200, error dicatat ke log tanpa IP/UA.
  - [x] `TrustProxies` dikonfigurasi agar IP klien benar di belakang Nginx.
  - [x] Test dengan `Http::fake()`: event terkirim dengan payload benar, tidak terkirim untuk admin/404/feed, service error tidak memengaruhi respons.

## T-17a: Endpoint statistik
- Status: done
- Layanan: service
- Branch: `feat/T-17a-statistik`
- User story: US-20
- Kriteria penerimaan:
  - [x] `GET /v1/stats` sesuai kontrak: `summary`, `timeseries` (periode bernilai 0 tetap ada; week mulai Senin, month tanggal 1), `top_pages`, `referrers`, `devices`, `browsers`, `countries` (kosong).
  - [x] Validasi: `from ≤ to`, rentang ≤ 400 hari, `limit` 1–50 → 422 bila salah.
  - [x] Unique visitors per periode = jumlah unik harian.
  - [x] Test `#[sqlx::test]` dengan data seed: angka agregat tepat untuk day/week/month, batas rentang, limit.
  - [x] Query < 200 ms untuk 1 juta baris (diukur manual, dicatat di PR). Hasil: agregasi langsung 2,6–26 s → tabel ringkasan harian (`daily_stats`, `daily_visitors`, `daily_dimensions`) 10–27 ms; tulis event median 7 ms.

## T-17b: Dashboard statistik admin
- Status: done
- Layanan: web
- Branch: `feat/T-17b-dashboard`
- User story: US-20
- Kriteria penerimaan:
  - [x] `ServiceClient::stats()` + `StatsService`; `/admin?rentang=7h|30h|12b` (default 30h; 12b memakai interval month).
  - [x] Kartu ringkasan (kunjungan, pengunjung unik, unduhan CV), grafik SVG deret waktu + tabel data, top halaman, referrer, device, browser; bagian negara disembunyikan bila kosong.
  - [x] Catatan penjelasan definisi "pengunjung unik".
  - [x] Service tidak tersedia → dashboard tetap 200 dengan pesan "statistik sedang tidak tersedia".
  - [x] Grafik aksesibel (`role="img"` + `<title>`, tabel data sebagai alternatif).
  - [x] Test dengan `Http::fake()` (contoh dari `openapi.yaml`): angka tampil, rentang tak valid → default, service 503 → pesan.

---

## Polish & rilis

## T-18: SEO lengkap (Open Graph, JSON-LD, sitemap, robots)
- Status: done
- Layanan: web
- Branch: `feat/T-18-seo`
- User story: US-10
- Kriteria penerimaan:
  - [x] `<x-seo>` dilengkapi Open Graph + Twitter Card; proyek/artikel memakai gambar sampul, lainnya gambar default.
  - [x] JSON-LD `Person` (Beranda/Tentang) dan `BlogPosting` (artikel), di-escape dengan benar.
  - [x] `/sitemap.xml`: halaman statis + proyek & artikel terbit dengan `lastmod`; tanpa draf.
  - [x] `/robots.txt`: izinkan publik, blokir `/admin`, sertakan URL sitemap dari `APP_URL`.
  - [x] Setiap halaman publik punya title & description unik.
  - [x] Test: sitemap valid XML & tanpa draf; robots berisi `Disallow: /admin`; meta OG ada di detail proyek/artikel.

## T-19: Audit aksesibilitas & performa
- Status: done
- Layanan: web
- Branch: `fix/T-19-a11y-performa`
- User story: KPI Lighthouse, kebutuhan non-fungsional PRD §6
- Kriteria penerimaan:
  - [x] Lighthouse mobile ≥ 90 (4 kategori) di Beranda, `/proyek`, detail proyek, detail artikel (data dummy realistis); hasil dilampirkan di PR.
  - [x] axe DevTools tanpa pelanggaran serius/kritis di semua halaman publik dan form admin utama.
  - [x] Uji keyboard penuh + fokus terlihat; `prefers-reduced-motion` dihormati; kontras AA di dua tema.
  - [x] Tampilan 360 px, 768 px, 1280 px diperiksa di semua halaman publik.
  - [x] Cache header aset Vite & gambar (immutable, 1 tahun) dicatat untuk konfigurasi Nginx (T-20).
  - [x] Temuan diperbaiki; yang ditunda dicatat sebagai tugas baru.
- Catatan teknis: jalankan skill `review-standar-website` di akhir tugas ini.

## T-20: Infrastruktur staging/produksi & deploy
- Status: review (bagian agent selesai & diuji di container Ubuntu 24.04; sisa butuh VM & domain pemilik)
- Layanan: repo (konfigurasi server untuk web & service; tanpa perubahan kode aplikasi)
- Branch: `chore/T-20-infrastruktur`
- User story: PRD §6, Fase 6 skill alur
- Kriteria penerimaan:
  - [x] `deploy/`: konfigurasi Nginx (TLS, HSTS, cache aset, Basic Auth staging), pool PHP-FPM, unit systemd `portofolio-service` & `portofolio-queue`, cron `schedule:run`, contoh `.env.production` tanpa nilai asli.
  - [x] Script provisioning VM (Ubuntu 24.04 ARM64): paket, user DB terpisah per layanan dengan hak minimum, firewall (hanya 22/80/443; 8090 & 3306 tertutup).
  - [ ] Script backup harian (mysqldump kedua DB + `storage/app`, retensi 7 hari, salin ke Object Storage) + prosedur restore yang sudah diuji di staging. — script & prosedur selesai, restore lulus di container; ⏳ uji ulang di staging VM + rclone ke Object Storage (pemilik).
  - [x] `.github/workflows/deploy.yml`: staging otomatis dari `main`; produksi `workflow_dispatch` dengan Environment `production` yang butuh persetujuan; cek `/health` & beranda setelah deploy; prosedur rollback terdokumentasi.
  - [ ] Pemantau uptime terpasang; dokumen serah terima (`docs/OPERASIONAL.md`). — dokumen selesai; ⏳ UptimeRobot dipasang pemilik (OPERASIONAL §7).
  - [ ] Checklist Fase 6 terpenuhi; **deploy produksi hanya setelah persetujuan eksplisit pemilik**. — status per butir di OPERASIONAL §10; ⏳ deploy pertama menunggu VM, domain, dan persetujuan pemilik.
- Catatan teknis: membutuhkan akun Oracle Cloud & domain/subdomain dari pemilik (tidak dikerjakan agent tanpa akses).

## T-21: Ekspor konten lokal → impor ke server
- Status: review (diuji di Laragon + container Ubuntu 24.04 dengan MySQL 8; artisan diganti stub karena PHP 8.4 dari Launchpad tidak terjangkau saat uji)
- Layanan: repo (script lokal PowerShell + script server; tanpa perubahan kode aplikasi)
- Branch: `chore/T-21-ekspor-konten`
- Latar: hosting produksi belum tersedia; pemilik mengisi konten di lokal (Laragon) dan konten itu harus bisa dipindahkan ke staging/produksi nanti tanpa diketik ulang.
- Kriteria penerimaan:
  - [x] `scripts/ekspor-konten.ps1` membuat satu arsip berisi data tabel **konten** saja (profil, keahlian, pengalaman, pendidikan, CV, media, proyek, blog) + berkas `storage/app/public/media` & `storage/app/private/cv` + daftar migrasi + `SHA256SUMS`.
  - [x] Tidak ikut: akun admin, sesi, cache, antrean, **pesan kontak** (data pribadi pengunjung, terenkripsi dengan `APP_KEY` lokal), dan statistik service (data uji lokal).
  - [x] Daftar tabel konten satu sumber (`deploy/konten-tabel.txt`); test gagal bila ada tabel baru yang belum digolongkan konten/dikecualikan.
  - [x] `portofolio-impor-konten <env> <arsip> --ya` di server: verifikasi checksum, isi arsip (tanpa symlink/jalur aneh), SQL hanya menyentuh tabel konten, dan migrasi lokal = server; backup otomatis sebelum impor; impor DB dalam satu transaksi; berkas lama disimpan; cek kesehatan.
  - [x] Waktu (`created_at`, `published_at`) tidak bergeser walau zona waktu MySQL lokal ≠ server.
  - [x] Diuji: ekspor dari Laragon → impor ke container Ubuntu 24.04 (staging) → data & berkas identik (byte per byte); dokumentasi di `docs/OPERASIONAL.md` §12. Catatan: tampilan halaman di server nyata diverifikasi saat impor pertama ke staging.
