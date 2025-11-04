# Installation Guide - SM City General Santos Parking Database

## Quick Setup Guide

### Method 1: Using MySQL Command Line

1. **Open Command Prompt or PowerShell**
   
   ```bash
   cd C:\xampp\mysql\bin
   ```

2. **Login to MySQL**
   
   ```bash
   mysql -u root -p
   ```
   (Press Enter when prompted for password, or enter your root password)

3. **Import the Database**
   
   ```bash
   source C:\xampp\htdocs\sm_parking\database\schema.sql
   source C:\xampp\htdocs\sm_parking\database\sample_data.sql
   ```
   
   Or from outside MySQL:
   ```bash
   mysql -u root -p < C:\xampp\htdocs\sm_parking\database\schema.sql
   mysql -u root -p < C:\xampp\htdocs\sm_parking\database\sample_data.sql
   ```

4. **Verify Installation**
   
   ```sql
   USE sm_parking_db;
   SHOW TABLES;
   SELECT * FROM User LIMIT 5;
   ```

### Method 2: Using phpMyAdmin

1. **Start XAMPP Services**
   - Open XAMPP Control Panel
   - Click "Start" for Apache
   - Click "Start" for MySQL

2. **Access phpMyAdmin**
   - Open browser
   - Navigate to: `http://localhost/phpmyadmin`

3. **Import Schema**
   - Click on "Import" tab in the top menu
   - Click "Choose File" button
   - Select: `C:\xampp\htdocs\sm_parking\database\schema.sql`
   - Scroll down and click "Go" button
   - Wait for success message

4. **Import Sample Data**
   - Click on "Import" tab again
   - Click "Choose File" button
   - Select: `C:\xampp\htdocs\sm_parking\database\sample_data.sql`
   - Scroll down and click "Go" button
   - Wait for success message

5. **Verify Installation**
   - Click on `sm_parking_db` in the left sidebar
   - You should see 10 tables listed
   - Click on "User" table to view sample data

### Method 3: Using MySQL Workbench

1. **Open MySQL Workbench**
   - Connect to your local MySQL server

2. **Create New Schema**
   - Right-click in schemas panel
   - Select "Create Schema"
   - Name: `sm_parking_db`
   - Click "Apply"

3. **Import Schema**
   - Click on "Server" → "Data Import"
   - Select "Import from Self-Contained File"
   - Browse to: `C:\xampp\htdocs\sm_parking\database\schema.sql`
   - Under "Default Target Schema", select `sm_parking_db`
   - Click "Start Import"

4. **Import Sample Data**
   - Repeat step 3 with `sample_data.sql` file

5. **Verify Installation**
   - Refresh schemas
   - Expand `sm_parking_db` → Tables
   - Right-click any table → "Select Rows - Limit 1000"

## Verification Queries

After installation, run these queries to verify everything is set up correctly:

```sql
-- 1. Check all tables exist
USE sm_parking_db;
SHOW TABLES;

-- Expected result: 10 tables should be listed
-- User, Vehicle, ParkingFloor, ParkingZone, ParkingSlot, Transaction, Penalty, Payment, ActivityLog, Admin

-- 2. Check row counts
SELECT 'User' AS TableName, COUNT(*) AS Count FROM User
UNION ALL SELECT 'Admin', COUNT(*) FROM Admin
UNION ALL SELECT 'Vehicle', COUNT(*) FROM Vehicle
UNION ALL SELECT 'ParkingFloor', COUNT(*) FROM ParkingFloor
UNION ALL SELECT 'ParkingZone', COUNT(*) FROM ParkingZone
UNION ALL SELECT 'ParkingSlot', COUNT(*) FROM ParkingSlot
UNION ALL SELECT 'Transaction', COUNT(*) FROM Transaction
UNION ALL SELECT 'Penalty', COUNT(*) FROM Penalty
UNION ALL SELECT 'Payment', COUNT(*) FROM Payment
UNION ALL SELECT 'ActivityLog', COUNT(*) FROM ActivityLog;

-- Expected results:
-- User: 7
-- Admin: 1
-- Vehicle: 10
-- ParkingFloor: 4
-- ParkingZone: 6
-- ParkingSlot: 72
-- Transaction: 10
-- Penalty: 5
-- Payment: 1
-- ActivityLog: 10

-- 3. Test a view
SELECT * FROM vw_current_parking_status;

-- 4. Test relationships
SELECT v.LicensePlate, v.Owner, t.EntryTime, ps.Status
FROM Vehicle v
JOIN Transaction t ON v.VehicleID = t.VehicleID
JOIN ParkingSlot ps ON t.SlotID = ps.SlotID
LIMIT 5;
```

