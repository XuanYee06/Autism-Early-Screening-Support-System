@echo off
REM ------------------------------------------------------------------
REM  AESSS one-step setup (Laragon / XAMPP on Windows)
REM  Creates the MySQL database AESSS (if missing), adds all tables and
REM  columns, and the required data. Your existing data is kept.
REM  Run it again whenever you copy in a new version of the code.
REM ------------------------------------------------------------------
cd /d "%~dp0"
where php >nul 2>nul || (echo PHP was not found. Open this folder in the Laragon Terminal and run: php artisan aesss:setup & pause & exit /b 1)
php artisan aesss:setup
echo.
pause
