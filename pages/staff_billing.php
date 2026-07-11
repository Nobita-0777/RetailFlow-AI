<?php
include '../includes/db.php';
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'staff') {
    header("Location: ../index.php");
    exit();
}

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// ─── Helper functions (same as save_bill.php) ───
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
        // ignore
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

// --- ADD TO CART ---
if (isset($_GET['action']) && $_GET['action'] == 'add' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $qty = isset($_POST['qty']) ? intval($_POST['qty']) : 1;

    if ($qty > 0) {
        $stmt = $conn->prepare("SELECT * FROM products WHERE id = ? AND status='Active'");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($row = $res->fetch_assoc()) {
            if ($qty > $row['stock']) {
                $qty = $row['stock'];
            }

            $found = false;
            foreach ($_SESSION['cart'] as &$item) {
                if ($item['id'] == $id) {
                    $item['qty'] += $qty;
                    if ($item['qty'] > $row['stock']) {
                        $item['qty'] = $row['stock'];
                    }
                    $item['total'] = $item['qty'] * $item['price'];
                    $found = true;
                    break;
                }
            }
            unset($item);

            if (!$found) {
                $_SESSION['cart'][] = [
                    'id'    => $row['id'],
                    'name'  => $row['name'],
                    'price' => $row['price'],
                    'qty'   => $qty,
                    'total' => $qty * $row['price']
                ];
            }
        }
        $stmt->close();
    }
    header("Location: staff_billing.php");
    exit();
}

// --- REMOVE ITEM ---
if (isset($_GET['action']) && $_GET['action'] == 'remove' && isset($_GET['index'])) {
    $idx = intval($_GET['index']);
    if (isset($_SESSION['cart'][$idx])) {
        unset($_SESSION['cart'][$idx]);
    }
    $_SESSION['cart'] = array_values($_SESSION['cart']);
    header("Location: staff_billing.php");
    exit();
}

// --- CLEAR CART ---
if (isset($_GET['action']) && $_GET['action'] == 'clear') {
    $_SESSION['cart'] = [];
    header("Location: staff_billing.php");
    exit();
}

// --- GENERATE BILL (Self-contained, same logic as save_bill.php) ---
$show_invoice = false;
$invoice_data = [];
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['generate_bill'])) {
    if (empty($_SESSION['cart'])) {
        $error_msg = 'No items in cart';
    } else {
        $customer_name = isset($_POST['customer_name']) ? trim(htmlspecialchars($_POST['customer_name'], ENT_QUOTES, 'UTF-8')) : 'Walk-in Customer';
        $customer_phone = isset($_POST['customer_phone']) ? trim(htmlspecialchars($_POST['customer_phone'], ENT_QUOTES, 'UTF-8')) : '';
        
        $subtotal = 0;
        foreach ($_SESSION['cart'] as $item) {
            $subtotal += ($item['price'] * $item['qty']);
        }
        $gst = $subtotal * 0.18;
        $grand = $subtotal + $gst;
        $invoice_no = 'INV-' . time() . rand(100, 999);
        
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
            $show_invoice = true;
            $invoice_data = $_SESSION['last_invoice'];
            
        } catch (Exception $e) {
            $conn->rollback();
            $error_msg = "Failed to save bill: " . $e->getMessage();
        }
    }
}

// --- FETCH PRODUCTS ---
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$sql = "SELECT * FROM products WHERE status='Active' AND stock > 0";
if ($search) {
    $sql .= " AND name LIKE '%$search%'";
}
$sql .= " ORDER BY name";
$products = $conn->query($sql);

// --- FETCH CUSTOMERS FOR DROPDOWN ---
$customers = [];
$customers_result = $conn->query("SELECT id, name, phone FROM customers ORDER BY name");
if ($customers_result) {
    while ($c = $customers_result->fetch_assoc()) {
        $customers[] = $c;
    }
}

