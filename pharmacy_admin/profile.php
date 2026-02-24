<?php
session_start();
require_once('../includes/db_config.php');

// Check pharmacy admin access
$user_id = $_SESSION['user_id'] ?? 0;
$stmt = $conn->prepare("SELECT full_name, email, phone, role, profile_image, password_hash FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    header("Location: ../login.php");
    exit();
}

// Fetch pharmacy details for context
$stmt = $conn->prepare("SELECT pa.*, p.* FROM pharmacy_admins pa JOIN pharmacies p ON pa.pharmacy_id = p.id WHERE pa.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$pharmacy_admin = $stmt->get_result()->fetch_assoc();
$pharmacy_name = $pharmacy_admin['name'] ?? 'Pharmacy Admin';

$success = '';
$error = '';

// Handle Profile Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $full_name = trim($_POST['full_name']);
        $phone = trim($_POST['phone']);
        
        // Handle Profile Image Upload
        $profile_image = $user['profile_image'];
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['profile_image']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if (in_array($ext, $allowed)) {
                $new_filename = uniqid('profile_') . '.' . $ext;
                $upload_dir = '../uploads/profiles/';
                if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
                
                if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $upload_dir . $new_filename)) {
                    $profile_image = 'uploads/profiles/' . $new_filename;
                } else {
                    $error = "Failed to upload image.";
                }
            } else {
                $error = "Invalid file type. Only JPG, PNG, GIF allowed.";
            }
        }

        if (!$error) {
            $stmt = $conn->prepare("UPDATE users SET full_name = ?, phone = ?, profile_image = ? WHERE id = ?");
            $stmt->bind_param("sssi", $full_name, $phone, $profile_image, $user_id);
            if ($stmt->execute()) {
                $success = "Profile updated successfully!";
                $_SESSION['user_full_name'] = $full_name;
                $user['full_name'] = $full_name;
                $user['phone'] = $phone;
                $user['profile_image'] = $profile_image;
            } else {
                $error = "Database error: " . $conn->error;
            }
        }
    }
    
    // Handle Password Change
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (password_verify($current_password, $user['password_hash'])) {
            if ($new_password === $confirm_password) {
                if (strlen($new_password) >= 6) {
                    $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                    $stmt->bind_param("si", $new_hash, $user_id);
                    if ($stmt->execute()) {
                        $success = "Password changed successfully!";
                        $user['password_hash'] = $new_hash;
                    } else {
                        $error = "Failed to update password.";
                    }
                } else {
                    $error = "New password must be at least 6 characters long.";
                }
            } else {
                $error = "New passwords do not match.";
            }
        } else {
            $error = "Incorrect current password.";
        }
    }
}

include_once('includes/header.php');
?>

