-- ============================================================
-- SM City General Santos Parking Management System
-- Sample Data Insertion Script
-- ============================================================
-- This SQL file contains sample data for testing the database
-- ============================================================

USE sm_parking_db;

-- ============================================================
-- TABLE 1: User Sample Data
-- ============================================================
INSERT INTO User (Name, Role, ContactInfo, CreatedAt) VALUES
('Juan Dela Cruz', 'Admin', 'juan.delacruz@smcitygensan.ph', '2024-01-15 08:00:00'),
('Maria Santos', 'Attendant', '09171234567', '2024-01-16 09:00:00'),
('Carlos Reyes', 'Manager', 'carlos.reyes@smcitygensan.ph', '2024-01-17 08:30:00'),
('Anna Garcia', 'Attendant', '09223456789', '2024-01-18 10:00:00'),
('Miguel Torres', 'Attendant', '09334567890', '2024-01-19 07:45:00'),
('Sarah Lopez', 'Attendant', '09445678901', '2024-01-20 09:15:00'),
('Michael Chen', 'Manager', 'michael.chen@smcitygensan.ph', '2024-01-21 08:00:00');

-- ============================================================
-- TABLE 10: Admin Sample Data
-- ============================================================
INSERT INTO Admin (UserID, Permissions) VALUES
(1, 'Full system access: Create/Edit/Delete Users, View Reports, Manage Settings, Handle All Transactions');

-- ============================================================
-- TABLE 2: Vehicle Sample Data
-- ============================================================
INSERT INTO Vehicle (LicensePlate, Owner, Model, CreatedAt) VALUES
('ABC-1234', 'Maria Santos', 'Toyota Vios', '2024-02-01 10:00:00'),
('XYZ-5678', 'Tristan Uy', 'Honda CR-V', '2024-02-02 11:00:00'),
('GHI-9012', 'Roberto Cruz', 'Mitsubishi Montero Sport', '2024-02-03 12:00:00'),
('JKL-3456', 'Jennifer Tan', 'Toyota Wigo', '2024-02-04 13:00:00'),
('MNO-7890', 'James Lim', 'Nissan Navara', '2024-02-05 14:00:00'),
('PQR-1357', 'Angela Villanueva', 'Mazda CX-5', '2024-02-06 15:00:00'),
('STU-2468', 'Robert Mendoza', 'Suzuki Ertiga', '2024-02-07 16:00:00'),
('VWX-3691', 'Patricia Ramos', 'Ford Everest', '2024-02-08 17:00:00'),
('YZA-2580', 'David Flores', 'Hyundai Tucson', '2024-02-09 18:00:00'),
('BCD-1470', 'Grace Ong', 'Kia Sorento', '2024-02-10 19:00:00');

-- ============================================================
-- TABLE 4: ParkingFloor Sample Data
-- ============================================================
INSERT INTO ParkingFloor (FloorNumber, Capacity) VALUES
(1, 50),
(2, 60),
(3, 55),
(4, 45);

-- ============================================================
-- TABLE 5: ParkingZone Sample Data
-- ============================================================
INSERT INTO ParkingZone (Name, Description) VALUES
('Zone A', 'Entry/Exit area - 15 minute slots'),
('Zone B', 'Regular parking - Standard duration'),
('Zone C', 'Premium parking - Near elevators'),
('Zone D', 'Disabled parking - Accessibility focused'),
('Zone E', 'Motorcycle parking area'),
('Zone F', 'SUV/Large vehicle parking');

-- ============================================================
-- TABLE 3: ParkingSpace Sample Data
-- ============================================================
-- Each Parking Lot (Floor) has multiple Parking Spaces
-- Floor 1 Zones
INSERT INTO ParkingSpace (FloorID, ZoneID, HoursAllowed, Capacity) VALUES
-- Floor 1, Zone A (Entry/Exit area - 15 minute slots)
(1, 1, 0, 1), (1, 1, 0, 1), (1, 1, 0, 1), (1, 1, 0, 1), (1, 1, 0, 1),
(1, 1, 0, 1), (1, 1, 0, 1), (1, 1, 0, 1), (1, 1, 0, 1), (1, 1, 0, 1),
-- Floor 1, Zone B (Regular parking)
(1, 2, 0, 1), (1, 2, 0, 1), (1, 2, 0, 1), (1, 2, 0, 1), (1, 2, 0, 1),
(1, 2, 0, 1), (1, 2, 0, 1), (1, 2, 0, 1), (1, 2, 0, 1), (1, 2, 0, 1),
(1, 2, 0, 1), (1, 2, 0, 1), (1, 2, 0, 1), (1, 2, 0, 1), (1, 2, 0, 1),
(1, 2, 0, 1), (1, 2, 0, 1), (1, 2, 0, 1), (1, 2, 0, 1), (1, 2, 0, 1),
(1, 2, 0, 1), (1, 2, 0, 1), (1, 2, 0, 1), (1, 2, 0, 1), (1, 2, 0, 1),

