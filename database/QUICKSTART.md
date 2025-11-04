# Quick Start Guide - SM City General Santos Parking Database

## 🚀 Get Started in 2 Minutes

### Prerequisites
- ✅ XAMPP installed with MySQL running
- ✅ Browser or MySQL client ready

### Step 1: Import Database

**Option A: phpMyAdmin (Easiest)**

1. Open: `http://localhost/phpmyadmin`
2. Click **"Import"** tab
3. Choose `schema.sql` → Click **"Go"**
4. Click **"Import"** again
5. Choose `sample_data.sql` → Click **"Go"**

**Option B: Command Line**

```bash
cd C:\xampp\mysql\bin
mysql -u root < C:\xampp\htdocs\sm_parking\database\schema.sql
mysql -u root < C:\xampp\htdocs\sm_parking\database\sample_data.sql
```

### Step 2: Verify

```sql
USE sm_parking_db;
SHOW TABLES;
```

You should see: `User`, `Vehicle`, `ParkingSlot`, `Transaction`, `Penalty`, etc.

### Step 3: Test a Query

```sql
-- View all current parked vehicles
SELECT * FROM vw_current_parking_status;

-- Check parking utilization
SELECT * FROM vw_slot_utilization;

-- Find available slots on floor 2
SELECT ps.SlotID, pz.Name AS ZoneName
FROM ParkingSlot ps
JOIN ParkingZone pz ON ps.ZoneID = pz.ZoneID
JOIN ParkingFloor pf ON ps.FloorID = pf.FloorID
WHERE pf.FloorNumber = 2 AND ps.Status = 'Available';
```

## 📊 What You Got

- **10 Tables** with proper relationships
- **3 Views** for common queries  
- **72 Sample Parking Slots** across 4 floors
- **10 Vehicles** with sample data
- **10 Transactions** (8 active, 2 completed)
- **5 Penalty Records** with 1 payment

## 🔍 Database Structure

```
User → Admin (1 Admin)
User → ActivityLog (10 logs)

Vehicle → Transaction (10 transactions)
ParkingFloor → ParkingSlot (4 floors, 72 slots)
ParkingZone → ParkingSlot (6 zones)

Transaction → Penalty (5 penalties)
Penalty → Payment (1 payment)
```

## 📁 Files in Database Folder

| File | Purpose |
|------|---------|
| `schema.sql` | Database structure (CREATE TABLE statements) |
| `sample_data.sql` | Test data for all tables |
| `README.md` | Complete documentation |
| `INSTALLATION.md` | Detailed setup guide |
| `ER_Diagram.txt` | Visual relationship diagram |
| `QUICKSTART.md` | This quick guide |

## 💡 Common Tasks

### Find Available Parking
```sql
SELECT * FROM ParkingSlot WHERE Status = 'Available';
```

### Check User Activity
```sql
SELECT * FROM ActivityLog 
WHERE ActivityType = 'ENTRY' 
ORDER BY CreatedAt DESC;
```

### View Unpaid Penalties
```sql
SELECT * FROM vw_unpaid_penalties;
```

### Add a New Vehicle
```sql
INSERT INTO Vehicle (LicensePlate, Owner, Model)
VALUES ('NEW-1234', 'John Doe', 'Toyota Corolla');
```

### Record Parking Entry
```sql
INSERT INTO Transaction (VehicleID, SlotID, EntryTime)
VALUES (1, 1, NOW());
```

## 🔗 Need More Help?

- **Full Documentation:** See [README.md](README.md)
- **Installation Issues:** See [INSTALLATION.md](INSTALLATION.md)
- **Database Design:** See [ER_Diagram.txt](ER_Diagram.txt)

## ✅ Installation Checklist

- [ ] XAMPP MySQL is running
- [ ] Database schema imported successfully
- [ ] Sample data imported successfully
- [ ] Verified tables exist (10 tables)
- [ ] Tested at least one query
- [ ] Ready to develop application!

---

**Ready to build your parking management system!** 🎉

