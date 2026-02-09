@echo off
REM Setup database for standalone version (Windows)

echo ==========================================
echo   Berufsmesse Database Setup
echo ==========================================
echo.

REM Check if mysql command exists
where mysql >nul 2>nul
if %ERRORLEVEL% NEQ 0 (
    echo ERROR: MySQL client is not installed!
    echo Please install MySQL or MariaDB first.
    pause
    exit /b 1
)

echo This script will:
echo   1. Create the 'berufsmesse' database
echo   2. Import the database schema
echo.

REM Get parent directory
cd /d "%~dp0\.."

REM Check if SQL file exists
if not exist "berufsmesse.sql" (
    echo ERROR: berufsmesse.sql not found!
    pause
    exit /b 1
)

REM Prompt for MySQL credentials
set /p MYSQL_USER="MySQL username (default: root): "
if "%MYSQL_USER%"=="" set MYSQL_USER=root

echo.
echo Enter MySQL password (or press Enter if none)
set "MYSQL_PASS="
set /p MYSQL_PASS="Password: "

echo.
echo Creating database...

if "%MYSQL_PASS%"=="" (
    mysql -u %MYSQL_USER% -e "CREATE DATABASE IF NOT EXISTS berufsmesse CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
) else (
    mysql -u %MYSQL_USER% -p%MYSQL_PASS% -e "CREATE DATABASE IF NOT EXISTS berufsmesse CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
)

if %ERRORLEVEL% EQU 0 (
    echo [OK] Database created successfully
) else (
    echo [ERROR] Failed to create database
    pause
    exit /b 1
)

echo Importing database schema...

if "%MYSQL_PASS%"=="" (
    mysql -u %MYSQL_USER% berufsmesse < berufsmesse.sql
) else (
    mysql -u %MYSQL_USER% -p%MYSQL_PASS% berufsmesse < berufsmesse.sql
)

if %ERRORLEVEL% EQU 0 (
    echo [OK] Schema imported successfully
) else (
    echo [ERROR] Failed to import schema
    pause
    exit /b 1
)

REM Import migrations if they exist
if exist "migrations.sql" (
    echo Importing migrations...
    if "%MYSQL_PASS%"=="" (
        mysql -u %MYSQL_USER% berufsmesse < migrations.sql
    ) else (
        mysql -u %MYSQL_USER% -p%MYSQL_PASS% berufsmesse < migrations.sql
    )
    if %ERRORLEVEL% EQU 0 (
        echo [OK] Migrations imported successfully
    ) else (
        echo [WARNING] Migrations import had errors (may be normal if already applied)
    )
)

echo.
echo ==========================================
echo   Database setup complete!
echo ==========================================
echo.
echo Next steps:
echo   1. Run start.bat to start the server
echo   2. Open http://localhost:8000
echo   3. Navigate to http://localhost:8000/setup.php
echo.
pause
