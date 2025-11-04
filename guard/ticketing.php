<?php
declare(strict_types=1);

session_start();

// Simple guard/role protection
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'] ?? '', ['Attendant', 'Guard'], true)) {
    header('Location: ../index.php');
    exit;
}

$user = $_SESSION['user'];

// DB connection (mysqli)
$debug = getenv('APP_DEBUG') === 'true';
$dbHost = getenv('DB_HOST') ?: '127.0.0.1';
$dbPort = (int)(getenv('DB_PORT') ?: '3306');
$dbName = getenv('DB_NAME') ?: 'sm_parking_db';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') ?: '';

$mysqli = mysqli_init();
@mysqli_real_connect($mysqli, $dbHost, $dbUser, $dbPass, $dbName, $dbPort);
if (mysqli_connect_errno()) {
    $dbError = $debug ? ('DB connection failed: ' . mysqli_connect_error()) : 'Database connection error.';
} else {
    mysqli_set_charset($mysqli, 'utf8mb4');
}

// Run automatic database migration (shared with admin section)
if (empty($dbError) && file_exists(__DIR__ . '/../admin/_migration_runner.php')) {
    require __DIR__ . '/../admin/_migration_runner.php';
}

// Auto-cleanup: Complete stale active transactions from previous days
// This prevents slots from being blocked by old transactions
if (empty($dbError)) {
    $now = date('Y-m-d H:i:s');
    $completed = 'Completed';
    // Update stale transactions: Status='Active' AND EntryTime is from a previous day
    // Handle both cases: ExitTime IS NULL or ExitTime is set but Status is still Active (inconsistent data)
    $stmt = mysqli_prepare($mysqli, "UPDATE `Transaction` SET `ExitTime` = ?, `Status` = ? WHERE `Status` = 'Active' AND DATE(`EntryTime`) < CURDATE()");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'ss', $now, $completed);
        mysqli_stmt_execute($stmt);
        $affectedStale = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);
        // Only show notice if we actually cleared stale transactions
        if ($affectedStale > 0) {
            $notice = "Auto-cleared {$affectedStale} stale transaction(s) from previous days.";
        }
    }
}

// Handle clear active transactions (for debugging/testing - use with caution)
// This runs early so slots can be refreshed after clearing
if (empty($dbError) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = (string)$_POST['action'];
    $preservedPlate = isset($_POST['plate']) ? strtoupper(trim((string)$_POST['plate'])) : '';
    
    if ($action === 'clear_active_transactions') {
        // Complete all active transactions (mark them as completed)
        // Clear both today's and previous days' active transactions
        $now = date('Y-m-d H:i:s');
        $completed = 'Completed';
        
        // First, get count of active transactions before clearing
        $countBefore = 0;
        $countStmt = mysqli_prepare($mysqli, "SELECT COUNT(*) AS cnt FROM `Transaction` WHERE `Status` = 'Active' AND (`ExitTime` IS NULL OR `ExitTime` = '')");
        if ($countStmt) {
            mysqli_stmt_execute($countStmt);
            $countRes = mysqli_stmt_get_result($countStmt);
            if ($countRes && $countRow = mysqli_fetch_assoc($countRes)) {
                $countBefore = (int)$countRow['cnt'];
            }
            mysqli_stmt_close($countStmt);
        }
        
        // Update all active transactions to completed
        $stmt = mysqli_prepare($mysqli, "UPDATE `Transaction` SET `ExitTime` = ?, `Status` = ? WHERE `Status` = 'Active' AND (`ExitTime` IS NULL OR `ExitTime` = '')");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'ss', $now, $completed);
            mysqli_stmt_execute($stmt);
            $affected = mysqli_stmt_affected_rows($stmt);
            mysqli_stmt_close($stmt);
            
            // Verify the update worked by checking if any active transactions remain
            $verifyStmt = mysqli_prepare($mysqli, "SELECT COUNT(*) AS remaining FROM `Transaction` WHERE `Status` = 'Active' AND (`ExitTime` IS NULL OR `ExitTime` = '')");
            $remainingCount = 0;
            if ($verifyStmt) {
                mysqli_stmt_execute($verifyStmt);
                $verifyRes = mysqli_stmt_get_result($verifyStmt);
                if ($verifyRes && $verifyRow = mysqli_fetch_assoc($verifyRes)) {
                    $remainingCount = (int)$verifyRow['remaining'];
                }
                mysqli_stmt_close($verifyStmt);
            }
            
            $affectedCount = $affected;
            // Redirect back to preserve the plate and show updated slots
            if ($preservedPlate !== '') {
                // Add a small delay parameter to force fresh query
                header('Location: ?plate=' . urlencode($preservedPlate) . '&cleared=' . urlencode((string)$affectedCount) . '&refresh=' . time() . '&verified=' . urlencode((string)$remainingCount));
                exit;
            }
            $notice = "Cleared {$affectedCount} active transaction(s). Slots should now be available.";
        } else {
            $alprError = 'Failed to clear active transactions: ' . mysqli_error($mysqli);
        }
    } elseif ($action === 'delete_active_transactions') {
        // DELETE all active transactions (permanent deletion)
        // First, get count of active transactions before deletion
        $countBefore = 0;
        $countStmt = mysqli_prepare($mysqli, "SELECT COUNT(*) AS cnt FROM `Transaction` WHERE `Status` = 'Active' AND (`ExitTime` IS NULL OR `ExitTime` = '')");
        if ($countStmt) {
            mysqli_stmt_execute($countStmt);
            $countRes = mysqli_stmt_get_result($countStmt);
            if ($countRes && $countRow = mysqli_fetch_assoc($countRes)) {
                $countBefore = (int)$countRow['cnt'];
            }
            mysqli_stmt_close($countStmt);
        }
        
        // DELETE all active transactions (this will cascade delete related penalties)
        $stmt = mysqli_prepare($mysqli, "DELETE FROM `Transaction` WHERE `Status` = 'Active' AND (`ExitTime` IS NULL OR `ExitTime` = '')");
        if ($stmt) {
            mysqli_stmt_execute($stmt);
            $affected = mysqli_stmt_affected_rows($stmt);
            mysqli_stmt_close($stmt);
            
            // Verify deletion
            $verifyStmt = mysqli_prepare($mysqli, "SELECT COUNT(*) AS remaining FROM `Transaction` WHERE `Status` = 'Active' AND (`ExitTime` IS NULL OR `ExitTime` = '')");
            $remainingCount = 0;
            if ($verifyStmt) {
                mysqli_stmt_execute($verifyStmt);
                $verifyRes = mysqli_stmt_get_result($verifyStmt);
                if ($verifyRes && $verifyRow = mysqli_fetch_assoc($verifyRes)) {
                    $remainingCount = (int)$verifyRow['remaining'];
                }
                mysqli_stmt_close($verifyStmt);
            }
            
            $affectedCount = $affected;
            // Redirect back to preserve the plate and show updated slots
            if ($preservedPlate !== '') {
                header('Location: ?plate=' . urlencode($preservedPlate) . '&deleted=' . urlencode((string)$affectedCount) . '&refresh=' . time() . '&verified=' . urlencode((string)$remainingCount));
                exit;
            }
            $notice = "Deleted {$affectedCount} active transaction(s). Slots should now be available.";
        } else {
            $alprError = 'Failed to delete active transactions: ' . mysqli_error($mysqli);
        }
    }
}