<div class="page-content">
    <!-- Page Header -->
    <div class="page-header">
        <h1>👤 My Profile</h1>
        <p><?= htmlspecialchars($pharmacy_name) ?> - Manage your account settings</p>
    </div>

    <!-- Alert Messages -->
    <?php if($success): ?>
        <div class="alert-message alert-success">
            <span class="alert-icon">✅</span>
            <span><?= htmlspecialchars($success) ?></span>
        </div>
    <?php endif; ?>
    <?php if($error): ?>
        <div class="alert-message alert-error">
            <span class="alert-icon">⚠️</span>
            <span><?= htmlspecialchars($error) ?></span>
        </div>
    <?php endif; ?>

    <!-- Profile Content -->
    <div class="profile-container">
        <!-- Profile Info Card -->
        <div class="dashboard-card profile-card">
            <div class="card-header">
                <h3>👤 Edit Profile</h3>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="update_profile" value="1">
                    
                    <!-- Profile Image -->
                    <div class="profile-image-section">
                        <div class="profile-image-wrapper">
                            <?php 
                                $img_src = !empty($user['profile_image']) ? '../' . $user['profile_image'] : 'https://via.placeholder.com/150'; 
                            ?>
                            <img src="<?= $img_src ?>" alt="Profile" id="profilePreview" class="profile-image">
                            <label for="profile_image" class="camera-overlay">
                                <i class="fas fa-camera"></i>
                            </label>
                            <input type="file" id="profile_image" name="profile_image" accept="image/*" onchange="previewImage(this)">
                        </div>
                        <div class="upload-actions">
                            <label for="profile_image" class="upload-btn">
                                <i class="fas fa-upload"></i> Upload New Photo
                            </label>
                            <p class="upload-hint">JPG, PNG or GIF. Max 2MB</p>
                        </div>
                    </div>

                    <!-- Form Fields -->
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="full_name">Full Name</label>
                            <input type="text" id="full_name" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" value="<?= htmlspecialchars($user['email']) ?>" readonly>
                            <small class="input-hint">Email cannot be changed</small>
                        </div>

                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone" value="<?= htmlspecialchars($user['phone']) ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="role">Role</label>
                            <input type="text" id="role" value="<?= htmlspecialchars($user['role']) ?>" readonly>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Change Password Card -->
        <div class="dashboard-card password-card">
            <div class="card-header">
                <h3>🔒 Change Password</h3>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="change_password" value="1">
                    
                    <div class="password-fields">
                        <div class="form-group">
                            <label for="current_password">Current Password</label>
                            <div class="password-input-wrapper">
                                <input type="password" id="current_password" name="current_password" required placeholder="Enter current password">
                                <i class="fas fa-eye toggle-password" onclick="togglePassword('current_password', this)"></i>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <div class="password-input-wrapper">
                                <input type="password" id="new_password" name="new_password" required placeholder="Enter new password">
                                <i class="fas fa-eye toggle-password" onclick="togglePassword('new_password', this)"></i>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password</label>
                            <div class="password-input-wrapper">
                                <input type="password" id="confirm_password" name="confirm_password" required placeholder="Confirm new password">
                                <i class="fas fa-eye toggle-password" onclick="togglePassword('confirm_password', this)"></i>
                            </div>
                        </div>
                    </div>

                    <div class="password-hint">
                        <i class="fas fa-info-circle"></i>
                        <span>Password must be at least 6 characters long</span>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-secondary btn-lg">
                            <i class="fas fa-key"></i> Update Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function previewImage(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('profilePreview').src = e.target.result;
        }
        reader.readAsDataURL(input.files[0]);
    }
}

function togglePassword(inputId, icon) {
    const input = document.getElementById(inputId);
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}
</script>

<style>
/* Profile Page Specific Styles */
.page-content {
    padding: 0;
}

.profile-container {
    display: grid;
    grid-template-columns: 1.5fr 1fr;
    gap: 25px;
}

.profile-card {
    background: white;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
}

.password-card {
    background: white;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
}

.card-header {
    background: linear-gradient(135deg, var(--pharmacy-primary), var(--pharmacy-secondary));
    color: white;
    padding: 20px 25px;
}

.card-header h3 {
    margin: 0;
    font-size: 18px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.card-body {
    padding: 30px;
}

/* Profile Image Section */
.profile-image-section {
    text-align: center;
    margin-bottom: 30px;
}

.profile-image-wrapper {
    position: relative;
    display: inline-block;
    width: 140px;
    height: 140px;
    margin-bottom: 15px;
}

.profile-image {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    object-fit: cover;
    border: 5px solid #fff;
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    transition: all 0.3s ease;
}

.profile-image:hover {
    transform: scale(1.02);
    box-shadow: 0 12px 35px rgba(0,0,0,0.2);
}

.camera-overlay {
    position: absolute;
    bottom: 5px;
    right: 5px;
    width: 40px;
    height: 40px;
    background: linear-gradient(135deg, var(--pharmacy-primary), var(--pharmacy-secondary));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    color: white;
    transition: all 0.3s ease;
    border: 3px solid white;
    box-shadow: 0 4px 10px rgba(0,0,0,0.2);
}

.camera-overlay:hover {
    background: linear-gradient(135deg, var(--pharmacy-secondary), var(--pharmacy-primary));
    transform: scale(1.15) rotate(5deg);
    box-shadow: 0 6px 15px rgba(102, 126, 234, 0.4);
}

.camera-overlay i {
    font-size: 16px;
}

#profile_image {
    display: none;
}

