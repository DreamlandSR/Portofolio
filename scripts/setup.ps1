<#
.SYNOPSIS
  Setup kerangka proyek Portofolio: Laravel (web/) + Rust (service/) + MySQL Laragon.

.DESCRIPTION
  Jalankan dari folder root proyek (C:\Project\Portofolio):
    powershell -ExecutionPolicy Bypass -File scripts\setup.ps1

  Aman dijalankan ulang: langkah yang sudah selesai akan dilewati.

.PARAMETER InstallCargoTools
  Ikut memasang cargo-deny (butuh 5-10 menit kompilasi).
#>
param(
    [string]$DbWeb = "portofolio_web",
    [string]$DbService = "portofolio_service",
    [string]$DbUser = "root",
    [string]$DbPassword = "",
    [switch]$InstallCargoTools
)

$ErrorActionPreference = "Stop"
$Root = Split-Path -Parent $PSScriptRoot
$Tpl = Join-Path $PSScriptRoot "templates"
$Utf8NoBom = New-Object System.Text.UTF8Encoding($false)
$Results = New-Object System.Collections.ArrayList
Set-Location $Root

# ---------------------------------------------------------------- helper
function Step([string]$m) { Write-Host ""; Write-Host "==> $m" -ForegroundColor Cyan }
function Ok([string]$m)   { Write-Host "    [OK] $m" -ForegroundColor Green }
function Warn([string]$m) { Write-Host "    [!]  $m" -ForegroundColor Yellow }

function Invoke-Checked([string]$Exe, [string[]]$Arguments) {
    Write-Host "    > $Exe $($Arguments -join ' ')" -ForegroundColor DarkGray
    & $Exe @Arguments
    if ($LASTEXITCODE -ne 0) { throw "Perintah gagal ($LASTEXITCODE): $Exe $($Arguments -join ' ')" }
}

function Invoke-Check([string]$Name, [string]$Exe, [string[]]$Arguments) {
    Write-Host "    > $Exe $($Arguments -join ' ')" -ForegroundColor DarkGray
    & $Exe @Arguments
    $passed = ($LASTEXITCODE -eq 0)
    [void]$Results.Add([pscustomobject]@{ Pemeriksaan = $Name; Hasil = $(if ($passed) { "LOLOS" } else { "GAGAL" }) })
    if ($passed) { Ok $Name } else { Warn "$Name GAGAL" }
}

function Read-Text([string]$Path) { return [IO.File]::ReadAllText((Resolve-Path $Path).Path) }
function Write-Text([string]$Path, [string]$Text) {
    $full = [IO.Path]::GetFullPath((Join-Path (Get-Location) $Path))
    [IO.File]::WriteAllText($full, $Text, $Utf8NoBom)
}

# Mengganti (atau menambahkan) baris KEY=VALUE di file .env, termasuk baris yang dikomentari.
# Salin template hanya bila file tujuan belum ada (agar setup aman dijalankan ulang).
function Copy-IfMissing([string]$Source, [string]$Dest) {
    if (Test-Path $Dest) { Ok "$Dest sudah ada, tidak ditimpa"; return }
    Copy-Item $Source $Dest
    Ok "$Dest disalin dari template"
}

function Set-EnvValue([string]$Text, [string]$Key, [string]$Value) {
    $pattern = "(?m)^#?\s*" + [regex]::Escape($Key) + "=.*$"
    $line = "$Key=$Value"
    if ([regex]::IsMatch($Text, $pattern)) {
        $evaluator = [System.Text.RegularExpressions.MatchEvaluator] { param($m) $line }.GetNewClosure()
        $re = New-Object System.Text.RegularExpressions.Regex($pattern)
        return $re.Replace($Text, $evaluator, 1)
    }
    if (-not $Text.EndsWith("`n")) { $Text += "`n" }
    return $Text + $line + "`n"
}