// ALPR handling (Plate Recognizer)
$alprPlate = '';
$alprError = '';
$notice = '';
$parkingState = null; // 'active' or 'none'
$fineTypes = [];

// Preserve plate from POST actions (park_in, park_out, penalty) so state can be checked after form submission
// Also preserve from GET parameter (for redirects after clearing transactions)
// Normalize to uppercase for consistency
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['plate']) && trim($_POST['plate']) !== '') {
    $alprPlate = strtoupper(trim((string)$_POST['plate']));
} elseif (isset($_GET['plate']) && trim($_GET['plate']) !== '') {
    $alprPlate = strtoupper(trim((string)$_GET['plate']));
}

// Check for cleared/deleted transactions notice from GET parameter
if (isset($_GET['cleared']) && (int)$_GET['cleared'] > 0 && empty($notice)) {
    $notice = "Cleared " . (int)$_GET['cleared'] . " active transaction(s). Slots should now be available.";
}
if (isset($_GET['deleted']) && (int)$_GET['deleted'] > 0 && empty($notice)) {
    $notice = "Deleted " . (int)$_GET['deleted'] . " active transaction(s). Slots should now be available.";
}

// Handle parking actions (park_in / park_out / penalty)
if (empty($dbError) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = (string)$_POST['action'];
    $plate = isset($_POST['plate']) ? strtoupper(trim((string)$_POST['plate'])) : '';
    if ($plate !== '') {
        // Resolve vehicle (case-insensitive lookup)
        $veh = null;
        $stmt = mysqli_prepare($mysqli, "SELECT `VehicleID`, `LicensePlate`, `Owner`, `Model` FROM `Vehicle` WHERE UPPER(TRIM(`LicensePlate`)) = ? LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $plate);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $veh = $res ? mysqli_fetch_assoc($res) : null;
            mysqli_stmt_close($stmt);
        }

        // Get active transaction directly from database (case-insensitive)
        $activeTxn = null;
        $plateUpper = strtoupper(trim($plate));
        $stmt = mysqli_prepare($mysqli, "SELECT t.`TransactionID`, t.`SpaceID`, t.`EntryTime`, t.`Status` FROM `Transaction` t JOIN `Vehicle` v ON v.`VehicleID` = t.`VehicleID` WHERE UPPER(TRIM(v.`LicensePlate`)) = ? AND t.`Status` = 'Active' AND t.`ExitTime` IS NULL AND DATE(t.`EntryTime`) = CURDATE() LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $plateUpper);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $activeTxn = $res ? mysqli_fetch_assoc($res) : null;
            mysqli_stmt_close($stmt);
        }

        if ($action === 'park_in') {
            $spaceId = isset($_POST['slot_id']) ? (int)$_POST['slot_id'] : 0;
            $model = isset($_POST['vehicle_model']) ? trim((string)$_POST['vehicle_model']) : '';
            if ($spaceId <= 0) {
                $alprError = 'Slot ID is required to park in.';
            } elseif ($activeTxn) {
                $alprError = 'Vehicle already parked in today and not parked out.';
            } else {
                // Check if slot has available capacity
                $slotCapacityCheck = null;
                $checkCapacityQuery = "SELECT ps.`Capacity`, 
                                      COALESCE(COUNT(active_txn.`TransactionID`), 0) AS OccupiedCount
                                      FROM `ParkingSpace` ps
                                      LEFT JOIN (
                                          SELECT `TransactionID`, `SpaceID`
                                          FROM `Transaction`
                                          WHERE `Status` = 'Active' 
                                          AND (`ExitTime` IS NULL OR `ExitTime` = '')
                                      ) active_txn ON ps.`SpaceID` = active_txn.`SpaceID`
                                      WHERE ps.`SpaceID` = ?
                                      GROUP BY ps.`SpaceID`, ps.`Capacity`";
                $stmtCheck = mysqli_prepare($mysqli, $checkCapacityQuery);
                if ($stmtCheck) {
                    mysqli_stmt_bind_param($stmtCheck, 'i', $spaceId);
                    mysqli_stmt_execute($stmtCheck);
                    $resCheck = mysqli_stmt_get_result($stmtCheck);
                    $slotCapacityCheck = $resCheck ? mysqli_fetch_assoc($resCheck) : null;
                    mysqli_stmt_close($stmtCheck);
                }
                
                if (!$slotCapacityCheck) {
                    $alprError = 'Selected slot not found or invalid.';
                } else {
                    $capacity = (int)($slotCapacityCheck['Capacity'] ?? 1);
                    $occupied = (int)($slotCapacityCheck['OccupiedCount'] ?? 0);
                    if ($occupied >= $capacity) {
                        $alprError = "Selected slot is full ({$occupied}/{$capacity}). Please choose another slot.";
                    } else {
                        if (!$veh) {
                            $owner = 'Unknown';
                            if ($model === '') { $model = 'Unknown'; }
                            // Store plate in uppercase for consistency
                            $stmt = mysqli_prepare($mysqli, "INSERT INTO `Vehicle` (`LicensePlate`, `Owner`, `Model`) VALUES (?,?,?)");
                            if ($stmt) {
                                mysqli_stmt_bind_param($stmt, 'sss', $plate, $owner, $model);
                                mysqli_stmt_execute($stmt);
                                $vehId = (int)mysqli_insert_id($mysqli);
                                mysqli_stmt_close($stmt);
                            } else {
                                $vehId = 0;
                            }
                        } else {
                            $vehId = (int)$veh['VehicleID'];
                        }

                        if (!empty($vehId)) {
                            $now = date('Y-m-d H:i:s');
                            $status = 'Active';
                            $stmt = mysqli_prepare($mysqli, "INSERT INTO `Transaction` (`VehicleID`, `SpaceID`, `EntryTime`, `ExitTime`, `Status`) VALUES (?,?,?,NULL,?)");
                            if ($stmt) {
                                mysqli_stmt_bind_param($stmt, 'iiss', $vehId, $spaceId, $now, $status);
                                mysqli_stmt_execute($stmt);
                                mysqli_stmt_close($stmt);
                                // Log activity
                                $ip = $_SERVER['REMOTE_ADDR'] ?? null;
                                $log = mysqli_prepare($mysqli, "INSERT INTO `ActivityLog` (`UserID`, `ActivityType`, `Description`, `IPAddress`) VALUES (?,?,?,?)");
                                if ($log) {
                                    $uid = (int)($_SESSION['user']['id'] ?? 0);
                                    $atype = 'ENTRY';
                                    $desc = 'Vehicle entry recorded: ' . $plate;
                                    mysqli_stmt_bind_param($log, 'isss', $uid, $atype, $desc, $ip);
                                    mysqli_stmt_execute($log);
                                    mysqli_stmt_close($log);
                                }
                                $notice = 'Park In recorded.';
                            } else {
                                $alprError = 'Failed to record Park In.';
                            }
                        } else {
                            $alprError = 'Failed to ensure vehicle record.';
                        }
                    }
                }
            }
        } elseif ($action === 'park_out') {
            if (!$activeTxn) {
                $alprError = 'No active parking found for this vehicle today.';
            } else {
                $now = date('Y-m-d H:i:s');
                $completed = 'Completed';
                $stmt = mysqli_prepare($mysqli, "UPDATE `Transaction` SET `ExitTime` = ?, `Status` = ? WHERE `TransactionID` = ?");
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'ssi', $now, $completed, $activeTxn['TransactionID']);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                    // Log activity
                    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
                    $log = mysqli_prepare($mysqli, "INSERT INTO `ActivityLog` (`UserID`, `ActivityType`, `Description`, `IPAddress`) VALUES (?,?,?,?)");
                    if ($log) {
                        $uid = (int)($_SESSION['user']['id'] ?? 0);
                        $atype = 'EXIT';
                        $desc = 'Vehicle exit recorded: ' . $plate;
                        mysqli_stmt_bind_param($log, 'isss', $uid, $atype, $desc, $ip);
                        mysqli_stmt_execute($log);
                        mysqli_stmt_close($log);
                    }
                    $notice = 'Park Out recorded.';
                } else {
                    $alprError = 'Failed to record Park Out.';
                }
            }
        } elseif ($action === 'penalty') {
            $amount = isset($_POST['penalty_amount']) ? (float)$_POST['penalty_amount'] : 0.0;
            $reason = isset($_POST['penalty_reason']) ? trim((string)$_POST['penalty_reason']) : '';
            $fineTypeId = isset($_POST['fine_type_id']) ? (int)$_POST['fine_type_id'] : null;
            if (!$activeTxn) {
                $alprError = 'Cannot record penalty without an active transaction today.';
            } elseif ($amount <= 0 || $reason === '' || $fineTypeId === null || $fineTypeId <= 0) {
                $alprError = 'Fine type, penalty amount and reason are required.';
            } else {
                $status = 'Unpaid';
                $dateIssued = date('Y-m-d');
                $stmt = mysqli_prepare($mysqli, "INSERT INTO `Penalty` (`TransactionID`, `FineTypeID`, `Amount`, `Reason`, `DateIssued`, `Status`) VALUES (?,?,?,?,?,?)");
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'iidsss', $activeTxn['TransactionID'], $fineTypeId, $amount, $reason, $dateIssued, $status);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                    // Log activity
                    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
                    $log = mysqli_prepare($mysqli, "INSERT INTO `ActivityLog` (`UserID`, `ActivityType`, `Description`, `IPAddress`) VALUES (?,?,?,?)");
                    if ($log) {
                        $uid = (int)($_SESSION['user']['id'] ?? 0);
                        $atype = 'PENALTY_APPLIED';
                        $desc = 'Penalty applied to ' . $plate . ' (TxnID: ' . (int)$activeTxn['TransactionID'] . ')';
                        mysqli_stmt_bind_param($log, 'isss', $uid, $atype, $desc, $ip);
                        mysqli_stmt_execute($log);
                        mysqli_stmt_close($log);
                    }
                    $notice = 'Penalty recorded.';
                } else {
                    $alprError = 'Failed to record penalty.';
                }
            }
        }
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['alpr_action'])) {
    $apiToken = getenv('PLATEREC_TOKEN') ?: '';
    if ($apiToken === '') {
        $cfgPath = dirname(__DIR__) . '/config/alpr.php';
        if (file_exists($cfgPath)) {
            $cfg = include $cfgPath;
            if (is_array($cfg) && !empty($cfg['token'])) {
                $apiToken = (string)$cfg['token'];
            }
        }
    }
    if ($apiToken === '') {
        $alprError = 'ALPR token not configured. Set PLATEREC_TOKEN environment variable.';
    } else {
        $endpoint = 'https://api.platerecognizer.com/v1/plate-reader/';
        $regions = 'ph';
        $postFields = [ 'regions' => $regions ];

        // Expect a camera snapshot sent as Data URL in hidden input
        if (!empty($_POST['alpr_data_url']) && is_string($_POST['alpr_data_url'])) {
            $dataUrl = (string)$_POST['alpr_data_url'];
            if (preg_match('/^data:(image\/(?:jpeg|png));base64,(.+)$/', $dataUrl, $m)) {
                $mime = $m[1];
                $raw = base64_decode(str_replace(' ', '+', $m[2]), true);
                if ($raw !== false) {
                    $tmpFile = tempnam(sys_get_temp_dir(), 'alpr_');
                    file_put_contents($tmpFile, $raw);
                    $ext = $mime === 'image/png' ? '.png' : '.jpg';
                    $filename = 'snapshot' . $ext;
                    $postFields['upload'] = new CURLFile($tmpFile, $mime, $filename);
                } else {
                    $alprError = 'Invalid camera image data.';
                }
            } else {
                $alprError = 'Invalid camera image format.';
            }
        } else {
            $alprError = 'Please allow camera access and press Scan Plate.';
        }

        if ($alprError === '') {
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $endpoint,
                CURLOPT_HTTPHEADER => [ 'Authorization: Token ' . $apiToken ],
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POSTFIELDS => $postFields,
                CURLOPT_TIMEOUT => 20,
            ]);
            $response = curl_exec($ch);
            if ($response === false) {
                $alprError = 'ALPR request failed: ' . curl_error($ch);
            } else {
                $data = json_decode($response, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    $alprError = 'Invalid ALPR response.';
                } else {
                    $alprPlate = strtoupper($data['results'][0]['plate'] ?? '');
                    if ($alprPlate === '') {
                        $alprError = 'No plate detected.';
                    }
                }
            }
            curl_close($ch);
        }
    }
}

