# PRD: Portofolio Ryan Adi Saputra
Versi: 0.1 · Tanggal: 2026-12-08 · Pemilik: Ryan Adi Saputra · Status: Draf (menunggu Gerbang 1)

## 1. Latar belakang & tujuan
Ryan Adi Saputra berfokus di bidang Quality Assurance dan IT Support. Saat ini belum ada
satu tempat untuk menampilkan profil, hasil kerja, dan tulisannya kepada publik.

Tujuan utama: **personal branding**, yaitu membangun citra profesional di bidang QA/IT Support
lewat portofolio proyek dan artikel blog, serta memudahkan orang (rekan profesional,
rekruter, calon klien) untuk menghubungi.

Tujuan pendukung:
- Panel admin agar konten bisa dikelola sendiri tanpa menyentuh kode.
- Statistik pengunjung yang menghormati privasi (tanpa cookie pelacak dan layanan analitik pihak ketiga).
- Situs cepat: gambar proyek otomatis dioptimasi ke WebP + thumbnail.

## 2. Ukuran keberhasilan (KPI)
Baseline diukur selama 3 bulan pertama setelah rilis, lalu target ditetapkan ulang.

| KPI | Cara ukur | Target awal |
|---|---|---|
| Pesan kontak masuk per bulan | Tabel pesan kontak | Dipantau (baseline) |
| Jumlah unduhan CV per bulan | Event unduhan CV (service statistik) | Dipantau (baseline) |
| Kunjungan ke halaman proyek per bulan | Statistik kunjungan per path `/proyek/*` | Dipantau (baseline) |
| Skor Lighthouse (Performance, Accessibility, Best Practices, SEO) | Lighthouse mobile pada Beranda, daftar & detail proyek, detail artikel | ≥ 90 di semua kategori |

## 3. Pengguna & peran

| Peran | Siapa | Hak akses |
|---|---|---|
| Pengunjung (publik) | Siapa saja, tanpa login | Membaca semua halaman publik, mengunduh CV, mengirim form kontak |
| Admin | Hanya pemilik (1 akun) | Semua fitur panel admin. Akun dibuat lewat perintah artisan/seeder; **tidak ada halaman registrasi** |

Perangkat utama pengunjung: ponsel (mulai lebar 360 px) dan desktop. Admin terutama dari desktop,
tetapi panel admin tetap harus bisa dipakai di ponsel.

## 4. Ruang lingkup

### Termasuk (MVP)
**Halaman publik** (Bahasa Indonesia saja)
- Beranda: perkenalan singkat, keahlian utama, proyek unggulan, ajakan kontak.
- Tentang: profil, pengalaman kerja, pendidikan, tech stack, tombol unduh CV (PDF).
- Proyek: daftar dengan filter jenis proyek (Otomasi Test, Manual Test, IT Support, Lainnya)
  dan teknologi; halaman detail (deskripsi, peran saya, tech stack, screenshot, link demo & repo).
- Blog: daftar artikel, detail artikel, filter kategori & tag, RSS feed.
- Kontak: form (nama, email, pesan) + tautan LinkedIn, GitHub, email.
- Kebijakan Privasi.
- Mode gelap & terang, responsif mulai 360 px.
- SEO: meta tag, Open Graph, `sitemap.xml`, `robots.txt`, URL ramah (slug).

**Panel admin**
- Login email + password + 2FA (TOTP, misalnya Google Authenticator), dengan kode pemulihan.
- CRUD proyek (termasuk upload screenshot yang dioptimasi oleh service), artikel blog
  (Markdown, draf/terbit), kategori & tag blog, keahlian/tech stack, pengalaman & pendidikan,
  profil & tautan sosial, dan file CV.
- Kotak masuk pesan kontak: lihat, tandai sudah dibaca/belum, hapus.
- Notifikasi email ke admin saat ada pesan kontak baru.
- Dashboard statistik pengunjung.

