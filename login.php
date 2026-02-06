<?php
// Safe session start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

include_once('includes/db_config.php');
include_once('includes/validation.php');
include_once('includes/csrf.php');
include_once('includes/rate_limiter.php');
include_once('includes/ActivityLog.php');

$error = '';
$old_email = '';
$rate_limited = false;

// Check if rate limited before processing
if (is_login_limited()) {
    $rate_limited = true;
    $wait_time = login_available_in();
    $wait_minutes = ceil($wait_time / 60);
    $error = "অনেক বেশি লগইন চেষ্টা করা হয়েছে। অনুগ্রহ করে {$wait_minutes} মিনিট পর আবার চেষ্টা করুন।";
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && !$rate_limited) {
    // Verify CSRF token
    if (!csrf_verify()) {
        $error = 'অবৈধ অনুরোধ। অনুগ্রহ করে পেজ রিফ্রেশ করে আবার চেষ্টা করুন।';
    } else {
        $old_email = $_POST['email'] ?? '';
        
        // Validate input
        $validator = new Validator();
        $validator->required('email', $_POST['email'] ?? '', 'ইমেইল');
        $validator->email('email', $_POST['email'] ?? '');
        $validator->required('password', $_POST['password'] ?? '', 'পাসওয়ার্ড');
        
        if ($validator->fails()) {
            $error = $validator->getFirstError();
        } else {
            $email = sanitize_email($_POST['email']);
            $password = $_POST['password'];

            $stmt = $conn->prepare("SELECT id, password_hash, role FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $login_success = false;
            
            if ($user = $result->fetch_assoc()) {
                if (password_verify($password, $user['password_hash'])) {
                    $login_success = true;
                    
                    // Clear rate limit on successful login
                    clear_login_attempts($email);
                    
                    // Regenerate session ID for security
                    session_regenerate_id(true); 
                    
                    $_SESSION['user_id'] = $user['id'];
                    
                    // Regenerate CSRF token after successful login
                    CSRF::regenerate();
                    
                    // Log successful login
                    $activityLog = new ActivityLog($conn, $user['id']);
                    $activityLog->loginSuccess($user['id'], ['email' => $email]);

                    // Determine Redirect URL based on Role
                    $role = $user['role'];
                    $redirect_target = 'dashboard.php'; // Default

                    if ($role === 'SuperHospitalAdmin' || $role === 'HospitalAdmin') {
                        $redirect_target = 'admin/dashboard.php';
                    } elseif ($role === 'Doctor') {
                        $redirect_target = 'doctor/dashboard.php';
                    } elseif ($role === 'PharmacyAdmin') {
                        $redirect_target = 'pharmacy_admin/dashboard.php';
                    }
                    
                    // Override with requested URL if valid
                    $requested_url = $_GET['redirect_url'] ?? '';
                    if (!empty($requested_url) && preg_match('/^[a-zA-Z0-9_\-\/\.]+\.php(\?.*)?$/', $requested_url)) {
                        $redirect_target = $requested_url;
                    }
                    
                    header("Location: " . $redirect_target);
                    exit();
                }
            }
            
            if (!$login_success) {
                // Log failed login attempt
                $activityLog = new ActivityLog($conn);
                $activityLog->loginFailed($email, ['ip' => $_SERVER['REMOTE_ADDR'] ?? 'Unknown']);
                
                // Record failed login attempt
                record_login_attempt($email);
                
                $remaining = remaining_login_attempts($email);
                if ($remaining > 0) {
                    $error = "ভুল ইমেইল অথবা পাসওয়ার্ড। আর {$remaining}টি চেষ্টা বাকি আছে।";
                } else {
                    $wait_time = login_available_in($email);
                    $wait_minutes = ceil($wait_time / 60);
                    $error = "অনেক বেশি লগইন চেষ্টা করা হয়েছে। অনুগ্রহ করে {$wait_minutes} মিনিট পর আবার চেষ্টা করুন।";
                }
            }
        }
    }
}

include_once('includes/header.php'); 
?>
<style>
/* Login Page Animations */
@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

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
.form-group:nth-child(5) { animation-delay: 0.7s; }

.form-group input:focus {
    animation: pulse 0.3s ease-out;
    box-shadow: 0 0 0 3px rgba(39, 174, 96, 0.2);
}

.btn:hover {
    animation: pulse 0.3s ease-out;
    transform: translateY(-2px);
}

.auth-switch {
    animation: fadeInUp 0.5s ease-out 0.8s both;
}

.error-msg, .success-msg {
    animation: fadeIn 0.3s ease-out;
}
</style>
<main>
    <div class="auth-container">
        <form action="login.php" method="POST" class="auth-form">
            <?= csrf_field() ?>
            <h2><i class="fas fa-sign-in-alt"></i> আপনার অ্যাকাউন্টে লগ-ইন করুন</h2>
            <?php if($error): ?><p class="error-msg"><?= e($error) ?></p><?php endif; ?>
            <?php if(isset($_GET['registration']) && $_GET['registration'] == 'success'): ?>
                <p class="success-msg">রেজিস্ট্রেশন সফল হয়েছে! অনুগ্রহ করে লগ-ইন করুন।</p>
            <?php endif; ?>
            <div class="form-group">
                <label for="email"><i class="fas fa-envelope"></i> ইমেইল</label>
                <div class="input-icon-wrapper">
                    <i class="fas fa-envelope"></i>
                    <input type="email" name="email" value="<?= attr($old_email) ?>" required <?= $rate_limited ? 'disabled' : '' ?>>
                </div>
            </div>
            <div class="form-group">
                <label for="password"><i class="fas fa-lock"></i> পাসওয়ার্ড</label>
                <div class="input-icon-wrapper">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" required <?= $rate_limited ? 'disabled' : '' ?>>
                </div>
            </div>
            <button type="submit" class="btn auth-btn" <?= $rate_limited ? 'disabled' : '' ?>><i class="fas fa-sign-in-alt"></i> লগ-ইন করুন</button>
            <p class="auth-switch">অ্যাকাউন্ট নেই? <a href="register.php"><i class="fas fa-user-plus"></i> রেজিস্ট্রেশন করুন</a></p>
            <p class="auth-switch" style="margin-top: 10px; padding-top: 10px; border-top: 1px solid #e0e0e0;">
                <i class="fas fa-ambulance"></i> অ্যাম্বুলেন্স ড্রাইভার? 
                <a href="driver/login.php"><i class="fas fa-sign-in-alt"></i> ড্রাইভার লগইন</a>
            </p>
            <p class="auth-switch" style="margin-top: 5px;">
                <!-- Pharmacy Link Removed -->
            </p>
        </form>
    </div>
</main>
<?php include_once('includes/footer.php'); ?>