// Helper function to check parking state directly from database
function checkParkingStateFromDB($mysqli, $plate) {
    if (empty($mysqli) || empty($plate)) {
        return 'none';
    }
    $plateUpper = strtoupper(trim($plate));
    $stmt = mysqli_prepare($mysqli, "SELECT 1 FROM `Transaction` t JOIN `Vehicle` v ON v.`VehicleID` = t.`VehicleID` WHERE UPPER(TRIM(v.`LicensePlate`)) = ? AND t.`Status` = 'Active' AND t.`ExitTime` IS NULL AND DATE(t.`EntryTime`) = CURDATE() LIMIT 1");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 's', $plateUpper);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $hasActive = ($res && mysqli_fetch_row($res)) ? true : false;
        mysqli_stmt_close($stmt);
        return $hasActive ? 'active' : 'none';
    }
    return 'none';
}

// Get parking state directly from database for current plate
$parkingState = null;
if (!empty($dbError) === false && $alprPlate !== '') {
    $parkingState = checkParkingStateFromDB($mysqli, $alprPlate);
}

// Load fine types
if (empty($dbError)) {
    $r = mysqli_query($mysqli, "SELECT `FineTypeID`,`Name`,`DefaultAmount` FROM `FineType` WHERE `IsActive`=1 ORDER BY `Name`");
    if ($r) { while ($row = mysqli_fetch_assoc($r)) { $fineTypes[] = $row; } mysqli_free_result($r); }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ticketing | SM Parking</title>
    <script src="../tailwind/tailwindcdn.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            200: '#bfdbfe',
                            300: '#93c5fd',
                            400: '#60a5fa',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            800: '#1e40af',
                            900: '#1e3a8a',
                        }
                    }
                }
            }
        };
    </script>
    <meta name="theme-color" content="#2563eb">
