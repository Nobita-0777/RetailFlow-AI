<?php
require_once '../includes/db.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || empty($data['items'])) {
    echo json_encode(['success' => false, 'message' => 'No items']);
    exit();
}

$customer_id = !empty($data['customer_id']) ? intval($data['customer_id']) : null;

// Calculate totals
$subtotal = 0;
foreach ($data['items'] as $item) {
    $subtotal += $item['price'] * $item['qty'];
}
$gst = $subtotal * 0.18;
$grand_total = $subtotal + $gst;

// Insert bill
$stmt = $conn->prepare("INSERT INTO bills (customer_id, total_amount, gst_amount, grand_total) VALUES (?, ?, ?, ?)");
if ($customer_id) {
    $stmt->bind_param("iddd", $customer_id, $subtotal, $gst, $grand_total);
} else {
    $null = null;
    $stmt->bind_param("iddd", $null, $subtotal, $gst, $grand_total);
}
$stmt->execute();
$bill_id = $stmt->insert_id;

// Insert items + update stock + record sales
foreach ($data['items'] as $item) {
    $pid = intval($item['id']);
    $qty = intval($item['qty']);
    $price = floatval($item['price']);
    $total = $price * $qty;

    // Bill items
    $stmt2 = $conn->prepare("INSERT INTO bill_items (bill_id, product_id, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?)");
    $stmt2->bind_param("iiidd", $bill_id, $pid, $qty, $price, $total);
    $stmt2->execute();

    // Sales record for reports/AI
    $stmt3 = $conn->prepare("INSERT INTO sales (bill_id, product_id, quantity, amount) VALUES (?, ?, ?, ?)");
    $stmt3->bind_param("iiid", $bill_id, $pid, $qty, $total);
    $stmt3->execute();

    // FIX: Update product stock in real-time
    $conn->query("UPDATE products SET stock = stock - $qty WHERE id = $pid");
}

echo json_encode(['success' => true, 'bill_id' => $bill_id]);
?>