**Service Rust (internal)**
- Mencatat kunjungan halaman dan event unduhan CV; menyediakan data agregat untuk dashboard.
- Mengoptimasi gambar yang diunggah menjadi WebP (lebar 1600 px) + thumbnail (800 px; foto profil 480 px) agar ponsel tidak mengunduh gambar penuh.

### Tidak termasuk (ditunda)
- Bahasa Inggris / multi-bahasa (direncanakan setelah MVP).
- Pencarian artikel, newsletter, testimoni, komentar blog.
- Balasan otomatis ke pengirim form kontak.
- Lampiran dokumen (PDF test plan, dsb.) di proyek; hanya screenshot.
- Artikel terjadwal (hanya draf/terbit).
- Multi-admin / peran selain Admin.
- Antrean asinkron untuk pemrosesan gambar.

## 5. User story & kriteria penerimaan

### Publik
- **US-01**: Sebagai pengunjung, saya ingin melihat Beranda yang ringkas agar langsung paham siapa Ryan dan apa keahliannya.
  - [ ] Menampilkan nama, profesi, dan perkenalan singkat dari data profil di admin.
  - [ ] Menampilkan keahlian yang ditandai "utama" (maks. 8).
  - [ ] Menampilkan proyek yang ditandai "unggulan" (maks. 6, sesuai urutan yang diatur admin), masing-masing tertaut ke detailnya.
  - [ ] Ada ajakan kontak (CTA) yang menuju halaman Kontak.
  - [ ] Bila belum ada proyek unggulan, bagian tersebut disembunyikan tanpa error.

- **US-02**: Sebagai pengunjung, saya ingin membaca profil lengkap dan mengunduh CV agar bisa menilai latar belakang Ryan.
  - [ ] Halaman Tentang menampilkan profil, pengalaman kerja dan pendidikan (urut terbaru dulu), serta tech stack per kelompok.
  - [ ] Tombol "Unduh CV" mengunduh PDF aktif terbaru dengan nama file rapi (mis. `CV-Ryan-Adi-Saputra.pdf`).
  - [ ] Setiap unduhan tercatat sebagai event di statistik.
  - [ ] Bila belum ada CV, tombol tidak ditampilkan.

- **US-03**: Sebagai pengunjung, saya ingin memfilter daftar proyek agar menemukan proyek yang relevan.
  - [ ] Daftar hanya menampilkan proyek berstatus terbit, dengan thumbnail WebP, judul, ringkasan, jenis, dan teknologi.
  - [ ] Bisa difilter berdasarkan jenis proyek dan/atau teknologi; filter tersimpan di query string (bisa dibagikan/di-bookmark).
  - [ ] Ada paginasi (12 per halaman) dan pesan "tidak ada proyek" bila hasil kosong.
  - [ ] Filter bisa dipakai dengan keyboard dan pembaca layar.

- **US-04**: Sebagai pengunjung, saya ingin membuka detail proyek agar memahami peran dan hasil kerja Ryan.
  - [ ] Menampilkan deskripsi (Markdown), peran saya, tech stack, galeri screenshot, link demo & repo (jika diisi; tautan eksternal dibuka dengan `rel="noopener"`).
  - [ ] Gambar memakai WebP dengan `alt` yang diisi admin, ukuran eksplisit, dan lazy-load untuk gambar di bawah layar pertama.
  - [ ] Slug yang tidak ada atau proyek draf mengembalikan 404.

- **US-05**: Sebagai pengunjung, saya ingin menelusuri artikel blog berdasarkan kategori dan tag agar menemukan topik yang saya minati.
  - [ ] Daftar artikel terbit, urut tanggal terbit terbaru, paginasi 10 per halaman.
  - [ ] Halaman per kategori dan per tag dengan URL sendiri.
  - [ ] Artikel draf tidak muncul di daftar, sitemap, atau RSS.

