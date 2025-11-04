# SM City General Santos Parking Management System Database

## Overview

This database manages all aspects of the SM City General Santos parking facility, including user management, vehicle tracking, parking slot allocation, transactions, penalties, and activity logging.

## Database Structure

The database consists of 10 normalized tables designed following database normalization principles (1NF, 2NF, 3NF).

## Installation Instructions

### Prerequisites
- MySQL 5.7 or higher / MariaDB 10.2 or higher
- XAMPP installed and running
- phpMyAdmin or MySQL command line client

### Setup Steps

1. **Start XAMPP Services**
   - Open XAMPP Control Panel
   - Start Apache and MySQL services

2. **Import Database Schema**
   ```bash
   mysql -u root -p < database/schema.sql
   ```
   Or via phpMyAdmin:
   - Navigate to `http://localhost/phpmyadmin`
   - Click "Import" tab
   - Select `database/schema.sql`
   - Click "Go"

3. **Import Sample Data (Optional)**
   ```bash
   mysql -u root -p < database/sample_data.sql
   ```
   Or via phpMyAdmin:
   - After schema import, click "Import" again
   - Select `database/sample_data.sql`
   - Click "Go"

## Database Tables

### 1. User
Stores information about all system users (Admins, Managers, Attendants).

**Columns:**
- `UserID` (PK): Unique user identifier
- `Name`: Full name of user
- `Role`: User role (Attendant/Manager/Admin)
- `ContactInfo`: Contact details
- `CreatedAt`: Account creation timestamp

### 2. Vehicle
Stores registered vehicles in the parking system.

**Columns:**
- `VehicleID` (PK): Unique vehicle identifier
- `LicensePlate`: Vehicle license plate number (UNIQUE)
- `Owner`: Owner's full name
- `Model`: Vehicle model information
- `CreatedAt`: Vehicle record added date

### 3. ParkingSlot
Manages individual parking slots across floors and zones.

**Columns:**
- `SlotID` (PK): Unique identifier for slot
- `FloorID` (FK): Reference to ParkingFloor
- `ZoneID` (FK): Reference to ParkingZone
- `HoursAllowed`: Maximum parking hours allowed (0 = unlimited)
- `Capacity`: Number of vehicles that can park simultaneously (minimum 1)

### 4. ParkingFloor
Defines parking floors in the facility.

**Columns:**
- `FloorID` (PK): Unique floor identifier
- `FloorNumber`: Floor number (e.g., 1, 2, 3...)
- `Capacity`: Total parking slots on floor

### 5. ParkingZone
Defines different parking zones within floors.

**Columns:**
- `ZoneID` (PK): Zone identifier
- `Name`: Name of the zone
- `Description`: Description of zone area

### 6. Transaction
Records all parking events.

**Columns:**
- `TransactionID` (PK): Unique parking event ID
- `VehicleID` (FK): Vehicle involved
- `SlotID` (FK): Parking slot used
- `EntryTime`: Vehicle entry timestamp
- `ExitTime`: Vehicle exit timestamp
- `Status`: Current status (Active/Completed)

### 7. Penalty
Tracks parking violations and penalties.

**Columns:**
- `PenaltyID` (PK): Unique penalty record ID
- `TransactionID` (FK): Related transaction
- `Amount`: Penalty amount
- `Reason`: Penalty reason description
- `DateIssued`: Date penalty was applied
- `Status`: Penalty status (Paid/Unpaid/Pending)

### 8. Payment
Records payments for penalties.

**Columns:**
- `PaymentID` (PK): Unique payment record ID
- `PenaltyID` (FK): Associated penalty
- `AmountPaid`: Paid amount
- `PaymentDate`: Date of payment
- `PaymentStatus`: Payment status (Paid/Pending)

### 9. ActivityLog
Tracks all system activities and user actions.

**Columns:**
- `LogID` (PK): Unique log identifier
- `UserID` (FK): Reference to User
- `ActivityType`: Type of activity (LOGIN/LOGOUT/ENTRY/EXIT/PENALTY_APPLIED)
- `Description`: Description of activity
- `IPAddress`: User IP address
- `CreatedAt`: Timestamp of activity

### 10. Admin
Stores administrator-specific information and permissions.

