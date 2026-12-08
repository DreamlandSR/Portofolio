---
name: alur-pembuatan-website
description: Gunakan saat memulai proyek website baru atau fitur besar - memandu dari kebutuhan, PRD, desain teknis, rencana tugas, implementasi bertahap, hingga serah terima sesuai standar perusahaan.
---

# Alur Pembuatan Website

Skill ini memastikan setiap proyek website dikerjakan dengan urutan yang jelas dan
terdokumentasi. Ikuti fase secara berurutan. Ada dua GERBANG PERSETUJUAN (setelah PRD dan
setelah desain teknis): jangan menulis kode fitur sebelum pengguna menyetujuinya.

Selalu patuhi aturan global dan aturan proyek (`AGENTS.md` di root dan di subfolder).
Jika bertentangan, aturan keamanan & data pribadi yang lebih ketat yang berlaku.

## Fase 0 — Cek konteks
1. Baca `AGENTS.md` root, lalu `web/AGENTS.md` dan/atau `service/AGENTS.md` sesuai area kerja.
2. Baca README dan folder `docs/`.
3. Jika `docs/PRD.md` dan `docs/ARSITEKTUR.md` sudah terisi dan disetujui, lanjut ke Fase 3.

## Fase 1 — Kebutuhan → PRD
Tanyakan hal yang belum jelas (satu putaran, kelompokkan pertanyaannya):
- Tujuan bisnis & ukuran keberhasilan
- Target pengguna & perangkat utama
- Daftar halaman dan fitur (wajib vs nanti)
- Peran pengguna & hak aksesnya
- Data yang dikumpulkan (adakah data pribadi?)
- Integrasi (email, pembayaran, WhatsApp, API pihak ketiga)
- Bagian mana yang dikerjakan web (Laravel) dan mana yang di service (Rust)
- Hosting, tenggat, dan anggaran

Tulis `docs/PRD.md`:

```markdown
# PRD: <Nama Proyek>
Versi: 0.1 · Tanggal: <tgl> · Pemilik: <nama>

## 1. Latar belakang & tujuan
## 2. Ukuran keberhasilan (KPI)
## 3. Pengguna & peran
## 4. Ruang lingkup
### Termasuk (MVP)
### Tidak termasuk
## 5. User story & kriteria penerimaan
- US-01: Sebagai <peran>, saya ingin <aksi> agar <manfaat>.
  - [ ] Kriteria 1 (bisa diuji)
  - [ ] Kriteria 2
## 6. Kebutuhan non-fungsional
- Keamanan, data pribadi (UU PDP), aksesibilitas (WCAG 2.2 AA),
  performa (Core Web Vitals), browser & perangkat yang didukung
## 7. Integrasi & dependensi eksternal
## 8. Asumsi, risiko, pertanyaan terbuka
```

**GERBANG 1:** tampilkan ringkasan PRD dan minta persetujuan.

## Fase 2 — Desain teknis
Tulis `docs/ARSITEKTUR.md`:
- Pembagian tanggung jawab web (Laravel) vs service (Rust) dan alasannya
- Struktur folder masing-masing layanan
- Skema database per layanan (tabel, relasi, index)
- Route halaman (web) dan endpoint API (service): method, auth, input, output
- Alur autentikasi pengguna & otorisasi per peran; autentikasi web → service
- Daftar variabel environment (tanpa nilai asli)
- Strategi test, CI/CD, dan lingkungan (local, staging, production)

Perbarui `docs/api/openapi.yaml` untuk setiap endpoint service.
Perbarui bagian Stack/Konvensi di `AGENTS.md` terkait bila ada keputusan baru.

**GERBANG 2:** minta persetujuan desain teknis sebelum menulis kode fitur.

## Fase 3 — Rencana tugas
Pecah PRD menjadi tugas kecil di `docs/TASKS.md`. Satu tugas = satu PR.
Tugas yang menyentuh dua layanan dipecah: `T-xxa` (service) lalu `T-xxb` (web).
Urutan: fondasi (layout, auth) → fitur inti → fitur pendukung → polish.

```markdown
## T-01: <judul>
- Status: todo | doing | review | done
- Layanan: web | service
- User story: US-01
- Kriteria penerimaan:
  - [ ] …
- Catatan teknis: …
```

## Fase 4 — Implementasi (ulangi per tugas)
1. Tandai tugas `doing`. Baca kriteria penerimaan dan `AGENTS.md` layanan terkait.
2. Buat branch `feat/T-xx-…` atau `fix/T-xx-…`.
3. Tulis/perbarui test sesuai kriteria penerimaan (Pest untuk web, `cargo test` untuk service).
4. Implementasi dengan perubahan sekecil mungkin, mengikuti pola yang ada.
5. Jalankan pemeriksaan layanan terkait sampai lolos:
   - web: `php vendor/bin/pint --test`, `php vendor/bin/phpstan analyse`, `php vendor/bin/pest`, `npm run build`
   - service: `cargo fmt --check`, `cargo clippy --all-targets -- -D warnings`, `cargo test`
6. Cek cepat: validasi input, otorisasi, aksesibilitas, tampilan 360 px.
7. Perbarui dokumentasi bila perilaku/konfigurasi berubah.
8. Tandai tugas `review` dan laporkan:

```markdown
### Laporan T-xx
- Yang dikerjakan: …
- File utama yang berubah: …
- Hasil pemeriksaan: format ✅/❌ · analisis ✅/❌ · test ✅/❌ (n lulus) · build ✅/❌
- Kriteria penerimaan: [x] … [ ] …
- Belum diuji / asumsi / risiko: …
- Usulan pesan commit: feat(web|service): …
```

Jangan mengerjakan beberapa tugas sekaligus kecuali diminta.

## Fase 5 — QA & review
- Jalankan skill `review-standar-website` sebelum merge/rilis.
- Uji di staging: alur utama, form, error state, perangkat mobile.
- Minta UAT/persetujuan pemilik produk.

## Fase 6 — Rilis & serah terima
- [ ] Semua tugas MVP `done` dan lolos review
- [ ] Env produksi diset di server (bukan di repo); `APP_DEBUG=false`
- [ ] Backup DB & rencana rollback siap; migrasi diuji di staging
- [ ] HTTPS, header keamanan, sitemap, robots.txt, Kebijakan Privasi aktif
- [ ] service hanya dapat diakses dari web (tidak terbuka ke internet)
- [ ] Monitoring/error tracking terpasang
- [ ] README, CHANGELOG, dan dokumen serah terima lengkap
- [ ] Deploy produksi HANYA setelah persetujuan eksplisit

## Aturan umum
- Jika kebutuhan berubah, perbarui PRD/TASKS (dan openapi.yaml) dulu, baru kode.
- Jangan memakai data pribadi nyata; gunakan data dummy.
- Jujur tentang apa yang belum dikerjakan atau belum diuji.
- Terminal pengguna adalah Windows PowerShell: jangan memakai `&&`.
