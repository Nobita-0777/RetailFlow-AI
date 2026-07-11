<?php
include '../includes/db.php';
if (session_status() == PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php?logout=1");
    exit();
}

// ─── Auto-detect all table columns ───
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

$bills_cols = getColumns($conn, 'bills');
$bill_items_cols = getColumns($conn, 'bill_items');
$products_cols = getColumns($conn, 'products');

$has_gst = in_array('gst', $bills_cols);
$has_subtotal = in_array('subtotal', $bills_cols);
$has_grand_total = in_array('grand_total', $bills_cols);
$has_total = in_array('total', $bills_cols);
$has_created_at = in_array('created_at', $bills_cols);
$has_bill_date = in_array('bill_date', $bills_cols);
$date_col = $has_created_at ? 'created_at' : ($has_bill_date ? 'bill_date' : 'created_at');

$amount_col = $has_grand_total ? 'grand_total' : ($has_total ? 'total' : '0');
$gst_col = $has_gst ? 'gst' : '0';
$subtotal_col = $has_subtotal ? 'subtotal' : '0';

$qty_col = in_array('qty', $bill_items_cols) ? 'qty' : (in_array('quantity', $bill_items_cols) ? 'quantity' : 'qty');
$item_total_col = in_array('total', $bill_items_cols) ? 'total' : (in_array('item_total', $bill_items_cols) ? 'item_total' : 'total');

$has_category = in_array('category', $products_cols);
$has_stock = in_array('stock', $products_cols);

// ─── KPI Queries ───
$total_products = 0;
$res = $conn->query("SELECT COUNT(*) as c FROM products");
if ($res) $total_products = (int)($res->fetch_assoc()['c'] ?? 0);

$low_stock = 0;
$out_of_stock = 0;
if ($has_stock) {
    $res = $conn->query("SELECT COUNT(*) as c FROM products WHERE stock < 10");
    if ($res) $low_stock = (int)($res->fetch_assoc()['c'] ?? 0);
    $res = $conn->query("SELECT COUNT(*) as c FROM products WHERE stock = 0");
    if ($res) $out_of_stock = (int)($res->fetch_assoc()['c'] ?? 0);
}

$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));

$sales_today = 0;
$today_bills = 0;
if ($amount_col != '0') {
    $res = $conn->query("SELECT COALESCE(SUM($amount_col),0) as t, COUNT(*) as c FROM bills WHERE DATE($date_col)='$today'");
    if ($res) {
        $row = $res->fetch_assoc();
        $sales_today = (float)($row['t'] ?? 0);
        $today_bills = (int)($row['c'] ?? 0);
    }
}

$sales_yesterday = 0;
if ($amount_col != '0') {
    $res = $conn->query("SELECT COALESCE(SUM($amount_col),0) as t FROM bills WHERE DATE($date_col)='$yesterday'");
    if ($res) $sales_yesterday = (float)($res->fetch_assoc()['t'] ?? 0);
}

$sales_trend = $sales_yesterday > 0 ? round((($sales_today - $sales_yesterday) / $sales_yesterday) * 100, 1) : 0;
$sales_trend_up = $sales_today >= $sales_yesterday;

$monthly_revenue = 0;
$monthly_bills = 0;
if ($amount_col != '0') {
    $res = $conn->query("SELECT COALESCE(SUM($amount_col),0) as t, COUNT(*) as c FROM bills WHERE MONTH($date_col)=MONTH(CURRENT_DATE()) AND YEAR($date_col)=YEAR(CURRENT_DATE())");
    if ($res) {
        $row = $res->fetch_assoc();
        $monthly_revenue = (float)($row['t'] ?? 0);
        $monthly_bills = (int)($row['c'] ?? 0);
    }
}

$last_month = date('Y-m', strtotime('-1 month'));
$last_month_revenue = 0;
if ($amount_col != '0') {
    $res = $conn->query("SELECT COALESCE(SUM($amount_col),0) as t FROM bills WHERE DATE_FORMAT($date_col,'%Y-%m')='$last_month'");
    if ($res) $last_month_revenue = (float)$res->fetch_assoc()['t'] ?? 0;
}

$monthly_trend = $last_month_revenue > 0 ? round((($monthly_revenue - $last_month_revenue) / $last_month_revenue) * 100, 1) : 0;
$monthly_trend_up = $monthly_revenue >= $last_month_revenue;

$total_revenue = 0;
$total_bills = 0;
if ($amount_col != '0') {
    $res = $conn->query("SELECT COALESCE(SUM($amount_col),0) as t, COUNT(*) as c FROM bills");
    if ($res) {
        $row = $res->fetch_assoc();
        $total_revenue = (float)($row['t'] ?? 0);
        $total_bills = (int)($row['c'] ?? 0);
    }
}

$avg_order = $total_bills > 0 ? round($total_revenue / $total_bills, 2) : 0;

// ─── Sales Analytics (Last 30 Days) ───
$days_labels = [];
$sales_data = [];
$orders_data = [];
for ($i = 29; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $days_labels[] = date('j M', strtotime($d));
    $val = 0; $cnt = 0;
    if ($amount_col != '0') {
        $res = $conn->query("SELECT COALESCE(SUM($amount_col),0) as t, COUNT(*) as c FROM bills WHERE DATE($date_col)='$d'");
        if ($res) {
            $row = $res->fetch_assoc();
            $val = (float)($row['t'] ?? 0);
            $cnt = (int)($row['c'] ?? 0);
        }
    }
    $sales_data[] = $val;
    $orders_data[] = $cnt;
}

// ─── Weekly Data ───
$week_labels = [];
$week_sales = [];
$week_orders = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $week_labels[] = date('D', strtotime($d));
    $val = 0; $cnt = 0;
    if ($amount_col != '0') {
        $res = $conn->query("SELECT COALESCE(SUM($amount_col),0) as t, COUNT(*) as c FROM bills WHERE DATE($date_col)='$d'");
        if ($res) {
            $row = $res->fetch_assoc();
            $val = (float)($row['t'] ?? 0);
            $cnt = (int)($row['c'] ?? 0);
        }
    }
    $week_sales[] = $val;
    $week_orders[] = $cnt;
}

// ─── Top Selling Products ───
$top_products_labels = [];
$top_products_data = [];
$top_products_colors = [];
$color_palette = ['#0ce600', '#fc0404', '#ff9100', '#00b0ff', '#e040fb', '#03ff14', '#ffea00', '#ff3d00'];

if (!empty($bill_items_cols) && in_array('product_id', $bill_items_cols)) {
    $res = $conn->query("
        SELECT p.name, SUM(bi.$qty_col) as total_qty, SUM(bi.$item_total_col) as total_revenue
        FROM bill_items bi
        JOIN products p ON bi.product_id = p.id
        GROUP BY bi.product_id
        ORDER BY total_qty DESC
        LIMIT 8
    ");
    $i = 0;
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $top_products_labels[] = $row['name'];
            $top_products_data[] = (int)$row['total_qty'];
            $top_products_colors[] = $color_palette[$i % count($color_palette)];
            $i++;
        }
    }
}

