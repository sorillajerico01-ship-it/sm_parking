<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

// Handle slot creation from dashboard
if (empty($dbError) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_slot') {
    $floorId = (int)($_POST['floor_id'] ?? 0);
    $zoneId = (int)($_POST['zone_id'] ?? 0);
    $hoursAllowed = isset($_POST['hours_allowed']) ? (int)$_POST['hours_allowed'] : 0;
    if ($hoursAllowed < 0) { $hoursAllowed = 0; }
    $capacity = isset($_POST['capacity']) ? (int)$_POST['capacity'] : 1;
    if ($capacity < 1) { $capacity = 1; }
    if ($floorId > 0 && $zoneId > 0) {
        $stmt = mysqli_prepare($mysqli, "INSERT INTO `ParkingSlot` (`FloorID`,`ZoneID`,`HoursAllowed`,`Capacity`) VALUES (?,?,?,?)");
        if ($stmt) { 
            mysqli_stmt_bind_param($stmt, 'iiii', $floorId, $zoneId, $hoursAllowed, $capacity); 
            mysqli_stmt_execute($stmt); 
            mysqli_stmt_close($stmt); 
            $notice = 'Slot added successfully!'; 
        } else { 
            $error = 'Failed to add slot.'; 
        }
    } else { 
        $error = 'Please select floor and zone.'; 
    }
}

