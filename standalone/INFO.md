# Standalone Version Summary

## 📁 What's in the `/standalone` folder?

This folder contains everything you need to run the Berufsmesse application **without XAMPP**.

### Files Created

1. **start.sh** / **start.bat** - Server startup scripts
2. **setup-database.sh** / **setup-database.bat** - Database setup scripts
3. **config.php** - Standalone configuration file
4. **QUICKSTART.md** - Simple 3-step setup guide
5. **README.md** - Complete documentation

## 🎯 How It Works

Instead of XAMPP (Apache + MySQL + PHP bundle), this uses:
- **PHP's built-in web server** (no Apache needed)
- **MySQL/MariaDB** (separate installation)
- **Port 8000** (instead of 80)

## 🚀 Quick Start

```bash
# 1. Setup database
cd standalone
./setup-database.sh   # Linux/Mac
# OR
setup-database.bat    # Windows

# 2. Start server
./start.sh            # Linux/Mac
# OR
start.bat             # Windows

# 3. Open browser
Open http://localhost:8000
```

## 📋 Requirements

- PHP 7.4+ with MySQLi extension
- MySQL or MariaDB server
- Any modern web browser

## ✨ Benefits

- ✅ No XAMPP required
- ✅ Lightweight (just PHP + MySQL)
- ✅ Easy to start/stop
- ✅ Portable
- ✅ Same functionality as XAMPP version

## 📖 Documentation

- **QUICKSTART.md** - Fast setup (recommended)
- **README.md** - Complete guide with troubleshooting

## 🔄 Switching Back

Your original `config.php` is backed up as `config.php.backup`

To restore:
```bash
rm config.php
mv config.php.backup config.php
```

## ⚠️ Important Notes

- This is for **development only**
- The PHP built-in server is **not for production**
- Only accessible from localhost by default
- For production, use proper Apache/Nginx setup

---

**Ready to start?** Open `QUICKSTART.md` for a simple 3-step guide!
