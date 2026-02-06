<?php
session_start();
require_once '../includes/db_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'AmbulanceDriver') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success = $error = '';

// Get driver info
$stmt = $conn->prepare("
    SELECT ad.*, u.full_name, u.phone, u.email, u.profile_image
    FROM ambulance_drivers ad
    JOIN users u ON ad.user_id = u.id
    WHERE ad.user_id = ? AND ad.deleted_at IS NULL
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$driver = $stmt->get_result()->fetch_assoc();

if (!$driver) {
    die("Driver profile not found.");
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Verify current password
    $stmt = $conn->prepare("SELECT password_hash FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    if (!password_verify($current_password, $user['password_hash'])) {
        $error = "বর্তমান পাসওয়ার্ড সঠিক নয়!";
    } elseif ($new_password !== $confirm_password) {
        $error = "নতুন পাসওয়ার্ড মিলছে না!";
    } elseif (strlen($new_password) < 6) {
        $error = "পাসওয়ার্ড কমপক্ষে ৬ অক্ষর হতে হবে!";
    } else {
        $new_hash = password_hash($new_password, PASSWORD_BCRYPT);
        $stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        $stmt->bind_param("si", $new_hash, $user_id);
        if ($stmt->execute()) {
            $success = "পাসওয়ার্ড সফলভাবে পরিবর্তন হয়েছে!";
        } else {
            $error = "পাসওয়ার্ড পরিবর্তন করতে সমস্যা হয়েছে!";
        }
    }
}

// Handle availability settings
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_settings'])) {
    $is_available = isset($_POST['is_available']) ? 1 : 0;
    
    $stmt = $conn->prepare("UPDATE ambulance_drivers SET is_available = ? WHERE id = ?");
    $stmt->bind_param("ii", $is_available, $driver['id']);
    
    if ($stmt->execute()) {
        $success = "সেটিংস আপডেট হয়েছে!";
        $driver['is_available'] = $is_available;
    } else {
        $error = "সেটিংস আপডেট করতে সমস্যা হয়েছে!";
    }
}

$page_title = "সেটিংস";
include 'includes/header.php';
?>

