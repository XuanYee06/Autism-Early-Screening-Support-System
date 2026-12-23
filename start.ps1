# Starts the AESSS server and opens the browser.
Set-Location $PSScriptRoot

if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
    $php = Get-ChildItem "C:\laragon\bin\php" -Directory -ErrorAction SilentlyContinue |
           Sort-Object Name -Descending | Select-Object -First 1
    if (-not $php) {
        Write-Host "PHP not found. Install Laragon (laragon.org) and try again." -ForegroundColor Red
        Read-Host "Press Enter to close"; exit 1
    }
    $env:Path = "$($php.FullName);C:\laragon\bin\composer;" + $env:Path
}

if (-not (Test-Path "vendor\autoload.php") -or -not (Test-Path ".env")) {
    Write-Host "First run detected - running setup first..." -ForegroundColor Yellow
    & "$PSScriptRoot\setup.ps1"
}
if (-not (Get-Process mysqld -ErrorAction SilentlyContinue)) {
    $mysqld = Get-ChildItem "C:\laragon\bin\mysql" -Recurse -Filter mysqld.exe -ErrorAction SilentlyContinue | Select-Object -First 1
    if ($mysqld) {
        Write-Host "Starting MySQL..." -ForegroundColor Yellow
        Start-Process $mysqld.FullName -WindowStyle Hidden
        Start-Sleep -Seconds 5
    }
}
Write-Host "Starting AESSS at http://127.0.0.1:8000  (close this window or press Ctrl+C to stop)" -ForegroundColor Green
Start-Process "http://127.0.0.1:8000"
php artisan serve
