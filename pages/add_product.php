<?php
include '../includes/db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Add Product - RetailFlow AI</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background: #0a0a0a; color: #ffffff; min-height: 100vh; }
        .sidebar { width: 270px; height: 100vh; background: #0f0f0f; border-right: 1px solid #1a1a1a; position: fixed; left: 0; top: 0; padding: 30px 20px; overflow-y: auto; z-index: 100; }
        .brand { display: flex; align-items: center; gap: 12px; margin-bottom: 40px; padding-bottom: 25px; border-bottom: 1px solid #1a1a1a; }
        .brand-logo { width: 45px; height: 45px; background: linear-gradient(135deg, #ff4444, #cc0000); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 800; color: white; font-size: 16px; box-shadow: 0 0 20px rgba(255, 68, 68, 0.4); }
        .brand-text h3 { font-size: 18px; color: #fff; font-weight: 700; }
        .brand-text span { font-size: 11px; color: #ff4444; letter-spacing: 2px; text-transform: uppercase; font-weight: 600; }
        .nav-item { display: flex; align-items: center; gap: 14px; padding: 14px 18px; margin-bottom: 6px; border-radius: 12px; color: #888; text-decoration: none; transition: all 0.3s; font-size: 14px; font-weight: 500; }
        .nav-item:hover { background: rgba(255, 68, 68, 0.08); color: #ff4444; }
        .nav-item.active { background: rgba(255, 68, 68, 0.12); color: #ff4444; box-shadow: 0 0 15px rgba(255, 68, 68, 0.1); border: 1px solid rgba(255, 68, 68, 0.15); }
        .nav-item i { font-size: 18px; width: 24px; text-align: center; }
        .logout-btn { margin-top: 30px; padding-top: 20px; border-top: 1px solid #1a1a1a; }
        .logout-btn .nav-item { color: #ff5555; }
        .main-content { margin-left: 270px; padding: 35px; min-height: 100vh; background: #0a0a0a; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 35px; padding-bottom: 20px; border-bottom: 1px solid #1a1a1a; }
        .header h1 { font-size: 28px; font-weight: 700; }
        .form-container { background: #111; border: 1px solid #1a1a1a; border-radius: 16px; padding: 30px; max-width: 600px; }
        .form-group { margin-bottom: 22px; }
        .form-group label { display: block; margin-bottom: 8px; color: #aaa; font-size: 13px; font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px; }
        .form-control { width: 100%; padding: 12px 16px; background: #0a0a0a; border: 1px solid #222; border-radius: 10px; color: #fff; font-size: 14px; transition: all 0.3s; }
        .form-control:focus { outline: none; border-color: #ff4444; box-shadow: 0 0 10px rgba(255, 68, 68, 0.1); }
        select.form-control { cursor: pointer; }
        .btn { display: inline-flex; align-items: center; gap: 6px; padding: 12px 24px; border-radius: 10px; font-size: 14px; font-weight: 600; border: none; cursor: pointer; transition: all 0.3s; text-decoration: none; }
        .btn-primary { background: linear-gradient(135deg, #ff4444, #cc0000); color: white; box-shadow: 0 0 15px rgba(255, 68, 68, 0.3); }
        .btn-primary:hover { box-shadow: 0 0 25px rgba(255, 68, 68, 0.5); transform: translateY(-2px); }
        .btn-secondary { background: #1a1a1a; color: #888; border: 1px solid #222; margin-left: 10px; }
        .btn-secondary:hover { color: #fff; border-color: #444; }
    </style>
</head>
<body>
    <?php include '../includes/admin_sidebar.php'; ?>
    <div class="main-content">
        <div class="header">
            <h1><i class="fas fa-plus-circle"></i> Add Product</h1>
        </div>
        <div class="form-container">
            <form action="save_product.php" method="POST">
                <div class="form-group">
                    <label>Product Name</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <input type="text" name="category" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Price (Rs)</label>
                    <input type="number" step="0.01" name="price" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Stock Quantity</label>
                    <input type="number" name="stock" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" class="form-control">
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Product</button>
                <a href="products.php" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>
</body>
</html>