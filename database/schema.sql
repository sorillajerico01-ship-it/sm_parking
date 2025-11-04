-- ============================================================
-- SM City General Santos Parking Management System
-- Database Schema
-- ============================================================
-- This SQL file creates the complete database structure
-- including all tables, indexes, and constraints
-- ============================================================

-- Drop database if exists and create fresh
DROP DATABASE IF EXISTS sm_parking_db;
CREATE DATABASE sm_parking_db;
USE sm_parking_db;

-- ============================================================
-- TABLE 1: User
-- ============================================================
CREATE TABLE User (
    UserID INT AUTO_INCREMENT PRIMARY KEY,
    Name VARCHAR(100) NOT NULL,
    Role VARCHAR(50) NOT NULL COMMENT 'Attendant/Manager/Admin',
    ContactInfo VARCHAR(100) NOT NULL,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_role (Role),
    INDEX idx_created_at (CreatedAt)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 10: Admin (Enhanced Admin Table)
-- ============================================================
CREATE TABLE Admin (
    AdminID INT AUTO_INCREMENT PRIMARY KEY,
    UserID INT NOT NULL,
    Permissions TEXT NOT NULL,
    FOREIGN KEY (UserID) REFERENCES User(UserID) ON DELETE CASCADE,
    INDEX idx_user_id (UserID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 2: Vehicle
-- ============================================================
CREATE TABLE Vehicle (
    VehicleID INT AUTO_INCREMENT PRIMARY KEY,
    LicensePlate VARCHAR(20) NOT NULL UNIQUE,
    Owner VARCHAR(100) NOT NULL,
    Model VARCHAR(50) NOT NULL,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_license_plate (LicensePlate),
    INDEX idx_owner (Owner)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 4: ParkingFloor (Parking Lot)
-- ============================================================
-- Each Parking Floor represents a Parking Lot
-- A Parking Lot contains one or more Parking Spaces
-- ============================================================
CREATE TABLE ParkingFloor (
    FloorID INT AUTO_INCREMENT PRIMARY KEY,
    FloorNumber INT NOT NULL UNIQUE COMMENT 'Parking Lot number (e.g., Floor 1, Floor 2)',
    Capacity INT NOT NULL DEFAULT 0 CHECK (Capacity >= 0) COMMENT 'Total parking spaces capacity on this floor/lot',
    INDEX idx_floor_number (FloorNumber)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 5: ParkingZone
-- ============================================================
CREATE TABLE ParkingZone (
    ZoneID INT AUTO_INCREMENT PRIMARY KEY,
    Name VARCHAR(50) NOT NULL,
    Description TEXT,
    INDEX idx_name (Name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 3: ParkingSpace
-- ============================================================
-- Each Parking Lot (Floor) has one or more Parking Spaces
-- Parking Spaces belong to a specific Floor and Zone
-- ============================================================
CREATE TABLE ParkingSpace (
    SpaceID INT AUTO_INCREMENT PRIMARY KEY,
    FloorID INT NOT NULL COMMENT 'References ParkingFloor (Parking Lot)',
    ZoneID INT NOT NULL COMMENT 'References ParkingZone',
    HoursAllowed INT NOT NULL DEFAULT 0 COMMENT '0 = Unlimited parking time',
    Capacity INT NOT NULL DEFAULT 1 COMMENT 'Number of vehicles that can park simultaneously in this space',
    FOREIGN KEY (FloorID) REFERENCES ParkingFloor(FloorID) ON DELETE CASCADE,
    FOREIGN KEY (ZoneID) REFERENCES ParkingZone(ZoneID) ON DELETE CASCADE,
    INDEX idx_floor_id (FloorID),
    INDEX idx_zone_id (ZoneID),
    INDEX idx_floor_zone (FloorID, ZoneID),
    CHECK (Capacity >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 6: Transaction
-- ============================================================
CREATE TABLE Transaction (
    TransactionID INT AUTO_INCREMENT PRIMARY KEY,
    VehicleID INT NOT NULL,
    SpaceID INT NOT NULL COMMENT 'References ParkingSpace',
    EntryTime DATETIME NOT NULL,
    ExitTime DATETIME NULL,
    Status VARCHAR(20) NOT NULL DEFAULT 'Active' COMMENT 'Active/Completed',
    FOREIGN KEY (VehicleID) REFERENCES Vehicle(VehicleID) ON DELETE CASCADE,
    FOREIGN KEY (SpaceID) REFERENCES ParkingSpace(SpaceID) ON DELETE CASCADE,
    INDEX idx_vehicle_id (VehicleID),
    INDEX idx_space_id (SpaceID),
    INDEX idx_status (Status),
    INDEX idx_entry_time (EntryTime),
    INDEX idx_exit_time (ExitTime),
    CHECK (ExitTime IS NULL OR ExitTime >= EntryTime)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 7: Penalty
-- ============================================================
CREATE TABLE Penalty (
    PenaltyID INT AUTO_INCREMENT PRIMARY KEY,
    TransactionID INT NOT NULL,
    Amount DECIMAL(10, 2) NOT NULL CHECK (Amount >= 0),
    Reason TEXT NOT NULL,
    DateIssued DATE NOT NULL,
    Status VARCHAR(20) NOT NULL DEFAULT 'Unpaid' COMMENT 'Paid/Unpaid/Pending',
    FOREIGN KEY (TransactionID) REFERENCES Transaction(TransactionID) ON DELETE CASCADE,
    INDEX idx_transaction_id (TransactionID),
    INDEX idx_status (Status),
    INDEX idx_date_issued (DateIssued)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 8: Payment
-- ============================================================
CREATE TABLE Payment (
    PaymentID INT AUTO_INCREMENT PRIMARY KEY,
    PenaltyID INT NOT NULL,
    AmountPaid DECIMAL(10, 2) NOT NULL CHECK (AmountPaid >= 0),
    PaymentDate DATE NOT NULL,
    PaymentStatus VARCHAR(20) NOT NULL DEFAULT 'Pending' COMMENT 'Paid/Pending',
    FOREIGN KEY (PenaltyID) REFERENCES Penalty(PenaltyID) ON DELETE CASCADE,
    INDEX idx_penalty_id (PenaltyID),
    INDEX idx_payment_status (PaymentStatus),
    INDEX idx_payment_date (PaymentDate)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 9: ActivityLog
-- ============================================================
CREATE TABLE ActivityLog (
    LogID INT AUTO_INCREMENT PRIMARY KEY,
    UserID INT NOT NULL,
    ActivityType VARCHAR(50) NOT NULL COMMENT 'LOGIN/LOGOUT/ENTRY/EXIT/PENALTY_APPLIED',
    Description TEXT NOT NULL,
    IPAddress VARCHAR(45),
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (UserID) REFERENCES User(UserID) ON DELETE CASCADE,
    INDEX idx_user_id (UserID),
    INDEX idx_activity_type (ActivityType),
    INDEX idx_created_at (CreatedAt)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- VIEWS FOR COMMON QUERIES
-- ============================================================

-- View: Current Parking Status
CREATE VIEW vw_current_parking_status AS
SELECT 
    t.TransactionID,
    v.LicensePlate,
    v.Owner,
    v.Model,
    ps.SpaceID,
    pf.FloorNumber,
    pz.Name AS ZoneName,
    t.EntryTime,
    t.Status,
    TIMESTAMPDIFF(HOUR, t.EntryTime, NOW()) AS HoursParked
FROM Transaction t
JOIN Vehicle v ON t.VehicleID = v.VehicleID
JOIN ParkingSpace ps ON t.SpaceID = ps.SpaceID
JOIN ParkingFloor pf ON ps.FloorID = pf.FloorID
JOIN ParkingZone pz ON ps.ZoneID = pz.ZoneID
WHERE t.Status = 'Active';

-- View: Parking Space Utilization
-- Shows how many parking spaces are available/occupied in each lot (floor) and zone
CREATE VIEW vw_space_utilization AS
SELECT 
    pf.FloorNumber,
    pz.Name AS ZoneName,
    COUNT(ps.SpaceID) AS TotalSpaces,
    SUM(ps.Capacity) AS TotalCapacity,
    COALESCE(SUM(active_count.VehicleCount), 0) AS OccupiedVehicles,
    ROUND(COALESCE(SUM(active_count.VehicleCount), 0) * 100.0 / SUM(ps.Capacity), 2) AS UtilizationRate
FROM ParkingSpace ps
JOIN ParkingFloor pf ON ps.FloorID = pf.FloorID
JOIN ParkingZone pz ON ps.ZoneID = pz.ZoneID
LEFT JOIN (
    SELECT SpaceID, COUNT(*) AS VehicleCount
    FROM Transaction
    WHERE Status = 'Active'
    GROUP BY SpaceID
) active_count ON ps.SpaceID = active_count.SpaceID
GROUP BY pf.FloorNumber, pz.Name;

-- View: Unpaid Penalties Summary
CREATE VIEW vw_unpaid_penalties AS
SELECT 
    p.PenaltyID,
    v.LicensePlate,
    v.Owner,
    p.Amount,
    p.Reason,
    p.DateIssued,
    t.EntryTime,
    DATEDIFF(NOW(), p.DateIssued) AS DaysOverdue
FROM Penalty p
JOIN Transaction t ON p.TransactionID = t.TransactionID
JOIN Vehicle v ON t.VehicleID = v.VehicleID
WHERE p.Status IN ('Unpaid', 'Pending');

-- ============================================================
-- END OF SCHEMA
-- ============================================================

