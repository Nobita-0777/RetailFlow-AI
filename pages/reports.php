<?php
include '../includes/db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

// Sales by day (last 30 days)
$daily_sales = [];
$res = $conn->query("SELECT DATE(bill_date) as d, COALESCE(SUM(grand_total),0) as total FROM bills WHERE bill_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) GROUP BY DATE(bill_date) ORDER BY d");
while ($r = $res->fetch_assoc()) { $daily_sales[] = $r; }

// Monthly revenue
$monthly = [];
$res = $conn->query("SELECT DATE_FORMAT(bill_date,'%b %Y') as m, COALESCE(SUM(grand_total),0) as total FROM bills WHERE bill_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY DATE_FORMAT(bill_date,'%Y-%m') ORDER BY bill_date");
while ($r = $res->fetch_assoc()) { $monthly[] = $r; }

// Top products
$top_products = $conn->query("SELECT p.name, SUM(bi.quantity) as qty, SUM(bi.total) as revenue FROM bill_items bi JOIN products p ON bi.product_id=p.id GROUP BY bi.product_id ORDER BY qty DESC LIMIT 5");

// Customer count
$total_customers = $conn->query("SELECT COUNT(*) as c FROM customers")->fetch_assoc()['c'];
$total_bills = $conn->query("SELECT COUNT(*) as c FROM bills")->fetch_assoc()['c'];
$total_revenue = $conn->query("SELECT COALESCE(SUM(grand_total),0) as t FROM bills")->fetch_assoc()['t'];

// Additional stats
$today_revenue = $conn->query("SELECT COALESCE(SUM(grand_total),0) as t FROM bills WHERE DATE(bill_date) = CURDATE()")->fetch_assoc()['t'];
$avg_order = $total_bills > 0 ? $total_revenue / $total_bills : 0;

// Weekly comparison
$last_week = $conn->query("SELECT COALESCE(SUM(grand_total),0) as t FROM bills WHERE bill_date >= DATE_SUB(CURDATE(), INTERVAL 14 DAY) AND bill_date < DATE_SUB(CURDATE(), INTERVAL 7 DAY)")->fetch_assoc()['t'];
$this_week = $conn->query("SELECT COALESCE(SUM(grand_total),0) as t FROM bills WHERE bill_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)")->fetch_assoc()['t'];
$week_growth = $last_week > 0 ? (($this_week - $last_week) / $last_week) * 100 : 0;

