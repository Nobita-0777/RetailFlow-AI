<?php
include '../includes/db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'] ?? '';
    $category = $_POST['category'] ?? '';
    $price = floatval($_POST['price'] ?? 0);
    $stock = intval($_POST['stock'] ?? 0);
    $status = $_POST['status'] ?? 'Active';
    
    $stmt = $conn->prepare("INSERT INTO products (name, category, price, stock, status) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssdis", $name, $category, $price, $stock, $status);
    if ($stmt->execute()) {
        header("Location: products.php?msg=Product added successfully");
    } else {
        header("Location: products.php?msg=Error adding product");
    }
    exit();
}
?>