function New-Token([int]$Length = 48) {
    $chars = [char[]]"abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789"
    $bytes = New-Object byte[] $Length
    [System.Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
    return -join ($bytes | ForEach-Object { $chars[$_ % $chars.Length] })
}

# ---------------------------------------------------------------- 1. prasyarat
Step "1/6 Memeriksa prasyarat"
$missing = @()
foreach ($t in @("git", "php", "composer", "node", "npm", "cargo", "rustc")) {
    $cmd = Get-Command $t -ErrorAction SilentlyContinue
    if ($cmd) { Ok "$t  ($($cmd.Source))" } else { $missing += $t }
}
if ($missing.Count -gt 0) {
    throw "Belum terpasang / tidak ada di PATH: $($missing -join ', '). Pasang dulu lalu buka ulang terminal."
}
$phpVersion = (& php -r "echo PHP_VERSION;")
if ([version]$phpVersion -lt [version]"8.4.0") { throw "PHP $phpVersion terlalu lama. Butuh PHP 8.4+ (pilih di Laragon: Menu > PHP > Version)." }
Ok "PHP $phpVersion"
$hasMysql = [bool](Get-Command mysql -ErrorAction SilentlyContinue)
if (-not (Test-Path (Join-Path $Root ".git"))) {
    Invoke-Checked git @("init", "-b", "main")
}

# ---------------------------------------------------------------- 2. aturan global
Step "2/6 Aturan global Antigravity (~/.gemini/GEMINI.md)"
$gDir = Join-Path $HOME ".gemini"
$gFile = Join-Path $gDir "GEMINI.md"
if (-not (Test-Path $gDir)) { New-Item -ItemType Directory -Path $gDir | Out-Null }
$globalTpl = Join-Path $Tpl "global\GEMINI.md"
if (Test-Path $gFile) {
    $existing = [IO.File]::ReadAllText($gFile)
    if ($existing -match "Aturan Global Pengembangan Website") {
        Ok "Sudah terpasang"
    } else {
        $alt = Join-Path $gDir "STANDAR-WEBSITE.md"
        Copy-Item $globalTpl $alt -Force
        Warn "GEMINI.md Anda sudah berisi aturan lain. Standar disimpan di $alt"
        Warn "Salin isinya ke bagian bawah $gFile agar aktif."
    }
} else {
    Copy-Item $globalTpl $gFile
    Ok "Terpasang di $gFile"
}

# ---------------------------------------------------------------- 3. database
Step "3/6 Database MySQL (Laragon)"
if ($hasMysql) {
    $mysqlArgs = @("-u", $DbUser)
    if ($DbPassword) { $mysqlArgs += "-p$DbPassword" }
    $sql = "CREATE DATABASE IF NOT EXISTS $DbWeb CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; " +
           "CREATE DATABASE IF NOT EXISTS $DbService CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
    & mysql @mysqlArgs -e $sql
    if ($LASTEXITCODE -eq 0) { Ok "Database $DbWeb dan $DbService siap" }
    else { Warn "Gagal membuat database. Pastikan Laragon sudah 'Start All', lalu jalankan ulang script ini." }
} else {
    Warn "Perintah mysql tidak ditemukan. Buat database '$DbWeb' dan '$DbService' lewat Laragon > Database."
}

$serviceToken = New-Token

# ---------------------------------------------------------------- 4. laravel
Step "4/6 Laravel (web/)"
if (Test-Path "web\artisan") {
    Ok "web/ sudah berisi Laravel, lewati create-project"
} else {
    if ((Test-Path "web") -and (Get-ChildItem "web" -Force | Select-Object -First 1)) {
        throw "Folder web/ sudah ada tetapi bukan proyek Laravel. Pindahkan/hapus dulu."
    }
    Invoke-Checked composer @("create-project", "laravel/laravel", "web", "--no-interaction")
}

Push-Location "web"
try {
    $composerJson = Read-Text "composer.json"
    if ($composerJson -notmatch '"pestphp/pest"') {
        if ($composerJson -match '"phpunit/phpunit"') {
            Invoke-Checked composer @("remove", "phpunit/phpunit", "--dev", "--no-interaction")
        }
        Invoke-Checked composer @("require", "pestphp/pest", "pestphp/pest-plugin-laravel", "--dev", "--with-all-dependencies", "--no-interaction")
    } else { Ok "Pest sudah terpasang" }
    if (-not (Test-Path "tests\Pest.php")) {
        Invoke-Checked php @("vendor/bin/pest", "--init")
    }

    $composerJson = Read-Text "composer.json"
    if ($composerJson -notmatch '"larastan/larastan"') {
        Invoke-Checked composer @("require", "larastan/larastan", "--dev", "--with-all-dependencies", "--no-interaction")
    } else { Ok "Larastan sudah terpasang" }

    Copy-IfMissing (Join-Path $Tpl "web\phpstan.neon") "phpstan.neon"
    Copy-IfMissing (Join-Path $Tpl "web\AGENTS.md") "AGENTS.md"

    # .env dan .env.example -> MySQL Laragon + koneksi ke service
    if (-not (Test-Path ".env")) {
        Copy-Item ".env.example" ".env"
        Invoke-Checked php @("artisan", "key:generate")
    }
    foreach ($file in @(".env", ".env.example")) {
        $isExample = ($file -eq ".env.example")
        $text = Read-Text $file
        $text = Set-EnvValue $text "APP_NAME" "Portofolio"
        $text = Set-EnvValue $text "APP_LOCALE" "id"
        $text = Set-EnvValue $text "DB_CONNECTION" "mysql"
        $text = Set-EnvValue $text "DB_HOST" "127.0.0.1"
        $text = Set-EnvValue $text "DB_PORT" "3306"
        $text = Set-EnvValue $text "DB_DATABASE" $DbWeb
        $text = Set-EnvValue $text "DB_USERNAME" $DbUser
        $text = Set-EnvValue $text "DB_PASSWORD" $(if ($isExample) { "" } else { $DbPassword })
        $text = Set-EnvValue $text "SERVICE_URL" "http://127.0.0.1:8090"
        if ($isExample) {
            $text = Set-EnvValue $text "SERVICE_TOKEN" ""
        } elseif ($text -notmatch "(?m)^SERVICE_TOKEN=\S+") {
            $text = Set-EnvValue $text "SERVICE_TOKEN" $serviceToken
        }
        Write-Text $file $text
    }
    # Pakai token yang tersimpan di web/.env agar service memakai token yang sama.
    $m = [regex]::Match((Read-Text ".env"), "(?m)^SERVICE_TOKEN=(\S+)")
    if ($m.Success) { $serviceToken = $m.Groups[1].Value }
    Ok ".env dan .env.example diarahkan ke MySQL ($DbWeb)"

    # Daftarkan konfigurasi service internal di config/services.php
    $servicesPhp = Read-Text "config\services.php"
    if ($servicesPhp -notmatch "'internal'") {
        $block = @"
    'internal' => [
        'url' => env('SERVICE_URL', 'http://127.0.0.1:8090'),
        'token' => env('SERVICE_TOKEN'),
    ],

];
"@
        $idx = $servicesPhp.LastIndexOf("];")
        if ($idx -ge 0) {
            $servicesPhp = $servicesPhp.Substring(0, $idx) + $block.Replace("`r`n", "`n") + $servicesPhp.Substring($idx + 2)
            Write-Text "config\services.php" $servicesPhp
            Ok "config/services.php: entri 'internal' ditambahkan"
        }
    }

    & php artisan config:clear | Out-Null
    & php artisan migrate --no-interaction
    if ($LASTEXITCODE -eq 0) { Ok "Migrasi berhasil" } else { Warn "Migrasi gagal - cek MySQL Laragon sudah berjalan." }

    # Gambar hasil optimasi (disk public) dilayani lewat public/storage.
    if (-not (Test-Path "public\storage")) {
        & php artisan storage:link | Out-Null
        if ($LASTEXITCODE -eq 0) { Ok "public/storage ditautkan" } else { Warn "storage:link gagal - jalankan manual: php artisan storage:link" }
    }

    Invoke-Checked npm @("install")

    Step "Pemeriksaan web/"
    Invoke-Check "web: Pint" php @("vendor/bin/pint", "--test")
    Invoke-Check "web: Larastan" php @("vendor/bin/phpstan", "analyse", "--no-progress", "--memory-limit=1G")
    Invoke-Check "web: Pest" php @("vendor/bin/pest")
    Invoke-Check "web: npm run build" npm @("run", "build")
}
finally { Pop-Location }

