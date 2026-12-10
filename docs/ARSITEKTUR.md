# Arsitektur: Portofolio
Versi: 0.1 · Tanggal: 2026-12-08 · Mengacu: `docs/PRD.md` v0.1 · Status: Draf (menunggu Gerbang 2)

## 1. Gambaran umum

```
                    Internet (HTTPS 443)
                           │
                 ┌─────────▼──────────┐
                 │ Nginx (TLS, cache  │
                 │ aset, header HSTS) │
                 └─────────┬──────────┘
                           │ FastCGI
                 ┌─────────▼──────────┐   HTTP 127.0.0.1:8090    ┌──────────────────┐
                 │ web/ Laravel 13    │ ───────────────────────► │ service/ Rust    │
                 │ PHP-FPM 8.4        │  Bearer SERVICE_TOKEN    │ Axum             │
                 │ + queue worker     │                          │ (tidak publik)   │
                 │ + scheduler (cron) │                          └────────┬─────────┘
                 └─────────┬──────────┘                                   │
                           │                                              │
                 ┌─────────▼──────────┐                         ┌─────────▼─────────┐
                 │ MySQL: portofolio_ │                         │ MySQL: portofolio_│
                 │ web                │                         │ service           │
                 └────────────────────┘                         └───────────────────┘
          storage/app/public (gambar WebP) ── dilayani langsung oleh Nginx
          storage/app/private (CV PDF) ── hanya lewat GET /cv/unduh (Laravel)
```

## 2. Pembagian tanggung jawab

| Area | web (Laravel) | service (Rust) | Alasan |
|---|---|---|---|
| Halaman publik, SEO, RSS, sitemap | ✅ | – | Rendering HTML server-side (Blade) cepat dan ramah SEO |
| Panel admin, login + 2FA, CRUD konten | ✅ | – | Ekosistem Laravel (Fortify, Form Request, Policy) matang untuk ini |
| Form kontak, email notifikasi, retensi pesan | ✅ | – | Data pribadi tetap di satu layanan dan satu database |
| Penyimpanan file (gambar, CV) | ✅ | – | Hanya web yang punya disk; service **stateless** terhadap file |
| Pencatatan kunjungan & unduhan CV | Mengirim event | ✅ Menyimpan & mengagregasi | Beban tulis/agregasi terpisah dari DB konten; IP diproses dan di-hash di satu tempat |
| Statistik dashboard | Menampilkan | ✅ Menghitung | Query agregat di database milik service |
| Optimasi gambar (WebP + thumbnail) | Upload & simpan hasil | ✅ Decode, resize, encode | Pemrosesan gambar di Rust cepat dan hemat memori dibanding PHP GD/Imagick |

Prinsip:
- Web → service hanya lewat HTTP sesuai `docs/api/openapi.yaml`, melalui satu kelas `App\Services\ServiceClient`.
- **Degradasi halus**: bila service mati, halaman publik tetap tampil (event kunjungan dibuang), dashboard
  menampilkan "statistik sedang tidak tersedia", dan upload gambar gagal dengan pesan jelas.

## 3. Keputusan teknis utama

