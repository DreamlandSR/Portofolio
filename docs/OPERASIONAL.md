# Operasional & Serah Terima — Portofolio

Dokumen untuk pemilik/operator: cara memasang server, deploy, rollback, backup/restore, dan
menangani insiden. Rincian desain ada di `docs/ARSITEKTUR.md` §12; berkas konfigurasi di `deploy/`.

> **Aturan tetap:** deploy produksi hanya setelah persetujuan eksplisit pemilik (GitHub
> Environment `production` dengan *required reviewer*). Rahasia hanya di server dan di GitHub
> Secrets — tidak pernah di repo.

## 1. Gambaran produksi

```
Internet ──443/80──▶ Nginx ──FastCGI──▶ PHP-FPM (pool per lingkungan) ──▶ MySQL (127.0.0.1)
                       │                        │
                       │                        └─HTTP + Bearer──▶ service Rust (127.0.0.1:8090/8091)
                       └─ /build/assets, /storage/media (statis, cache 1 tahun)
```

| Hal | Production | Staging |
|---|---|---|
| Domain | `<domain>` (+ `www` → apex) | `staging.<domain>` (Basic Auth, `noindex`) |
| Direktori | `/srv/portofolio/production` | `/srv/portofolio/staging` |
| User sistem | `portofolio-production` | `portofolio-staging` |
| Socket PHP-FPM | `/run/php/portofolio-production.sock` | `/run/php/portofolio-staging.sock` |
| Service | `portofolio-service@production` (127.0.0.1:8090) | `portofolio-service@staging` (127.0.0.1:8091) |
| Queue | `portofolio-queue@production` | `portofolio-queue@staging` |
| DB | `portofolio_web`, `portofolio_service` | `portofolio_web_staging`, `portofolio_service_staging` |
| Data | asli | **dummy saja** |

Isi `/srv/portofolio/<env>/`:

```
current -> releases/20261210093000-a1b2c3d   # rilis aktif (symlink, diganti atomik)
releases/<waktu>-<sha>/                       # 5 rilis terakhir; web/, service/, bin/service, REVISION
shared/web.env, shared/service.env            # root:portofolio-<env> 0640, rahasia acak dari provision
shared/storage/                               # storage Laravel (media, CV, log, sesi) — dibagi antar rilis
shared/cargo-target/                          # cache build Rust (build berikutnya ±20 detik)
```

Berkas lain di VM: `/etc/portofolio/deploy.conf` (REPO_URL, DOMAIN), `/etc/portofolio/deploy_key`
(opsional, deploy key read-only), `/root/.my-portofolio-backup.cnf` (user DB backup),
`/root/portofolio-staging-basic-auth.txt`, `/etc/cron.d/portofolio`, `/var/backups/portofolio/`.

Script yang dipasang ke `/usr/local/sbin/`: `portofolio-deploy`, `portofolio-rollback`,
`portofolio-backup`, `portofolio-restore`, `portofolio-impor-konten` (sumber: `deploy/scripts/`); daftar
tabel konten di `/usr/local/share/portofolio/konten-tabel.txt`.

## 2. Yang perlu disiapkan pemilik

- [ ] Akun Oracle Cloud (Always Free) dan VM **Ampere A1** (ARM64), Ubuntu **24.04**, 4 OCPU / 24 GB.
- [ ] Domain; DNS `A` (dan `AAAA` bila ada IPv6) untuk `<domain>`, `www.<domain>`, `staging.<domain>` → IP publik VM.
- [ ] Email untuk Let's Encrypt.
- [ ] Akun Resend (API key) + alamat email penerima notifikasi pesan kontak.
- [ ] Bucket Oracle Object Storage + *Customer Secret Key* (S3-compatible) untuk salinan backup.
- [ ] Akun pemantau uptime (mis. UptimeRobot, gratis).
- [ ] Pengelola kata sandi untuk menyimpan `APP_KEY` produksi (wajib untuk membaca backup pesan kontak).

## 3. Pemasangan pertama (sekali)

1. **Oracle Cloud**
   - Buat VM (Ubuntu 24.04, Ampere A1), unggah public key SSH Anda.
   - *Security List / NSG* subnet: ingress TCP **80** dan **443** dari `0.0.0.0/0` (22 sudah ada).
     Jangan buka 8090/8091/3306.
