@echo off
setlocal
cd /d "%~dp0"
where.exe php >nul 2>&1
if errorlevel 1 (
  echo PHP is required. Add an approved PHP 8.3 or newer to PATH.
  exit /b 1
)
rem Bind all network interfaces so a phone on the same LAN can reach the API.
php -d upload_tmp_dir="%TEMP%" -d upload_max_filesize=10M -d post_max_size=25M -d display_errors=0 -S 0.0.0.0:8000 -t public vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php
