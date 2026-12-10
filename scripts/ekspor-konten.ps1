<#
.SYNOPSIS
  Ekspor konten situs lokal (Laragon) menjadi satu arsip untuk diimpor ke server (T-21).

.DESCRIPTION
  Isi arsip konten-<waktu>.tar.gz:
    konten.sql      data tabel konten (deploy\konten-tabel.txt), hanya pernyataan INSERT
    migrations.txt  daftar migrasi lokal (server menolak impor bila berbeda)
    MANIFEST        waktu, commit git, jumlah baris per tabel, jumlah berkas
    storage\media   gambar (web\storage\app\public\media)
    storage\cv      berkas CV (web\storage\app\private\cv)
    SHA256SUMS      checksum semua berkas di atas

  Hanya berkas yang dirujuk tabel media & cv_files yang ikut.
  TIDAK ikut: akun admin, sesi, cache, antrean, pesan kontak (data pribadi pengunjung),
  dan statistik service (data uji lokal).

  Impor di server (lihat docs\OPERASIONAL.md "Memindahkan konten dari laptop"):
    scp ekspor\konten-<waktu>.tar.gz ubuntu@<server>:/tmp/
    sudo portofolio-impor-konten staging /tmp/konten-<waktu>.tar.gz --ya

  Arsip berisi CV dan data profil: simpan di tempat aman dan hapus setelah diimpor.

.PARAMETER Keluaran
  Folder hasil (default: ekspor\ di root proyek; diabaikan git).

.PARAMETER Database
  Nama database sumber (default: DB_DATABASE di web\.env). Untuk uji dengan database lain.

.EXAMPLE
  powershell -ExecutionPolicy Bypass -File scripts\ekspor-konten.ps1
#>
param(
    [string]$Keluaran = "",
    [ValidatePattern("^[A-Za-z0-9_]*$")][string]$Database = ""
)

$ErrorActionPreference = "Stop"
$Root = Split-Path -Parent $PSScriptRoot
$Web = Join-Path $Root "web"
$EnvFile = Join-Path $Web ".env"
$DaftarTabel = Join-Path $Root "deploy\konten-tabel.txt"
$Utf8NoBom = New-Object System.Text.UTF8Encoding($false)
if (-not $Keluaran) { $Keluaran = Join-Path $Root "ekspor" }

function Step([string]$m) { Write-Host ""; Write-Host "==> $m" -ForegroundColor Cyan }
function Ok([string]$m)   { Write-Host "    [OK] $m" -ForegroundColor Green }
function Warn([string]$m) { Write-Host "    [!]  $m" -ForegroundColor Yellow }

function Get-EnvValue([string]$Key, [string]$Default = "") {
    $baris = Select-String -LiteralPath $EnvFile -Pattern ("^" + [regex]::Escape($Key) + "=(.*)$") | Select-Object -Last 1
    if ($null -eq $baris) { return $Default }
    $v = $baris.Matches[0].Groups[1].Value.Trim().Trim('"')
    if ($v -eq "" -or $v -eq "null") { return $Default }
    return $v
}

function Write-Lf([string]$Path, [string[]]$Lines) {
    $teks = ($Lines -join "`n")
    if ($Lines.Count -gt 0) { $teks += "`n" }
    [IO.File]::WriteAllText($Path, $teks, $Utf8NoBom)
}

# Klien MySQL (bukan MariaDB): dump MariaDB bisa tidak kompatibel dengan MySQL 8 di server.
function Find-MySqlBin([string]$Exe) {
    $cmd = Get-Command $Exe -ErrorAction SilentlyContinue
    if ($cmd -and $cmd.Source -notmatch "mariadb") { return $cmd.Source }
    $kandidat = Get-ChildItem "C:\laragon\bin\mysql" -Directory -Filter "mysql-*" -ErrorAction SilentlyContinue |
        Sort-Object Name -Descending | ForEach-Object { Join-Path $_.FullName "bin\$Exe" } | Where-Object { Test-Path $_ }
    if ($kandidat) { return @($kandidat)[0] }
    throw "$Exe (MySQL) tidak ditemukan. Pastikan Laragon memakai MySQL 8 (Menu > MySQL > Version)."
}

# ------------------------------------------------------------------ prasyarat
Step "Memeriksa prasyarat"
if (-not (Test-Path $EnvFile)) { throw "web\.env belum ada. Jalankan scripts\setup.ps1 terlebih dahulu." }
if (Test-Path (Join-Path $Web ".env.demo-tunnel.bak")) { throw "Mode demo masih aktif. Hentikan demo atau jalankan scripts\demo-tunnel.ps1 -Pulihkan." }
if ((Get-EnvValue "DB_CONNECTION" "mysql") -ne "mysql") { throw "DB_CONNECTION di web\.env bukan mysql." }
$mysql = Find-MySqlBin "mysql.exe"
$mysqldump = Find-MySqlBin "mysqldump.exe"
$tar = Join-Path $env:SystemRoot "System32\tar.exe"
if (-not (Test-Path $tar)) { throw "tar.exe bawaan Windows tidak ditemukan (butuh Windows 10 1803+)." }