// --- CALCULATE TOTALS ---
$subtotal = 0;
foreach ($_SESSION['cart'] as $item) {
    $subtotal += $item['total'];
}
$gst = $subtotal * 0.18;
$grand = $subtotal + $gst;
?>
<!DOCTYPE html>
<html>
<head>
    <title>Billing System - RetailFlow AI</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        
        :root {
            --bg-primary: #0a0a0a;
            --bg-secondary: #0f0f0f;
            --bg-card: #111111;
            --border: rgba(255,255,255,0.04);
            --text-primary: #ffffff;
            --text-secondary: #888888;
            --text-muted: #555555;
            --accent: #fb0303;
            --green: #09f118;
            --blue: #00b0ff;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        
        body { 
            background: var(--bg-primary); 
            color: var(--text-primary); 
            min-height: 100vh; 
        }

        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: var(--bg-primary); }
        ::-webkit-scrollbar-thumb { background: #222; border-radius: 3px; }

        /* Sidebar - matching other modules */
        .sidebar { 
            width: 260px; 
            height: 100vh; 
            background: var(--bg-secondary); 
            border-right: 2px solid #fe0505; 
            position: fixed; 
            left: 0; 
            top: 0; 
            padding: 0; 
            overflow-y: auto; 
            z-index: 100;
            display: flex;
            flex-direction: column;
        }

        .sidebar-logo {
            padding: 24px 20px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,68,68,0.2);
        }

        .sidebar-logo img {
            width: 80px;
            height: 80px;
            object-fit: contain;
            margin-bottom: 12px;
            border-radius: 50%;
            border: 2px solid #fa0303;
            box-shadow: 0 0 15px rgba(255,107,107,0.5), 0 0 30px rgba(255,107,107,0.2);
            padding: 4px;
            background: #0a0a0a;
        }

        .sidebar-logo-text {
            font-size: 18px;
            font-weight: 800;
            color: #fff;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .sidebar-logo-text span {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #fa0303;
            letter-spacing: 4px;
            margin-top: 4px;
        }

        .sidebar-separator {
            height: 1px;
            background: linear-gradient(90deg, transparent, #fb0202, transparent);
            margin: 0 20px;
            opacity: 0.6;
        }

        .sidebar-nav {
            padding: 16px 12px;
            flex: 1;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 13px 16px;
            margin-bottom: 4px;
            border-radius: 10px;
            color: #888;
            text-decoration: none;
            transition: all 0.25s ease;
            font-size: 14px;
            font-weight: 500;
        }

        .nav-item:hover {
            background: rgba(255,68,68,0.08);
            color: #fff;
        }

        .nav-item.active {
            background: rgba(255,68,68,0.12);
            color: #fc0303;
            box-shadow: 0 0 20px rgba(255,68,68,0.08);
            border: 1px solid rgba(255,68,68,0.15);
        }

        .nav-item i {
            font-size: 18px;
            width: 22px;
            text-align: center;
        }

        .sidebar-logout {
            padding: 16px 12px 24px;
            border-top: 1px solid rgba(255,68,68,0.2);
        }

        .sidebar-logout .nav-item {
            color: #fe0303;
        }

        .main-content { 
            margin-left: 260px; 
            padding: 30px; 
            min-height: 100vh; 
            background: var(--bg-primary); 
        }

        /* Header with animation */
        .page-header { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            margin-bottom: 30px; 
            opacity: 0;
            transform: translateY(-20px);
            animation: fadeInDown 0.6s ease forwards;
        }

        .page-header h1 { 
            font-size: 32px; 
            font-weight: 800; 
            letter-spacing: 1px; 
            text-transform: uppercase; 
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .page-header h1 i {
            color: var(--accent);
        }

        .logout-top { 
            padding: 10px 24px; 
            border: 1px solid var(--accent); 
            color: var(--accent); 
            background: transparent; 
            border-radius: 10px; 
            cursor: pointer; 
            font-weight: 600; 
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .logout-top:hover {
            background: var(--accent);
            color: #fff;
            box-shadow: 0 0 20px rgba(255,68,68,0.3);
        }

        /* Billing Grid - Bill panel is BIGGER now */
        .billing-grid { 
            display: grid; 
            grid-template-columns: 1fr 450px; 
            gap: 25px; 
            align-items: start; 
        }
        
        @media (max-width: 1200px) { 
            .billing-grid { grid-template-columns: 1fr; } 
        }

        /* Left Panel - Products */
        .panel-title { 
            color: var(--accent); 
            font-size: 16px; 
            font-weight: 700; 
            margin-bottom: 18px; 
            text-transform: uppercase; 
            letter-spacing: 1px;
            display: flex;
            align-items: center;
            gap: 10px;
            opacity: 0;
            animation: fadeInUp 0.5s ease 0.1s forwards;
        }

        .search-box { 
            width: 100%; 
            padding: 14px 18px; 
            background: var(--bg-card); 
            border: 1px solid var(--border); 
            border-radius: 12px; 
            color: #fff; 
            font-size: 14px; 
            margin-bottom: 20px;
            transition: all 0.3s ease;
            opacity: 0;
            animation: fadeInUp 0.5s ease 0.15s forwards;
        }

        .search-box:focus { 
            outline: none; 
            border-color: var(--accent); 
            box-shadow: 0 0 15px rgba(255,68,68,0.1);
        }

        .product-list { 
            display: flex; 
            flex-direction: column; 
            gap: 12px; 
        }

        .product-row { 
            background: var(--bg-card); 
            border: 1px solid var(--border); 
            border-radius: 14px; 
            padding: 18px 22px; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            opacity: 0;
            transform: translateX(-20px);
            animation: slideInRight 0.4s ease forwards;
        }

        .product-row:nth-child(1) { animation-delay: 0.2s; }
        .product-row:nth-child(2) { animation-delay: 0.25s; }
        .product-row:nth-child(3) { animation-delay: 0.3s; }
        .product-row:nth-child(4) { animation-delay: 0.35s; }
        .product-row:nth-child(5) { animation-delay: 0.4s; }
        .product-row:nth-child(6) { animation-delay: 0.45s; }

        .product-row:hover { 
            border-color: rgba(255,68,68,0.2); 
            transform: translateX(4px) scale(1.01);
            box-shadow: 0 5px 20px rgba(0,0,0,0.3);
        }

        .product-info h4 { 
            font-size: 16px; 
            font-weight: 600; 
            margin-bottom: 4px;
            transition: all 0.3s ease;
        }

        .product-row:hover .product-info h4 {
            color: var(--accent);
        }

        .product-info p { 
            font-size: 13px; 
            color: var(--text-secondary); 
        }

        /* NEW Quantity Selector */
        .product-action { 
            display: flex; 
            align-items: center; 
            gap: 0; 
        }

        .qty-selector {
            display: flex;
            align-items: center;
            background: var(--bg-primary);
            border: 1px solid var(--border);
            border-radius: 10px;
            overflow: hidden;
            margin-right: 12px;
        }

        .qty-btn {
            width: 36px;
            height: 36px;
            background: transparent;
            border: none;
            color: var(--text-secondary);
            font-size: 16px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }

        .qty-btn:hover {
            background: rgba(255,68,68,0.1);
            color: var(--accent);
        }

        .qty-btn:active {
            transform: scale(0.9);
        }

        .qty-display {
            width: 45px;
            height: 36px;
            background: transparent;
            border: none;
            border-left: 1px solid var(--border);
            border-right: 1px solid var(--border);
            color: #fff;
            text-align: center;
            font-size: 14px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .btn-add { 
            padding: 10px 24px; 
            background: linear-gradient(135deg, #f70202, #cc0000); 
            color: white; 
            border: none; 
            border-radius: 10px; 
            font-weight: 700; 
            font-size: 13px; 
            cursor: pointer; 
            text-transform: uppercase; 
            letter-spacing: 0.5px;
            box-shadow: 0 0 15px rgba(255,68,68,0.3);
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        .btn-add:hover { 
            box-shadow: 0 0 25px rgba(255,68,68,0.5);
            transform: translateY(-2px) scale(1.05);
        }

        .btn-add:active {
            transform: scale(0.95);
        }

        /* Right Panel - BIGGER Bill Panel */
        .bill-panel { 
            background: var(--bg-card); 
            border: 1px solid var(--border); 
            border-radius: 16px; 
            padding: 28px; 
            position: sticky; 
            top: 30px;
            opacity: 0;
            transform: translateY(30px) scale(0.97);
            animation: fadeInUp 0.7s ease 0.2s forwards;
            transition: all 0.3s ease;
        }

        .bill-panel:hover {
            border-color: rgba(255,68,68,0.15);
            box-shadow: 0 12px 40px rgba(0,0,0,0.4);
        }

        .bill-panel h3 { 
            color: var(--accent); 
            font-size: 20px; 
            font-weight: 700; 
            margin-bottom: 22px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .customer-label { 
            font-size: 11px; 
            color: var(--text-muted); 
            text-transform: uppercase; 
            letter-spacing: 1.5px; 
            margin-bottom: 8px; 
        }

        .customer-select { 
            width: 100%; 
            padding: 14px; 
            background: var(--bg-primary); 
            border: 1px solid var(--border); 
            border-radius: 10px; 
            color: #fff; 
            margin-bottom: 20px; 
            font-size: 14px; 
            cursor: pointer;
            appearance: none; 
            -webkit-appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='%23888' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
            background-repeat: no-repeat; 
            background-position: right 14px center; 
            padding-right: 40px;
            transition: all 0.3s ease;
        }

        .customer-select:focus { 
            outline: none; 
            border-color: var(--accent); 
            box-shadow: 0 0 15px rgba(255,68,68,0.1);
        }

        .customer-select option { 
            background: var(--bg-primary); 
            color: #fff; 
        }

        .empty-cart { 
            text-align: center; 
            color: var(--text-muted); 
            padding: 40px 0; 
            font-size: 14px; 
        }

        .empty-cart i {
            font-size: 48px;
            color: #222;
            margin-bottom: 12px;
            display: block;
            animation: float 3s ease infinite;
        }

        .divider { 
            border-top: 1px solid rgba(255,255,255,0.06); 
            margin: 18px 0; 
        }

        .cart-item { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            padding: 14px 0; 
            border-bottom: 1px solid rgba(255,255,255,0.04); 
            font-size: 14px;
            transition: all 0.3s ease;
            opacity: 0;
            transform: translateX(20px);
            animation: slideInLeft 0.4s ease forwards;
        }

        .cart-item:nth-child(1) { animation-delay: 0.1s; }
        .cart-item:nth-child(2) { animation-delay: 0.15s; }
        .cart-item:nth-child(3) { animation-delay: 0.2s; }
        .cart-item:nth-child(4) { animation-delay: 0.25s; }
        .cart-item:nth-child(5) { animation-delay: 0.3s; }

        .cart-item:hover {
            background: rgba(255,255,255,0.02);
            border-radius: 8px;
            padding-left: 10px;
            padding-right: 10px;
            margin: 0 -10px;
        }

        .cart-item-name { 
            font-weight: 600;
            color: #fff;
        }

        .cart-item-meta { 
            color: var(--text-muted); 
            font-size: 12px; 
            margin-top: 4px; 
        }

        .cart-item-remove { 
            color: var(--accent); 
            text-decoration: none; 
            font-size: 12px; 
            margin-left: 12px;
            width: 26px;
            height: 26px;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .cart-item-remove:hover {
            background: rgba(255,68,68,0.15);
            transform: scale(1.1);
        }

        .bill-row { 
            display: flex; 
            justify-content: space-between; 
            margin-bottom: 12px; 
            font-size: 14px; 
            color: var(--text-secondary); 
        }

        .bill-row.grand { 
            font-size: 24px; 
            font-weight: 800; 
            color: var(--accent); 
            margin-top: 12px; 
            padding-top: 16px; 
            border-top: 2px solid rgba(255,68,68,0.2); 
        }

        .btn-generate { 
            width: 100%; 
            padding: 16px; 
            background: linear-gradient(135deg, #fa0202, #cc0000); 
            color: white; 
            border: none; 
            border-radius: 12px; 
            font-weight: 700; 
            font-size: 15px; 
            cursor: pointer; 
            margin-top: 18px; 
            text-transform: uppercase; 
            letter-spacing: 1px; 
            box-shadow: 0 0 20px rgba(255,68,68,0.3);
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            opacity: 0;
            transform: scale(0.9);
            animation: scaleIn 0.5s ease 0.4s forwards;
        }

        .btn-generate:hover { 
            box-shadow: 0 0 30px rgba(255,68,68,0.5);
            transform: translateY(-2px) scale(1.02);
        }

        .btn-clear { 
            width: 100%; 
            padding: 14px; 
            background: var(--bg-primary); 
            color: var(--text-secondary); 
            border: 1px solid var(--border); 
            border-radius: 12px; 
            font-weight: 600; 
            cursor: pointer; 
            margin-top: 12px; 
            text-transform: uppercase; 
            font-size: 13px; 
            text-align: center; 
            display: block; 
            text-decoration: none;
            transition: all 0.3s ease;
            opacity: 0;
            animation: fadeInUp 0.5s ease 0.5s forwards;
        }

        .btn-clear:hover {
            border-color: var(--accent);
            color: var(--accent);
            transform: translateY(-2px);
        }

        .alert { 
            padding: 14px 18px; 
            background: rgba(255,68,68,0.1); 
            border: 1px solid rgba(255,68,68,0.3); 
            color: #fc0404; 
            border-radius: 10px; 
            margin-bottom: 20px; 
            font-size: 14px;
            opacity: 0;
            animation: fadeInUp 0.5s ease forwards;
        }

        .success { 
            padding: 14px 18px; 
            background: rgba(0,230,100,0.1); 
            border: 1px solid rgba(0,230,100,0.3); 
            color: #00e664; 
            border-radius: 10px; 
            margin-bottom: 20px; 
            font-size: 14px;
            opacity: 0;
            animation: fadeInUp 0.5s ease forwards;
        }

        /* Invoice Modal */
        .modal-overlay {
            display: <?php echo $show_invoice ? 'flex' : 'none'; ?>;
            position: fixed; 
            top: 0; 
            left: 0; 
            width: 100%; 
            height: 100%;
            background: rgba(0,0,0,0.9); 
            z-index: 1000;
            justify-content: center; 
            align-items: center; 
            padding: 20px;
        }

        .invoice-modal {
            background: var(--bg-card); 
            border: 2px solid var(--accent); 
            border-radius: 16px;
            padding: 35px; 
            max-width: 520px; 
            width: 100%; 
            position: relative; 
            color: #fff;
            animation: modalSlideIn 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        @keyframes modalSlideIn {
            from { transform: translateY(-50px) scale(0.9); opacity: 0; }
            to { transform: translateY(0) scale(1); opacity: 1; }
        }

        .invoice-header { 
            text-align: center; 
            margin-bottom: 25px; 
        }

        .invoice-header h2 { 
            color: var(--accent); 
            font-size: 26px; 
            margin-bottom: 6px; 
        }

        .invoice-header p { 
            color: #aaa; 
            font-size: 13px; 
            margin: 3px 0; 
        }

        .invoice-customer { 
            font-weight: 700; 
            margin-bottom: 18px; 
            font-size: 15px; 
            padding-bottom: 10px; 
            border-bottom: 1px solid rgba(255,255,255,0.06); 
        }

        .invoice-table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-bottom: 18px; 
        }

        .invoice-table th { 
            background: linear-gradient(135deg, #fe0101, #cc0000); 
            color: white; 
            padding: 12px; 
            text-align: left; 
            font-size: 14px; 
            font-weight: 600; 
        }

        .invoice-table td { 
            padding: 12px; 
            border-bottom: 1px solid rgba(255,255,255,0.04); 
            font-size: 14px; 
        }

        .invoice-table td:last-child, 
        .invoice-table th:last-child { 
            text-align: right; 
        }

        .invoice-totals { 
            text-align: right; 
            margin-bottom: 20px; 
        }

        .invoice-totals div { 
            margin-bottom: 6px; 
            color: #bbb; 
            font-size: 14px; 
        }

        .invoice-totals .grand-total { 
            color: var(--accent); 
            font-size: 22px; 
            font-weight: 800; 
            margin-top: 8px; 
        }

        .invoice-footer { 
            text-align: center; 
            margin-top: 10px; 
        }

        .invoice-footer p { 
            color: #888; 
            font-size: 13px; 
            margin-bottom: 20px; 
        }

        .btn-print { 
            width: 100%; 
            padding: 14px; 
            background: linear-gradient(135deg, #fd0303, #cc0000); 
            color: white; 
            border: none; 
            border-radius: 10px; 
            font-weight: 700; 
            font-size: 15px; 
            cursor: pointer; 
            text-transform: uppercase; 
            letter-spacing: 1px;
            transition: all 0.3s ease;
        }

        .btn-print:hover {
            box-shadow: 0 0 25px rgba(255,68,68,0.4);
            transform: translateY(-2px);
        }

        .modal-close { 
            position: absolute; 
            top: 12px; 
            right: 18px; 
            background: none; 
            border: none; 
            color: #888; 
            font-size: 28px; 
            cursor: pointer; 
            line-height: 1;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .modal-close:hover { 
            color: #fff; 
            background: rgba(255,68,68,0.1);
        }

        /* Animations */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes fadeInDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes slideInRight {
            from { opacity: 0; transform: translateX(-30px); }
            to { opacity: 1; transform: translateX(0); }
        }

        @keyframes slideInLeft {
            from { opacity: 0; transform: translateX(30px); }
            to { opacity: 1; transform: translateX(0); }
        }

        @keyframes scaleIn {
            from { opacity: 0; transform: scale(0.8); }
            to { opacity: 1; transform: scale(1); }
        }

        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        @media print {
            body * { visibility: hidden !important; }
            .modal-overlay, .invoice-modal, .invoice-modal * { visibility: visible !important; }
            .invoice-modal { 
                position: absolute; 
                left: 0; 
                top: 0; 
                width: 100%; 
                border: none; 
                background: #fff; 
                color: #000; 
            }
            .invoice-header h2, 
            .invoice-totals .grand-total { 
                color: #000 !important; 
            }
            .invoice-table th { 
                background: #333 !important; 
                color: #fff !important; 
            }
            .modal-close, 
            .btn-print { 
                display: none !important; 
            }
        }

        @media (max-width: 1200px) {
            .sidebar { transform: translateX(-100%); }
            .main-content { margin-left: 0; padding: 20px; }
        }
    </style>
</head>
<body>
    <?php include '../includes/staff_sidebar.php'; ?>

    <div class="main-content">
        <div class="page-header">
            <h1><i class="fas fa-file-invoice-dollar"></i> Billing System</h1>
            <a href="../logout.php" class="logout-top"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>

        <?php if ($error_msg): ?>
            <div class="alert"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_msg); ?></div>
        <?php endif; ?>

        <div class="billing-grid">
            <!-- LEFT: Products (smaller) -->
            <div>
                <div class="panel-title"><i class="fas fa-box-open"></i> Select Products</div>
                <form method="GET" action="staff_billing.php">
                    <input type="text" name="search" class="search-box" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
                </form>
                <div class="product-list">
                    <?php if ($products && $products->num_rows > 0): ?>
                        <?php while ($p = $products->fetch_assoc()): ?>
                        <div class="product-row">
                            <div class="product-info">
                                <h4><?php echo htmlspecialchars($p['name']); ?></h4>
                                <p>₹<?php echo number_format($p['price'], 2); ?> | Stock: <?php echo $p['stock']; ?></p>
                            </div>
                            <form method="POST" action="staff_billing.php?action=add&id=<?php echo $p['id']; ?>" class="product-action" id="form-<?php echo $p['id']; ?>">
                                <div class="qty-selector">
                                    <button type="button" class="qty-btn" onclick="decreaseQty(<?php echo $p['id']; ?>)"><i class="fas fa-minus"></i></button>
                                    <div class="qty-display" id="qty-<?php echo $p['id']; ?>">1</div>
                                    <button type="button" class="qty-btn" onclick="increaseQty(<?php echo $p['id']; ?>, <?php echo $p['stock']; ?>)"><i class="fas fa-plus"></i></button>
                                </div>
                                <input type="hidden" name="qty" id="input-qty-<?php echo $p['id']; ?>" value="1">
                                <button type="submit" class="btn-add"><i class="fas fa-plus"></i> Add</button>
                            </form>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div style="color:#666; text-align:center; padding:40px 0;">
                            <i class="fas fa-search" style="font-size:48px; color:#222; margin-bottom:15px; display:block;"></i>
                            No products found.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- RIGHT: Bill Panel (BIGGER - 450px) -->
            <div class="bill-panel">
                <h3><i class="fas fa-receipt"></i> Current Bill</h3>

                <form action="staff_billing.php" method="POST">
                    <div class="customer-label">Customer</div>
                    <select name="customer_name" class="customer-select" id="customerSelect" required>
                        <option value="Walk-in Customer" selected>Walk-in Customer</option>
                        <?php if (!empty($customers)): ?>
                            <?php foreach ($customers as $c): ?>
                            <option value="<?php echo htmlspecialchars($c['name']); ?>" data-phone="<?php echo htmlspecialchars($c['phone'] ?? ''); ?>">
                                <?php echo htmlspecialchars($c['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                    
                    <input type="hidden" name="customer_phone" id="customerPhone" value="">

                    <?php if (empty($_SESSION['cart'])): ?>
                        <div class="empty-cart">
                            <i class="fas fa-shopping-cart"></i>
                            Cart is empty
                        </div>
                        <div class="divider"></div>
                    <?php else: ?>
                        <?php foreach ($_SESSION['cart'] as $idx => $item): ?>
                        <div class="cart-item">
                            <div>
                                <div class="cart-item-name"><?php echo htmlspecialchars($item['name']); ?></div>
                                <div class="cart-item-meta"><?php echo $item['qty']; ?> x ₹<?php echo number_format($item['price'], 2); ?></div>
                            </div>
                            <div style="display:flex; align-items:center;">
                                <span style="font-weight:700; color:var(--green);">₹<?php echo number_format($item['total'], 2); ?></span>
                                <a href="staff_billing.php?action=remove&index=<?php echo $idx; ?>" class="cart-item-remove" onclick="return confirm('Remove this item?')"><i class="fas fa-times"></i></a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <div class="divider"></div>
                    <?php endif; ?>

                    <div class="bill-row"><span>Subtotal</span><span style="font-weight:600;">₹<?php echo number_format($subtotal, 2); ?></span></div>
                    <div class="bill-row"><span>GST (18%)</span><span style="font-weight:600;">₹<?php echo number_format($gst, 2); ?></span></div>
                    <div class="bill-row grand"><span>Total</span><span>₹<?php echo number_format($grand, 2); ?></span></div>

                    <button type="submit" name="generate_bill" class="btn-generate"><i class="fas fa-file-invoice"></i> Generate Bill</button>
                    <a href="staff_billing.php?action=clear" class="btn-clear" onclick="return confirm('Clear entire cart?')"><i class="fas fa-trash-alt"></i> Clear</a>
                </form>
            </div>
        </div>
    </div>

    <!-- INVOICE MODAL -->
    <?php if ($show_invoice): ?>
    <div class="modal-overlay" id="invoiceModal">
        <div class="invoice-modal">
            <button class="modal-close" onclick="document.getElementById('invoiceModal').style.display='none'"><i class="fas fa-times"></i></button>
            <div class="invoice-header">
                <h2>RetailFlow AI</h2>
                <p>ASM CS IT College, Pimpari</p>
                <p>Invoice: <?php echo $invoice_data['invoice_no']; ?></p>
                <p>Date: <?php echo $invoice_data['date']; ?></p>
            </div>
            <div class="invoice-customer">Customer: <?php echo htmlspecialchars($invoice_data['customer']); ?></div>
            <table class="invoice-table">
                <thead>
                    <tr><th>Qty</th><th>Item</th><th>Price</th><th>Total</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($invoice_data['items'] as $item): ?>
                    <tr>
                        <td><?php echo $item['qty']; ?></td>
                        <td><?php echo htmlspecialchars($item['name']); ?></td>
                        <td>₹<?php echo number_format($item['price'], 2); ?></td>
                        <td>₹<?php echo number_format($item['total'], 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div class="invoice-totals">
                <div>Subtotal: ₹<?php echo number_format($invoice_data['subtotal'], 2); ?></div>
                <div>GST (18%): ₹<?php echo number_format($invoice_data['gst'], 2); ?></div>
                <div class="grand-total">Total: ₹<?php echo number_format($invoice_data['grand'], 2); ?></div>
            </div>
            <div class="invoice-footer">
                <p>Thank you for shopping with RetailFlow AI!</p>
                <button class="btn-print" onclick="printInvoice()"><i class="fas fa-print"></i> Print Invoice</button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script>
        function increaseQty(productId, maxStock) {
            const display = document.getElementById('qty-' + productId);
            const input = document.getElementById('input-qty-' + productId);
            let current = parseInt(display.textContent);
            if (current < maxStock) {
                current++;
                display.textContent = current;
                input.value = current;
                display.style.transform = 'scale(1.2)';
                setTimeout(() => display.style.transform = 'scale(1)', 150);
            }
        }

        function decreaseQty(productId) {
            const display = document.getElementById('qty-' + productId);
            const input = document.getElementById('input-qty-' + productId);
            let current = parseInt(display.textContent);
            if (current > 1) {
                current--;
                display.textContent = current;
                input.value = current;
                display.style.transform = 'scale(1.2)';
                setTimeout(() => display.style.transform = 'scale(1)', 150);
            }
        }

        document.getElementById('customerSelect').addEventListener('change', function() {
            var selected = this.options[this.selectedIndex];
            var phone = selected.getAttribute('data-phone') || '';
            document.getElementById('customerPhone').value = phone;
        });

        function printInvoice() {
            window.print();
        }
    </script>
</body>
</html>