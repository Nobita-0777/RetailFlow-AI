<?php
require_once '../includes/db.php';

echo "<h2>Debug Login</h2>";

// Check if users table exists
$table_check = $conn->query("SHOW TABLES LIKE 'users'");
if ($table_check->num_rows == 0) {
    echo "<p style='color:red'>ERROR: 'users' table does NOT exist!</p>";
    
    // Create it
    $conn->query("CREATE TABLE users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin','staff') NOT NULL
    )");
    
    $conn->query("INSERT INTO users (username, password, role) VALUES 
        ('admin', 'admin123', 'admin'),
        ('staff', 'staff123', 'staff')");
    
    echo "<p style='color:green'>Fixed! Created users table with admin/staff.</p>";
    exit();
}

// Check columns
echo "<h3>Users table columns:</h3>";
$cols = $conn->query("SHOW COLUMNS FROM users");
echo "<ul>";
while ($col = $cols->fetch_assoc()) {
    echo "<li>" . $col['Field'] . " - " . $col['Type'] . "</li>";
}
echo "</ul>";

// Check data
echo "<h3>Users in database:</h3>";
$result = $conn->query("SELECT * FROM users");
if ($result->num_rows == 0) {
    echo "<p style='color:red'>No users found! Adding default users...</p>";
    $conn->query("INSERT INTO users (username, password, role) VALUES 
        ('admin', 'admin123', 'admin'),
        ('staff', 'staff123', 'staff')");
    echo "<p style='color:green'>Added admin/admin123 and staff/staff123</p>";
} else {
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Username</th><th>Password</th><th>Role</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['username'] . "</td>";
        echo "<td>" . $row['password'] . "</td>";
        echo "<td>" . $row['role'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Test actual login
echo "<h3>Testing login:</h3>";
$test_user = 'admin';
$test_pass = 'admin123';
$stmt = $conn->prepare("SELECT * FROM users WHERE username = ? AND password = ?");
$stmt->bind_param("ss", $test_user, $test_pass);
$stmt->execute();
$test_result = $stmt->get_result();
if ($test_result->num_rows > 0) {
    echo "<p style='color:green'>Login test PASSED - admin/admin123 works!</p>";
} else {
    echo "<p style='color:red'>Login test FAILED - admin/admin123 not found!</p>";
}
$stmt->close();
?>