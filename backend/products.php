<?php
session_start();
header('Content-Type: application/json');
require_once '../includes/db.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $result = $conn->query("SELECT * FROM products ORDER BY id DESC");
    $products = [];
    while ($row = $result->fetch_assoc()) {
        $row['status'] = $row['stock'] < 10 ? 'critical' : 'good';
        $products[] = $row;
    }
    echo json_encode($products);
}

elseif ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $name = $data['name'] ?? '';
    $category = $data['category'] ?? '';
    $price = $data['price'] ?? 0;
    $stock = $data['stock'] ?? 0;
    $status = $stock < 10 ? 'critical' : 'good';
    
    $stmt = $conn->prepare("INSERT INTO products (name, category, price, stock, status) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssdis", $name, $category, $price, $stock, $status);
    $stmt->execute();
    echo json_encode(['success' => true, 'id' => $conn->insert_id]);
}

elseif ($method === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? 0;
    $name = $data['name'] ?? '';
    $category = $data['category'] ?? '';
    $price = $data['price'] ?? 0;
    $stock = $data['stock'] ?? 0;
    $status = $stock < 10 ? 'critical' : 'good';
    
    $stmt = $conn->prepare("UPDATE products SET name=?, category=?, price=?, stock=?, status=? WHERE id=?");
    $stmt->bind_param("ssdisi", $name, $category, $price, $stock, $status, $id);
    $stmt->execute();
    echo json_encode(['success' => true]);
}

elseif ($method === 'DELETE') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? 0;
    $stmt = $conn->prepare("DELETE FROM products WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    echo json_encode(['success' => true]);
}
?>