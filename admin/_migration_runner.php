<?php
/**
 * Automatic Migration Runner
 * 
 * This script automatically checks and runs database migrations
 * to ensure the database schema is up to date.
 * 
 * It should be included in _bootstrap.php after database connection is established.
 */

if (!isset($mysqli) || !$mysqli) {
    return; // No database connection available
}

// Function to check if a column exists
function column_exists($mysqli, $table, $column) {
    $result = mysqli_query($mysqli, "SHOW COLUMNS FROM `{$table}` LIKE '{$column}'");
    $exists = ($result && mysqli_num_rows($result) > 0);
    if ($result) mysqli_free_result($result);
    return $exists;
}

// Track migration steps
$migrationErrors = [];

try {
    // Step 1: Add HoursAllowed column if it doesn't exist
    if (!column_exists($mysqli, 'ParkingSlot', 'HoursAllowed')) {
        // Determine where to place the column (after ZoneID, before Capacity if it exists)
        $afterColumn = 'ZoneID';
        if (column_exists($mysqli, 'ParkingSlot', 'Status')) {
            $afterColumn = 'Status';
        }
        
        $sql = "ALTER TABLE `ParkingSlot` 
                ADD COLUMN `HoursAllowed` INT NOT NULL DEFAULT 0 
                COMMENT '0 = Unlimited parking time' 
                AFTER `{$afterColumn}`";
        if (!@mysqli_query($mysqli, $sql)) {
            $migrationErrors[] = 'Failed to add HoursAllowed column: ' . mysqli_error($mysqli);
        }
    }

    // Step 2: Add Capacity column if it doesn't exist
    if (!column_exists($mysqli, 'ParkingSlot', 'Capacity')) {
        // Determine where to place the column (after HoursAllowed if it exists, otherwise after ZoneID)
        $afterColumn = column_exists($mysqli, 'ParkingSlot', 'HoursAllowed') ? 'HoursAllowed' : 'ZoneID';
        
        $sql = "ALTER TABLE `ParkingSlot` 
                ADD COLUMN `Capacity` INT NOT NULL DEFAULT 1 
                COMMENT 'Number of vehicles that can park simultaneously' 
                AFTER `{$afterColumn}`";
        if (!@mysqli_query($mysqli, $sql)) {
            $migrationErrors[] = 'Failed to add Capacity column: ' . mysqli_error($mysqli);
        }
    }

    // Step 3: Update existing slots to have Capacity = 1 if they have NULL or 0
    // This ensures all slots are available for parking
    $updateSql = "UPDATE `ParkingSlot` SET `Capacity` = 1 WHERE `Capacity` IS NULL OR `Capacity` <= 0";
    if (!@mysqli_query($mysqli, $updateSql)) {
        // Don't treat this as a critical error, just log it
        // $migrationErrors[] = 'Warning: Could not update existing slot capacities: ' . mysqli_error($mysqli);
    }

    // Step 4: Remove Status column if it exists (replaced by Capacity-based logic)
    if (column_exists($mysqli, 'ParkingSlot', 'Status')) {
        $sql = "ALTER TABLE `ParkingSlot` DROP COLUMN `Status`";
        if (!@mysqli_query($mysqli, $sql)) {
            // Don't treat this as critical - Status column might still be referenced
            // $migrationErrors[] = 'Warning: Could not remove Status column: ' . mysqli_error($mysqli);
        }
    }

    // Step 5: Recreate vw_slot_utilization view with new logic
    // Drop view if exists, then recreate
    $dropViewSql = "DROP VIEW IF EXISTS `vw_slot_utilization`";
    @mysqli_query($mysqli, $dropViewSql);
    
    $createViewSql = "CREATE VIEW `vw_slot_utilization` AS
        SELECT 
            pf.`FloorNumber`,
            pz.`Name` AS ZoneName,
            COUNT(ps.`SlotID`) AS TotalSlots,
            COALESCE(SUM(ps.`Capacity`), 0) AS TotalCapacity,
            COALESCE(SUM(active_count.VehicleCount), 0) AS OccupiedVehicles,
            ROUND(COALESCE(SUM(active_count.VehicleCount), 0) * 100.0 / NULLIF(SUM(ps.`Capacity`), 0), 2) AS UtilizationRate
        FROM `ParkingSlot` ps
        JOIN `ParkingFloor` pf ON ps.`FloorID` = pf.`FloorID`
        JOIN `ParkingZone` pz ON ps.`ZoneID` = pz.`ZoneID`
        LEFT JOIN (
            SELECT `SlotID`, COUNT(*) AS VehicleCount
            FROM `Transaction`
            WHERE `Status` = 'Active'
            GROUP BY `SlotID`
        ) active_count ON ps.`SlotID` = active_count.`SlotID`
        GROUP BY pf.`FloorNumber`, pz.`Name`";
    
    if (!@mysqli_query($mysqli, $createViewSql)) {
        // View creation is optional, don't treat as critical error
        // $migrationErrors[] = 'Warning: Could not recreate vw_slot_utilization view: ' . mysqli_error($mysqli);
    }

} catch (Exception $e) {
    $migrationErrors[] = 'Migration error: ' . $e->getMessage();
}

// Log errors if any (could be stored in a log file or displayed in debug mode)
// For now, we'll just silently continue - migration will run again next time if needed
