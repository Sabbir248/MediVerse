<?php
include_once('includes/db_config.php');
include_once('includes/header.php');

// Security: Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$user_id = $_SESSION['user_id'];
$error = ''; $success = '';

// --- Handle ALL Form Submissions ---
// Set mysqli to throw exceptions for better error handling
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    // 1. Handle Profile Picture Upload
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === 0) {
        $upload_dir = 'uploads/profile_pics/';
        if (!is_dir($upload_dir)) { mkdir($upload_dir, 0755, true); }
        $file = $_FILES['profile_image'];
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];

        if (in_array($file['type'], $allowed_types) && $file['size'] <= 2 * 1024 * 1024) { // Max 2MB
            $old_pic_q = $conn->query("SELECT profile_image FROM users WHERE id = $user_id");
            if($old_pic_q && $old_pic_q->num_rows > 0) {
                $old_pic_path = $old_pic_q->fetch_assoc()['profile_image'];
                if ($old_pic_path && file_exists($old_pic_path)) { @unlink($old_pic_path); }
            }
            
            $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $new_filename = "user_{$user_id}_" . time() . "." . $file_extension;
            $new_filepath = $upload_dir . $new_filename;

            if (move_uploaded_file($file['tmp_name'], $new_filepath)) {
                $stmt = $conn->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
                $stmt->bind_param("si", $new_filepath, $user_id);
                if ($stmt->execute()) {
                    $_SESSION['user_profile_image'] = $new_filepath; // Update session
                    $success = "প্রোফাইল ছবি সফলভাবে আপডেট হয়েছে।";
                }
            }
        } else { $error = "অবৈধ ফাইল। শুধুমাত্র JPG, PNG, GIF (সর্বোচ্চ 2MB) আপলোড করা যাবে।"; }
    }
    // 2. Handle Profile Information Update
    elseif (isset($_POST['update_profile'])) {
        $full_name = $_POST['full_name'];
        $phone = $_POST['phone'];
        $date_of_birth = !empty($_POST['date_of_birth']) ? $_POST['date_of_birth'] : null;
        $blood_group = !empty($_POST['blood_group']) ? $_POST['blood_group'] : null;

        $stmt = $conn->prepare("UPDATE users SET full_name = ?, phone = ?, date_of_birth = ?, blood_group = ? WHERE id = ?");
        $stmt->bind_param("ssssi", $full_name, $phone, $date_of_birth, $blood_group, $user_id);
        if ($stmt->execute()) {
            $_SESSION['user_full_name'] = $full_name; // Update session name
            $success = "আপনার প্রোফাইল সফলভাবে আপডেট করা হয়েছে।";
        }
    }
    // 3. Handle Password Change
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
    // 4. Handle "Register as Donor" Action
    elseif (isset($_POST['register_as_donor'])) {
        $user_q = $conn->query("SELECT blood_group FROM users WHERE id = $user_id");
        $user_data = $user_q->fetch_assoc();
        if (empty($user_data['blood_group'])) {
            $error = "রক্তদাতা হিসেবে রেজিস্টার করার আগে, অনুগ্রহ করে 'ব্যক্তিগত তথ্য' সেকশন থেকে আপনার রক্তের গ্রুপ সেট করুন।";
        } else {
            $stmt = $conn->prepare("UPDATE users SET is_donor = 1, donor_availability = 'Available' WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            if ($stmt->execute()) { $success = "রক্তদাতা হিসেবে আপনাকে সফলভাবে নিবন্ধন করা হয়েছে। ধন্যবাদ!"; }
        }
    }
    // 5. Handle "Update Donor Info" Action
    elseif (isset($_POST['update_donor_info'])) {
        $donor_availability = $_POST['donor_availability'];
        $last_donation_date = !empty($_POST['last_donation_date']) ? $_POST['last_donation_date'] : null;
        $stmt = $conn->prepare("UPDATE users SET donor_availability = ?, last_donation_date = ? WHERE id = ?");
        $stmt->bind_param("ssi", $donor_availability, $last_donation_date, $user_id);
        if ($stmt->execute()) { $success = "আপনার ডোনার তথ্য সফলভাবে আপডেট করা হয়েছে।"; }
    }
} catch (mysqli_sql_exception $e) {
    if ($conn->errno === 1062) { $error = "এই ফোন নম্বর বা ইমেইলটি ইতিমধ্যে ব্যবহৃত হয়েছে।"; } 
    else { $error = "একটি অপ্রত্যাশিত ডেটাবেস ত্রুটি ঘটেছে।"; }
}