| # | Keputusan | Alternatif yang ditolak |
|---|---|---|
| K-01 | **Hosting**: 1 VM Oracle Cloud Always Free (Ampere A1, Ubuntu 24.04 LTS). Cadangan: VPS murah dengan susunan yang sama | Vercel (tidak bisa menjalankan Rust/MySQL/penyimpanan permanen); PaaS gratis (tidur saat idle, tanpa jaringan privat) |
| K-02 | **Auth admin**: Laravel Fortify (headless) + view Blade sendiri; 2FA TOTP + kode pemulihan; registrasi dimatikan; admin dibuat lewat `php artisan admin:create` (interaktif) | Breeze/Jetstream (terlalu banyak scaffolding), auth buatan sendiri (berisiko) |
| K-03 | **Frontend**: Blade + Tailwind 4 + JS vanilla minimal (toggle tema, menu mobile, pratinjau Markdown). Urutan gambar memakai input angka + radio sampul (tanpa JS, ramah keyboard). Filter proyek memakai form GET biasa (berfungsi tanpa JS) | Livewire/Inertia/SPA (lebih berat, tidak perlu untuk situs konten) |
| K-04 | **Markdown**: `league/commonmark` dengan `html_input=strip`, `allow_unsafe_links=false`; highlight sintaks server-side (`tempest/highlight`). HTML hasil render disimpan di kolom `*_html` saat konten disimpan | Render setiap request (boros); highlight.js di klien (menambah JS) |
| K-05 | **Grafik dashboard**: komponen Blade yang menghasilkan SVG + tabel data (aksesibel, tanpa library JS) | Chart.js (tambahan ±200 KB JS) |
| K-06 | **Pencatatan kunjungan**: server-side. Middleware `RecordPageView` di grup route publik mengirim event lewat `defer()` (setelah respons terkirim; di PHP-FPM koneksi klien ditutup lebih dulu), timeout 2 detik, error ditelan dan dicatat ke log tanpa IP/UA. Kunjungan admin yang login tidak dicatat | Beacon JS (tidak jalan tanpa JS, perlu endpoint publik baru) |
| K-07 | **Hash pengunjung**: dihitung di service: `HMAC-SHA256(salt_harian, ip ‖ 0x1F ‖ user_agent)` (pemisah mencegah tabrakan). Salt acak dibuat per hari (UTC) dan **salt kemarin dihapus** sehingga hash tidak bisa dibalik atau dikaitkan antarhari. IP tidak pernah disimpan atau di-log | Hash di web (salt tersebar di dua tempat) |
| K-08 | **Pengunjung unik per minggu/bulan** = jumlah pengunjung unik harian (konsekuensi salt harian). Dijelaskan di dashboard | Cookie/ID persisten (melanggar keputusan privasi PRD) |
| K-09 | **Optimasi gambar**: sinkron. Web mengirim multipart ke `POST /v1/images/optimize`; service mengembalikan JSON berisi dua WebP (base64). Web menyimpan file dengan nama UUID | Service menulis ke disk bersama (melanggar batas layanan); antrean (ditunda di PRD) |
| K-10 | **Encoding WebP lossy** (kualitas 82) memakai crate `webp` (libwebp); decode/resize memakai crate `image`. Orientasi EXIF diterapkan lalu semua metadata dibuang (re-encode). Resize CatmullRom; alpha PNG dipertahankan; JPEG tanpa marker EOI ditolak (decoder toleran terhadap file terpotong) | WebP lossless bawaan `image` (file jauh lebih besar untuk foto) |
| K-11 | **Email**: Laravel Mail, mailer `resend` (default) atau `smtp` (Gmail App Password), dipilih lewat env. Dikirim lewat **queue database** + worker systemd | Kirim sinkron (memperlambat form, gagal kirim = error) |
| K-12 | **Retensi**: `ContactMessage` memakai trait `MassPrunable` (> 12 bulan) via `model:prune` harian. Service menghapus event > 400 hari dan salt lama lewat tugas Tokio terjadwal | Hapus manual |
| K-13 | **GeoIP** (negara) **ditunda** ke setelah MVP; kolom `country` sudah disiapkan (nullable), dashboard menyembunyikan metrik bila kosong | Masuk MVP (tambah dependensi & lisensi database GeoIP) |
| K-14 | **CSP dengan nonce**: middleware `SecurityHeaders` membuat nonce per request (`Vite::useCspNonce`); skrip anti-FOUC tema memakai nonce | `unsafe-inline` |

## 4. Struktur folder

### web/ (Laravel)
```
web/
├─ app/
│  ├─ Actions/Fortify/            # aksi Fortify (UpdateUserPassword, dll.)
│  ├─ Console/Commands/           # CreateAdmin (admin:create)
│  ├─ Enums/                      # ProjectType, PublishStatus, SkillGroup, MediaCollection
│  ├─ Http/
│  │  ├─ Controllers/
│  │  │  ├─ Public/               # Home, About, Cv, Project, Blog, Feed, Contact, Sitemap, Privacy
│  │  │  └─ Admin/                # Dashboard, Project, ProjectImage, Post, Category, Tag,
│  │  │                           # Skill, Experience, Education, Profile, Cv, Message,
│  │  │                           # Security, MarkdownPreview
│  │  ├─ Middleware/              # SecurityHeaders, RecordPageView, EnsureTwoFactorEnabled
│  │  └─ Requests/                # ContactRequest, Admin/*Request
│  ├─ Models/                     # User, Profile, Skill, Project, Media, Category, Tag, Post,
│  │                              # Experience, Education, CvFile, ContactMessage
│  ├─ Notifications/              # NewContactMessage (queued)
│  ├─ Policies/                   # satu Policy per model admin (semua cek Gate `admin`)
│  ├─ Providers/                  # AppServiceProvider, FortifyServiceProvider
│  ├─ View/Components/            # komponen berkelas, mis. SiteHeader (menu dari config/portofolio.php)
│  └─ Services/
│     ├─ ServiceClient.php        # SATU-SATUNYA klien HTTP ke service Rust
│     ├─ MarkdownRenderer.php
│     ├─ MediaService.php         # upload → ServiceClient::optimizeImage → simpan → Media
│     ├─ ProjectService.php, PostService.php, CvService.php
│     ├─ ContactService.php
│     └─ StatsService.php         # memanggil /v1/stats, menangani service tidak tersedia
├─ database/{migrations,factories,seeders}/   # seeder dummy untuk lokal/staging
├─ resources/
│  ├─ css/app.css                 # Tailwind 4, token warna terang/gelap
│  ├─ js/app.js, theme.js, nav.js, confirm.js, busy.js, copy.js, admin/markdown-preview.js
│  └─ views/
│     ├─ components/layouts/{public,admin,auth}.blade.php   # dipakai sebagai <x-layouts.public>
│     ├─ components/              # seo, site-header, site-footer, theme-toggle, project-card, chart-bar, ...
│     ├─ public/{home,about,projects/,blog/,contact,privacy}.blade.php
│     ├─ admin/...
│     └─ feeds/{rss,sitemap}.blade.php
├─ routes/{web.php, admin.php, console.php}
└─ tests/{Feature/Public, Feature/Admin, Unit}
```

