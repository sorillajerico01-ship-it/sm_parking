<?php
declare(strict_types=1);

// Quick script to seed an Attendant user
// Run this file directly via browser: http://localhost/sm_parking/seed_attendant_user.php

$debug = true;
$dbHost = getenv('DB_HOST') ?: '127.0.0.1';
$dbPort = (int)(getenv('DB_PORT') ?: '3306');
$dbName = getenv('DB_NAME') ?: 'sm_parking_db';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') ?: '';

$mysqli = mysqli_init();
mysqli_real_connect($mysqli, $dbHost, $dbUser, $dbPass, $dbName, $dbPort);

if (mysqli_connect_errno()) {
    die('Database connection failed: ' . mysqli_connect_error());
}

mysqli_set_charset($mysqli, 'utf8mb4');

// Check if user already exists
$checkName = "John Doe";
$checkContact = "09171234567";
$checkStmt = mysqli_prepare($mysqli, "SELECT UserID, Name, Role, ContactInfo FROM User WHERE (LOWER(TRIM(Name)) = ? OR LOWER(TRIM(ContactInfo)) = ?) AND Role = 'Attendant' LIMIT 1");
if ($checkStmt) {
    $nameLower = strtolower(trim($checkName));
    $contactLower = strtolower(trim($checkContact));
    mysqli_stmt_bind_param($checkStmt, 'ss', $nameLower, $contactLower);
    mysqli_stmt_execute($checkStmt);
    $result = mysqli_stmt_get_result($checkStmt);
    $existing = mysqli_fetch_assoc($result);
    mysqli_stmt_close($checkStmt);
    
    if ($existing) {
        echo "<h2>User Already Exists</h2>";
        echo "<p><strong>User ID:</strong> " . htmlspecialchars((string)$existing['UserID']) . "</p>";
        echo "<p><strong>Name:</strong> " . htmlspecialchars($existing['Name']) . "</p>";
        echo "<p><strong>Role:</strong> " . htmlspecialchars($existing['Role']) . "</p>";
        echo "<p><strong>Contact Info:</strong> " . htmlspecialchars($existing['ContactInfo']) . "</p>";
        echo "<hr>";
        echo "<h3>Login Credentials:</h3>";
        echo "<p><strong>Username:</strong> " . htmlspecialchars($existing['Name']) . " <strong>OR</strong> " . htmlspecialchars($existing['ContactInfo']) . "</p>";
        echo "<p><strong>Password:</strong> 1234</p>";
        echo "<p><a href='index.php'>Go to Login Page</a></p>";
        mysqli_close($mysqli);
        exit;
    }
}

// Insert new user
$insertStmt = mysqli_prepare($mysqli, "INSERT INTO User (Name, Role, ContactInfo, CreatedAt) VALUES (?, 'Attendant', ?, NOW())");
if ($insertStmt) {
    mysqli_stmt_bind_param($insertStmt, 'ss', $checkName, $checkContact);
    if (mysqli_stmt_execute($insertStmt)) {
        $userId = mysqli_insert_id($mysqli);
        echo "<h2 style='color: green;'>✓ Attendant User Created Successfully!</h2>";
        echo "<p><strong>User ID:</strong> " . htmlspecialchars((string)$userId) . "</p>";
        echo "<p><strong>Name:</strong> " . htmlspecialchars($checkName) . "</p>";
        echo "<p><strong>Role:</strong> Attendant</p>";
        echo "<p><strong>Contact Info:</strong> " . htmlspecialchars($checkContact) . "</p>";
        echo "<hr>";
        echo "<h3>Login Credentials:</h3>";
        echo "<p><strong>Username:</strong> <code>" . htmlspecialchars($checkName) . "</code> <strong>OR</strong> <code>" . htmlspecialchars($checkContact) . "</code></p>";
        echo "<p><strong>Password:</strong> <code>1234</code></p>";
        echo "<hr>";
        echo "<p><a href='index.php' style='display: inline-block; padding: 10px 20px; background: #2563eb; color: white; text-decoration: none; border-radius: 5px;'>Go to Login Page</a></p>";
    } else {
        echo "<h2 style='color: red;'>✗ Failed to create user</h2>";
        echo "<p>Error: " . mysqli_error($mysqli) . "</p>";
    }
    mysqli_stmt_close($insertStmt);
} else {
    echo "<h2 style='color: red;'>✗ Failed to prepare statement</h2>";
    echo "<p>Error: " . mysqli_error($mysqli) . "</p>";
}

// List all Attendant users
echo "<hr><h3>All Attendant Users:</h3>";
$listQuery = "SELECT UserID, Name, Role, ContactInfo, CreatedAt FROM User WHERE Role = 'Attendant' ORDER BY UserID DESC";
$result = mysqli_query($mysqli, $listQuery);
if ($result) {
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>User ID</th><th>Name</th><th>Role</th><th>Contact Info</th><th>Created At</th></tr>";
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars((string)$row['UserID']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Role']) . "</td>";
        echo "<td>" . htmlspecialchars($row['ContactInfo']) . "</td>";
        echo "<td>" . htmlspecialchars($row['CreatedAt']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    mysqli_free_result($result);
}

mysqli_close($mysqli);
?>

