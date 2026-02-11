<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include_once('../includes/db_config.php');
include_once('../includes/ActivityLog.php');

$error = '';
if (isset($_GET['error'])) {
    if ($_GET['error'] === 'no_profile') { $error = 'আপনার ডাক্তার/টেকনিশিয়ান প্রোফাইলটি এখনও সম্পূর্ণরূপে সেটআপ করা হয়নি।'; } 
    elseif ($_GET['error'] === 'auth') { $error = 'এই পেজটি অ্যাক্সেস করার জন্য আপনাকে লগ-ইন করতে হবে।'; }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // --- FINAL & CORRECTED QUERY for LOGIN ---
    // This query now ONLY joins with the `branch_admins` table to find the branch ID.
    // Also fetches hospital status and license_expiry_date for license enforcement.
    $stmt = $conn->prepare("
        SELECT 
            u.id, u.full_name, u.password_hash, u.role, u.profile_image, u.is_active,
            ba.branch_id,
            h.name AS hospital_name,
            h.status AS hospital_status,
            h.license_expiry_date
        FROM users u 
        LEFT JOIN branch_admins ba ON u.id = ba.user_id
        LEFT JOIN hospital_branches hb ON ba.branch_id = hb.id
        LEFT JOIN hospitals h ON hb.hospital_id = h.id
        WHERE u.email = ? AND u.role IN ('SuperHospitalAdmin', 'SubHospitalAdmin', 'LabAdmin', 'SystemAdmin', 'Doctor', 'Technician')
        LIMIT 1
    ");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($user = $result->fetch_assoc()) {
        if ($user['is_active'] == 0) {
            $error = 'আপনার অ্যাকাউন্টটি নিষ্ক্রিয় করা হয়েছে।';
        } elseif (password_verify($password, $user['password_hash'])) {
            
            // --- LICENSE EXPIRY CHECK ---
            // Block hospital admins if license has expired (SystemAdmin is exempt)
            if ($user['role'] !== 'SystemAdmin' && 
                in_array($user['role'], ['SuperHospitalAdmin', 'SubHospitalAdmin']) && 
                isset($user['hospital_status']) && 
                $user['hospital_status'] === 'LicenseExpired') {
                $error = 'আপনার হাসপাতালের লাইসেন্সের মেয়াদ উত্তীর্ণ হয়েছে। অনুগ্রহ করে লাইসেন্স নবায়নের জন্য সিস্টেম অ্যাডমিনের সাথে যোগাযোগ করুন।';
            } else {
            session_regenerate_id(true);
            
            $_SESSION['admin_user_id'] = $user['id'];
            $_SESSION['admin_user_full_name'] = $user['full_name'];
            $_SESSION['admin_user_role'] = $user['role'];
            $_SESSION['admin_user_profile_image'] = $user['profile_image'];
            
            // Log successful admin login
            $activityLog = new ActivityLog($conn, $user['id']);
            $activityLog->loginSuccess($user['id'], ['email' => $email, 'role' => $user['role']]);

            // Redirect based on role
             if ($user['role'] === 'SystemAdmin') {
                header("Location: ../system_admin/dashboard.php");
                exit();
            } else { // For SuperHospitalAdmin, SubHospitalAdmin, LabAdmin
                // Allow SuperHospitalAdmin and SubHospitalAdmin to login even without a branch
                if (empty($user['branch_id']) && !in_array($user['role'], ['SuperHospitalAdmin', 'SubHospitalAdmin'])) {
                    $error = "আপনাকে এখনও কোনো শাখার দায়িত্বে নিয়োগ দেওয়া হয়নি।";
                } else {
                    $_SESSION['admin_branch_id'] = $user['branch_id'];
                    $_SESSION['admin_hospital_name'] = $user['hospital_name']; 
                    
                    if ($user['role'] === 'LabAdmin') {
                        $redirect_page = '../lab_admin/index.php';
                    } else {
                        // Redirect to dashboard.php instead of index.php (login page)
                        $redirect_page = 'dashboard.php';
                    }
                    
                    header("Location: $redirect_page");
                    exit();
                }
            }
            } // end license check
        } else { 
            // Log failed admin login
            $activityLog = new ActivityLog($conn);
            $activityLog->loginFailed($email, ['ip' => $_SERVER['REMOTE_ADDR'] ?? 'Unknown']);
            
            $error = 'ভুল ইমেইল অথবা পাসওয়ার্ড।'; 
        }
    } else { 
        // Log failed admin login - no user found
        $activityLog = new ActivityLog($conn);
        $activityLog->loginFailed($email, ['ip' => $_SERVER['REMOTE_ADDR'] ?? 'Unknown']);
        
        $error = 'ভুল ইমেইল, পাসওয়ার্ড, অথবা আপনার অ্যাডমিন/প্রফেশনাল অ্যাক্সেস নেই।'; 
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <title>MediVerse - প্রফেশনাল লগইন</title>
    <link rel="stylesheet" href="admin_style.css">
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
        
        .login-container {
            animation: fadeInUp 0.6s ease-out;
        }
        
        .login-form {
            animation: fadeInUp 0.7s ease-out 0.2s both;
        }
        
        .login-form h2 {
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
        }
        
        .btn:hover {
            animation: pulse 0.3s ease-out;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="login-container">
        <form action="index.php" method="POST" class="login-form">
            <h2><i class="fas fa-user-shield"></i> MediVerse প্রফেশনাল প্যানেল</h2>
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
           
        </form>
    </div>
</body>
</html>
