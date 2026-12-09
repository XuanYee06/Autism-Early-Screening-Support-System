# Checks AESSS settings and optionally sends a test email.
Set-Location $PSScriptRoot
if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
    $php = Get-ChildItem "C:\laragon\bin\php" -Directory -ErrorAction SilentlyContinue |
           Sort-Object Name -Descending | Select-Object -First 1
    if ($php) { $env:Path = "$($php.FullName);" + $env:Path }
}
if (-not (Test-Path "vendor\autoload.php")) {
    Write-Host "vendor folder missing. Run setup.bat first (or composer install)." -ForegroundColor Red
    Read-Host "Press Enter to close"; exit 1
}
php artisan config:clear | Out-Null
$email = Read-Host "Email you registered with (or press Enter to skip)"
$to    = Read-Host "Send a test email to which address? (or press Enter to skip)"
php diagnose.php $email $to
Read-Host "Press Enter to close"
