# Aturan Proyek: Portofolio (Monorepo Laravel + Rust)

Mewarisi aturan global perusahaan (~/.gemini/GEMINI.md). Aturan di bawah bersifat tambahan.

## Struktur
- `web/`     Laravel: website publik + panel admin. Aturan khusus: `web/AGENTS.md`
- `service/` Rust (Axum): layanan API internal. Aturan khusus: `service/AGENTS.md`
- `docs/`    PRD.md, ARSITEKTUR.md, TASKS.md, api/openapi.yaml
- `.agents/skills/` skill tim: `alur-pembuatan-website`, `review-standar-website`
- `scripts/` script setup lingkungan lokal

## Wajib dibaca
- Sebelum membuat/mengubah file di `web/`, baca `web/AGENTS.md`.
- Sebelum membuat/mengubah file di `service/`, baca `service/AGENTS.md`.
- Sebelum mengerjakan fitur, baca tugasnya di `docs/TASKS.md` dan kriteria penerimaannya.

## Aturan lintas layanan
- Komunikasi web → service HANYA lewat HTTP sesuai `docs/api/openapi.yaml`.
- Perubahan endpoint: perbarui `openapi.yaml` DULU, baru kode di kedua sisi.
- Tugas yang menyentuh dua layanan dipecah: `T-xxa` (service) dan `T-xxb` (web).
- service tidak diekspos ke internet; web memanggilnya dengan header
  `Authorization: Bearer <SERVICE_TOKEN>` (env `SERVICE_TOKEN` di kedua sisi).
- Tiap layanan punya database sendiri (`portofolio_web`, `portofolio_service`);
  dilarang mengakses database layanan lain.

## Lingkungan lokal (Windows + Laragon)
- Database: MySQL Laragon (Start All). User `root`, password kosong (lokal saja).
- Terminal: PowerShell. Jangan pakai `&&`; gunakan `;` atau perintah terpisah.
- Web:     `cd web; composer run dev`  (atau virtual host Laragon)
- Service: `cd service; cargo run`  → http://127.0.0.1:8090/health

## Produksi (lihat docs/ARSITEKTUR.md §12)
- 1 VM Linux (Oracle Cloud Always Free, ARM64): Nginx + PHP-FPM + MySQL + service (systemd).
- service bind `127.0.0.1` saja; port 8090 tidak dibuka di firewall.
- Deploy produksi hanya lewat workflow manual dengan persetujuan; secret hanya di server.

## Git
- Branch: `feat/T-xx-…`, `fix/T-xx-…`, `chore/…`. Jangan commit langsung ke `main`.
- Satu tugas = satu PR. CI (`.github/workflows`) harus hijau sebelum merge.