</head>
<body class="min-h-screen bg-gray-100">
    <header class="sticky top-0 z-10 bg-white border-b border-gray-200 shadow-sm">
        <div class="mx-auto max-w-screen-xl px-3 sm:px-6 lg:px-8 h-14 sm:h-16 flex items-center justify-between gap-2 sm:gap-4">
            <div class="flex items-center gap-2 sm:gap-3 min-w-0 flex-1">
                <div class="flex h-8 w-8 sm:h-10 sm:w-10 items-center justify-center rounded-lg bg-blue-600 text-white shadow-sm flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4 sm:h-5 sm:w-5">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 13l2-5.5A2 2 0 0 1 6.824 6h10.352A2 2 0 0 1 19 7.5L21 13m-6 4h-6m-5-4h16M5 17a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm14 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4z" />
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <h1 class="text-sm sm:text-lg font-bold text-gray-900 truncate">SM Parking Ticketing</h1>
                    <p class="hidden sm:block text-xs text-gray-500">License Plate Recognition System</p>
                </div>
            </div>
            <div class="flex items-center gap-2 sm:gap-4 flex-shrink-0">
                <div class="hidden md:flex items-center gap-2 rounded-lg bg-gray-50 px-3 py-2">
                    <div class="h-8 w-8 rounded-full bg-blue-100 flex items-center justify-center">
                        <span class="text-xs font-semibold text-blue-700"><?php echo strtoupper(substr((string)$user['name'], 0, 2)); ?></span>
                    </div>
                    <div class="text-left">
                        <p class="text-xs font-medium text-gray-900"><?php echo htmlspecialchars((string)$user['name'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <p class="text-xs text-gray-500"><?php echo htmlspecialchars((string)$user['role'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                </div>
                <a href="../logout.php" class="inline-flex items-center gap-1 sm:gap-2 rounded-lg border border-gray-300 bg-white px-2 sm:px-4 py-1.5 sm:py-2 text-xs sm:text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-3 w-3 sm:h-4 sm:w-4">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                    <span class="hidden sm:inline">Logout</span>
                </a>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-screen-xl px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
        <?php if (!empty($dbError)): ?>
            <div class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4 text-red-700 shadow-sm">
                <div class="flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-5 w-5">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <?php echo htmlspecialchars($dbError, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            </div>
        <?php endif; ?>
        <?php if (!empty($notice)): ?>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: <?php echo json_encode($notice, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
                        confirmButtonColor: '#2563eb',
                        confirmButtonText: 'OK'
                    });
                });
            </script>
        <?php endif; ?>

        <div class="mb-6">
            <h2 class="text-2xl font-bold text-gray-900">License Plate Scanner</h2>
            <p class="mt-1 text-sm text-gray-600">Use your camera to scan license plates and manage parking operations</p>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <section class="lg:col-span-2">

                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <div class="flex items-center gap-2 mb-5">
                        <div class="h-10 w-10 rounded-lg bg-blue-100 flex items-center justify-center">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-5 w-5 text-blue-600">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">Camera Scanner</h3>
                            <p class="text-xs text-gray-500">Capture and recognize license plates automatically</p>
                        </div>
                    </div>

                    <?php if (!empty($alprError)): ?>
                        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-4 text-red-700">
                            <div class="flex items-center gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-5 w-5">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                </svg>
                                <?php echo htmlspecialchars($alprError, ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($alprPlate)): ?>
                        <div class="mb-4 rounded-lg border border-green-200 bg-green-50 p-4 text-green-700">
                            <div class="flex items-center justify-between gap-4">
                                <div class="flex items-center gap-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-5 w-5">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    <div>
                                        <span class="font-medium">Plate Detected:</span>
                                        <span class="ml-2 font-bold text-lg"><?php echo htmlspecialchars($alprPlate, ENT_QUOTES, 'UTF-8'); ?></span>
                                    </div>
                                </div>
                                <button onclick="openVehicleActionsModal()" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2 transition">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                                    </svg>
                                    Actions
                                </button>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="relative overflow-hidden rounded-xl border-2 border-gray-300 bg-black shadow-lg">
                        <video id="camera" class="w-full h-64 sm:h-80 object-cover" autoplay playsinline></video>
                        <canvas id="snapshot" class="hidden"></canvas>
                        <div class="absolute inset-0 flex items-center justify-center bg-gray-900/50">
                            <div class="text-center text-white">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-12 w-12 mx-auto mb-2 opacity-50">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <p class="text-sm">Camera Feed</p>
                            </div>
                        </div>
                        <button id="scanBtn" class="absolute bottom-0 left-0 right-0 inline-flex items-center justify-center gap-2 bg-blue-600/95 backdrop-blur text-white text-sm sm:text-base font-medium py-3 sm:py-3.5 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2 transition">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-5 w-5">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                            </svg>
                            Scan License Plate
                        </button>
                    </div>
                    <form id="alprForm" class="mt-3" method="post">
                        <input type="hidden" name="alpr_action" value="1">
                        <input type="hidden" id="alprDataUrl" name="alpr_data_url" value="">
                        <p class="text-xs text-gray-500 flex items-center gap-1">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-3 w-3">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            Grant camera access if prompted, then tap "Scan License Plate" to detect the plate number
                        </p>
                    </form>
                </div>
            </section>

            <aside>
                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <div class="flex items-center gap-2 mb-4">
                        <div class="h-8 w-8 rounded-lg bg-gray-100 flex items-center justify-center">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4 text-gray-600">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </div>
                        <h3 class="text-base font-semibold text-gray-900">Quick Info</h3>
                    </div>
                    <div class="space-y-3">
                        <div class="rounded-lg bg-blue-50 p-3 border border-blue-100">
                            <p class="text-xs font-medium text-blue-900 mb-1">License Plate Input</p>
                            <input id="licenseInput" type="text" placeholder="Enter or scan plate" value="<?php echo htmlspecialchars($alprPlate, ENT_QUOTES, 'UTF-8'); ?>"
                                   class="w-full rounded-md border border-blue-200 bg-white px-3 py-2 text-sm placeholder-gray-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20">
                        </div>
                        <div class="rounded-lg bg-gray-50 p-3 border border-gray-200">
                            <p class="text-xs font-medium text-gray-700 mb-2">Manual Entry</p>
                            <p class="text-xs text-gray-600">You can also type the license plate manually in the input field above or wait for automatic detection after scanning.</p>
                        </div>
                    </div>
                </div>
            </aside>
        </div>

        <?php
        // Preload available slots for Park In dropdown - always query directly from database
        // Updated to use Capacity-based logic instead of Status column
        $availableSlots = [];
        $allSlotsInfo = []; // For debugging
        $slotDiagnostics = null; // For diagnostic information
        if (empty($dbError)) {
            // First check if Capacity column exists, if not, show all slots as available (backward compatibility)
            $checkCapacity = mysqli_query($mysqli, "SHOW COLUMNS FROM `ParkingSpace` LIKE 'Capacity'");
            $hasCapacity = ($checkCapacity && mysqli_num_rows($checkCapacity) > 0);
            if ($checkCapacity) mysqli_free_result($checkCapacity);
            
            // Auto-fix: If Capacity column exists, ensure all slots have Capacity >= 1
            if ($hasCapacity) {
                $fixCapacity = mysqli_query($mysqli, "UPDATE `ParkingSpace` SET `Capacity` = 1 WHERE `Capacity` IS NULL OR `Capacity` <= 0");
                // Don't treat this as an error if it fails - just continue
            }
            
            // Check total slots first for debugging
            $checkTotal = mysqli_query($mysqli, "SELECT COUNT(*) AS total FROM `ParkingSpace`");
            $totalSlotsCount = 0;
            if ($checkTotal && $row = mysqli_fetch_assoc($checkTotal)) {
                $totalSlotsCount = (int)$row['total'];
            }
            if ($checkTotal) mysqli_free_result($checkTotal);
            
            if ($totalSlotsCount === 0) {
                if (empty($dbError)) {
                    $dbError = 'No parking slots configured. Please contact admin to add slots in Admin → Slots.';
                }
            } else {
                // Query all slots with their capacity and occupancy info
                                 if ($hasCapacity) {
                     // Get ALL slots with capacity info for debugging
                     // Only count active transactions from today (or all active if we want to be more strict)
                     // Force fresh query by using a subquery that explicitly checks for active transactions
                     $debugQ = "SELECT ps.`SpaceID`, pf.`FloorNumber`, pz.`Name` AS ZoneName, 
                               ps.`Capacity` AS RawCapacity,
                               COALESCE(ps.`Capacity`, 1) AS Capacity,
                               COALESCE(active_count.VehicleCount, 0) AS OccupiedVehicles,
                               (COALESCE(ps.`Capacity`, 1) - COALESCE(active_count.VehicleCount, 0)) AS AvailableCapacity
                               FROM `ParkingSpace` ps
                               JOIN `ParkingFloor` pf ON pf.`FloorID` = ps.`FloorID`
                               JOIN `ParkingZone` pz ON pz.`ZoneID` = ps.`ZoneID`
                               LEFT JOIN (
                                   SELECT `SpaceID`, COUNT(*) AS VehicleCount
                                   FROM `Transaction`
                                   WHERE `Status` = 'Active' 
                                     AND (`ExitTime` IS NULL OR `ExitTime` = '')
                                   GROUP BY `SpaceID`
                               ) active_count ON ps.`SpaceID` = active_count.`SpaceID`
                               ORDER BY pf.`FloorNumber`, pz.`Name`, ps.`SpaceID`";
                    
                    $debugR = mysqli_query($mysqli, $debugQ);
                    if ($debugR) {
                        while ($row = mysqli_fetch_assoc($debugR)) {
                            $allSlotsInfo[] = $row;
                            // Only add to available slots if it has available capacity
                            $capacity = (int)($row['Capacity'] ?? 1);
                            $occupied = (int)($row['OccupiedVehicles'] ?? 0);
                            if ($capacity > $occupied) {
                                $availableSlots[] = $row;
                            }
                        }
                        mysqli_free_result($debugR);
                    } else {
                        $errorMsg = 'Failed to load slots: ' . mysqli_error($mysqli);
                        if (empty($dbError)) {
                            $dbError = $errorMsg;
                        } else {
                            $dbError .= ' | ' . $errorMsg;
                        }
                    }
                } else {
                    // Fallback: if Capacity column doesn't exist, show all slots
                    $q = "SELECT ps.`SpaceID`, pf.`FloorNumber`, pz.`Name` AS ZoneName, 1 AS Capacity, 0 AS OccupiedVehicles
                          FROM `ParkingSpace` ps
                          JOIN `ParkingFloor` pf ON pf.`FloorID` = ps.`FloorID`
                          JOIN `ParkingZone` pz ON pz.`ZoneID` = ps.`ZoneID`
                          ORDER BY pf.`FloorNumber`, pz.`Name`, ps.`SpaceID`";
                    
                    $r = mysqli_query($mysqli, $q);
                    if ($r) {
                        while ($row = mysqli_fetch_assoc($r)) {
                            $availableSlots[] = $row;
                            $allSlotsInfo[] = $row;
                        }
                        mysqli_free_result($r);
                    } else {
                        $errorMsg = 'Failed to load slots: ' . mysqli_error($mysqli);
                        if (empty($dbError)) {
                            $dbError = $errorMsg;
                        } else {
                            $dbError .= ' | ' . $errorMsg;
                        }
                    }
                }
                
                                 // Debug output - if no available slots but slots exist, show helpful message
                 // Always check for active transactions to provide accurate diagnostics
                 // Count ALL active transactions (not just today's) since they all count against capacity
                 $checkActiveTxns = mysqli_query($mysqli, "SELECT COUNT(*) AS count FROM `Transaction` WHERE `Status` = 'Active' AND (`ExitTime` IS NULL OR `ExitTime` = '')");
                 $activeTxnsCount = 0;
                 if ($checkActiveTxns && $row = mysqli_fetch_assoc($checkActiveTxns)) {
                     $activeTxnsCount = (int)$row['count'];
                 }
                 if ($checkActiveTxns) mysqli_free_result($checkActiveTxns);
                 
                 // Also check for any stale transactions from previous days (should be auto-cleared but check anyway)
                 $checkStaleTxns = mysqli_query($mysqli, "SELECT COUNT(*) AS count FROM `Transaction` WHERE `Status` = 'Active' AND (`ExitTime` IS NULL OR `ExitTime` = '') AND DATE(`EntryTime`) < CURDATE()");
                 $staleTxnsCount = 0;
                 if ($checkStaleTxns && $row = mysqli_fetch_assoc($checkStaleTxns)) {
                     $staleTxnsCount = (int)$row['count'];
                 }
                 if ($checkStaleTxns) mysqli_free_result($checkStaleTxns);
                 
                 // If we just cleared transactions, show verification info
                 if (isset($_GET['verified']) && (int)$_GET['verified'] === 0 && $activeTxnsCount > 0) {
                     // This means transactions were cleared but query still shows active - might be a caching issue
                     // Force a fresh query by adding a small delay
                 }
                 
                 // Store this info for display in UI
                 $slotDiagnostics = [
                     'totalSlots' => $totalSlotsCount,
                     'activeTransactions' => $activeTxnsCount,
                     'staleTransactions' => $staleTxnsCount,
                     'allSlotsInfo' => $allSlotsInfo,
                     'availableSlotsCount' => count($availableSlots)
                 ];
                 
                 // If we just cleared transactions, show a helpful message even if slots are now available
                 $justCleared = isset($_GET['cleared']) && (int)$_GET['cleared'] > 0;
            }
        }
        ?>

        <!-- Vehicle Actions Modal -->
        <?php if ($alprPlate !== '' && empty($dbError)): 
            // Always check parking state directly from database when rendering modal
            $currentParkingState = checkParkingStateFromDB($mysqli, $alprPlate);
        ?>
        <div id="vehicleActionsModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 p-4 overflow-y-auto">
            <div class="bg-white rounded-xl shadow-xl max-w-2xl w-full my-8">
                <div class="flex items-center justify-between p-6 border-b border-gray-200">
                    <div class="flex items-center gap-3">
                        <div class="h-10 w-10 rounded-lg bg-green-100 flex items-center justify-center">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-5 w-5 text-green-600">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 13l2-5.5A2 2 0 0 1 6.824 6h10.352A2 2 0 0 1 19 7.5L21 13m-6 4h-6m-5-4h16M5 17a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm14 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4z"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">Vehicle Actions</h3>
                            <p class="text-xs text-gray-500">License Plate: <span class="font-semibold text-gray-900"><?php echo htmlspecialchars($alprPlate, ENT_QUOTES, 'UTF-8'); ?></span></p>
                        </div>
                    </div>
                    <button onclick="closeVehicleActionsModal()" class="text-gray-400 hover:text-gray-600 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-5 w-5">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
                <div class="p-6">
                <?php if ($currentParkingState === 'none'): ?>
                    <div class="rounded-lg border border-blue-200 bg-blue-50 p-4 mb-4">
                        <div class="flex items-center gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-5 w-5 text-blue-600">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <p class="text-sm font-medium text-blue-900">Vehicle is not currently parked. You can park it in now.</p>
                        </div>
                    </div>
                    <form class="grid grid-cols-1 sm:grid-cols-3 gap-4" method="post">
                        <input type="hidden" name="action" value="park_in">
                        <input type="hidden" name="plate" value="<?php echo htmlspecialchars($alprPlate, ENT_QUOTES, 'UTF-8'); ?>">
                        <div>
                                                         <label class="block text-sm font-medium text-gray-700 mb-2">
                                 <span class="flex items-center gap-1">
                                     <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                                         <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                     </svg>
                                     Select Slot <span class="text-red-500">*</span>
                                 </span>
                             </label>
                             <select name="slot_id" required class="block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 transition">
                                 <option value=""><?php echo empty($allSlotsInfo) ? 'No slots configured' : '-- Select a parking slot --'; ?></option>
                                 <?php if (!empty($allSlotsInfo)): ?>
                                     <?php foreach ($allSlotsInfo as $s): ?>
                                         <?php 
                                         $capacity = isset($s['Capacity']) ? (int)$s['Capacity'] : 1;
                                         $occupied = isset($s['OccupiedVehicles']) ? (int)$s['OccupiedVehicles'] : 0;
                                         $available = $capacity - $occupied;
                                         $isAvailable = $available > 0;
                                         $slotDisplay = 'Floor ' . (int)$s['FloorNumber'] . ' · ' . htmlspecialchars($s['ZoneName'], ENT_QUOTES, 'UTF-8') . ' · Slot ' . (int)$s['SpaceID'] . ' (' . $occupied . '/' . $capacity . ' occupied)';
                                         ?>
                                         <option value="<?php echo (int)$s['SpaceID']; ?>" <?php echo $isAvailable ? '' : 'disabled'; ?>>
                                             <?php echo $slotDisplay; ?><?php echo $isAvailable ? ' ✓ Available' : ' ✗ Full'; ?>
                                         </option>
                                     <?php endforeach; ?>
                                 <?php endif; ?>
                             </select>
                                <?php if (empty($availableSlots) && !empty($allSlotsInfo)): ?>
                                    <div class="mt-2 space-y-2 p-3 rounded-lg bg-yellow-50 border border-yellow-200">
                                        <p class="text-xs text-red-600 font-medium flex items-start gap-2">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4 mt-0.5 flex-shrink-0">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                            </svg>
                                            <span>
                                                <strong>All <?php echo count($allSlotsInfo); ?> parking slot(s) are currently full.</strong>
                                                    <?php if (isset($slotDiagnostics)): ?>
                                                        <br>
                                                        <?php if ($slotDiagnostics['activeTransactions'] > 0): ?>
                                                            <span class="text-yellow-800">• <?php echo $slotDiagnostics['activeTransactions']; ?> active transaction(s) from today</span><br>
                                                        <?php endif; ?>
                                                        <?php if (isset($slotDiagnostics['staleTransactions']) && $slotDiagnostics['staleTransactions'] > 0): ?>
                                                            <span class="text-orange-800">• <?php echo $slotDiagnostics['staleTransactions']; ?> stale transaction(s) from previous days (should be auto-cleared)</span><br>
                                                        <?php endif; ?>
                                                        <?php if (($slotDiagnostics['activeTransactions'] ?? 0) > 0 || (isset($slotDiagnostics['staleTransactions']) && $slotDiagnostics['staleTransactions'] > 0)): ?>
                                                            <span class="text-gray-600 mt-1 block">Click below to clear all active transactions and free up slots.</span>
                                                        <?php endif; ?>
                                                    <?php endif; ?>
                                            </span>
                                        </p>
                                        <?php if (isset($slotDiagnostics) && (($slotDiagnostics['activeTransactions'] ?? 0) > 0 || (isset($slotDiagnostics['staleTransactions']) && $slotDiagnostics['staleTransactions'] > 0))): ?>
                                            <div class="mt-2 flex flex-col sm:flex-row gap-2">
                                                <form method="post" class="flex-1">
                                                    <input type="hidden" name="action" value="clear_active_transactions">
                                                    <input type="hidden" name="plate" value="<?php echo htmlspecialchars($alprPlate, ENT_QUOTES, 'UTF-8'); ?>">
                                                    <button type="submit" onclick="return confirm('This will mark ALL active transactions (including today\'s and previous days\') as completed. This will free up all slots. Are you sure?')" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-lg bg-orange-600 hover:bg-orange-700 px-4 py-2 text-xs font-medium text-white transition focus:outline-none focus:ring-2 focus:ring-orange-600 focus:ring-offset-2">
                                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                                        </svg>
                                                        Clear All (Mark as Completed)
                                                    </button>
                                                </form>
                                                <form method="post" class="flex-1">
                                                    <input type="hidden" name="action" value="delete_active_transactions">
                                                    <input type="hidden" name="plate" value="<?php echo htmlspecialchars($alprPlate, ENT_QUOTES, 'UTF-8'); ?>">
                                                    <button type="submit" onclick="return confirm('⚠️ WARNING: This will PERMANENTLY DELETE all active transactions and related penalties. This action cannot be undone! Are you absolutely sure?')" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-lg bg-red-600 hover:bg-red-700 px-4 py-2 text-xs font-medium text-white transition focus:outline-none focus:ring-2 focus:ring-red-600 focus:ring-offset-2">
                                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                        </svg>
                                                        Delete All (Permanent)
                                                    </button>
                                                </form>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php elseif (!empty($availableSlots) && isset($justCleared) && $justCleared): ?>
                                    <div class="mt-2 p-3 rounded-lg bg-green-50 border border-green-200">
                                        <p class="text-xs text-green-700 font-medium flex items-center gap-2">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                            <span>Slots are now available! Please select a slot from the dropdown above.</span>
                                        </p>
                                    </div>
                                <?php endif; ?>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <span class="flex items-center gap-1">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 13l2-5.5A2 2 0 0 1 6.824 6h10.352A2 2 0 0 1 19 7.5L21 13m-6 4h-6m-5-4h16M5 17a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm14 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4z"/>
                                    </svg>
                                    Vehicle Model (optional)
                                </span>
                            </label>
                            <input type="text" name="vehicle_model" class="block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 transition" placeholder="e.g., Toyota Vios">
                        </div>
                        <div class="sm:col-span-3">
                            <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-6 py-2.5 text-sm font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2 transition">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                                Park Vehicle In
                            </button>
                        </div>
                    </form>
                    <div class="mt-6 border-t border-gray-200 pt-6">
                        <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                            <h4 class="text-sm font-semibold text-gray-900 mb-2 flex items-center gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                </svg>
                                Encode Penalty
                            </h4>
                            <p class="text-sm text-gray-600">Penalty requires an active transaction. Park the vehicle in first to record a penalty.</p>
                        </div>
                    </div>
                <?php elseif ($currentParkingState === 'active'): ?>
                    <div class="rounded-lg border border-green-200 bg-green-50 p-4 mb-4">
                        <div class="flex items-center gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-5 w-5 text-green-600">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <p class="text-sm font-medium text-green-900">Vehicle is currently parked. You can park it out or record a penalty.</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-6">
                        <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                            <div class="flex items-center justify-between gap-4">
                                <div>
                                    <h4 class="text-sm font-semibold text-gray-900 mb-1 flex items-center gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                        </svg>
                                        Park Out Vehicle
                                    </h4>
                                    <p class="text-xs text-gray-600">Mark the current parking session as completed</p>
                                </div>
                                <form method="post" class="inline-flex">
                                    <input type="hidden" name="action" value="park_out">
                                    <input type="hidden" name="plate" value="<?php echo htmlspecialchars($alprPlate, ENT_QUOTES, 'UTF-8'); ?>">
                                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-gray-700 px-4 py-2 text-sm font-medium text-white hover:bg-gray-800 focus:outline-none focus:ring-2 focus:ring-gray-600 focus:ring-offset-2 transition">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                        </svg>
                                        Park Out
                                    </button>
                                </form>
                            </div>
                        </div>

                        <div class="rounded-lg border border-red-200 bg-red-50 p-4">
                            <h4 class="text-sm font-semibold text-red-900 mb-4 flex items-center gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                </svg>
                                Record Penalty
                            </h4>
                            <form method="post" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <input type="hidden" name="action" value="penalty">
                                <input type="hidden" name="plate" value="<?php echo htmlspecialchars($alprPlate, ENT_QUOTES, 'UTF-8'); ?>">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        <span class="flex items-center gap-1">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                            </svg>
                                            Fine Type <span class="text-red-500">*</span>
                                        </span>
                                    </label>
                                    <select id="fineTypeSelect" name="fine_type_id" required class="block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-red-600 focus:ring-2 focus:ring-red-600/20 transition">
                                        <option value="" data-amount="">Select a fine type</option>
                                        <?php foreach ($fineTypes as $ft): ?>
                                            <option value="<?php echo (int)$ft['FineTypeID']; ?>" data-amount="<?php echo htmlspecialchars((string)$ft['DefaultAmount'], ENT_QUOTES, 'UTF-8'); ?>" data-name="<?php echo htmlspecialchars($ft['Name'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($ft['Name'], ENT_QUOTES, 'UTF-8'); ?> (₱<?php echo number_format((float)$ft['DefaultAmount'], 2); ?>)</option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        <span class="flex items-center gap-1">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                            Amount <span class="text-red-500">*</span>
                                        </span>
                                    </label>
                                    <input id="penaltyAmount" type="number" step="0.01" min="0.01" name="penalty_amount" required class="block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-red-600 focus:ring-2 focus:ring-red-600/20 transition" placeholder="e.g., 500.00">
                                </div>
                                <div class="sm:col-span-3">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        <span class="flex items-center gap-1">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                            </svg>
                                            Reason <span class="text-red-500">*</span>
                                        </span>
                                    </label>
                                    <input id="penaltyReason" type="text" name="penalty_reason" required class="block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-red-600 focus:ring-2 focus:ring-red-600/20 transition" placeholder="Invalid Parking Position">
                                </div>
                                <div class="sm:col-span-3">
                                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-red-600 px-6 py-2.5 text-sm font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-600 focus:ring-offset-2 transition">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-4 w-4">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                        </svg>
                                        Record Penalty
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </main>
    <script>
        function openVehicleActionsModal() {
            var modal = document.getElementById('vehicleActionsModal');
            if (modal) {
                modal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            }
        }

        function closeVehicleActionsModal() {
            var modal = document.getElementById('vehicleActionsModal');
            if (modal) {
                modal.classList.add('hidden');
                document.body.style.overflow = '';
            }
        }

        // Close modal on outside click
        document.getElementById('vehicleActionsModal')?.addEventListener('click', function(e) {
            if (e.target === this) {
                closeVehicleActionsModal();
            }
        });

        // Auto-open modal when plate is detected
        (function(){
            var input = document.getElementById('licenseInput');
            var detected = <?php echo json_encode($alprPlate, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
            var justCleared = <?php echo isset($_GET['cleared']) && (int)$_GET['cleared'] > 0 ? 'true' : 'false'; ?>;
            if (input && detected) {
                input.value = String(detected).toUpperCase();
                input.focus();
                input.classList.add('ring-2','ring-green-400');
                setTimeout(function(){ input.classList.remove('ring-2','ring-green-400'); }, 1200);
                // Auto-open modal after a short delay
                setTimeout(function() {
                    openVehicleActionsModal();
                    // If we just cleared transactions, force a page refresh to ensure fresh data
                    if (justCleared) {
                        // Wait a moment for the modal to open, then check if slots are available
                        setTimeout(function() {
                            var slotSelect = document.querySelector('select[name="slot_id"]');
                            if (slotSelect && slotSelect.options.length <= 1) {
                                // No slots available, force a hard refresh
                                console.log('No slots available after clearing, forcing refresh...');
                                window.location.reload(true);
                            }
                        }, 1000);
                    }
                }, 500);
            }
        })();
    </script>
    <script>
        (function(){
            // Fine type autofill
            var fineSelect = document.getElementById('fineTypeSelect');
            var amountInput = document.getElementById('penaltyAmount');
            var reasonInput = document.getElementById('penaltyReason');
            if (fineSelect && amountInput && reasonInput) {
                fineSelect.addEventListener('change', function(){
                    var opt = fineSelect.options[fineSelect.selectedIndex];
                    var amt = opt.getAttribute('data-amount');
                    var name = opt.getAttribute('data-name');
                    if (amt) { amountInput.value = parseFloat(amt).toFixed(2); }
                    if (name) { reasonInput.value = name; }
                });
            }
            var video = document.getElementById('camera');
            var canvas = document.getElementById('snapshot');
            var scanBtn = document.getElementById('scanBtn');
            var dataInput = document.getElementById('alprDataUrl');

            if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia && video) {
                navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }})
                    .then(function(stream){ video.srcObject = stream; })
                    .catch(function(){ /* ignore; UI will just not enable capture */ });
            }

            if (scanBtn && video && canvas && dataInput) {
                scanBtn.addEventListener('click', function(e){
                    e.preventDefault();
                    var width = video.videoWidth || 1280;
                    var height = video.videoHeight || 720;
                    canvas.width = width;
                    canvas.height = height;
                    var ctx = canvas.getContext('2d');
                    ctx.drawImage(video, 0, 0, width, height);
                    var dataUrl = canvas.toDataURL('image/jpeg', 0.92);
                    dataInput.value = dataUrl;
                    var form = document.getElementById('alprForm');
                    if (form) form.submit();
                });
            }
        })();
    </script>
</body>
</html>


