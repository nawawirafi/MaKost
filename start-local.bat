@echo off
title MaKost (Majene Kost) - Local Web Server
cd /d "%~dp0"

set "PHP_BIN="

where php >nul 2>&1
if %ERRORLEVEL%==0 (
    set "PHP_BIN=php"
)

if not defined PHP_BIN (
    for /d %%D in ("C:\laragon\bin\php\php-*") do (
        if exist "%%D\php.exe" set "PHP_BIN=%%D\php.exe"
    )
)

if not defined PHP_BIN (
    if exist "C:\xampp\php\php.exe" set "PHP_BIN=C:\xampp\php\php.exe"
)

if not defined PHP_BIN (
    echo [ERROR] PHP tidak ditemukan di PATH, Laragon, atau XAMPP.
    echo Pastikan Laragon atau XAMPP sudah terpasang.
    pause
    exit /b 1
)

echo ========================================================
echo   MaKost (Majene Kost) siap berjalan di:
echo   - Beranda   : http://localhost:8000/
echo   - Installer : http://localhost:8000/install.php
echo ========================================================
echo Menggunakan PHP: %PHP_BIN%
echo Pastikan layanan MySQL/MariaDB di Laragon/XAMPP sudah aktif.
echo Tekan Ctrl+C untuk menghentikan server.
echo.

"%PHP_BIN%" -S localhost:8000
pause
