<?php
session_start();
require_once('../includes/db_config.php');

$user_id = $_SESSION['user_id'] ?? 0;
$stmt = $conn->prepare("SELECT full_name, phone, profile_image, password_hash FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    die("Access Denied");
}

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
                }
            } else {
                $error = "Invalid file type.";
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
                    }
                } else {
                    $error = "New password must be at least 6 characters.";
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

<style>
/* Profile Page Styles */
.profile-page {
    background: #f8fafc;
    min-height: calc(100vh - 70px);
    padding: 30px;
}

/* Page Header */
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.page-header-info h1 {
    font-size: 28px;
    font-weight: 700;
    color: #1a1a2e;
    margin: 0 0 5px 0;
    display: flex;
    align-items: center;
    gap: 12px;
}

.page-header-info p {
    font-size: 14px;
    color: #718096;
    margin: 0;
}

.btn-back {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 20px;
    background: white;
    color: #5a6c7d;
    text-decoration: none;
    border-radius: 12px;
    font-weight: 600;
    font-size: 14px;
    transition: all 0.3s ease;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
}

.btn-back:hover {
    background: #27ae60;
    color: white;
}

/* Alert Messages */
.success-msg {
    background: linear-gradient(135deg, #d4efdf 0%, #a9dfbf 100%);
    color: #1e8449;
    padding: 15px 20px;
    border-radius: 12px;
    margin-bottom: 20px;
    font-weight: 600;
    border: 1px solid #27ae60;
    display: flex;
    align-items: center;
    gap: 10px;
}

.error-msg {
    background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
    color: #991b1b;
    padding: 15px 20px;
    border-radius: 12px;
    margin-bottom: 20px;
    font-weight: 600;
    border: 1px solid #f87171;
    display: flex;
    align-items: center;
    gap: 10px;
}

/* Dashboard Grid */
.dashboard-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
    gap: 25px;
}

/* Dashboard Card */
.dashboard-card {
    background: white;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 24px;
    border-bottom: 1px solid #f0f0f0;
}

.card-header h3 {
    font-size: 18px;
    font-weight: 700;
    color: #1a1a2e;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.card-body {
    padding: 24px;
}

/* Profile Image Section */
.profile-image-section {
    text-align: center;
    margin-bottom: 25px;
}

.profile-image-container {
    position: relative;
    display: inline-block;
}

.profile-image {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid #27ae60;
    margin-bottom: 15px;
}

.profile-image-upload {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
}

.profile-image-upload input[type="file"] {
    font-size: 13px;
    color: #718096;
}

.profile-image-upload label {
    font-size: 12px;
    color: #a0aec0;
}

/* New Profile Image Upload Styles */
.profile-card {
    max-width: 500px;
    margin: 0 auto;
}

.profile-image-upload-section {
    text-align: center;
    margin-bottom: 25px;
}

.profile-image-wrapper {
    position: relative;
    display: inline-block;
    margin-bottom: 20px;
}

.profile-preview {
    width: 140px;
    height: 140px;
    border-radius: 50%;
    object-fit: cover;
    border: 5px solid #27ae60;
    box-shadow: 0 8px 25px rgba(39, 174, 96, 0.2);
    transition: all 0.3s ease;
}

.profile-image-overlay {
    position: absolute;
    bottom: 8px;
    right: 8px;
    width: 48px;
    height: 48px;
    background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
    border-radius: 50%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
    border: 3px solid white;
    opacity: 0;
    transform: scale(0.8);
}

.profile-image-wrapper:hover .profile-image-overlay {
    opacity: 1;
    transform: scale(1);
}

.profile-image-overlay i {
    color: white;
    font-size: 16px;
    margin-bottom: 2px;
}

.profile-image-overlay span {
    font-size: 8px;
    color: white;
    font-weight: 700;
    white-space: nowrap;
}

.profile-image-wrapper:hover .profile-preview {
    transform: scale(1.03);
    box-shadow: 0 12px 35px rgba(39, 174, 96, 0.35);
}

.upload-info {
    background: #f8fafc;
    border-radius: 12px;
    padding: 18px;
    margin-top: 20px;
    border: 2px dashed #e2e8f0;
}

.upload-info p {
    margin: 0;
}

.upload-text {
    font-size: 14px;
    font-weight: 600;
    color: #1a1a2e;
    margin-bottom: 6px !important;
}

.upload-hint {
    font-size: 12px;
    color: #a0aec0;
}

/* Form Groups */
.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    font-size: 13px;
    font-weight: 700;
    color: #5a6c7d;
    margin-bottom: 8px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.form-group input {
    width: 100%;
    padding: 14px 16px;
    border: 2px solid #e2e8f0;
    border-radius: 12px;
    font-size: 15px;
    font-weight: 600;
    transition: all 0.3s ease;
    box-sizing: border-box;
}

.form-group input:focus {
    outline: none;
    border-color: #27ae60;
    box-shadow: 0 0 0 4px rgba(39, 174, 96, 0.1);
}

.form-group input::placeholder {
    color: #a0aec0;
}

/* Buttons */
.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 14px 24px;
    border-radius: 12px;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s ease;
    border: none;
}