2. **DNS**: arahkan tiga nama di atas ke IP VM, tunggu sampai `dig +short <domain>` benar.
3. **Provisioning** (di VM):
   ```bash
   sudo apt-get update && sudo apt-get install -y git
   git clone https://github.com/<pemilik>/Portofolio.git ~/Portofolio
   cd ~/Portofolio
   sudo bash deploy/scripts/provision.sh --domain <domain> --email <email-anda> \
        --repo https://github.com/<pemilik>/Portofolio.git
   ```
   - Repo **privat**: pakai `--repo git@github.com:<pemilik>/Portofolio.git`, buat deploy key
     read-only (`sudo ssh-keygen -t ed25519 -N "" -f /etc/portofolio/deploy_key`), tambahkan
     `/etc/portofolio/deploy_key.pub` di GitHub → Settings → Deploy keys (tanpa write access).
   - Script aman dijalankan ulang; rahasia yang sudah ada tidak diganti.
   - Yang dipasang: Nginx, PHP 8.4-FPM, MySQL 8, Node 22, Composer, Rust, certbot, rclone,
     unattended-upgrades; user & DB per lingkungan (hak minimum); env acak; TLS; firewall
     (iptables bawaan image Oracle, atau ufw); systemd; cron; sudoers untuk user `deploy`.
4. **Rahasia yang diisi manual**:
   ```bash
   sudo nano /srv/portofolio/production/shared/web.env   # RESEND_API_KEY, ADMIN_NOTIFY_EMAIL, SITE_DESCRIPTION
   ```
   Lalu simpan nilai `APP_KEY` produksi di pengelola kata sandi Anda.
5. **GitHub Actions**
   - Buat SSH key khusus deploy di komputer Anda: `ssh-keygen -t ed25519 -f deploy_portofolio -N ""`.
     Isi `deploy_portofolio.pub` ke `/home/deploy/.ssh/authorized_keys` di VM.
   - Settings → Environments:
     - `staging`: secrets `SSH_HOST`, `SSH_PRIVATE_KEY` (isi `deploy_portofolio`), `SSH_KNOWN_HOSTS`
       (hasil `ssh-keyscan -t ed25519 <ip-vm>`), `STAGING_BASIC_AUTH` (isi
       `/root/portofolio-staging-basic-auth.txt`); variable `SITE_URL=https://staging.<domain>`.
     - `production`: secrets `SSH_HOST`, `SSH_PRIVATE_KEY`, `SSH_KNOWN_HOSTS`; variable
       `SITE_URL=https://<domain>`; **Required reviewers = pemilik**; *Deployment branches*: `main`.
   - Hapus file `deploy_portofolio` lokal setelah disalin ke GitHub.
   - **Nyalakan saklar deploy**: Settings → Secrets and variables → Actions → *Variables* (tingkat
     repo) → `DEPLOY_AKTIF` = `true`. Tanpa ini workflow *deploy* selalu dilewati — sengaja,
     agar `main` tidak merah selama server belum ada. Set `false` untuk menghentikan semua deploy.
6. **Deploy pertama**: Actions → *deploy* → Run workflow → `staging`, ref `main`. Setelah hijau,
   ulangi untuk `production` (menunggu persetujuan Anda).
7. **Akun admin** (produksi; staging boleh memakai data dummy):
   ```bash
   sudo -u portofolio-production php /srv/portofolio/production/current/web/artisan admin:create
   ```
   Masuk ke `/admin`, aktifkan 2FA, isi profil, unggah CV — atau **impor konten yang sudah diisi di
   laptop** (§12).
8. **Backup ke Object Storage** (lihat §6) dan **pemantau uptime** (lihat §7).

## 4. Deploy

| Lingkungan | Pemicu | Persetujuan |
|---|---|---|
| staging | otomatis setelah CI `web` & `service` hijau di `main` | tidak |
| production | manual: Actions → *deploy* → Run workflow → `production` + ref (SHA/tag) | **wajib** (reviewer environment) |