### service/ (Rust)
```
service/
├─ migrations/                    # sqlx, reversible (*.up.sql / *.down.sql)
├─ .sqlx/                         # metadata query offline (di-commit, untuk CI)
├─ src/
│  ├─ main.rs                     # startup: env, tracing, pool, migrasi, retensi, serve
│  ├─ lib.rs                      # pub fn app(state: AppState) -> Router
│  ├─ config.rs                   # Config dari env (SERVICE_TOKEN: SecretString)
│  ├─ state.rs                    # AppState { pool, token, image_semaphore, limits }
│  ├─ auth.rs                     # middleware Bearer (perbandingan constant-time)
│  ├─ error.rs                    # AppError (thiserror) → IntoResponse {error:{code,message}}
│  ├─ routes/{mod,health,events,stats,images}.rs
│  ├─ domain/
│  │  ├─ visitor.rs               # salt harian + HMAC hash
│  │  ├─ user_agent.rs            # deteksi bot, device, browser (pola sederhana)
│  │  ├─ referrer.rs              # ambil host, buang referrer internal
│  │  ├─ image.rs                 # decode, orientasi, resize, encode WebP
│  │  └─ stats.rs                 # pengelompokan periode day/week/month (Senin, tanggal 1)
│  ├─ repo/{events,salts,stats}.rs  # events.rs juga memperbarui ringkasan harian
│  └─ jobs/retention.rs           # tiap jam: hapus event > EVENTS_RETENTION_DAYS & salt selain hari ini
└─ tests/{health,auth,events,stats,images}.rs + tests/fixtures/
```
Catatan: `app()` akan berubah signature menjadi `app(state)`; test `health.rs` ikut disesuaikan.

## 5. Skema database