.btn-primary {
    background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
    color: white;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(39, 174, 96, 0.35);
}

.btn-secondary {
    background: linear-gradient(135deg, #5a6c7d 0%, #4a5568 100%);
    color: white;
}

.btn-secondary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(90, 108, 125, 0.35);
}

/* Password Change Section */
.password-section {
    background: #f8fafc;
    border-radius: 14px;
    padding: 20px;
    margin-top: 15px;
}

.password-section h4 {
    font-size: 15px;
    font-weight: 700;
    color: #1a1a2e;
    margin: 0 0 20px 0;
    display: flex;
    align-items: center;
    gap: 8px;
}

/* Responsive */
@media (max-width: 768px) {
    .profile-page {
        padding: 20px 15px;
    }
    
    .page-header {
        flex-direction: column;
        gap: 15px;
        align-items: flex-start;
    }
    
    .dashboard-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="profile-page">
    <!-- Page Header -->
    <div class="page-header">
        <div class="page-header-info">
            <h1>👤 My Profile</h1>
            <p>Manage your account settings</p>
        </div>
        <a href="dashboard.php" class="btn-back">
            ← Back to Dashboard
        </a>
    </div>

    <?php if($success): ?>
        <div class="success-msg">✅ <?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if($error): ?>
        <div class="error-msg">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="dashboard-grid">
        <!-- Profile Image Card -->
        <div class="dashboard-card profile-card">
            <div class="card-header">
                <h3>📷 Profile Photo</h3>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="update_profile" value="1">
                    
                    <div class="profile-image-upload-section">
                        <div class="profile-image-wrapper">
                            <?php $img_src = !empty($user['profile_image']) ? '../' . $user['profile_image'] : 'https://i.ibb.co/L1b1sDS/default-doctor-avatar.png'; ?>
                            <img src="<?= $img_src ?>" alt="Profile" class="profile-preview" id="profilePreview">
                            <div class="profile-image-overlay" onclick="document.getElementById('profileInput').click()">
                                <i class="fas fa-camera"></i>
                                <span>Change Photo</span>
                            </div>
                        </div>
                        <input type="file" name="profile_image" id="profileInput" accept="image/*" style="display: none;" onchange="previewImage(event)">
                        
                        <div class="upload-info">
                            <p class="upload-text">📁 Upload a new profile photo</p>
                            <p class="upload-hint">Supported: JPG, PNG, GIF (Max 5MB)</p>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="full_name">Full Name</label>
                        <input type="text" id="full_name" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" placeholder="Enter your full name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="text" id="phone" name="phone" value="<?= htmlspecialchars($user['phone']) ?>" placeholder="Enter your phone number" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        💾 Save Changes
                    </button>
                </form>
            </div>
        </div>

        <!-- Change Password Card -->
        <div class="dashboard-card">
            <div class="card-header">
                <h3>🔒 Change Password</h3>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="change_password" value="1">
                    
                    <div class="form-group">
                        <label for="current_password">Current Password</label>
                        <input type="password" id="current_password" name="current_password" placeholder="Enter current password" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password" placeholder="Enter new password" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm new password" required>
                    </div>
                    
                    <div class="password-section">
                        <h4>🔐 Password Requirements</h4>
                        <p style="font-size: 13px; color: #718096; margin: 0;">
                            • At least 6 characters long<br>
                            • Include letters and numbers<br>
                            • Use a strong password
                        </p>
                    </div>
                    
                    <button type="submit" class="btn btn-secondary" style="width: 100%; margin-top: 20px;">
                        🔑 Change Password
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Profile Image Preview
function previewImage(event) {
    const file = event.target.files[0];
    const preview = document.getElementById('profilePreview');
    
    if (file) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            preview.src = e.target.result;
        }
        
        reader.readAsDataURL(file);
    }
}
</script>

<?php include_once('includes/footer.php'); ?>