// Fetch current user data to display in the forms
$user_stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user = $user_stmt->get_result()->fetch_assoc();
?>

<head>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .select2-container--default .select2-selection--single { height: 45px !important; border: 1px solid var(--border-color) !important; border-radius: 5px !important; padding: 8px 12px; }
        .select2-container--default .select2-selection--single .select2-selection__arrow { height: 43px !important; }
        .profile-pic-section{display:grid;grid-template-columns:150px 1fr;align-items:center;gap:30px;background-color:var(--white-color);padding:20px;border-radius:12px;margin-bottom:30px;box-shadow:0 5px 20px rgba(0,0,0,0.05)}.current-profile-pic{width:150px;height:150px;border-radius:50%;border:6px solid var(--white-color);box-shadow:0 10px 25px rgba(0,0,0,0.1);overflow:hidden;background-color:var(--primary-color);display:flex;align-items:center;justify-content:center}.current-profile-pic img{width:100%;height:100%;object-fit:cover}.initial-avatar{font-size:70px;color:white;font-weight:700}.drop-zone{border:2px dashed #ccc;border-radius:12px;padding:40px;text-align:center;color:#777;cursor:pointer;transition:all .3s ease}.drop-zone.dragover{background-color:#f0fff0;border-color:var(--primary-color)}.drop-zone-text{font-weight:600;font-size:18px;margin:0 0 5px 0}.drop-zone-subtext{font-size:14px;margin:0}
    </style>
</head>
<main>
    <section class="page-header"><div class="container"><h1>আমার ড্যাশবোর্ড</h1></div></section>
    
    <div class="dashboard-container">
        <?php include_once('includes/dashboard_sidebar.php'); ?>
        
        <section class="dashboard-content">
            <h2>প্রোফাইল</h2>
            <?php if($error): ?><p class="error-msg"><?= htmlspecialchars($error) ?></p><?php endif; ?>
            <?php if($success): ?><p class="success-msg"><?= htmlspecialchars($success) ?></p><?php endif; ?>
            
            <form action="profile.php" method="POST" enctype="multipart/form-data">
                <div class="profile-pic-section">
                    <div class="current-profile-pic">
                        <?php if (!empty($user['profile_image']) && file_exists($user['profile_image'])): ?>
                            <img src="<?= htmlspecialchars($user['profile_image']) ?>" alt="Profile Picture">
                        <?php else: ?>
                            <div class="initial-avatar"><?= mb_substr($user['full_name'], 0, 1) ?></div>
                        <?php endif; ?>
                    </div>
                    <div id="drop-zone" class="drop-zone"><input type="file" name="profile_image" id="profile_image_upload" style="display:none;" accept="image/*"><p class="drop-zone-text">Drag & Drop your image here</p><p class="drop-zone-subtext">or click to browse (Max 2MB)</p></div>
                </div>
            </form>
            
            <div class="form-container">
                <h3 style="margin-top:0;">ব্যক্তিগত তথ্য</h3>
                <form action="profile.php" method="POST" class="data-form">
                    <div class="form-group"><label>পুরো নাম</label><input type="text" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" required></div>
                    <div class="form-group"><label>ইমেইল (পরিবর্তনযোগ্য নয়)</label><input type="email" value="<?= htmlspecialchars($user['email']) ?>" disabled></div>
                    <div class="form-row">
                        <div class="form-group"><label>ফোন নম্বর</label><input type="text" name="phone" value="<?= htmlspecialchars($user['phone']) ?>" required></div>
                        <div class="form-group"><label>জন্মতারিখ</label><input type="date" name="date_of_birth" value="<?= htmlspecialchars($user['date_of_birth']) ?>"></div>
                    </div>
                    <div class="form-group"><label>রক্তের গ্রুপ</label><select name="blood_group" id="blood_group_select" style="width: 100%;"><option value=""></option><?php $blood_groups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']; foreach ($blood_groups as $bg) { $selected = ($user['blood_group'] == $bg) ? 'selected' : ''; echo "<option value='$bg' $selected>$bg</option>"; } ?></select></div>
                    <button type="submit" name="update_profile" class="btn btn-update-profile">তথ্য আপডেট করুন</button>
                </form>
            </div>

            <div class="form-container" style="margin-top: 30px;">
                <h3 style="margin-top:0;">পাসওয়ার্ড পরিবর্তন করুন</h3>
                <form action="profile.php" method="POST" class="data-form">
                    <div class="form-group"><label>বর্তমান পাসওয়ার্ড</label><input type="password" name="current_password" required></div>
                    <div class="form-group"><label>নতুন পাসওয়ার্ড</label><input type="password" name="new_password" required></div>
                    <div class="form-group"><label>কনফার্ম নতুন পাসওয়ার্ড</label><input type="password" name="confirm_new_password" required></div>
                    <button type="submit" name="change_password" class="btn btn-update-profile" style="background-color: #e67e22;">পাসওয়ার্ড পরিবর্তন করুন</button>
                </form>
            </div>

            <div class="form-container" style="margin-top: 30px;">
                <h3 style="margin-top:0;">রক্তদাতা হিসেবে তথ্য</h3>
                <?php if ($user['is_donor']): ?>
                    <form action="profile.php" method="POST" class="data-form">
                        <div class="form-row">
                            <div class="form-group"><label>আপনার প্রাপ্যতা</label><select name="donor_availability"><option value="Available" <?= $user['donor_availability'] == 'Available' ? 'selected' : '' ?>>Available</option><option value="Unavailable" <?= $user['donor_availability'] == 'Unavailable' ? 'selected' : '' ?>>Unavailable</option></select></div>
                            <div class="form-group"><label>শেষ রক্তদানের তারিখ</label><input type="date" name="last_donation_date" value="<?= htmlspecialchars($user['last_donation_date']) ?>"></div>
                        </div>
                        <button type="submit" name="update_donor_info" class="btn btn-update-profile">ডোনার তথ্য আপডেট</button>
                    </form>
                <?php else: ?>
                    <p>আপনিও একজন রক্তদাতা হয়ে জীবন বাঁচাতে সাহায্য করতে পারেন।</p>
                    <form action="profile.php" method="POST">
                        <button type="submit" name="register_as_donor" class="btn btn-primary-action">রক্তদাতা হিসেবে রেজিস্টার করুন</button>
                    </form>
                <?php endif; ?>
            </div>
        </section>
    </div>
</main>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() { $('#blood_group_select').select2({ placeholder: "রক্তের গ্রুপ নির্বাচন করুন", allowClear: true }); });
    const dropZone = document.getElementById('drop-zone');
    const fileInput = document.getElementById('profile_image_upload');
    if(dropZone && fileInput) {
        dropZone.addEventListener('click', () => fileInput.click());
        fileInput.addEventListener('change', () => { if (fileInput.files.length > 0) fileInput.closest('form').submit(); });
        dropZone.addEventListener('dragover', (e) => { e.preventDefault(); dropZone.classList.add('dragover'); });
        dropZone.addEventListener('dragleave', () => dropZone.classList.remove('dragover'));;
        dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropZone.classList.remove('dragover');
            if (e.dataTransfer.files.length > 0) { fileInput.files = e.dataTransfer.files; fileInput.closest('form').submit(); }
        });
    }
</script>
<?php $conn->close(); include_once('includes/footer.php'); ?>