Yang dilakukan `portofolio-deploy <env> <ref>` di VM:
1. Ambil kode → direktori rilis baru (mode file 640/750; `www-data` hanya bisa membaca).
2. `composer install --no-dev`, `npm ci && npm run build`, `cargo build --release --locked`.
3. `php artisan migrate --force`, `php artisan optimize`.
4. Pindah symlink `current` (atomik) → reload PHP-FPM, restart service & queue.
5. Cek `/health` service + beranda HTTPS. **Gagal → otomatis kembali ke rilis sebelumnya** (exit 1).

Gagal sebelum langkah 4 (build/migrasi): rilis aktif tidak tersentuh. Lalu workflow mengecek
dari luar: `/`, `/up`, `/sitemap.xml` = 200 dan header HSTS ada.

Deploy manual dari VM (mis. saat GitHub bermasalah): `sudo portofolio-deploy production <sha>`.
Riwayat: `/var/log/portofolio-deploy.log`.

**Migrasi**: buat migrasi yang kompatibel mundur (tambah kolom dulu, hapus di rilis berikutnya),
karena rollback otomatis hanya mengembalikan kode. Service menjalankan migrasinya sendiri saat start.

## 5. Rollback

```bash
sudo portofolio-rollback production            # ke rilis tepat sebelum yang aktif
sudo portofolio-rollback production 20261210093000-a1b2c3d   # ke rilis tertentu
ls /srv/portofolio/production/releases         # daftar rilis (5 terakhir)
```

Bila rilis yang dibatalkan membawa migrasi yang tidak kompatibel dengan kode lama, **sebelum**
rollback jalankan:
```bash
sudo -u portofolio-production php /srv/portofolio/production/current/web/artisan migrate:rollback --step=1
```
Untuk kerusakan data: pulihkan dari backup (§6).

## 6. Backup & restore

- **Jadwal**: setiap hari 02:30 UTC (`/etc/cron.d/portofolio`) → `portofolio-backup production`.
- **Isi**: dump `portofolio_web` & `portofolio_service` + arsip `storage/app` (media, CV) + `SHA256SUMS`.
  `web.env` **tidak** ikut (berisi rahasia) — karena itu `APP_KEY` wajib disimpan pemilik.
- **Lokasi**: `/var/backups/portofolio/production/<waktu>/` (root, 0700), retensi 7 hari; salinan ke
  remote rclone `portofolio-backup:` (retensi 7 hari). Log: `/var/log/portofolio-backup.log`.

**Menyiapkan salinan terenkripsi ke Oracle Object Storage** (sekali, sebagai root):
```bash
sudo rclone config
#  1) remote "oci" : type s3, provider Other, endpoint
#     https://<namespace>.compat.objectstorage.<region>.oraclecloud.com, access/secret = Customer Secret Key
#  2) remote "portofolio-backup" : type crypt, remote "oci:<bucket>/portofolio", password acak
#     (simpan password crypt di pengelola kata sandi — tanpa itu backup tidak bisa dibuka)
sudo portofolio-backup production && sudo rclone ls portofolio-backup:production | head
```

**Restore**:
```bash
# dari salinan luar VM (bila perlu)
sudo rclone copy portofolio-backup:production/<waktu> /var/backups/portofolio/restore/<waktu>
sudo portofolio-restore production /var/backups/portofolio/restore/<waktu> --ya
```
Alur: verifikasi checksum → mode pemeliharaan → hentikan service & queue → impor DB → ganti
`storage/app` (yang lama disimpan sebagai `app.sebelum-restore-*`) → nyalakan → cek kesehatan.
Script menolak backup dari lingkungan lain (nama DB tidak cocok) dan checksum yang rusak.

**Uji restore berkala (tiap 3 bulan), di staging dengan data staging sendiri** — jangan memulihkan
backup produksi ke staging (data pribadi):
```bash
sudo portofolio-backup staging
sudo portofolio-restore staging /var/backups/portofolio/staging/<waktu> --ya
```
Catat tanggal & hasil uji di bawah.

| Tanggal | Lingkungan | Hasil | Oleh |
|---|---|---|---|
| 2026-12-10 | container uji (Ubuntu 24.04) | lulus: pesan terenkripsi, tabel service, media kembali | agent (T-20) |
| _belum_ | staging VM | | |

## 7. Pemantauan & log

- **Uptime** (UptimeRobot, interval 5 menit): monitor HTTPS `https://<domain>/` (kata kunci
  `Portofolio`) dan `https://<domain>/up`; notifikasi ke email pemilik. Staging tidak perlu.
