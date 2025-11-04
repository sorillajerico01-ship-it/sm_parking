# SM City General Santos Parking Management System
## Database Documentation Index

---

## 📚 Documentation Files

### Essential Files

1. **[QUICKSTART.md](QUICKSTART.md)** ⭐ START HERE
   - Get your database up and running in 2 minutes
   - Perfect for first-time users
   - Basic queries and verification

2. **[INSTALLATION.md](INSTALLATION.md)** 🔧
   - Detailed installation instructions
   - Multiple installation methods
   - Troubleshooting guide
   - Connection examples

3. **[schema.sql](schema.sql)** 📐
   - Complete database structure
   - All 10 tables with relationships
   - Indexes and constraints
   - Database views

4. **[sample_data.sql](sample_data.sql)** 🧪
   - Test data for all tables
   - 72 parking slots
   - Sample transactions and activities
   - Ready-to-use examples

### Reference Files

5. **[README.md](README.md)** 📖
   - Complete database documentation
   - Table descriptions and relationships
   - Normalization details
   - Common queries and examples

6. **[ER_Diagram.txt](ER_Diagram.txt)** 📊
   - Visual entity relationship diagram
   - Relationship cardinality
   - Database constraints

---

## 🗂️ Database Tables Overview

| # | Table Name | Primary Key | Description |
|---|-----------|-------------|-------------|
| 1 | **User** | UserID | All system users (Admin/Manager/Attendant) |
| 2 | **Vehicle** | VehicleID | Registered vehicles |
| 3 | **ParkingSlot** | SlotID | Individual parking slots |
| 4 | **ParkingFloor** | FloorID | Floor information |
| 5 | **ParkingZone** | ZoneID | Zone information |
| 6 | **Transaction** | TransactionID | Parking entries/exits |
| 7 | **Penalty** | PenaltyID | Parking violations |
| 8 | **Payment** | PaymentID | Penalty payments |
| 9 | **ActivityLog** | LogID | System audit trail |
| 10 | **Admin** | AdminID | Admin permissions |

---

## 🎯 Quick Navigation

### For First-Time Users
1. Read [QUICKSTART.md](QUICKSTART.md)
2. Run `schema.sql` and `sample_data.sql`
3. Test queries from QUICKSTART.md

### For Developers
1. Review [schema.sql](schema.sql) structure
2. Study [ER_Diagram.txt](ER_Diagram.txt) relationships
3. Read [README.md](README.md) for complete specs

### For Database Administrators
1. Check [INSTALLATION.md](INSTALLATION.md) for setup
2. Review normalization in [README.md](README.md)
3. Use [sample_data.sql](sample_data.sql) for testing

### For Troubleshooting
1. Start with [INSTALLATION.md](INSTALLATION.md)
2. Verify against [schema.sql](schema.sql)
3. Check [README.md](README.md) for constraints

---

## 📋 Table Relationships

```
User (1) → Admin (0..1)
User (1) → ActivityLog (N)

Vehicle (1) → Transaction (N)
ParkingFloor (1) → ParkingSlot (N)
ParkingZone (1) → ParkingSlot (N)
ParkingSlot (1) → Transaction (N)

Transaction (1) → Penalty (N)
Penalty (1) → Payment (N)
```

---

## 🔍 Database Views

| View Name | Purpose |
|-----------|---------|
| `vw_current_parking_status` | All currently parked vehicles |
| `vw_slot_utilization` | Parking utilization by floor/zone |
| `vw_unpaid_penalties` | Outstanding penalty records |

---

## 📦 Normalization

- **1NF** ✅ All attributes are atomic
- **2NF** ✅ No partial dependencies
- **3NF** ✅ No transitive dependencies

---

## 🚀 Quick Start Commands

```bash
# Import database
mysql -u root < schema.sql

# Add sample data
mysql -u root < sample_data.sql

# Connect to database
mysql -u root -e "USE sm_parking_db; SHOW TABLES;"
```

---

## 📝 Sample Queries

```sql
-- Current parking status
SELECT * FROM vw_current_parking_status;

-- Available slots on floor 2
SELECT SlotID FROM ParkingSlot ps
JOIN ParkingFloor pf ON ps.FloorID = pf.FloorID
WHERE pf.FloorNumber = 2 AND ps.Status = 'Available';

-- User activity today
SELECT * FROM ActivityLog
WHERE DATE(CreatedAt) = CURDATE()
ORDER BY CreatedAt DESC;
```

---

## 📞 Support Resources

- **Installation:** See [INSTALLATION.md](INSTALLATION.md)
- **Database Design:** See [README.md](README.md)
- **Quick Setup:** See [QUICKSTART.md](QUICKSTART.md)

---

**Last Updated:** November 2024  
**Database Version:** 1.0.0  
**MySQL Compatible:** 5.7+

