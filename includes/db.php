<?php
$host = "localhost"; 
$user = "root"; 
$pass = ""; 
$dbname = "retailflowai";
$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) die("Database Error: " . $conn->connect_error);
if (session_status() == PHP_SESSION_NONE) session_start();

// Calculate path prefix for pages folder
$script_dir = dirname($_SERVER['SCRIPT_NAME']);
$parts = explode('/', trim($script_dir, '/'));
$folder = end($parts);
$pages_prefix = ($folder == 'pages') ? '' : 'pages/';
$includes_prefix = ($folder == 'pages') ? '../includes/' : 'includes/';
?>