- **Log**:
  | Komponen | Perintah |
  |---|---|
  | Laravel | `sudo tail -f /srv/portofolio/production/shared/storage/logs/laravel-$(date -u +%F).log` |
  | Service | `sudo journalctl -u portofolio-service@production -f` |
  | Queue | `sudo journalctl -u portofolio-queue@production -f` |
  | Nginx | `/var/log/nginx/portofolio-production.{access,error}.log` |
  | Deploy / backup | `/var/log/portofolio-deploy.log`, `/var/log/portofolio-backup.log` |
- **Status cepat**: `systemctl status 'portofolio-*' nginx php8.4-fpm mysql --no-pager`
- Error tracking (mis. Sentry) belum dipasang; keputusan pemilik (opsional).

## 8. Pemeliharaan rutin

| Kapan | Tugas |
|---|---|
| otomatis | Pembaruan keamanan Ubuntu (unattended-upgrades), perpanjangan TLS (timer certbot + reload Nginx), backup harian, retensi pesan kontak 12 bulan, retensi event statistik 400 hari |
| bulanan | Cek ruang disk (`df -h`, `du -sh /srv/portofolio/*/shared/cargo-target`), cek email UptimeRobot, `sudo apt-get upgrade` + reboot bila diminta |
| 3 bulan | Uji restore di staging (§6), perbarui Rust (`sudo RUSTUP_HOME=/opt/rustup CARGO_HOME=/opt/cargo /opt/cargo/bin/rustup update stable`) |
| tahunan | Ganti `SERVICE_TOKEN` (sama di `web.env` & `service.env`, lalu restart service & reload PHP-FPM), tinjau akun admin & Deploy keys |

## 9. Penanganan insiden

| Gejala | Langkah |
|---|---|
| Situs 5xx setelah deploy | `sudo portofolio-rollback production`; lihat log Laravel |
| Statistik/upload gambar error, situs tetap jalan | `systemctl status portofolio-service@production`; `journalctl -u ...`; restart |
| Disk penuh | hapus rilis lama (`releases/`), `cargo clean` dengan `CARGO_TARGET_DIR=/srv/portofolio/<env>/shared/cargo-target`, cek `storage/logs` |
| Sertifikat kedaluwarsa | `sudo certbot renew && sudo systemctl reload nginx`; cek port 80 terbuka |
| Dugaan kebocoran rahasia | ganti `APP_KEY`* / password DB / `SERVICE_TOKEN` / API key Resend, cabut SSH & Deploy key |
| **Kebocoran data pribadi** | Hentikan sumbernya, simpan bukti (log), lalu **dalam 3×24 jam** beri tahu subjek data (pengirim pesan) dan lembaga pelindungan data sesuai UU PDP Pasal 46: data apa, kapan, bagaimana, dan langkah penanganan |

\* Mengganti `APP_KEY` membuat pesan kontak lama tidak terbaca; ekspor dulu bila perlu.

## 10. Checklist Fase 6 (rilis)

| Butir | Status |
|---|---|
| Semua tugas MVP `done` & lolos review | ✅ T-01 – T-19 (T-20 menunggu VM) |
| Env produksi di server, `APP_DEBUG=false` | ✅ dibuat `provision.sh` (`APP_DEBUG=false`, `APP_ENV=production`) |
| Backup DB & rencana rollback; migrasi diuji di staging | ✅ diuji di container; ⏳ ulangi di staging VM |
| HTTPS, header keamanan, sitemap, robots, Kebijakan Privasi | ✅ konfigurasi siap; ⏳ verifikasi di domain asli |
| Service tidak terbuka ke internet | ✅ bind loopback + firewall + Security List |
| Monitoring/error tracking | ⏳ UptimeRobot dipasang pemilik (§7) |
| README, CHANGELOG, dokumen serah terima | ✅ |
| Deploy produksi hanya dengan persetujuan eksplisit | ✅ Environment `production` + required reviewer (diatur pemilik) |

## 11. Hasil uji lokal (T-20)

Diuji di container Ubuntu 24.04 (systemd, x86_64) dengan sertifikat CA lokal pengganti Let's Encrypt
dan firewall dilewati (`--skip-tls --skip-firewall`):

