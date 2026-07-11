<?php
require_once '../includes/db.php';

echo "<h2>Database Check</h2>";

// Check tables
$tables = ['users', 'products', 'customers', 'bills', 'bill_items', 'sales'];
foreach ($tables as $table) {
    $res = $conn->query("SHOW TABLES LIKE '$table'");
    if ($res->num_rows > 0) {
        echo "<h3>Table: $table EXISTS</h3>";
        $cols = $conn->query("SHOW COLUMNS FROM $table");
        echo "<ul>";
        while ($col = $cols->fetch_assoc()) {
            echo "<li>" . $col['Field'] . " - " . $col['Type'] . "</li>";
        }
        echo "</ul>";
    } else {
        echo "<h3 style='color:red'>Table: $table MISSING!</h3>";
    }
}
?>