- **US-06**: Sebagai pengunjung, saya ingin membaca artikel dengan nyaman.
  - [ ] Konten Markdown dirender ke HTML yang **disanitasi** (HTML mentah dari Markdown tidak dieksekusi).
  - [ ] Menampilkan judul, tanggal terbit, perkiraan waktu baca, kategori, tag.
  - [ ] Blok kode memiliki penyorotan sintaks dan bisa digulir horizontal di 360 px tanpa merusak layout.
  - [ ] Slug tidak ada atau artikel draf mengembalikan 404.

- **US-07**: Sebagai pembaca, saya ingin berlangganan lewat RSS agar tahu bila ada artikel baru.
  - [ ] `/feed` (atau `/rss.xml`) menghasilkan RSS 2.0 valid berisi 20 artikel terbit terbaru.
  - [ ] Ada tautan `<link rel="alternate" type="application/rss+xml">` di halaman blog.

- **US-08**: Sebagai pengunjung, saya ingin mengirim pesan lewat form kontak agar bisa menghubungi Ryan.
  - [ ] Field nama (wajib, maks. 100), email (wajib, format valid, maks. 150), pesan (wajib, 10–5000 karakter).
  - [ ] Pesan error validasi tampil per field, terhubung ke input (aksesibel).
  - [ ] Proteksi spam: field honeypot + rate limit (mis. 3 pengiriman per 10 menit per IP); pengiriman yang tertangkap honeypot tidak disimpan.
  - [ ] Ada teks persetujuan singkat + tautan Kebijakan Privasi.
  - [ ] Setelah berhasil, tampil pesan sukses; pesan tersimpan dan admin menerima notifikasi email.
  - [ ] Bila pengiriman email gagal, pesan tetap tersimpan (kegagalan email dicatat di log tanpa isi data pribadi).
  - [ ] Tautan LinkedIn, GitHub, dan email tampil (diambil dari profil admin).

- **US-09**: Sebagai pengunjung, saya ingin memilih mode gelap atau terang.
  - [ ] Default mengikuti `prefers-color-scheme`; pilihan pengguna disimpan di `localStorage`.
  - [ ] Tidak ada kedipan tema saat halaman dimuat (FOUC).
  - [ ] Kontras warna memenuhi WCAG 2.2 AA di kedua mode.

- **US-10**: Sebagai pemilik, saya ingin situs mudah ditemukan mesin pencari dan rapi saat dibagikan.
  - [ ] Setiap halaman punya `<title>`, meta description, canonical URL unik.
  - [ ] Tag Open Graph & Twitter Card (judul, deskripsi, gambar); proyek/artikel memakai gambar sampulnya, halaman lain memakai gambar default.
  - [ ] `sitemap.xml` otomatis berisi halaman statis + proyek & artikel terbit.
  - [ ] `robots.txt` mengizinkan halaman publik dan memblokir `/admin`.
  - [ ] Data terstruktur JSON-LD: `Person` (Beranda/Tentang) dan `BlogPosting` (artikel).

- **US-11**: Sebagai pengunjung, saya ingin tahu bagaimana data saya diperlakukan.
  - [ ] Halaman Kebijakan Privasi menjelaskan data form kontak (tujuan, retensi 12 bulan, cara minta hapus) dan statistik kunjungan (tanpa cookie, IP tidak disimpan).
  - [ ] Tertaut dari footer dan form kontak.

### Admin
- **US-12**: Sebagai admin, saya ingin login aman dengan 2FA agar hanya saya yang bisa mengelola situs.
  - [ ] Login dengan email + password; setelah itu wajib kode TOTP bila 2FA aktif.
  - [ ] Admin dapat mengaktifkan 2FA (QR code + konfirmasi kode) dan mendapat kode pemulihan sekali pakai.
  - [ ] Rate limit login (mis. 5 percobaan per menit per email+IP) dan untuk input kode 2FA.
  - [ ] Pesan gagal login tidak membedakan "email tidak ada" vs "password salah".
  - [ ] Session diregenerasi setelah login; logout menghapus session.
  - [ ] Semua route `/admin/*` menolak akses tanpa login (redirect ke login) dan tidak terindeks (`noindex`).
  - [ ] Tidak ada route registrasi publik; akun dibuat lewat perintah artisan/seeder.
  - [ ] Admin dapat mengganti password (wajib memasukkan password lama).

