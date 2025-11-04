<?php
/**
 * User Check Script
 * This script helps verify if users exist in the database
 * Access via: http://localhost/sm_parking/check_users.php
 */

// DB connection
$dbHost = getenv('DB_HOST') ?: '127.0.0.1';
$dbPort = (int)(getenv('DB_PORT') ?: '3306');
$dbName = getenv('DB_NAME') ?: 'sm_parking_db';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') ?: '';

$mysqli = mysqli_init();
@mysqli_real_connect($mysqli, $dbHost, $dbUser, $dbPass, $dbName, $dbPort);
if (mysqli_connect_errno()) {
    die('Database connection failed: ' . mysqli_connect_error());
}
mysqli_set_charset($mysqli, 'utf8mb4');

// Check if User table exists
$tables = [];
$result = mysqli_query($mysqli, "SHOW TABLES LIKE 'User'");
if ($result && mysqli_num_rows($result) > 0) {
    echo "<h2>✓ User table exists</h2>";
} else {
    echo "<h2 style='color:red;'>✗ User table does NOT exist</h2>";
    echo "<p>Please import the database schema first.</p>";
    exit;
}

// Get all users
$users = [];
$result = mysqli_query($mysqli, "SELECT UserID, Name, Role, ContactInfo FROM `User` ORDER BY Role, Name");
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $users[] = $row;
    }
}

echo "<h2>Users in Database (" . count($users) . " total)</h2>";

if (empty($users)) {
    echo "<p style='color:red; font-weight:bold;'>⚠️ No users found in database!</p>";
    echo "<p>You need to import the sample data:</p>";
    echo "<ol>";
    echo "<li>Open phpMyAdmin: <a href='http://localhost/phpmyadmin'>http://localhost/phpmyadmin</a></li>";
    echo "<li>Select 'sm_parking_db' database</li>";
    echo "<li>Click 'Import' tab</li>";
    echo "<li>Choose file: <code>database/sample_data.sql</code></li>";
    echo "<li>Click 'Go'</li>";
    echo "</ol>";
} else {
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background: #f0f0f0;'>";
    echo "<th>User ID</th><th>Name</th><th>Role</th><th>Contact Info</th><th>Login Username</th>";
    echo "</tr>";
    
    foreach ($users as $u) {
        $name = htmlspecialchars($u['Name'], ENT_QUOTES, 'UTF-8');
        $contact = htmlspecialchars($u['ContactInfo'], ENT_QUOTES, 'UTF-8');
        $role = htmlspecialchars($u['Role'], ENT_QUOTES, 'UTF-8');
        
        echo "<tr>";
        echo "<td>{$u['UserID']}</td>";
        echo "<td><strong>{$name}</strong></td>";
        echo "<td>{$role}</td>";
        echo "<td>{$contact}</td>";
        echo "<td><code>{$name}</code> OR <code>{$contact}</code></td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h3>Login Credentials:</h3>";
    echo "<ul>";
    echo "<li><strong>Username:</strong> Any name or contact info from above</li>";
    echo "<li><strong>Password:</strong> <code>1234</code></li>";
    echo "</ul>";
    
    echo "<h3>Example Login:</h3>";
    if (!empty($users)) {
        $firstUser = $users[0];
        echo "<p><strong>Username:</strong> " . htmlspecialchars($firstUser['Name'], ENT_QUOTES, 'UTF-8') . "</p>";
        echo "<p><strong>Password:</strong> 1234</p>";
    }
}

mysqli_close($mysqli);
?>