### 5.1 `portofolio_web` (MySQL 8, utf8mb4)
Tabel bawaan Laravel: `users`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens` (tidak dipakai, dibiarkan).

| Tabel | Kolom utama | Index / relasi |
|---|---|---|
| `users` | id, name, email, password, is_admin (bool, default false), `two_factor_secret` (text, terenkripsi Fortify), `two_factor_recovery_codes` (text, terenkripsi), `two_factor_confirmed_at`, remember_token, timestamps | unique(email) |
| `profiles` (1 baris) | id, name, headline, intro (≤ 500), bio_md, bio_html, public_email, linkedin_url, github_url, timestamps | – |
| `skills` | id, name, slug, `group` (enum PHP `SkillGroup`: testing/tools/bahasa/infrastruktur/lainnya), level (tinyint 1–5, null), is_primary (bool), sort_order, timestamps | unique(slug); index(group, sort_order); index(is_primary) |
| `projects` | id, title, slug, summary (≤ 300), description_md, description_html, role (text), `type` (enum `ProjectType`: otomasi_test/manual_test/it_support/lainnya), demo_url, repo_url, `status` (draft/published), is_featured, sort_order, published_at, timestamps | unique(slug); index(status, type); index(is_featured, sort_order) |
| `project_skill` | project_id FK cascade, skill_id FK cascade | PK(project_id, skill_id); index(skill_id) |
| `media` | id, mediable_type, mediable_id, `collection` (screenshots/cover/photo), path, thumb_path, width, height, size_bytes, alt (≤ 200), is_cover, sort_order, timestamps | index(mediable_type, mediable_id, collection, sort_order) |
| `categories` | id, name, slug, timestamps | unique(slug) |
| `tags` | id, name, slug, timestamps | unique(slug) |
| `posts` | id, category_id FK **restrict**, title, slug, excerpt (≤ 300), body_md, body_html, reading_minutes, status, published_at, timestamps | unique(slug); index(status, published_at) |
| `post_tag` | post_id FK cascade, tag_id FK cascade | PK(post_id, tag_id); index(tag_id) |
| `experiences` | id, position, organization, location, started_on (date), ended_on (date, null = sekarang), description_md, description_html, timestamps | index(started_on) |
| `educations` | id, institution, degree, start_year, end_year (null), description, timestamps | index(start_year) |
| `cv_files` | id, path, size_bytes, is_active, timestamps | index(is_active) — tepat satu aktif dijaga di `CvService` (transaksi) |
| `contact_messages` | id, name, email, message (ketiganya **cast `encrypted`**, tipe text), read_at, timestamps | index(created_at) untuk prune; index(read_at) |

Relasi: `Project` ↔ `Skill` (many-to-many, sebagai "teknologi"); `Project`/`Post`/`Profile` → `Media` (polimorfik);
`Post` → `Category` (many-to-one); `Post` ↔ `Tag` (many-to-many).

### 5.2 `portofolio_service` (MySQL 8)

| Tabel | Kolom | Index |
|---|---|---|
| `events` | id (bigint), `kind` (enum 'pageview','cv_download'), path (varchar 255, tanpa query string), referrer_host (varchar 255, null), device (enum 'desktop','mobile','tablet','other'), browser (varchar 32), country (char 2, null), visitor_hash (binary 32), occurred_at (datetime UTC), occurred_on (date, generated stored dari occurred_at) | index(occurred_on, kind); index(kind, occurred_on, path); index(occurred_on, visitor_hash) |
| `daily_salts` | day (date, PK), salt (binary 32), created_at | – (hanya baris hari ini dipertahankan) |
| `daily_stats` | day (PK), pageviews, unique_visitors (jumlah unik harian), cv_downloads | ringkasan harian, diperbarui dalam transaksi yang sama dengan event |
| `daily_visitors` | day, visitor_hash (PK keduanya) | `INSERT IGNORE` menentukan pengunjung baru hari itu (aman dari race) |
| `daily_dimensions` | dimension (enum path/referrer/device/browser/country), day, value (varchar 255, `utf8mb4_bin`; referrer langsung = `''`), pageviews | PK(dimension, day, value) |

`/v1/stats` membaca tabel ringkasan harian, bukan `events` mentah: agregasi langsung butuh 2,6 s (30 hari) hingga 26 s (400 hari) untuk 1 juta event di MySQL lokal, sedangkan dari ringkasan 10–27 ms (T-17a). Pencatatan event + pembaruan ringkasan: median 7 ms. Retensi menghapus ringkasan dengan batas yang sama dengan event.

## 6. Route halaman (web)

### Publik (middleware: `web`, `RecordPageView`, `SecurityHeaders`)
| Method | Path | Keterangan | US |
|---|---|---|---|
| GET | `/` | Beranda (route `beranda`) | US-01 |
| GET | `/tentang` | Tentang | US-02 |
| GET | `/cv/unduh` | Unduh CV aktif (event `cv_download`; tanpa event `pageview`) | US-02 |
| GET | `/proyek?jenis=&teknologi[]=&page=` | Daftar + filter (`teknologi[]` = slug keahlian; ATAU dalam teknologi, DAN dengan jenis; nilai tidak dikenal diabaikan; hasil filter `noindex`) | US-03 |
| GET | `/proyek/{project:slug}` | Detail (404 jika draf) | US-04 |
| GET | `/blog?page=` | Daftar artikel | US-05 |
| GET | `/blog/kategori/{category:slug}` | Per kategori | US-05 |
| GET | `/blog/tag/{tag:slug}` | Per tag | US-05 |
| GET | `/blog/{post:slug}` | Detail (404 jika draf) | US-06 |
| GET | `/blog/rss` | Penjelasan cara berlangganan + alamat feed (slug artikel `rss` dicadangkan) | US-07 |
| GET | `/feed` | RSS 2.0 (`application/rss+xml`, tanpa XSLT: sudah dihapus di Chrome 158 dan diberi peringatan di Edge) | US-07 |
| GET | `/kontak` | Form kontak | US-08 |
| POST | `/kontak` | Kirim pesan (`throttle:contact`: 3 pesan diterima/10 menit/IP via `Limit::after`, salah isi tidak dihitung; plus 20 POST/10 menit/IP; honeypot `website` → sukses palsu, tidak disimpan) | US-08 |
| GET | `/kebijakan-privasi` | Kebijakan Privasi (route `privasi`) | US-11 |
| GET | `/sitemap.xml` | Sitemap | US-10 |
| GET | `/robots.txt` | Robots (route, agar URL sitemap mengikuti `APP_URL`) | US-10 |

### Autentikasi (Fortify, prefix `admin`, `throttle:login` 5/menit per email+IP)
`GET/POST /admin/login` · `POST /admin/logout` · `GET/POST /admin/two-factor-challenge` ·
`POST/DELETE /admin/user/two-factor-authentication` · `POST /admin/user/confirmed-two-factor-authentication` ·
`GET/POST /admin/user/two-factor-recovery-codes` · `PUT /admin/user/password` · `GET/POST /admin/user/confirm-password`.
Fitur registrasi, reset password via email, verifikasi email, update profil, dan passkey **dimatikan** (`config/fortify.php`). Login/2FA/konfirmasi password memakai view Blade sendiri di `resources/views/auth/`.

### Admin (middleware: `auth`, `EnsureTwoFactorEnabled`, `SecurityHeaders`; header `X-Robots-Tag: noindex`; setiap aksi `Gate::authorize`)
| Method | Path | Keterangan | US |
|---|---|---|---|
| GET | `/admin` | Dashboard statistik `?rentang=7h|30h|12b` | US-20 |
| GET | `/admin/keamanan` | Ganti password, aktifkan 2FA, kode pemulihan | US-12 |
| GET | `/admin/keamanan/kode-pemulihan` | Lihat kode pemulihan (`password.confirm`) | US-12 |
| resource | `/admin/proyek` | index, create, store, edit, update, destroy | US-13 |
| POST | `/admin/proyek/{project}/gambar` | Upload 1 screenshot (→ service) | US-13 |
| PATCH | `/admin/proyek/{project}/gambar` | Ubah urutan, sampul & alt semua screenshot (satu form, tanpa JS) | US-13 |
| DELETE | `/admin/media/{media}` | Hapus file + baris (alt diubah lewat form pemiliknya) | US-13/14/18 |
| resource | `/admin/artikel` | CRUD artikel (+ upload sampul) | US-14 |
| POST | `/admin/markdown/pratinjau` | Render Markdown → HTML tersanitasi | US-14 |
| resource | `/admin/kategori`, `/admin/tag` | CRUD (kategori terpakai ditolak dengan pesan + FK `restrict`; tag terpakai boleh dihapus, tautan ikut lepas) | US-14 |
| resource | `/admin/keahlian` | CRUD keahlian | US-15 |
| resource | `/admin/pengalaman`, `/admin/pendidikan` | CRUD | US-16 |
| GET/POST | `/admin/cv` | Daftar riwayat, upload PDF | US-17 |
| PATCH/DELETE | `/admin/cv/{cvFile}` | Jadikan aktif / hapus | US-17 |
| GET/PUT | `/admin/profil` | Profil & tautan sosial (+ foto) | US-18 |
| GET | `/admin/pesan` | Kotak masuk (jumlah belum dibaca di menu lewat view composer) | US-19 |
| GET | `/admin/pesan/{message}` | Detail (otomatis tandai dibaca) | US-19 |
| PATCH | `/admin/pesan/{message}/status` | Tandai dibaca/belum | US-19 |
| DELETE | `/admin/pesan/{message}` | Hapus | US-19 |

## 7. Endpoint API (service)
Kontrak lengkap ada di `docs/api/openapi.yaml`. Semua endpoint selain `/health` wajib memakai `Authorization: Bearer <SERVICE_TOKEN>`.
Format error seragam: `{"error": {"code": "...", "message": "..."}}` tanpa detail internal.

| Method | Path | Input | Output | Dipanggil oleh |
|---|---|---|---|---|
| GET | `/health` | – | `200 ok` | Monitoring |
| POST | `/v1/events` | JSON `{kind, path, referrer?, user_agent, ip, occurred_at?}` | `202 {"recorded": bool}` (false bila bot/diabaikan) | `RecordPageView`, `CvController` |
| GET | `/v1/stats` | Query `from`, `to` (tanggal, maks. 400 hari), `interval` (day/week/month), `limit` (1–50, default 10) | `200` ringkasan, deret waktu, halaman teratas, referrer, device, browser, negara | `StatsService` |
| POST | `/v1/images/optimize` | multipart `file` (JPG/PNG/WebP ≤ 6 MB, ≤ 40 MP), `max_width?` (default 1600), `thumb_width?` (default 480; web mengirim 800 untuk sampul/screenshot dan 480 untuk foto — lihat `MediaCollection::thumbWidth()`) | `200 {full, thumb}`: tiap varian {width, height, size_bytes, data_base64} | `MediaService` |

Batas service: body maksimum 7 MB khusus endpoint gambar (64 KB untuk lainnya); maksimal 2 proses gambar paralel
(semaphore, kerja berat di `spawn_blocking`); timeout request 30 detik; `503 busy` bila antrean penuh.

## 8. Autentikasi & otorisasi

### Pengguna → web
1. `POST /admin/login` (Fortify): rate limit 5/menit per email+IP; pesan gagal generik; session diregenerasi.
2. Bila 2FA sudah dikonfirmasi → redirect ke `/admin/two-factor-challenge` (TOTP 6 digit atau kode pemulihan; rate limit 5/menit).
3. Bila 2FA **belum** aktif (login pertama) → middleware `EnsureTwoFactorEnabled` hanya mengizinkan `/admin/keamanan` sampai 2FA dikonfirmasi.
4. Session: driver `database`, cookie `Secure` (produksi), `HttpOnly`, `SameSite=Lax`, lifetime 120 menit; aksi sensitif (nonaktifkan 2FA, lihat kode pemulihan) memakai `password.confirm`.
5. Otorisasi: kolom `users.is_admin` + Gate `admin`; setiap model punya Policy yang memanggil Gate tersebut, dan setiap aksi controller memanggil `Gate::authorize(...)`. Lapisan ini disiapkan untuk aturan proyek dan kebutuhan multi-peran di masa depan, walaupun admin hanya satu.

### Web → service
- Header `Authorization: Bearer <SERVICE_TOKEN>` (≥ 32 byte acak, sama di kedua `.env`).
- Service membandingkan token secara constant-time; gagal → `401` tanpa detail.
- Service bind ke `127.0.0.1:8090`; port tidak dibuka di firewall (OCI Security List + iptables).
- Timeout klien: event 2 detik, stats 5 detik, gambar 20 detik; event tidak di-retry, stats/gambar tidak di-retry otomatis (admin bisa ulangi).

## 9. Variabel environment (tanpa nilai asli)

### web/.env
| Variabel | Contoh / keterangan |
|---|---|
| `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL` | produksi: `APP_ENV=production`, `APP_DEBUG=false` |
| `APP_LOCALE=id` | |
| `SITE_DESCRIPTION` | opsional; meta description default (`config/portofolio.php`) |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE=portofolio_web`, `DB_USERNAME`, `DB_PASSWORD` | user DB produksi khusus, hak hanya ke `portofolio_web` |
| `SESSION_DRIVER=database`, `SESSION_SECURE_COOKIE`, `SESSION_LIFETIME=120` | |
| `QUEUE_CONNECTION=database` | |
| `FILESYSTEM_DISK=public` | |
| `SERVICE_URL=http://127.0.0.1:8090`, `SERVICE_TOKEN` | |
| `MAIL_MAILER` (`resend`/`smtp`/`log`), `RESEND_API_KEY`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | lokal: `log`; **produksi wajib `resend`/`smtp`** (mailer `log` menulis isi email berdata pribadi ke log; aplikasi memberi peringatan di log bila terjadi) |
| `ADMIN_NOTIFY_EMAIL` | tujuan notifikasi pesan kontak |
| `TRUSTED_PROXIES` | `127.0.0.1` (Nginx) agar IP klien benar; dibaca `config/trustedproxy.php` (aman untuk `config:cache`). Kosong = header X-Forwarded-* diabaikan |
| `LOG_CHANNEL`, `LOG_LEVEL` | produksi: `daily`, `warning` |