**Columns:**
- `AdminID` (PK): Unique admin identifier
- `UserID` (FK): Reference to User
- `Permissions`: Admin permissions description

## Database Relationships

```
User (1) ──→ (0..1) Admin
              │
              ├──→ (1..N) ActivityLog

Vehicle (1) ──→ (0..N) Transaction

ParkingFloor (1) ──→ (0..N) ParkingSlot

ParkingZone (1) ──→ (0..N) ParkingSlot

ParkingSlot (1) ──→ (0..N) Transaction

Transaction (1) ──→ (0..N) Penalty

Penalty (1) ──→ (0..N) Payment
```

## Database Views

### vw_current_parking_status
Displays all currently parked vehicles with their location and duration.

**Use Case:** Real-time monitoring of occupied parking slots.

### vw_slot_utilization
Shows parking utilization statistics by floor and zone.

**Use Case:** Generate utilization reports for management.

### vw_unpaid_penalties
Lists all unpaid and pending penalties with vehicle information.

**Use Case:** Payment collection tracking.

## Normalization Details

### First Normal Form (1NF)
- All tables have atomic values
- No repeating groups
- Unique primary keys defined

### Second Normal Form (2NF)
- All tables are in 1NF
- Non-key attributes are fully functionally dependent on primary keys
- Partial dependencies eliminated

### Third Normal Form (3NF)
- All tables are in 2NF
- No transitive dependencies
- Example: Removed `VehicleOwner` and `ContactNumber` from Penalty table to Vehicle table

## Sample Data

The `sample_data.sql` file includes:
- 7 users (1 Admin, 2 Managers, 4 Attendants)
- 10 vehicles
- 4 parking floors
- 6 parking zones
- 72 parking slots across all floors/zones
- 10 parking transactions (8 active, 2 completed)
- 5 penalty records (3 unpaid, 1 pending, 1 paid)
- 1 payment record
- 10 activity log entries

## Common Queries

### Check Current Parking Status
```sql
SELECT * FROM vw_current_parking_status;
```

### View Slot Utilization
```sql
SELECT * FROM vw_slot_utilization;
```

### Find Available Slots on a Specific Floor
```sql
SELECT ps.SlotID, pz.Name AS ZoneName
FROM ParkingSlot ps
JOIN ParkingZone pz ON ps.ZoneID = pz.ZoneID
JOIN ParkingFloor pf ON ps.FloorID = pf.FloorID
WHERE pf.FloorNumber = 2 AND ps.Status = 'Available';
```

### Get Unpaid Penalties
```sql
SELECT * FROM vw_unpaid_penalties;
```

### View User Activity Log
```sql
SELECT al.*, u.Name, u.Role
FROM ActivityLog al
JOIN User u ON al.UserID = u.UserID
WHERE al.ActivityType = 'LOGIN'
ORDER BY al.CreatedAt DESC;
```

### Calculate Total Revenue by Date
```sql
SELECT DATE(p.PaymentDate) AS Date, SUM(p.AmountPaid) AS TotalRevenue
FROM Payment p
WHERE p.PaymentStatus = 'Paid'
GROUP BY DATE(p.PaymentDate)
ORDER BY Date DESC;
```

## Maintenance

### Backup Database
```bash
mysqldump -u root -p sm_parking_db > backup_$(date +%Y%m%d).sql
```

### Restore Database
```bash
mysql -u root -p sm_parking_db < backup_20241103.sql
```

## Security Considerations

1. **Access Control:** Implement role-based access control
2. **Password Hashing:** Store user passwords using bcrypt or Argon2
3. **Input Validation:** Sanitize all user inputs to prevent SQL injection
4. **Connection Security:** Use prepared statements and parameterized queries
5. **Audit Trail:** ActivityLog table tracks all user actions
6. **Backup Strategy:** Regular automated backups recommended

## Future Enhancements

1. Add `VehicleType` table for 1NF normalization
2. Implement parking rate calculations based on duration
3. Add payment gateway integration
4. Create stored procedures for common operations
5. Add triggers for automatic status updates
6. Implement soft deletes for audit trail
7. Add indexes for performance optimization on large datasets
8. Create reporting dashboard views

## Support

For issues or questions regarding the database:
- Review this README
- Check the SQL schema comments
- Contact the development team

## License

This database schema is part of the SM City General Santos Parking Management System.

