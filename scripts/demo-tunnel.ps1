<#
.SYNOPSIS
  Demo sementara situs lokal lewat Cloudflare Quick Tunnel (gratis, tanpa akun).

.DESCRIPTION
  Menjalankan situs lokal (web + service) dan memberinya alamat HTTPS publik sementara,
  misalnya https://kata-acak.trycloudflare.com, untuk ditunjukkan ke orang lain.

  Selama demo:
    - web\.env diubah ke mode aman (APP_ENV=production, APP_DEBUG=false, LOG_LEVEL=warning,
      APP_URL = alamat tunnel) dan DIPULIHKAN otomatis saat berhenti;
    - panel admin, form kontak, dan semua permintaan tulis diblokir (scripts\demo-router.php),
      sehingga tidak ada data pribadi pengunjung yang terkumpul;
    - demo berhenti sendiri setelah -Menit menit (default 120).

  Berhenti: tekan Ctrl+C. Bila jendela PowerShell tertutup paksa, pulihkan .env dengan:
    powershell -ExecutionPolicy Bypass -File scripts\demo-tunnel.ps1 -Pulihkan

  Prasyarat: Laragon (MySQL) menyala, setup lokal sudah selesai (scripts\setup.ps1),
  cloudflared terpasang:  winget install --id Cloudflare.cloudflared
  Hentikan dulu "composer run dev" (port 8000 dan Vite dev server).

  Pakai DATA DUMMY saja: semua isi situs lokal akan terlihat publik selama demo.

.PARAMETER Menit
  Lama demo sebelum berhenti otomatis. 0 = sampai Ctrl+C.

.PARAMETER Port
  Port lokal server PHP (default 8000).

.PARAMETER IzinkanKontak
  Izinkan form kontak. Pesan yang masuk adalah DATA PRIBADI ASLI (UU PDP): hapus setelah demo.

.PARAMETER IzinkanAdmin
  Buka /admin lewat tunnel (default diblokir; admin lokal tetap bisa dipakai di luar demo).