# ---------------------------------------------------------------- 5. rust
Step "5/6 Rust service (service/)"
if (Test-Path "service\Cargo.toml") {
    Ok "service/ sudah ada, lewati cargo new"
} else {
    if ((Test-Path "service") -and (Get-ChildItem "service" -Force | Select-Object -First 1)) {
        throw "Folder service/ sudah ada tetapi bukan proyek Rust. Pindahkan/hapus dulu."
    }
    Invoke-Checked cargo @("new", "service", "--vcs", "none")
}

Push-Location "service"
try {
    $cargoToml = Read-Text "Cargo.toml"
    if ($cargoToml -notmatch "(?m)^axum\s*=") {
        Invoke-Checked cargo @("add", "axum")
        Invoke-Checked cargo @("add", "tokio", "--features", "full")
        Invoke-Checked cargo @("add", "sqlx", "--features", "runtime-tokio,tls-rustls,mysql,macros,migrate,chrono")
        Invoke-Checked cargo @("add", "serde", "--features", "derive")
        Invoke-Checked cargo @("add", "serde_json", "thiserror", "anyhow", "validator", "dotenvy", "secrecy", "tracing")
        Invoke-Checked cargo @("add", "tracing-subscriber", "--features", "env-filter")
        Invoke-Checked cargo @("add", "tower-http", "--features", "trace,timeout,cors,set-header")
        Invoke-Checked cargo @("add", "--dev", "tower", "--features", "util")
        Invoke-Checked cargo @("add", "--dev", "http-body-util")
    } else { Ok "Dependensi sudah ditambahkan" }

    $cargoToml = Read-Text "Cargo.toml"
    if ($cargoToml -notmatch "(?m)^publish\s*=") {
        $cargoToml = $cargoToml -replace '(?m)^(edition\s*=.*)$', ('$1' + "`n" + 'publish = false')
        Write-Text "Cargo.toml" $cargoToml
    }

    if (-not (Test-Path "src\lib.rs")) {
        Copy-Item (Join-Path $Tpl "service\src\*") "src" -Force
        New-Item -ItemType Directory -Force -Path "tests" | Out-Null
        Copy-Item (Join-Path $Tpl "service\tests\*") "tests" -Force
        Ok "src/lib.rs, src/main.rs, tests/health.rs disalin"
    }
    foreach ($f in @("AGENTS.md", "rust-toolchain.toml", "deny.toml", ".env.example")) {
        Copy-IfMissing (Join-Path $Tpl "service\$f") $f
    }
    if (-not (Test-Path ".env")) {
        $envText = Read-Text ".env.example"
        $envText = Set-EnvValue $envText "DATABASE_URL" ("mysql://{0}:{1}@127.0.0.1:3306/{2}" -f $DbUser, $DbPassword, $DbService)
        $envText = Set-EnvValue $envText "SERVICE_TOKEN" $serviceToken
        Write-Text ".env" $envText
        Ok ".env dibuat (token sama dengan web/.env)"
    }

    if ($InstallCargoTools) {
        Invoke-Checked cargo @("install", "cargo-deny", "--locked")
    }

    Step "Pemeriksaan service/"
    Invoke-Check "service: cargo fmt" cargo @("fmt", "--check")
    Invoke-Check "service: clippy" cargo @("clippy", "--all-targets", "--", "-D", "warnings")
    Invoke-Check "service: test" cargo @("test")
    if (Get-Command cargo-deny -ErrorAction SilentlyContinue) {
        Invoke-Check "service: cargo deny" cargo @("deny", "check")
    } else {
        Warn "cargo-deny belum terpasang (jalankan ulang dengan -InstallCargoTools). CI tetap menjalankannya."
    }
}
finally { Pop-Location }

# ---------------------------------------------------------------- 6. ringkasan
Step "6/6 Ringkasan"
$Results | Format-Table -AutoSize | Out-String | Write-Host
$failed = @($Results | Where-Object { $_.Hasil -eq "GAGAL" })
if ($failed.Count -gt 0) {
    Warn "Ada pemeriksaan yang gagal. Lihat pesan di atas."
    if ($failed | Where-Object { $_.Pemeriksaan -like "service:*" }) {
        Warn "Jika errornya 'link: extra operand' / 'linking with link.exe failed':"
        Warn "pasang Visual Studio Build Tools (workload C++), buka ulang terminal, lalu jalankan ulang script."
    }
} else {
    Ok "Semua pemeriksaan lolos."
}

Write-Host ""
Write-Host "Langkah berikutnya:" -ForegroundColor Cyan
Write-Host "  1. git status      (pastikan tidak ada .env, vendor/, target/ yang ikut)"
Write-Host "  2. git add -A"
Write-Host "  3. git commit -m `"chore: inisialisasi monorepo Laravel + Rust`""
Write-Host "  4. Buka agent Antigravity (Ctrl+L) dan mulai dengan skill alur-pembuatan-website."
