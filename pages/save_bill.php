<?php
include '../includes/db.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

if (empty($_SESSION['cart'])) {
    header("Location: billing.php?error=" . urlencode("No items in cart"));
    exit();
}

$customer_name = isset($_POST['customer_name']) ? trim(htmlspecialchars($_POST['customer_name'], ENT_QUOTES, 'UTF-8')) : 'Walk-in Customer';
$customer_phone = isset($_POST['customer_phone']) ? trim(htmlspecialchars($_POST['customer_phone'], ENT_QUOTES, 'UTF-8')) : '';

$subtotal = 0;
foreach ($_SESSION['cart'] as $item) {
    $subtotal += ($item['price'] * $item['qty']);
}
$gst = $subtotal * 0.18;
$grand = $subtotal + $gst;
$invoice_no = 'INV-' . time() . rand(100, 999);

// ─── Fix tables: create if not exist, add missing columns ───
function tableExists($conn, $table) {
    $res = $conn->query("SHOW TABLES LIKE '$table'");
    return $res && $res->num_rows > 0;
}

function getColumns($conn, $table) {
    $cols = [];
    $res = $conn->query("SHOW COLUMNS FROM $table");
    if ($res) {
        while ($c = $res->fetch_assoc()) {
            $cols[] = $c['Field'];
        }
    }
    return $cols;
}

function addColumn($conn, $table, $col, $def) {
    try {
        $conn->query("ALTER TABLE $table ADD COLUMN $col $def");
    } catch (Exception $e) {
        // Column might already exist or other issue, ignore
    }
}

