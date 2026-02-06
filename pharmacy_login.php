<?php
session_start();
require_once('includes/db_config.php');

// Redirect if already logged in
if (isset($_SESSION['user_id']) && isset($_SESSION['user_role'])) {
    if ($_SESSION['user_role'] === 'PharmacyAdmin') {
        header("Location: pharmacy_admin/dashboard.php");
        exit();
    } elseif ($_SESSION['user_role'] === 'PharmacyStaff') {
        header("Location: pharmacy_staff/dashboard.php");
        exit();
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = "Please fill in all fields";
    } else {
        $stmt = $conn->prepare("SELECT id, full_name, password_hash, role FROM users WHERE email = ? AND role IN ('PharmacyAdmin', 'PharmacyStaff')");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($user = $result->fetch_assoc()) {
            if (password_verify($password, $user['password_hash'])) {
                // Set Session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_role'] = $user['role'];
                
                // Redirect based on role
                if ($user['role'] === 'PharmacyAdmin') {
                    header("Location: pharmacy_admin/dashboard.php");
                } else {
                    header("Location: pharmacy_staff/dashboard.php");
                }
                exit();
            } else {
                $error = "Invalid password";
            }
        } else {
            // Check if there is a pending or rejected application
            $stmt_app = $conn->prepare("SELECT status, rejection_reason FROM pharmacy_applications WHERE email = ? ORDER BY created_at DESC LIMIT 1");
            $stmt_app->bind_param("s", $email);
            $stmt_app->execute();
            $result_app = $stmt_app->get_result();
            
            if ($app = $result_app->fetch_assoc()) {
                if ($app['status'] === 'Pending') {
                    $error = "আপনার ফার্মেসী রিকুয়েস্টটি এখনো পেন্ডিং আছে। অনুগ্রহ করে অ্যাডমিন অ্যাপ্রুভাল এর জন্য অপেক্ষা করুন।";
                } elseif ($app['status'] === 'Rejected') {
                    $reason = htmlspecialchars($app['rejection_reason']);
                    $error = "আপনার ফার্মেসী রিকুয়েস্টটি রিজেক্ট করা হয়েছে। কারণ: $reason";
                } else {
                    $error = "Invalid email or unauthorized access";
                }
            } else {
                $error = "Invalid email or unauthorized access";
            }
            $stmt_app->close();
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
    <title>Pharmacy Login - MediVerse</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            min-height: 100vh;
        }

        .login-container {
            background: white;
            width: 100%;
            max-width: 420px;
            padding: 45px 40px;
            border-radius: 24px;
            box-shadow: 0 25px 80px rgba(0,0,0,0.15);
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .login-container::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 200%;
            background: radial-gradient(circle, rgba(102, 126, 234, 0.05) 0%, transparent 70%);
            pointer-events: none;
        }

        .logo-area {
            margin-bottom: 35px;
        }

        .logo-area i {
            font-size: 50px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            width: 100px;
            height: 100px;
            line-height: 100px;
            border-radius: 50%;
            margin-bottom: 20px;
            display: inline-block;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.2);
        }

        .logo-area h2 {
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 8px;
        }
        
        .logo-area p {
            color: #95a5a6;
            font-size: 15px;
        }

        .form-group {
            margin-bottom: 22px;
            text-align: left;
        }

        .form-group label {
            display: block;
            margin-bottom: 10px;
            color: #2c3e50;
            font-weight: 600;
            font-size: 14px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper i {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: #95a5a6;
            font-size: 16px;
        }

        .form-control {
            width: 100%;
            padding: 15px 18px 15px 50px;
            border: 2px solid #e8ecf1;
            border-radius: 12px;
            font-size: 15px;
            transition: all 0.3s ease;
            background: #f8f9fa;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
            background: white;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }

        .btn-login {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 17px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 15px;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
        }

        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 40px rgba(102, 126, 234, 0.4);
        }

        .error-msg {
            background: linear-gradient(135deg, #fee2e2, #fecaca);
            color: #dc2626;
            padding: 14px 18px;
            border-radius: 12px;
            font-size: 14px;
            margin-bottom: 25px;
            text-align: left;
            display: flex;
            align-items: center;
            gap: 12px;
            border-left: 4px solid #dc2626;
        }

        .error-msg i {
            font-size: 18px;
        }

        .register-link {
            margin-top: 30px;
            font-size: 15px;
            color: #7f8c8d;
            border-top: 2px solid #f0f2f5;
            padding-top: 25px;
        }

        .register-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }

        .register-link a:hover {
            color: #764ba2;
            text-decoration: underline;
        }

        @media (max-width: 480px) {
            .login-container {
                padding: 35px 25px;
            }
            
            .logo-area h2 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="logo-area">
            <i class="fas fa-prescription-bottle-alt"></i>
            <h2>Pharmacy Portal</h2>
            <p>Authorized Personnel Only</p>
        </div>

        <?php if($error): ?>
            <div class="error-msg">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Email Address</label>
                <div class="input-wrapper">
                    <i class="fas fa-envelope"></i>
                    <input type="email" name="email" class="form-control" placeholder="Enter your email" required>
                </div>
            </div>

            <div class="form-group">
                <label>Password</label>
                <div class="input-wrapper">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
                </div>
            </div>

            <button type="submit" class="btn-login">Login to Portal</button>
        </form>

        <div class="register-link">
            New Pharmacy? <a href="pharmacy_apply.php">Submit Application</a>
        </div>
    </div>
</body>
</html>
