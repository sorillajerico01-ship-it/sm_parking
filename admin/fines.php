<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

// Handle actions
if (empty($dbError) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add_fine') {
        $name = trim((string)($_POST['name'] ?? ''));
        $amount = (float)($_POST['default_amount'] ?? 0);
        if ($name !== '' && $amount >= 0) {
            $stmt = mysqli_prepare($mysqli, "INSERT INTO `FineType` (`Name`,`DefaultAmount`,`IsActive`) VALUES (?,?,1)");
            if ($stmt) { 
                mysqli_stmt_bind_param($stmt, 'sd', $name, $amount); 
                if (!@mysqli_stmt_execute($stmt)) {
                    $errno = mysqli_errno($mysqli);
                    if ($errno === 1062) { $error = 'Fine type name already exists.'; }
                    else { $error = 'Failed to add fine type.'; }
                } else { $notice = 'Fine type added successfully.'; }
                mysqli_stmt_close($stmt); 
            } else { $error='Failed to add fine type.'; }
        } else { $error='Provide name and amount.'; }
    } elseif ($action === 'update_fine') {
        $id = (int)($_POST['fine_id'] ?? 0);
        $name = trim((string)($_POST['edit_name'] ?? ''));
        $amount = (float)($_POST['edit_amount'] ?? 0);
        if ($id > 0 && $name !== '' && $amount >= 0) {
            $stmt = mysqli_prepare($mysqli, "UPDATE `FineType` SET `Name`=?, `DefaultAmount`=? WHERE `FineTypeID`=?");
            if ($stmt) { 
                mysqli_stmt_bind_param($stmt, 'sdi', $name, $amount, $id); 
                if (!@mysqli_stmt_execute($stmt)) {
                    $errno = mysqli_errno($mysqli);
                    if ($errno === 1062) { $error = 'Fine type name already exists.'; }
                    else { $error = 'Failed to update fine type.'; }
                } else { $notice = 'Fine type updated successfully.'; }
                mysqli_stmt_close($stmt); 
            } else { $error = 'Failed to update fine type.'; }
        } else { $error = 'Invalid data provided.'; }
    } elseif ($action === 'delete_fine') {
        $id = (int)($_POST['fine_id'] ?? 0);
        if ($id > 0) {
            $stmt = mysqli_prepare($mysqli, "DELETE FROM `FineType` WHERE `FineTypeID`=?");
            if ($stmt) { 
                mysqli_stmt_bind_param($stmt, 'i', $id); 
                if (!@mysqli_stmt_execute($stmt)) {
                    $errno = mysqli_errno($mysqli);
                    $error = 'Failed to delete fine type.';
                } else { $notice = 'Fine type deleted successfully.'; }
                mysqli_stmt_close($stmt); 
            } else { $error = 'Failed to delete fine type.'; }
        } else { $error = 'Invalid fine type ID.'; }
    } elseif ($action === 'toggle_active') {
        $id = (int)($_POST['fine_id'] ?? 0);
        $active = (int)($_POST['is_active'] ?? 1) ? 1 : 0;
        $stmt = mysqli_prepare($mysqli, "UPDATE `FineType` SET `IsActive`=? WHERE `FineTypeID`=?");
        if ($stmt) { mysqli_stmt_bind_param($stmt, 'ii', $active, $id); @mysqli_stmt_execute($stmt); mysqli_stmt_close($stmt); $notice='Fine type updated.'; }
    }
}

