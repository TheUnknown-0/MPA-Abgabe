# Berufsmesse - Standalone Version (Without XAMPP)

This folder contains everything you need to run the Berufsmesse application **without XAMPP** using PHP's built-in web server.

## 📋 Requirements

### Essential
- **PHP 7.4 or higher** with MySQLi extension
- **MySQL or MariaDB** server

### Installation Guides

#### Windows
1. **PHP**: Download from https://windows.php.net/download/
   - Extract to `C:\php`
   - Add `C:\php` to your PATH
   - Copy `php.ini-development` to `php.ini`
   - Enable MySQLi extension: uncomment `extension=mysqli` in `php.ini`

2. **MySQL/MariaDB**:
   - **Option A**: Download MySQL Community Server from https://dev.mysql.com/downloads/mysql/
   - **Option B**: Download MariaDB from https://mariadb.org/download/

#### Linux (Ubuntu/Debian)
```bash
# Install PHP
sudo apt-get update
sudo apt-get install php php-mysqli php-mbstring php-json

# Install MariaDB
sudo apt-get install mariadb-server
sudo mysql_secure_installation
```

#### macOS
```bash
# Using Homebrew
brew install php
brew install mariadb
brew services start mariadb
```

## 🚀 Quick Start

### 1. Setup Database

First, create the database and import the schema:

```bash
# Login to MySQL
mysql -u root -p

# Create database
CREATE DATABASE berufsmesse;
exit;

# Import schema
mysql -u root -p berufsmesse < berufsmesse.sql
```

### 2. Start the Server

#### Windows
Double-click `start.bat` or run in Command Prompt:
```cmd
cd standalone
start.bat
```

#### Linux/Mac
```bash
cd standalone
chmod +x start.sh
./start.sh
```

### 3. Access the Application

Open your web browser and go to:
```
http://localhost:8000
```

## 📝 First-Time Setup

1. **Run Database Migrations**
   After starting the server, navigate to:
   ```
   http://localhost:8000/setup.php
   ```

2. **Login with Default Admin**
   - Check your database for existing admin users
   - Or create one using the register.php page

## ⚙️ Configuration

The standalone version uses `standalone/config.php` which automatically configures:
- Database connection to localhost
- Correct base URL for standalone server
- Upload directory
- PHP settings

If you need to change database settings, edit `standalone/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'berufsmesse');
```

## 🔧 Troubleshooting

### Server won't start
- **Check if PHP is installed**: Run `php -v` in terminal
- **Check if port 8000 is available**: Try changing the port in startup script
  ```bash
  php -S localhost:8080  # Use port 8080 instead
  ```

### Can't connect to database
- **Check if MySQL/MariaDB is running**:
  - Windows: Check Services or Task Manager
  - Linux/Mac: `sudo systemctl status mysql` or `sudo systemctl status mariadb`
- **Start MySQL/MariaDB**:
  - Windows: `net start mysql` (as Administrator)
  - Linux: `sudo systemctl start mariadb`
  - Mac: `brew services start mariadb`

### PHP extensions missing
If you get errors about missing extensions:
1. Find your `php.ini` file: `php --ini`
2. Edit `php.ini` and uncomment these lines (remove the `;`):
   ```ini
   extension=mysqli
   extension=mbstring
   extension=json
   ```
3. Restart the server

### File upload errors
Make sure the `uploads` folder exists and has write permissions:
```bash
mkdir -p uploads
chmod 777 uploads
```

## 🛑 Stopping the Server

Press `Ctrl+C` in the terminal/command prompt where the server is running.

## 🔄 Switching Back to Original Config

The startup script automatically backs up your original `config.php` to `config.php.backup`.

To restore it:
```bash
# Linux/Mac
rm config.php
mv config.php.backup config.php

# Windows
del config.php
ren config.php.backup config.php
```

## 📊 Differences from XAMPP Version

- Uses PHP's built-in web server instead of Apache
- Requires separate MySQL/MariaDB installation
- Runs on port 8000 by default (vs. port 80 in XAMPP)
- Base URL is `/` instead of `/berufsmesse/`
- Lightweight and portable

## 🔒 Security Notes

⚠️ **Important**: The built-in PHP server is for **development only**!

- Do NOT use in production
- Do NOT expose to the internet
- Only accessible from localhost by default

For production deployment, use Apache/Nginx with proper security configuration.

## 💡 Advanced Usage

### Change Port
Edit the startup script and change `8000` to your preferred port:
```bash
php -S localhost:3000  # Use port 3000
```

### Access from Other Devices (Same Network)
```bash
php -S 0.0.0.0:8000  # WARNING: Less secure!
```
Then access via your computer's IP address: `http://192.168.1.x:8000`

### Enable HTTPS
The built-in server doesn't support HTTPS. For secure connections, use:
- Ngrok: `ngrok http 8000`
- Local Apache/Nginx with SSL certificates

## 📖 Additional Documentation

- `../INSTALLATION.md` - Installation and setup guide
- `../CHANGES.md` - Feature documentation
- `../GUIDED_TOURS.md` - User guide

## ❓ Support

If you encounter issues:
1. Check the troubleshooting section above
2. Review error messages in the terminal
3. Check PHP error logs
4. Verify MySQL/MariaDB is running
