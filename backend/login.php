<?php
require_once '../includes/db.php';

// Already logged in? Go to dashboard
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'admin') {
        header("Location: dashboard.php");
    } else {
        header("Location: staff_dashboard.php");
    }
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password!';
    } else {
        $stmt = $conn->prepare("SELECT id, username, password, role FROM users WHERE username = ? AND password = ?");
        $stmt->bind_param("ss", $username, $password);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result && $result->num_rows > 0) {
            $user = $result->fetch_assoc();
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            
            if ($user['role'] == 'admin') {
                header("Location: dashboard.php");
            } else {
                header("Location: staff_dashboard.php");
            }
            exit();
        } else {
            $error = 'Invalid username or password!';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - RetailFlow AI</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0a0a0a 0%, #1a0a0a 50%, #0a0a0a 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
        }
        .login-container {
            width: 100%;
            max-width: 420px;
            padding: 40px;
            background: #111111;
            border: 1px solid #1f1f1f;
            border-radius: 20px;
            box-shadow: 0 0 40px rgba(229, 9, 20, 0.3), 0 0 80px rgba(229, 9, 20, 0.1);
            text-align: center;
        }
        .logo-circle {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, #e50914, #8b0000);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 28px;
            font-weight: 700;
            color: white;
            box-shadow: 0 0 20px rgba(229, 9, 20, 0.5);
            border: 2px solid #e50914;
        }
        .login-title { font-size: 28px; font-weight: 700; margin-bottom: 8px; letter-spacing: 1px; }
        .login-subtitle { color: #a0a0a0; margin-bottom: 30px; font-size: 14px; }
        .input-group { margin-bottom: 20px; text-align: left; }
        .input-group label { display: block; margin-bottom: 8px; font-size: 13px; color: #a0a0a0; font-weight: 500; }
        .input-group input {
            width: 100%;
            padding: 14px 16px;
            background: #0a0a0a;
            border: 1px solid #1f1f1f;
            border-radius: 12px;
            color: #ffffff;
            font-size: 15px;
            transition: all 0.3s ease;
        }
        .input-group input:focus { outline: none; border-color: #e50914; box-shadow: 0 0 10px rgba(229, 9, 20, 0.4); }
        .btn-login {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #e50914, #8b0000);
            border: none;
            border-radius: 12px;
            color: white;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 0 20px rgba(229, 9, 20, 0.4);
            margin-top: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .btn-login:hover { transform: translateY(-2px); box-shadow: 0 0 30px rgba(229, 9, 20, 0.6); }
        .error-msg {
            color: #e50914;
            font-size: 14px;
            margin-top: 15px;
            padding: 12px;
            background: rgba(229, 9, 20, 0.1);
            border-radius: 8px;
            border: 1px solid rgba(229, 9, 20, 0.3);
        }
        .hint-box { margin-top: 25px; padding-top: 20px; border-top: 1px solid #1f1f1f; }
        .hint-box p { font-size: 12px; color: #666; line-height: 1.8; }
        .hint-box strong { color: #a0a0a0; }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="logo-circle">RF</div>
        <h1 class="login-title">RETAILFLOW AI</h1>
        <p class="login-subtitle">Professional Retail Management System</p>
        
        <form method="POST" action="">
            <div class="input-group">
                <label><i class="fas fa-user"></i> Username</label>
                <input type="text" name="username" placeholder="Enter username" required autocomplete="off">
            </div>
            <div class="input-group">
                <label><i class="fas fa-lock"></i> Password</label>
                <input type="password" name="password" placeholder="Enter password" required>
            </div>
            <button type="submit" class="btn-login">
                <i class="fas fa-sign-in-alt"></i> LOGIN
            </button>
        </form>
        
        <?php if (!empty($error)): ?>
            <div class="error-msg">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <div class="hint-box">
            <p>
                <strong>Admin:</strong> admin / admin123<br>
                <strong>Staff:</strong> staff / staff123
            </p>
        </div>
    </div>
</body>
</html>