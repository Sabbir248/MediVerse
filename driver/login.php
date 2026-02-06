<?php
session_start();
require_once '../includes/db_config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login_input = trim($_POST['login_input']);
    $password = $_POST['password'];
    
    // Find user by email or phone
    $stmt = $conn->prepare("SELECT id, full_name, password_hash, role FROM users WHERE (email = ? OR phone = ?) AND role = 'AmbulanceDriver' AND is_active = 1");
    $stmt->bind_param("ss", $login_input, $login_input);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    if ($user && password_verify($password, $user['password_hash'])) {
        // Check if driver profile exists
        $driver_stmt = $conn->prepare("SELECT id FROM ambulance_drivers WHERE user_id = ? AND deleted_at IS NULL");
        $driver_stmt->bind_param("i", $user['id']);
        $driver_stmt->execute();
        $driver = $driver_stmt->get_result()->fetch_assoc();
        
        if ($driver) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = 'AmbulanceDriver';
            $_SESSION['driver_id'] = $driver['id'];
            
            header("Location: index.php");
            exit();
        } else {
            $error = "ড্রাইভার প্রোফাইল পাওয়া যায়নি!";
        }
    } else {
        $error = "ভুল ইমেইল/ফোন নম্বর বা পাসওয়ার্ড!";
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ড্রাইভার লগইন - MediVerse</title>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Noto Sans Bengali', sans-serif; }
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            padding: 20px;
        }
        .login-container {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            width: 100%;
            max-width: 400px;
        }
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .login-header .icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            color: white;
            font-size: 36px;
        }
        .login-header h1 { color: #333; font-size: 24px; }
        .login-header p { color: #666; font-size: 14px; margin-top: 5px; }
        
        .form-group { margin-bottom: 20px; }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
        }
        .form-group input {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #eee;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s;
        }
        .form-group input:focus {
            border-color: #e74c3c;
            outline: none;
        }
        
        .btn-login {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(231,76,60,0.4);
        }
        
        .error-msg {
            background: #fdf0ed;
            color: #e74c3c;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            text-align: center;
        }
        
        .register-link {
            text-align: center;
            margin-top: 20px;
            color: #666;
        }
        .register-link a { color: #e74c3c; text-decoration: none; font-weight: 500; }
        
        .back-link {
            text-align: center;
            margin-top: 15px;
        }
        .back-link a { color: #888; text-decoration: none; font-size: 14px; }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <div class="icon"><i class="fas fa-ambulance"></i></div>
            <h1>ড্রাইভার লগইন</h1>
            <p>অ্যাম্বুলেন্স ড্রাইভার প্যানেল</p>
        </div>
        
        <?php if ($error): ?>
            <div class="error-msg"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label><i class="fas fa-user"></i> ইমেইল / ফোন নম্বর</label>
                <input type="text" name="login_input" placeholder="ইমেইল বা ফোন নম্বর" required>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-lock"></i> পাসওয়ার্ড</label>
                <input type="password" name="password" placeholder="পাসওয়ার্ড" required>
            </div>
            
            <button type="submit" class="btn-login">
                <i class="fas fa-sign-in-alt"></i> লগইন করুন
            </button>
        </form>
        
        <div class="register-link">
            নতুন ড্রাইভার? <a href="register.php">রেজিস্টার করুন</a>
        </div>
        
        <div class="back-link">
            <a href="../index.php"><i class="fas fa-arrow-left"></i> হোম পেজে ফিরে যান</a>
        </div>
    </div>
</body>
</html>
