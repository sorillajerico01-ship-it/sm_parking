-- ============================================================
-- Migration Script: Add Capacity and HoursAllowed to ParkingSlot
-- Remove Status column (replaced by Capacity-based logic)
-- ============================================================
-- This migration script safely updates the ParkingSlot table
-- to support multiple vehicles per slot
-- Run this script via phpMyAdmin or MySQL command line
-- ============================================================

USE sm_parking_db;

-- Step 1: Add HoursAllowed column if it doesn't exist
-- Note: Using a stored procedure approach for better compatibility

DELIMITER //

DROP PROCEDURE IF EXISTS add_hours_allowed_column//
CREATE PROCEDURE add_hours_allowed_column()
BEGIN
    DECLARE column_exists INT DEFAULT 0;
    
    SELECT COUNT(*) INTO column_exists
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'ParkingSlot'
    AND COLUMN_NAME = 'HoursAllowed';
    
    IF column_exists = 0 THEN
        ALTER TABLE `ParkingSlot` 
        ADD COLUMN `HoursAllowed` INT NOT NULL DEFAULT 0 
        COMMENT '0 = Unlimited parking time' 
        AFTER `ZoneID`;
        SELECT 'HoursAllowed column added successfully' AS Status;
    ELSE
        SELECT 'HoursAllowed column already exists' AS Status;
    END IF;
END//

DROP PROCEDURE IF EXISTS add_capacity_column//
CREATE PROCEDURE add_capacity_column()
BEGIN
    DECLARE column_exists INT DEFAULT 0;
    
    SELECT COUNT(*) INTO column_exists
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'ParkingSlot'
    AND COLUMN_NAME = 'Capacity';
    
    IF column_exists = 0 THEN
        ALTER TABLE `ParkingSlot` 
        ADD COLUMN `Capacity` INT NOT NULL DEFAULT 1 
        COMMENT 'Number of vehicles that can park simultaneously' 
        AFTER `HoursAllowed`;
        SELECT 'Capacity column added successfully' AS Status;
    ELSE
        SELECT 'Capacity column already exists' AS Status;
    END IF;
END//

DROP PROCEDURE IF EXISTS remove_status_column//
CREATE PROCEDURE remove_status_column()
BEGIN
    DECLARE column_exists INT DEFAULT 0;
    
    SELECT COUNT(*) INTO column_exists
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'ParkingSlot'
    AND COLUMN_NAME = 'Status';
    
    IF column_exists > 0 THEN
        ALTER TABLE `ParkingSlot` DROP COLUMN `Status`;
        SELECT 'Status column removed successfully' AS Status;
    ELSE
        SELECT 'Status column does not exist (already removed)' AS Status;
    END IF;
END//

DELIMITER ;

-- Execute the procedures
CALL add_hours_allowed_column();
CALL add_capacity_column();
CALL remove_status_column();

-- Clean up procedures
DROP PROCEDURE IF EXISTS add_hours_allowed_column;
DROP PROCEDURE IF EXISTS add_capacity_column;
DROP PROCEDURE IF EXISTS remove_status_column;

-- Step 4: Update existing slots to ensure Capacity >= 1 (safety check)
UPDATE `ParkingSlot` SET `Capacity` = 1 WHERE `Capacity` < 1;

-- Step 5: Optional - Add CHECK constraint for Capacity >= 1 (MySQL 8.0.16+ only)
-- Note: Application logic enforces this constraint, so this is optional
-- Uncomment the following lines if you're using MySQL 8.0.16+ and want database-level enforcement:
-- ALTER TABLE `ParkingSlot` ADD CONSTRAINT `chk_capacity_min` CHECK (`Capacity` >= 1);

-- Step 6: Recreate the vw_slot_utilization view with updated logic
DROP VIEW IF EXISTS `vw_slot_utilization`;

CREATE VIEW `vw_slot_utilization` AS
SELECT 
    pf.FloorNumber,
    pz.Name AS ZoneName,
    COUNT(ps.SlotID) AS TotalSlots,
    SUM(ps.Capacity) AS TotalCapacity,
    COALESCE(SUM(active_count.VehicleCount), 0) AS OccupiedVehicles,
    ROUND(COALESCE(SUM(active_count.VehicleCount), 0) * 100.0 / NULLIF(SUM(ps.Capacity), 0), 2) AS UtilizationRate
FROM ParkingSlot ps
JOIN ParkingFloor pf ON ps.FloorID = pf.FloorID
JOIN ParkingZone pz ON ps.ZoneID = pz.ZoneID
LEFT JOIN (
    SELECT SlotID, COUNT(*) AS VehicleCount
    FROM Transaction
    WHERE Status = 'Active'
    GROUP BY SlotID
) active_count ON ps.SlotID = active_count.SlotID
GROUP BY pf.FloorNumber, pz.Name;

SELECT 'Migration completed successfully! All columns updated.' AS FinalStatus;
