# Portofolio

Monorepo website Portofolio:

| Folder | Isi |
|---|---|
| `web/` | Laravel: website publik + panel admin |
| `service/` | Rust (Axum): layanan API internal |
| `docs/` | PRD, arsitektur, daftar tugas, kontrak API (`api/openapi.yaml`) |
| `.agents/skills/` | Skill agent: `alur-pembuatan-website`, `review-standar-website` |
| `.github/workflows/` | CI: web, service, api (lint OpenAPI), infra (shellcheck, nginx -t), secrets; `deploy` (staging otomatis, produksi dengan persetujuan) |
| `scripts/` | Script setup lingkungan lokal, demo sementara (Cloudflare Quick Tunnel), ekspor konten ke server |
| `deploy/` | Konfigurasi server (Nginx, PHP-FPM, systemd, cron) + script provisioning, deploy, rollback, backup, restore |

Aturan untuk agent AI ada di `AGENTS.md` (root), `web/AGENTS.md`, dan `service/AGENTS.md`.

## Prasyarat (Windows)

- Laragon (PHP 8.4, Composer, Node 22, MySQL 8) — klik **Start All**
- Git
- Rust (rustup) + **Visual Studio Build Tools** (workload "Desktop development with C++")

## Setup pertama kali

Dari PowerShell, di folder root proyek:

```powershell
powershell -ExecutionPolicy Bypass -File scripts\setup.ps1
```

Script ini akan:
1. Memeriksa prasyarat
2. Memasang aturan global agent ke `~/.gemini/GEMINI.md` (jika belum ada)
3. Membuat database `portofolio_web` dan `portofolio_service` di MySQL Laragon
4. Membuat proyek Laravel di `web/` + Pest + Larastan, mengatur `.env` ke MySQL
5. Membuat proyek Rust di `service/` + dependensi + test awal
6. Menjalankan semua pemeriksaan dan menampilkan ringkasan

Script aman dijalankan ulang. Tambahkan `-InstallCargoTools` untuk ikut memasang `cargo-deny`.
Jika MySQL Anda memakai password: `-DbPassword "rahasia"`.

## Setup untuk anggota tim (setelah clone)

```powershell
git clone <url-repo> Portofolio
cd Portofolio
powershell -ExecutionPolicy Bypass -File scripts\setup.ps1
```

## Menjalankan

```powershell
# Terminal 1
cd web
composer run dev

# Terminal 2
cd service
cargo run        # http://127.0.0.1:8090/health
```

## Demo sementara lewat internet (gratis, tanpa akun)

Untuk menunjukkan situs lokal ke orang lain (mis. perekrut) tanpa server, pakai Cloudflare Quick Tunnel:

```powershell
winget install --id Cloudflare.cloudflared   # sekali saja, lalu buka PowerShell baru
powershell -ExecutionPolicy Bypass -File scripts\demo-tunnel.ps1             # berhenti otomatis setelah 120 menit
powershell -ExecutionPolicy Bypass -File scripts\demo-tunnel.ps1 -Menit 30   # atau tentukan sendiri
```

Script mencetak alamat `https://….trycloudflare.com` (berubah setiap dijalankan). Selama demo:
- `web\.env` diubah ke mode aman (`APP_DEBUG=false`, `APP_ENV=production`) dan **dipulihkan otomatis** saat
  berhenti (Ctrl+C). Bila jendela tertutup paksa: `scripts\demo-tunnel.ps1 -Pulihkan`.
- Panel admin, form kontak, dan semua permintaan tulis **diblokir** (`scripts\demo-router.php`), sehingga
  tidak ada data pribadi pengunjung yang terkumpul. Buka dengan `-IzinkanKontak` / `-IzinkanAdmin` bila perlu.
- **Semua isi situs lokal (termasuk CV yang diunggah) terlihat publik** — pakai data dummy atau data yang
  memang siap dipublikasikan. Laptop harus tetap menyala; bukan pengganti hosting produksi.

Uji mode demo tanpa membuka ke internet: `scripts\demo-tunnel.ps1 -TanpaTunnel -Menit 5`.

## Memindahkan konten ke server

Konten yang diisi di lokal bisa dipindahkan ke staging/produksi: `scripts\ekspor-konten.ps1` membuat
arsip, lalu `sudo portofolio-impor-konten <env> <arsip> --ya` di server. Lihat `docs/OPERASIONAL.md` §12.

## Pemeriksaan sebelum PR

```powershell
# web/
php vendor/bin/pint --test
php vendor/bin/phpstan analyse --memory-limit=1G
php vendor/bin/pest
npm run build

# service/
cargo fmt --check
cargo clippy --all-targets -- -D warnings
cargo test

# root (bila docs/api berubah)
npx --yes @redocly/cli@2.88.0 lint --config docs/api/redocly.yaml docs/api/openapi.yaml
```

## Deploy & operasional

Server: 1 VM Oracle Cloud (Ubuntu 24.04 ARM64) dengan lingkungan `staging` dan `production`.
Pemasangan, deploy, rollback, backup/restore, dan penanganan insiden: **`docs/OPERASIONAL.md`**.

- Staging ter-deploy otomatis setelah CI hijau di `main`.
- Produksi: GitHub Actions → *deploy* → Run workflow → `production` — **butuh persetujuan pemilik**.
- Rahasia hanya di server (`/srv/portofolio/<env>/shared/*.env`) dan GitHub Secrets.

## Alur kerja dengan agent

1. Mulai proyek/fitur: minta agent memakai skill **alur-pembuatan-website**.
2. Kerjakan satu tugas dari `docs/TASKS.md` per sesi, di branch `feat/T-xx-...`.
3. Sebelum PR: minta agent menjalankan skill **review-standar-website**.
4. Buat PR → CI hijau → review manusia → merge.