.PARAMETER TanpaTunnel
  Uji mode demo hanya di komputer ini (http://127.0.0.1:<Port>), tanpa membuka ke internet.

.PARAMETER Pulihkan
  Hanya memulihkan web\.env dari sesi demo yang terhenti paksa, lalu keluar.

.EXAMPLE
  powershell -ExecutionPolicy Bypass -File scripts\demo-tunnel.ps1
.EXAMPLE
  powershell -ExecutionPolicy Bypass -File scripts\demo-tunnel.ps1 -Menit 30
#>
param(
    [ValidateRange(0, 1440)][int]$Menit = 120,
    [ValidateRange(1024, 65535)][int]$Port = 8000,
    [switch]$IzinkanKontak,
    [switch]$IzinkanAdmin,
    [switch]$TanpaTunnel,
    [switch]$Pulihkan
)

$ErrorActionPreference = "Stop"
$Root = Split-Path -Parent $PSScriptRoot
$Web = Join-Path $Root "web"
$Service = Join-Path $Root "service"
$EnvFile = Join-Path $Web ".env"
$Backup = Join-Path $Web ".env.demo-tunnel.bak"
$Router = Join-Path $PSScriptRoot "demo-router.php"
$LogDir = Join-Path $env:TEMP "portofolio-demo"
$Utf8NoBom = New-Object System.Text.UTF8Encoding($false)
$ProgressPreference = "SilentlyContinue"
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12

function Step([string]$m) { Write-Host ""; Write-Host "==> $m" -ForegroundColor Cyan }
function Ok([string]$m)   { Write-Host "    [OK] $m" -ForegroundColor Green }
function Warn([string]$m) { Write-Host "    [!]  $m" -ForegroundColor Yellow }

function Restore-Env {
    if (Test-Path $Backup) {
        Copy-Item -LiteralPath $Backup -Destination $EnvFile -Force
        Remove-Item -LiteralPath $Backup -Force
        Push-Location $Web
        try { & php artisan config:clear -q | Out-Null } finally { Pop-Location }
        Ok "web\.env dipulihkan ke pengaturan semula."
    }
}

# Mengganti (atau menambah) KEY=nilai di .env tanpa mengubah baris lain.
function Set-EnvValue([string]$Text, [string]$Key, [string]$Value) {
    $pola = "(?m)^" + [regex]::Escape($Key) + "=[^\r\n]*"
    if ([regex]::IsMatch($Text, $pola)) {
        return [regex]::Replace($Text, $pola, { param($m) "$Key=$Value" })
    }
    if (-not $Text.EndsWith("`n")) { $Text += "`r`n" }
    return $Text + "$Key=$Value`r`n"
}

function Get-EnvValue([string]$Path, [string]$Key) {
    $baris = Select-String -LiteralPath $Path -Pattern ("^" + [regex]::Escape($Key) + "=(.*)$") | Select-Object -First 1
    if ($null -eq $baris) { return $null }
    return $baris.Matches[0].Groups[1].Value.Trim().Trim('"')
}

function Test-Url([string]$Url, [int]$Detik) {
    $batas = (Get-Date).AddSeconds($Detik)
    while ((Get-Date) -lt $batas) {
        try {
            $r = Invoke-WebRequest -Uri $Url -UseBasicParsing -TimeoutSec 5 -MaximumRedirection 0
            if ($r.StatusCode -eq 200) { return $true }
        } catch { }
        Start-Sleep -Seconds 1
    }
    return $false
}

function Test-PortFree([int]$P) {
    $l = New-Object System.Net.Sockets.TcpListener([System.Net.IPAddress]::Loopback, $P)
    try { $l.Start(); return $true } catch { return $false } finally { $l.Stop() }
}

# ------------------------------------------------------------------ -Pulihkan
if ($Pulihkan) {
    if (Test-Path $Backup) { Restore-Env } else { Ok "Tidak ada sesi demo yang perlu dipulihkan." }
    exit 0
}

# ------------------------------------------------------------------ prasyarat
Step "Memeriksa prasyarat"
if (Test-Path $Backup) {
    throw "Sesi demo sebelumnya belum dipulihkan. Jalankan: powershell -ExecutionPolicy Bypass -File scripts\demo-tunnel.ps1 -Pulihkan"
}
foreach ($cmd in @("php", "npm") + $(if ($TanpaTunnel) { @() } else { @("cloudflared") })) {
    if (-not (Get-Command $cmd -ErrorAction SilentlyContinue)) {
        if ($cmd -eq "cloudflared") { throw "cloudflared belum terpasang. Pasang dengan: winget install --id Cloudflare.cloudflared (lalu buka PowerShell baru)." }
        throw "Perintah '$cmd' tidak ditemukan. Pastikan Laragon/Node ada di PATH."
    }
}
if (-not (Test-Path $EnvFile)) { throw "web\.env belum ada. Jalankan scripts\setup.ps1 terlebih dahulu." }
if (-not (Test-Path (Join-Path $Service ".env"))) { throw "service\.env belum ada. Jalankan scripts\setup.ps1 terlebih dahulu." }
if (Test-Path (Join-Path $Web "public\hot")) { throw "Vite dev server terdeteksi (web\public\hot). Hentikan 'composer run dev' terlebih dahulu." }
if (-not (Test-PortFree $Port)) { throw "Port $Port sedang dipakai. Hentikan 'composer run dev' atau pakai -Port lain." }
if (Test-Path (Join-Path $env:USERPROFILE ".cloudflared\config.yml")) {
    Warn "Ditemukan $env:USERPROFILE\.cloudflared\config.yml; Quick Tunnel bisa gagal karenanya."
}
Ok "Prasyarat terpenuhi."

New-Item -ItemType Directory -Force -Path $LogDir | Out-Null
$proses = @{}

try {
    # -------------------------------------------------------------- service
    Step "Service Rust"
    $serviceUrl = Get-EnvValue $EnvFile "SERVICE_URL"
    if (-not $serviceUrl) { $serviceUrl = "http://127.0.0.1:8090" }
    if (Test-Url "$serviceUrl/health" 2) {
        Ok "Service sudah berjalan di $serviceUrl."
    } else {
        Push-Location $Service
        try {
            & cargo build -q
            if ($LASTEXITCODE -ne 0) { throw "cargo build gagal." }
        } finally { Pop-Location }
        $proses.service = Start-Process -FilePath (Join-Path $Service "target\debug\service.exe") `
            -WorkingDirectory $Service -WindowStyle Hidden -PassThru `
            -RedirectStandardOutput (Join-Path $LogDir "service.out.log") -RedirectStandardError (Join-Path $LogDir "service.err.log")
        if (-not (Test-Url "$serviceUrl/health" 30)) {
            throw "Service tidak merespons di $serviceUrl/health. Pastikan MySQL Laragon menyala. Log: $LogDir"
        }
        Ok "Service dijalankan di $serviceUrl."
    }

    # -------------------------------------------------------------- aset
    Step "Membangun aset (npm run build)"
    Push-Location $Web
    try {
        & npm run build --silent | Out-Null
        if ($LASTEXITCODE -ne 0) { throw "npm run build gagal." }
    } finally { Pop-Location }
    Ok "Aset siap."

    # -------------------------------------------------------------- tunnel
    if ($TanpaTunnel) {
        $url = "http://127.0.0.1:$Port"
        Step "Mode -TanpaTunnel: hanya $url"
    } else {
        Step "Membuka Cloudflare Quick Tunnel"
        $tunnelLog = Join-Path $LogDir "cloudflared.log"
        Remove-Item -LiteralPath $tunnelLog -ErrorAction SilentlyContinue
        $proses.tunnel = Start-Process -FilePath "cloudflared" `
            -ArgumentList @("tunnel", "--no-autoupdate", "--url", "http://127.0.0.1:$Port") `
            -WindowStyle Hidden -PassThru `
            -RedirectStandardError $tunnelLog -RedirectStandardOutput (Join-Path $LogDir "cloudflared.out.log")
        $url = $null
        $batas = (Get-Date).AddSeconds(60)
        while (-not $url -and (Get-Date) -lt $batas) {
            Start-Sleep -Seconds 1
            if ($proses.tunnel.HasExited) { break }
            if (Test-Path $tunnelLog) {
                $m = Select-String -LiteralPath $tunnelLog -Pattern "https://[a-z0-9-]+\.trycloudflare\.com" | Select-Object -First 1
                if ($m) { $url = $m.Matches[0].Value }
            }
        }
        if (-not $url) { throw "Gagal mendapat alamat tunnel (cek koneksi internet). Log: $tunnelLog" }
        Ok "Alamat tunnel: $url"
    }

    # -------------------------------------------------------------- .env mode demo
    Step "Mengatur web\.env ke mode demo (cadangan: web\.env.demo-tunnel.bak)"
    Copy-Item -LiteralPath $EnvFile -Destination $Backup
    $teks = [IO.File]::ReadAllText($EnvFile)
    $nilai = [ordered]@{
        # Mode -TanpaTunnel tetap "local": CSP produksi memakai upgrade-insecure-requests, yang
        # akan memaksa aset http://127.0.0.1 ke https di browser.
        APP_ENV               = $(if ($TanpaTunnel) { "local" } else { "production" })
        APP_DEBUG             = "false"
        APP_URL               = $url
        LOG_LEVEL             = "warning"
        TRUSTED_PROXIES       = "127.0.0.1"
        SESSION_SECURE_COOKIE = $(if ($TanpaTunnel) { "false" } else { "true" })
    }
    foreach ($k in $nilai.Keys) { $teks = Set-EnvValue $teks $k $nilai[$k] }
    [IO.File]::WriteAllText($EnvFile, $teks, $Utf8NoBom)
    Push-Location $Web
    try { & php artisan optimize:clear -q | Out-Null } finally { Pop-Location }
    Ok "APP_ENV=$($nilai.APP_ENV), APP_DEBUG=false, LOG_LEVEL=warning, APP_URL=$url"

    # -------------------------------------------------------------- server PHP
    Step "Menjalankan server PHP di 127.0.0.1:$Port"
    $env:DEMO_IZINKAN_ADMIN = $(if ($IzinkanAdmin) { "1" } else { "0" })
    $env:DEMO_IZINKAN_KONTAK = $(if ($IzinkanKontak) { "1" } else { "0" })
    $env:DEMO_SERVER_PHP = Join-Path $Web "vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php"
    $proses.php = Start-Process -FilePath "php" `
        -ArgumentList @("-S", "127.0.0.1:$Port", "-t", ".", "`"$Router`"") `
        -WorkingDirectory (Join-Path $Web "public") -WindowStyle Hidden -PassThru `
        -RedirectStandardOutput (Join-Path $LogDir "php.out.log") -RedirectStandardError (Join-Path $LogDir "php.err.log")
    if (-not (Test-Url "http://127.0.0.1:$Port/up" 20)) {
        throw "Server PHP tidak merespons. Pastikan MySQL Laragon menyala. Log: $LogDir"
    }
    Ok "Server PHP siap."

    if (-not $TanpaTunnel) {
        Step "Menunggu tunnel aktif (DNS trycloudflare bisa butuh beberapa detik)"
        if (Test-Url "$url/up" 60) { Ok "Tunnel aktif." } else { Warn "Tunnel belum merespons; coba buka alamatnya beberapa saat lagi." }
    }

    # -------------------------------------------------------------- berjalan
    $selesai = if ($Menit -gt 0) { (Get-Date).AddMinutes($Menit) } else { [datetime]::MaxValue }
    Write-Host ""
    Write-Host "  ============================================================" -ForegroundColor Green
    Write-Host "   DEMO AKTIF:  $url" -ForegroundColor Green
    Write-Host "  ============================================================" -ForegroundColor Green
    Write-Host "   Admin  : $(if ($IzinkanAdmin) { 'TERBUKA lewat tunnel (pastikan 2FA aktif)' } else { 'diblokir' })"
    Write-Host "   Kontak : $(if ($IzinkanKontak) { 'TERBUKA - pesan masuk = data pribadi asli, hapus setelah demo' } else { 'diblokir' })"
    Write-Host "   Berhenti: $(if ($Menit -gt 0) { "otomatis pukul $($selesai.ToString('HH:mm')), atau " })Ctrl+C"
    Write-Host "   Log    : $LogDir"
    Write-Host ""

    while ((Get-Date) -lt $selesai) {
        foreach ($nama in @($proses.Keys)) {
            if ($proses[$nama].HasExited) { throw "Proses '$nama' berhenti tak terduga. Log: $LogDir" }
        }
        Start-Sleep -Seconds 2
    }
    Ok "Batas waktu $Menit menit tercapai."
}
finally {
    Write-Host ""
    Write-Host "==> Menghentikan demo" -ForegroundColor Cyan
    foreach ($nama in @("tunnel", "php", "service")) {
        $p = $proses[$nama]
        if ($p -and -not $p.HasExited) {
            Stop-Process -Id $p.Id -Force -ErrorAction SilentlyContinue
            Write-Host "    [OK] $nama dihentikan." -ForegroundColor Green
        }
    }
    Remove-Item Env:DEMO_IZINKAN_ADMIN, Env:DEMO_IZINKAN_KONTAK, Env:DEMO_SERVER_PHP -ErrorAction SilentlyContinue
    Restore-Env
}