- `provision.sh` lulus dari keadaan kosong dan saat dijalankan ulang (rahasia tidak dibuat ulang).
- Deploy staging & production lewat user `deploy` + sudoers; build pertama ±4–5 menit, berikutnya ±40 detik.
- Rilis rusak (beranda 500) → otomatis kembali ke rilis sebelumnya (rilis rusak aktif ±25 detik selama cek ulang).
- Rollback manual, validasi input (lingkungan, ref), sudo `deploy` terbatas pada dua script.
- Backup & restore staging lulus; restore menolak tanpa `--ya`, backup lingkungan lain, dan checksum rusak.
- Nginx: HTTP→HTTPS, `www`→apex, Basic Auth staging, HSTS + header aplikasi, gzip, cache 1 tahun
  untuk aset & media, `.env`/`.git`/`storage/cv` tertutup; port publik hanya 80/443.
- Queue memproses notifikasi; scheduler berjalan; `systemd-analyze security`: service 3.6, queue 4.2 (OK).

Belum teruji (butuh VM & domain asli): ARM64, certbot sungguhan, iptables image Oracle, rclone ke
Object Storage, GitHub Actions end-to-end, UptimeRobot.

## 12. Memindahkan konten dari laptop (T-21)

Konten yang diisi di situs lokal (Laragon) bisa dipindahkan ke staging/produksi tanpa diketik ulang.

**Yang ikut:** profil, keahlian, pengalaman, pendidikan, CV, proyek, artikel, kategori, tag (tabel di
`deploy/konten-tabel.txt`) + gambar & berkas CV yang dirujuk database.
**Yang tidak ikut:** akun admin (buat dengan `admin:create`), sesi, cache, antrean, **pesan kontak**
(data pribadi pengunjung), dan statistik kunjungan.

1. **Di laptop** (PowerShell, Laragon menyala):
   ```powershell
   cd C:\Project\Portofolio
   git pull
   powershell -ExecutionPolicy Bypass -File scripts\ekspor-konten.ps1
   ```
   Hasil: `ekspor\konten-<waktu>.tar.gz` (diabaikan git). Arsip berisi CV & data profil — jangan
   dibagikan.
2. **Samakan versi:** server harus menjalankan commit yang **migrasinya sama** dengan laptop (impor
   menolak bila berbeda). Biasanya cukup: laptop di `main` terbaru dan `main` sudah ter-deploy.
3. **Kirim & impor** — staging dulu, lalu produksi:
   ```powershell
   scp ekspor\konten-<waktu>.tar.gz ubuntu@<ip-vm>:/tmp/
   ```
   ```bash
   sudo portofolio-impor-konten staging /tmp/konten-<waktu>.tar.gz --ya
   # cek https://staging.<domain>, lalu:
   sudo portofolio-impor-konten production /tmp/konten-<waktu>.tar.gz --ya
   shred -u /tmp/konten-<waktu>.tar.gz
   ```
4. Hapus juga arsip di laptop bila tidak diperlukan lagi.

Yang dilakukan `portofolio-impor-konten`:
- Menolak arsip yang memuat symlink, jalur `..`, berkas tak dikenal, checksum salah, berkas di luar
  `SHA256SUMS`, atau SQL selain `INSERT` ke tabel konten; menolak bila migrasi berbeda.
- **Backup otomatis** (`portofolio-backup <env>`) sebelum mengubah apa pun.
- Mode pemeliharaan → hapus + isi ulang tabel konten dalam **satu transaksi** (gagal = tidak ada yang
  berubah), sebagai user DB aplikasi yang hanya berhak atas database web.
- Folder gambar & CV lama disimpan sebagai `*.sebelum-impor-<waktu>` (hapus setelah dicek).
- Cache dibersihkan, keluar dari pemeliharaan, cek kesehatan.

Impor **mengganti seluruh konten** di server. Kalau sudah ada konten yang diisi langsung di server,
ekspor dari laptop akan menimpanya — pilih satu tempat mengisi konten. Untuk membatalkan: pulihkan
backup yang dibuat otomatis (§6).

Waktu terbit/dibuat tidak bergeser walau MySQL laptop memakai WIB dan server UTC: ekspor memakai
`--skip-tz-utc`, sehingga nilai ditulis persis seperti yang dibaca Laravel.