$fines=[];
if (empty($dbError)) {
    $r = mysqli_query($mysqli, "SELECT `FineTypeID`,`Name`,`DefaultAmount`,`IsActive` FROM `FineType` ORDER BY `IsActive` DESC, `Name`");
    if ($r) { while ($row = mysqli_fetch_assoc($r)) { $fines[] = $row; } mysqli_free_result($r);}    
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Fine Types | Admin</title>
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
                    <div class="font-semibold text-gray-900">Fine Types</div>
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
                    <h1 class="text-2xl font-bold text-gray-900">Fine Types Management</h1>
                    <p class="mt-1 text-sm text-gray-600">Configure fine types and default amounts for violations</p>
                </div>

                <?php
                $activeCount = 0;
                $inactiveCount = 0;
                $totalAmount = 0.0;
                foreach ($fines as $f) {
                    if ((int)$f['IsActive'] === 1) $activeCount++;
                    else $inactiveCount++;
                    $totalAmount += (float)$f['DefaultAmount'];
                }
                ?>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 mb-6">
                    <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Total Fine Types</p>
                                <p class="mt-1 text-2xl font-bold text-gray-900"><?php echo number_format(count($fines)); ?></p>
                            </div>
                            <div class="h-12 w-12 rounded-full bg-blue-100 flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-6 w-6 text-blue-600">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6v12M6 12h12"/>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Active Types</p>
                                <p class="mt-1 text-2xl font-bold text-green-600"><?php echo number_format($activeCount); ?></p>
                            </div>
                            <div class="h-12 w-12 rounded-full bg-green-100 flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-6 w-6 text-green-600">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Total Default Amount</p>
                                <p class="mt-1 text-2xl font-bold text-gray-900">₱<?php echo number_format($totalAmount, 2); ?></p>
                            </div>
                            <div class="h-12 w-12 rounded-full bg-purple-100 flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-6 w-6 text-purple-600">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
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
                            <h2 class="text-lg font-semibold text-gray-900">Add New Fine Type</h2>
                            <p class="text-xs text-gray-500">Create a new fine type with default amount</p>
                        </div>
                    </div>
                    <form id="addForm" class="grid grid-cols-1 sm:grid-cols-3 gap-4" method="post" onsubmit="return confirmAdd(event);">
                        <input type="hidden" name="action" value="add_fine">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <span class="flex items-center gap-1">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/>
                                    </svg>
                                    Name
                                </span>
                            </label>
                            <input type="text" id="add_name" name="name" required class="block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 transition" placeholder="e.g., Invalid Parking Position">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <span class="flex items-center gap-1">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    Default Amount
                                </span>
                            </label>
                            <input type="number" id="add_amount" name="default_amount" min="0" step="0.01" required class="block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 transition" placeholder="0.00">
                        </div>
                        <div class="flex flex-col">
                            <label class="block text-sm font-medium text-gray-700 mb-2 invisible">
                                <span>Button</span>
                            </label>
                            <button type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2 transition flex items-center justify-center gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                </svg>
                                Add Fine Type
                            </button>
                        </div>
                    </form>
                </section>

                <section class="mt-6 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-5">
                        <div class="flex items-center gap-2">
                            <div class="h-10 w-10 rounded-lg bg-gray-100 flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-5 w-5 text-gray-600">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v12M6 12h12"/>
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-lg font-semibold text-gray-900">All Fine Types</h2>
                                <p class="text-xs text-gray-500">Manage fine types and their default amounts</p>
                            </div>
                        </div>
                        <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-sm font-medium text-gray-700">
                            <?php echo count($fines); ?> total
                        </span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Fine Type ID</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Name</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Default Amount</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Status</th>
                                    <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($fines as $f): ?>
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span class="inline-flex items-center justify-center h-8 w-8 rounded-md bg-blue-100 text-blue-700 text-sm font-semibold">
                                                #<?php echo (int)$f['FineTypeID']; ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <div class="flex items-center gap-2">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4 text-gray-400">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                                </svg>
                                                <span class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars((string)$f['Name'], ENT_QUOTES, 'UTF-8'); ?></span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-purple-100 px-2.5 py-1 text-xs font-medium text-purple-700">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-3 w-3">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                </svg>
                                                ₱<?php echo number_format((float)$f['DefaultAmount'], 2); ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <?php if ((int)$f['IsActive'] === 1): ?>
                                                <span class="inline-flex items-center gap-1.5 rounded-full bg-green-100 px-2.5 py-1 text-xs font-medium text-green-700">
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-3 w-3">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                                    </svg>
                                                    Active
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700">
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-3 w-3">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                                    </svg>
                                                    Inactive
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap text-right">
                                            <div class="flex items-center justify-end gap-2">
                                                <button onclick="openEditModal(<?php echo (int)$f['FineTypeID']; ?>, '<?php echo htmlspecialchars((string)$f['Name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>', <?php echo number_format((float)$f['DefaultAmount'], 2, '.', ''); ?>)" class="inline-flex items-center gap-1.5 rounded-md bg-blue-50 px-3 py-1.5 text-xs font-medium text-blue-700 hover:bg-blue-100 transition">
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-3 w-3">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                    </svg>
                                                    Edit
                                                </button>
                                                <form method="post" class="inline" onsubmit="return confirmToggle(event, this, '<?php echo (int)$f['IsActive']===1 ? 'disable' : 'enable'; ?>');">
                                                    <input type="hidden" name="action" value="toggle_active">
                                                    <input type="hidden" name="fine_id" value="<?php echo (int)$f['FineTypeID']; ?>">
                                                    <input type="hidden" name="is_active" value="<?php echo (int)$f['IsActive']===1 ? 0 : 1; ?>">
                                                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-medium text-white transition <?php echo (int)$f['IsActive']===1 ? 'bg-orange-50 text-orange-700 hover:bg-orange-100' : 'bg-green-50 text-green-700 hover:bg-green-100'; ?>">
                                                        <?php if ((int)$f['IsActive'] === 1): ?>
                                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-3 w-3">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                                                            </svg>
                                                            Disable
                                                        <?php else: ?>
                                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-3 w-3">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                                            </svg>
                                                            Enable
                                                        <?php endif; ?>
                                                    </button>
                                                </form>
                                                <form method="post" class="inline" onsubmit="return confirmDelete(event, this, '<?php echo htmlspecialchars((string)$f['Name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>');">
                                                    <input type="hidden" name="action" value="delete_fine">
                                                    <input type="hidden" name="fine_id" value="<?php echo (int)$f['FineTypeID']; ?>">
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
                                <?php if (empty($fines)): ?>
                                    <tr>
                                        <td class="px-4 py-12 text-center text-gray-500" colspan="5">
                                            <div class="flex flex-col items-center justify-center">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-12 w-12 text-gray-400 mb-3">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6v12M6 12h12"/>
                                                </svg>
                                                <p class="text-sm font-medium">No fine types found</p>
                                                <p class="text-xs text-gray-400 mt-1">Add a new fine type to get started</p>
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
                    <h3 class="text-lg font-semibold text-gray-900">Edit Fine Type</h3>
                </div>
                <button onclick="closeEditModal()" class="text-gray-400 hover:text-gray-600 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-5 w-5">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            <form id="editForm" method="post" onsubmit="return submitEdit(event);" class="p-6">
                <input type="hidden" name="action" value="update_fine">
                <input type="hidden" id="edit_fine_id" name="fine_id" value="">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <span class="flex items-center gap-1">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/>
                                </svg>
                                Name <span class="text-red-500">*</span>
                            </span>
                        </label>
                        <input type="text" id="edit_name" name="edit_name" required class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 transition" placeholder="e.g., Invalid Parking Position" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <span class="flex items-center gap-1">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                Default Amount <span class="text-red-500">*</span>
                            </span>
                        </label>
                        <input type="number" id="edit_amount" name="edit_amount" min="0" step="0.01" required class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 transition" placeholder="0.00" />
                    </div>
                </div>
                <div class="mt-6 flex gap-3">
                    <button type="button" onclick="closeEditModal()" class="flex-1 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 transition">Cancel</button>
                    <button type="submit" class="flex-1 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2 transition flex items-center justify-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        Update
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function confirmAdd(e) {
            e.preventDefault();
            var form = e.target;
            var name = document.getElementById('add_name').value;
            var amount = document.getElementById('add_amount').value;
            
            Swal.fire({
                title: 'Add Fine Type?',
                html: '<div class="text-left"><p><strong>Name:</strong> ' + name + '</p><p><strong>Default Amount:</strong> ₱' + parseFloat(amount).toFixed(2) + '</p></div>',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Add',
                confirmButtonColor: '#2563eb',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
            return false;
        }

        function openEditModal(id, name, amount) {
            document.getElementById('edit_fine_id').value = id;
            document.getElementById('edit_name').value = name;
            document.getElementById('edit_amount').value = parseFloat(amount).toFixed(2);
            document.getElementById('editModal').classList.remove('hidden');
            document.getElementById('edit_name').focus();
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.add('hidden');
            document.getElementById('editForm').reset();
        }

        function submitEdit(e) {
            e.preventDefault();
            var form = e.target;
            var name = document.getElementById('edit_name').value;
            var amount = document.getElementById('edit_amount').value;
            
            Swal.fire({
                title: 'Update Fine Type?',
                html: '<div class="text-left"><p><strong>Name:</strong> ' + name + '</p><p><strong>Amount:</strong> ₱' + parseFloat(amount).toFixed(2) + '</p></div>',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Update',
                confirmButtonColor: '#2563eb',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
            return false;
        }

        function confirmDelete(e, form, name) {
            e.preventDefault();
            Swal.fire({
                title: 'Delete Fine Type?',
                html: '<p>Are you sure you want to delete <strong>' + name + '</strong>?</p><p class="text-sm text-red-600 mt-2">This action cannot be undone.</p>',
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

        function confirmToggle(e, form, action) {
            e.preventDefault();
            Swal.fire({
                title: action === 'disable' ? 'Disable Fine Type?' : 'Enable Fine Type?',
                text: 'Are you sure you want to ' + action + ' this fine type?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes',
                confirmButtonColor: '#2563eb',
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