-- Floor 2 Zones
-- Floor 2, Zone C (Premium parking)
(2, 3, 0, 2), (2, 3, 0, 2), (2, 3, 0, 2), (2, 3, 0, 2), (2, 3, 0, 2),
(2, 3, 0, 2), (2, 3, 0, 2), (2, 3, 0, 2), (2, 3, 0, 2), (2, 3, 0, 2),
(2, 3, 0, 2), (2, 3, 0, 2), (2, 3, 0, 2), (2, 3, 0, 2), (2, 3, 0, 2),
(2, 3, 0, 2), (2, 3, 0, 2), (2, 3, 0, 2), (2, 3, 0, 2), (2, 3, 0, 2),
(2, 3, 0, 2), (2, 3, 0, 2), (2, 3, 0, 2), (2, 3, 0, 2), (2, 3, 0, 2),
-- Floor 2, Zone D (Disabled parking)
(2, 4, 0, 1), (2, 4, 0, 1), (2, 4, 0, 1), (2, 4, 0, 1), (2, 4, 0, 1),
-- Floor 3 Zones
-- Floor 3, Zone E (Motorcycle parking - multiple motorcycles per slot)
(3, 5, 0, 3), (3, 5, 0, 3), (3, 5, 0, 3), (3, 5, 0, 3), (3, 5, 0, 3),
(3, 5, 0, 3), (3, 5, 0, 3), (3, 5, 0, 3), (3, 5, 0, 3), (3, 5, 0, 3),
(3, 5, 0, 3), (3, 5, 0, 3), (3, 5, 0, 3), (3, 5, 0, 3), (3, 5, 0, 3),
(3, 5, 0, 3), (3, 5, 0, 3), (3, 5, 0, 3), (3, 5, 0, 3), (3, 5, 0, 3),
(3, 5, 0, 3), (3, 5, 0, 3), (3, 5, 0, 3), (3, 5, 0, 3), (3, 5, 0, 3),
(3, 5, 0, 3), (3, 5, 0, 3), (3, 5, 0, 3), (3, 5, 0, 3), (3, 5, 0, 3),
-- Floor 3, Zone F (SUV/Large vehicle)
(3, 6, 0, 1), (3, 6, 0, 1), (3, 6, 0, 1), (3, 6, 0, 1), (3, 6, 0, 1),
(3, 6, 0, 1), (3, 6, 0, 1), (3, 6, 0, 1), (3, 6, 0, 1), (3, 6, 0, 1),
(3, 6, 0, 1), (3, 6, 0, 1), (3, 6, 0, 1), (3, 6, 0, 1), (3, 6, 0, 1),
-- Floor 4 Zones
-- Floor 4, Zone B (Regular parking overflow)
(4, 2, 0, 1), (4, 2, 0, 1), (4, 2, 0, 1), (4, 2, 0, 1), (4, 2, 0, 1),
(4, 2, 0, 1), (4, 2, 0, 1), (4, 2, 0, 1), (4, 2, 0, 1), (4, 2, 0, 1),
(4, 2, 0, 1), (4, 2, 0, 1), (4, 2, 0, 1), (4, 2, 0, 1), (4, 2, 0, 1),
(4, 2, 0, 1), (4, 2, 0, 1), (4, 2, 0, 1), (4, 2, 0, 1), (4, 2, 0, 1),
(4, 2, 0, 1), (4, 2, 0, 1), (4, 2, 0, 1), (4, 2, 0, 1), (4, 2, 0, 1);

