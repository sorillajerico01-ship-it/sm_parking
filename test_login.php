<?php
/**
 * Login Test Script
 * Tests if users can be found in the database
 * Access via: http://localhost/sm_parking/test_login.php
 */

// DB connection
$dbHost = getenv('DB_HOST') ?: '127.0.0.1';
$dbPort = (int)(getenv('DB_PORT') ?: '3306');
$dbName = getenv('DB_NAME') ?: 'sm_parking_db';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') ?: '';

echo "<h1>Login Test</h1>";

$mysqli = mysqli_init();
@mysqli_real_connect($mysqli, $dbHost, $dbUser, $dbPass, $dbName, $dbPort);
if (mysqli_connect_errno()) {
    die('<p style="color:red;">Database connection failed: ' . mysqli_connect_error() . '</p>');
}
mysqli_set_charset($mysqli, 'utf8mb4');
echo "<p style='color:green;'>✓ Database connected successfully</p>";

// Test 1: Check if User table exists
$result = mysqli_query($mysqli, "SHOW TABLES LIKE 'User'");
if ($result && mysqli_num_rows($result) > 0) {
    echo "<p style='color:green;'>✓ User table exists</p>";
} else {
    die("<p style='color:red;'>✗ User table does NOT exist. Please import schema.sql first.</p>");
}

// Test 2: Count users
$result = mysqli_query($mysqli, "SELECT COUNT(*) AS cnt FROM `User`");
$row = mysqli_fetch_assoc($result);
$userCount = (int)$row['cnt'];
echo "<p>Total users in database: <strong>{$userCount}</strong></p>";

if ($userCount === 0) {
    echo "<p style='color:red; font-weight:bold;'>⚠️ NO USERS FOUND! Please import sample_data.sql</p>";
    mysqli_close($mysqli);
    exit;
}

// Test 3: Get all users
echo "<h2>All Users:</h2>";
$result = mysqli_query($mysqli, "SELECT UserID, Name, Role, ContactInfo FROM `User` ORDER BY Role, Name");
echo "<table border='1' cellpadding='8' style='border-collapse: collapse;'>";
echo "<tr style='background: #f0f0f0;'><th>ID</th><th>Name</th><th>Role</th><th>ContactInfo</th></tr>";
while ($row = mysqli_fetch_assoc($result)) {
    echo "<tr>";
    echo "<td>{$row['UserID']}</td>";
    echo "<td><strong>" . htmlspecialchars($row['Name']) . "</strong></td>";
    echo "<td>" . htmlspecialchars($row['Role']) . "</td>";
    echo "<td>" . htmlspecialchars($row['ContactInfo']) . "</td>";
    echo "</tr>";
}
echo "</table>";

// Test 4: Test login query with different usernames
echo "<h2>Login Query Tests:</h2>";

$testUsernames = [
    'Maria Santos',
    'maria santos',
    'MARIA SANTOS',
    'Maria  Santos',  // double space
    '09171234567',
    'Juan Dela Cruz',
    'juan delacruz',
    'juan.delacruz@smcitygensan.ph'
];

foreach ($testUsernames as $testUser) {
    $usernameClean = trim($testUser);
    $usernameLower = strtolower($usernameClean);
    
    $sql = "SELECT `UserID`, `Name`, `Role`, `ContactInfo` FROM `User` WHERE `Role` IN ('Admin','Manager','Attendant','Guard') AND (LOWER(TRIM(`Name`)) = ? OR LOWER(TRIM(`ContactInfo`)) = ?) LIMIT 1";
    $stmt = mysqli_prepare($mysqli, $sql);
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'ss', $usernameLower, $usernameLower);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = $result ? mysqli_fetch_assoc($result) : null;
        mysqli_stmt_close($stmt);
        
        if ($user) {
            echo "<p style='color:green;'>✓ <strong>'{$testUser}'</strong> → Found: {$user['Name']} ({$user['Role']})</p>";
        } else {
            echo "<p style='color:red;'>✗ <strong>'{$testUser}'</strong> → NOT FOUND</p>";
        }
    } else {
        echo "<p style='color:red;'>✗ Query failed for '{$testUser}': " . mysqli_error($mysqli) . "</p>";
    }
}

// Test 5: Show exact values in database
echo "<h2>Exact Values in Database (for comparison):</h2>";
$result = mysqli_query($mysqli, "SELECT Name, ContactInfo FROM `User` WHERE Role IN ('Admin','Manager','Attendant','Guard')");
echo "<table border='1' cellpadding='8' style='border-collapse: collapse;'>";
echo "<tr style='background: #f0f0f0;'><th>Name (exact)</th><th>ContactInfo (exact)</th><th>Name Length</th><th>ContactInfo Length</th></tr>";
while ($row = mysqli_fetch_assoc($result)) {
    $nameLen = strlen($row['Name']);
    $contactLen = strlen($row['ContactInfo']);
    echo "<tr>";
    echo "<td><code>" . htmlspecialchars($row['Name']) . "</code></td>";
    echo "<td><code>" . htmlspecialchars($row['ContactInfo']) . "</code></td>";
    echo "<td>{$nameLen}</td>";
    echo "<td>{$contactLen}</td>";
    echo "</tr>";
}
echo "</table>";

echo "<h2>Try These Exact Credentials:</h2>";
$result = mysqli_query($mysqli, "SELECT Name, Role, ContactInfo FROM `User` WHERE Role IN ('Admin','Manager','Attendant','Guard') LIMIT 5");
echo "<ul>";
while ($row = mysqli_fetch_assoc($result)) {
    echo "<li><strong>Username:</strong> <code>" . htmlspecialchars($row['Name']) . "</code> OR <code>" . htmlspecialchars($row['ContactInfo']) . "</code><br>";
    echo "<strong>Password:</strong> <code>1234</code><br>";
    echo "<strong>Role:</strong> " . htmlspecialchars($row['Role']) . "</li><br>";
}
echo "</ul>";

mysqli_close($mysqli);
?>