### service/.env
| Variabel | Default / keterangan |
|---|---|
| `SERVICE_ADDR` | `127.0.0.1:8090` |
| `DATABASE_URL` | `mysql://<user>:<pass>@127.0.0.1:3306/portofolio_service` |
| `SERVICE_TOKEN` | wajib; service menolak start bila kosong atau < 32 karakter |
| `RUST_LOG` | `info,tower_http=info` |
| `IMAGE_MAX_BYTES` | `6291456` |
| `IMAGE_MAX_PIXELS` | `40000000` |
| `IMAGE_CONCURRENCY` | `2` |
| `IMAGE_WEBP_QUALITY` | `82` |
| `EVENTS_RETENTION_DAYS` | `400` (1–3650) |
| `SITE_HOSTS` | host situs sendiri, dipisah koma (mis. `contoh.id,www.contoh.id`); referrer dari host ini (dan subdomainnya) dibuang. Kosong = tidak ada yang dibuang |
| `SQLX_OFFLINE` | `true` di CI (memakai `.sqlx/`) |

## 10. Dependensi baru (diverifikasi saat tugas terkait: ada di registri, aktif, lolos `composer audit`/`cargo deny`)
- **web**: `laravel/fortify`, `league/commonmark` (sudah ikut Laravel), `tempest/highlight`, `bacon/bacon-qr-code` & `pragmarx/google2fa` (dependensi Fortify; Fortify 1.44 juga membawa `laravel/passkeys` + `web-auth/webauthn-lib`, terpasang tetapi fiturnya nonaktif). Pengiriman lewat Resend membutuhkan `resend/resend-php`.
- **service**: `sqlx` (mysql, runtime-tokio, tls-rustls, macros, migrate, time), `secrecy`, `thiserror`, `validator`, `time`, `image` (jpeg, png, webp), `webp`, `hmac`, `sha2`, `rand`, `base64`, `subtle`, fitur `multipart` di `axum`. `webp` mengompilasi libwebp (C), sehingga butuh compiler C (MSVC sudah jadi prasyarat di Windows; `build-essential` di Linux). Lisensi BSD-3 mungkin perlu ditambahkan di `deny.toml`.

