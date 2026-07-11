<?php
include '../includes/db.php';
// session_start(); // REMOVE THIS - db.php already starts session!

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'staff') {
    header("Location: ../pages/login.php");
    exit();
}

$result = $conn->query("SELECT * FROM products WHERE status='Active' ORDER BY name");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Products - RetailFlow AI</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background: #0a0a0a; color: #ffffff; min-height: 100vh; }
        
        /* ===== SIDEBAR (from include) ===== */
        .sidebar { 
            width: 270px; height: 100vh; background: #0f0f0f; 
            border-right: 1px solid #1a1a1a; position: fixed; left: 0; top: 0; 
            padding: 30px 20px; overflow-y: auto; z-index: 100; 
            display: flex; flex-direction: column;
        }
        .brand { 
            display: flex; align-items: center; gap: 12px; 
            margin-bottom: 40px; padding-bottom: 25px; 
            border-bottom: 1px solid #1a1a1a; 
        }
        .brand-logo { 
            width: 45px; height: 45px; 
            background: linear-gradient(135deg, #ff4444, #cc0000); 
            border-radius: 50%; display: flex; align-items: center; justify-content: center; 
            font-weight: 800; color: white; font-size: 16px; 
            box-shadow: 0 0 20px rgba(255, 68, 68, 0.4);
            animation: glow 3s ease-in-out infinite;
        }
        @keyframes glow {
            0%, 100% { box-shadow: 0 0 20px rgba(255, 68, 68, 0.4); }
            50% { box-shadow: 0 0 30px rgba(255, 68, 68, 0.6); }
        }
        .brand-text h3 { font-size: 18px; color: #fff; font-weight: 700; }
        .brand-text span { 
            font-size: 11px; color: #ff4444; letter-spacing: 2px; 
            text-transform: uppercase; font-weight: 600; 
        }
        .nav-menu { flex: 1; }
        .nav-item { 
            display: flex; align-items: center; gap: 14px; 
            padding: 14px 18px; margin-bottom: 6px; 
            border-radius: 12px; color: #888; text-decoration: none; 
            transition: all 0.3s ease; font-size: 14px; font-weight: 500; 
        }
        .nav-item:hover { background: rgba(255, 68, 68, 0.08); color: #ff4444; }
        .nav-item.active { 
            background: rgba(255, 68, 68, 0.12); color: #ff4444; 
            box-shadow: 0 0 15px rgba(255, 68, 68, 0.1); 
            border: 1px solid rgba(255, 68, 68, 0.15); 
        }
        .nav-item i { font-size: 18px; width: 24px; text-align: center; }
        .logout-btn { margin-top: auto; padding-top: 20px; border-top: 1px solid #1a1a1a; }
        .logout-btn .nav-item { color: #ff5555; }
        
        /* ===== MAIN CONTENT ===== */
        .main-content { margin-left: 270px; padding: 35px; min-height: 100vh; background: #0a0a0a; }
        
        /* ===== HEADER ===== */
        .header { 
            display: flex; justify-content: space-between; align-items: center; 
            margin-bottom: 35px; padding-bottom: 20px; border-bottom: 1px solid #1a1a1a; 
        }
        .header h1 { font-size: 28px; font-weight: 700; display: flex; align-items: center; gap: 12px; }
        .header h1 i { color: #ff4444; }
        .user-badge { 
            background: rgba(0, 150, 255, 0.1); color: #0096ff; 
            padding: 10px 22px; border-radius: 25px; font-size: 13px; font-weight: 600; 
            border: 1px solid rgba(0, 150, 255, 0.25); display: flex; align-items: center; gap: 8px; 
        }
        
        /* ===== SEARCH BAR ===== */
        .search-section { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        .search-box { position: relative; width: 400px; }
        .search-box input {
            width: 100%; padding: 14px 20px 14px 45px; background: #141414; 
            border: 1px solid #1a1a1a; border-radius: 12px; color: #fff; 
            font-size: 14px; outline: none; transition: all 0.3s ease;
        }
        .search-box input:focus { 
            border-color: rgba(255, 68, 68, 0.4); 
            box-shadow: 0 0 15px rgba(255, 68, 68, 0.1); 
        }
        .search-box input::placeholder { color: #555; }
        .search-box i { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: #555; font-size: 14px; }
        
        /* ===== TABLE ===== */
        .table-container {
            background: #0f0f0f; border-radius: 16px; 
            border: 1px solid #1a1a1a; overflow: hidden;
            animation: fadeInUp 0.6s ease;
        }
        .data-table { width: 100%; border-collapse: collapse; }
        
        /* FIXED: Changed from #cc0000, #ff4444 to #fe0101, #cc0000 to match admin */
        .data-table thead { background: linear-gradient(135deg, #fe0101, #cc0000); }
        
        .data-table th { 
            color: #fff; padding: 16px 20px; text-align: left; 
            font-weight: 600; font-size: 12px; text-transform: uppercase; letter-spacing: 1px; 
        }
        .data-table td { 
            padding: 16px 20px; border-bottom: 1px solid #1a1a1a; 
            color: #ccc; font-size: 14px; transition: all 0.3s ease;
        }
        .data-table tbody tr { animation: fadeInUp 0.4s ease forwards; opacity: 0; }
        .data-table tbody tr:nth-child(1) { animation-delay: 0.05s; }
        .data-table tbody tr:nth-child(2) { animation-delay: 0.1s; }
        .data-table tbody tr:nth-child(3) { animation-delay: 0.15s; }
        .data-table tbody tr:nth-child(4) { animation-delay: 0.2s; }
        .data-table tbody tr:nth-child(5) { animation-delay: 0.25s; }
        .data-table tbody tr:nth-child(6) { animation-delay: 0.3s; }
        .data-table tbody tr:nth-child(7) { animation-delay: 0.35s; }
        .data-table tbody tr:nth-child(8) { animation-delay: 0.4s; }
        .data-table tbody tr:nth-child(9) { animation-delay: 0.45s; }
        .data-table tbody tr:nth-child(10) { animation-delay: 0.5s; }
        .data-table tbody tr:hover td { background: rgba(255, 68, 68, 0.05); color: #fff; }
        .data-table tbody tr:hover { transform: translateX(4px); transition: all 0.3s ease; }
        
        /* ===== BADGES & STOCK ===== */
        .badge { padding: 6px 14px; border-radius: 20px; font-size: 11px; font-weight: 600; display: inline-block; }
        .badge-active { background: rgba(0, 230, 100, 0.1); color: #00e664; border: 1px solid rgba(0, 230, 100, 0.2); }
        
        .stock-indicator { display: flex; align-items: center; gap: 8px; }
        .stock-dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; }
        .stock-dot.high { background: #00e664; box-shadow: 0 0 8px rgba(0, 230, 100, 0.5); }
        .stock-dot.medium { background: #ffaa00; box-shadow: 0 0 8px rgba(255, 170, 0, 0.5); }
        .stock-dot.low { background: #ff4444; box-shadow: 0 0 8px rgba(255, 68, 68, 0.5); }
        .stock-text { font-weight: 600; }
        .stock-text.low { color: #ff4444; }
        
        /* ===== ANIMATIONS ===== */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .page-content { animation: fadeInUp 0.5s ease; }
        
        /* ===== EMPTY STATE ===== */
        .empty-state { text-align: center; padding: 60px 20px; color: #555; }
        .empty-state i { font-size: 48px; margin-bottom: 16px; color: #333; }
        
        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .sidebar { width: 100%; height: auto; position: relative; }
            .main-content { margin-left: 0; }
            .search-box { width: 100%; }
        }
    </style>
</head>
<body>
    <?php include '../includes/staff_sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-content">
            <!-- Header -->
            <div class="header">
                <h1><i class="fas fa-box-open"></i> Products</h1>
                <div class="user-badge">
                    <i class="fas fa-user"></i> Staff
                </div>
            </div>
            
            <!-- Search -->
            <div class="search-section">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" placeholder="Search products by name or category..." onkeyup="filterProducts()">
                </div>
            </div>
            
            <!-- Table -->
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Product Name</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody id="productTable">
                        <?php while ($row = $result->fetch_assoc()): 
                            $stockDot = ($row['stock'] > 15) ? 'high' : (($row['stock'] > 5) ? 'medium' : 'low');
                            $stockText = ($row['stock'] <= 10) ? 'low' : '';
                        ?>
                        <tr>
                            <td>#<?php echo $row['id']; ?></td>
                            <td><?php echo htmlspecialchars($row['name']); ?></td>
                            <td><?php echo htmlspecialchars($row['category']); ?></td>
                            <td>Rs <?php echo number_format($row['price'], 2); ?></td>
                            <td>
                                <div class="stock-indicator">
                                    <span class="stock-dot <?php echo $stockDot; ?>"></span>
                                    <span class="stock-text <?php echo $stockText; ?>">
                                        <?php echo $row['stock']; ?>
                                        <?php if ($row['stock'] <= 10) echo ' (Low)'; ?>
                                    </span>
                                </div>
                            </td>
                            <td><span class="badge badge-active">ACTIVE</span></td>
                        </tr>
                        <?php endwhile; ?>
                        
                        <?php if ($result->num_rows == 0): ?>
                        <tr>
                            <td colspan="6">
                                <div class="empty-state">
                                    <i class="fas fa-box-open"></i>
                                    <p>No products available.</p>
                                </div>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function filterProducts() {
            const input = document.getElementById('searchInput');
            const filter = input.value.toLowerCase();
            const table = document.getElementById('productTable');
            const rows = table.getElementsByTagName('tr');
            for (let i = 0; i < rows.length; i++) {
                const cells = rows[i].getElementsByTagName('td');
                let found = false;
                for (let j = 0; j < cells.length; j++) {
                    if (cells[j]) {
                        const text = cells[j].textContent || cells[j].innerText;
                        if (text.toLowerCase().indexOf(filter) > -1) {
                            found = true; break;
                        }
                    }
                }
                rows[i].style.display = found ? '' : 'none';
            }
        }
    </script>
</body>
</html>