$db = if ($Database) { $Database } else { Get-EnvValue "DB_DATABASE" "portofolio_web" }
$koneksi = @(
    "--host=$(Get-EnvValue 'DB_HOST' '127.0.0.1')",
    "--port=$(Get-EnvValue 'DB_PORT' '3306')",
    "--user=$(Get-EnvValue 'DB_USERNAME' 'root')",
    "--protocol=TCP",
    "--default-character-set=utf8mb4"
)
$pw = Get-EnvValue "DB_PASSWORD" ""
# Password lewat variabel lingkungan proses ini saja (tidak muncul di daftar proses).
if ($pw) { $env:MYSQL_PWD = $pw }

$tabel = Get-Content -LiteralPath $DaftarTabel | ForEach-Object { $_.Trim() } | Where-Object { $_ -and -not $_.StartsWith("#") }
foreach ($t in $tabel) { if ($t -notmatch '^[a-z][a-z0-9_]*$') { throw "Nama tabel tidak valid di deploy\konten-tabel.txt: '$t'" } }

function Invoke-Sql([string]$Query) {
    $hasil = & $mysql @koneksi "--batch" "--skip-column-names" "--execute=$Query" $db
    if ($LASTEXITCODE -ne 0) { throw "Kueri MySQL gagal. Pastikan Laragon (MySQL) menyala." }
    # Koma: cegah PowerShell membuka array satu elemen menjadi string.
    if ($null -eq $hasil) { return ,@() }
    return ,@($hasil)
}

$versi = (Invoke-Sql "SELECT VERSION()")[0]
if ($versi -match "MariaDB") { throw "Server lokal adalah MariaDB ($versi); server produksi memakai MySQL 8. Ganti ke MySQL di Laragon." }
Ok "MySQL $versi, database $db, $($tabel.Count) tabel konten."

$waktu = Get-Date
$nama = "konten-" + $waktu.ToString("yyyyMMdd-HHmmss")
$kerja = Join-Path $env:TEMP "portofolio-$nama"
New-Item -ItemType Directory -Force -Path $Keluaran | Out-Null
$arsip = Join-Path $Keluaran "$nama.tar.gz"

