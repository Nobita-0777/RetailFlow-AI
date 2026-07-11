<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'retailflowai';

try {
    $pdo = new PDO("mysql:host=$host", $user, $pass);
    echo "<h2 style='color:green'>✅ MySQL Connected!</h2>";
    
    $pdo->exec("CREATE DATABASE IF NOT EXISTS $dbname");
    echo "<p>Database '$dbname' created or already exists.</p>";
    
    $pdo->exec("USE $dbname");
    echo "<p>Using database '$dbname'.</p>";
    
} catch (PDOException $e) {
    echo "<h2 style='color:red'>❌ Error: " . $e->getMessage() . "</h2>";
}
?>