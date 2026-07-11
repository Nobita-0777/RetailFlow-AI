<?php
include '../includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'staff') {
    header("Location: login.php?logout=1");
    exit();
}

$total_products = 0;
$res = $conn->query("SELECT COUNT(*) as c FROM products");
if ($res) $total_products = $res->fetch_assoc()['c'] ?? 0;

$today = date('Y-m-d');
$uid = $_SESSION['user_id'];

$has_created_by = false;
$check = $conn->query("SHOW COLUMNS FROM bills LIKE 'created_by'");
if ($check && $check->num_rows > 0) $has_created_by = true;

// Check if bills table has customer_id
$has_customer_id = false;
$check_cust = $conn->query("SHOW COLUMNS FROM bills LIKE 'customer_id'");
if ($check_cust && $check_cust->num_rows > 0) $has_customer_id = true;

$sales_today = 0;
$bills_count = 0;
$total_sales = 0;
$total_bills = 0;

if ($has_created_by) {
    $res = $conn->query("SELECT COALESCE(SUM(grand_total),0) as t FROM bills WHERE DATE(bill_date)='$today' AND created_by=$uid");
    if ($res) $sales_today = $res->fetch_assoc()['t'] ?? 0;
    $res = $conn->query("SELECT COUNT(*) as c FROM bills WHERE DATE(bill_date)='$today' AND created_by=$uid");
    if ($res) $bills_count = $res->fetch_assoc()['c'] ?? 0;
    $res = $conn->query("SELECT COALESCE(SUM(grand_total),0) as t, COUNT(*) as c FROM bills WHERE created_by=$uid");
    if ($res) {
        $row = $res->fetch_assoc();
        $total_sales = $row['t'] ?? 0;
        $total_bills = $row['c'] ?? 0;
    }
} else {
    $res = $conn->query("SELECT COALESCE(SUM(grand_total),0) as t FROM bills WHERE DATE(bill_date)='$today'");
    if ($res) $sales_today = $res->fetch_assoc()['t'] ?? 0;
    $res = $conn->query("SELECT COUNT(*) as c FROM bills WHERE DATE(bill_date)='$today'");
    if ($res) $bills_count = $res->fetch_assoc()['c'] ?? 0;
    $res = $conn->query("SELECT COALESCE(SUM(grand_total),0) as t, COUNT(*) as c FROM bills");
    if ($res) {
        $row = $res->fetch_assoc();
        $total_sales = $row['t'] ?? 0;
        $total_bills = $row['c'] ?? 0;
    }
}

// Get recent sales trend for sparkline
$daily_sales = [];
$res = $conn->query("SELECT DATE(bill_date) as d, COALESCE(SUM(grand_total),0) as total FROM bills WHERE bill_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) GROUP BY DATE(bill_date) ORDER BY d LIMIT 7");
while ($r = $res->fetch_assoc()) { $daily_sales[] = $r; }

// Low stock products
$low_stock = $conn->query("SELECT name, stock FROM products WHERE stock <= 10 ORDER BY stock ASC LIMIT 5");