// ─── Sales by Category ───
$category_labels = [];
$category_data = [];
if ($has_category && !empty($bill_items_cols)) {
    $res = $conn->query("
        SELECT p.category, COUNT(*) as bill_count, SUM(bi.$item_total_col) as cat_revenue
        FROM bill_items bi
        JOIN products p ON bi.product_id = p.id
        WHERE p.category IS NOT NULL AND p.category != ''
        GROUP BY p.category
        ORDER BY cat_revenue DESC
        LIMIT 7
    ");
    $i = 0;
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $category_labels[] = $row['category'];
            $category_data[] = (float)$row['cat_revenue'];
            $i++;
        }
    }
}

// ─── Hourly Heatmap ───
$hourly_labels = [];
$hourly_data = [];
for ($h = 0; $h < 24; $h++) {
    $hour_start = sprintf("%02d:00:00", $h);
    $hour_end = sprintf("%02d:59:59", $h);
    $hourly_labels[] = sprintf("%02d:00", $h);
    $val = 0;
    if ($amount_col != '0') {
        $res = $conn->query("SELECT COALESCE(SUM($amount_col),0) as t FROM bills WHERE DATE($date_col)='$today' AND TIME($date_col) BETWEEN '$hour_start' AND '$hour_end'");
        if ($res) $val = (float)$res->fetch_assoc()['t'];
    }
    $hourly_data[] = $val;
}

// ─── Recent Transactions ───
$recent_transactions = [];
if (!empty($bills_cols)) {
    $res = $conn->query("
        SELECT invoice_no, customer_name, $amount_col as grand_total, $date_col as created_at 
        FROM bills 
        ORDER BY $date_col DESC 
        LIMIT 10
    ");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $recent_transactions[] = $row;
        }
    }
}

// ─── Stock Status ───
$stock_normal = 0;
$stock_low = 0;
$stock_out = 0;
if ($has_stock) {
    $res = $conn->query("SELECT stock FROM products");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $s = (int)$row['stock'];
            if ($s == 0) $stock_out++;
            elseif ($s < 10) $stock_low++;
            else $stock_normal++;
        }
    }
}

// ─── Monthly Comparison ───
$month_labels = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
$monthly_sales = array_fill(0, 12, 0);
$monthly_orders = array_fill(0, 12, 0);
if ($amount_col != '0') {
    $res = $conn->query("
        SELECT MONTH($date_col) as m, COALESCE(SUM($amount_col),0) as t, COUNT(*) as c
        FROM bills
        WHERE YEAR($date_col) = YEAR(CURRENT_DATE())
        GROUP BY MONTH($date_col)
    ");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $m = (int)$row['m'] - 1;
            $monthly_sales[$m] = (float)$row['t'];
            $monthly_orders[$m] = (int)$row['c'];
        }
    }
}

