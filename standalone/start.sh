#!/bin/bash
# Startup script for Linux/Mac

echo "=========================================="
echo "  Berufsmesse Standalone Server"
echo "=========================================="
echo ""

# Check if PHP is installed
if ! command -v php &> /dev/null
then
    echo "ERROR: PHP is not installed!"
    echo "Please install PHP 7.4 or higher:"
    echo "  - Ubuntu/Debian: sudo apt-get install php php-mysqli"
    echo "  - Mac: brew install php"
    exit 1
fi

# Check PHP version
PHP_VERSION=$(php -r 'echo PHP_VERSION;')
echo "PHP Version: $PHP_VERSION"
echo ""

# Check if MySQL/MariaDB is running
echo "Checking database connection..."
if ! command -v mysql &> /dev/null
then
    echo "WARNING: MySQL client not found!"
    echo "Make sure MySQL or MariaDB is installed and running."
    echo ""
fi

# Navigate to parent directory
cd "$(dirname "$0")/.."

# Create symbolic link to standalone config
if [ -f "config.php" ]; then
    mv config.php config.php.backup
    echo "Original config.php backed up to config.php.backup"
fi
ln -sf standalone/config.php config.php

echo "=========================================="
echo "Server starting on http://localhost:8000"
echo "=========================================="
echo ""
echo "Press Ctrl+C to stop the server"
echo ""

# Start PHP built-in server
php -S localhost:8000