- **US-13**: Sebagai admin, saya ingin mengelola proyek beserta screenshot-nya.
  - [ ] CRUD proyek: judul, slug (otomatis, bisa diubah, unik), ringkasan, deskripsi (Markdown), peran saya, jenis proyek, teknologi (multi-pilih dari daftar keahlian/tech stack), link demo & repo (URL valid, opsional), status draf/terbit, unggulan (ya/tidak), urutan.
  - [ ] Upload screenshot: JPG/PNG/WebP, maks. 5 MB per file, maks. 8 per proyek, teks `alt` wajib; urutan bisa diatur dan satu dipilih sebagai sampul.
  - [ ] Setiap gambar diproses service menjadi WebP 1600 px + thumbnail 800 px (foto profil: 800 px + 480 px) (proses sinkron, admin menunggu ±1–3 detik dengan indikator proses).
  - [ ] Bila service tidak tersedia/gagal, admin mendapat pesan error yang jelas dan data proyek lain tidak hilang.
  - [ ] File disimpan dengan nama acak (bukan nama asli); menghapus proyek/gambar ikut menghapus file-nya.

- **US-14**: Sebagai admin, saya ingin menulis artikel blog dengan Markdown.
  - [ ] CRUD artikel: judul, slug, ringkasan, isi Markdown, gambar sampul (opsional, ikut dioptimasi service), kategori (satu), tag (banyak), status draf/terbit.
  - [ ] Tanggal terbit terisi otomatis saat pertama kali diterbitkan.
  - [ ] Pratinjau hasil render Markdown sebelum disimpan.
  - [ ] CRUD kategori & tag; kategori yang masih dipakai tidak bisa dihapus (atau diminta konfirmasi pemindahan).

- **US-15**: Sebagai admin, saya ingin mengelola keahlian dan tech stack.
  - [ ] CRUD keahlian: nama, kelompok (mis. Testing, Tools, Bahasa, Infrastruktur/IT Support), tingkat (opsional), penanda "utama", urutan.

- **US-16**: Sebagai admin, saya ingin mengelola pengalaman kerja dan pendidikan.
  - [ ] CRUD pengalaman: posisi, perusahaan/organisasi, lokasi, tanggal mulai, tanggal selesai (kosong = "sekarang"), deskripsi.
  - [ ] CRUD pendidikan: institusi, jurusan/gelar, tahun mulai–selesai, deskripsi.
  - [ ] Validasi: tanggal selesai tidak boleh sebelum tanggal mulai.

- **US-17**: Sebagai admin, saya ingin mengunggah dan mengganti CV.
  - [ ] Upload PDF saja (validasi MIME), maks. 5 MB; versi lama diganti atau disimpan sebagai riwayat dengan satu versi aktif.

- **US-18**: Sebagai admin, saya ingin mengelola profil dan tautan sosial.
  - [ ] Field: nama, profesi/headline, perkenalan singkat, bio lengkap (Markdown), foto profil (dioptimasi service), email publik, URL LinkedIn & GitHub.

- **US-19**: Sebagai admin, saya ingin membaca dan mengelola pesan kontak.
  - [ ] Daftar pesan terbaru di atas, dengan penanda belum dibaca dan jumlah belum dibaca di menu.
  - [ ] Bisa membuka detail, menandai dibaca/belum, dan menghapus (dengan konfirmasi).
  - [ ] Email notifikasi pesan baru dikirim ke email admin (berisi nama pengirim dan cuplikan, tautan ke panel).
  - [ ] Pesan berumur lebih dari 12 bulan terhapus otomatis (job terjadwal harian).

