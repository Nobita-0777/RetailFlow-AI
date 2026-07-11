<?php
// Show ALL errors so we can see what's wrong
error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = "localhost";
$user = "root";
$pass = "";          // Change if your MySQL has a password
$dbname = "retailflowai";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("<div style='background:#ff0000;color:#fff;padding:20px;'>
        <h2>Database Connection Failed!</h2>
        <p>Error: " . $conn->connect_error . "</p>
        <p>Make sure:</p>
        <ul>
            <li>XAMPP MySQL is running</li>
            <li>Database 'retailflowai' exists</li>
            <li>Username 'root' and password are correct</li>
        </ul>
    </div>");
}

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Set charset
$conn->set_charset("utf8mb4");
?>