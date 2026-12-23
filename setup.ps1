# AESSS one-time setup. Safe to run again at any time.
$ErrorActionPreference = "Continue"
Set-Location $PSScriptRoot

function Pause-Exit($code) { Read-Host "Press Enter to close"; exit $code }

# --- Find PHP and Composer (already on PATH, or inside Laragon) ---
if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
    $php = Get-ChildItem "C:\laragon\bin\php" -Directory -ErrorAction SilentlyContinue |
           Sort-Object Name -Descending | Select-Object -First 1
    if (-not $php) {
        Write-Host "PHP not found. Install Laragon (laragon.org) and try again." -ForegroundColor Red
        Pause-Exit 1
    }
    $env:Path = "$($php.FullName);" + $env:Path
}
if (-not (Get-Command composer -ErrorAction SilentlyContinue)) {
    $env:Path = "C:\laragon\bin\composer;" + $env:Path
}
if (-not (Get-Command composer -ErrorAction SilentlyContinue)) {
    Write-Host "Composer not found. Install Laragon (laragon.org) and try again." -ForegroundColor Red
    Pause-Exit 1
}

Write-Host "`n[1/5] Installing PHP packages (first time takes a few minutes)..." -ForegroundColor Cyan
composer config policy.advisories.block false
composer install
if (-not (Test-Path "vendor\autoload.php")) {
    Write-Host "composer install failed. Scroll up to read the error." -ForegroundColor Red
    Pause-Exit 1
}

Write-Host "`n[2/5] Creating .env ..." -ForegroundColor Cyan
if (-not (Test-Path ".env")) {
    Copy-Item ".env.example" ".env"
    php artisan key:generate
} else {
    Write-Host ".env already exists, keeping it."
}

Write-Host "`n[3/5] Checking JWT secret ..." -ForegroundColor Cyan
$envPath = Join-Path $PSScriptRoot ".env"
$envText = [IO.File]::ReadAllText($envPath, [Text.Encoding]::UTF8)
if ($envText -notmatch "(?m)^JWT_SECRET=.{32,}") {
    $bytes = New-Object byte[] 32
    [Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
    $secret = ($bytes | ForEach-Object { $_.ToString("x2") }) -join ""
    if ($envText -match "(?m)^JWT_SECRET=") {
        $envText = $envText -replace "(?m)^JWT_SECRET=.*$", "JWT_SECRET=$secret"
    } else {
        $envText += "`nJWT_SECRET=$secret`n"
    }
    [IO.File]::WriteAllText($envPath, $envText, (New-Object Text.UTF8Encoding($false)))
    Write-Host "JWT secret generated."
} else {
    Write-Host "JWT secret already set."
}

Write-Host "`n[4/5] Preparing database ..." -ForegroundColor Cyan
if (-not (Test-Path "database\database.sqlite")) {
    New-Item "database\database.sqlite" -ItemType File | Out-Null
}
php artisan config:clear
php artisan migrate --seed --force

Write-Host "`n[5/5] Linking storage ..." -ForegroundColor Cyan
if (-not (Test-Path "public\storage")) { php artisan storage:link }

Write-Host "`nSetup complete. Now double-click start.bat to run the system." -ForegroundColor Green
Pause-Exit 0
