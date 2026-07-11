<?php
session_start();
header('Content-Type: application/json');

if (isset($_SESSION['user_id'])) {
    echo json_encode([
        'logged_in' => true,
        'id' => $_SESSION['user_id'],
        'name' => $_SESSION['name'] ?? 'User',
        'role' => $_SESSION['role'] ?? 'staff',
        'username' => $_SESSION['username'] ?? ''
    ]);
} else {
    echo json_encode(['logged_in' => false]);
}
?>