.upload-actions {
    margin-top: 10px;
}

.upload-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 20px;
    background: #f8f9fa;
    color: var(--pharmacy-primary);
    border: 2px dashed var(--pharmacy-primary);
    border-radius: 25px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
}

.upload-btn:hover {
    background: var(--pharmacy-primary);
    color: white;
    border-style: solid;
}

.upload-btn i {
    font-size: 14px;
}

.upload-hint {
    margin-top: 10px;
    color: #95a5a6;
    font-size: 12px;
}

/* Form Styles */
.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
    margin-bottom: 25px;
}

.form-group {
    margin-bottom: 18px;
}

.form-group label {
    display: block;
    font-weight: 600;
    color: #2d3436;
    margin-bottom: 8px;
    font-size: 14px;
}

.form-group input {
    width: 100%;
    box-sizing: border-box;
    padding: 14px 16px;
    border: 2px solid #e0e0e0;
    border-radius: 10px;
    font-size: 15px;
    transition: all 0.3s ease;
    background: #fafafa;
}

.form-group input:focus {
    outline: none;
    border-color: var(--pharmacy-primary);
    background: white;
    box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
}

.form-group input[readonly] {
    background: #f5f5f5;
    color: #95a5a6;
    cursor: not-allowed;
}

.input-hint {
    display: block;
    margin-top: 6px;
    color: #95a5a6;
    font-size: 12px;
}

.form-actions {
    display: flex;
    justify-content: flex-end;
}

/* Button Styles */
.btn-lg {
    padding: 14px 28px;
    font-size: 15px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    gap: 10px;
}

.btn-primary {
    background: linear-gradient(135deg, var(--pharmacy-primary), var(--pharmacy-secondary));
    color: white;
    border: none;
    cursor: pointer;
    font-weight: 600;
    transition: all 0.3s ease;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
}

.btn-secondary {
    background: linear-gradient(135deg, #2c3e50, #34495e);
    color: white;
    border: none;
    cursor: pointer;
    font-weight: 600;
    transition: all 0.3s ease;
}

.btn-secondary:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 20px rgba(44, 62, 80, 0.4);
}

/* Password Fields */
.password-fields {
    margin-bottom: 20px;
}

.password-input-wrapper {
    position: relative;
}

.password-input-wrapper input {
    padding-right: 45px;
}

.toggle-password {
    position: absolute;
    right: 16px;
    top: 50%;
    transform: translateY(-50%);
    cursor: pointer;
    color: #95a5a6;
    transition: color 0.3s ease;
}

.toggle-password:hover {
    color: var(--pharmacy-primary);
}

.password-hint {
    background: #f8f9fa;
    padding: 12px 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
    color: #636e72;
    font-size: 13px;
}

.password-hint i {
    color: var(--pharmacy-primary);
}

/* Alert Messages */
.alert-message {
    padding: 16px 20px;
    border-radius: 10px;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    gap: 12px;
    animation: slideIn 0.3s ease;
}

@keyframes slideIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

.alert-success {
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    color: #155724;
    border: 1px solid #b1dfbb;
}

.alert-error {
    background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.alert-icon {
    font-size: 20px;
}

/* Responsive */
@media (max-width: 992px) {
    .profile-container {
        grid-template-columns: 1fr;
    }
    
    .form-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 576px) {
    .card-body {
        padding: 20px;
    }
    
    .profile-image-wrapper {
        width: 100px;
        height: 100px;
    }
    
    .camera-overlay {
        width: 32px;
        height: 32px;
    }
    
    .form-actions {
        justify-content: center;
    }
    
    .btn-lg {
        width: 100%;
        justify-content: center;
    }
}
</style>

<?php include_once('includes/footer.php'); ?>