<style>
    .settings-card {
        background: white;
        border-radius: 12px;
        padding: 25px;
        margin-bottom: 20px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.08);
    }
    .settings-card h3 {
        margin-bottom: 20px;
        color: #333;
        display: flex;
        align-items: center;
        gap: 10px;
        padding-bottom: 15px;
        border-bottom: 1px solid #eee;
    }
    
    .setting-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px 0;
        border-bottom: 1px solid #f0f0f0;
    }
    .setting-item:last-child { border-bottom: none; }
    .setting-info h4 { margin-bottom: 5px; color: #333; }
    .setting-info p { font-size: 13px; color: #999; }
    
    .toggle-switch {
        position: relative;
        width: 50px;
        height: 26px;
    }
    .toggle-switch input { opacity: 0; width: 0; height: 0; }
    .toggle-slider {
        position: absolute;
        cursor: pointer;
        top: 0; left: 0; right: 0; bottom: 0;
        background-color: #ccc;
        border-radius: 26px;
        transition: 0.3s;
    }
    .toggle-slider:before {
        position: absolute;
        content: "";
        height: 20px;
        width: 20px;
        left: 3px;
        bottom: 3px;
        background-color: white;
        border-radius: 50%;
        transition: 0.3s;
    }
    input:checked + .toggle-slider { background-color: #27ae60; }
    input:checked + .toggle-slider:before { transform: translateX(24px); }
    
    .form-group { margin-bottom: 20px; }
    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #333;
    }
    .form-group input {
        width: 100%;
        padding: 12px 15px;
        border: 1px solid #ddd;
        border-radius: 8px;
        font-size: 15px;
    }
    .form-group input:focus { outline: none; border-color: #e74c3c; }
    
    .btn-submit {
        background: linear-gradient(135deg, #e74c3c, #c0392b);
        color: white;
        border: none;
        padding: 14px 30px;
        border-radius: 8px;
        font-size: 16px;
        cursor: pointer;
        width: 100%;
    }
    .btn-submit:hover { opacity: 0.9; }
    
    .btn-danger {
        background: transparent;
        color: #e74c3c;
        border: 2px solid #e74c3c;
        padding: 14px 30px;
        border-radius: 8px;
        font-size: 16px;
        cursor: pointer;
        width: 100%;
        margin-top: 10px;
        display: block;
        text-align: center;
        text-decoration: none;
    }
    .btn-danger:hover { background: #e74c3c; color: white; }
    
    .info-box {
        background: #e3f2fd;
        border-left: 4px solid #1976d2;
        padding: 15px;
        border-radius: 0 8px 8px 0;
        margin-bottom: 20px;
    }
    .info-box p { color: #1976d2; font-size: 14px; }
</style>

<?php if ($success): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
<?php endif; ?>

<!-- Availability Settings -->
<div class="settings-card">
    <h3><i class="fas fa-sliders-h"></i> অ্যাভেইলেবিলিটি সেটিংস</h3>
    <form method="POST">
        <input type="hidden" name="update_settings" value="1">
        
        <div class="setting-item">
            <div class="setting-info">
                <h4>রাইড গ্রহণ করুন</h4>
                <p>অনলাইন থাকলে নতুন রাইড রিকোয়েস্ট পাবেন</p>
            </div>
            <label class="toggle-switch">
                <input type="checkbox" name="is_available" <?php echo $driver['is_available'] ? 'checked' : ''; ?>>
                <span class="toggle-slider"></span>
            </label>
        </div>
        
        <button type="submit" class="btn-submit" style="margin-top: 20px;">
            <i class="fas fa-save"></i> সেভ করুন
        </button>
    </form>
</div>

<!-- Password Change -->
<div class="settings-card">
    <h3><i class="fas fa-lock"></i> পাসওয়ার্ড পরিবর্তন</h3>
    <form method="POST">
        <input type="hidden" name="change_password" value="1">
        
        <div class="form-group">
            <label>বর্তমান পাসওয়ার্ড</label>
            <input type="password" name="current_password" required>
        </div>
        
        <div class="form-group">
            <label>নতুন পাসওয়ার্ড</label>
            <input type="password" name="new_password" required minlength="6">
        </div>
        
        <div class="form-group">
            <label>নতুন পাসওয়ার্ড নিশ্চিত করুন</label>
            <input type="password" name="confirm_password" required minlength="6">
        </div>
        
        <button type="submit" class="btn-submit">
            <i class="fas fa-key"></i> পাসওয়ার্ড পরিবর্তন করুন
        </button>
    </form>
</div>

<!-- Account Info -->
<div class="settings-card">
    <h3><i class="fas fa-info-circle"></i> অ্যাকাউন্ট তথ্য</h3>
    
    <div class="info-box">
        <p><strong>অ্যাকাউন্ট স্ট্যাটাস:</strong> 
            <?php 
            $status_labels = ['Pending' => 'যাচাইয়ের অপেক্ষায়', 'Verified' => 'যাচাইকৃত', 'Rejected' => 'বাতিল', 'Suspended' => 'স্থগিত'];
            echo $status_labels[$driver['status']] ?? $driver['status']; 
            ?>
        </p>
    </div>
    
    <div class="setting-item">
        <div class="setting-info">
            <h4>ইমেইল</h4>
            <p><?php echo htmlspecialchars($driver['email']); ?></p>
        </div>
    </div>
    
    <div class="setting-item">
        <div class="setting-info">
            <h4>ফোন</h4>
            <p><?php echo htmlspecialchars($driver['phone']); ?></p>
        </div>
    </div>
    
    <div class="setting-item">
        <div class="setting-info">
            <h4>যোগদানের তারিখ</h4>
            <p><?php echo date('d M, Y', strtotime($driver['created_at'])); ?></p>
        </div>
    </div>
    
    <a href="../logout.php" class="btn-danger">
        <i class="fas fa-sign-out-alt"></i> লগআউট
    </a>
</div>

<?php include 'includes/footer.php'; ?>
