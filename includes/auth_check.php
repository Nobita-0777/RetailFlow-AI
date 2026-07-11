<?php
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}
$role = $_SESSION['role'] ?? 'staff';
?>