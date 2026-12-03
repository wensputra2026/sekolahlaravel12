@echo off
title SMAN Benlutu Laravel 12 (PHP 8.4)
set PHP84=C:\laragon\bin\php\php-8.4.25-Win32-vs17-x64\php.exe
if not exist "%PHP84%" (
    echo [ERROR] PHP 8.4 tidak ditemukan di %PHP84%
    echo Silakan pilih PHP 8.4 di Laragon -> Menu -> PHP -> Version.
    pause
    exit /b 1
)
echo Menjalankan Laravel 12 menggunakan PHP 8.4 di http://127.0.0.1:8000 ...
"%PHP84%" artisan serve --host=127.0.0.1 --port=8000
