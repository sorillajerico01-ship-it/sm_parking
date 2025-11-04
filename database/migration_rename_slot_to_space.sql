-- ============================================================
-- Migration: Rename ParkingSlot to ParkingSpace
-- ============================================================
-- This migration renames ParkingSlot table to ParkingSpace
-- to better reflect that each Parking Lot has multiple Parking Spaces
-- ============================================================

USE sm_parking_db;

-- Step 1: Rename the table
RENAME TABLE `ParkingSlot` TO `ParkingSpace`;

-- Step 2: Rename the primary key column
ALTER TABLE `ParkingSpace` 
CHANGE COLUMN `SlotID` `SpaceID` INT AUTO_INCREMENT;

-- Step 3: Update foreign key references in Transaction table
-- Drop the old foreign key constraint
ALTER TABLE `Transaction` 
DROP FOREIGN KEY `transaction_ibfk_2`;

-- Rename the column in Transaction table
ALTER TABLE `Transaction` 
CHANGE COLUMN `SlotID` `SpaceID` INT NOT NULL;

-- Recreate the foreign key with new name
ALTER TABLE `Transaction` 
ADD CONSTRAINT `Transaction_ibfk_space` 
FOREIGN KEY (`SpaceID`) REFERENCES `ParkingSpace`(`SpaceID`) ON DELETE CASCADE;

-- Step 4: Update indexes to reflect new column name
ALTER TABLE `ParkingSpace` 
DROP INDEX `idx_floor_id`,
DROP INDEX `idx_zone_id`,
DROP INDEX `idx_floor_zone`;

ALTER TABLE `ParkingSpace` 
ADD INDEX `idx_floor_id` (`FloorID`),
ADD INDEX `idx_zone_id` (`ZoneID`),
ADD INDEX `idx_floor_zone` (`FloorID`, `ZoneID`);

ALTER TABLE `Transaction` 
DROP INDEX `idx_slot_id`,
ADD INDEX `idx_space_id` (`SpaceID`);

-- Step 5: Update comments to reflect new terminology
ALTER TABLE `ParkingSpace` 
MODIFY COLUMN `Capacity` INT NOT NULL DEFAULT 1 COMMENT 'Number of vehicles that can park simultaneously in this space';

-- ============================================================
-- Update Views (if they exist)
-- ============================================================

-- Drop and recreate view: Current Parking Status
DROP VIEW IF EXISTS `vw_current_parking_status`;
CREATE VIEW `vw_current_parking_status` AS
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

-- Drop and recreate view: Parking Slot Utilization (renamed to Parking Space Utilization)
DROP VIEW IF EXISTS `vw_slot_utilization`;
CREATE VIEW `vw_space_utilization` AS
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

-- ============================================================
-- Verification Query
-- ============================================================
SELECT 
    'Migration completed successfully!' AS Status,
    COUNT(*) AS TotalParkingSpaces
FROM ParkingSpace;

