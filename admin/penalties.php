<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

// Handle payment recording
if (empty($dbError) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'record_payment') {
        $penaltyId = (int)($_POST['penalty_id'] ?? 0);
        $amount = (float)($_POST['amount_paid'] ?? 0);
        $date = date('Y-m-d');
        if ($penaltyId > 0 && $amount > 0) {
            // Insert payment
            $stmt = mysqli_prepare($mysqli, "INSERT INTO `Payment` (`PenaltyID`,`AmountPaid`,`PaymentDate`,`PaymentStatus`) VALUES (?,?,?,'Paid')");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'ids', $penaltyId, $amount, $date);
                if (!@mysqli_stmt_execute($stmt)) {
                    $error = 'Failed to record payment.';
                } else {
                    // Update penalty as Paid
                    $u = mysqli_prepare($mysqli, "UPDATE `Penalty` SET `Status`='Paid' WHERE `PenaltyID`=?");
                    if ($u) { mysqli_stmt_bind_param($u, 'i', $penaltyId); mysqli_stmt_execute($u); mysqli_stmt_close($u); }
                    $notice = 'Payment recorded successfully.';
                }
                mysqli_stmt_close($stmt);
            } else { $error = 'Failed to record payment.'; }
        } else { $error = 'Payment amount is required.'; }
    }
}

// Filters
$filter = isset($_GET['filter']) ? trim((string)$_GET['filter']) : 'unpaid'; // unpaid|paid|all
if (!in_array($filter, ['unpaid', 'paid', 'all'], true)) { $filter = 'unpaid'; }

