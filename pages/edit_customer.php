<?php
include '../includes/db.php';
if (session_status() == PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    header("Location: customers.php");
    exit();
}

$stmt = $conn->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();

if (!$res || !$res->num_rows) {
    header("Location: customers.php");
    exit();
}

$row = $res->fetch_assoc();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Customer - RetailFlow AI</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        
        :root {
            --bg-primary: #0a0a0a;
            --bg-secondary: #0f0f0f;
            --bg-card: #111111;
            --border: rgba(255,255,255,0.04);
            --accent: #fb0303;
            --green: #09f118;
            --blue: #00b0ff;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        
        body { 
            background: var(--bg-primary); 
            color: #ffffff; 
            min-height: 100vh; 
        }

        /* Sidebar - matching dashboard style */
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

        .main-content { 
            margin-left: 260px; 
            padding: 30px; 
            min-height: 100vh; 
            background: var(--bg-primary); 
        }

        /* Header with animation */
        .header { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            margin-bottom: 35px; 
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

        /* Customer Preview Card */
        .customer-preview {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 24px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 20px;
            opacity: 0;
            transform: translateY(20px);
            animation: fadeInUp 0.6s ease 0.1s forwards;
            transition: all 0.3s ease;
        }

        .customer-preview:hover {
            border-color: rgba(255,68,68,0.15);
            box-shadow: 0 8px 32px rgba(0,0,0,0.3);
        }

        .preview-avatar {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), #cc0000);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            color: #fff;
            font-size: 28px;
            flex-shrink: 0;
            box-shadow: 0 0 20px rgba(255,68,68,0.3);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { box-shadow: 0 0 20px rgba(255,68,68,0.3); }
            50% { box-shadow: 0 0 30px rgba(255,68,68,0.5); }
        }

        .preview-info h3 {
            font-size: 20px;
            font-weight: 700;
            color: #fff;
            margin-bottom: 4px;
        }

        .preview-info p {
            color: #888;
            font-size: 13px;
        }

        /* Form Container with animation */
        .form-container { 
            background: var(--bg-card); 
            border: 1px solid var(--border); 
            border-radius: 16px; 
            padding: 35px; 
            max-width: 600px;
            opacity: 0;
            transform: translateY(30px) scale(0.97);
            animation: fadeInUp 0.7s ease 0.15s forwards;
            transition: all 0.3s ease;
        }

        .form-container:hover {
            border-color: rgba(255,68,68,0.15);
            box-shadow: 0 8px 32px rgba(0,0,0,0.4);
        }

        .form-group { 
            margin-bottom: 24px;
            opacity: 0;
            transform: translateX(-20px);
            animation: slideInRight 0.5s ease forwards;
        }

        .form-group:nth-child(1) { animation-delay: 0.2s; }
        .form-group:nth-child(2) { animation-delay: 0.25s; }
        .form-group:nth-child(3) { animation-delay: 0.3s; }

        .form-group label { 
            display: block; 
            margin-bottom: 10px; 
            color: #aaa; 
            font-size: 13px; 
            font-weight: 600; 
            text-transform: uppercase; 
            letter-spacing: 0.5px; 
        }

        .form-control { 
            width: 100%; 
            padding: 14px 18px; 
            background: var(--bg-primary); 
            border: 1px solid var(--border); 
            border-radius: 12px; 
            color: #fff; 
            font-size: 15px; 
            transition: all 0.3s ease;
        }

        .form-control:focus { 
            outline: none; 
            border-color: var(--accent); 
            box-shadow: 0 0 15px rgba(255, 68, 68, 0.1);
        }

        .input-icon-wrapper {
            position: relative;
        }

        .input-icon-wrapper i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #555;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .input-icon-wrapper .form-control {
            padding-left: 44px;
        }

        .input-icon-wrapper .form-control:focus + i,
        .input-icon-wrapper:focus-within i {
            color: var(--accent);
        }

        .btn { 
            display: inline-flex; 
            align-items: center; 
            gap: 8px; 
            padding: 14px 28px; 
            border-radius: 12px; 
            font-size: 14px; 
            font-weight: 700; 
            border: none; 
            cursor: pointer; 
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            text-decoration: none;
        }

        .btn-primary { 
            background: linear-gradient(135deg, #ff4444, #cc0000); 
            color: white; 
            box-shadow: 0 0 20px rgba(255, 68, 68, 0.3);
            opacity: 0;
            transform: scale(0.9);
            animation: scaleIn 0.5s ease 0.35s forwards;
        }

        .btn-primary:hover { 
            box-shadow: 0 0 30px rgba(255, 68, 68, 0.5); 
            transform: translateY(-2px) scale(1.02);
        }

        .btn-secondary { 
            background: var(--bg-primary); 
            color: #888; 
            border: 1px solid var(--border); 
            margin-left: 12px;
            opacity: 0;
            animation: fadeInUp 0.5s ease 0.4s forwards;
        }

        .btn-secondary:hover { 
            color: #fff; 
            border-color: #444;
            transform: translateY(-2px);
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

        /* Responsive */
        @media (max-width: 1024px) {
            .sidebar { transform: translateX(-100%); }
            .main-content { margin-left: 0; padding: 20px; }
        }
    </style>
</head>
<body>
    <?php include '../includes/admin_sidebar.php'; ?>
    
    <div class="main-content">
        <div class="header">
            <h1><i class="fas fa-user-edit"></i> Edit Customer</h1>
        </div>

        <!-- Customer Preview Card -->
        <div class="customer-preview">
            <div class="preview-avatar"><?php echo strtoupper(substr($row['name'], 0, 1)); ?></div>
            <div class="preview-info">
                <h3><?php echo htmlspecialchars($row['name']); ?></h3>
                <p>Customer ID: #<?php echo $row['id']; ?> • Last updated: <?php echo date('M j, Y'); ?></p>
            </div>
        </div>
        
        <div class="form-container">
            <form action="save_customer.php" method="POST">
                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                
                <div class="form-group">
                    <label>Customer Name</label>
                    <div class="input-icon-wrapper">
                        <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($row['name']); ?>" required>
                        <i class="fas fa-user"></i>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Phone Number</label>
                    <div class="input-icon-wrapper">
                        <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($row['phone']); ?>" required>
                        <i class="fas fa-phone"></i>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Email Address</label>
                    <div class="input-icon-wrapper">
                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($row['email']); ?>">
                        <i class="fas fa-envelope"></i>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Customer</button>
                <a href="customers.php" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>
</body>
</html>