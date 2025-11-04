<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

if (empty($dbError) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add_slot') {
        $floorId = (int)($_POST['floor_id'] ?? 0);
        $zoneId = (int)($_POST['zone_id'] ?? 0);
        $hoursAllowed = isset($_POST['hours_allowed']) ? (int)$_POST['hours_allowed'] : 0;
        if ($hoursAllowed < 0) { $hoursAllowed = 0; }
        $capacity = isset($_POST['capacity']) ? (int)$_POST['capacity'] : 1;
        if ($capacity < 1) { $capacity = 1; }
        if ($floorId > 0 && $zoneId > 0) {
            $stmt = mysqli_prepare($mysqli, "INSERT INTO `ParkingSlot` (`FloorID`,`ZoneID`,`HoursAllowed`,`Capacity`) VALUES (?,?,?,?)");
            if ($stmt) { mysqli_stmt_bind_param($stmt, 'iiii', $floorId, $zoneId, $hoursAllowed, $capacity); mysqli_stmt_execute($stmt); mysqli_stmt_close($stmt); $notice='Slot added.'; } else { $error='Failed to add slot.'; }
        } else { $error='Select floor and zone.'; }
    } elseif ($action === 'update_slot') {
        $slotId = (int)($_POST['slot_id'] ?? 0);
        $floorId = (int)$_POST['edit_floor_id'];
        $zoneId = (int)$_POST['edit_zone_id'];
        $hoursAllowed = isset($_POST['edit_hours_allowed']) ? (int)$_POST['edit_hours_allowed'] : 0;
        if ($hoursAllowed < 0) { $hoursAllowed = 0; }
        $capacity = isset($_POST['edit_capacity']) ? (int)$_POST['edit_capacity'] : 1;
        if ($capacity < 1) { $capacity = 1; }
        if ($slotId > 0 && $floorId > 0 && $zoneId > 0) {
            $stmt = mysqli_prepare($mysqli, "UPDATE `ParkingSlot` SET `FloorID`=?, `ZoneID`=?, `HoursAllowed`=?, `Capacity`=? WHERE `SlotID`=?");
            if ($stmt) { mysqli_stmt_bind_param($stmt, 'iiiii', $floorId, $zoneId, $hoursAllowed, $capacity, $slotId); if (!@mysqli_stmt_execute($stmt)) { $error='Failed to update slot.'; } else { $notice='Slot updated.'; } mysqli_stmt_close($stmt);} else { $error='Failed to update slot.'; }
        } else { $error='Select slot, floor and zone.'; }
    } elseif ($action === 'delete_slot') {
        $slotId = (int)($_POST['slot_id'] ?? 0);
        if ($slotId > 0) {
            $stmt = mysqli_prepare($mysqli, "DELETE FROM `ParkingSlot` WHERE `SlotID`=?");
            if ($stmt) { mysqli_stmt_bind_param($stmt, 'i', $slotId); if (!@mysqli_stmt_execute($stmt)) { $errno= mysqli_errno($mysqli); $error = $errno===1451 ? 'Cannot delete: slot is referenced by transactions.' : 'Failed to delete slot.'; } else { $notice='Slot deleted.'; } mysqli_stmt_close($stmt);} else { $error='Failed to delete slot.'; }
        } else { $error='Select a slot to delete.'; }
    }
}

