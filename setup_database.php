<?php
// Database setup script - run this once in browser
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "retailflowai";

$conn = new mysqli($host, $user, $pass);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database
$conn->query("CREATE DATABASE IF NOT EXISTS $dbname");
$conn->select_db($dbname);

// Create users table
$conn->query("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    password VARCHAR(50) NOT NULL,
    role ENUM('admin','staff') NOT NULL
)");

// Insert default users
$conn->query("INSERT IGNORE INTO users (id, username, password, role) VALUES 
    (1, 'admin', 'admin123', 'admin'),
    (2, 'staff', 'staff123', 'staff')");

// Create products table
$conn->query("CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_name VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    stock INT NOT NULL,
    status VARCHAR(20) DEFAULT 'Active'
)");

// Create customers table
$conn->query("CREATE TABLE IF NOT EXISTS customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL
)");

// Create bills table
$conn->query("CREATE TABLE IF NOT EXISTS bills (
    bill_id VARCHAR(50) PRIMARY KEY,
    customer_id INT,
    total_amount DECIMAL(10,2) NOT NULL,
    gst_amount DECIMAL(10,2) DEFAULT 0,
    grand_total DECIMAL(10,2) NOT NULL,
    bill_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Create sales table
$conn->query("CREATE TABLE IF NOT EXISTS sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bill_id VARCHAR(50) NOT NULL,
    customer_id INT,
    product_id INT,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    gst_amount DECIMAL(10,2) DEFAULT 0,
    grand_total DECIMAL(10,2) NOT NULL,
    sale_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Sample products
$conn->query("INSERT IGNORE INTO products (id, product_name, category, price, stock, status) VALUES
    (1, 'Laptop', 'Electronics', 45000.00, 10, 'Active'),
    (2, 'Mouse', 'Electronics', 500.00, 50, 'Active'),
    (3, 'Keyboard', 'Electronics', 1200.00, 30, 'Active'),
    (4, 'Monitor', 'Electronics', 15000.00, 5, 'Active')");

// Sample customers
$conn->query("INSERT IGNORE INTO customers (id, customer_name, phone, email) VALUES
    (1, 'Sameer Sayyed', '9263463456', 'sameersayyed07@gmail.com'),
    (2, 'Tanmay Bhise', '9356935493', 'tanmaybhise13@gmail.com'),
    (3, 'Faisal Sayyed', '1234567890', 'faisalsayyed07@gmail.com')");

echo "<div style='background:#00e664;color:#000;padding:30px;font-family:Arial;'>";
echo "<h1>✅ Database Setup Complete!</h1>";
echo "<p>Database 'retailflowai' created with all tables and sample data.</p>";
echo "<p><strong>Login credentials:</strong></p>";
echo "<ul>";
echo "<li>Admin: admin / admin123</li>";
echo "<li>Staff: staff / staff123</li>";
echo "</ul>";
echo "<p><a href='pages/login.php' style='color:#000;font-weight:bold;'>Go to Login Page →</a></p>";
echo "</div>";

$conn->close();
?>