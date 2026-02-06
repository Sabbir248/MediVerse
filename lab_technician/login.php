<?php
include_once('../includes/db_config.php');
include_once('../includes/ActivityLog.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT u.id, u.full_name, u.password_hash, u.role, u.profile_image, u.is_active FROM users u WHERE u.email = ? AND u.role = 'Technician' LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {
        if ($user['is_active'] == 0) {
            $error = 'আপনার অ্যাকাউন্টটি নিষ্ক্রিয় করা হয়েছে।';
        } elseif (password_verify($password, $user['password_hash'])) {
            session_start();
            session_regenerate_id(true);

            $_SESSION['admin_user_id'] = $user['id'];
            $_SESSION['admin_user_full_name'] = $user['full_name'];
            $_SESSION['admin_user_role'] = $user['role'];
            $_SESSION['admin_user_profile_image'] = $user['profile_image'];
            
            // Log successful technician login
            $activityLog = new ActivityLog($conn, $user['id']);
            $activityLog->loginSuccess($user['id'], ['email' => $email, 'role' => 'Technician']);

            header("Location: dashboard.php");
            exit();
        } else {
            // Log failed technician login
            $activityLog = new ActivityLog($conn);
            $activityLog->loginFailed($email, ['ip' => $_SERVER['REMOTE_ADDR'] ?? 'Unknown', 'role' => 'Technician']);
            
            $error = 'ভুল ইমেইল অথবা পাসওয়ার্ড।';
        }
    } else {
        // Log failed technician login - no user found
        $activityLog = new ActivityLog($conn);
        $activityLog->loginFailed($email, ['ip' => $_SERVER['REMOTE_ADDR'] ?? 'Unknown', 'role' => 'Technician']);
        
        $error = 'ভুল ইমেইল অথবা পাসওয়ার্ড।';
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <title>ল্যাব টেকনিশিয়ান লগইন</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        .input-icon-wrapper {
            position: relative;
        }
        .input-icon-wrapper i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #888;
        }
        .input-icon-wrapper input {
            padding-left: 40px;
        }
        
        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes slideInLeft {
            from {
                opacity: 0;
                transform: translateX(-30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
        
        .auth-container {
            animation: fadeInUp 0.6s ease-out;
        }
        
        .auth-form {
            animation: fadeInUp 0.7s ease-out 0.2s both;
        }
        
        .auth-form h2 {
            animation: slideInLeft 0.5s ease-out 0.3s both;
        }
        
        .form-group {
            animation: fadeInUp 0.5s ease-out forwards;
            opacity: 0;
        }
        
        .form-group:nth-child(2) { animation-delay: 0.4s; }
        .form-group:nth-child(3) { animation-delay: 0.5s; }
        .form-group:nth-child(4) { animation-delay: 0.6s; }
        
        .form-group input:focus {
            animation: pulse 0.3s ease-out;
            box-shadow: 0 0 0 3px rgba(39, 174, 96, 0.2);
        }
        
        .btn:hover {
            animation: pulse 0.3s ease-out;
            transform: translateY(-2px);
        }
        
        .auth-switch {
            animation: fadeInUp 0.5s ease-out 0.7s both;
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <form action="login.php" method="POST" class="auth-form">
            <h2><i class="fas fa-flask"></i> ল্যাব টেকনিশিয়ান লগইন</h2>
            <?php if($error): ?><p class="error-msg"><?= htmlspecialchars($error) ?></p><?php endif; ?>
            <div class="form-group">
                <label><i class="fas fa-envelope"></i> ইমেইল</label>
                <div class="input-icon-wrapper">
                    <i class="fas fa-envelope"></i>
                    <input type="email" name="email" required>
                </div>
            </div>
            <div class="form-group">
                <label><i class="fas fa-lock"></i> পাসওয়ার্ড</label>
                <div class="input-icon-wrapper">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" required>
                </div>
            </div>
            <button type="submit" class="btn auth-btn"><i class="fas fa-sign-in-alt"></i> লগ-ইন করুন</button>
            <p class="auth-switch">
                <a href="register.php"><i class="fas fa-user-plus"></i> রেজিস্ট্রেশন করুন</a> | <a href="../index.php"><i class="fas fa-home"></i> হোমপেজে ফিরে যান</a>
            </p>
        </form>
    </div>
</body>
</html>