-- ============================================================
-- TABLE 6: Transaction Sample Data
-- ============================================================
INSERT INTO Transaction (VehicleID, SpaceID, EntryTime, ExitTime, Status) VALUES
-- Active transactions
(1, 5, '2024-11-03 08:00:00', NULL, 'Active'),
(2, 10, '2024-11-03 08:30:00', NULL, 'Active'),
(3, 13, '2024-11-03 09:00:00', NULL, 'Active'),
(4, 17, '2024-11-03 09:15:00', NULL, 'Active'),
(5, 22, '2024-11-03 10:00:00', NULL, 'Active'),
(6, 27, '2024-11-03 10:30:00', NULL, 'Active'),
(7, 32, '2024-11-03 11:00:00', NULL, 'Active'),
(8, 38, '2024-11-03 11:30:00', NULL, 'Active'),
-- Completed transactions
(9, 42, '2024-11-02 14:00:00', '2024-11-02 16:30:00', 'Completed'),
(10, 45, '2024-11-02 15:00:00', '2024-11-02 17:00:00', 'Completed');

-- ============================================================
-- TABLE 7: Penalty Sample Data
-- ============================================================
INSERT INTO Penalty (TransactionID, Amount, Reason, DateIssued, Status) VALUES
(1, 50.00, 'Vehicle parked beyond allowed time (3 hours exceeded)', '2024-11-03', 'Unpaid'),
(3, 100.00, 'Parking in restricted area', '2024-11-03', 'Pending'),
(5, 75.00, 'Vehicle blocking emergency exit', '2024-11-03', 'Unpaid'),
(9, 200.00, 'Damage to parking property', '2024-11-02', 'Paid'),
(2, 50.00, 'Overnight parking without authorization', '2024-11-03', 'Pending');

-- ============================================================
-- TABLE 8: Payment Sample Data
-- ============================================================
INSERT INTO Payment (PenaltyID, AmountPaid, PaymentDate, PaymentStatus) VALUES
(4, 200.00, '2024-11-02', 'Paid');

-- ============================================================
-- TABLE 9: ActivityLog Sample Data
-- ============================================================
INSERT INTO ActivityLog (UserID, ActivityType, Description, IPAddress, CreatedAt) VALUES
(2, 'LOGIN', 'Parking attendant logged into system', '192.168.1.100', '2024-11-03 07:45:00'),
(2, 'ENTRY', 'Vehicle entry recorded: ABC-1234', '192.168.1.100', '2024-11-03 08:00:00'),
(4, 'LOGIN', 'Parking attendant logged into system', '192.168.1.102', '2024-11-03 08:15:00'),
(4, 'ENTRY', 'Vehicle entry recorded: XYZ-5678', '192.168.1.102', '2024-11-03 08:30:00'),
(3, 'LOGIN', 'Manager logged into system', '192.168.1.200', '2024-11-03 09:00:00'),
(2, 'PENALTY_APPLIED', 'Penalty applied: Vehicle ABC-1234 (TransactionID: 1)', '192.168.1.100', '2024-11-03 11:00:00'),
(4, 'EXIT', 'Vehicle exit recorded: XYZ-5678', '192.168.1.102', '2024-11-03 12:30:00'),
(1, 'LOGIN', 'Admin logged into system', '192.168.1.50', '2024-11-03 13:00:00'),
(1, 'LOGIN', 'Admin generated parking utilization report', '192.168.1.50', '2024-11-03 13:15:00'),
(2, 'LOGOUT', 'Parking attendant logged out of system', '192.168.1.100', '2024-11-03 18:00:00');

-- ============================================================
-- END OF SAMPLE DATA
-- ============================================================

-- Display summary of inserted records
SELECT 'User' AS TableName, COUNT(*) AS RecordCount FROM User
UNION ALL SELECT 'Admin', COUNT(*) FROM Admin
UNION ALL SELECT 'Vehicle', COUNT(*) FROM Vehicle
UNION ALL SELECT 'ParkingFloor', COUNT(*) FROM ParkingFloor
UNION ALL SELECT 'ParkingZone', COUNT(*) FROM ParkingZone
UNION ALL SELECT 'ParkingSpace', COUNT(*) FROM ParkingSpace
UNION ALL SELECT 'Transaction', COUNT(*) FROM Transaction
UNION ALL SELECT 'Penalty', COUNT(*) FROM Penalty
UNION ALL SELECT 'Payment', COUNT(*) FROM Payment
UNION ALL SELECT 'ActivityLog', COUNT(*) FROM ActivityLog;