## 11. Strategi test
| Lapisan | web | service |
|---|---|---|
| Unit | `MarkdownRenderer` (sanitasi XSS, tautan `javascript:`), enum, perhitungan waktu baca | `visitor` (hash, salt), `user_agent` (bot/device/browser), `referrer`, `image` (resize, rasio, tidak upscale, EXIF hilang) |
| Fitur/integrasi | Pest per US: halaman publik (200/404 draf), filter, form kontak (validasi, honeypot, throttle, notifikasi `Notification::fake`), login + 2FA, akses admin tanpa login → redirect, setiap CRUD + otorisasi. `Http::fake()` untuk `ServiceClient` (sukses, 401, 5xx, timeout) | `app(state).oneshot(...)` dengan `#[sqlx::test]` (DB MySQL sementara): auth 401, validasi 422, event tersimpan tanpa IP, bot diabaikan, agregasi stats, optimasi gambar dengan fixture JPG/PNG/WebP + file rusak + terlalu besar |
| Kontrak | Contoh request/response di `openapi.yaml` dipakai sebagai fixture `Http::fake` | Test respons memastikan bentuk JSON sesuai `openapi.yaml` |
| Manual / staging | Lighthouse mobile ≥ 90, axe DevTools, uji keyboard, tampilan 360 px, mode gelap/terang | – |

