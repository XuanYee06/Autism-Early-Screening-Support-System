# Sets up Google sign-in and Gmail sending in .env. Press Enter to skip any question.
Set-Location $PSScriptRoot
function Pause-Exit($c) { Read-Host "Press Enter to close"; exit $c }

if (-not (Test-Path ".env")) { Write-Host ".env not found. Run setup.bat first." -ForegroundColor Red; Pause-Exit 1 }
if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
    $php = Get-ChildItem "C:\laragon\bin\php" -Directory -ErrorAction SilentlyContinue | Sort-Object Name -Descending | Select-Object -First 1
    if ($php) { $env:Path = "$($php.FullName);" + $env:Path }
}

function Plain($secure) {
    if ($secure.Length -eq 0) { return "" }
    $b = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure)
    try { return [Runtime.InteropServices.Marshal]::PtrToStringBSTR($b) } finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($b) }
}
function Set-EnvValue([string]$text, [string]$key, [string]$value) {
    $pattern = "(?m)^" + [regex]::Escape($key) + "=[^\r\n]*"
    $line = ("$key=$value").Replace('$', '$$')
    if ([regex]::IsMatch($text, $pattern)) { return [regex]::Replace($text, $pattern, $line) }
    return $text.TrimEnd() + "`r`n" + ("$key=$value") + "`r`n"
}

# Read as UTF-8: Windows PowerShell 5 Get-Content reads a BOM-less file as ANSI and garbles dashes in the comments.
$text = [IO.File]::ReadAllText((Join-Path $PSScriptRoot ".env"), [Text.Encoding]::UTF8)
$changed = $false

Write-Host "`n=== 1. EMAIL (password reset links) ===" -ForegroundColor Cyan
Write-Host "Use a PERSONAL Gmail with 2-Step Verification on, then create an app password at:"
Write-Host "  https://myaccount.google.com/apppasswords"
Write-Host "School or work accounts usually cannot create app passwords."
$gmail = (Read-Host "Sender Gmail address (Enter to skip)").Trim()
if ($gmail) {
    if ($gmail -notmatch "^[^@\s]+@[^@\s]+\.[^@\s]+$") {
        Write-Host "That does not look like an email address. Skipped." -ForegroundColor Yellow
    } else {
        $app = (Plain (Read-Host "App password, 16 letters (typing is hidden)" -AsSecureString)) -replace "\s", ""
        if (-not $app) { Write-Host "No password entered. Email skipped." -ForegroundColor Yellow }
        else {
            if ($app.Length -ne 16) { Write-Host "Note: app passwords are normally 16 characters (yours has $($app.Length))." -ForegroundColor Yellow }
            $text = Set-EnvValue $text "MAIL_MAILER" "smtp"
            $text = Set-EnvValue $text "MAIL_HOST" "smtp.gmail.com"
            $text = Set-EnvValue $text "MAIL_PORT" "587"
            $text = Set-EnvValue $text "MAIL_USERNAME" $gmail
            $text = Set-EnvValue $text "MAIL_PASSWORD" $app
            $text = Set-EnvValue $text "MAIL_FROM_ADDRESS" ('"' + $gmail + '"')
            $text = Set-EnvValue $text "MAIL_FROM_NAME" '"AESSS"'
            $changed = $true
            Write-Host "Email saved." -ForegroundColor Green
        }
    }
}

Write-Host "`n=== 2. GOOGLE SIGN-IN ===" -ForegroundColor Cyan
Write-Host "In Google Cloud (console.cloud.google.com) > Google Auth Platform: create an OAuth client of type 'Web application',"
Write-Host "add yourself under Audience > Test users, and add this exact Authorized redirect URI:"
Write-Host "  http://127.0.0.1:8000/auth/google/callback" -ForegroundColor Yellow
$cid = (Read-Host "Google Client ID (Enter to skip)").Trim()
if ($cid) {
    $sec = (Plain (Read-Host "Google Client secret (typing is hidden)" -AsSecureString)).Trim()
    if (-not $sec) { Write-Host "No secret entered. Google skipped." -ForegroundColor Yellow }
    else {
        if ($cid -notmatch "\.apps\.googleusercontent\.com$") { Write-Host "Note: a Client ID normally ends with .apps.googleusercontent.com" -ForegroundColor Yellow }
        $text = Set-EnvValue $text "GOOGLE_CLIENT_ID" $cid
        $text = Set-EnvValue $text "GOOGLE_CLIENT_SECRET" $sec
        $changed = $true
        Write-Host "Google keys saved." -ForegroundColor Green
    }
}

if ($changed) {
    [IO.File]::WriteAllText((Join-Path $PSScriptRoot ".env"), $text, (New-Object Text.UTF8Encoding($false)))
    php artisan config:clear | Out-Null
    Write-Host "`n.env updated. Restart start.bat (close it and run it again) so the new settings load." -ForegroundColor Green
} else {
    Write-Host "`nNothing changed." -ForegroundColor Yellow
}
Write-Host "Run diagnose.bat any time to check the settings and send a test email."
Pause-Exit 0
