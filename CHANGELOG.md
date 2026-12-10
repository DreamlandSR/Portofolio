# Changelog

Format mengikuti [Keep a Changelog](https://keepachangelog.com/id-ID/1.1.0/); versi mengikuti
[Semantic Versioning](https://semver.org/lang/id/).

## [Belum dirilis] — 1.0.0 (MVP)

### Ditambahkan
- **Situs publik**: Beranda, Tentang (pengalaman, pendidikan, keahlian, unduh CV), daftar & detail
  proyek dengan filter, blog (kategori, tag, RSS + halaman penjelasan), form kontak dengan
  persetujuan & rate limit, Kebijakan Privasi; tema terang/gelap (T-02, T-10, T-11, T-13, T-14).
- **Panel admin**: login + 2FA TOTP, kelola profil, keahlian, pengalaman, pendidikan, CV, proyek
  & screenshot, artikel (Markdown + pratinjau), kategori, tag, kotak masuk pesan dengan notifikasi
  email & retensi 12 bulan, dasbor statistik pengunjung (T-03 – T-09, T-12, T-15, T-17b).
- **Service Rust**: autentikasi token, optimasi gambar ke WebP + thumbnail, pencatatan kunjungan
  anonim (hash harian, tanpa IP), statistik dengan ringkasan harian (T-04a, T-08a, T-16a, T-17a).
- **SEO**: Open Graph, Twitter Card, JSON-LD (`Person`, `BlogPosting`), sitemap, robots (T-18).
- **Infrastruktur**: konfigurasi Nginx/PHP-FPM/systemd, provisioning VM, deploy dengan rilis atomik
  & rollback otomatis, backup harian + restore, workflow deploy dengan persetujuan produksi,
  CI `infra`, dokumen `docs/OPERASIONAL.md` (T-20).
- **Pindah konten**: `scripts/ekspor-konten.ps1` (laptop) + `portofolio-impor-konten` (server) untuk
  memindahkan konten lokal ke staging/produksi tanpa akun admin, pesan kontak, maupun statistik (T-21).

### Keamanan & privasi
- CSP dengan nonce, HSTS, header keamanan; service hanya di loopback dengan token; pesan kontak
  dienkripsi; data kunjungan tanpa IP; data pribadi tidak masuk log (T-02, T-04a, T-14, T-16a).

### Performa & aksesibilitas
- Lighthouse mobile 97–99 / 100 / 100 / 100; axe-core tanpa pelanggaran di halaman publik & admin;
  thumbnail 800 px untuk ponsel, font WOFF2 lokal, target sentuh ≥ 24 px (T-19).
