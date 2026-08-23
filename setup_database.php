<?php
// RETAILFLOW AI - DATABASE SETUP
$host = "localhost";
$user = "root";
$pass = "";

$conn = new mysqli($host, $user, $pass);
if ($conn->connect_error) {
    die("<h2 style='color:red'>Connection Failed: " . $conn->connect_error . "</h2>");
}

// Create database
$conn->query("CREATE DATABASE IF NOT EXISTS retailflowai CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$conn->select_db("retailflowai");

// Users table
$conn->query("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','staff') NOT NULL DEFAULT 'staff',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Products table
$conn->query("CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    category VARCHAR(50),
    price DECIMAL(10,2) NOT NULL DEFAULT 0,
    stock INT NOT NULL DEFAULT 0,
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Customers table
$conn->query("CREATE TABLE IF NOT EXISTS customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    email VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Bills table
$conn->query("CREATE TABLE IF NOT EXISTS bills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bill_number VARCHAR(20),
    customer_id INT,
    total_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    gst_amount DECIMAL(10,2) DEFAULT 0,
    grand_total DECIMAL(10,2) DEFAULT 0,
    date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Bill items table
$conn->query("CREATE TABLE IF NOT EXISTS bill_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bill_id INT NOT NULL,
    product_id INT,
    product_name VARCHAR(100),
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL
)");

// Sales table
$conn->query("CREATE TABLE IF NOT EXISTS sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT,
    product_name VARCHAR(100),
    quantity INT,
    amount DECIMAL(10,2),
    sale_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Insert default users (plain text passwords for simplicity)
$conn->query("DELETE FROM users WHERE username IN ('admin','staff')");
$conn->query("INSERT INTO users (username, password, role) VALUES ('admin', 'admin123', 'admin')");
$conn->query("INSERT INTO users (username, password, role) VALUES ('staff', 'staff123', 'staff')");

// Insert sample products
$conn->query("DELETE FROM products");
$conn->query("INSERT INTO products (name, category, price, stock, status) VALUES
    ('Rice (5kg)', 'Grocery', 250.00, 45, 'active'),
    ('Cooking Oil (1L)', 'Grocery', 120.00, 8, 'active'),
    ('Sugar (1kg)', 'Grocery', 45.00, 3, 'active'),
    ('Wheat Flour (5kg)', 'Grocery', 220.00, 50, 'active'),
    ('Tea Powder (250g)', 'Beverages', 85.00, 20, 'active'),
    ('Shampoo (200ml)', 'Personal Care', 150.00, 12, 'active'),
    ('Toothpaste', 'Personal Care', 55.00, 25, 'active'),
    ('Soap (3pack)', 'Personal Care', 60.00, 4, 'active')");

// Insert sample customers
$conn->query("DELETE FROM customers");
$conn->query("INSERT INTO customers (name, phone, email) VALUES
    ('Rahul Sharma', '9876543210', 'rahul@email.com'),
    ('Priya Patel', '9765432109', 'priya@email.com'),
    ('Amit Kumar', '9654321098', 'amit@email.com'),
    ('Sunita Devi', '9543210987', 'sunita@email.com')");

// Insert sample sales data
$conn->query("DELETE FROM sales");
$conn->query("INSERT INTO sales (product_name, quantity, amount, sale_date) VALUES
    ('Rice (5kg)', 10, 2500.00, CURDATE() - INTERVAL 1 DAY),
    ('Cooking Oil (1L)', 5, 600.00, CURDATE() - INTERVAL 2 DAY),
    ('Sugar (1kg)', 8, 360.00, CURDATE() - INTERVAL 3 DAY),
    ('Tea Powder (250g)', 12, 1020.00, CURDATE() - INTERVAL 5 DAY),
    ('Rice (5kg)', 20, 5000.00, CURDATE() - INTERVAL 10 DAY),
    ('Wheat Flour (5kg)', 15, 3300.00, CURDATE() - INTERVAL 15 DAY),
    ('Shampoo (200ml)', 8, 1200.00, CURDATE() - INTERVAL 20 DAY),
    ('Soap (3pack)', 10, 600.00, CURDATE() - INTERVAL 25 DAY),
    ('Rice (5kg)', 30, 7500.00, CURDATE() - INTERVAL 28 DAY),
    ('Cooking Oil (1L)', 25, 3000.00, CURDATE() - INTERVAL 30 DAY)");

// Sample bill
$conn->query("INSERT INTO bills (bill_number, customer_id, total_amount, gst_amount, grand_total, date) VALUES
    ('BILL-001', 1, 500.00, 90.00, 590.00, CURDATE() - INTERVAL 5 DAY),
    ('BILL-002', 2, 750.00, 135.00, 885.00, CURDATE() - INTERVAL 10 DAY)");

echo "<div style='font-family:Arial; background:#111; color:#0f0; padding:20px; min-height:100vh'>
<h1 style='color:#ff3333'>✅ RETAILFLOW AI - DATABASE SETUP COMPLETE</h1>
<p>✔ Database: <b>retailflowai</b> created</p>
<p>✔ Tables: users, products, customers, bills, bill_items, sales created</p>
<p>✔ Admin user: <b>admin / admin123</b></p>
<p>✔ Staff user: <b>staff / staff123</b></p>
<p>✔ 8 sample products inserted</p>
<p>✔ 4 sample customers inserted</p>
<p>✔ Sample sales data inserted</p>
<br>
<a href='pages/login.php' style='background:#ff3333; color:white; padding:12px 24px; text-decoration:none; border-radius:8px; font-weight:bold'>→ GO TO LOGIN PAGE</a>
</div>";

$conn->close();
?>