// Fix BILLS table
if (!tableExists($conn, 'bills')) {
    $conn->query("
        CREATE TABLE bills (
            id INT AUTO_INCREMENT PRIMARY KEY,
            invoice_no VARCHAR(50) NOT NULL,
            customer_name VARCHAR(100) NOT NULL DEFAULT 'Walk-in Customer',
            customer_phone VARCHAR(20),
            subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
            gst DECIMAL(12,2) NOT NULL DEFAULT 0,
            grand_total DECIMAL(12,2) NOT NULL DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB
    ");
} else {
    $bcols = getColumns($conn, 'bills');
    if (!in_array('invoice_no', $bcols)) addColumn($conn, 'bills', 'invoice_no', "VARCHAR(50) NOT NULL");
    if (!in_array('customer_name', $bcols)) addColumn($conn, 'bills', 'customer_name', "VARCHAR(100) NOT NULL DEFAULT 'Walk-in Customer'");
    if (!in_array('customer_phone', $bcols)) addColumn($conn, 'bills', 'customer_phone', "VARCHAR(20)");
    if (!in_array('subtotal', $bcols)) addColumn($conn, 'bills', 'subtotal', "DECIMAL(12,2) NOT NULL DEFAULT 0");
    if (!in_array('gst', $bcols)) addColumn($conn, 'bills', 'gst', "DECIMAL(12,2) NOT NULL DEFAULT 0");
    if (!in_array('grand_total', $bcols)) addColumn($conn, 'bills', 'grand_total', "DECIMAL(12,2) NOT NULL DEFAULT 0");
    if (!in_array('created_at', $bcols)) addColumn($conn, 'bills', 'created_at', "DATETIME DEFAULT CURRENT_TIMESTAMP");
}

// Fix BILL_ITEMS table
if (!tableExists($conn, 'bill_items')) {
    $conn->query("
        CREATE TABLE bill_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            bill_id INT NOT NULL DEFAULT 0,
            product_id INT NOT NULL DEFAULT 0,
            product_name VARCHAR(100) NOT NULL DEFAULT '',
            qty INT NOT NULL DEFAULT 0,
            price DECIMAL(12,2) NOT NULL DEFAULT 0,
            total DECIMAL(12,2) NOT NULL DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB
    ");
} else {
    $bcols = getColumns($conn, 'bill_items');
    if (!in_array('bill_id', $bcols)) addColumn($conn, 'bill_items', 'bill_id', "INT NOT NULL DEFAULT 0");
    if (!in_array('product_id', $bcols)) addColumn($conn, 'bill_items', 'product_id', "INT NOT NULL DEFAULT 0");
    if (!in_array('product_name', $bcols)) addColumn($conn, 'bill_items', 'product_name', "VARCHAR(100) NOT NULL DEFAULT ''");
    if (!in_array('qty', $bcols)) addColumn($conn, 'bill_items', 'qty', "INT NOT NULL DEFAULT 0");
    if (!in_array('price', $bcols)) addColumn($conn, 'bill_items', 'price', "DECIMAL(12,2) NOT NULL DEFAULT 0");
    if (!in_array('total', $bcols)) addColumn($conn, 'bill_items', 'total', "DECIMAL(12,2) NOT NULL DEFAULT 0");
    if (!in_array('created_at', $bcols)) addColumn($conn, 'bill_items', 'created_at', "DATETIME DEFAULT CURRENT_TIMESTAMP");
}

// Fix SALES table
if (!tableExists($conn, 'sales')) {
    $conn->query("
        CREATE TABLE sales (
            id INT AUTO_INCREMENT PRIMARY KEY,
            product_id INT NOT NULL DEFAULT 0,
            quantity INT NOT NULL DEFAULT 0,
            sale_date DATETIME DEFAULT CURRENT_TIMESTAMP,
            total_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
            invoice_no VARCHAR(50) NOT NULL DEFAULT ''
        ) ENGINE=InnoDB
    ");
} else {
    $bcols = getColumns($conn, 'sales');
    if (!in_array('product_id', $bcols)) addColumn($conn, 'sales', 'product_id', "INT NOT NULL DEFAULT 0");
    if (!in_array('quantity', $bcols)) addColumn($conn, 'sales', 'quantity', "INT NOT NULL DEFAULT 0");
    if (!in_array('sale_date', $bcols)) addColumn($conn, 'sales', 'sale_date', "DATETIME DEFAULT CURRENT_TIMESTAMP");
    if (!in_array('total_amount', $bcols)) addColumn($conn, 'sales', 'total_amount', "DECIMAL(12,2) NOT NULL DEFAULT 0");
    if (!in_array('invoice_no', $bcols)) addColumn($conn, 'sales', 'invoice_no', "VARCHAR(50) NOT NULL DEFAULT ''");
}

// ─── Transaction ───
$conn->begin_transaction();

try {
    $stmt = $conn->prepare("
        INSERT INTO bills (invoice_no, customer_name, customer_phone, subtotal, gst, grand_total, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->bind_param("sssddd", $invoice_no, $customer_name, $customer_phone, $subtotal, $gst, $grand);
    $stmt->execute();
    $bill_id = $conn->insert_id;
    $stmt->close();

    $item_stmt = $conn->prepare("
        INSERT INTO bill_items (bill_id, product_id, product_name, qty, price, total) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    
    $stock_stmt = $conn->prepare("
        UPDATE products 
        SET stock = stock - ? 
        WHERE id = ? AND stock >= ?
    ");
    
    $sale_stmt = $conn->prepare("
        INSERT INTO sales (product_id, quantity, sale_date, total_amount, invoice_no) 
        VALUES (?, ?, NOW(), ?, ?)
    ");

    foreach ($_SESSION['cart'] as $item) {
        $item_id = (int)$item['id'];
        $item_name = $item['name'];
        $item_qty = (int)$item['qty'];
        $item_price = (float)$item['price'];
        $item_total = $item_price * $item_qty;

        $item_stmt->bind_param("iisidd", $bill_id, $item_id, $item_name, $item_qty, $item_price, $item_total);
        $item_stmt->execute();

        $stock_stmt->bind_param("iii", $item_qty, $item_id, $item_qty);
        $stock_stmt->execute();
        
        if ($conn->affected_rows === 0) {
            throw new Exception("Insufficient stock or product not found: " . $item_name);
        }

        $sale_stmt->bind_param("iids", $item_id, $item_qty, $item_total, $invoice_no);
        $sale_stmt->execute();
    }

    $item_stmt->close();
    $stock_stmt->close();
    $sale_stmt->close();

    $conn->commit();

} catch (Exception $e) {
    $conn->rollback();
    error_log("Billing Error: " . $e->getMessage());
    header("Location: billing.php?error=" . urlencode("Failed to save bill: " . $e->getMessage()));
    exit();
}

$_SESSION['last_invoice'] = [
    'invoice_no' => $invoice_no,
    'customer' => $customer_name,
    'phone' => $customer_phone,
    'items' => $_SESSION['cart'],
    'subtotal' => $subtotal,
    'gst' => $gst,
    'grand' => $grand,
    'date' => date('d/m/Y, h:i:s a')
];

$_SESSION['cart'] = [];
header("Location: billing.php?invoice=" . urlencode($invoice_no) . "&success=1");
exit();
?>