try {
    New-Item -ItemType Directory -Force -Path $kerja | Out-Null

    # -------------------------------------------------------------- data
    Step "Ekspor data tabel konten"
    Write-Lf (Join-Path $kerja "migrations.txt") (Invoke-Sql "SELECT migration FROM migrations ORDER BY migration")

    $mentah = Join-Path $kerja "mentah.sql"
    # --skip-tz-utc: TIMESTAMP ditulis apa adanya seperti yang dilihat Laravel, sehingga waktu tidak
    # bergeser walau zona waktu MySQL lokal (mis. WIB) berbeda dengan server (UTC).
    # --compact + --no-create-info: hanya INSERT; skema tetap milik server (artisan migrate).
    & $mysqldump @koneksi "--no-create-info" "--compact" "--complete-insert" "--skip-tz-utc" "--hex-blob" `
        "--single-transaction" "--no-tablespaces" "--skip-triggers" "--set-gtid-purged=OFF" `
        "--result-file=$mentah" $db @tabel
    if ($LASTEXITCODE -ne 0) { throw "mysqldump gagal." }

    # Normalisasi ke LF; tolak baris selain INSERT (server juga memeriksa ulang).
    $pola = '^INSERT INTO `(' + ($tabel -join '|') + ')` \(.*\);$'
    $baris = [IO.File]::ReadAllLines($mentah, $Utf8NoBom) | Where-Object { $_.Trim() -ne "" }
    foreach ($b in $baris) {
        if ($b -notmatch $pola) { throw "Keluaran mysqldump tidak terduga: $($b.Substring(0, [Math]::Min(80, $b.Length)))" }
    }
    Write-Lf (Join-Path $kerja "konten.sql") $baris
    Remove-Item -LiteralPath $mentah

    $jumlah = [ordered]@{}
    foreach ($t in $tabel) { $jumlah[$t] = [int](Invoke-Sql "SELECT COUNT(*) FROM ``$t``")[0] }
    Ok ("Baris: " + (($jumlah.Keys | ForEach-Object { "$_=$($jumlah[$_])" }) -join ", "))

    # -------------------------------------------------------------- berkas
    # Hanya berkas yang DIRUJUK database (bukan seluruh folder): sisa uji atau foto yang sudah
    # dihapus tidak ikut terbawa ke server.
    Step "Menyalin berkas media & CV yang dirujuk database"
    $sumber = [ordered]@{
        media = @{ Folder = "storage\app\public"; Query = "SELECT path FROM media UNION SELECT thumb_path FROM media" }
        cv    = @{ Folder = "storage\app\private"; Query = "SELECT path FROM cv_files" }
    }
    $jumlahBerkas = [ordered]@{}
    $hilang = @()
    foreach ($k in $sumber.Keys) {
        New-Item -ItemType Directory -Force -Path (Join-Path $kerja "storage\$k") | Out-Null
        $jumlahBerkas[$k] = 0
        foreach ($p in (Invoke-Sql $sumber[$k].Query)) {
            if (-not $p) { continue }
            if ($p -notmatch "^$k/[A-Za-z0-9._-]+$" -or $p -match '(^|/)\.') { throw "Jalur berkas tidak didukung di database: '$p'" }
            $asal = Join-Path (Join-Path $Web $sumber[$k].Folder) ($p -replace '/', '\')
            if (-not (Test-Path -LiteralPath $asal -PathType Leaf)) { $hilang += $p; continue }
            Copy-Item -LiteralPath $asal -Destination (Join-Path $kerja ("storage\" + ($p -replace '/', '\')))
            $jumlahBerkas[$k]++
        }
    }
    Ok "media: $($jumlahBerkas.media) berkas, cv: $($jumlahBerkas.cv) berkas."
    if ($hilang.Count -gt 0) {
        Warn "$($hilang.Count) berkas yang dirujuk database tidak ada di storage lokal (gambar/CV itu akan rusak di server):"
        $hilang | Select-Object -First 5 | ForEach-Object { Warn "  $_" }
    }

    # -------------------------------------------------------------- manifest & checksum
    $commit = "tidak-diketahui"
    try {
        $hasilGit = & git -C $Root rev-parse HEAD 2>$null
        if ($LASTEXITCODE -eq 0 -and $hasilGit) { $commit = "$hasilGit".Trim() }
    } catch { }
    $manifest = @(
        "format=portofolio-konten/1",
        ("dibuat=" + $waktu.ToUniversalTime().ToString("yyyy-MM-ddTHH:mm:ssZ")),
        "commit=$commit",
        "basis_data=$db"
    )
    foreach ($t in $jumlah.Keys) { $manifest += "tabel.$t=$($jumlah[$t])" }
    foreach ($k in $jumlahBerkas.Keys) { $manifest += "berkas.$k=$($jumlahBerkas[$k])" }
    Write-Lf (Join-Path $kerja "MANIFEST") $manifest

    $sums = Get-ChildItem -LiteralPath $kerja -Recurse -File | ForEach-Object {
        $rel = $_.FullName.Substring($kerja.Length + 1) -replace '\\', '/'
        "$((Get-FileHash -LiteralPath $_.FullName -Algorithm SHA256).Hash.ToLowerInvariant())  $rel"
    } | Sort-Object { $_.Substring(66) }
    Write-Lf (Join-Path $kerja "SHA256SUMS") @($sums)

    # -------------------------------------------------------------- arsip
    Step "Membuat arsip"
    & $tar -czf $arsip -C $kerja SHA256SUMS MANIFEST migrations.txt konten.sql storage
    if ($LASTEXITCODE -ne 0) { throw "tar gagal membuat arsip." }
    $ukuran = "{0:N1} MB" -f ((Get-Item -LiteralPath $arsip).Length / 1MB)
    Ok "$arsip ($ukuran)"
}
catch {
    if (Test-Path $arsip) { Remove-Item -LiteralPath $arsip -Force }
    throw
}
finally {
    Remove-Item Env:MYSQL_PWD -ErrorAction SilentlyContinue
    if (Test-Path $kerja) { Remove-Item -LiteralPath $kerja -Recurse -Force }
}

Write-Host ""
Write-Host "  Langkah berikutnya (lihat docs\OPERASIONAL.md, 'Memindahkan konten dari laptop'):" -ForegroundColor Green
Write-Host "    scp `"$arsip`" ubuntu@<server>:/tmp/"
Write-Host "    sudo portofolio-impor-konten staging /tmp/$nama.tar.gz --ya     # cek di staging dulu"
Write-Host "    sudo portofolio-impor-konten production /tmp/$nama.tar.gz --ya"
Write-Host "    shred -u /tmp/$nama.tar.gz                                     # hapus setelah selesai"
Write-Host "  Arsip berisi CV dan data profil: jangan dibagikan; hapus salinan lokal bila tidak perlu." -ForegroundColor Yellow
