<?php
session_start();
header('Content-Type: application/json');
require_once '../includes/db.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $result = $conn->query("SELECT * FROM customers ORDER BY id DESC");
    $customers = [];
    while ($row = $result->fetch_assoc()) {
        $customers[] = $row;
    }
    echo json_encode($customers);
}

elseif ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $name = $data['name'] ?? '';
    $phone = $data['phone'] ?? '';
    $email = $data['email'] ?? '';
    
    $stmt = $conn->prepare("INSERT INTO customers (name, phone, email, purchases) VALUES (?, ?, ?, 0)");
    $stmt->bind_param("sss", $name, $phone, $email);
    $stmt->execute();
    echo json_encode(['success' => true, 'id' => $conn->insert_id]);
}

elseif ($method === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? 0;
    $name = $data['name'] ?? '';
    $phone = $data['phone'] ?? '';
    $email = $data['email'] ?? '';
    
    $stmt = $conn->prepare("UPDATE customers SET name=?, phone=?, email=? WHERE id=?");
    $stmt->bind_param("sssi", $name, $phone, $email, $id);
    $stmt->execute();
    echo json_encode(['success' => true]);
}

elseif ($method === 'DELETE') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? 0;
    $stmt = $conn->prepare("DELETE FROM customers WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    echo json_encode(['success' => true]);
}
?>