- **US-20**: Sebagai admin, saya ingin melihat statistik pengunjung di dashboard.
  - [ ] Rentang waktu: 7 hari, 30 hari, 12 bulan.
  - [ ] Menampilkan total kunjungan & pengunjung unik per hari/minggu/bulan, halaman terpopuler, sumber referrer (domain), rasio perangkat/browser, negara (bila tersedia), jumlah unduhan CV.
  - [ ] Bila service statistik tidak tersedia, dashboard tetap tampil dengan pesan "statistik sedang tidak tersedia".

### Sistem (service Rust)
- **US-21**: Sebagai pemilik, saya ingin setiap kunjungan halaman publik tercatat tanpa melanggar privasi pengunjung.
  - [ ] Yang dicatat: path, waktu, domain referrer, jenis perangkat/browser (dari User-Agent), negara bila tersedia.
  - [ ] IP **tidak disimpan**; pengunjung unik dihitung dari hash (IP + User-Agent + salt harian yang berganti tiap hari).
  - [ ] Tidak memakai cookie pelacak; tidak perlu banner cookie.
  - [ ] Bot/crawler yang dikenali dikecualikan; halaman admin, aset, dan respons error tidak dicatat.
  - [ ] Pencatatan tidak menambah waktu respons halaman secara nyata dan kegagalan service tidak membuat halaman publik error.
  - [ ] Endpoint service hanya menerima permintaan dengan `Authorization: Bearer <SERVICE_TOKEN>`.

- **US-22**: Sebagai pemilik, saya ingin gambar yang diunggah otomatis dioptimasi.
  - [ ] Service menerima JPG/PNG/WebP, memvalidasi format dan ukuran, lalu mengembalikan WebP lebar maks. 1600 px dan thumbnail 480 px (rasio dipertahankan, tidak diperbesar bila sumber lebih kecil).
  - [ ] Metadata EXIF (termasuk lokasi GPS) dibuang.
  - [ ] Input bukan gambar / rusak / terlalu besar ditolak dengan error yang jelas tanpa membocorkan detail internal.

## 6. Kebutuhan non-fungsional
- **Keamanan (OWASP Top 10)**: HTTPS wajib di produksi; CSRF di semua form; validasi lewat Form Request; otorisasi lewat Policy/Gate; output di-escape; Markdown disanitasi; header keamanan (CSP, HSTS, X-Content-Type-Options, Referrer-Policy, frame-ancestors); cookie session `Secure`, `HttpOnly`, `SameSite=Lax`; secret 2FA disimpan terenkripsi; `APP_DEBUG=false` di produksi; service Rust hanya dapat diakses dari web (bind `127.0.0.1` / jaringan privat).
- **Data pribadi (UU PDP No. 27/2022)**: data pribadi yang dikumpulkan hanya nama, email, dan isi pesan form kontak, untuk tujuan membalas pesan; retensi 12 bulan lalu dihapus otomatis; IP pengunjung tidak disimpan; data pribadi tidak ditulis ke log; ada Kebijakan Privasi dan cara meminta penghapusan data (via email). Selama pengembangan hanya data dummy.
- **Aksesibilitas (WCAG 2.2 AA)**: HTML semantik, landmark, urutan heading benar; semua fungsi bisa dipakai dengan keyboard dan fokus terlihat; tautan "lompat ke konten"; `alt` gambar wajib; kontras ≥ 4.5:1; target sentuh ≥ 24×24 px; menghormati `prefers-reduced-motion`.
- **Performa (Core Web Vitals, mobile)**: LCP < 2,5 s, INP < 200 ms, CLS < 0,1; gambar WebP dengan `width`/`height` & lazy-load; CSS/JS via Vite dan minim JS; cache aset statis jangka panjang.
- **Responsif**: layout benar mulai lebar 360 px hingga desktop lebar.
- **Browser**: dua versi terakhir Chrome, Edge, Firefox, Safari (desktop & iOS), serta Chrome Android.
- **Kualitas kode**: pemeriksaan CI hijau (Pint, Larastan level 6, Pest, build Vite; `cargo fmt`, `clippy -D warnings`, `cargo test`, `cargo deny`).
- **Ketersediaan**: situs personal tanpa SLA formal; backup database harian minimal 7 hari ke belakang.

