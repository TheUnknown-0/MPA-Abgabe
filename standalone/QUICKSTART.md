# 🚀 Quick Start - 3 Steps to Run Without XAMPP

## Step 1: Install Requirements

### Windows
1. Download PHP: https://windows.php.net/download/
   - Get "VS16 x64 Thread Safe" ZIP
   - Extract to `C:\php`
   - Add `C:\php` to your system PATH

2. Download MySQL: https://dev.mysql.com/downloads/mysql/
   - Run the installer
   - Choose "Developer Default"
   - Set root password (or leave empty)

### Linux (Ubuntu/Debian)
```bash
sudo apt-get update
sudo apt-get install php php-mysqli mariadb-server
sudo systemctl start mariadb
```

### macOS
```bash
brew install php mariadb
brew services start mariadb
```

## Step 2: Setup Database

### Windows
```cmd
cd standalone
setup-database.bat
```

### Linux/Mac
```bash
cd standalone
./setup-database.sh
```

## Step 3: Start Server

### Windows
```cmd
start.bat
```

### Linux/Mac
```bash
./start.sh
```

## ✅ Done!

Open your browser: **http://localhost:8000**

---

## 📝 Complete First-Time Setup

1. Visit: http://localhost:8000/setup.php
2. Login or register an admin account
3. Start using the application!

---

## 🛑 Stop Server

Press `Ctrl+C` in the terminal window

---

## ⚠️ Troubleshooting

**"php: command not found"**
- PHP is not installed or not in PATH
- Install PHP (see Step 1)

**"Can't connect to MySQL"**
- MySQL/MariaDB is not running
- Windows: `net start MySQL80` (as Administrator)
- Linux: `sudo systemctl start mariadb`
- Mac: `brew services start mariadb`

**"Port 8000 is in use"**
- Change port in start script to 8080 or 3000
- Or stop the process using port 8000

---

Need more help? See `README.md` in the standalone folder.