Target cakupan: semua kriteria penerimaan PRD punya minimal satu test otomatis, kecuali yang ditandai "manual".

## 12. CI/CD & lingkungan

### CI (GitHub Actions, sudah ada; penyesuaian di tugas chore)
- `web.yml`: PHP **8.4** (sebelumnya 8.3); langkah lain tetap.
- `service.yml`: tambah service container MySQL 8 + `DATABASE_URL` untuk `#[sqlx::test]`; set `SQLX_OFFLINE=true` untuk kompilasi; langkah `sqlx migrate run` + `cargo sqlx prepare --check` (sejak T-16a; `sqlx-cli` 0.9.1 di-cache).
- `secrets.yml`: tetap (pemindai secret).

### Lingkungan
| Lingkungan | Lokasi | Catatan |
|---|---|---|
| local | Windows + Laragon; `composer run dev` + `cargo run` | DB `portofolio_web` & `portofolio_service`, `MAIL_MAILER=log`, data dummy dari seeder |
| staging | VM yang sama, vhost `staging.<domain>`, DB `*_staging`, service port `127.0.0.1:8091` | Data dummy; dilindungi HTTP Basic Auth di Nginx + `noindex` |
| production | VM Oracle Cloud Always Free (Ubuntu 24.04, ARM64) | Nginx + PHP-FPM 8.4 + MySQL 8 + systemd unit: `portofolio-service@production`, `portofolio-queue@production`; cron `schedule:run`. Batas upload: Nginx `client_max_body_size 8m`, PHP `upload_max_filesize=8M`, `post_max_size=8M` (CV ≤ 5 MB, gambar ≤ 6 MB) |

