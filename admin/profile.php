<?php

if (session_status() === PHP_SESSION_NONE) { session_start(); }


if (!isset($_SESSION['admin_user_id'])) {
    header("Location: index.php?error=auth");
    exit();
}


$role = $_SESSION['admin_user_role'];
$user_id = $_SESSION['admin_user_id'];


include_once('../includes/db_config.php');

$error = ''; $success = '';


if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === 0) {
    $upload_dir = '../uploads/profile_pics/';
    if (!is_dir($upload_dir)) { mkdir($upload_dir, 0755, true); }
    
    $file = $_FILES['profile_image'];
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    if (in_array($file['type'], $allowed_types) && $file['size'] <= 2 * 1024 * 1024) {
        $stmt = $conn->prepare("SELECT profile_image FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $old_pic_q = $stmt->get_result();
        if ($old_pic_q) {
            $old_pic_path = $old_pic_q->fetch_assoc()['profile_image'];
            if ($old_pic_path && file_exists('../' . $old_pic_path)) { @unlink('../' . $old_pic_path); }
        }
        $stmt->close();
        
        $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $new_filename = "user_{$user_id}_" . time() . "." . $file_extension;
        $db_path = 'uploads/profile_pics/' . $new_filename;
        $move_path = '../' . $db_path;

        if (move_uploaded_file($file['tmp_name'], $move_path)) {
            $stmt = $conn->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
            $stmt->bind_param("si", $db_path, $user_id);
            if ($stmt->execute()) {
                $_SESSION['admin_user_profile_image'] = $db_path;
                $success = "প্রোফাইল ছবি সফলভাবে আপডেট হয়েছে।";
            }
        }
    } else { $error = "অবৈধ ফাইল। শুধুমাত্র JPG, PNG, GIF (সর্বোচ্চ 2MB) আপলোড করা যাবে।"; }
}

elseif (isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_new_password = $_POST['confirm_new_password'];

    if ($new_password !== $confirm_new_password) {
        $error = "নতুন পাসওয়ার্ড এবং কনফার্ম পাসওয়ার্ড মিলছে না।";
    } elseif (strlen($new_password) < 6) {
        $error = "নতুন পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে।";
    } else {
        $user_pass_stmt = $conn->prepare("SELECT password_hash FROM users WHERE id = ?");
        $user_pass_stmt->bind_param("i", $user_id);
        $user_pass_stmt->execute();
        $user_data = $user_pass_stmt->get_result()->fetch_assoc();

        if (password_verify($current_password, $user_data['password_hash'])) {
            $new_password_hash = password_hash($new_password, PASSWORD_BCRYPT);
            $update_pass_stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $update_pass_stmt->bind_param("si", $new_password_hash, $user_id);
            if ($update_pass_stmt->execute()) { $success = "পাসওয়ার্ড সফলভাবে পরিবর্তন করা হয়েছে।"; }
        } else { $error = "আপনার বর্তমান পাসওয়ার্ডটি সঠিক নয়।"; }
    }
}


$user_info_stmt = $conn->prepare("SELECT full_name, email, profile_image FROM users WHERE id = ?");
$user_info_stmt->bind_param("i", $user_id);
$user_info_stmt->execute();
$user_info = $user_info_stmt->get_result()->fetch_assoc();

$header_logo_text = "Admin Panel";
$header_bg_color = "var(--admin-secondary)";
$header_logo_span = "Admin";

if (in_array($role, ['SuperHospitalAdmin', 'SubHospitalAdmin'])) {
    $header_logo_text = $_SESSION['admin_hospital_name'] ?? 'Admin Panel';
    $header_bg_color = "linear-gradient(135deg, #667eea 0%, #764ba2 100%)";
} elseif ($role === 'Doctor') {
    $header_logo_text = "MediVerse";
    $header_logo_span = "Doctor";
} elseif ($role === 'SystemAdmin') {
    $header_logo_text = "MediVerse";
    $header_logo_span = "System Admin";
    $header_bg_color = "linear-gradient(135deg, #667eea 0%, #764ba2 100%)";
} elseif ($role === 'LabAdmin') {
    $header_logo_text = $_SESSION['admin_hospital_name'] ?? 'MediVerse';
    $header_logo_span = "Lab Admin";
    $header_bg_color = "linear-gradient(135deg, #3a7bd5 0%, #3a6073 100%)";
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <title>প্রোফাইল সেটিংস</title>
    <link rel="stylesheet" href="admin_style.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        .profile-pic-section{display:grid;grid-template-columns:150px 1fr;align-items:center;gap:30px;background-color:var(--admin-white);padding:20px;border-radius:12px;margin-bottom:30px;box-shadow:0 5px 20px rgba(0,0,0,0.05)}.current-profile-pic{width:150px;height:150px;border-radius:50%;border:6px solid var(--admin-white);box-shadow:0 10px 25px rgba(0,0,0,0.1);overflow:hidden;background-color:var(--admin-primary);display:flex;align-items:center;justify-content:center}.current-profile-pic img{width:100%;height:100%;object-fit:cover}.initial-avatar{font-size:70px;color:white;font-weight:700}.drop-zone{border:2px dashed #ccc;border-radius:12px;padding:40px;text-align:center;color:#777;cursor:pointer;transition:all .3s ease}.drop-zone.dragover{background-color:#f0f8ff;border-color:var(--admin-primary)}.drop-zone-text{font-weight:600;font-size:18px;margin:0 0 5px 0}.drop-zone-subtext{font-size:14px;margin:0}
    </style>
</head>
<body>
    <header class="admin-header" style="background: <?= $header_bg_color ?>;">
        <div class="admin-header-container">
            <div class="logo"><?= htmlspecialchars($header_logo_text) ?> <?= $header_logo_span ?></div>
            <div class="header-actions admin-actions">
                <div class="profile-dropdown">
                    <div class="profile-icon" style="background-color: <?= $header_bg_color === 'var(--admin-secondary)' ? '#2980b9' : $header_bg_color ?>;" onclick="toggleProfileDropdown(this)">
                        <?php if (!empty($user_info['profile_image']) && file_exists('../' . $user_info['profile_image'])): ?>
                            <img src="../<?= htmlspecialchars($user_info['profile_image']) ?>" alt="Profile">
                        <?php else: ?>
                            <span class="profile-icon-initial"><?= mb_substr($user_info['full_name'], 0, 1) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="dropdown-content">
                        <span><?= htmlspecialchars($user_info['full_name']) ?></span><hr>
                        <?php
                            if (in_array($role, ['SuperHospitalAdmin', 'SubHospitalAdmin'])) echo '<a href="dashboard.php">ড্যাশবোর্ড</a>';
                            elseif ($role === 'Doctor') echo '<a href="../doctor/dashboard.php">ড্যাশবোর্ড</a>';
                            elseif ($role === 'SystemAdmin') echo '<a href="../system_admin/dashboard.php">ড্যাশবোর্ড</a>';
                            elseif ($role === 'LabAdmin') echo '<a href="../lab_admin/dashboard.php">ড্যাশবোর্ড</a>';
                        ?>
                        <a href="profile.php">সেটিংস</a><hr>
                        <?php if ($role === 'SystemAdmin'): ?>
                            <a href="../system_admin/logout.php">লগ-আউট</a>
                        <?php elseif ($role === 'LabAdmin'): ?>
                            <a href="../lab_admin/logout.php">লগ-আউট</a>
                        <?php else: ?>
                            <a href="logout.php">লগ-আউট</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </header>
    
    <div class="admin-body-container">
        <?php 
            if (in_array($role, ['SuperHospitalAdmin', 'SubHospitalAdmin'])) include_once('includes/sidebar.php');
            elseif ($role === 'Doctor') include_once('../doctor/includes/sidebar.php');
            elseif ($role === 'SystemAdmin') include_once('../system_admin/includes/sidebar.php');
            elseif ($role === 'LabAdmin') include_once('../lab_admin/includes/sidebar.php');
        ?>
        <section class="admin-content">
            <h1>প্রোফাইল সেটিংস</h1>
            <?php if($error): ?><p class="error-msg"><?= htmlspecialchars($error) ?></p><?php endif; ?>
            <?php if($success): ?><p class="success-msg"><?= htmlspecialchars($success) ?></p><?php endif; ?>
            
            <form action="profile.php" method="POST" enctype="multipart/form-data">
                <div class="profile-pic-section">
                    <div class="current-profile-pic">
                        <?php if (!empty($user_info['profile_image']) && file_exists('../' . $user_info['profile_image'])): ?>
                            <img src="../<?= htmlspecialchars($user_info['profile_image']) ?>" alt="Profile Picture">
                        <?php else: ?>
                            <div class="initial-avatar"><?= mb_substr($user_info['full_name'], 0, 1) ?></div>
                        <?php endif; ?>
                    </div>
                    <div id="drop-zone" class="drop-zone">
                        <input type="file" name="profile_image" id="profile_image_upload" style="display:none;" accept="image/*">
                        <p class="drop-zone-text">Drag & Drop your image here</p>
                        <p class="drop-zone-subtext">or click to browse (Max 2MB)</p>
                    </div>
                </div>
            </form>

            <div class="form-container">
                <h3 style="margin-top:0;">ব্যক্তিগত তথ্য</h3>
                <div class="data-form">
                    <div class="form-group"><label>পুরো নাম</label><input type="text" value="<?= htmlspecialchars($user_info['full_name']) ?>" disabled></div>
                    <div class="form-group"><label>ইমেইল</label><input type="email" value="<?= htmlspecialchars($user_info['email']) ?>" disabled></div>
                </div>
            </div>

            <div class="form-container" style="margin-top: 30px;">
                <h3 style="margin-top:0;">পাসওয়ার্ড পরিবর্তন করুন</h3>
                <form action="profile.php" method="POST" class="data-form">
                    <div class="form-group"><label>বর্তমান পাসওয়ার্ড</label><input type="password" name="current_password" required></div>
                    <div class="form-group"><label>নতুন পাসওয়ার্ড</label><input type="password" name="new_password" required></div>
                    <div class="form-group"><label>কনফার্ম নতুন পাসওয়ার্ড</label><input type="password" name="confirm_new_password" required></div>
                    <div class="button-container"><button type="submit" name="change_password" class="btn btn-primary-action">পাসওয়ার্ড আপডেট করুন</button></div>
                </form>
            </div>
        </section>
    </div>
    <script src="../js/admin.js"></script>
    <script>
        const dropZone = document.getElementById('drop-zone');
        const fileInput = document.getElementById('profile_image_upload');
        if(dropZone && fileInput) {
            dropZone.addEventListener('click', () => fileInput.click());
            fileInput.addEventListener('change', () => { if (fileInput.files.length > 0) fileInput.closest('form').submit(); });
            dropZone.addEventListener('dragover', (e) => { e.preventDefault(); dropZone.classList.add('dragover'); });
            dropZone.addEventListener('dragleave', () => dropZone.classList.remove('dragover'));
            dropZone.addEventListener('drop', (e) => {
                e.preventDefault();
                dropZone.classList.remove('dragover');
                if (e.dataTransfer.files.length > 0) { fileInput.files = e.dataTransfer.files; fileInput.closest('form').submit(); }
            });
        }
    </script>
</body>
</html>
