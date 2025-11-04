<?php
declare(strict_types=1);

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Optional debug toggle via env
$debug = getenv('APP_DEBUG') === 'true';

// DB connection settings (no PDO)
$dbHost = getenv('DB_HOST') ?: '127.0.0.1';
$dbPort = (int)(getenv('DB_PORT') ?: '3306');
$dbName = getenv('DB_NAME') ?: 'sm_parking_db';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') ?: '';

$mysqli = mysqli_init();
mysqli_real_connect($mysqli, $dbHost, $dbUser, $dbPass, $dbName, $dbPort);
if (mysqli_connect_errno()) {
    $_SESSION['login_error'] = $debug ? ('DB connection failed: ' . mysqli_connect_error()) : 'Login service unavailable. Please try again.';
    header('Location: index.php');
    exit;
}
mysqli_set_charset($mysqli, 'utf8mb4');

$username = isset($_POST['username']) ? trim((string)$_POST['username']) : '';
$password = isset($_POST['password']) ? trim((string)$_POST['password']) : '';
$remember = isset($_POST['remember']);

// Validate input
if (empty($username) || empty($password)) {
    $_SESSION['login_error'] = 'Please enter both username and password.';
    header('Location: index.php');
    exit;
}

// Temporary PIN until password column exists; can be overridden via env
$guardPin = getenv('GUARD_DEFAULT_PIN') ?: '1234';

// Look up user by Name or ContactInfo; allow Admin/Manager/Attendant/Guard
// Case-insensitive search for better usability
$usernameClean = trim($username);
$usernameLower = strtolower($usernameClean);

// Use TRIM and LOWER for flexible matching (handles spaces and case)
$sql = "SELECT `UserID`, `Name`, `Role`, `ContactInfo` FROM `User` WHERE `Role` IN ('Admin','Manager','Attendant','Guard') AND (LOWER(TRIM(`Name`)) = ? OR LOWER(TRIM(`ContactInfo`)) = ?) LIMIT 1";
$stmt = mysqli_prepare($mysqli, $sql);
if (!$stmt) {
    $_SESSION['login_error'] = $debug ? ('Query prepare failed: ' . mysqli_error($mysqli)) : 'Login service unavailable. Please try again.';
    header('Location: index.php');
    exit;
}
mysqli_stmt_bind_param($stmt, 'ss', $usernameLower, $usernameLower);
mysqli_stmt_execute($stmt);

// Use bind_result for better compatibility (works without mysqlnd)
$user = null;
$userID = null;
$name = null;
$role = null;
$contactInfo = null;
mysqli_stmt_bind_result($stmt, $userID, $name, $role, $contactInfo);
if (mysqli_stmt_fetch($stmt)) {
    $user = [
        'UserID' => $userID,
        'Name' => $name,
        'Role' => $role,
        'ContactInfo' => $contactInfo
    ];
}
mysqli_stmt_close($stmt);

// Check if user exists and password matches
// Ensure both are strings for hash_equals
$guardPinStr = (string)$guardPin;
$passwordStr = (string)$password;
if ($user && hash_equals($guardPinStr, $passwordStr)) {
    $_SESSION['user'] = [
        'id' => (int)$user['UserID'],
        'name' => (string)$user['Name'],
        'username' => $username,
        'role' => (string)$user['Role'],
        'logged_in_at' => time(),
    ];

    if ($remember) {
        $_SESSION['remember'] = true;
    }

    // Insert activity log (best-effort)
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $logSql = "INSERT INTO `ActivityLog` (`UserID`, `ActivityType`, `Description`, `IPAddress`) VALUES (?,?,?,?)";
    $logStmt = mysqli_prepare($mysqli, $logSql);
    if ($logStmt) {
        $activity = 'LOGIN';
        $role = (string)$user['Role'];
        $desc = ucfirst(strtolower($role)) . ' logged into system';
        mysqli_stmt_bind_param($logStmt, 'isss', $_SESSION['user']['id'], $activity, $desc, $ip);
        mysqli_stmt_execute($logStmt);
        mysqli_stmt_close($logStmt);
    }

    mysqli_close($mysqli);
    
    // Redirect based on role
    if ($role === 'Admin' || $role === 'Manager') {
        header('Location: admin/index.php');
    } elseif ($role === 'Attendant') {
        header('Location: attendant/index.php');
    } else {
        header('Location: guard/ticketing.php');
    }
    exit;
}

mysqli_close($mysqli);

// Provide more helpful error message
if (!$user) {
    $_SESSION['login_error'] = 'Username not found. Please check your username and try again.';
} else {
    $_SESSION['login_error'] = 'Invalid password. The default password is: 1234';
}
header('Location: index.php');
exit;