### Cache & kompresi Nginx (hasil audit T-19, diterapkan di T-20)
- **Kompresi**: `gzip on` (atau brotli bila tersedia) untuk `text/html text/css application/javascript application/json application/xml application/rss+xml image/svg+xml text/plain`, `gzip_vary on`, `gzip_min_length 1024`. Tanpa kompresi CSS 74 KB menunda FCP ±1 detik di Lighthouse mobile.
- **Aset Vite** `/build/assets/` (nama ber-hash): `Cache-Control: public, max-age=31536000, immutable`, `access_log off`.
- **Media** `/storage/media/` (nama UUID, tidak pernah ditimpa — gambar baru = file baru): `Cache-Control: public, max-age=31536000, immutable`.
- **Jangan** cache lama untuk `/storage/cv/`, `/build/manifest.json`, `/favicon.ico`, `/og-default.png` (nama tetap): cukup `max-age=86400`.
- HTML tidak di-cache oleh Nginx (berisi nonce CSP & token CSRF).
- `/robots.txt` & `/sitemap.xml` dilayani Laravel (route), jangan buat `location = /robots.txt` statis.
- Hasil audit lokal (Nginx disimulasikan dengan proxy gzip + header di atas): Lighthouse mobile Performance 97–99, Accessibility/Best Practices/SEO 100 di Beranda, `/proyek`, detail proyek, detail artikel.

### Deploy
- Berkas: `deploy/` (Nginx, PHP-FPM, systemd, cron, contoh env, script); prosedur lengkap di `docs/OPERASIONAL.md`.
- Workflow `deploy.yml` (aktif hanya bila repo variable `DEPLOY_AKTIF=true`): staging otomatis setelah CI `web` & `service` hijau di `main`; produksi hanya `workflow_dispatch` dengan GitHub Environment `production` yang **membutuhkan persetujuan** (Fase 6). Actions SSH sebagai user `deploy` yang hanya boleh menjalankan `sudo portofolio-deploy|portofolio-rollback`.
- Rilis per direktori: `/srv/portofolio/<env>/releases/<waktu>-<sha>` + symlink `current` (atomik); `.env` & `storage` di `shared/`. Langkah: `git archive` → `composer install --no-dev` → `npm ci && npm run build` → `cargo build --release --locked` (cache target di `shared/`) → `migrate --force` → `optimize` → pindah symlink → reload PHP-FPM, restart service & queue → cek `/health` + beranda HTTPS. Cek gagal → otomatis kembali ke rilis sebelumnya.
- Isolasi: user sistem per lingkungan (`portofolio-production`, `portofolio-staging`), pool PHP-FPM & unit systemd terpisah (`portofolio-service@<env>`, `portofolio-queue@<env>`, dengan pengerasan systemd); user DB per layanan per lingkungan dengan hak hanya pada DB-nya.
- Rollback: `portofolio-rollback <env> [rilis]` (5 rilis disimpan); migrasi tidak di-rollback otomatis, jadi migrasi dibuat kompatibel mundur.
- Backup harian 02:30 UTC: `mysqldump` kedua DB + arsip `storage/app` + SHA256SUMS, 7 hari di VM dan disalin ke Oracle Object Storage lewat remote rclone `crypt` (terenkripsi di sisi klien). `web.env` tidak ikut; `APP_KEY` disimpan pemilik. Restore: `portofolio-restore` (menolak backup lingkungan lain & checksum rusak).
- Monitoring: UptimeRobot ke beranda & `/up`; log Laravel `daily` (14 hari) + journald untuk service & queue. Error tracking (Sentry) opsional, belum dipasang.
- CI `infra.yml`: shellcheck script `deploy/`, actionlint, `nginx -t` untuk vhost.

## 13. Risiko teknis & mitigasi
| Risiko | Mitigasi |
|---|---|
| Upload gambar besar menghabiskan memori | Batas byte & piksel (`image::Limits`), semaphore 2, `spawn_blocking` |
| `defer()` gagal atau service lambat memperlambat halaman | Dikirim setelah respons; timeout 2 detik; error ditelan |
| `sqlx::query!` butuh DB saat kompilasi | `.sqlx/` di-commit + `SQLX_OFFLINE=true` |
| Arsitektur ARM64 di VM | Semua dependensi mendukung aarch64; build dilakukan di VM |
| Kuota Oracle Free tidak didapat | Susunan VM identik di VPS murah; tidak ada ketergantungan layanan khusus Oracle selain backup (bisa diganti) |