// Load statistics data
$stats = ['totalFloors' => 0, 'totalZones' => 0, 'totalSlots' => 0, 'availableSlots' => 0, 'occupiedSlots' => 0, 'totalVehicles' => 0, 'activeTransactions' => 0, 'unpaidPenalties' => 0, 'todayEntries' => 0, 'totalUsers' => 0];
$recentActivity = [];
$activeParkings = [];
$fineTypeStats = [];
$floors = [];
$zones = [];
if (empty($dbError)) {
    $r = mysqli_query($mysqli, "SELECT COUNT(*) AS cnt FROM `ParkingFloor`");
    if ($r && $row = mysqli_fetch_assoc($r)) { $stats['totalFloors'] = (int)$row['cnt']; mysqli_free_result($r); }
    
    $r = mysqli_query($mysqli, "SELECT COUNT(*) AS cnt FROM `ParkingZone`");
    if ($r && $row = mysqli_fetch_assoc($r)) { $stats['totalZones'] = (int)$row['cnt']; mysqli_free_result($r); }
    
    $r = mysqli_query($mysqli, "SELECT COUNT(*) AS total, SUM(CASE WHEN Status='Available' THEN 1 ELSE 0 END) AS avail, SUM(CASE WHEN Status='Occupied' THEN 1 ELSE 0 END) AS occ FROM `ParkingSlot`");
    if ($r && $row = mysqli_fetch_assoc($r)) { 
        $stats['totalSlots'] = (int)$row['total']; 
        $stats['availableSlots'] = (int)$row['avail']; 
        $stats['occupiedSlots'] = (int)$row['occ']; 
        mysqli_free_result($r); 
    }
    
    $r = mysqli_query($mysqli, "SELECT COUNT(*) AS cnt FROM `Vehicle`");
    if ($r && $row = mysqli_fetch_assoc($r)) { $stats['totalVehicles'] = (int)$row['cnt']; mysqli_free_result($r); }
    
    $r = mysqli_query($mysqli, "SELECT COUNT(*) AS cnt FROM `Transaction` WHERE Status='Active' AND ExitTime IS NULL");
    if ($r && $row = mysqli_fetch_assoc($r)) { $stats['activeTransactions'] = (int)$row['cnt']; mysqli_free_result($r); }
    
    $r = mysqli_query($mysqli, "SELECT COUNT(*) AS cnt FROM `Penalty` WHERE Status IN ('Unpaid','Pending')");
    if ($r && $row = mysqli_fetch_assoc($r)) { $stats['unpaidPenalties'] = (int)$row['cnt']; mysqli_free_result($r); }
    
    $r = mysqli_query($mysqli, "SELECT COUNT(*) AS cnt FROM `Transaction` WHERE DATE(EntryTime) = CURDATE()");
    if ($r && $row = mysqli_fetch_assoc($r)) { $stats['todayEntries'] = (int)$row['cnt']; mysqli_free_result($r); }
    
    $r = mysqli_query($mysqli, "SELECT COUNT(*) AS cnt FROM `User`");
    if ($r && $row = mysqli_fetch_assoc($r)) { $stats['totalUsers'] = (int)$row['cnt']; mysqli_free_result($r); }
    
    $r = mysqli_query($mysqli, "SELECT al.`ActivityType`, al.`Description`, al.`CreatedAt`, u.`Name` AS UserName 
        FROM `ActivityLog` al 
        JOIN `User` u ON u.`UserID` = al.`UserID` 
        ORDER BY al.`CreatedAt` DESC LIMIT 10");
    if ($r) { while ($row = mysqli_fetch_assoc($r)) { $recentActivity[] = $row; } mysqli_free_result($r); }
    
    $r = mysqli_query($mysqli, "SELECT v.`LicensePlate`, v.`Model`, pf.`FloorNumber`, pz.`Name` AS ZoneName, t.`EntryTime`, TIMESTAMPDIFF(HOUR, t.`EntryTime`, NOW()) AS HoursParked
        FROM `Transaction` t
        JOIN `Vehicle` v ON v.`VehicleID` = t.`VehicleID`
        JOIN `ParkingSlot` ps ON ps.`SlotID` = t.`SlotID`
        JOIN `ParkingFloor` pf ON pf.`FloorID` = ps.`FloorID`
        JOIN `ParkingZone` pz ON pz.`ZoneID` = ps.`ZoneID`
        WHERE t.`Status` = 'Active' AND t.`ExitTime` IS NULL
        ORDER BY t.`EntryTime` DESC LIMIT 10");
    if ($r) { while ($row = mysqli_fetch_assoc($r)) { $activeParkings[] = $row; } mysqli_free_result($r); }

    // Fine Type Violation Statistics - Use FineTypeID directly or match by Reason for legacy data
    $r = mysqli_query($mysqli, "SELECT 
        COALESCE(p.`FineTypeID`, 0) AS FineTypeID,
        COALESCE(ft.`Name`, p.`Reason`) AS FineTypeName,
        p.`Reason`,
        COUNT(*) AS violation_count,
        SUM(p.`Amount`) AS total_amount,
        SUM(CASE WHEN p.`Status` IN ('Unpaid','Pending') THEN 1 ELSE 0 END) AS unpaid_count,
        SUM(CASE WHEN p.`Status` = 'Paid' THEN 1 ELSE 0 END) AS paid_count,
        ft.`DefaultAmount`
        FROM `Penalty` p
        LEFT JOIN `FineType` ft ON ft.`FineTypeID` = p.`FineTypeID`
        GROUP BY COALESCE(p.`FineTypeID`, 0), COALESCE(ft.`Name`, p.`Reason`), p.`Reason`, ft.`DefaultAmount`
        ORDER BY violation_count DESC, total_amount DESC");
    if ($r) { 
        while ($row = mysqli_fetch_assoc($r)) { 
            $row['FineTypeID'] = (int)$row['FineTypeID'] > 0 ? (int)$row['FineTypeID'] : null;
            $row['FineTypeName'] = (string)$row['FineTypeName'];
            $row['DefaultAmount'] = $row['DefaultAmount'] !== null ? (float)$row['DefaultAmount'] : null;
            $fineTypeStats[] = $row; 
        } 
        mysqli_free_result($r); 
    }
    
    // Load floors and zones for slot creation form
    $r = mysqli_query($mysqli, "SELECT `FloorID`,`FloorNumber` FROM `ParkingFloor` ORDER BY `FloorNumber`");
    if ($r) { 
        while ($row = mysqli_fetch_assoc($r)) { 
            $floors[] = $row; 
        } 
        mysqli_free_result($r);
    }
    
    $r = mysqli_query($mysqli, "SELECT `ZoneID`,`Name` FROM `ParkingZone` ORDER BY `Name`");
    if ($r) { 
        while ($row = mysqli_fetch_assoc($r)) { 
            $zones[] = $row; 
        } 
        mysqli_free_result($r);
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin | SM Parking</title>
    <script src="../tailwind/tailwindcdn.js"></script>
    <script>
        tailwind.config = { theme: { extend: { colors: { primary: { 600: '#2563eb' }}}}};
    </script>
    <meta name="theme-color" content="#2563eb">
    <script>
        // Auto-hide success message after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const notice = document.querySelector('.bg-green-50');
            if (notice) {
                setTimeout(function() {
                    notice.style.transition = 'opacity 0.5s';
                    notice.style.opacity = '0';
                    setTimeout(function() {
                        notice.remove();
                    }, 500);
                }, 5000);
            }
        });
    </script>
</head>
<body class="min-h-screen bg-gray-100">
    <div class="min-h-screen md:flex">
        <?php include __DIR__ . '/layout/sidebar.php'; ?>
        <div class="flex-1 min-w-0">
    <header class="sticky top-0 z-10 bg-white border-b border-gray-200 md:hidden">
        <div class="mx-auto max-w-screen-xl px-4 sm:px-6 lg:px-8 h-14 flex items-center justify-between">
            <div class="font-semibold text-gray-900">Dashboard</div>
            <a href="../logout.php" class="inline-flex items-center rounded-md border border-gray-200 bg-white px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-50">Logout</a>
        </div>
    </header>
            <main class="mx-auto max-w-screen-xl px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
        <?php if (!empty($dbError)): ?>
            <div class="mb-4 rounded-md border border-red-200 bg-red-50 p-3 text-red-700"><?php echo htmlspecialchars($dbError, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        <?php if (!empty($notice)): ?>
            <div class="mb-4 rounded-md border border-green-200 bg-green-50 p-3 text-green-700"><?php echo htmlspecialchars($notice, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Dashboard</h1>
                <p class="mt-1 text-sm text-gray-600">Overview of parking system statistics</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4 mb-6">
            <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Total Slots</p>
                        <p class="mt-1 text-2xl font-bold text-gray-900"><?php echo number_format($stats['totalSlots']); ?></p>
                    </div>
                    <div class="h-12 w-12 rounded-full bg-blue-100 flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-6 w-6 text-blue-600">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 7h14M5 12h14M5 17h14"/>
                        </svg>
                    </div>
                </div>
                <div class="mt-3 flex gap-2 text-xs">
                    <span class="text-green-600 font-medium"><?php echo number_format($stats['availableSlots']); ?> Available</span>
                    <span class="text-red-600 font-medium"><?php echo number_format($stats['occupiedSlots']); ?> Occupied</span>
                </div>
            </div>

            <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Active Vehicles</p>
                        <p class="mt-1 text-2xl font-bold text-gray-900"><?php echo number_format($stats['activeTransactions']); ?></p>
                    </div>
                    <div class="h-12 w-12 rounded-full bg-green-100 flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-6 w-6 text-green-600">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 13l2-5.5A2 2 0 0 1 6.824 6h10.352A2 2 0 0 1 19 7.5L21 13m-6 4h-6m-5-4h16M5 17a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm14 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4z"/>
                        </svg>
                    </div>
                </div>
                <p class="mt-3 text-xs text-gray-500">Currently parked</p>
            </div>

            <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Today's Entries</p>
                        <p class="mt-1 text-2xl font-bold text-gray-900"><?php echo number_format($stats['todayEntries']); ?></p>
                    </div>
                    <div class="h-12 w-12 rounded-full bg-yellow-100 flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-6 w-6 text-yellow-600">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 3m6-3a9 9 0 1 1-18 0 9 9 0 0 1 18 0z"/>
                        </svg>
                    </div>
                </div>
                <p class="mt-3 text-xs text-gray-500">Park-ins today</p>
            </div>

            <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Unpaid Penalties</p>
                        <p class="mt-1 text-2xl font-bold text-gray-900"><?php echo number_format($stats['unpaidPenalties']); ?></p>
                    </div>
                    <div class="h-12 w-12 rounded-full bg-red-100 flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-6 w-6 text-red-600">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </div>
                </div>
                <p class="mt-3 text-xs text-gray-500">Pending payment</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3 mb-6">
            <div class="rounded-lg border border-gray-200 bg-white p-4 text-center">
                <p class="text-2xl font-bold text-gray-900"><?php echo number_format($stats['totalFloors']); ?></p>
                <p class="text-sm text-gray-600 mt-1">Floors</p>
            </div>
            <div class="rounded-lg border border-gray-200 bg-white p-4 text-center">
                <p class="text-2xl font-bold text-gray-900"><?php echo number_format($stats['totalZones']); ?></p>
                <p class="text-sm text-gray-600 mt-1">Zones</p>
            </div>
            <div class="rounded-lg border border-gray-200 bg-white p-4 text-center">
                <p class="text-2xl font-bold text-gray-900"><?php echo number_format($stats['totalVehicles']); ?></p>
                <p class="text-sm text-gray-600 mt-1">Total Vehicles</p>
            </div>
        </div>

        <!-- Quick Add Slot Section -->
        <section class="rounded-xl border border-gray-200 bg-white p-5 sm:p-6 mb-6">
            <div class="flex items-center gap-2 mb-5">
                <div class="h-10 w-10 rounded-lg bg-blue-100 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-5 w-5 text-blue-600">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                </div>
                <div class="flex-1">
                    <h2 class="text-lg font-semibold text-gray-900">Quick Add Slot</h2>
                    <p class="text-xs text-gray-500">Create a new parking slot quickly</p>
                </div>
                <a href="slots.php" class="text-sm text-blue-600 hover:text-blue-700 font-medium">View All Slots →</a>
            </div>
            <form class="grid grid-cols-1 sm:grid-cols-5 gap-4" method="post">
                <input type="hidden" name="action" value="add_slot">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <span class="flex items-center gap-1">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16v12H4z M8 10h8"/>
                            </svg>
                            Floor
                        </span>
                    </label>
                    <select name="floor_id" required class="block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 transition">
                        <option value="">Select floor</option>
                        <?php foreach ($floors as $f): ?>
                            <option value="<?php echo (int)$f['FloorID']; ?>">Floor <?php echo (int)$f['FloorNumber']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <span class="flex items-center gap-1">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8l8-4 8 4v8l-8 4-8-4z"/>
                            </svg>
                            Zone
                        </span>
                    </label>
                    <select name="zone_id" required class="block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 transition">
                        <option value="">Select zone</option>
                        <?php foreach ($zones as $z): ?>
                            <option value="<?php echo (int)$z['ZoneID']; ?>"><?php echo htmlspecialchars($z['Name'], ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <span class="flex items-center gap-1">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 1 1-18 0 9 9 0 0 1 18 0z"/>
                            </svg>
                            Hours Allowed
                        </span>
                    </label>
                    <input type="number" name="hours_allowed" min="0" value="0" class="block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 transition" placeholder="0 = Unlimited">
                    <p class="mt-1.5 text-xs text-gray-500">0 = Unlimited</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <span class="flex items-center gap-1">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                            Capacity
                        </span>
                    </label>
                    <input type="number" name="capacity" min="1" value="1" required class="block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 transition" placeholder="Vehicles">
                    <p class="mt-1.5 text-xs text-gray-500">Number of vehicles</p>
                </div>
                <div class="flex flex-col">
                    <label class="block text-sm font-medium text-gray-700 mb-2 invisible">
                        <span>Button</span>
                    </label>
                    <button type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2 transition flex items-center justify-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        Add Slot
                    </button>
                </div>
            </form>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white p-5 sm:p-6 mb-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-semibold text-gray-900">Fine Type Violation Statistics</h2>
                <span class="text-sm text-gray-500">Sorted by most violations</span>
            </div>
            <?php if (!empty($fineTypeStats)): ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 py-2 text-left font-medium text-gray-700">Fine Type</th>
                                <th class="px-3 py-2 text-center font-medium text-gray-700">Total Violations</th>
                                <th class="px-3 py-2 text-center font-medium text-gray-700">Unpaid</th>
                                <th class="px-3 py-2 text-center font-medium text-gray-700">Paid</th>
                                <th class="px-3 py-2 text-right font-medium text-gray-700">Total Amount</th>
                                <th class="px-3 py-2 text-right font-medium text-gray-700">Default Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php foreach ($fineTypeStats as $stat): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-3 py-2">
                                        <div class="font-medium text-gray-900"><?php echo htmlspecialchars((string)$stat['FineTypeName'], ENT_QUOTES, 'UTF-8'); ?></div>
                                        <?php if ($stat['FineTypeID'] === null): ?>
                                            <div class="text-xs text-gray-400 mt-0.5">(Not in Fine Types)</div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-3 py-2 text-center">
                                        <span class="inline-flex items-center rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-medium text-blue-800">
                                            <?php echo number_format((int)$stat['violation_count']); ?>
                                        </span>
                                    </td>
                                    <td class="px-3 py-2 text-center">
                                        <span class="text-xs text-red-600 font-medium"><?php echo number_format((int)$stat['unpaid_count']); ?></span>
                                    </td>
                                    <td class="px-3 py-2 text-center">
                                        <span class="text-xs text-green-600 font-medium"><?php echo number_format((int)$stat['paid_count']); ?></span>
                                    </td>
                                    <td class="px-3 py-2 text-right">
                                        <span class="font-semibold text-gray-900">₱<?php echo number_format((float)$stat['total_amount'], 2); ?></span>
                                    </td>
                                    <td class="px-3 py-2 text-right">
                                        <?php if ($stat['DefaultAmount'] !== null): ?>
                                            <span class="text-xs text-gray-500">₱<?php echo number_format((float)$stat['DefaultAmount'], 2); ?></span>
                                        <?php else: ?>
                                            <span class="text-xs text-gray-400">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-8 text-gray-500">
                    <p>No penalty violations recorded yet.</p>
                </div>
            <?php endif; ?>
        </section>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <section class="rounded-xl border border-gray-200 bg-white p-5 sm:p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Active Parkings</h2>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 py-2 text-left font-medium text-gray-700">Plate</th>
                                <th class="px-3 py-2 text-left font-medium text-gray-700">Location</th>
                                <th class="px-3 py-2 text-left font-medium text-gray-700">Duration</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php foreach ($activeParkings as $p): ?>
                                <tr>
                                    <td class="px-3 py-2 font-medium"><?php echo htmlspecialchars($p['LicensePlate'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td class="px-3 py-2 text-gray-600">F<?php echo (int)$p['FloorNumber']; ?> · <?php echo htmlspecialchars($p['ZoneName'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td class="px-3 py-2 text-gray-600"><?php echo (int)$p['HoursParked']; ?>h</td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($activeParkings)): ?>
                                <tr>
                                    <td class="px-3 py-4 text-gray-500 text-center" colspan="3">No active parkings</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="rounded-xl border border-gray-200 bg-white p-5 sm:p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Recent Activity</h2>
                <div class="space-y-3 max-h-64 overflow-y-auto">
                    <?php foreach ($recentActivity as $act): ?>
                        <div class="flex items-start gap-3 text-sm">
                            <div class="h-2 w-2 rounded-full bg-blue-600 mt-1.5 flex-shrink-0"></div>
                            <div class="flex-1 min-w-0">
                                <p class="text-gray-900"><?php echo htmlspecialchars($act['Description'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    <?php echo htmlspecialchars($act['UserName'], ENT_QUOTES, 'UTF-8'); ?> · 
                                    <?php echo date('M j, H:i', strtotime($act['CreatedAt'])); ?>
                                </p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php if (empty($recentActivity)): ?>
                        <p class="text-sm text-gray-500 text-center py-4">No recent activity</p>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </main>
        </div>
    </div>
</body>
</html>


