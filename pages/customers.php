<?php
include '../includes/db.php';
if (session_status() == PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM customers WHERE id = $id");
    header("Location: customers.php");
    exit();
}

// Search
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$sql = "SELECT * FROM customers WHERE 1=1";
if ($search) {
    $sql .= " AND (name LIKE '%$search%' OR email LIKE '%$search%' OR phone LIKE '%$search%')";
}
$sql .= " ORDER BY id DESC";
$customers = $conn->query($sql);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Customer Management - RetailFlow AI</title>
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
            --purple: #e040fb;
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

        .sidebar { 
            width: 260px; 
            height: 100vh; 
            background: var(--bg-secondary); 
            border-right: 2px solid #ff4444; 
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
            border: 2px solid #ff6b6b;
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
            color: #ff4444;
            letter-spacing: 4px;
            margin-top: 4px;
        }

        .sidebar-separator {
            height: 1px;
            background: linear-gradient(90deg, transparent, #ff4444, transparent);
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
            position: relative;
        }

        .nav-item:hover {
            background: rgba(255,68,68,0.08);
            color: #fff;
        }

        .nav-item.active {
            background: rgba(255,68,68,0.12);
            color: #ff4444;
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
            color: #ff5555;
        }

        .sidebar-logout .nav-item:hover {
            background: rgba(255,85,85,0.08);
            color: #ff5555;
        }

        .main-content { 
            margin-left: 260px; 
            padding: 30px; 
            min-height: 100vh; 
            background: var(--bg-primary); 
        }

        /* Header */
        .header { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            margin-bottom: 30px;
            opacity: 0;
            transform: translateY(-20px);
            animation: fadeInDown 0.6s ease forwards;
        }

        .header h1 { 
            font-size: 32px; 
            font-weight: 800; 
            color: #fff;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .header h1 i {
            color: var(--accent);
        }

        /* Toolbar */
        .toolbar { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            margin-bottom: 25px; 
            gap: 15px;
            opacity: 0;
            transform: translateY(20px);
            animation: fadeInUp 0.6s ease 0.1s forwards;
        }

        .search-wrapper { 
            display: flex; 
            align-items: center; 
            gap: 10px; 
            flex: 1; 
            max-width: 500px; 
        }

        .search-box { 
            flex: 1; 
            padding: 14px 18px; 
            background: var(--bg-card); 
            border: 1px solid var(--border); 
            border-radius: 12px; 
            color: #fff; 
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .search-box:focus { 
            outline: none; 
            border-color: var(--accent); 
            box-shadow: 0 0 15px rgba(255,68,68,0.1);
        }

        .btn-clear { 
            padding: 14px 18px; 
            background: var(--bg-card); 
            color: #888; 
            border: 1px solid var(--border); 
            border-radius: 12px; 
            font-weight: 600; 
            font-size: 13px; 
            cursor: pointer; 
            text-decoration: none; 
            display: inline-flex; 
            align-items: center; 
            gap: 6px; 
            white-space: nowrap;
            transition: all 0.3s ease;
        }

        .btn-clear:hover { 
            border-color: var(--accent); 
            color: var(--accent);
            box-shadow: 0 0 15px rgba(255,68,68,0.1);
        }

        .btn-add { 
            padding: 14px 24px; 
            background: linear-gradient(135deg, #ff4444, #cc0000); 
            color: white; 
            border: none; 
            border-radius: 12px; 
            font-weight: 700; 
            font-size: 14px; 
            cursor: pointer; 
            text-decoration: none; 
            display: inline-flex; 
            align-items: center; 
            gap: 8px;
            box-shadow: 0 0 20px rgba(255,68,68,0.3);
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            opacity: 0;
            transform: scale(0.9);
            animation: scaleIn 0.5s ease 0.2s forwards;
        }

        .btn-add:hover { 
            box-shadow: 0 0 30px rgba(255,68,68,0.5);
            transform: translateY(-2px) scale(1.02);
        }

        .search-info { 
            color: #888; 
            font-size: 13px; 
            margin-bottom: 15px;
            opacity: 0;
            animation: fadeInUp 0.5s ease 0.15s forwards;
        }

        .search-info span { 
            color: var(--accent); 
            font-weight: 600; 
        }

        /* Stats Cards */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 24px;
            text-align: center;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            opacity: 0;
            transform: translateY(30px) scale(0.95);
        }

        .stat-card.visible {
            opacity: 1;
            transform: translateY(0) scale(1);
        }

        .stat-card:hover {
            border-color: rgba(255,68,68,0.15);
            transform: translateY(-4px) scale(1.02);
            box-shadow: 0 12px 40px rgba(0,0,0,0.4);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            margin: 0 auto 14px;
            transition: all 0.3s ease;
        }

        .stat-card:hover .stat-icon {
            transform: scale(1.1) rotate(5deg);
        }

        .stat-icon.blue { background: rgba(0,176,255,0.12); color: var(--blue); }
        .stat-icon.green { background: rgba(0,230,118,0.12); color: var(--green); }
        .stat-icon.purple { background: rgba(224,64,251,0.12); color: var(--purple); }

        .stat-value {
            font-size: 28px;
            font-weight: 800;
            color: #fff;
            margin-bottom: 6px;
            transition: all 0.3s ease;
        }

        .stat-card:hover .stat-value {
            transform: scale(1.05);
            text-shadow: 0 0 20px rgba(255,255,255,0.1);
        }

        .stat-label {
            color: var(--text-muted);
            font-size: 12px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Table */
        .table-wrapper {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 16px;
            overflow: hidden;
            opacity: 0;
            transform: translateY(30px);
            animation: fadeInUp 0.7s ease 0.25s forwards;
            transition: all 0.3s ease;
        }

        .table-wrapper:hover {
            border-color: rgba(255,68,68,0.1);
            box-shadow: 0 8px 32px rgba(0,0,0,0.4);
        }

        .data-table { 
            width: 100%; 
            border-collapse: collapse; 
        }

        .data-table th { 
            background: linear-gradient(135deg, #fe0101, #cc0000); 
            color: white; 
            padding: 18px 20px; 
            text-align: left; 
            font-size: 12px; 
            font-weight: 700; 
            text-transform: uppercase; 
            letter-spacing: 1px; 
        }

        .data-table td { 
            padding: 18px 20px; 
            border-bottom: 1px solid rgba(255,255,255,0.04); 
            font-size: 14px;
            color: var(--text-secondary);
            transition: all 0.3s ease;
        }

        .data-table tbody tr {
            opacity: 0;
            transform: translateX(-20px);
            animation: slideInRight 0.4s ease forwards;
        }

        .data-table tbody tr:nth-child(1) { animation-delay: 0.3s; }
        .data-table tbody tr:nth-child(2) { animation-delay: 0.35s; }
        .data-table tbody tr:nth-child(3) { animation-delay: 0.4s; }
        .data-table tbody tr:nth-child(4) { animation-delay: 0.45s; }
        .data-table tbody tr:nth-child(5) { animation-delay: 0.5s; }
        .data-table tbody tr:nth-child(6) { animation-delay: 0.55s; }
        .data-table tbody tr:nth-child(7) { animation-delay: 0.6s; }
        .data-table tbody tr:nth-child(8) { animation-delay: 0.65s; }
        .data-table tbody tr:nth-child(9) { animation-delay: 0.7s; }
        .data-table tbody tr:nth-child(10) { animation-delay: 0.75s; }

        .data-table tr:hover td {
            background: rgba(255,68,68,0.03);
            color: #fff;
            transform: translateX(4px);
        }

        .data-table tr:last-child td { 
            border-bottom: none; 
        }

        /* Customer Avatar */
        .customer-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .customer-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), #cc0000);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: #fff;
            font-size: 14px;
            flex-shrink: 0;
            transition: all 0.3s ease;
        }

        .data-table tr:hover .customer-avatar {
            transform: scale(1.1);
            box-shadow: 0 0 15px rgba(255,68,68,0.3);
        }

        .customer-name {
            font-weight: 600;
            color: #fff;
            transition: all 0.3s ease;
        }

        .data-table tr:hover .customer-name {
            color: var(--accent);
        }

        .customer-email {
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 2px;
        }

        /* Phone styling */
        .phone-tag {
            font-family: 'Courier New', monospace;
            font-weight: 600;
            color: var(--blue);
            background: rgba(0,176,255,0.08);
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 13px;
            display: inline-block;
            transition: all 0.3s ease;
        }

        .data-table tr:hover .phone-tag {
            background: rgba(0,176,255,0.15);
            transform: scale(1.05);
        }

        /* Action Buttons */
        .btn-action { 
            padding: 8px 16px; 
            border-radius: 8px; 
            font-size: 12px; 
            font-weight: 600; 
            border: none; 
            cursor: pointer; 
            text-decoration: none; 
            display: inline-flex; 
            align-items: center; 
            gap: 6px; 
            margin-right: 6px;
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        .btn-edit { 
            background: rgba(34, 197, 94, 0.15); 
            color: #22c55e; 
            border: 1px solid rgba(34, 197, 94, 0.3); 
        }

        .btn-edit:hover {
            background: rgba(34, 197, 94, 0.25);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(34, 197, 94, 0.2);
        }

        .btn-delete { 
            background: rgba(239, 68, 68, 0.15); 
            color: #ef4444; 
            border: 1px solid rgba(239, 68, 68, 0.3); 
        }

        .btn-delete:hover {
            background: rgba(239, 68, 68, 0.25);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(239, 68, 68, 0.2);
        }

        /* Empty State */
        .empty-state { 
            text-align: center; 
            padding: 80px 20px; 
            color: #666; 
            opacity: 0;
            animation: fadeInUp 0.6s ease 0.3s forwards;
        }

        .empty-state i {
            font-size: 64px;
            color: #222;
            margin-bottom: 20px;
            display: block;
            animation: float 3s ease infinite;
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

        @keyframes scaleIn {
            from { opacity: 0; transform: scale(0.8); }
            to { opacity: 1; transform: scale(1); }
        }

        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .sidebar { transform: translateX(-100%); }
            .main-content { margin-left: 0; padding: 20px; }
            .stats-row { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <?php include '../includes/admin_sidebar.php'; ?>
    
    <div class="main-content">
        <div class="header">
            <h1><i class="fas fa-users"></i> Customer Management</h1>
        </div>
        
        <div class="toolbar">
            <div class="search-wrapper">
                <form method="GET" action="customers.php" style="display:flex;flex:1;gap:10px;">
                    <input type="text" name="search" class="search-box" placeholder="Search customers by name, email or phone..." value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" style="display:none;">Search</button>
                </form>
                <?php if ($search): ?>
                <a href="customers.php" class="btn-clear"><i class="fas fa-times"></i> Clear</a>
                <?php endif; ?>
            </div>
            <a href="add_customer.php" class="btn-add"><i class="fas fa-plus"></i> Add Customer</a>
        </div>
        
        <?php if ($search): ?>
        <div class="search-info">Showing results for: <span>"<?php echo htmlspecialchars($search); ?>"</span></div>
        <?php endif; ?>

        <!-- Stats Cards -->
        <?php
        $total_customers = $customers ? $customers->num_rows : 0;
        // Re-run query for stats since we need to fetch rows
        $stats_res = $conn->query("SELECT COUNT(*) as total FROM customers");
        $total_count = $stats_res ? $stats_res->fetch_assoc()['total'] : 0;
        ?>
        <div class="stats-row">
            <div class="stat-card" data-delay="0">
                <div class="stat-icon blue"><i class="fas fa-users"></i></div>
                <div class="stat-value"><?php echo $total_count; ?></div>
                <div class="stat-label">Total Customers</div>
            </div>
            <div class="stat-card" data-delay="150">
                <div class="stat-icon green"><i class="fas fa-user-plus"></i></div>
                <div class="stat-value"><?php echo $total_count > 0 ? 'Active' : 'None'; ?></div>
                <div class="stat-label">Status</div>
            </div>
            <div class="stat-card" data-delay="300">
                <div class="stat-icon purple"><i class="fas fa-phone-alt"></i></div>
                <div class="stat-value"><?php echo $total_count; ?></div>
                <div class="stat-label">With Contact</div>
            </div>
        </div>
        
        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($customers && $customers->num_rows > 0): ?>
                        <?php 
                        mysqli_data_seek($customers, 0); // Reset pointer for display
                        while ($c = $customers->fetch_assoc()): 
                            $initials = strtoupper(substr($c['name'], 0, 1));
                        ?>
                        <tr>
                            <td>#<?php echo $c['id']; ?></td>
                            <td>
                                <div class="customer-info">
                                    <div class="customer-avatar"><?php echo $initials; ?></div>
                                    <div>
                                        <div class="customer-name"><?php echo htmlspecialchars($c['name']); ?></div>
                                        <div class="customer-email"><?php echo htmlspecialchars($c['email']); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="phone-tag"><i class="fas fa-phone" style="margin-right:6px;font-size:10px;"></i><?php echo htmlspecialchars($c['phone']); ?></span></td>
                            <td><?php echo htmlspecialchars($c['email']); ?></td>
                            <td>
                                <a href="edit_customer.php?id=<?php echo $c['id']; ?>" class="btn-action btn-edit"><i class="fas fa-edit"></i> Edit</a>
                                <a href="customers.php?delete=<?php echo $c['id']; ?>" class="btn-action btn-delete" onclick="return confirm('Are you sure you want to delete this customer?')"><i class="fas fa-trash"></i> Delete</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5">
                                <div class="empty-state">
                                    <i class="fas fa-users"></i>
                                    <p style="font-size: 16px; margin-bottom: 8px;">No customers found<?php echo $search ? ' matching your search' : ''; ?>.</p>
                                    <p style="font-size: 13px; color: #444;">Add your first customer to get started.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        // Intersection Observer for scroll animations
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

        document.querySelectorAll('.stat-card').forEach(el => {
            observer.observe(el);
        });
    </script>
</body>
</html>