<?php
if (session_status() == PHP_SESSION_NONE) session_start();
$current_page = basename($_SERVER['PHP_SELF']);
?>
<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
    
    .sidebar {
        width: 260px;
        height: 100vh;
        background: #0a0a0a;
        border-right: 2px solid #fc0303;
        position: fixed;
        left: 0;
        top: 0;
        padding: 0;
        overflow-y: auto;
        z-index: 100;
        transition: transform 0.3s ease;
        display: flex;
        flex-direction: column;
    }
    
    .sidebar::-webkit-scrollbar { width: 4px; }
    .sidebar::-webkit-scrollbar-track { background: #0a0a0a; }
    .sidebar::-webkit-scrollbar-thumb { background: #222; border-radius: 2px; }
    
    /* Logo Section */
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
        line-height: 1.2;
    }
    
    .sidebar-logo-text span {
        display: block;
        font-size: 12px;
        font-weight: 600;
        color: #fb0404;
        letter-spacing: 4px;
        margin-top: 4px;
    }
    
    /* Red separator line */
    .sidebar-separator {
        height: 1px;
        background: linear-gradient(90deg, transparent, #ff4444, transparent);
        margin: 0 20px;
        opacity: 0.6;
    }
    
    /* Navigation */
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
        position: relative;
    }
    
    .nav-item:hover {
        background: rgba(255,68,68,0.08);
        color: #fff;
    }
    
    .nav-item.active {
        background: rgba(255,68,68,0.12);
        color: #fa0303;
        box-shadow: 0 0 20px rgba(255,68,68,0.08);
        border: 1px solid rgba(255,68,68,0.15);
    }
    
    .nav-item i {
        font-size: 18px;
        width: 22px;
        text-align: center;
    }
    
    /* Logout */
    .sidebar-logout {
        padding: 16px 12px 24px;
        border-top: 1px solid rgba(255,68,68,0.2);
    }
    
    .sidebar-logout .nav-item {
        color: #fa0606;
    }
    
    .sidebar-logout .nav-item:hover {
        background: rgba(255,85,85,0.08);
        color: #fd0101;
    }
</style>

<div class="sidebar">
    <!-- Logo -->
    <div class="sidebar-logo">
        <img src="../assets/logo_inside.png" alt="RetailFlow AI" onerror="this.style.display='none'; this.nextElementSibling.style.marginTop='0';">
        <div class="sidebar-logo-text">
            RETAILFLOW AI
            <span>WELCOME ADMIN</span>
        </div>
    </div>
    
    <!-- Red separator -->
    <div class="sidebar-separator"></div>
    
    <!-- Navigation -->
    <div class="sidebar-nav">
        <a href="dashboard.php" class="nav-item <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
            <i class="fas fa-home"></i> Dashboard
        </a>
        <a href="products.php" class="nav-item <?php echo $current_page == 'products.php' ? 'active' : ''; ?>">
            <i class="fas fa-box"></i> Products
        </a>
        <a href="customers.php" class="nav-item <?php echo $current_page == 'customers.php' ? 'active' : ''; ?>">
            <i class="fas fa-users"></i> Customers
        </a>
        <a href="billing.php" class="nav-item <?php echo $current_page == 'billing.php' ? 'active' : ''; ?>">
            <i class="fas fa-file-invoice-dollar"></i> Billing
        </a>
        <a href="reports.php" class="nav-item <?php echo $current_page == 'reports.php' ? 'active' : ''; ?>">
            <i class="fas fa-chart-bar"></i> Reports
        </a>
        <a href="ai_forecast.php" class="nav-item <?php echo $current_page == 'ai_forecast.php' ? 'active' : ''; ?>">
            <i class="fas fa-brain"></i> AI Forecast
        </a>
    </div>
    
    <!-- Logout -->
    <div class="sidebar-logout">
        <a href="../logout.php" class="nav-item">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</div>