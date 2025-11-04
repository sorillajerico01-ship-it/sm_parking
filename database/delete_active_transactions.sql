-- ============================================================
-- Script: Delete Active Transactions
-- ============================================================
-- This script DELETES (not just completes) all active transactions
-- Use with caution - this will permanently remove parking records
-- ============================================================

USE sm_parking_db;

-- Show active transactions before deletion
SELECT 
    t.TransactionID,
    v.LicensePlate,
    ps.SpaceID,
    pf.FloorNumber,
    pz.Name AS ZoneName,
    t.EntryTime,
    t.Status
FROM Transaction t
JOIN Vehicle v ON t.VehicleID = v.VehicleID
JOIN ParkingSpace ps ON t.SpaceID = ps.SpaceID
JOIN ParkingFloor pf ON ps.FloorID = pf.FloorID
JOIN ParkingZone pz ON ps.ZoneID = pz.ZoneID
WHERE t.Status = 'Active' 
AND (t.ExitTime IS NULL OR t.ExitTime = '');

-- Count active transactions
SELECT COUNT(*) AS ActiveTransactionCount 
FROM Transaction 
WHERE Status = 'Active' 
AND (ExitTime IS NULL OR ExitTime = '');

-- DELETE active transactions (this will also cascade delete related penalties)
-- Uncomment the line below to actually delete the transactions
-- DELETE FROM Transaction WHERE Status = 'Active' AND (ExitTime IS NULL OR ExitTime = '');

-- Alternative: Mark as completed instead of deleting (safer)
-- UPDATE Transaction SET ExitTime = NOW(), Status = 'Completed' 
-- WHERE Status = 'Active' AND (ExitTime IS NULL OR ExitTime = '');

-- Verify deletion
SELECT COUNT(*) AS RemainingActiveCount 
FROM Transaction 
WHERE Status = 'Active' 
AND (ExitTime IS NULL OR ExitTime = '');

