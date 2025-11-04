<?php
declare(strict_types=1);

session_start();

if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'] ?? '', ['Admin','Manager'], true)) {
    header('Location: ../index.php');
    exit;
}

$user = $_SESSION['user'];

$debug = getenv('APP_DEBUG') === 'true';
$dbHost = getenv('DB_HOST') ?: '127.0.0.1';
$dbPort = (int)(getenv('DB_PORT') ?: '3306');
$dbName = getenv('DB_NAME') ?: 'sm_parking_db';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') ?: '';

if (function_exists('mysqli_report')) { @mysqli_report(MYSQLI_REPORT_OFF); }

$mysqli = mysqli_init();
@mysqli_real_connect($mysqli, $dbHost, $dbUser, $dbPass, $dbName, $dbPort);
if (mysqli_connect_errno()) {
    $dbError = $debug ? ('DB connection failed: ' . mysqli_connect_error()) : 'Database connection error.';
} else {
    mysqli_set_charset($mysqli, 'utf8mb4');
}

// Run automatic database migration
if (empty($dbError) && file_exists(__DIR__ . '/_migration_runner.php')) {
    require __DIR__ . '/_migration_runner.php';
}

$notice = $notice ?? '';
$error = $error ?? '';


