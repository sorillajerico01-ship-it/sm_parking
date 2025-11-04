<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

if (empty($dbError) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'add_zone') {
        $name = trim((string)($_POST['zone_name'] ?? ''));
        $desc = trim((string)($_POST['zone_desc'] ?? ''));
        if ($name !== '') {
            $stmt = mysqli_prepare($mysqli, "INSERT INTO `ParkingZone` (`Name`, `Description`) VALUES (?,?)");
            if ($stmt) { mysqli_stmt_bind_param($stmt, 'ss', $name, $desc); mysqli_stmt_execute($stmt); mysqli_stmt_close($stmt); $notice='Zone added.'; } else { $error='Failed to add zone.'; }
        } else { $error='Zone name required.'; }
    }
}

$zones=[];
if (empty($dbError)) {
    $r = mysqli_query($mysqli, "SELECT `ZoneID`,`Name`,`Description` FROM `ParkingZone` ORDER BY `Name`");
    if ($r) { while ($row=mysqli_fetch_assoc($r)) { $zones[]=$row; } mysqli_free_result($r);}    
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Zones | Admin</title>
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
                    <div class="font-semibold text-gray-900">Zones</div>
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
                    <h1 class="text-2xl font-bold text-gray-900">Parking Zones Management</h1>
                    <p class="mt-1 text-sm text-gray-600">Add and manage parking zones for organizing slots</p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 mb-6">
                    <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Total Zones</p>
                                <p class="mt-1 text-2xl font-bold text-gray-900"><?php echo number_format(count($zones)); ?></p>
                            </div>
                            <div class="h-12 w-12 rounded-full bg-blue-100 flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-6 w-6 text-blue-600">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 8l8-4 8 4v8l-8 4-8-4z"/>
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
                            <h2 class="text-lg font-semibold text-gray-900">Add New Parking Zone</h2>
                            <p class="text-xs text-gray-500">Create a new parking zone</p>
                        </div>
                    </div>
                    <form class="grid grid-cols-1 sm:grid-cols-3 gap-4" method="post">
                        <input type="hidden" name="action" value="add_zone">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <span class="flex items-center gap-1">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8l8-4 8 4v8l-8 4-8-4z"/>
                                    </svg>
                                    Zone Name
                                </span>
                            </label>
                            <input type="text" name="zone_name" required class="block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 transition" placeholder="e.g., Zone A">
                        </div>
                        <div class="sm:col-span-1">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <span class="flex items-center gap-1">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/>
                                    </svg>
                                    Description
                                </span>
                            </label>
                            <input type="text" name="zone_desc" class="block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 transition" placeholder="Optional description">
                        </div>
                        <div class="flex flex-col">
                            <label class="block text-sm font-medium text-gray-700 mb-2 invisible">
                                <span>Button</span>
                            </label>
                            <button type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2 transition flex items-center justify-center gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                </svg>
                                Add Zone
                            </button>
                        </div>
                    </form>
                </section>

                <section class="mt-6 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-5">
                        <div class="flex items-center gap-2">
                            <div class="h-10 w-10 rounded-lg bg-gray-100 flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-5 w-5 text-gray-600">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8l8-4 8 4v8l-8 4-8-4z"/>
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-lg font-semibold text-gray-900">All Parking Zones</h2>
                                <p class="text-xs text-gray-500">Manage existing parking zones</p>
                            </div>
                        </div>
                        <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-sm font-medium text-gray-700">
                            <?php echo count($zones); ?> total
                        </span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Zone ID</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Zone Name</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Description</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($zones as $z): ?>
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span class="inline-flex items-center justify-center h-8 w-8 rounded-md bg-blue-100 text-blue-700 text-sm font-semibold">
                                                #<?php echo (int)$z['ZoneID']; ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <div class="flex items-center gap-2">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4 text-gray-400">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8l8-4 8 4v8l-8 4-8-4z"/>
                                                </svg>
                                                <span class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($z['Name'], ENT_QUOTES, 'UTF-8'); ?></span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="text-sm text-gray-600"><?php echo htmlspecialchars((string)($z['Description'] ?? ''), ENT_QUOTES, 'UTF-8') ?: '<span class="text-gray-400 italic">No description</span>'; ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($zones)): ?>
                                    <tr>
                                        <td class="px-4 py-12 text-center text-gray-500" colspan="3">
                                            <div class="flex flex-col items-center justify-center">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-12 w-12 text-gray-400 mb-3">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 8l8-4 8 4v8l-8 4-8-4z"/>
                                                </svg>
                                                <p class="text-sm font-medium">No parking zones found</p>
                                                <p class="text-xs text-gray-400 mt-1">Add a new zone to get started</p>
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