$floors=[]; $zones=[]; $allSlots=[];
if (empty($dbError)) {
    $r = mysqli_query($mysqli, "SELECT `FloorID`,`FloorNumber` FROM `ParkingFloor` ORDER BY `FloorNumber`"); if ($r) { while($row=mysqli_fetch_assoc($r)) { $floors[]=$row; } mysqli_free_result($r);}    
    $r = mysqli_query($mysqli, "SELECT `ZoneID`,`Name` FROM `ParkingZone` ORDER BY `Name`"); if ($r) { while($row=mysqli_fetch_assoc($r)) { $zones[]=$row; } mysqli_free_result($r);}    
    $r = mysqli_query($mysqli, "SELECT ps.`SlotID`, ps.`FloorID`, ps.`ZoneID`, pf.`FloorNumber`, pz.`Name` AS ZoneName, ps.`HoursAllowed`, ps.`Capacity`, COALESCE(active_count.VehicleCount, 0) AS OccupiedVehicles FROM `ParkingSlot` ps JOIN `ParkingFloor` pf ON pf.`FloorID`=ps.`FloorID` JOIN `ParkingZone` pz ON pz.`ZoneID`=ps.`ZoneID` LEFT JOIN (SELECT `SlotID`, COUNT(*) AS VehicleCount FROM `Transaction` WHERE `Status`='Active' GROUP BY `SlotID`) active_count ON ps.`SlotID`=active_count.`SlotID` ORDER BY pf.`FloorNumber`, pz.`Name`, ps.`SlotID`");
    if ($r) { while ($row=mysqli_fetch_assoc($r)) { $allSlots[]=$row; } mysqli_free_result($r);}    
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Slots | Admin</title>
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
                    <div class="font-semibold text-gray-900">Slots</div>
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
                    <h1 class="text-2xl font-bold text-gray-900">Parking Slots Management</h1>
                    <p class="mt-1 text-sm text-gray-600">Add, edit, and manage parking slots across floors and zones</p>
                </div>

                <?php
                $stats = ['total' => count($allSlots), 'totalCapacity' => 0, 'occupiedVehicles' => 0, 'unlimited' => 0];
                foreach ($allSlots as $s) {
                    $stats['totalCapacity'] += (int)$s['Capacity'];
                    $stats['occupiedVehicles'] += (int)$s['OccupiedVehicles'];
                    if ((int)$s['HoursAllowed'] === 0) $stats['unlimited']++;
                }
                ?>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4 mb-6">
                    <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Total Slots</p>
                                <p class="mt-1 text-2xl font-bold text-gray-900"><?php echo number_format($stats['total']); ?></p>
                            </div>
                            <div class="h-12 w-12 rounded-full bg-blue-100 flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-6 w-6 text-blue-600">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 7h14M5 12h14M5 17h14"/>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Parking Capacity</p>
                                <p class="mt-1 text-2xl font-bold text-green-600"><?php echo number_format($stats['totalCapacity']); ?></p>
                            </div>
                            <div class="h-12 w-12 rounded-full bg-green-100 flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-6 w-6 text-green-600">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Occupied Vehicles</p>
                                <p class="mt-1 text-2xl font-bold text-red-600"><?php echo number_format($stats['occupiedVehicles']); ?></p>
                            </div>
                            <div class="h-12 w-12 rounded-full bg-red-100 flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-6 w-6 text-red-600">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Unlimited Time</p>
                                <p class="mt-1 text-2xl font-bold text-gray-900"><?php echo number_format($stats['unlimited']); ?></p>
                            </div>
                            <div class="h-12 w-12 rounded-full bg-purple-100 flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-6 w-6 text-purple-600">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 3m6-3a9 9 0 1 1-18 0 9 9 0 0 1 18 0z"/>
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
                            <h2 class="text-lg font-semibold text-gray-900">Add New Parking Slot</h2>
                            <p class="text-xs text-gray-500">Create a new parking slot</p>
                        </div>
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
                            <p class="mt-1.5 text-xs text-gray-500">Enter 0 for unlimited parking</p>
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
                            <input type="number" name="capacity" min="1" value="1" required class="block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 transition" placeholder="Vehicles per slot">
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

                <section class="mt-6 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-5">
                        <div class="flex items-center gap-2">
                            <div class="h-10 w-10 rounded-lg bg-gray-100 flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-5 w-5 text-gray-600">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 7h14M5 12h14M5 17h14"/>
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-lg font-semibold text-gray-900">All Parking Slots</h2>
                                <p class="text-xs text-gray-500">Manage existing parking slots</p>
                            </div>
                        </div>
                        <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-sm font-medium text-gray-700">
                            <?php echo count($allSlots); ?> total
                        </span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Floor</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Zone</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Slot ID</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Hours Allowed</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Capacity</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Occupancy</th>
                                    <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($allSlots as $row): ?>
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <div class="flex items-center gap-2">
                                                <span class="inline-flex items-center justify-center h-8 w-8 rounded-md bg-blue-100 text-blue-700 text-xs font-semibold">
                                                    F<?php echo (int)$row['FloorNumber']; ?>
                                                </span>
                                                <span class="text-sm font-medium text-gray-900">Floor <?php echo (int)$row['FloorNumber']; ?></span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span class="text-sm text-gray-900"><?php echo htmlspecialchars($row['ZoneName'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span class="inline-flex items-center justify-center h-8 w-8 rounded-md bg-gray-100 text-gray-700 text-sm font-semibold">
                                                #<?php echo (int)$row['SlotID']; ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <?php 
                                            $hours = (int)$row['HoursAllowed'];
                                            if ($hours === 0): 
                                                echo '<span class="inline-flex items-center gap-1.5 rounded-full bg-purple-100 px-2.5 py-1 text-xs font-medium text-purple-700">
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-3 w-3">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 1 1-18 0 9 9 0 0 1 18 0z"/>
                                                    </svg>
                                                    Unlimited
                                                </span>';
                                            else: 
                                                echo '<span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700">
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-3 w-3">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 1 1-18 0 9 9 0 0 1 18 0z"/>
                                                    </svg>
                                                    ' . $hours . ' hour' . ($hours !== 1 ? 's' : '') . '
                                                </span>';
                                            endif; 
                                            ?>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-3 w-3">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                                                </svg>
                                                <?php echo (int)$row['Capacity']; ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <?php 
                                            $capacity = (int)$row['Capacity'];
                                            $occupied = (int)$row['OccupiedVehicles'];
                                            $available = $capacity - $occupied;
                                            ?>
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-<?php echo $occupied >= $capacity ? 'red' : 'green'; ?>-100 px-2.5 py-1 text-xs font-medium text-<?php echo $occupied >= $capacity ? 'red' : 'green'; ?>-700">
                                                <?php echo $occupied; ?>/<?php echo $capacity; ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap text-right">
                                            <div class="flex items-center justify-end gap-2">
                                                <button onclick="openEditModal(<?php echo (int)$row['SlotID']; ?>, <?php echo (int)$row['FloorID']; ?>, <?php echo (int)$row['ZoneID']; ?>, <?php echo (int)$row['HoursAllowed']; ?>, <?php echo (int)$row['Capacity']; ?>)" class="inline-flex items-center gap-1.5 rounded-md bg-blue-50 px-3 py-1.5 text-xs font-medium text-blue-700 hover:bg-blue-100 transition">
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-3 w-3">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                    </svg>
                                                    Edit
                                                </button>
                                                <form method="post" class="inline" onsubmit="return confirmDelete(event, this);">
                                                    <input type="hidden" name="action" value="delete_slot">
                                                    <input type="hidden" name="slot_id" value="<?php echo (int)$row['SlotID']; ?>">
                                                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-md bg-red-50 px-3 py-1.5 text-xs font-medium text-red-700 hover:bg-red-100 transition">
                                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-3 w-3">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                        </svg>
                                                        Delete
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($allSlots)): ?>
                                    <tr>
                                        <td class="px-4 py-12 text-center text-gray-500" colspan="7">
                                            <div class="flex flex-col items-center justify-center">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-12 w-12 text-gray-400 mb-3">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                                                </svg>
                                                <p class="text-sm font-medium">No parking slots found</p>
                                                <p class="text-xs text-gray-400 mt-1">Add a new slot to get started</p>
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

    <!-- Edit Modal -->
    <div id="editModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 p-4">
        <div class="bg-white rounded-xl shadow-xl max-w-md w-full">
            <div class="flex items-center justify-between p-6 border-b border-gray-200">
                <div class="flex items-center gap-2">
                    <div class="h-10 w-10 rounded-lg bg-blue-100 flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-5 w-5 text-blue-600">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-900">Edit Parking Slot</h3>
                </div>
                <button onclick="closeEditModal()" class="text-gray-400 hover:text-gray-600 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-5 w-5">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            <form id="editForm" method="post" onsubmit="return submitEdit(event);" class="p-6">
                <input type="hidden" name="action" value="update_slot">
                <input type="hidden" id="edit_slot_id" name="slot_id" value="">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <span class="flex items-center gap-1">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16v12H4z M8 10h8"/>
                                </svg>
                                Floor
                            </span>
                        </label>
                        <select id="edit_floor_id" name="edit_floor_id" required class="block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 transition">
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
                        <select id="edit_zone_id" name="edit_zone_id" required class="block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 transition">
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
                        <input type="number" id="edit_hours_allowed" name="edit_hours_allowed" min="0" required class="block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 transition" placeholder="0 = Unlimited">
                        <p class="mt-1.5 text-xs text-gray-500">Enter 0 for unlimited parking</p>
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
                        <input type="number" id="edit_capacity" name="edit_capacity" min="1" value="1" required class="block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 transition" placeholder="Vehicles per slot">
                        <p class="mt-1.5 text-xs text-gray-500">Number of vehicles</p>
                    </div>
                </div>
                <div class="mt-6 flex gap-3">
                    <button type="button" onclick="closeEditModal()" class="flex-1 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 transition">Cancel</button>
                    <button type="submit" class="flex-1 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2 transition">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditModal(slotId, floorId, zoneId, hoursAllowed, capacity) {
            document.getElementById('edit_slot_id').value = slotId;
            document.getElementById('edit_floor_id').value = floorId;
            document.getElementById('edit_zone_id').value = zoneId;
            document.getElementById('edit_hours_allowed').value = hoursAllowed;
            document.getElementById('edit_capacity').value = capacity;
            document.getElementById('editModal').classList.remove('hidden');
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.add('hidden');
            document.getElementById('editForm').reset();
        }

        function submitEdit(e) {
            e.preventDefault();
            var form = e.target;
            Swal.fire({
                title: 'Update Slot?',
                text: 'Are you sure you want to save these changes?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes, Save',
                confirmButtonColor: '#2563eb',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
            return false;
        }

        function confirmDelete(e, form) {
            e.preventDefault();
            Swal.fire({
                title: 'Delete Slot?',
                html: '<p>Are you sure you want to delete this parking slot?</p><p class="text-sm text-red-600 mt-2">This action cannot be undone.</p>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, Delete',
                confirmButtonColor: '#dc2626',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
            return false;
        }

        // Close modal on outside click
        document.getElementById('editModal')?.addEventListener('click', function(e) {
            if (e.target === this) {
                closeEditModal();
            }
        });
    </script>
</body>
</html>


