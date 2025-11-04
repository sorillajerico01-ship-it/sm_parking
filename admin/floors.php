<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

if (empty($dbError) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add_floor') {
        $floorNumber = (int)($_POST['floor_number'] ?? 0);
        $capacity = (int)($_POST['capacity'] ?? 0);
        if ($floorNumber > 0 && $capacity >= 0) {
            $stmt = mysqli_prepare($mysqli, "INSERT INTO `ParkingFloor` (`FloorNumber`, `Capacity`) VALUES (?,?)");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'ii', $floorNumber, $capacity);
                if (!@mysqli_stmt_execute($stmt)) {
                    $errno = mysqli_errno($mysqli);
                    if ($errno === 1062) { $error = 'Floor number already exists.'; } else { $error='Failed to add floor.'; }
                } else { $notice = 'Floor added.'; }
                mysqli_stmt_close($stmt);
            } else { $error='Failed to add floor.'; }
        } else { $error='Invalid floor data.'; }
    }
}

$floorStats=[];
if (empty($dbError)) {
    // Check if Capacity column exists in ParkingSlot table
    $checkColumn = mysqli_query($mysqli, "SHOW COLUMNS FROM `ParkingSlot` LIKE 'Capacity'");
    $hasCapacity = ($checkColumn && mysqli_num_rows($checkColumn) > 0);
    if ($checkColumn) mysqli_free_result($checkColumn);
    
    if (!$hasCapacity) {
        $error = 'Database schema needs to be updated. Please run the migration: ALTER TABLE `ParkingSlot` ADD COLUMN `Capacity` INT NOT NULL DEFAULT 1 COMMENT \'Number of vehicles that can park simultaneously\' AFTER `HoursAllowed`;';
    } else {
        // First, try a simple query to get floors
        $r = mysqli_query($mysqli, "SELECT `FloorID`, `FloorNumber`, `Capacity` FROM `ParkingFloor` ORDER BY `FloorNumber`");
        if ($r) {
            $floors = [];
            while ($row = mysqli_fetch_assoc($r)) {
                $floors[$row['FloorID']] = $row;
                $floors[$row['FloorID']]['TotalSlots'] = 0;
                $floors[$row['FloorID']]['TotalSlotCapacity'] = 0;
                $floors[$row['FloorID']]['OccupiedVehicles'] = 0;
            }
            mysqli_free_result($r);
            
            // Now get slot counts and capacity for each floor
            if (!empty($floors)) {
                $floorIds = array_keys($floors);
                $floorIdsStr = implode(',', array_map('intval', $floorIds));
                
                // Get slot counts and capacity per floor
                if (!empty($floorIdsStr)) {
                    $r = mysqli_query($mysqli, "SELECT `FloorID`, COUNT(*) AS TotalSlots, COALESCE(SUM(`Capacity`), 0) AS TotalSlotCapacity FROM `ParkingSlot` WHERE `FloorID` IN ($floorIdsStr) GROUP BY `FloorID`");
                    if ($r) {
                        while ($row = mysqli_fetch_assoc($r)) {
                            $floorId = (int)$row['FloorID'];
                            if (isset($floors[$floorId])) {
                                $floors[$floorId]['TotalSlots'] = (int)$row['TotalSlots'];
                                $floors[$floorId]['TotalSlotCapacity'] = (int)$row['TotalSlotCapacity'];
                            }
                        }
                        mysqli_free_result($r);
                    } else {
                        $error = 'Failed to load slot data: ' . mysqli_error($mysqli);
                    }
                    
                    // Get occupied vehicles count per floor
                    if (empty($error)) {
                        $r = mysqli_query($mysqli, "SELECT ps.`FloorID`, COUNT(*) AS OccupiedVehicles 
                            FROM `Transaction` t 
                            JOIN `ParkingSlot` ps ON ps.`SlotID` = t.`SlotID` 
                            WHERE t.`Status` = 'Active' AND ps.`FloorID` IN ($floorIdsStr) 
                            GROUP BY ps.`FloorID`");
                        if ($r) {
                            while ($row = mysqli_fetch_assoc($r)) {
                                $floorId = (int)$row['FloorID'];
                                if (isset($floors[$floorId])) {
                                    $floors[$floorId]['OccupiedVehicles'] = (int)$row['OccupiedVehicles'];
                                }
                            }
                            mysqli_free_result($r);
                        }
                    }
                }
            }
            
            // Convert to indexed array for display
            $floorStats = array_values($floors);
        } else {
            $error = 'Failed to load floors: ' . mysqli_error($mysqli);
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Floors | Admin</title>
    <script src="../tailwind/tailwindcdn.js"></script>
    <meta name="theme-color" content="#2563eb">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="min-h-screen bg-gray-100">
    <div class="min-h-screen md:flex">
        <?php include __DIR__ . '/layout/sidebar.php'; ?>
        <div class="flex-1 min-w-0">
            <header class="sticky top-0 z-10 bg-white border-b border-gray-200 md:hidden">
                <div class="mx-auto max-w-screen-xl px-4 sm:px-6 lg:px-8 h-14 flex items-center justify-between">
                    <div class="font-semibold text-gray-900">Floors</div>
                    <a href="../logout.php" class="text-sm text-gray-700">Logout</a>
                </div>
            </header>
            <main class="mx-auto max-w-screen-xl px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
                <?php if (!empty($dbError)): ?>
                    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-4 text-red-700 shadow-sm"><?php echo htmlspecialchars($dbError, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>
                <?php if (!empty($notice)): ?>
                    <script>document.addEventListener('DOMContentLoaded',()=>Swal.fire({icon:'success',title:'Success',text:<?php echo json_encode($notice); ?>,confirmButtonColor:'#2563eb'}));</script>
                <?php endif; ?>
                <?php if (!empty($error)): ?>
                    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-4 text-red-700 shadow-sm"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>

                <div class="mb-6">
                    <h1 class="text-2xl font-bold text-gray-900">Parking Floors Management</h1>
                    <p class="mt-1 text-sm text-gray-600">Add and manage parking floors with capacity and slot utilization</p>
                </div>

                <?php
                $totalFloors = count($floorStats);
                $totalCapacity = array_sum(array_column($floorStats, 'Capacity'));
                $totalSlots = array_sum(array_column($floorStats, 'TotalSlots'));
                $totalSlotCapacity = array_sum(array_column($floorStats, 'TotalSlotCapacity'));
                $totalOccupied = array_sum(array_column($floorStats, 'OccupiedVehicles'));
                ?>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4 mb-6">
                    <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Total Floors</p>
                                <p class="mt-1 text-2xl font-bold text-gray-900"><?php echo number_format($totalFloors); ?></p>
                            </div>
                            <div class="h-12 w-12 rounded-full bg-blue-100 flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-6 w-6 text-blue-600">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6h16v12H4z M8 10h8"/>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Total Capacity</p>
                                <p class="mt-1 text-2xl font-bold text-gray-900"><?php echo number_format($totalCapacity); ?></p>
                            </div>
                            <div class="h-12 w-12 rounded-full bg-purple-100 flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-6 w-6 text-purple-600">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Total Slots</p>
                                <p class="mt-1 text-2xl font-bold text-gray-900"><?php echo number_format($totalSlots); ?></p>
                            </div>
                            <div class="h-12 w-12 rounded-full bg-green-100 flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-6 w-6 text-green-600">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 7h14M5 12h14M5 17h14"/>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Occupied</p>
                                <p class="mt-1 text-2xl font-bold text-red-600"><?php echo number_format($totalOccupied); ?></p>
                            </div>
                            <div class="h-12 w-12 rounded-full bg-red-100 flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-6 w-6 text-red-600">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>

                <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <div class="flex items-center gap-2 mb-5">
                        <div class="h-10 w-10 rounded-lg bg-blue-100 flex items-center justify-center">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-5 w-5 text-blue-600">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-lg font-semibold text-gray-900">Add New Parking Floor</h2>
                            <p class="text-xs text-gray-500">Create a new parking floor</p>
                        </div>
                    </div>
                    <form class="grid grid-cols-1 sm:grid-cols-3 gap-4" method="post">
                        <input type="hidden" name="action" value="add_floor">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <span class="flex items-center gap-1">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16v12H4z M8 10h8"/>
                                    </svg>
                                    Floor Number
                                </span>
                            </label>
                            <input type="number" name="floor_number" min="1" required class="block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 transition" placeholder="e.g., 1">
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
                            <input type="number" name="capacity" min="0" required class="block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 transition" placeholder="Maximum capacity">
                        </div>
                        <div class="flex flex-col">
                            <label class="block text-sm font-medium text-gray-700 mb-2 invisible">
                                <span>Button</span>
                            </label>
                            <button type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2 transition flex items-center justify-center gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                </svg>
                                Add Floor
                            </button>
                        </div>
                    </form>
                </section>

                <section class="mt-6 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-5">
                        <div class="flex items-center gap-2">
                            <div class="h-10 w-10 rounded-lg bg-gray-100 flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-5 w-5 text-gray-600">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16v12H4z M8 10h8"/>
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-lg font-semibold text-gray-900">All Parking Floors</h2>
                                <p class="text-xs text-gray-500">View floor capacity and slot utilization</p>
                            </div>
                        </div>
                        <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-sm font-medium text-gray-700">
                            <?php echo count($floorStats); ?> total
                        </span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Floor</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Floor Capacity</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Total Slots</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Parking Capacity</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Occupied</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Utilization</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($floorStats as $f): ?>
                                    <?php 
                                    $totalSlots = (int)$f['TotalSlots'];
                                    $totalSlotCapacity = (int)$f['TotalSlotCapacity'];
                                    $occupiedVehicles = (int)$f['OccupiedVehicles'];
                                    $utilization = $totalSlotCapacity > 0 ? round(($occupiedVehicles / $totalSlotCapacity) * 100, 1) : 0;
                                    ?>
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <div class="flex items-center gap-2">
                                                <span class="inline-flex items-center justify-center h-8 w-8 rounded-md bg-blue-100 text-blue-700 text-xs font-semibold">
                                                    F<?php echo (int)$f['FloorNumber']; ?>
                                                </span>
                                                <span class="text-sm font-medium text-gray-900">Floor <?php echo (int)$f['FloorNumber']; ?></span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span class="text-sm text-gray-900"><?php echo number_format((int)$f['Capacity']); ?></span>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span class="inline-flex items-center justify-center rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700">
                                                <?php echo number_format($totalSlots); ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span class="inline-flex items-center justify-center rounded-full bg-purple-100 px-2.5 py-1 text-xs font-medium text-purple-700">
                                                <?php echo number_format($totalSlotCapacity); ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-red-100 px-2.5 py-1 text-xs font-medium text-red-700">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-3 w-3">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                                </svg>
                                                <?php echo number_format($occupiedVehicles); ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <div class="flex items-center gap-2">
                                                <div class="flex-1 bg-gray-200 rounded-full h-2 max-w-[100px]">
                                                    <div class="bg-blue-600 h-2 rounded-full" style="width: <?php echo min($utilization, 100); ?>%"></div>
                                                </div>
                                                <span class="text-xs font-medium text-gray-700"><?php echo $utilization; ?>%</span>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($floorStats)): ?>
                                    <tr>
                                        <td class="px-4 py-12 text-center text-gray-500" colspan="6">
                                            <div class="flex flex-col items-center justify-center">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-12 w-12 text-gray-400 mb-3">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 6h16v12H4z M8 10h8"/>
                                                </svg>
                                                <p class="text-sm font-medium">No parking floors found</p>
                                                <p class="text-xs text-gray-400 mt-1">Add a new floor to get started</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </main>
        </div>
    </div>
</body>
</html>


