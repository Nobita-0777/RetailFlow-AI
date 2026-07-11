<?php
include '../includes/db.php';
include '../includes/auth_check.php';
if ($_SESSION['role'] != 'admin') { header('Location: products.php'); exit; }
$id = intval($_GET['id'] ?? 0);
mysqli_query($conn, "DELETE FROM products WHERE id=$id");
header('Location: products.php');
exit;
?>