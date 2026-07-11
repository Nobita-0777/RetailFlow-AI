<?php
session_start();
header('Content-Type: application/json');
require_once '../includes/db.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $customer_name = $data['customer'] ?? 'Walk-in Customer';
    $customer_id = $data['customer_id'] ?? null;
    $items = $data['items'] ?? [];
    $subtotal = $data['subtotal'] ?? 0;
    $gst = $data['gst'] ?? 0;
    $total = $data['total'] ?? 0;
    $invoice = $data['invoice_number'] ?? 'INV-' . time();
    $created_by = $_SESSION['user_id'] ?? 0;
    
    // Insert bill
    $stmt = $conn->prepare("INSERT INTO bills (invoice_number, customer_name, customer_id, total_amount, gst_amount, grand_total, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssiddii", $invoice, $customer_name, $customer_id, $subtotal, $gst, $total, $created_by);
    $stmt->execute();
    $bill_id = $conn->insert_id;
    
    // Insert items and update stock
    foreach ($items as $item) {
        $pid = $item['id'];
        $pname = $item['name'];
        $price = $item['price'];
        $qty = $item['quantity'];
        $item_total = $price * $qty;
        
        $stmt = $conn->prepare("INSERT INTO bill_items (bill_id, product_id, product_name, price, quantity, total) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iisdid", $bill_id, $pid, $pname, $price, $qty, $item_total);
        $stmt->execute();
        
        // Update product stock
        $conn->query("UPDATE products SET stock = stock - $qty WHERE id = $pid");
    }
    
    // Update customer purchases
    if ($customer_id) {
        $conn->query("UPDATE customers SET purchases = purchases + $total WHERE id = $customer_id");
    }
    
    echo json_encode(['success' => true, 'bill_id' => $bill_id]);
}

elseif ($method === 'GET') {
    $result = $conn->query("SELECT * FROM bills ORDER BY bill_date DESC");
    $bills = [];
    while ($row = $result->fetch_assoc()) {
        $bills[] = $row;
    }
    echo json_encode($bills);
}
?>