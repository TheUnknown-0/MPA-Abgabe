@echo off
REM Startup script for Windows

echo ==========================================
echo   Berufsmesse Standalone Server
echo ==========================================
echo.

REM Check if PHP is installed
where php >nul 2>nul
if %ERRORLEVEL% NEQ 0 (
    echo ERROR: PHP is not installed!
    echo Please download PHP from https://windows.php.net/download/
    echo Extract it and add to your PATH
    pause
    exit /b 1
)

REM Check PHP version
for /f "delims=" %%i in ('php -r "echo PHP_VERSION;"') do set PHP_VERSION=%%i
echo PHP Version: %PHP_VERSION%
echo.

echo WARNING: Make sure MySQL or MariaDB is installed and running!
echo.

REM Navigate to parent directory
cd /d "%~dp0\.."

REM Create backup and link to standalone config
if exist config.php (
    move config.php config.php.backup
    echo Original config.php backed up to config.php.backup
)
mklink config.php standalone\config.php

echo ==========================================
echo Server starting on http://localhost:8000
echo ==========================================
echo.
echo Press Ctrl+C to stop the server
echo.

REM Start PHP built-in server
php -S localhost:8000

pause