## Troubleshooting

### Error: "Access denied for user 'root'@'localhost'"

**Solution:**
- If using XAMPP default installation, the root password might be empty
- Try: `mysql -u root` (without -p flag)
- Or reset MySQL root password

### Error: "Database already exists"

**Solution:**
- The schema.sql includes `DROP DATABASE` command
- If it persists, manually drop: `DROP DATABASE IF EXISTS sm_parking_db;`
- Then re-run schema.sql

### Error: "Foreign key constraint fails"

**Solution:**
- Import schema.sql before sample_data.sql
- Check that all referenced tables exist
- Verify AUTO_INCREMENT values are set correctly

### Import File is Empty or Corrupted

**Solution:**
- Re-download the files
- Check file encoding (should be UTF-8)
- Verify file paths are correct

### phpMyAdmin Upload Size Limit

**Solution:**
- Edit `php.ini` file (in XAMPP: `C:\xampp\php\php.ini`)
- Increase `upload_max_filesize` and `post_max_size`
- Restart Apache

### Sample Data Shows 0 Records

**Solution:**
- Check if foreign key constraints are satisfied
- Verify primary key values in parent tables
- Check MySQL error log for specific issues

## Database Configuration

### Recommended MySQL Settings

Add to `my.ini` or `my.cnf`:

```ini
[mysqld]
max_connections = 200
innodb_buffer_pool_size = 1G
innodb_log_file_size = 256M
default-storage-engine = InnoDB
character-set-server = utf8mb4
collation-server = utf8mb4_unicode_ci
```

### Connection String Examples

**PHP (PDO):**
```php
$host = 'localhost';
$dbname = 'sm_parking_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", 
                   $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
}
```

**Node.js:**
```javascript
const mysql = require('mysql2');
const connection = mysql.createConnection({
  host: 'localhost',
  user: 'root',
  password: '',
  database: 'sm_parking_db'
});
```

**Python:**
```python
import mysql.connector

config = {
    'host': 'localhost',
    'user': 'root',
    'password': '',
    'database': 'sm_parking_db',
    'charset': 'utf8mb4'
}

conn = mysql.connector.connect(**config)
```

## Next Steps

After successful installation:

1. Read the [README.md](README.md) for database documentation
2. Review the [ER_Diagram.txt](ER_Diagram.txt) for relationships
3. Test the views and sample queries
4. Integrate with your application
5. Set up regular backups

## Backup and Restore

### Create Backup
```bash
mysqldump -u root -p sm_parking_db > backup_$(date +%Y%m%d_%H%M%S).sql
```

### Restore from Backup
```bash
mysql -u root -p sm_parking_db < backup_20241103_120000.sql
```

### Automated Backup Script (Windows)
Create `backup.bat`:
```batch
@echo off
set BACKUP_DIR=C:\xampp\backups
set DB_NAME=sm_parking_db
set DATE=%date:~-4%%date:~-7,2%%date:~-10,2%

mkdir "%BACKUP_DIR%" 2>nul
cd C:\xampp\mysql\bin
mysqldump -u root -p%1 %DB_NAME% > "%BACKUP_DIR%\backup_%DATE%.sql"
echo Backup completed: backup_%DATE%.sql
```

Run: `backup.bat your_password`

## Support

For installation issues:
1. Check error messages carefully
2. Review MySQL error logs
3. Verify all prerequisites are met
4. Ensure proper file permissions
5. Contact support with specific error details

## File Locations Summary

```
C:\xampp\htdocs\sm_parking\
└── database\
    ├── schema.sql           # Database structure and tables
    ├── sample_data.sql      # Sample data for testing
    ├── README.md            # Complete database documentation
    ├── INSTALLATION.md      # This file
    └── ER_Diagram.txt       # Entity Relationship diagram
```