## 7. Integrasi & dependensi eksternal
| Integrasi | Kegunaan | Catatan |
|---|---|---|
| Email (Resend paket gratis, atau SMTP Gmail dengan App Password) | Notifikasi pesan kontak ke admin | Hanya ke email admin; tanpa domain sendiri, Resend hanya bisa mengirim ke email pemilik akun, dan itu cukup untuk kebutuhan ini |
| Aplikasi authenticator (Google Authenticator, Aegis, dll.) | 2FA TOTP admin | Standar RFC 6238; tanpa layanan pihak ketiga |
| Basis data GeoIP (opsional, mis. DB-IP Lite) | Negara pengunjung | Opsional; bila tidak dipakai, metrik negara disembunyikan |
| Hosting | Menjalankan web + service + MySQL | Lihat asumsi A-01 |
| Let's Encrypt | Sertifikat HTTPS | Gratis |

Tidak ada pembayaran, WhatsApp API, atau analitik pihak ketiga.

## 8. Asumsi, risiko, pertanyaan terbuka

### Asumsi
- **A-01 Hosting**: Oracle Cloud Always Free (VM ARM) menjalankan Nginx + PHP-FPM 8.4 + MySQL 8 + service Rust (bind `127.0.0.1`) di satu VM. Cadangan: VPS murah (±Rp70–150 rb/bulan). **Vercel tidak dipakai** karena tidak mendukung service Rust berjalan terus, MySQL, dan penyimpanan file permanen. Keputusan final di Gerbang 2.
- **A-02 Domain**: sementara memakai subdomain gratis (mis. DuckDNS) + Let's Encrypt; bisa diganti domain sendiri (mis. `.my.id`) kapan saja.
- **A-03**: Satu akun admin, dibuat lewat perintah artisan/seeder.
- **A-04**: Konten asli (foto, CV, pengalaman) diisi pemilik lewat panel admin setelah rilis; selama pengembangan hanya data dummy.
- **A-05**: PHP distandarkan ke 8.4 di `composer.json`, `web/AGENTS.md`, dan CI; port service di README diperbaiki ke 8090. Dikerjakan di tugas `chore/` terpisah sebelum fitur.
- **A-06**: Pemrosesan gambar sinkron cukup untuk volume upload satu admin.

### Risiko
| Risiko | Dampak | Mitigasi |
|---|---|---|
| Kuota/akun Oracle Free sulit didapat atau VM diambil kembali karena menganggur | Situs tidak bisa di-host/turun | Siapkan cadangan VPS murah; deploy terotomasi & backup harian agar mudah pindah |
| RAM VM kecil untuk kompilasi Rust | Build lambat/gagal di server | Build binary di CI (target ARM/x86 sesuai server), server hanya menjalankan binary |
| Spam form kontak lolos honeypot | Kotak masuk penuh | Rate limit; bisa ditambah Cloudflare Turnstile nanti |
| Service Rust mati | Upload gambar gagal, statistik hilang sementara | Web tetap berjalan (degradasi halus); pesan error jelas; monitoring health |
| Statistik tanpa cookie kurang akurat untuk pengunjung unik | KPI sedikit bias | Diterima demi privasi; dijelaskan di dashboard |

### Pertanyaan terbuka
1. Hosting final: Oracle Cloud Always Free (usulan) atau VPS berbayar? (diputuskan di Gerbang 2)
2. Penyedia email: Resend atau SMTP Gmail? (default: Resend)
3. Perlu metrik negara (GeoIP) di MVP atau ditunda? (default: opsional, boleh ditunda)
4. Tenggat rilis: belum ditentukan.
