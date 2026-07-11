<?php
include '../includes/db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}
$id = intval($_GET['id'] ?? 0);
$stmt = $conn->prepare("DELETE FROM customers WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
header("Location: customers.php?msg=Customer deleted");
exit();
?>