$penalties = [];
$totals = [
    'paid_count' => 0,
    'paid_amount' => 0.0,
    'unpaid_count' => 0,
    'unpaid_amount' => 0.0,
    'collected_today' => 0.0,
    'collected_total' => 0.0,
];
$recentPayments = [];
if (empty($dbError)) {
    $where = "1=1";
    if ($filter === 'unpaid') { 
        $where = "p.`Status` IN ('Unpaid','Pending')"; 
    } elseif ($filter === 'paid') { 
        $where = "p.`Status` = 'Paid'"; 
    }

    $q = "SELECT p.`PenaltyID`, p.`Amount`, p.`Reason`, p.`DateIssued`, p.`Status`,
                 v.`LicensePlate`, v.`Owner`, t.`EntryTime`
          FROM `Penalty` p
          JOIN `Transaction` t ON t.`TransactionID` = p.`TransactionID`
          JOIN `Vehicle` v ON v.`VehicleID` = t.`VehicleID`
          WHERE $where
          ORDER BY p.`DateIssued` DESC, p.`PenaltyID` DESC";
    $r = mysqli_query($mysqli, $q);
    if ($r) { 
        while ($row = mysqli_fetch_assoc($r)) { 
            $penalties[] = $row; 
        } 
        mysqli_free_result($r); 
    } else {
        if (empty($dbError)) { $dbError = 'Query failed: ' . mysqli_error($mysqli); }
    }

    // Totals by status and collections
    $r = mysqli_query($mysqli, "SELECT Status, COUNT(*) AS cnt, SUM(Amount) AS amt FROM `Penalty` GROUP BY Status");
    if ($r) {
        while ($row = mysqli_fetch_assoc($r)) {
            $status = (string)$row['Status'];
            if ($status === 'Paid') { $totals['paid_count'] = (int)$row['cnt']; $totals['paid_amount'] = (float)$row['amt']; }
            elseif ($status === 'Unpaid' || $status === 'Pending') { $totals['unpaid_count'] += (int)$row['cnt']; $totals['unpaid_amount'] += (float)$row['amt']; }
        }
        mysqli_free_result($r);
    }
    $r = mysqli_query($mysqli, "SELECT IFNULL(SUM(AmountPaid),0) AS total_collected FROM `Payment`");
    if ($r && $row = mysqli_fetch_assoc($r)) { $totals['collected_total'] = (float)$row['total_collected']; mysqli_free_result($r); }
    $r = mysqli_query($mysqli, "SELECT IFNULL(SUM(AmountPaid),0) AS today_collected FROM `Payment` WHERE PaymentDate = CURDATE() OR DATE(PaymentDate) = CURDATE() ");
    if ($r && $row = mysqli_fetch_assoc($r)) { $totals['collected_today'] = (float)$row['today_collected']; mysqli_free_result($r); }

    // Recent payments (last 10)
    $r = mysqli_query($mysqli, "SELECT pay.`PaymentID`, pay.`AmountPaid`, pay.`PaymentDate`, p.`PenaltyID`, v.`LicensePlate`
        FROM `Payment` pay
        JOIN `Penalty` p ON p.`PenaltyID` = pay.`PenaltyID`
        JOIN `Transaction` t ON t.`TransactionID` = p.`TransactionID`
        JOIN `Vehicle` v ON v.`VehicleID` = t.`VehicleID`
        ORDER BY pay.`PaymentDate` DESC, pay.`PaymentID` DESC
        LIMIT 10");
    if ($r) { while ($row = mysqli_fetch_assoc($r)) { $recentPayments[] = $row; } mysqli_free_result($r); }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Fines & Payments | Admin</title>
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
                    <div class="font-semibold text-gray-900">Fines & Payments</div>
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
                    <h1 class="text-2xl font-bold text-gray-900">Fines & Payments Management</h1>
                    <p class="mt-1 text-sm text-gray-600">Monitor fines, receive payments, and track collections</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                    <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Unpaid Fines</p>
                                <p class="mt-1 text-2xl font-bold text-red-600">₱<?php echo number_format($totals['unpaid_amount'], 2); ?></p>
                                <p class="text-xs text-gray-500 mt-1"><?php echo number_format($totals['unpaid_count']); ?> penalties</p>
                            </div>
                            <div class="h-12 w-12 rounded-full bg-red-100 flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-6 w-6 text-red-600">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                </svg>
                            </div>
                        </div>
                    </div>
                    <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Paid Fines</p>
                                <p class="mt-1 text-2xl font-bold text-green-600">₱<?php echo number_format($totals['paid_amount'], 2); ?></p>
                                <p class="text-xs text-gray-500 mt-1"><?php echo number_format($totals['paid_count']); ?> penalties</p>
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
                                <p class="text-sm font-medium text-gray-600">Collected Today</p>
                                <p class="mt-1 text-2xl font-bold text-gray-900">₱<?php echo number_format($totals['collected_today'], 2); ?></p>
                            </div>
                            <div class="h-12 w-12 rounded-full bg-blue-100 flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-6 w-6 text-blue-600">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                        </div>
                    </div>
                    <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Total Collected</p>
                                <p class="mt-1 text-2xl font-bold text-gray-900">₱<?php echo number_format($totals['collected_total'], 2); ?></p>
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
                    <div class="flex items-center justify-between mb-5">
                        <div class="flex items-center gap-2">
                            <div class="h-10 w-10 rounded-lg bg-gray-100 flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-5 w-5 text-gray-600">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-lg font-semibold text-gray-900">Penalties & Fines</h2>
                                <p class="text-xs text-gray-500">View and manage all penalties</p>
                            </div>
                        </div>
                        <div class="inline-flex items-center gap-2">
                            <a href="penalties.php?filter=unpaid" class="rounded-lg px-3 py-1.5 text-xs font-medium border transition <?php echo $filter==='unpaid'?'bg-red-600 text-white border-red-600':'bg-white text-gray-700 border-gray-200 hover:bg-gray-50'; ?>">
                                Unpaid
                            </a>
                            <a href="penalties.php?filter=paid" class="rounded-lg px-3 py-1.5 text-xs font-medium border transition <?php echo $filter==='paid'?'bg-green-600 text-white border-green-600':'bg-white text-gray-700 border-gray-200 hover:bg-gray-50'; ?>">
                                Paid
                            </a>
                            <a href="penalties.php?filter=all" class="rounded-lg px-3 py-1.5 text-xs font-medium border transition <?php echo $filter==='all'?'bg-blue-600 text-white border-blue-600':'bg-white text-gray-700 border-gray-200 hover:bg-gray-50'; ?>">
                                All
                            </a>
                            <span class="ml-2 inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-700">
                                <?php echo count($penalties); ?> total
                            </span>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Penalty ID</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">License Plate</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Reason</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Amount</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Date Issued</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Status</th>
                                    <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($penalties as $p): ?>
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span class="inline-flex items-center justify-center h-8 w-8 rounded-md bg-gray-100 text-gray-700 text-sm font-semibold">
                                                #<?php echo (int)$p['PenaltyID']; ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <div class="flex items-center gap-2">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4 text-gray-400">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 13l2-5.5A2 2 0 0 1 6.824 6h10.352A2 2 0 0 1 19 7.5L21 13m-6 4h-6m-5-4h16M5 17a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm14 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4z"/>
                                                </svg>
                                                <span class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($p['LicensePlate'], ENT_QUOTES, 'UTF-8'); ?></span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="text-sm text-gray-600" title="<?php echo htmlspecialchars($p['Reason'], ENT_QUOTES, 'UTF-8'); ?>">
                                                <?php echo htmlspecialchars($p['Reason'], ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span class="text-sm font-semibold text-gray-900">₱<?php echo number_format((float)$p['Amount'], 2); ?></span>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span class="text-sm text-gray-600"><?php echo htmlspecialchars($p['DateIssued'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <?php if ($p['Status'] === 'Paid'): ?>
                                                <span class="inline-flex items-center gap-1.5 rounded-full bg-green-100 px-2.5 py-1 text-xs font-medium text-green-700">
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-3 w-3">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                                    </svg>
                                                    Paid
                                                </span>
                                            <?php elseif ($p['Status'] === 'Pending'): ?>
                                                <span class="inline-flex items-center gap-1.5 rounded-full bg-yellow-100 px-2.5 py-1 text-xs font-medium text-yellow-700">
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-3 w-3">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                    </svg>
                                                    Pending
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center gap-1.5 rounded-full bg-red-100 px-2.5 py-1 text-xs font-medium text-red-700">
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-3 w-3">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                                    </svg>
                                                    Unpaid
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap text-right">
                                            <?php 
                                            $status = trim((string)($p['Status'] ?? ''));
                                            if ($status !== 'Paid'): 
                                                $plate = htmlspecialchars((string)($p['LicensePlate'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                                                $amount = number_format((float)($p['Amount'] ?? 0), 2, '.', '');
                                            ?>
                                                <button onclick="openPaymentModal(<?php echo (int)$p['PenaltyID']; ?>, '<?php echo $plate; ?>', <?php echo $amount; ?>)" class="inline-flex items-center gap-1.5 rounded-md bg-blue-50 px-3 py-1.5 text-xs font-medium text-blue-700 hover:bg-blue-100 transition">
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-3 w-3">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                                                    </svg>
                                                    Receive Payment
                                                </button>
                                            <?php else: ?>
                                                <span class="text-xs text-gray-400">Paid</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($penalties)): ?>
                                    <tr>
                                        <td class="px-4 py-12 text-center text-gray-500" colspan="7">
                                            <div class="flex flex-col items-center justify-center">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-12 w-12 text-gray-400 mb-3">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                                </svg>
                                                <p class="text-sm font-medium">No penalties found</p>
                                                <p class="text-xs text-gray-400 mt-1">Change the filter or check back later</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="mt-6 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-5">
                        <div class="flex items-center gap-2">
                            <div class="h-10 w-10 rounded-lg bg-gray-100 flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-5 w-5 text-gray-600">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-lg font-semibold text-gray-900">Recent Collections</h2>
                                <p class="text-xs text-gray-500">Latest payment transactions</p>
                            </div>
                        </div>
                        <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-sm font-medium text-gray-700">
                            Last 10 payments
                        </span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Payment ID</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Penalty ID</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">License Plate</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Amount</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Payment Date</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($recentPayments as $rp): ?>
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span class="inline-flex items-center justify-center h-8 w-8 rounded-md bg-green-100 text-green-700 text-sm font-semibold">
                                                #<?php echo (int)$rp['PaymentID']; ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span class="inline-flex items-center justify-center h-8 w-8 rounded-md bg-gray-100 text-gray-700 text-sm font-semibold">
                                                #<?php echo (int)$rp['PenaltyID']; ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <div class="flex items-center gap-2">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4 text-gray-400">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 13l2-5.5A2 2 0 0 1 6.824 6h10.352A2 2 0 0 1 19 7.5L21 13m-6 4h-6m-5-4h16M5 17a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm14 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4z"/>
                                                </svg>
                                                <span class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars((string)$rp['LicensePlate'], ENT_QUOTES, 'UTF-8'); ?></span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-green-100 px-2.5 py-1 text-xs font-medium text-green-700">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-3 w-3">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                </svg>
                                                ₱<?php echo number_format((float)$rp['AmountPaid'], 2); ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span class="text-sm text-gray-600"><?php echo htmlspecialchars((string)$rp['PaymentDate'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($recentPayments)): ?>
                                    <tr>
                                        <td class="px-4 py-12 text-center text-gray-500" colspan="5">
                                            <div class="flex flex-col items-center justify-center">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-12 w-12 text-gray-400 mb-3">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                                                </svg>
                                                <p class="text-sm font-medium">No payments recorded</p>
                                                <p class="text-xs text-gray-400 mt-1">Payment history will appear here</p>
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

    <!-- Payment Modal -->
    <div id="paymentModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 p-4">
        <div class="bg-white rounded-xl shadow-xl max-w-md w-full">
            <div class="flex items-center justify-between p-6 border-b border-gray-200">
                <div class="flex items-center gap-2">
                    <div class="h-10 w-10 rounded-lg bg-green-100 flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-5 w-5 text-green-600">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-900">Receive Payment</h3>
                </div>
                <button onclick="closePaymentModal()" class="text-gray-400 hover:text-gray-600 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-5 w-5">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            <form id="paymentForm" method="post" onsubmit="return submitPayment(event);" class="p-6">
                <input type="hidden" name="action" value="record_payment">
                <input type="hidden" id="modal_penalty_id" name="penalty_id" value="">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <span class="flex items-center gap-1">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 13l2-5.5A2 2 0 0 1 6.824 6h10.352A2 2 0 0 1 19 7.5L21 13m-6 4h-6m-5-4h16M5 17a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm14 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4z"/>
                                </svg>
                                License Plate
                            </span>
                        </label>
                        <input type="text" id="modal_plate" readonly class="w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <span class="flex items-center gap-1">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                </svg>
                                Fine Amount
                            </span>
                        </label>
                        <input type="text" id="modal_amount" readonly class="w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <span class="flex items-center gap-1">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                Payment Amount <span class="text-red-500">*</span>
                            </span>
                        </label>
                        <input type="number" id="modal_amount_paid" name="amount_paid" min="0.01" step="0.01" required class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 transition" placeholder="0.00" />
                    </div>
                </div>
                <div class="mt-6 flex gap-3">
                    <button type="button" onclick="closePaymentModal()" class="flex-1 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 transition">Cancel</button>
                    <button type="submit" class="flex-1 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2 transition flex items-center justify-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Confirm Payment
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openPaymentModal(penaltyId, plate, amount) {
            document.getElementById('modal_penalty_id').value = penaltyId;
            document.getElementById('modal_plate').value = plate;
            document.getElementById('modal_amount').value = '₱' + parseFloat(amount).toFixed(2);
            document.getElementById('modal_amount_paid').value = parseFloat(amount).toFixed(2);
            document.getElementById('paymentModal').classList.remove('hidden');
            document.getElementById('modal_amount_paid').focus();
        }

        function closePaymentModal() {
            document.getElementById('paymentModal').classList.add('hidden');
            document.getElementById('paymentForm').reset();
        }

        function submitPayment(e) {
            e.preventDefault();
            var form = e.target;
            var amount = document.getElementById('modal_amount_paid').value;
            var plate = document.getElementById('modal_plate').value;
            
            Swal.fire({
                title: 'Confirm Payment',
                html: '<div class="text-left"><p><strong>License Plate:</strong> ' + plate + '</p><p><strong>Amount:</strong> ₱' + parseFloat(amount).toFixed(2) + '</p></div>',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Record Payment',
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
        document.getElementById('paymentModal')?.addEventListener('click', function(e) {
            if (e.target === this) {
                closePaymentModal();
            }
        });
    </script>
</body>
</html>