// ─── GST ───
$total_gst = 0;
$today_gst = 0;
if ($has_gst) {
    $res = $conn->query("SELECT COALESCE(SUM(gst),0) as t FROM bills WHERE YEAR($date_col) = YEAR(CURRENT_DATE())");
    if ($res) $total_gst = (float)$res->fetch_assoc()['t'];
    $res = $conn->query("SELECT COALESCE(SUM(gst),0) as t FROM bills WHERE DATE($date_col)='$today'");
    if ($res) $today_gst = (float)$res->fetch_assoc()['t'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - RetailFlow AI</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap');

        :root {
            --bg-primary: #0a0a0a;
            --bg-secondary: #0f0f0f;
            --bg-card: #111111;
            --bg-card-hover: #161616;
            --border: rgba(255,255,255,0.04);
            --border-hover: rgba(255,68,68,0.2);
            --text-primary: #ffffff;
            --text-secondary: #888888;
            --text-muted: #555555;
            --accent: #fb0303;
            --accent-glow: rgba(255,68,68,0.15);
            --accent-light: #fc0404;
            --green: #09f118;
            --green-bg: rgba(0,230,118,0.08);
            --green-dark: #27e805;
            --yellow: #ffd600;
            --yellow-bg: rgba(255,214,0,0.08);
            --blue: #00b0ff;
            --blue-bg: rgba(0,176,255,0.08);
            --purple: #e040fb;
            --purple-bg: rgba(224,64,251,0.08);
            --orange: #ff9100;
            --orange-bg: rgba(255,145,0,0.08);
            --pink: #f50303;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }

        body { 
            background: var(--bg-primary); 
            color: var(--text-primary); 
            min-height: 100vh;
            overflow-x: hidden;
        }

        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: var(--bg-primary); }
        ::-webkit-scrollbar-thumb { background: #222; border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: #333; }

        .sidebar { 
            width: 260px; 
            height: 100vh; 
            background: var(--bg-secondary); 
            border-right: 1px solid rgba(255,255,255,0.04); 
            position: fixed; 
            left: 0; 
            top: 0; 
            padding: 24px 16px; 
            overflow-y: auto; 
            z-index: 100;
            transition: transform 0.3s ease;
        }

        .brand { 
            display: flex; 
            align-items: center; 
            gap: 12px; 
            margin-bottom: 32px; 
            padding-bottom: 20px; 
            border-bottom: 1px solid rgba(255,255,255,0.06); 
        }

        .brand-logo { 
            width: 42px; 
            height: 42px; 
            background: linear-gradient(135deg, #fa0101, #cc0000); 
            border-radius: 10px; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-weight: 800; 
            color: white; 
            font-size: 16px;
            box-shadow: 0 0 20px rgba(255,68,68,0.3);
        }

        .brand-text h3 { font-size: 16px; color: #fff; font-weight: 700; letter-spacing: 0.5px; }
        .brand-text span { font-size: 10px; color: var(--accent); letter-spacing: 2px; text-transform: uppercase; font-weight: 600; }

        .nav-item { 
            display: flex; 
            align-items: center; 
            gap: 12px; 
            padding: 12px 16px; 
            margin-bottom: 4px; 
            border-radius: 10px; 
            color: var(--text-secondary); 
            text-decoration: none; 
            transition: all 0.25s ease; 
            font-size: 14px; 
            font-weight: 500;
            position: relative;
        }

        .nav-item:hover { 
            background: rgba(255,68,68,0.08); 
            color: #fff;
        }

        .nav-item.active { 
            background: rgba(255,68,68,0.12); 
            color: var(--accent); 
            box-shadow: 0 0 20px rgba(255,68,68,0.06);
            border: 1px solid rgba(255,68,68,0.15);
        }

        .nav-item i { font-size: 18px; width: 22px; text-align: center; }

        .logout-btn { margin-top: 30px; padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.06); }
        .logout-btn .nav-item { color: #f90404; }

        .main-content { 
            margin-left: 260px; 
            padding: 30px; 
            min-height: 100vh;
        }

        .header { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            margin-bottom: 30px;
        }

        .header-left h1 { 
            font-size: 42px; 
            font-weight: 900; 
            color: #fff;
            letter-spacing: -1px;
            line-height: 1.1;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            position: relative;
            z-index: 1000;
        }

        .notification-wrapper {
            position: relative;
        }

        .notification-btn {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            background: var(--bg-card);
            border: 1px solid var(--border);
            color: var(--text-secondary);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
            position: relative;
        }

        .notification-btn:hover { border-color: var(--accent); color: var(--accent); }

        .notification-dot {
            position: absolute;
            top: 8px;
            right: 8px;
            width: 8px;
            height: 8px;
            background: var(--accent);
            border-radius: 50%;
            border: 2px solid var(--bg-card);
            box-shadow: 0 0 8px var(--accent);
        }

        .notification-dropdown {
            position: absolute;
            top: 52px;
            right: 0;
            width: 320px;
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 0;
            box-shadow: 0 20px 60px rgba(0,0,0,0.8);
            display: none;
            z-index: 10000;
            overflow: hidden;
            opacity: 0;
            transform: translateY(-10px);
            transition: all 0.3s ease;
        }

        .notification-dropdown.show { 
            display: block; 
            opacity: 1;
            transform: translateY(0);
        }

        .notification-header {
            padding: 16px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.06);
            font-weight: 700;
            font-size: 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .notification-list {
            max-height: 300px;
            overflow-y: auto;
        }

        .notification-item {
            padding: 14px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.04);
            display: flex;
            align-items: flex-start;
            gap: 12px;
            cursor: pointer;
            transition: all 0.2s;
            opacity: 0;
            transform: translateX(-20px);
            animation: slideInRight 0.4s ease forwards;
        }

        .notification-item:nth-child(1) { animation-delay: 0.05s; }
        .notification-item:nth-child(2) { animation-delay: 0.1s; }
        .notification-item:nth-child(3) { animation-delay: 0.15s; }
        .notification-item:nth-child(4) { animation-delay: 0.2s; }

        .notification-item:hover { background: rgba(255,255,255,0.03); }

        .notification-item i {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            flex-shrink: 0;
        }

        .notification-item .notif-icon-red { background: rgba(255,68,68,0.12); color: var(--accent); }
        .notification-item .notif-icon-yellow { background: rgba(255,214,0,0.12); color: var(--yellow); }
        .notification-item .notif-icon-green { background: rgba(0,230,118,0.12); color: var(--green); }

        .notification-item .notif-content { flex: 1; }

        .notification-item .notif-title {
            font-size: 13px;
            font-weight: 600;
            color: #fff;
            margin-bottom: 4px;
        }

        .notification-item .notif-desc {
            font-size: 12px;
            color: var(--text-muted);
            line-height: 1.4;
        }

        .notification-item .notif-time {
            font-size: 11px;
            color: var(--text-muted);
            white-space: nowrap;
            margin-top: 2px;
        }

        .notification-empty {
            padding: 40px;
            text-align: center;
            color: var(--text-muted);
            font-size: 13px;
            animation: fadeInUp 0.5s ease;
        }

        .user-badge { 
            background: var(--bg-card); 
            color: var(--text-secondary); 
            padding: 10px 18px; 
            border-radius: 10px; 
            font-size: 13px; 
            font-weight: 600; 
            border: 1px solid var(--border);
            display: flex; 
            align-items: center; 
            gap: 10px;
            transition: all 0.3s ease;
        }

        .user-badge:hover {
            border-color: var(--accent);
            box-shadow: 0 0 15px rgba(255,68,68,0.1);
        }

        .user-badge i { color: var(--accent); }

        .kpi-grid { 
            display: grid; 
            grid-template-columns: repeat(4, 1fr); 
            gap: 20px; 
            margin-bottom: 24px;
        }

        @media (max-width: 1400px) { .kpi-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 768px) { .kpi-grid { grid-template-columns: 1fr; } }

        .kpi-card { 
            background: var(--bg-card); 
            border: 1px solid var(--border); 
            border-radius: 14px; 
            padding: 24px;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
            opacity: 0;
            transform: translateY(30px) scale(0.95);
        }

        .kpi-card.visible {
            opacity: 1;
            transform: translateY(0) scale(1);
        }

        .kpi-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background: linear-gradient(90deg, var(--accent), #f90101);
            opacity: 0;
            transition: opacity 0.3s;
        }

        .kpi-card:hover { 
            border-color: var(--border-hover);
            transform: translateY(-4px) scale(1.02);
            box-shadow: 0 12px 40px rgba(0,0,0,0.5), 0 0 30px rgba(255,68,68,0.08);
        }

        .kpi-card:hover::before { opacity: 1; }

        .kpi-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 16px;
        }

        .kpi-icon { 
            width: 48px; 
            height: 48px; 
            border-radius: 12px; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-size: 20px;
            transition: all 0.3s ease;
        }

        .kpi-card:hover .kpi-icon {
            transform: scale(1.1) rotate(5deg);
        }

        .kpi-icon.red { background: rgba(255,68,68,0.12); color: var(--accent); }
        .kpi-icon.green { background: rgba(0,230,118,0.12); color: var(--green); }
        .kpi-icon.blue { background: rgba(0,176,255,0.12); color: var(--blue); }
        .kpi-icon.purple { background: rgba(224,64,251,0.12); color: var(--purple); }

        .kpi-trend {
            display: flex;
            align-items: center;
            gap: 4px;
            font-size: 12px;
            font-weight: 700;
            padding: 5px 12px;
            border-radius: 20px;
            transition: all 0.3s ease;
        }

        .kpi-card:hover .kpi-trend {
            transform: scale(1.05);
        }

        .kpi-trend.up { background: var(--green-bg); color: var(--green); }
        .kpi-trend.down { background: rgba(255,68,68,0.1); color: var(--accent); }

        .kpi-value { 
            font-size: 30px; 
            font-weight: 800; 
            color: #fff;
            letter-spacing: -0.5px;
            margin-bottom: 6px;
            transition: all 0.3s ease;
        }

        .kpi-card:hover .kpi-value {
            transform: scale(1.02);
            text-shadow: 0 0 20px rgba(255,255,255,0.1);
        }

        .kpi-label { 
            color: var(--text-secondary); 
            font-size: 14px; 
            font-weight: 500;
        }

        .kpi-sub {
            color: var(--text-muted);
            font-size: 12px;
            margin-top: 8px;
            font-weight: 500;
        }

        .charts-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            margin-bottom: 24px;
        }

        @media (max-width: 1200px) { .charts-grid { grid-template-columns: 1fr; } }

        .chart-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 24px;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            opacity: 0;
            transform: translateY(40px) scale(0.97);
        }

        .chart-card.visible {
            opacity: 1;
            transform: translateY(0) scale(1);
        }

        .chart-card:hover {
            border-color: rgba(255,255,255,0.08);
            box-shadow: 0 8px 32px rgba(0,0,0,0.4);
            transform: translateY(-2px);
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .chart-title {
            font-size: 16px;
            font-weight: 700;
            color: #fff;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .chart-title i {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            background: rgba(255,68,68,0.1);
            color: var(--accent);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            transition: all 0.3s ease;
        }

        .chart-card:hover .chart-title i {
            transform: rotate(10deg) scale(1.1);
            box-shadow: 0 0 15px rgba(255,68,68,0.2);
        }

        .chart-filters {
            display: flex;
            gap: 6px;
        }

        .chart-filter {
            padding: 6px 14px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: none;
            color: var(--text-secondary);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .chart-filter:hover, .chart-filter.active {
            background: var(--accent);
            color: #fff;
            border-color: var(--accent);
            box-shadow: 0 0 15px rgba(255,68,68,0.3);
            transform: translateY(-1px);
        }

        .chart-container { position: relative; height: 320px; }
        .chart-container-sm { position: relative; height: 260px; }
        .chart-container-lg { position: relative; height: 380px; }

        .secondary-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 20px;
            margin-bottom: 24px;
        }

        @media (max-width: 1200px) { .secondary-grid { grid-template-columns: 1fr 1fr; } }
        @media (max-width: 768px) { .secondary-grid { grid-template-columns: 1fr; } }

        .bottom-grid {
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 20px;
        }

        @media (max-width: 1200px) { .bottom-grid { grid-template-columns: 1fr; } }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            text-align: left;
            padding: 14px 16px;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--text-muted);
            font-weight: 700;
            border-bottom: 1px solid rgba(255,255,255,0.06);
        }

        .data-table td {
            padding: 14px 16px;
            font-size: 13px;
            border-bottom: 1px solid rgba(255,255,255,0.04);
            color: var(--text-secondary);
            transition: all 0.2s ease;
        }

        .data-table tr {
            opacity: 0;
            transform: translateX(-20px);
            animation: slideInRight 0.4s ease forwards;
        }

        .data-table tr:nth-child(1) { animation-delay: 0.05s; }
        .data-table tr:nth-child(2) { animation-delay: 0.1s; }
        .data-table tr:nth-child(3) { animation-delay: 0.15s; }
        .data-table tr:nth-child(4) { animation-delay: 0.2s; }
        .data-table tr:nth-child(5) { animation-delay: 0.25s; }
        .data-table tr:nth-child(6) { animation-delay: 0.3s; }
        .data-table tr:nth-child(7) { animation-delay: 0.35s; }
        .data-table tr:nth-child(8) { animation-delay: 0.4s; }
        .data-table tr:nth-child(9) { animation-delay: 0.45s; }
        .data-table tr:nth-child(10) { animation-delay: 0.5s; }

        .data-table tr:hover td {
            background: rgba(255,255,255,0.02);
            color: #fff;
            transform: translateX(4px);
        }

        .data-table tr:last-child td { border-bottom: none; }

        .invoice-badge {
            background: rgba(255,68,68,0.1);
            color: var(--accent);
            padding: 5px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
            font-family: 'Courier New', monospace;
            transition: all 0.3s ease;
        }

        .data-table tr:hover .invoice-badge {
            background: rgba(255,68,68,0.2);
            box-shadow: 0 0 10px rgba(255,68,68,0.15);
        }

        .amount-badge {
            color: var(--green);
            font-weight: 700;
            font-size: 13px;
            transition: all 0.3s ease;
        }

        .data-table tr:hover .amount-badge {
            transform: scale(1.05);
        }

        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 8px;
            animation: pulse 2s infinite;
        }

        .status-dot.success { background: var(--green); box-shadow: 0 0 8px var(--green); }

        .heatmap-container {
            display: flex;
            align-items: flex-end;
            gap: 3px;
            height: 120px;
            padding: 10px 0;
        }

        .heatmap-bar {
            flex: 1;
            border-radius: 3px 3px 0 0;
            min-height: 4px;
            transition: all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            cursor: pointer;
            position: relative;
            opacity: 0;
            transform: scaleY(0);
            transform-origin: bottom;
        }

        .heatmap-bar.visible {
            opacity: 1;
            transform: scaleY(1);
        }

        .heatmap-bar:hover {
            opacity: 0.8;
            transform: scaleY(1.1);
            filter: brightness(1.3);
        }

        .heatmap-labels {
            display: flex;
            justify-content: space-between;
            margin-top: 8px;
            font-size: 10px;
            color: var(--text-muted);
        }

        .progress-item {
            margin-bottom: 16px;
            opacity: 0;
            transform: translateX(-20px);
            animation: slideInRight 0.4s ease forwards;
        }

        .progress-item:nth-child(1) { animation-delay: 0.1s; }
        .progress-item:nth-child(2) { animation-delay: 0.15s; }
        .progress-item:nth-child(3) { animation-delay: 0.2s; }
        .progress-item:nth-child(4) { animation-delay: 0.25s; }
        .progress-item:nth-child(5) { animation-delay: 0.3s; }
        .progress-item:nth-child(6) { animation-delay: 0.35s; }
        .progress-item:nth-child(7) { animation-delay: 0.4s; }

        .progress-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 12px;
        }

        .progress-header span:first-child { color: var(--text-secondary); font-weight: 500; }
        .progress-header span:last-child { color: #fff; font-weight: 600; }

        .progress-bar {
            height: 6px;
            background: rgba(255,255,255,0.05);
            border-radius: 3px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            border-radius: 3px;
            width: 0%;
            transition: width 1.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            background: linear-gradient(90deg, var(--accent), #ff6b6b);
            position: relative;
            overflow: hidden;
        }

        .progress-fill::after {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            animation: shimmer 2s infinite;
        }

        .stats-row {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-top: 20px;
        }

        .stat-mini {
            text-align: center;
            padding: 16px 10px;
            background: rgba(255,255,255,0.02);
            border-radius: 12px;
            border: 1px solid rgba(255,255,255,0.04);
            transition: all 0.3s ease;
            opacity: 0;
            transform: translateY(20px);
        }

        .stat-mini.visible {
            opacity: 1;
            transform: translateY(0);
        }

        .stat-mini:hover {
            border-color: rgba(255,68,68,0.2);
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.3);
        }

        .stat-mini-value {
            font-size: 22px;
            font-weight: 800;
            color: #fff;
            margin-bottom: 4px;
            transition: all 0.3s ease;
        }

        .stat-mini:hover .stat-mini-value {
            transform: scale(1.1);
        }

        .stat-mini-label {
            font-size: 11px;
            color: var(--text-muted);
            font-weight: 500;
        }

        .menu-toggle {
            display: none;
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 200;
            width: 40px;
            height: 40px;
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 10px;
            color: #fff;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .menu-toggle:hover {
            border-color: var(--accent);
            box-shadow: 0 0 15px rgba(255,68,68,0.2);
        }

        @media (max-width: 1024px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0; padding: 20px; }
            .menu-toggle { display: flex; }
            .kpi-grid { grid-template-columns: repeat(2, 1fr); }
        }

        @media (max-width: 640px) {
            .kpi-grid { grid-template-columns: 1fr; }
            .charts-grid { grid-template-columns: 1fr; }
            .secondary-grid { grid-template-columns: 1fr; }
            .bottom-grid { grid-template-columns: 1fr; }
        }

        /* ─── KEYFRAME ANIMATIONS ─── */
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

        @keyframes pulse {
            0%, 100% { opacity: 1; box-shadow: 0 0 8px var(--green); }
            50% { opacity: 0.6; box-shadow: 0 0 15px var(--green); }
        }

        @keyframes shimmer {
            0% { left: -100%; }
            100% { left: 100%; }
        }

        @keyframes countUp {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-5px); }
        }

        @keyframes glowPulse {
            0%, 100% { box-shadow: 0 0 20px rgba(255,68,68,0.3); }
            50% { box-shadow: 0 0 40px rgba(255,68,68,0.5); }
        }

        @keyframes rotateIn {
            from { opacity: 0; transform: rotate(-180deg) scale(0.5); }
            to { opacity: 1; transform: rotate(0) scale(1); }
        }

        .animate-in {
            animation: fadeInUp 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
        }

        .animate-scale {
            animation: scaleIn 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
        }

        .animate-slide-right {
            animation: slideInRight 0.5s ease forwards;
        }

        .delay-1 { animation-delay: 0.1s; opacity: 0; }
        .delay-2 { animation-delay: 0.2s; opacity: 0; }
        .delay-3 { animation-delay: 0.3s; opacity: 0; }
        .delay-4 { animation-delay: 0.4s; opacity: 0; }
        .delay-5 { animation-delay: 0.5s; opacity: 0; }
        .delay-6 { animation-delay: 0.6s; opacity: 0; }

        /* Counter animation class */
        .counter-value {
            display: inline-block;
            transition: all 0.3s ease;
        }

        /* Chart canvas animation */
        canvas {
            transition: all 0.3s ease;
        }

        .chart-card:hover canvas {
            transform: scale(1.01);
        }

        /* Loading shimmer for charts */
        .chart-loading {
            background: linear-gradient(90deg, var(--bg-card) 25%, #1a1a1a 50%, var(--bg-card) 75%);
            background-size: 200% 100%;
            animation: chartShimmer 1.5s infinite;
        }

        @keyframes chartShimmer {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }
    </style>
</head>
<body>
    <button class="menu-toggle animate-scale" onclick="document.querySelector('.sidebar').classList.toggle('open')">
        <i class="fas fa-bars"></i>
    </button>

    <?php include '../includes/admin_sidebar.php'; ?>

    <div class="main-content">
        <div class="header animate-in">
            <div class="header-left">
                <h1>Dashboard</h1>
            </div>
            <div class="header-actions">
                <div class="notification-wrapper">
                    <div class="notification-btn" onclick="toggleNotifications()">
                        <i class="fas fa-bell"></i>
                        <?php if ($low_stock > 0): ?><span class="notification-dot"></span><?php endif; ?>
                    </div>
                    <div class="notification-dropdown" id="notificationDropdown">
                        <div class="notification-header">
                            <span>Notifications</span>
                            <span style="font-size: 12px; color: var(--text-muted); font-weight: 500;">
                                <?php echo ($low_stock + $out_of_stock); ?> alerts
                            </span>
                        </div>
                        <div class="notification-list">
                            <?php if ($low_stock > 0): ?>
                            <div class="notification-item">
                                <i class="fas fa-exclamation-triangle notif-icon-yellow"></i>
                                <div class="notif-content">
                                    <div class="notif-title">Low Stock Alert</div>
                                    <div class="notif-desc"><?php echo $low_stock; ?> product(s) running low</div>
                                </div>
                                <a href="products.php" style="font-size: 11px; color: var(--accent); text-decoration: none; white-space: nowrap;">View</a>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($out_of_stock > 0): ?>
                            <div class="notification-item">
                                <i class="fas fa-times-circle notif-icon-red"></i>
                                <div class="notif-content">
                                    <div class="notif-title">Out of Stock</div>
                                    <div class="notif-desc"><?php echo $out_of_stock; ?> product(s) out of stock</div>
                                </div>
                                <a href="products.php" style="font-size: 11px; color: var(--accent); text-decoration: none; white-space: nowrap;">View</a>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($low_stock == 0 && $out_of_stock == 0): ?>
                            <div class="notification-empty">
                                <i class="fas fa-check-circle" style="font-size: 24px; color: var(--green); margin-bottom: 8px; display: block;"></i>
                                All stock levels are normal
                            </div>
                            <?php endif; ?>
                            
                            <div class="notification-item">
                                <i class="fas fa-chart-line notif-icon-green"></i>
                                <div class="notif-content">
                                    <div class="notif-title">Daily Summary</div>
                                    <div class="notif-desc">Rs <?php echo number_format($sales_today, 2); ?> sales today</div>
                                </div>
                                <span class="notif-time">Today</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="user-badge animate-scale delay-2">
                    <i class="fas fa-user-shield"></i>
                    <?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?>
                </div>
            </div>
        </div>

        <div class="kpi-grid">
            <div class="kpi-card red" data-delay="0">
                <div class="kpi-header">
                    <div class="kpi-icon red"><i class="fas fa-rupee-sign"></i></div>
                    <div class="kpi-trend <?php echo $sales_trend_up ? 'up' : 'down'; ?>">
                        <i class="fas fa-arrow-<?php echo $sales_trend_up ? 'up' : 'down'; ?>"></i>
                        <?php echo abs($sales_trend); ?>%
                    </div>
                </div>
                <div class="kpi-value counter" data-target="<?php echo $sales_today; ?>" data-prefix="Rs " data-decimals="2">Rs 0.00</div>
                <div class="kpi-label">Today's Sales</div>
                <div class="kpi-sub"><?php echo $today_bills; ?> bills generated today</div>
            </div>

            <div class="kpi-card green" data-delay="150">
                <div class="kpi-header">
                    <div class="kpi-icon green"><i class="fas fa-chart-line"></i></div>
                    <div class="kpi-trend <?php echo $monthly_trend_up ? 'up' : 'down'; ?>">
                        <i class="fas fa-arrow-<?php echo $monthly_trend_up ? 'up' : 'down'; ?>"></i>
                        <?php echo abs($monthly_trend); ?>%
                    </div>
                </div>
                <div class="kpi-value counter" data-target="<?php echo $monthly_revenue; ?>" data-prefix="Rs " data-decimals="2">Rs 0.00</div>
                <div class="kpi-label">Monthly Revenue</div>
                <div class="kpi-sub"><?php echo $monthly_bills; ?> bills this month</div>
            </div>

            <div class="kpi-card blue" data-delay="300">
                <div class="kpi-header">
                    <div class="kpi-icon blue"><i class="fas fa-shopping-bag"></i></div>
                    <div class="kpi-trend up">
                        <i class="fas fa-arrow-up"></i> All Time
                    </div>
                </div>
                <div class="kpi-value counter" data-target="<?php echo $total_revenue; ?>" data-prefix="Rs " data-decimals="2">Rs 0.00</div>
                <div class="kpi-label">Total Revenue</div>
                <div class="kpi-sub"><?php echo $total_bills; ?> total transactions</div>
            </div>

            <div class="kpi-card purple" data-delay="450">
                <div class="kpi-header">
                    <div class="kpi-icon purple"><i class="fas fa-calculator"></i></div>
                    <div class="kpi-trend up">
                        <i class="fas fa-chart-pie"></i> Avg
                    </div>
                </div>
                <div class="kpi-value counter" data-target="<?php echo $avg_order; ?>" data-prefix="Rs " data-decimals="2">Rs 0.00</div>
                <div class="kpi-label">Average Order Value</div>
                <div class="kpi-sub">Per transaction average</div>
            </div>
        </div>

        <div class="charts-grid">
            <div class="chart-card" data-delay="200">
                <div class="chart-header">
                    <div class="chart-title">
                        <i class="fas fa-chart-area"></i>
                        Sales Trend (Last 30 Days)
                    </div>
                    <div class="chart-filters">
                        <button class="chart-filter active" onclick="switchChartData(this, 'revenue')">Revenue</button>
                        <button class="chart-filter" onclick="switchChartData(this, 'orders')">Orders</button>
                    </div>
                </div>
                <div class="chart-container-lg">
                    <canvas id="salesTrendChart"></canvas>
                </div>
            </div>

            <div class="chart-card" data-delay="350">
                <div class="chart-header">
                    <div class="chart-title">
                        <i class="fas fa-boxes" style="background: rgba(0,230,118,0.1); color: var(--green);"></i>
                        Stock Status
                    </div>
                </div>
                <div class="chart-container-sm" style="height: 200px;">
                    <canvas id="stockChart"></canvas>
                </div>
                <div class="stats-row">
                    <div class="stat-mini" data-delay="500">
                        <div class="stat-mini-value" style="color: var(--green);"><?php echo $stock_normal; ?></div>
                        <div class="stat-mini-label">Normal</div>
                    </div>
                    <div class="stat-mini" data-delay="600">
                        <div class="stat-mini-value" style="color: var(--yellow);"><?php echo $stock_low; ?></div>
                        <div class="stat-mini-label">Low</div>
                    </div>
                    <div class="stat-mini" data-delay="700">
                        <div class="stat-mini-value" style="color: var(--accent);"><?php echo $stock_out; ?></div>
                        <div class="stat-mini-label">Out</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="secondary-grid">
            <div class="chart-card" data-delay="300">
                <div class="chart-header">
                    <div class="chart-title">
                        <i class="fas fa-trophy" style="background: rgba(255,145,0,0.1); color: var(--orange);"></i>
                        Top Selling Products
                    </div>
                </div>
                <div class="chart-container">
                    <canvas id="topProductsChart"></canvas>
                </div>
            </div>

            <div class="chart-card" data-delay="450">
                <div class="chart-header">
                    <div class="chart-title">
                        <i class="fas fa-tags" style="background: rgba(224,64,251,0.1); color: var(--purple);"></i>
                        Revenue by Category
                    </div>
                </div>
                <div class="chart-container-sm">
                    <canvas id="categoryChart"></canvas>
                </div>
            </div>

            <div class="chart-card" data-delay="600">
                <div class="chart-header">
                    <div class="chart-title">
                        <i class="fas fa-clock" style="background: rgba(0,176,255,0.1); color: var(--blue);"></i>
                        Today's Hourly Activity
                    </div>
                </div>
                <div style="padding: 10px 0;">
                    <div class="heatmap-container" id="hourlyHeatmap"></div>
                    <div class="heatmap-labels">
                        <span>00:00</span>
                        <span>06:00</span>
                        <span>12:00</span>
                        <span>18:00</span>
                        <span>23:00</span>
                    </div>
                </div>
                <div class="stats-row" style="margin-top: 16px;">
                    <div class="stat-mini" data-delay="700">
                        <div class="stat-mini-value" style="color: var(--blue);">Rs <?php echo number_format($today_gst, 2); ?></div>
                        <div class="stat-mini-label">GST Today</div>
                    </div>
                    <div class="stat-mini" data-delay="800">
                        <div class="stat-mini-value" style="color: var(--purple);">Rs <?php echo number_format($total_gst, 2); ?></div>
                        <div class="stat-mini-label">GST This Year</div>
                    </div>
                    <div class="stat-mini" data-delay="900">
                        <div class="stat-mini-value" style="color: var(--green);"><?php echo $total_products; ?></div>
                        <div class="stat-mini-label">Products</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="bottom-grid">
            <div class="chart-card" data-delay="500">
                <div class="chart-header">
                    <div class="chart-title">
                        <i class="fas fa-receipt" style="background: rgba(255,145,0,0.1); color: var(--orange);"></i>
                        Recent Transactions
                    </div>
                    <a href="billing.php" style="color: var(--accent); font-size: 12px; font-weight: 600; text-decoration: none; transition: all 0.3s;">
                        View All <i class="fas fa-arrow-right" style="margin-left: 4px; transition: transform 0.3s;"></i>
                    </a>
                </div>
                <div style="overflow-x: auto;">
                    <table class="data-table" id="transactionsTable">
                        <thead>
                            <tr>
                                <th>Invoice</th>
                                <th>Customer</th>
                                <th>Amount</th>
                                <th>Date & Time</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_transactions as $tx): ?>
                            <tr>
                                <td><span class="invoice-badge"><?php echo htmlspecialchars($tx['invoice_no']); ?></span></td>
                                <td><?php echo htmlspecialchars($tx['customer_name'] ?: 'Walk-in'); ?></td>
                                <td><span class="amount-badge">Rs <?php echo number_format($tx['grand_total'], 2); ?></span></td>
                                <td><?php echo date('M j, Y g:i A', strtotime($tx['created_at'])); ?></td>
                                <td><span class="status-dot success"></span>Completed</td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($recent_transactions)): ?>
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 40px; color: var(--text-muted);">
                                    <i class="fas fa-inbox" style="font-size: 32px; margin-bottom: 12px; display: block; animation: float 3s ease infinite;"></i>
                                    No transactions yet
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="chart-card" data-delay="650">
                <div class="chart-header">
                    <div class="chart-title">
                        <i class="fas fa-calendar-alt" style="background: rgba(0,230,118,0.08); color: var(--green);"></i>
                        Monthly Performance
                    </div>
                </div>
                <div class="chart-container-sm" style="height: 180px; margin-bottom: 20px;">
                    <canvas id="monthlyChart"></canvas>
                </div>

                <div style="border-top: 1px solid rgba(255,255,255,0.04); padding-top: 20px;">
                    <div class="chart-header" style="margin-bottom: 16px;">
                        <div class="chart-title" style="font-size: 13px;">
                            <i class="fas fa-bullseye" style="background: rgba(255,145,0,0.1); color: var(--orange); width: 28px; height: 28px; font-size: 12px;"></i>
                            Weekly Sales Breakdown
                        </div>
                    </div>
                    <?php 
                    $max_week = max($week_sales) ?: 1;
                    $week_days = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
                    for ($i = 0; $i < 7; $i++): 
                        $pct = ($week_sales[$i] / $max_week) * 100;
                        $day_name = $week_labels[$i] ?? $week_days[$i];
                    ?>
                    <div class="progress-item">
                        <div class="progress-header">
                            <span><?php echo $day_name; ?></span>
                            <span>Rs <?php echo number_format($week_sales[$i], 0); ?> (<?php echo $week_orders[$i]; ?> orders)</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" data-width="<?php echo $pct; ?>%" style="width: 0%;"></div>
                        </div>
                    </div>
                    <?php endfor; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // ─── INTERSECTION OBSERVER FOR SCROLL ANIMATIONS ───
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const delay = entry.target.dataset.delay || 0;
                    setTimeout(() => {
                        entry.target.classList.add('visible');
                    }, delay);
                    observer.unobserve(entry.target);
                }
            });
        }, observerOptions);

        // Observe all animated elements
        document.querySelectorAll('.kpi-card, .chart-card, .stat-mini').forEach(el => {
            observer.observe(el);
        });

        // ─── COUNTER ANIMATION ───
        function animateCounter(element) {
            const target = parseFloat(element.dataset.target);
            const prefix = element.dataset.prefix || '';
            const suffix = element.dataset.suffix || '';
            const decimals = parseInt(element.dataset.decimals) || 0;
            const duration = 2000;
            const startTime = performance.now();

            function update(currentTime) {
                const elapsed = currentTime - startTime;
                const progress = Math.min(elapsed / duration, 1);
                
                // Easing function (ease-out-expo)
                const easeOut = 1 - Math.pow(1 - progress, 3);
                const current = target * easeOut;
                
                element.textContent = prefix + current.toLocaleString('en-IN', {
                    minimumFractionDigits: decimals,
                    maximumFractionDigits: decimals
                }) + suffix;

                if (progress < 1) {
                    requestAnimationFrame(update);
                }
            }

            requestAnimationFrame(update);
        }

        // ─── CHART CONFIGURATION WITH ANIMATIONS ───
        Chart.defaults.color = '#666';
        Chart.defaults.font.family = 'Inter, sans-serif';
        Chart.defaults.font.size = 11;
        Chart.defaults.borderColor = 'rgba(255,255,255,0.03)';
        Chart.defaults.animation.duration = 2000;
        Chart.defaults.animation.easing = 'easeOutQuart';

        // Sales Trend Chart with dynamic animation
        const salesCtx = document.getElementById('salesTrendChart').getContext('2d');
        const salesGradient = salesCtx.createLinearGradient(0, 0, 0, 400);
        salesGradient.addColorStop(0, 'rgba(255, 68, 68, 0.25)');
        salesGradient.addColorStop(1, 'rgba(255, 68, 68, 0)');

        let salesChart = new Chart(salesCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($days_labels); ?>,
                datasets: [{
                    label: 'Revenue (Rs)',
                    data: <?php echo json_encode($sales_data); ?>,
                    borderColor: '#f80101',
                    backgroundColor: salesGradient,
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#fc0404',
                    pointBorderColor: '#0a0a0a',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 8,
                    pointHoverBackgroundColor: '#fff',
                    pointHoverBorderColor: '#f70303',
                    pointHoverBorderWidth: 3,
                    animation: {
                        duration: 2500,
                        easing: 'easeOutQuart',
                        delay: (context) => context.dataIndex * 50
                    }
                }, {
                    label: 'Orders',
                    data: <?php echo json_encode($orders_data); ?>,
                    borderColor: '#00b0ff',
                    backgroundColor: 'transparent',
                    borderWidth: 2,
                    tension: 0.4,
                    fill: false,
                    pointBackgroundColor: '#00b0ff',
                    pointBorderColor: '#0a0a0a',
                    pointBorderWidth: 2,
                    pointRadius: 3,
                    pointHoverRadius: 6,
                    yAxisID: 'y1',
                    animation: {
                        duration: 2500,
                        easing: 'easeOutQuart',
                        delay: (context) => context.dataIndex * 50 + 500
                    }
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 20,
                            font: { size: 12, weight: 600 }
                        }
                    },
                    tooltip: {
                        backgroundColor: '#1a1a1a',
                        titleColor: '#fff',
                        bodyColor: '#888',
                        borderColor: 'rgba(255,255,255,0.1)',
                        borderWidth: 1,
                        padding: 14,
                        cornerRadius: 10,
                        displayColors: true,
                        callbacks: {
                            label: function(context) {
                                if (context.dataset.label.includes('Revenue')) {
                                    return context.dataset.label + ': Rs ' + context.parsed.y.toLocaleString();
                                }
                                return context.dataset.label + ': ' + context.parsed.y;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(255,255,255,0.03)' },
                        ticks: {
                            color: '#555',
                            callback: v => 'Rs ' + (v >= 1000 ? (v/1000).toFixed(1) + 'k' : v)
                        }
                    },
                    y1: {
                        position: 'right',
                        beginAtZero: true,
                        grid: { display: false },
                        ticks: { color: '#555', display: false }
                    },
                    x: {
                        grid: { display: false },
                        ticks: {
                            color: '#555',
                            maxTicksLimit: 10
                        }
                    }
                },
                animation: {
                    onComplete: function() {
                        // Trigger counter animations after chart loads
                        document.querySelectorAll('.counter').forEach(counter => {
                            animateCounter(counter);
                        });
                    }
                }
            }
        });

        // Stock Chart with rotation animation
        const stockChart = new Chart(document.getElementById('stockChart'), {
            type: 'doughnut',
            data: {
                labels: ['Normal Stock', 'Low Stock', 'Out of Stock'],
                datasets: [{
                    data: [<?php echo "$stock_normal, $stock_low, $stock_out"; ?>],
                    backgroundColor: ['#0bf232', '#ffd600', '#fd0505'],
                    borderWidth: 0,
                    hoverOffset: 15,
                    animation: {
                        animateRotate: true,
                        animateScale: true,
                        duration: 2000,
                        easing: 'easeOutQuart'
                    }
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 18,
                            font: { size: 12 }
                        }
                    },
                    tooltip: {
                        backgroundColor: '#1a1a1a',
                        borderColor: 'rgba(255,255,255,0.1)',
                        borderWidth: 1,
                        padding: 14,
                        cornerRadius: 10
                    }
                },
                animation: {
                    animateRotate: true,
                    animateScale: true,
                    duration: 2500,
                    easing: 'easeOutQuart'
                }
            }
        });

        // Top Products Chart with staggered bar animation
        const topProductsChart = new Chart(document.getElementById('topProductsChart'), {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($top_products_labels); ?>,
                datasets: [{
                    label: 'Units Sold',
                    data: <?php echo json_encode($top_products_data); ?>,
                    backgroundColor: <?php echo json_encode($top_products_colors); ?>,
                    borderRadius: 8,
                    borderSkipped: false,
                    barThickness: 28,
                    animation: {
                        duration: 2000,
                        easing: 'easeOutQuart',
                        delay: (context) => context.dataIndex * 100
                    }
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#1a1a1a',
                        borderColor: 'rgba(255,255,255,0.1)',
                        borderWidth: 1,
                        padding: 14,
                        cornerRadius: 10
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        grid: { color: 'rgba(255,255,255,0.03)' },
                        ticks: { color: '#555' }
                    },
                    y: {
                        grid: { display: false },
                        ticks: {
                            color: '#888',
                            font: { size: 12, weight: 500 }
                        }
                    }
                }
            }
        });

        // Category Chart with fade animation
        const categoryChart = new Chart(document.getElementById('categoryChart'), {
            type: 'polarArea',
            data: {
                labels: <?php echo json_encode($category_labels); ?>,
                datasets: [{
                    data: <?php echo json_encode($category_data); ?>,
                    backgroundColor: [
                        'rgb(6, 240, 17)',
                        'rgb(252, 2, 2)',
                        'rgba(255, 145, 0, 0.8)',
                        'rgba(0, 176, 255, 0.8)',
                        'rgba(224, 64, 251, 0.8)',
                        'rgba(3, 255, 32, 0.92)',
                        'rgba(255, 234, 0, 0.8)'
                    ],
                    borderWidth: 0,
                    animation: {
                        duration: 2000,
                        easing: 'easeOutQuart',
                        delay: (context) => context.dataIndex * 80
                    }
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 14,
                            font: { size: 11 },
                            color: '#888'
                        }
                    },
                    tooltip: {
                        backgroundColor: '#1a1a1a',
                        borderColor: 'rgba(255,255,255,0.1)',
                        borderWidth: 1,
                        padding: 14,
                        cornerRadius: 10,
                        callbacks: {
                            label: function(context) {
                                return 'Revenue: Rs ' + context.parsed.toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    r: {
                        grid: { color: 'rgba(255,255,255,0.05)' },
                        ticks: { display: false, backdropColor: 'transparent' }
                    }
                }
            }
        });

        // Monthly Chart with grow animation
        const monthlyChart = new Chart(document.getElementById('monthlyChart'), {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($month_labels); ?>,
                datasets: [{
                    label: 'Revenue',
                    data: <?php echo json_encode($monthly_sales); ?>,
                    backgroundColor: function(context) {
                        const val = context.raw;
                        const max = Math.max(...<?php echo json_encode($monthly_sales); ?>);
                        const alpha = max > 0 ? 0.4 + (val / max) * 0.6 : 0.3;
                        return `rgba(0, 230, 118, ${alpha})`;
                    },
                    borderRadius: 6,
                    borderSkipped: false,
                    barThickness: 20,
                    animation: {
                        duration: 2000,
                        easing: 'easeOutQuart',
                        delay: (context) => context.dataIndex * 60
                    }
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#1a1a1a',
                        borderColor: 'rgba(255,255,255,0.1)',
                        borderWidth: 1,
                        padding: 14,
                        cornerRadius: 10,
                        callbacks: {
                            label: function(context) {
                                return 'Revenue: Rs ' + context.parsed.y.toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(255,255,255,0.03)' },
                        ticks: {
                            color: '#555',
                            callback: v => v >= 1000 ? (v/1000).toFixed(0) + 'k' : v
                        }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: '#555', font: { size: 11 } }
                    }
                }
            }
        });

        // ─── HOURLY HEATMAP WITH ANIMATED BARS ───
        const hourlyData = <?php echo json_encode($hourly_data); ?>;
        const maxHourly = Math.max(...hourlyData) || 1;
        const heatmapContainer = document.getElementById('hourlyHeatmap');

        hourlyData.forEach((val, idx) => {
            const bar = document.createElement('div');
            bar.className = 'heatmap-bar';
            const intensity = val / maxHourly;
            const height = Math.max(intensity * 100, 4);
            const opacity = 0.2 + (intensity * 0.8);
            bar.style.height = height + '%';
            bar.style.background = `rgba(0, 176, 255, ${opacity})`;
            bar.title = `${String(idx).padStart(2,'0')}:00 - Rs ${val.toLocaleString()}`;
            heatmapContainer.appendChild(bar);
            
            // Staggered animation
            setTimeout(() => {
                bar.classList.add('visible');
            }, idx * 30 + 800);
        });

        // ─── PROGRESS BARS ANIMATION ───
        setTimeout(() => {
            document.querySelectorAll('.progress-fill').forEach(bar => {
                bar.style.width = bar.dataset.width;
            });
        }, 1000);

        // ─── CHART FILTER SWITCHING ───
        function switchChartData(btn, type) {
            btn.parentElement.querySelectorAll('.chart-filter').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            
            // Animate chart update
            if (type === 'orders') {
                salesChart.data.datasets[0].hidden = true;
                salesChart.data.datasets[1].hidden = false;
            } else {
                salesChart.data.datasets[0].hidden = false;
                salesChart.data.datasets[1].hidden = true;
            }
            salesChart.update('active');
        }

        // ─── NOTIFICATION DROPDOWN ───
        function toggleNotifications() {
            document.getElementById('notificationDropdown').classList.toggle('show');
        }

        document.addEventListener('click', function(e) {
            const wrapper = document.querySelector('.notification-wrapper');
            if (!wrapper.contains(e.target)) {
                document.getElementById('notificationDropdown').classList.remove('show');
            }
        });

        // ─── HOVER EFFECTS FOR TABLE ROWS ───
        document.querySelectorAll('.data-table tbody tr').forEach(row => {
            row.addEventListener('mouseenter', function() {
                this.style.transition = 'all 0.3s ease';
            });
        });

        // ─── VIEW ALL LINK HOVER ───
        const viewAllLink = document.querySelector('.chart-header a');
        if (viewAllLink) {
            viewAllLink.addEventListener('mouseenter', function() {
                this.querySelector('i').style.transform = 'translateX(4px)';
            });
            viewAllLink.addEventListener('mouseleave', function() {
                this.querySelector('i').style.transform = 'translateX(0)';
            });
        }

        // ─── PARALLAX EFFECT ON SCROLL ───
        let ticking = false;
        window.addEventListener('scroll', function() {
            if (!ticking) {
                window.requestAnimationFrame(function() {
                    const scrolled = window.pageYOffset;
                    const parallax = document.querySelector('.header');
                    if (parallax) {
                        parallax.style.transform = `translateY(${scrolled * 0.1}px)`;
                    }
                    ticking = false;
                });
                ticking = true;
            }
        });
    </script>
</body>
</html>