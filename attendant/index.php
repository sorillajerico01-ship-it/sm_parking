<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

// Load statistics for dashboard
$stats = [
    'unpaid_count' => 0,
    'unpaid_amount' => 0.0,
    'paid_count' => 0,
    'paid_amount' => 0.0,
    'collected_today' => 0.0,
    'pending_count' => 0,
];

$recentPayments = [];
$unpaidPenalties = [];

if (empty($dbError)) {
    // Unpaid penalties count and amount
    $r = mysqli_query($mysqli, "SELECT COUNT(*) AS cnt, IFNULL(SUM(Amount), 0) AS amt FROM `Penalty` WHERE `Status` IN ('Unpaid','Pending')");
    if ($r && $row = mysqli_fetch_assoc($r)) {
        $stats['unpaid_count'] = (int)$row['cnt'];
        $stats['unpaid_amount'] = (float)$row['amt'];
        mysqli_free_result($r);
    }

    // Paid penalties count and amount
    $r = mysqli_query($mysqli, "SELECT COUNT(*) AS cnt, IFNULL(SUM(Amount), 0) AS amt FROM `Penalty` WHERE `Status` = 'Paid'");
    if ($r && $row = mysqli_fetch_assoc($r)) {
        $stats['paid_count'] = (int)$row['cnt'];
        $stats['paid_amount'] = (float)$row['amt'];
        mysqli_free_result($r);
    }

    // Today's collections
    $r = mysqli_query($mysqli, "SELECT IFNULL(SUM(AmountPaid), 0) AS today_collected FROM `Payment` WHERE DATE(PaymentDate) = CURDATE()");
    if ($r && $row = mysqli_fetch_assoc($r)) {
        $stats['collected_today'] = (float)$row['today_collected'];
        mysqli_free_result($r);
    }

    // Pending count
    $r = mysqli_query($mysqli, "SELECT COUNT(*) AS cnt FROM `Penalty` WHERE `Status` = 'Pending'");
    if ($r && $row = mysqli_fetch_assoc($r)) {
        $stats['pending_count'] = (int)$row['cnt'];
        mysqli_free_result($r);
    }

    // Recent payments (last 10)
    $r = mysqli_query($mysqli, "SELECT pay.`PaymentID`, pay.`AmountPaid`, pay.`PaymentDate`, p.`PenaltyID`, v.`LicensePlate`
        FROM `Payment` pay
        JOIN `Penalty` p ON p.`PenaltyID` = pay.`PenaltyID`
        JOIN `Transaction` t ON t.`TransactionID` = p.`TransactionID`
        JOIN `Vehicle` v ON v.`VehicleID` = t.`VehicleID`
        ORDER BY pay.`PaymentDate` DESC, pay.`PaymentID` DESC
        LIMIT 10");
    if ($r) {
        while ($row = mysqli_fetch_assoc($r)) {
            $recentPayments[] = $row;
        }
        mysqli_free_result($r);
    }

    // Unpaid penalties (top 10 most recent)
    $r = mysqli_query($mysqli, "SELECT p.`PenaltyID`, p.`Amount`, p.`Reason`, p.`DateIssued`, p.`Status`,
                 v.`LicensePlate`, v.`Owner`, t.`EntryTime`
          FROM `Penalty` p
          JOIN `Transaction` t ON t.`TransactionID` = p.`TransactionID`
          JOIN `Vehicle` v ON v.`VehicleID` = t.`VehicleID`
          WHERE p.`Status` IN ('Unpaid','Pending')
          ORDER BY p.`DateIssued` DESC, p.`PenaltyID` DESC
          LIMIT 10");
    if ($r) {
        while ($row = mysqli_fetch_assoc($r)) {
            $unpaidPenalties[] = $row;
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
    <title>Dashboard | Attendant</title>
    <script src="../tailwind/tailwindcdn.js"></script>
    <script>
        tailwind.config = { theme: { extend: { colors: { primary: { 600: '#2563eb' }}}}};
    </script>
    <meta name="theme-color" content="#2563eb">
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
                
                <div class="mb-6 flex items-center justify-between">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">Fine Payments Dashboard</h1>
                        <p class="mt-1 text-sm text-gray-600">Overview of penalties and payment collections</p>
                    </div>
                    <a href="payments.php" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                        Manage Payments
                    </a>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4 mb-6">
                    <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Unpaid Fines</p>
                                <p class="mt-1 text-2xl font-bold text-red-600">₱<?php echo number_format($stats['unpaid_amount'], 2); ?></p>
                                <p class="text-xs text-gray-500 mt-1"><?php echo number_format($stats['unpaid_count']); ?> penalties</p>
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
                                <p class="mt-1 text-2xl font-bold text-green-600">₱<?php echo number_format($stats['paid_amount'], 2); ?></p>
                                <p class="text-xs text-gray-500 mt-1"><?php echo number_format($stats['paid_count']); ?> penalties</p>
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
                                <p class="mt-1 text-2xl font-bold text-gray-900">₱<?php echo number_format($stats['collected_today'], 2); ?></p>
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
                                <p class="text-sm font-medium text-gray-600">Pending Payments</p>
                                <p class="mt-1 text-2xl font-bold text-yellow-600"><?php echo number_format($stats['pending_count']); ?></p>
                            </div>
                            <div class="h-12 w-12 rounded-full bg-yellow-100 flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-6 w-6 text-yellow-600">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <section class="rounded-xl border border-gray-200 bg-white p-5 sm:p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h2 class="text-lg font-semibold text-gray-900">Unpaid Penalties</h2>
                            <a href="payments.php?filter=unpaid" class="text-sm text-blue-600 hover:text-blue-700 font-medium">View All →</a>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-3 py-2 text-left font-medium text-gray-700">Plate</th>
                                        <th class="px-3 py-2 text-left font-medium text-gray-700">Amount</th>
                                        <th class="px-3 py-2 text-left font-medium text-gray-700">Date</th>
                                        <th class="px-3 py-2 text-right font-medium text-gray-700">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <?php foreach ($unpaidPenalties as $p): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-3 py-2 font-medium"><?php echo htmlspecialchars($p['LicensePlate'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td class="px-3 py-2 text-gray-600">₱<?php echo number_format((float)$p['Amount'], 2); ?></td>
                                            <td class="px-3 py-2 text-gray-600"><?php echo htmlspecialchars($p['DateIssued'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td class="px-3 py-2 text-right">
                                                <a href="payments.php?penalty_id=<?php echo (int)$p['PenaltyID']; ?>" class="text-xs text-blue-600 hover:text-blue-700 font-medium">Pay →</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($unpaidPenalties)): ?>
                                        <tr>
                                            <td class="px-3 py-4 text-gray-500 text-center" colspan="4">No unpaid penalties</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section class="rounded-xl border border-gray-200 bg-white p-5 sm:p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h2 class="text-lg font-semibold text-gray-900">Recent Payments</h2>
                            <a href="payments.php?filter=paid" class="text-sm text-blue-600 hover:text-blue-700 font-medium">View All →</a>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-3 py-2 text-left font-medium text-gray-700">Plate</th>
                                        <th class="px-3 py-2 text-left font-medium text-gray-700">Amount</th>
                                        <th class="px-3 py-2 text-left font-medium text-gray-700">Date</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <?php foreach ($recentPayments as $rp): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-3 py-2 font-medium"><?php echo htmlspecialchars($rp['LicensePlate'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td class="px-3 py-2 text-green-600 font-semibold">₱<?php echo number_format((float)$rp['AmountPaid'], 2); ?></td>
                                            <td class="px-3 py-2 text-gray-600"><?php echo htmlspecialchars($rp['PaymentDate'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($recentPayments)): ?>
                                        <tr>
                                            <td class="px-3 py-4 text-gray-500 text-center" colspan="3">No recent payments</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>
            </main>
        </div>
    </div>
</body>
</html>

