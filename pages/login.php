<?php
include '../includes/db.php';

// Emergency logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Already logged in? Go to correct dashboard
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
    $user = $_POST['username'] ?? '';
    $pass = $_POST['password'] ?? '';
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? AND password = ?");
    $stmt->bind_param("ss", $user, $pass);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['username'] = $row['username'];
        $_SESSION['role'] = $row['role'];
        if ($row['role'] == 'admin') {
            header("Location: dashboard.php");
        } else {
            header("Location: staff_dashboard.php");
        }
        exit();
    } else {
        $error = "Invalid username or password!";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login - RetailFlow AI</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
            font-family: 'Inter', sans-serif; 
        }
        
        body { 
            background: #0a0a0a; 
            color: #ffffff; 
            min-height: 100vh; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
        }
        
        /* Login box with same neon border as logo */
        .login-box { 
            background: #111; 
            border-radius: 20px; 
            padding: 50px; 
            width: 100%; 
            max-width: 420px; 
            position: relative;
            overflow: hidden;
            /* Same border style as logo */
            border: 2px solid #fd0202;
            box-shadow: 
                0 0 15px rgba(255, 107, 107, 0.5),
                0 0 30px rgba(255, 107, 107, 0.2),
                0 0 45px rgba(255, 107, 107, 0.1);
        }
        
        /* Logo Section - Centered on Top */
        .login-logo-section {
            text-align: center;
            margin-bottom: 30px;
        }
        
        /* Bigger logo - 110px */
        .login-logo-img {
            width: 110px;
            height: 110px;
            border-radius: 50%;
            object-fit: contain;
            /* Same neon border style */
            border: 2px solid #fc0202;
            box-shadow: 
                0 0 15px rgba(255, 107, 107, 0.5),
                0 0 30px rgba(255, 107, 107, 0.2),
                0 0 45px rgba(255, 107, 107, 0.1);
            padding: 4px;
            background: #0a0a0a;
            margin-bottom: 20px;
            display: inline-block;
        }
        
        .login-logo-img[src=""] {
            display: none;
        }
        
        /* Fallback logo circle when image fails - same size */
        .logo-fallback {
            width: 110px;
            height: 110px;
            border-radius: 50%;
            background: linear-gradient(135deg, #fb0303, #f90303);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            color: white;
            font-size: 36px;
            /* Same neon border style */
            border: 2px solid #fd0404;
            box-shadow: 
                0 0 15px rgba(255, 107, 107, 0.5),
                0 0 30px rgba(255, 107, 107, 0.2),
                0 0 45px rgba(255, 107, 107, 0.1);
            margin-bottom: 20px;
        }
        
        .login-brand-name {
            font-size: 26px;
            font-weight: 700;
            color: #fff;
            letter-spacing: 2px;
            text-transform: uppercase;
        }
        
        .login-brand-tagline {
            color: #fc0404;
            font-size: 12px;
            letter-spacing: 4px;
            text-transform: uppercase;
            margin-top: 8px;
            font-weight: 600;
        }
        
        /* Red separator */
        .login-separator {
            height: 1px;
            background: linear-gradient(90deg, transparent, #f90101, transparent);
            margin: 0 0 28px 0;
            opacity: 0.5;
        }
        
        .form-group { 
            margin-bottom: 22px; 
        }
        
        .form-group label { 
            display: block; 
            margin-bottom: 8px; 
            color: #888; 
            font-size: 13px; 
            font-weight: 500; 
            text-transform: uppercase; 
            letter-spacing: 0.5px; 
        }
        
        .form-control { 
            width: 100%; 
            padding: 14px 16px; 
            background: #0a0a0a; 
            border: 1px solid #222; 
            border-radius: 12px; 
            color: #fff; 
            font-size: 15px; 
            transition: all 0.3s; 
        }
        
        .form-control:focus { 
            outline: none; 
            border-color: #fe0303; 
            box-shadow: 0 0 12px rgba(255, 68, 68, 0.15); 
        }
        
        /* Password input wrapper with toggle */
        .password-wrapper {
            position: relative;
        }
        
        .password-wrapper .form-control {
            padding-right: 45px;
        }
        
        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #666;
            font-size: 16px;
            cursor: pointer;
            padding: 5px;
            transition: color 0.3s;
        }
        
        .password-toggle:hover {
            color: #fc0303;
        }
        
        .login-btn { 
            width: 100%; 
            padding: 14px; 
            background: linear-gradient(135deg, #fe0303, #fb0303); 
            color: white; 
            border: none; 
            border-radius: 12px; 
            font-size: 15px; 
            font-weight: 700; 
            cursor: pointer; 
            box-shadow: 0 0 20px rgba(255, 68, 68, 0.3); 
            transition: all 0.3s; 
            margin-top: 10px; 
        }
        
        .login-btn:hover { 
            box-shadow: 0 0 30px rgba(255, 68, 68, 0.5); 
            transform: translateY(-2px); 
        }
        
        .alert { 
            padding: 12px 16px; 
            border-radius: 10px; 
            margin-bottom: 20px; 
            font-size: 14px; 
            background: rgba(255, 68, 68, 0.1); 
            border: 1px solid rgba(255, 68, 68, 0.2); 
            color: #fc0404; 
        }
        
        .hint { 
            text-align: center; 
            margin-top: 25px; 
            color: #444; 
            font-size: 12px; 
            line-height: 1.6; 
        }
        
        .emergency { 
            text-align: center; 
            margin-top: 15px; 
        }
        
        .emergency a { 
            color: #fe0202; 
            font-size: 12px; 
            text-decoration: none; 
        }
    </style>
</head>
<body>
    <div class="login-box">
        <!-- Logo Section - Centered on Top -->
        <div class="login-logo-section">
            <img src="../assets/logo.png" alt="RetailFlow AI" class="login-logo-img" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';">
            <div class="logo-fallback" style="display:none;">RF</div>
            <div class="login-brand-name">RETAILFLOW AI</div>
            <div class="login-brand-tagline">Professional Retail System</div>
        </div>
        
        <!-- Red separator -->
        <div class="login-separator"></div>
        
        <?php if ($error): ?>
            <div class="alert">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" class="form-control" placeholder="Enter username" required>
            </div>
            
            <div class="form-group">
                <label>Password</label>
                <div class="password-wrapper">
                    <input type="password" name="password" id="password" class="form-control" placeholder="Enter password" required>
                    <button type="button" class="password-toggle" onclick="togglePassword()" title="Show/Hide Password">
                        <i class="fas fa-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>
            
            <button type="submit" class="login-btn">LOGIN</button>
        </form>
        
        <div class="hint">
            Admin: admin / admin123<br>
            Staff: staff / staff123
        </div>
        
        <div class="emergency">
            <a href="login.php?logout=1">
                <i class="fas fa-power-off"></i> Force Clear Session
            </a>
        </div>
    </div>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eyeIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.classList.remove('fa-eye');
                eyeIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                eyeIcon.classList.remove('fa-eye-slash');
                eyeIcon.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html>