// Category breakdown for doughnut chart
$categories = [];
$res = $conn->query("SELECT p.category, SUM(bi.total) as revenue, SUM(bi.quantity) as qty FROM bill_items bi JOIN products p ON bi.product_id=p.id GROUP BY p.category ORDER BY revenue DESC LIMIT 5");
while ($r = $res->fetch_assoc()) { $categories[] = $r; }
?>
<!DOCTYPE html>
<html>
<head>
    <title>Reports - RetailFlow AI</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        
        body { 
            background: #0a0a0a; 
            color: #ffffff; 
            min-height: 100vh; 
            overflow-x: hidden;
        }
        
        .sidebar { 
            width: 270px; 
            height: 100vh; 
            background: #0f0f0f; 
            border-right: 1px solid #1a1a1a; 
            position: fixed; 
            left: 0; 
            top: 0; 
            padding: 30px 20px; 
            overflow-y: auto; 
            z-index: 100; 
        }
        
        .brand { 
            display: flex; 
            align-items: center; 
            gap: 12px; 
            margin-bottom: 40px; 
            padding-bottom: 25px; 
            border-bottom: 1px solid #1a1a1a; 
        }
        
        .brand-logo { 
            width: 45px; 
            height: 45px; 
            background: linear-gradient(135deg, #f80202, #cc0000); 
            border-radius: 50%; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-weight: 800; 
            color: white; 
            font-size: 16px; 
            box-shadow: 0 0 20px rgba(255, 68, 68, 0.4); 
        }
        
        .brand-text h3 { 
            font-size: 18px; 
            color: #fff; 
            font-weight: 700; 
        }
        
        .brand-text span { 
            font-size: 11px; 
            color: #f50404; 
            letter-spacing: 2px; 
            text-transform: uppercase; 
            font-weight: 600; 
        }
        
        .nav-item { 
            display: flex; 
            align-items: center; 
            gap: 14px; 
            padding: 14px 18px; 
            margin-bottom: 6px; 
            border-radius: 12px; 
            color: #888; 
            text-decoration: none; 
            transition: all 0.3s; 
            font-size: 14px; 
            font-weight: 500; 
        }
        
        .nav-item:hover { 
            background: rgba(255, 68, 68, 0.08); 
            color: #fb0303; 
        }
        
        .nav-item.active { 
            background: rgba(255, 68, 68, 0.12); 
            color: #fa0404; 
            box-shadow: 0 0 15px rgba(255, 68, 68, 0.1); 
            border: 1px solid rgba(255, 68, 68, 0.15); 
        }
        
        .nav-item i { 
            font-size: 18px; 
            width: 24px; 
            text-align: center; 
        }
        
        .logout-btn { 
            margin-top: 30px; 
            padding-top: 20px; 
            border-top: 1px solid #1a1a1a; 
        }
        
        .logout-btn .nav-item { 
            color: #fa0404; 
        }
        
        .main-content { 
            margin-left: 270px; 
            padding: 35px; 
            min-height: 100vh; 
            background: #0a0a0a; 
        }
        
        /* Header */
        .header { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            margin-bottom: 35px; 
            padding-bottom: 20px; 
            border-bottom: 1px solid #1a1a1a; 
            animation: fadeInDown 0.6s ease-out;
        }
        
        .header h1 { 
            font-size: 28px; 
            font-weight: 700; 
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .header h1 i {
            color: #ff4444;
            font-size: 24px;
        }
        
        .user-badge { 
            background: rgba(255, 68, 68, 0.1); 
            color: #fa0303; 
            padding: 10px 22px; 
            border-radius: 25px; 
            font-size: 13px; 
            font-weight: 600; 
            border: 1px solid rgba(255, 68, 68, 0.25); 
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
            background: #111111; 
            border: 1px solid #1a1a1a; 
            border-radius: 16px; 
            padding: 25px; 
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
            top: 0; 
            left: 0; 
            width: 100%; 
            height: 3px; 
            background: linear-gradient(90deg, #f90101, #cc0000); 
            opacity: 0; 
            transition: opacity 0.3s; 
        }
        
        .card::after {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255,255,255,0.02), transparent);
            transform: rotate(45deg);
            transition: all 0.6s;
            opacity: 0;
        }
        
        .card:hover::before { 
            opacity: 1; 
        }
        
        .card:hover::after {
            opacity: 1;
            animation: shimmer 1s ease-in-out;
        }
        
        .card:hover { 
            border-color: rgba(255, 68, 68, 0.3); 
            box-shadow: 0 0 30px rgba(255, 68, 68, 0.1), 0 10px 40px rgba(0,0,0,0.4); 
            transform: translateY(-5px); 
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        
        .card-icon { 
            width: 48px; 
            height: 48px; 
            border-radius: 12px; 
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
            background: linear-gradient(135deg, rgba(255, 68, 68, 0.15), rgba(255, 68, 68, 0.05)); 
            color: #ff4444; 
            box-shadow: 0 4px 15px rgba(255, 68, 68, 0.15);
        }
        
        .card-icon.green { 
            background: linear-gradient(135deg, rgba(0, 230, 100, 0.15), rgba(0, 230, 100, 0.05)); 
            color: #00e664; 
            box-shadow: 0 4px 15px rgba(0, 230, 100, 0.15);
        }
        
        .card-icon.blue { 
            background: linear-gradient(135deg, rgba(0, 150, 255, 0.15), rgba(0, 150, 255, 0.05)); 
            color: #0096ff; 
            box-shadow: 0 4px 15px rgba(0, 150, 255, 0.15);
        }
        
        .card-icon.orange { 
            background: linear-gradient(135deg, rgba(255, 165, 0, 0.15), rgba(255, 165, 0, 0.05)); 
            color: #ffa500; 
            box-shadow: 0 4px 15px rgba(255, 165, 0, 0.15);
        }
        
        .card-trend {
            font-size: 11px;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        
        .trend-up {
            background: rgba(0, 230, 100, 0.1);
            color: #00e664;
        }
        
        .trend-down {
            background: rgba(255, 68, 68, 0.1);
            color: #ff4444;
        }
        
        .trend-neutral {
            background: rgba(255, 165, 0, 0.1);
            color: #ffa500;
        }
        
        .card h3 { 
            font-size: 32px; 
            font-weight: 700; 
            margin-bottom: 4px; 
            color: #fff;
            letter-spacing: -0.5px;
        }
        
        .card p { 
            color: #666; 
            font-size: 13px; 
            font-weight: 500;
        }
        
        /* Charts Section */
        .charts-row {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 25px;
            margin-bottom: 25px;
        }
        
        .charts-row-bottom {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-bottom: 25px;
        }
        
        @media (max-width: 1200px) {
            .charts-row, .charts-row-bottom {
                grid-template-columns: 1fr;
            }
        }
        
        .chart-container { 
            background: #111111; 
            border: 1px solid #1a1a1a; 
            border-radius: 16px; 
            padding: 25px; 
            height: 380px; 
            position: relative;
            overflow: hidden;
            animation: fadeInUp 0.7s ease-out both;
        }
        
        .chart-container:nth-child(1) { animation-delay: 0.3s; }
        .chart-container:nth-child(2) { animation-delay: 0.4s; }
        
        .chart-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(255,68,68,0.3), transparent);
        }
        
        .section-title { 
            font-size: 15px; 
            font-weight: 700; 
            margin-bottom: 20px; 
            color: #fff;
            display: flex;
            align-items: center;
            gap: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .section-title i {
            color: #ff4444;
            font-size: 16px;
        }
        
        /* Table Section */
        .table-section {
            background: #111111;
            border: 1px solid #1a1a1a;
            border-radius: 16px;
            padding: 25px;
            animation: fadeInUp 0.8s ease-out 0.5s both;
            position: relative;
            overflow: hidden;
        }
        
        .table-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(255,68,68,0.3), transparent);
        }
        
        .data-table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 10px; 
        }
        
        .data-table th { 
            background: rgba(255, 68, 68, 0.06); 
            color: #ff4444; 
            padding: 16px; 
            text-align: left; 
            font-weight: 600; 
            font-size: 12px; 
            text-transform: uppercase; 
            letter-spacing: 0.5px; 
            border-bottom: 2px solid rgba(255, 68, 68, 0.1); 
        }
        
        .data-table td { 
            padding: 16px; 
            border-bottom: 1px solid #1a1a1a; 
            color: #ccc; 
            font-size: 14px; 
            transition: all 0.3s;
        }
        
        .data-table tbody tr {
            animation: fadeInLeft 0.5s ease-out both;
            opacity: 0;
        }
        
        .data-table tbody tr:nth-child(1) { animation-delay: 0.1s; }
        .data-table tbody tr:nth-child(2) { animation-delay: 0.2s; }
        .data-table tbody tr:nth-child(3) { animation-delay: 0.3s; }
        .data-table tbody tr:nth-child(4) { animation-delay: 0.4s; }
        .data-table tbody tr:nth-child(5) { animation-delay: 0.5s; }
        
        .data-table tbody tr:hover td { 
            background: rgba(255, 68, 68, 0.03); 
            color: #fff; 
        }
        
        .rank-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 13px;
            margin-right: 12px;
            transition: all 0.3s;
        }
        
        .rank-1 { background: linear-gradient(135deg, #ffd700, #ffaa00); color: #000; box-shadow: 0 4px 15px rgba(255, 215, 0, 0.3); }
        .rank-2 { background: linear-gradient(135deg, #c0c0c0, #a0a0a0); color: #000; box-shadow: 0 4px 15px rgba(192, 192, 192, 0.3); }
        .rank-3 { background: linear-gradient(135deg, #cd7f32, #b87333); color: #fff; box-shadow: 0 4px 15px rgba(205, 127, 50, 0.3); }
        .rank-other { background: #1a1a1a; color: #888; }
        
        .product-name {
            display: flex;
            align-items: center;
            font-weight: 600;
        }
        
        .revenue-cell {
            font-weight: 700;
            color: #00e664;
            font-size: 15px;
        }
        
        .qty-cell {
            font-weight: 600;
            color: #0096ff;
        }
        
        .progress-bar {
            width: 100%;
            height: 6px;
            background: #1a1a1a;
            border-radius: 3px;
            overflow: hidden;
            margin-top: 8px;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #ff4444, #ff6666);
            border-radius: 3px;
            transition: width 1.5s ease-out;
        }
        
        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes fadeInLeft {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        @keyframes shimmer {
            0% { transform: translateX(-100%) rotate(45deg); }
            100% { transform: translateX(100%) rotate(45deg); }
        }
        
        @keyframes countUp {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: #0a0a0a;
        }
        
        ::-webkit-scrollbar-thumb {
            background: #333;
            border-radius: 4px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: #ff4444;
        }
        
        /* Chart tooltip custom */
        .chartjs-tooltip {
            background: rgba(17, 17, 17, 0.95) !important;
            border: 1px solid rgba(255, 68, 68, 0.3) !important;
            border-radius: 8px !important;
        }
    </style>
</head>
<body>
    <?php include '../includes/admin_sidebar.php'; ?>
    <div class="main-content">
        <div class="header">
            <h1><i class="fas fa-chart-bar"></i> Analytics & Reports</h1>
            <div class="user-badge"><i class="fas fa-user-shield"></i> Admin</div>
        </div>
        
        <div class="cards-grid">
            <div class="card">
                <div class="card-header">
                    <div class="card-icon red"><i class="fas fa-receipt"></i></div>
                    <div class="card-trend trend-up"><i class="fas fa-arrow-up"></i> Active</div>
                </div>
                <h3 class="counter" data-target="<?php echo $total_bills; ?>">0</h3>
                <p>Total Bills Generated</p>
            </div>
            <div class="card">
                <div class="card-header">
                    <div class="card-icon green"><i class="fas fa-rupee-sign"></i></div>
                    <div class="card-trend trend-up"><i class="fas fa-chart-line"></i> Cumulative</div>
                </div>
                <h3>Rs <span class="counter" data-target="<?php echo $total_revenue; ?>" data-decimals="2">0</span></h3>
                <p>Lifetime Revenue</p>
            </div>
            <div class="card">
                <div class="card-header">
                    <div class="card-icon blue"><i class="fas fa-users"></i></div>
                    <div class="card-trend trend-up"><i class="fas fa-user-plus"></i> Growing</div>
                </div>
                <h3 class="counter" data-target="<?php echo $total_customers; ?>">0</h3>
                <p>Registered Customers</p>
            </div>
            <div class="card">
                <div class="card-header">
                    <div class="card-icon orange"><i class="fas fa-wallet"></i></div>
                    <div class="card-trend <?php echo $today_revenue > 0 ? 'trend-up' : 'trend-neutral'; ?>">
                        <i class="fas fa-calendar-day"></i> Today
                    </div>
                </div>
                <h3>Rs <span class="counter" data-target="<?php echo $today_revenue; ?>" data-decimals="2">0</span></h3>
                <p>Today's Revenue</p>
            </div>
        </div>
        
        <div class="charts-row">
            <div class="chart-container">
                <div class="section-title"><i class="fas fa-chart-line"></i> Daily Sales Trend (Last 30 Days)</div>
                <canvas id="dailyChart"></canvas>
            </div>
            <div class="chart-container">
                <div class="section-title"><i class="fas fa-chart-pie"></i> Revenue by Category</div>
                <canvas id="categoryChart"></canvas>
            </div>
        </div>
        
        <div class="charts-row-bottom">
            <div class="chart-container">
                <div class="section-title"><i class="fas fa-chart-bar"></i> Monthly Revenue Analysis</div>
                <canvas id="monthlyChart"></canvas>
            </div>
            <div class="chart-container">
                <div class="section-title"><i class="fas fa-bullseye"></i> Sales Performance</div>
                <canvas id="performanceChart"></canvas>
            </div>
        </div>
        
        <div class="table-section">
            <div class="section-title"><i class="fas fa-trophy"></i> Top Selling Products</div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Product</th>
                        <th>Units Sold</th>
                        <th>Revenue</th>
                        <th>Performance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $rank = 1;
                    $maxQty = 0;
                    // Get max for progress bar
                    $top_products->data_seek(0);
                    while ($tp = $top_products->fetch_assoc()) {
                        if ($tp['qty'] > $maxQty) $maxQty = $tp['qty'];
                    }
                    $top_products->data_seek(0);
                    while ($tp = $top_products->fetch_assoc()): 
                        $rankClass = $rank <= 3 ? "rank-$rank" : "rank-other";
                        $rankIcon = $rank == 1 ? '<i class="fas fa-crown"></i>' : ($rank == 2 ? '<i class="fas fa-medal"></i>' : ($rank == 3 ? '<i class="fas fa-award"></i>' : $rank));
                        $percent = $maxQty > 0 ? ($tp['qty'] / $maxQty) * 100 : 0;
                    ?>
                    <tr>
                        <td>
                            <span class="rank-badge <?php echo $rankClass; ?>">
                                <?php echo $rankIcon; ?>
                            </span>
                        </td>
                        <td class="product-name"><?php echo htmlspecialchars($tp['name']); ?></td>
                        <td class="qty-cell"><?php echo number_format($tp['qty']); ?> units</td>
                        <td class="revenue-cell">Rs <?php echo number_format($tp['revenue'], 2); ?></td>
                        <td>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: 0%" data-width="<?php echo $percent; ?>%"></div>
                            </div>
                        </td>
                    </tr>
                    <?php $rank++; endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script>
        // Animated Counter Function with ease-out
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
        
        // Intersection Observer for counters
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
        
        // Progress bar animation
        const progressObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const bar = entry.target;
                    const width = bar.getAttribute('data-width');
                    setTimeout(() => {
                        bar.style.width = width;
                    }, 300);
                    progressObserver.unobserve(bar);
                }
            });
        }, { threshold: 0.5 });
        
        document.querySelectorAll('.progress-fill').forEach(bar => {
            progressObserver.observe(bar);
        });
        
        // Chart.js Global Defaults
        Chart.defaults.color = '#666';
        Chart.defaults.borderColor = '#1a1a1a';
        Chart.defaults.font.family = "'Inter', sans-serif";
        
        // Daily Sales Chart - Smooth Line with Gradient
        const dailyCtx = document.getElementById('dailyChart').getContext('2d');
        const dailyGradient = dailyCtx.createLinearGradient(0, 0, 0, 380);
        dailyGradient.addColorStop(0, 'rgba(255, 68, 68, 0.25)');
        dailyGradient.addColorStop(0.5, 'rgba(255, 68, 68, 0.08)');
        dailyGradient.addColorStop(1, 'rgba(255, 68, 68, 0)');
        
        const dailyChart = new Chart(dailyCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_column($daily_sales, 'd')); ?>,
                datasets: [{
                    label: 'Daily Sales (Rs)',
                    data: <?php echo json_encode(array_column($daily_sales, 'total')); ?>,
                    borderColor: '#ff4444',
                    backgroundColor: dailyGradient,
                    borderWidth: 3,
                    tension: 0.5,
                    fill: true,
                    pointBackgroundColor: '#ff4444',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 8,
                    pointHoverBackgroundColor: '#fff',
                    pointHoverBorderColor: '#ff4444',
                    pointHoverBorderWidth: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false
                },
                plugins: {
                    legend: {
                        display: true,
                        labels: {
                            color: '#fff',
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 20,
                            font: { size: 12, weight: 600 }
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(17, 17, 17, 0.95)',
                        titleColor: '#ff4444',
                        bodyColor: '#fff',
                        borderColor: 'rgba(255, 68, 68, 0.3)',
                        borderWidth: 1,
                        padding: 12,
                        cornerRadius: 8,
                        displayColors: false,
                        callbacks: {
                            label: function(context) {
                                return 'Sales: Rs ' + context.parsed.y.toLocaleString('en-IN', {minimumFractionDigits: 2});
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        grid: {
                            color: 'rgba(26, 26, 26, 0.5)',
                            drawBorder: false
                        },
                        ticks: {
                            color: '#666',
                            callback: function(value) {
                                return 'Rs ' + (value / 1000).toFixed(0) + 'k';
                            },
                            font: { size: 11 }
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            color: '#666',
                            maxRotation: 45,
                            font: { size: 11 }
                        }
                    }
                },
                animation: {
                    duration: 2500,
                    easing: 'easeInOutQuart'
                }
            }
        });
        
        // Category Doughnut Chart
        const categoryCtx = document.getElementById('categoryChart').getContext('2d');
        const categoryChart = new Chart(categoryCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_column($categories, 'category')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($categories, 'revenue')); ?>,
                    backgroundColor: [
                        'rgba(255, 68, 68, 0.8)',
                        'rgba(0, 150, 255, 0.8)',
                        'rgba(0, 230, 100, 0.8)',
                        'rgba(255, 165, 0, 0.8)',
                        'rgba(155, 89, 182, 0.8)'
                    ],
                    borderColor: '#111111',
                    borderWidth: 3,
                    hoverOffset: 10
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
                            color: '#888',
                            padding: 15,
                            usePointStyle: true,
                            pointStyle: 'circle',
                            font: { size: 11 }
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(17, 17, 17, 0.95)',
                        titleColor: '#ff4444',
                        bodyColor: '#fff',
                        borderColor: 'rgba(255, 68, 68, 0.3)',
                        borderWidth: 1,
                        padding: 12,
                        cornerRadius: 8,
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.parsed;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percent = ((value / total) * 100).toFixed(1);
                                return label + ': Rs ' + value.toLocaleString('en-IN', {minimumFractionDigits: 2}) + ' (' + percent + '%)';
                            }
                        }
                    }
                },
                animation: {
                    animateRotate: true,
                    animateScale: true,
                    duration: 2000,
                    easing: 'easeInOutQuart'
                }
            }
        });
        
        // Monthly Revenue Bar Chart
        const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
        const barGradient = monthlyCtx.createLinearGradient(0, 0, 0, 380);
        barGradient.addColorStop(0, 'rgba(255, 68, 68, 0.9)');
        barGradient.addColorStop(1, 'rgba(255, 68, 68, 0.3)');
        
        const monthlyChart = new Chart(monthlyCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($monthly, 'm')); ?>,
                datasets: [{
                    label: 'Monthly Revenue (Rs)',
                    data: <?php echo json_encode(array_column($monthly, 'total')); ?>,
                    backgroundColor: barGradient,
                    borderColor: 'rgba(255, 68, 68, 0.5)',
                    borderWidth: 1,
                    borderRadius: 8,
                    borderSkipped: false,
                    hoverBackgroundColor: 'rgba(255, 68, 68, 1)',
                    hoverBorderColor: '#ff6666',
                    hoverBorderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false
                },
                plugins: {
                    legend: {
                        display: true,
                        labels: {
                            color: '#fff',
                            usePointStyle: true,
                            pointStyle: 'rectRounded',
                            padding: 20,
                            font: { size: 12, weight: 600 }
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(17, 17, 17, 0.95)',
                        titleColor: '#ff4444',
                        bodyColor: '#fff',
                        borderColor: 'rgba(255, 68, 68, 0.3)',
                        borderWidth: 1,
                        padding: 12,
                        cornerRadius: 8,
                        displayColors: false,
                        callbacks: {
                            label: function(context) {
                                return 'Revenue: Rs ' + context.parsed.y.toLocaleString('en-IN', {minimumFractionDigits: 2});
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        grid: {
                            color: 'rgba(26, 26, 26, 0.5)',
                            drawBorder: false
                        },
                        ticks: {
                            color: '#666',
                            callback: function(value) {
                                return 'Rs ' + (value / 1000).toFixed(0) + 'k';
                            },
                            font: { size: 11 }
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            color: '#666',
                            font: { size: 11 }
                        }
                    }
                },
                animation: {
                    duration: 2000,
                    easing: 'easeInOutQuart',
                    delay: (context) => {
                        return context.dataIndex * 150;
                    }
                }
            }
        });
        
        // Performance Radar/Polar Chart
        const performanceCtx = document.getElementById('performanceChart').getContext('2d');
        const performanceChart = new Chart(performanceCtx, {
            type: 'polarArea',
            data: {
                labels: <?php echo json_encode(array_column($categories, 'category')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($categories, 'qty')); ?>,
                    backgroundColor: [
                        'rgba(255, 68, 68, 0.6)',
                        'rgba(0, 150, 255, 0.6)',
                        'rgba(0, 230, 100, 0.6)',
                        'rgba(255, 165, 0, 0.6)',
                        'rgba(155, 89, 182, 0.6)'
                    ],
                    borderColor: [
                        'rgba(255, 68, 68, 1)',
                        'rgba(0, 150, 255, 1)',
                        'rgba(0, 230, 100, 1)',
                        'rgba(255, 165, 0, 1)',
                        'rgba(155, 89, 182, 1)'
                    ],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: '#888',
                            padding: 10,
                            usePointStyle: true,
                            font: { size: 11 }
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
                    r: {
                        grid: {
                            color: 'rgba(26, 26, 26, 0.5)'
                        },
                        ticks: {
                            color: '#666',
                            backdropColor: 'transparent'
                        },
                        pointLabels: {
                            color: '#888',
                            font: { size: 11 }
                        }
                    }
                },
                animation: {
                    duration: 2000,
                    easing: 'easeInOutQuart'
                }
            }
        });
        
        // Hover glow effect on charts
        document.querySelectorAll('.chart-container').forEach(container => {
            container.addEventListener('mouseenter', function() {
                this.style.transition = 'all 0.3s';
                this.style.boxShadow = '0 0 40px rgba(255, 68, 68, 0.08), 0 10px 40px rgba(0,0,0,0.3)';
            });
            container.addEventListener('mouseleave', function() {
                this.style.boxShadow = 'none';
            });
        });
    </script>
</body>
</html>