// Recent bills - handle with or without customer_id
$recent_bills = [];
if ($has_customer_id) {
    if ($has_created_by) {
        $res = $conn->query("SELECT b.id, b.bill_date, b.grand_total, c.name as customer_name FROM bills b LEFT JOIN customers c ON b.customer_id=c.id WHERE b.created_by=$uid ORDER BY b.bill_date DESC LIMIT 5");
    } else {
        $res = $conn->query("SELECT b.id, b.bill_date, b.grand_total, c.name as customer_name FROM bills b LEFT JOIN customers c ON b.customer_id=c.id ORDER BY b.bill_date DESC LIMIT 5");
    }
} else {
    if ($has_created_by) {
        $res = $conn->query("SELECT id, bill_date, grand_total FROM bills WHERE created_by=$uid ORDER BY bill_date DESC LIMIT 5");
    } else {
        $res = $conn->query("SELECT id, bill_date, grand_total FROM bills ORDER BY bill_date DESC LIMIT 5");
    }
}
if ($res) {
    while ($r = $res->fetch_assoc()) { 
        $r['customer_name'] = $r['customer_name'] ?? 'Walk-in';
        $recent_bills[] = $r; 
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Staff Dashboard - RetailFlow AI</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        
        :root {
            --primary: #ff4444;
            --primary-glow: rgba(255, 68, 68, 0.3);
            --secondary: #0096ff;
            --success: #00e664;
            --warning: #ffa500;
            --bg: #0a0a0a;
            --card: #111111;
            --card-hover: #161616;
            --border: #1a1a1a;
        }
        
        body { background: var(--bg); color: #ffffff; min-height: 100vh; overflow-x: hidden; }
        
        /* Sidebar */
        .sidebar { 
            width: 270px; 
            height: 100vh; 
            background: #0f0f0f; 
            border-right: 1px solid var(--border); 
            position: fixed; 
            left: 0; top: 0; 
            padding: 30px 20px; 
            overflow-y: auto; 
            z-index: 100; 
        }
        .brand { display: flex; align-items: center; gap: 12px; margin-bottom: 40px; padding-bottom: 25px; border-bottom: 1px solid var(--border); }
        .brand-logo { 
            width: 45px; height: 45px; 
            background: linear-gradient(135deg, #ff4444, #cc0000); 
            border-radius: 50%; 
            display: flex; align-items: center; justify-content: center; 
            font-weight: 800; color: white; font-size: 16px; 
            box-shadow: 0 0 20px rgba(255, 68, 68, 0.4);
            animation: logoPulse 3s ease-in-out infinite;
        }
        @keyframes logoPulse {
            0%, 100% { box-shadow: 0 0 20px rgba(255, 68, 68, 0.4); }
            50% { box-shadow: 0 0 35px rgba(255, 68, 68, 0.6); }
        }
        .brand-text h3 { font-size: 18px; color: #fff; font-weight: 700; }
        .brand-text span { font-size: 11px; color: #ff4444; letter-spacing: 2px; text-transform: uppercase; font-weight: 600; }
        .nav-item { 
            display: flex; align-items: center; gap: 14px; 
            padding: 14px 18px; margin-bottom: 6px; 
            border-radius: 12px; color: #888; 
            text-decoration: none; transition: all 0.3s; 
            font-size: 14px; font-weight: 500; 
        }
        .nav-item:hover { background: rgba(255, 68, 68, 0.08); color: #ff4444; }
        .nav-item.active { 
            background: rgba(255, 68, 68, 0.12); 
            color: #ff4444; 
            box-shadow: 0 0 15px rgba(255, 68, 68, 0.1); 
            border: 1px solid rgba(255, 68, 68, 0.15); 
        }
        .nav-item i { font-size: 18px; width: 24px; text-align: center; }
        .logout-btn { margin-top: 30px; padding-top: 20px; border-top: 1px solid var(--border); }
        .logout-btn .nav-item { color: #ff5555; }
        
        .main-content { 
            margin-left: 270px; 
            padding: 35px; 
            min-height: 100vh; 
            background: var(--bg);
        }
        
        /* Header */
        .header { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            margin-bottom: 35px; 
            padding-bottom: 20px; 
            border-bottom: 1px solid var(--border); 
            animation: fadeInDown 0.6s ease-out;
        }
        .header h1 { 
            font-size: 28px; 
            font-weight: 800; 
            display: flex; 
            align-items: center; 
            gap: 12px;
            letter-spacing: -0.5px;
        }
        .header h1 i { color: var(--primary); font-size: 24px; }
        .welcome-text {
            color: #888;
            font-size: 14px;
            margin-top: 6px;
            font-weight: 500;
        }
        .user-badge { 
            background: rgba(0, 150, 255, 0.08); 
            color: #0096ff; 
            padding: 10px 22px; 
            border-radius: 25px; 
            font-size: 13px; 
            font-weight: 600; 
            border: 1px solid rgba(0, 150, 255, 0.2); 
            display: flex; 
            align-items: center; 
            gap: 8px; 
            animation: fadeInDown 0.6s ease-out 0.1s both;
        }
        
        /* Cards Grid */
        .cards-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); 
            gap: 22px; 
            margin-bottom: 35px; 
        }
        
        .card { 
            background: var(--card); 
            border: 1px solid var(--border); 
            border-radius: 20px; 
            padding: 28px; 
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); 
            position: relative; 
            overflow: hidden; 
            animation: fadeInUp 0.6s ease-out both;
            cursor: pointer;
        }
        
        .card:nth-child(1) { animation-delay: 0.1s; }
        .card:nth-child(2) { animation-delay: 0.2s; }
        .card:nth-child(3) { animation-delay: 0.3s; }
        .card:nth-child(4) { animation-delay: 0.4s; }
        
        .card::before { 
            content: ''; 
            position: absolute; 
            top: 0; left: 0; 
            width: 100%; height: 3px; 
            background: linear-gradient(90deg, #ff4444, #cc0000); 
            opacity: 0; 
            transition: opacity 0.3s; 
        }
        
        .card:hover::before { opacity: 1; }
        
        .card:hover { 
            border-color: rgba(255, 68, 68, 0.25); 
            box-shadow: 0 10px 40px rgba(0,0,0,0.4), 0 0 30px rgba(255,68,68,0.08); 
            transform: translateY(-5px); 
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 16px;
        }
        
        .card-icon { 
            width: 52px; height: 52px; 
            border-radius: 14px; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-size: 22px; 
            transition: all 0.3s;
        }
        
        .card:hover .card-icon {
            transform: scale(1.1) rotate(5deg);
        }
        
        .card-icon.red { 
            background: linear-gradient(135deg, rgba(255,68,68,0.15), rgba(255,68,68,0.05)); 
            color: #ff4444; 
            box-shadow: 0 4px 15px rgba(255,68,68,0.15);
        }
        .card-icon.green { 
            background: linear-gradient(135deg, rgba(0,230,100,0.15), rgba(0,230,100,0.05)); 
            color: #00e664; 
            box-shadow: 0 4px 15px rgba(0,230,100,0.15);
        }
        .card-icon.blue { 
            background: linear-gradient(135deg, rgba(0,150,255,0.15), rgba(0,150,255,0.05)); 
            color: #0096ff; 
            box-shadow: 0 4px 15px rgba(0,150,255,0.15);
        }
        .card-icon.orange { 
            background: linear-gradient(135deg, rgba(255,165,0,0.15), rgba(255,165,0,0.05)); 
            color: #ffa500; 
            box-shadow: 0 4px 15px rgba(255,165,0,0.15);
        }
        
        .card-trend {
            font-size: 11px;
            font-weight: 700;
            padding: 5px 12px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .trend-up {
            background: rgba(0, 230, 100, 0.1);
            color: #00e664;
            border: 1px solid rgba(0, 230, 100, 0.2);
        }
        
        .card h3 { 
            font-size: 32px; 
            font-weight: 800; 
            margin-bottom: 6px; 
            color: #fff;
            letter-spacing: -1px;
        }
        
        .card p { 
            color: #666; 
            font-size: 13px; 
            font-weight: 500;
        }
        
        /* Content Grid */
        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 25px;
            margin-bottom: 25px;
        }
        
        @media (max-width: 1200px) {
            .content-grid { grid-template-columns: 1fr; }
        }
        
        .panel { 
            background: var(--card); 
            border: 1px solid var(--border); 
            border-radius: 20px; 
            padding: 28px; 
            animation: fadeInUp 0.7s ease-out both;
            position: relative;
            overflow: hidden;
        }
        
        .panel::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(255,68,68,0.2), transparent);
        }
        
        .panel:nth-child(1) { animation-delay: 0.3s; }
        .panel:nth-child(2) { animation-delay: 0.4s; }
        
        .panel-title { 
            font-size: 14px; 
            font-weight: 700; 
            margin-bottom: 24px; 
            color: #fff;
            text-transform: uppercase;
            letter-spacing: 1.5px; 
            display: flex; 
            align-items: center; 
            gap: 10px; 
        }
        
        .panel-title i {
            color: var(--primary);
            font-size: 16px;
        }
        
        /* Chart */
        .chart-container { 
            position: relative; 
            height: 300px; 
        }
        
        /* Recent Bills Table */
        .data-table { 
            width: 100%; 
            border-collapse: collapse; 
        }
        
        .data-table th { 
            background: rgba(255, 68, 68, 0.06); 
            color: #ff4444; 
            padding: 14px 16px; 
            text-align: left; 
            font-weight: 600; 
            font-size: 11px; 
            text-transform: uppercase; 
            letter-spacing: 1px; 
            border-bottom: 2px solid rgba(255, 68, 68, 0.1); 
        }
        
        .data-table td { 
            padding: 14px 16px; 
            border-bottom: 1px solid var(--border); 
            color: #ccc; 
            font-size: 13px; 
            transition: all 0.3s;
        }
        
        .data-table tbody tr {
            animation: fadeInLeft 0.4s ease-out both;
        }
        
        .data-table tbody tr:nth-child(1) { animation-delay: 0.05s; }
        .data-table tbody tr:nth-child(2) { animation-delay: 0.1s; }
        .data-table tbody tr:nth-child(3) { animation-delay: 0.15s; }
        .data-table tbody tr:nth-child(4) { animation-delay: 0.2s; }
        .data-table tbody tr:nth-child(5) { animation-delay: 0.25s; }
        
        .data-table tbody tr:hover td { 
            background: rgba(255, 68, 68, 0.03); 
            color: #fff; 
        }
        
        .bill-id {
            font-weight: 700;
            color: #fff;
        }
        
        .bill-amount {
            font-weight: 700;
            color: #00e664;
        }
        
        .bill-date {
            color: #888;
            font-size: 12px;
        }
        
        /* Low Stock Alert */
        .stock-alert {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 16px;
            background: #0f0f0f;
            border: 1px solid #222;
            border-radius: 12px;
            margin-bottom: 10px;
            transition: all 0.3s;
            animation: fadeInLeft 0.4s ease-out both;
        }
        
        .stock-alert:nth-child(1) { animation-delay: 0.1s; }
        .stock-alert:nth-child(2) { animation-delay: 0.2s; }
        .stock-alert:nth-child(3) { animation-delay: 0.3s; }
        .stock-alert:nth-child(4) { animation-delay: 0.4s; }
        .stock-alert:nth-child(5) { animation-delay: 0.5s; }
        
        .stock-alert:hover {
            border-color: rgba(255, 68, 68, 0.2);
            background: #151515;
        }
        
        .stock-icon {
            width: 36px; height: 36px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            flex-shrink: 0;
        }
        
        .stock-icon.critical {
            background: rgba(255, 68, 68, 0.1);
            color: #ff4444;
        }
        
        .stock-icon.warning {
            background: rgba(245, 158, 11, 0.1);
            color: #f59e0b;
        }
        
        .stock-info {
            flex: 1;
        }
        
        .stock-name {
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 2px;
        }
        
        .stock-level {
            font-size: 12px;
            color: #666;
        }
        
        .stock-count {
            font-size: 18px;
            font-weight: 700;
            color: #ff4444;
        }
        
        /* Quick Actions */
        .actions-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-bottom: 35px;
        }
        
        @media (max-width: 768px) {
            .actions-grid { grid-template-columns: 1fr; }
        }
        
        .action-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 24px;
            text-align: center;
            text-decoration: none;
            color: #fff;
            transition: all 0.4s;
            position: relative;
            overflow: hidden;
            animation: fadeInUp 0.6s ease-out both;
        }
        
        .action-card:nth-child(1) { animation-delay: 0.1s; }
        .action-card:nth-child(2) { animation-delay: 0.2s; }
        .action-card:nth-child(3) { animation-delay: 0.3s; }
        
        .action-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 3px;
            opacity: 0;
            transition: opacity 0.3s;
        }
        
        .action-card:nth-child(1)::before { background: linear-gradient(90deg, #ff4444, #ff8888); }
        .action-card:nth-child(2)::before { background: linear-gradient(90deg, #0096ff, #00c3ff); }
        .action-card:nth-child(3)::before { background: linear-gradient(90deg, #00e664, #00ff88); }
        
        .action-card:hover::before { opacity: 1; }
        
        .action-card:hover {
            border-color: rgba(255, 68, 68, 0.2);
            box-shadow: 0 10px 40px rgba(0,0,0,0.4);
            transform: translateY(-5px);
        }
        
        .action-icon {
            width: 56px; height: 56px;
            border-radius: 16px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 16px;
            transition: all 0.3s;
        }
        
        .action-card:hover .action-icon {
            transform: scale(1.1);
        }
        
        .action-icon.red { background: rgba(255,68,68,0.1); color: #ff4444; }
        .action-icon.blue { background: rgba(0,150,255,0.1); color: #0096ff; }
        .action-icon.green { background: rgba(0,230,100,0.1); color: #00e664; }
        
        .action-title {
            font-size: 15px;
            font-weight: 700;
            margin-bottom: 6px;
        }
        
        .action-desc {
            font-size: 12px;
            color: #666;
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
        
        @keyframes fadeInLeft {
            from { opacity: 0; transform: translateX(-20px); }
            to { opacity: 1; transform: translateX(0); }
        }
        
        /* Scrollbar */
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: var(--bg); }
        ::-webkit-scrollbar-thumb { background: #333; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--primary); }
    </style>
</head>
<body>
    <?php include '../includes/staff_sidebar.php'; ?>
    
    <div class="main-content">
        <div class="header">
            <div>
                <h1><i class="fas fa-home"></i> Staff Dashboard</h1>
                <div class="welcome-text">Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?>! Here's your daily overview.</div>
            </div>
            <div class="user-badge"><i class="fas fa-user"></i> Staff</div>
        </div>
        
        <!-- Quick Actions -->
        <div class="actions-grid">
            <a href="staff_products.php" class="action-card">
                <div class="action-icon red"><i class="fas fa-box"></i></div>
                <div class="action-title">View Products</div>
                <div class="action-desc">Check availability and stock levels</div>
            </a>
            <a href="staff_billing.php" class="action-card">
                <div class="action-icon blue"><i class="fas fa-file-invoice-dollar"></i></div>
                <div class="action-title">Generate Bill</div>
                <div class="action-desc">Create invoices and process sales</div>
            </a>
            <a href="staff_customers.php" class="action-card">
                <div class="action-icon green"><i class="fas fa-users"></i></div>
                <div class="action-title">Customers</div>
                <div class="action-desc">View registered customer list</div>
            </a>
        </div>
        
        <!-- Stats Cards -->
        <div class="cards-grid">
            <div class="card">
                <div class="card-header">
                    <div class="card-icon red"><i class="fas fa-box"></i></div>
                    <div class="card-trend trend-up"><i class="fas fa-check"></i> Available</div>
                </div>
                <h3 class="counter" data-target="<?php echo $total_products; ?>">0</h3>
                <p>Products Available</p>
            </div>
            <div class="card">
                <div class="card-header">
                    <div class="card-icon green"><i class="fas fa-rupee-sign"></i></div>
                    <div class="card-trend trend-up"><i class="fas fa-calendar-day"></i> Today</div>
                </div>
                <h3>Rs <span class="counter" data-target="<?php echo $sales_today; ?>" data-decimals="2">0</span></h3>
                <p>Your Sales Today</p>
            </div>
            <div class="card">
                <div class="card-header">
                    <div class="card-icon blue"><i class="fas fa-receipt"></i></div>
                    <div class="card-trend trend-up"><i class="fas fa-calendar-day"></i> Today</div>
                </div>
                <h3 class="counter" data-target="<?php echo $bills_count; ?>">0</h3>
                <p>Bills Generated Today</p>
            </div>
            <div class="card">
                <div class="card-header">
                    <div class="card-icon orange"><i class="fas fa-chart-line"></i></div>
                    <div class="card-trend trend-up"><i class="fas fa-history"></i> All Time</div>
                </div>
                <h3>Rs <span class="counter" data-target="<?php echo $total_sales; ?>" data-decimals="2">0</span></h3>
                <p>Your Total Sales</p>
            </div>
        </div>
        
        <!-- Content Grid -->
        <div class="content-grid">
            <!-- Sales Chart -->
            <div class="panel">
                <div class="panel-title"><i class="fas fa-chart-line"></i> Your Sales Trend (Last 7 Days)</div>
                <div class="chart-container">
                    <canvas id="salesChart"></canvas>
                </div>
            </div>
            
            <!-- Low Stock Alerts -->
            <div class="panel">
                <div class="panel-title"><i class="fas fa-exclamation-triangle"></i> Low Stock Alerts</div>
                <?php 
                $has_low = false;
                while ($stock = $low_stock->fetch_assoc()): 
                    $has_low = true;
                    $is_critical = $stock['stock'] <= 5;
                    $icon_class = $is_critical ? 'critical' : 'warning';
                    $icon = $is_critical ? 'fa-exclamation' : 'fa-bell';
                ?>
                <div class="stock-alert">
                    <div class="stock-icon <?php echo $icon_class; ?>"><i class="fas <?php echo $icon; ?>"></i></div>
                    <div class="stock-info">
                        <div class="stock-name"><?php echo htmlspecialchars($stock['name']); ?></div>
                        <div class="stock-level"><?php echo $is_critical ? 'Critical' : 'Warning'; ?> stock level</div>
                    </div>
                    <div class="stock-count"><?php echo $stock['stock']; ?></div>
                </div>
                <?php endwhile; ?>
                <?php if (!$has_low): ?>
                <div style="text-align:center; padding:30px; color:#666;">
                    <i class="fas fa-check-circle" style="font-size:40px; color:#22c55e; margin-bottom:15px;"></i>
                    <p>All products have sufficient stock!</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Recent Bills -->
        <div class="panel">
            <div class="panel-title"><i class="fas fa-history"></i> Recent Bills</div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Bill #</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $has_bills = false;
                    foreach ($recent_bills as $bill): 
                        $has_bills = true;
                    ?>
                    <tr>
                        <td class="bill-id">#<?php echo $bill['id']; ?></td>
                        <td><?php echo htmlspecialchars($bill['customer_name'] ?? 'Walk-in'); ?></td>
                        <td class="bill-date"><?php echo date('M d, Y h:i A', strtotime($bill['bill_date'])); ?></td>
                        <td class="bill-amount">Rs <?php echo number_format($bill['grand_total'], 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$has_bills): ?>
                    <tr>
                        <td colspan="4" style="text-align:center; padding:30px; color:#666;">
                            <i class="fas fa-receipt" style="font-size:30px; margin-bottom:10px; display:block;"></i>
                            No bills generated yet. Start billing!
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script>
        // Animated Counter
        function animateCounter(element) {
            const target = parseFloat(element.getAttribute('data-target'));
            const decimals = parseInt(element.getAttribute('data-decimals')) || 0;
            const duration = 2000;
            const start = 0;
            const startTime = performance.now();
            
            function update(currentTime) {
                const elapsed = currentTime - startTime;
                const progress = Math.min(elapsed / duration, 1);
                const easeOut = 1 - Math.pow(2, -10 * progress);
                const current = start + (target - start) * easeOut;
                
                if (decimals > 0) {
                    element.textContent = current.toLocaleString('en-IN', {
                        minimumFractionDigits: decimals,
                        maximumFractionDigits: decimals
                    });
                } else {
                    element.textContent = Math.floor(current).toLocaleString('en-IN');
                }
                
                if (progress < 1) {
                    requestAnimationFrame(update);
                } else {
                    if (decimals > 0) {
                        element.textContent = target.toLocaleString('en-IN', {
                            minimumFractionDigits: decimals,
                            maximumFractionDigits: decimals
                        });
                    } else {
                        element.textContent = target.toLocaleString('en-IN');
                    }
                }
            }
            requestAnimationFrame(update);
        }
        
        const counterObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    animateCounter(entry.target);
                    counterObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.5 });
        
        document.querySelectorAll('.counter').forEach(counter => {
            counterObserver.observe(counter);
        });
        
        // Sales Chart
        const salesCtx = document.getElementById('salesChart').getContext('2d');
        const gradient = salesCtx.createLinearGradient(0, 0, 0, 300);
        gradient.addColorStop(0, 'rgba(255, 68, 68, 0.2)');
        gradient.addColorStop(1, 'rgba(255, 68, 68, 0)');
        
        new Chart(salesCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_column($daily_sales, 'd')); ?>,
                datasets: [{
                    label: 'Sales (Rs)',
                    data: <?php echo json_encode(array_column($daily_sales, 'total')); ?>,
                    borderColor: '#ff4444',
                    backgroundColor: gradient,
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#ff4444',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        labels: {
                            color: '#fff',
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 20
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(17, 17, 17, 0.95)',
                        titleColor: '#ff4444',
                        bodyColor: '#fff',
                        borderColor: 'rgba(255, 68, 68, 0.3)',
                        borderWidth: 1,
                        padding: 12,
                        cornerRadius: 8
                    }
                },
                scales: {
                    y: {
                        grid: { color: 'rgba(26, 26, 26, 0.5)', drawBorder: false },
                        ticks: { color: '#666', callback: function(v) { return 'Rs ' + (v/1000).toFixed(0) + 'k'; } }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: '#666', maxRotation: 45 }
                    }
                },
                animation: { duration: 2000, easing: 'easeInOutQuart' }
            }
        });
    </script>
</body>
</html>