#!/bin/bash
# Setup database for standalone version

echo "=========================================="
echo "  Berufsmesse Database Setup"
echo "=========================================="
echo ""

# Check if mysql command exists
if ! command -v mysql &> /dev/null
then
    echo "ERROR: MySQL client is not installed!"
    echo "Please install MySQL or MariaDB first."
    exit 1
fi

echo "This script will:"
echo "  1. Create the 'berufsmesse' database"
echo "  2. Import the database schema"
echo ""

# Get parent directory
PARENT_DIR="$(dirname "$0")/.."

# Check if SQL file exists
if [ ! -f "$PARENT_DIR/berufsmesse.sql" ]; then
    echo "ERROR: berufsmesse.sql not found!"
    exit 1
fi

# Prompt for MySQL credentials
read -p "MySQL root password (press Enter if none): " -s MYSQL_PASS
echo ""

# Create database
echo "Creating database..."
if [ -z "$MYSQL_PASS" ]; then
    mysql -u root -e "CREATE DATABASE IF NOT EXISTS berufsmesse CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
    if [ $? -eq 0 ]; then
        echo "✓ Database created successfully"
    else
        echo "✗ Failed to create database"
        exit 1
    fi

    # Import schema
    echo "Importing database schema..."
    mysql -u root berufsmesse < "$PARENT_DIR/berufsmesse.sql"
    if [ $? -eq 0 ]; then
        echo "✓ Schema imported successfully"
    else
        echo "✗ Failed to import schema"
        exit 1
    fi

    # Import migrations
    if [ -f "$PARENT_DIR/migrations.sql" ]; then
        echo "Importing migrations..."
        mysql -u root berufsmesse < "$PARENT_DIR/migrations.sql"
        if [ $? -eq 0 ]; then
            echo "✓ Migrations imported successfully"
        else
            echo "⚠ Warning: Migrations import had errors (may be normal if already applied)"
        fi
    fi
else
    mysql -u root -p"$MYSQL_PASS" -e "CREATE DATABASE IF NOT EXISTS berufsmesse CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
    if [ $? -eq 0 ]; then
        echo "✓ Database created successfully"
    else
        echo "✗ Failed to create database"
        exit 1
    fi

    # Import schema
    echo "Importing database schema..."
    mysql -u root -p"$MYSQL_PASS" berufsmesse < "$PARENT_DIR/berufsmesse.sql"
    if [ $? -eq 0 ]; then
        echo "✓ Schema imported successfully"
    else
        echo "✗ Failed to import schema"
        exit 1
    fi

    # Import migrations
    if [ -f "$PARENT_DIR/migrations.sql" ]; then
        echo "Importing migrations..."
        mysql -u root -p"$MYSQL_PASS" berufsmesse < "$PARENT_DIR/migrations.sql"
        if [ $? -eq 0 ]; then
            echo "✓ Migrations imported successfully"
        else
            echo "⚠ Warning: Migrations import had errors (may be normal if already applied)"
        fi
    fi
fi

echo ""
echo "=========================================="
echo "  Database setup complete!"
echo "=========================================="
echo ""
echo "Next steps:"
echo "  1. Run ./start.sh to start the server"
echo "  2. Open http://localhost:8000"
echo "  3. Navigate to http://localhost:8000/setup.php"
echo ""
