<?php
include 'includes/db.php';

// Already logged in? Redirect
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'admin') {
        header("Location: pages/dashboard.php");
    } else {
        header("Location: pages/staff-dashboard.php");
    }
    exit();
}

// Not logged in? Go to login
header("Location: pages/login.php");
exit();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login - RetailFlow AI</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background: #0a0a0a; color: #ffffff; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .login-box { background: #111; border: 1px solid #1a1a1a; border-radius: 20px; padding: 50px; width: 100%; max-width: 420px; box-shadow: 0 0 40px rgba(255, 68, 68, 0.08); }
        .login-brand { display: flex; align-items: center; justify-content: center; gap: 14px; margin-bottom: 35px; }
        .login-logo { width: 55px; height: 55px; background: linear-gradient(135deg, #ff4444, #cc0000); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 800; color: white; font-size: 20px; box-shadow: 0 0 25px rgba(255, 68, 68, 0.5); }
        .login-brand h2 { font-size: 24px; font-weight: 700; }
        .login-brand span { color: #ff4444; font-size: 12px; letter-spacing: 2px; text-transform: uppercase; display: block; text-align: center; margin-top: 4px; }
        .form-group { margin-bottom: 22px; }
        .form-group label { display: block; margin-bottom: 8px; color: #888; font-size: 13px; font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px; }
        .form-control { width: 100%; padding: 14px 16px; background: #0a0a0a; border: 1px solid #222; border-radius: 12px; color: #fff; font-size: 15px; transition: all 0.3s; }
        .form-control:focus { outline: none; border-color: #ff4444; box-shadow: 0 0 12px rgba(255, 68, 68, 0.15); }
        .login-btn { width: 100%; padding: 14px; background: linear-gradient(135deg, #ff4444, #cc0000); color: white; border: none; border-radius: 12px; font-size: 15px; font-weight: 700; cursor: pointer; box-shadow: 0 0 20px rgba(255, 68, 68, 0.3); transition: all 0.3s; margin-top: 10px; }
        .login-btn:hover { box-shadow: 0 0 30px rgba(255, 68, 68, 0.5); transform: translateY(-2px); }
        .alert { padding: 12px 16px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; background: rgba(255, 68, 68, 0.1); border: 1px solid rgba(255, 68, 68, 0.2); color: #ff6666; }
        .hint { text-align: center; margin-top: 25px; color: #444; font-size: 12px; line-height: 1.6; }
    </style>
</head>
<body>
    <div class="login-box">
        <div class="login-brand">
            <div class="login-logo">RF</div>
            <div>
                <h2>RETAILFLOW AI</h2>
                <span>Professional Retail System</span>
            </div>
        </div>
        <?php if ($error): ?><div class="alert"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div><?php endif; ?>
        <form method="POST">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" class="form-control" placeholder="Enter username" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" class="form-control" placeholder="Enter password" required>
            </div>
            <button type="submit" class="login-btn">LOGIN</button>
        </form>
        <div class="hint">
            Admin: admin / admin123<br>
            Staff: staff / staff123
        </div>
    </div>
</body>
</html>