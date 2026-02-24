<?php
include_once('includes/db_config.php');
include_once('includes/header.php');

$divisions_stmt = $conn->prepare("SELECT id, name FROM divisions ORDER BY name ASC");
$divisions_stmt->execute();
$divisions = $divisions_stmt->get_result();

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
            $old_pic_stmt = $conn->prepare("SELECT profile_image FROM users WHERE id = ?");
            $old_pic_stmt->bind_param("i", $user_id);
            $old_pic_stmt->execute();
            $old_pic_q = $old_pic_stmt->get_result();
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
                    $success = "প্রোফাইল ছবি সফলভাবে আপডেট হয়েছে।";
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
            $success = "আপনার প্রোফাইল সফলভাবে আপডেট করা হয়েছে।";
        }
    }
    // 3. Handle Password Change                                                                                                
    elseif (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_new_password = $_POST['confirm_new_password'];

        if ($new_password !== $confirm_new_password) {
            $error = "নতুন পাসওয়ার্ড এবং কনফার্ম পাসওয়ার্ড মিলছে না।";
        } elseif (strlen($new_password) < 6) {
            $error = "নতুন পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে।";
        } else {
            $user_pass_stmt = $conn->prepare("SELECT password_hash FROM users WHERE id = ?");
            $user_pass_stmt->bind_param("i", $user_id);
            $user_pass_stmt->execute();
            $user_data = $user_pass_stmt->get_result()->fetch_assoc();
            if (password_verify($current_password, $user_data['password_hash'])) {
                $new_password_hash = password_hash($new_password, PASSWORD_BCRYPT);
                $update_pass_stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $update_pass_stmt->bind_param("si", $new_password_hash, $user_id);
                if ($update_pass_stmt->execute()) { $success = "পাসওয়ার্ড সফলভাবে পরিবর্তন করা হয়েছে।"; }
            } else { $error = "আপনার বর্তমান পাসওয়ার্ডটি সঠিক নয়।"; }
        }
    }
    // 4. Handle "Register as Donor" Action
    elseif (isset($_POST['register_as_donor'])) {
        $division_id = $_POST['division_id'];
        $district_id = $_POST['district_id'];
        $user_stmt = $conn->prepare("SELECT blood_group FROM users WHERE id = ?");
        $user_stmt->bind_param("i", $user_id);
        $user_stmt->execute();
        $user_q = $user_stmt->get_result();
        $user_data = $user_q->fetch_assoc();
        if (empty($user_data['blood_group'])) {
            $error = "রক্তদাতা হিসেবে রেজিস্টার করার আগে, অনুগ্রহ করে 'ব্যক্তিগত তথ্য' সেকশন থেকে আপনার রক্তের গ্রুপ সেট করুন।";
        } else {
            $stmt = $conn->prepare("UPDATE users SET is_donor = 1, donor_availability = 'Available', district_id = ? WHERE id = ?");
            $stmt->bind_param("ii", $district_id, $user_id);
            if ($stmt->execute()) { $success = "রক্তদাতা হিসেবে আপনাকে সফলভাবে নিবন্ধন করা হয়েছে। ধন্যবাদ!"; }
        }
    }
    // 5. Handle "Update Donor Info" Action
    elseif (isset($_POST['update_donor_info'])) {
        // Get current donor_availability from database
        $current_stmt = $conn->prepare("SELECT donor_availability FROM users WHERE id = ?");
        $current_stmt->bind_param("i", $user_id);
        $current_stmt->execute();
        $current_data = $current_stmt->get_result()->fetch_assoc();
        $donor_availability = $current_data['donor_availability'] ?? 'Available';
        $current_stmt->close();
        
        $division_id = $_POST['division_id'];
        $district_id = $_POST['district_id'];
        $last_donation_date = !empty($_POST['last_donation_date']) ? $_POST['last_donation_date'] : null;
        $stmt = $conn->prepare("UPDATE users SET donor_availability = ?, district_id = ?, last_donation_date = ? WHERE id = ?");
        $stmt->bind_param("sisi", $donor_availability, $district_id, $last_donation_date, $user_id);
        if ($stmt->execute()) { $success = "আপনার ডোনার তথ্য সফলভাবে আপডেট করা হয়েছে।"; }
    }
} catch (mysqli_sql_exception $e) {
    if ($conn->errno === 1062) { $error = "এই ফোন নম্বর বা ইমেইলটি ইতিমধ্যে ব্যবহৃত হয়েছে।"; } 
    else { $error = "একটি অপ্রত্যাশিত ডেটাবেস ত্রুটি ঘটেছে।"; }
}

// Fetch current user data to display in the forms
$user_stmt = $conn->prepare("SELECT u.full_name, u.email, u.phone, u.date_of_birth, u.blood_group, u.profile_image, u.is_donor, u.donor_availability, d.division_id, u.district_id, u.last_donation_date FROM users u LEFT JOIN districts d ON u.district_id = d.id WHERE u.id = ?");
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
        
        /* Donor Registration Button Styles */
        .btn-register-donor {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            color: white !important;
            padding: 15px 30px;
            font-size: 18px;
            font-weight: 700;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(231, 76, 60, 0.4);
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .btn-register-donor:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(231, 76, 60, 0.6);
            background: linear-gradient(135deg, #c0392b 0%, #e74c3c 100%);
        }
        
        /* Donor Registration Section Styles */
        .donor-register-section {
            background: linear-gradient(135deg, #fff5f5 0%, #ffeaea 100%);
            border: 2px solid #e74c3c;
            border-radius: 15px;
            padding: 30px;
            margin: 20px 0;
        }
        .donor-register-section h3 {
            color: #c0392b;
            margin-bottom: 15px;
        }
        .donor-register-section p {
            color: #7f8c8d;
            margin-bottom: 20px;
            font-size: 16px;
        }
    </style>
</head>
<main>
    <section class="page-header"><div class="container"><h1>আমার প্রোফাইল</h1></div></section>
    
    <div class="dashboard-container">
        
        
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
                    <div class="form-group"><label>ইমেইল (পরিবর্তনযোগ্য নয়)</label><input type="email" value="<?= htmlspecialchars($user['email']) ?>" disabled></div>
                    <div class="form-row">
                        <div class="form-group"><label>ফোন নম্বর</label><input type="text" name="phone" value="<?= htmlspecialchars($user['phone']) ?>" required></div>
                        <div class="form-group"><label>জন্মতারিখ</label><input type="date" name="date_of_birth" value="<?= htmlspecialchars($user['date_of_birth']) ?>"></div>
                    </div>
                    <div class="form-group"><label>রক্তের গ্রুপ</label><select name="blood_group" id="blood_group_select" style="width: 100%;"><option value=""></option><?php $blood_groups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']; foreach ($blood_groups as $bg) { $selected = ($user['blood_group'] == $bg) ? 'selected' : ''; echo "<option value='$bg' $selected>$bg</option>"; } ?></select></div>
                    <button type="submit" name="update_profile" class="btn btn-update-profile">তথ্য আপডেট করুন</button>
                </form>
            </div>

            <div class="form-container" style="margin-top: 30px;">
                <h3 style="margin-top:0;">পাসওয়ার্ড পরিবর্তন করুন</h3>
                <form action="profile.php" method="POST" class="data-form">
                    <div class="form-group"><label>বর্তমান পাসওয়ার্ড</label><input type="password" name="current_password" required></div>
                    <div class="form-group"><label>নতুন পাসওয়ার্ড</label><input type="password" name="new_password" required></div>
                    <div class="form-group"><label>কনফার্ম নতুন পাসওয়ার্ড</label><input type="password" name="confirm_new_password" required></div>
                    <button type="submit" name="change_password" class="btn btn-update-profile" style="background-color: #e67e22;">পাসওয়ার্ড পরিবর্তন করুন</button>
                </form>
            </div>

            <div class="form-container donor-register-section" style="margin-top: 30px;">
                <h3 style="margin-top:0;">রক্তদাতা হিসেবে তথ্য</h3>
                <?php if ($user['is_donor']): ?>
                    <div class="form-row">
                        <div class="form-group">
                            <label>আপনার প্রাপ্যতা</label>
                            <button id="toggle-availability" class="btn btn-toggle" data-current="<?= htmlspecialchars($user['donor_availability']) ?>">
                                <?= htmlspecialchars($user['donor_availability']) ?>
                            </button>
                        </div>
                    </div>
                    
                    <?php 
                    // Reset divisions for form
                    $divisions_stmt = $conn->prepare("SELECT id, name FROM divisions ORDER BY name ASC");
                    $divisions_stmt->execute();
                    $divisions = $divisions_stmt->get_result();
                    
                    // Get current division_id and district_id
                    $current_division_id = $user['division_id'] ?? 0;
                    $current_district_id = $user['district_id'] ?? 0;
                    
                    // Fetch districts for current division
                    $districts_for_form = null;
                    if ($current_division_id) {
                        $districts_stmt2 = $conn->prepare("SELECT id, name FROM districts WHERE division_id = ? ORDER BY name ASC");
                        $districts_stmt2->bind_param("i", $current_division_id);
                        $districts_stmt2->execute();
                        $districts_for_form = $districts_stmt2->get_result();
                        $districts_stmt2->close();
                    }
                    ?>
                    
                    <form action="profile.php" method="POST" class="data-form">
                        <div class="form-row">
                            <div class="form-group"><label>বিভাগ</label>
                                <select name="division_id" id="donor_division_id" required style="width: 100%; height: 45px; border: 1px solid #ddd; border-radius: 8px; padding: 10px 15px; font-size: 16px;">
                                    <option value="">-- বিভাগ নির্বাচন করুন --</option>
                                    <?php while($div = $divisions->fetch_assoc()): ?>
                                        <option value="<?= $div['id'] ?>" <?= ($current_division_id == $div['id']) ? 'selected' : '' ?>><?= $div['name'] ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group"><label>জেলা</label>
                                <select name="district_id" id="donor_district_id" required style="width: 100%; height: 45px; border: 1px solid #ddd; border-radius: 8px; padding: 10px 15px; font-size: 16px;">
                                    <option value="">-- জেলা নির্বাচন করুন --</option>
                                    <?php if($districts_for_form): while($dist = $districts_for_form->fetch_assoc()): ?>
                                        <option value="<?= $dist['id'] ?>" <?= ($current_district_id == $dist['id']) ? 'selected' : '' ?>><?= $dist['name'] ?></option>
                                    <?php endwhile; endif; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group"><label>শেষ রক্তদানের তারিখ</label><input type="date" name="last_donation_date" value="<?= htmlspecialchars($user['last_donation_date']) ?>"></div>
                        </div>
                        <button type="submit" name="update_donor_info" class="btn btn-update-profile">ডোনার তথ্য আপডেট</button>
                    </form>
                <?php else: ?>
                    <p>আপনিও একজন রক্তদাতা হয়ে জীবন বাঁচাতে সাহায্য করতে পারেন। রক্তদাতা হিসেবে নিবন্ধন করুন এবং আপনার এলাকার মানুষের জীবন বাঁচাতে সাহায্য করুন!</p>
                    <?php 
                    // Re-fetch divisions for the registration form
                    $divisions_stmt = $conn->prepare("SELECT id, name FROM divisions ORDER BY name ASC");
                    $divisions_stmt->execute();
                    $divisions_for_reg = $divisions_stmt->get_result();
                    ?>
                    <form action="profile.php" method="POST" class="data-form">
                        <div class="form-row">
                            <div class="form-group"><label>বিভাগ</label><select name="division_id" id="division_id" required style="width: 100%; height: 45px; border: 1px solid #ddd; border-radius: 8px; padding: 10px 15px; font-size: 16px; background-color: #fff; color: #333; transition: border-color 0.3s ease, box-shadow 0.3s ease; outline: none;"><option value="">-- বিভাগ নির্বাচন করুন --</option><?php while($div = $divisions_for_reg->fetch_assoc()): ?><option value="<?= $div['id'] ?>"><?= $div['name'] ?></option><?php endwhile; ?></select></div>
                            <div class="form-group"><label>জেলা</label><select name="district_id" id="district_id" required disabled style="width: 100%; height: 45px; border: 1px solid #ddd; border-radius: 8px; padding: 10px 15px; font-size: 16px; background-color: #f9f9f9; color: #999; transition: border-color 0.3s ease, box-shadow 0.3s ease; outline: none;"><option value="">-- প্রথমে বিভাগ নির্বাচন করুন --</option></select></div>
                        </div>
                        <button type="submit" name="register_as_donor" class="btn btn-register-donor">❤️ রক্তদাতা হিসেবে রেজিস্টার করুন</button>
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

    // Handle division and district selection for donor registration
    const divisionSelect = document.getElementById('division_id');
    const districtSelect = document.getElementById('district_id');

    if (divisionSelect && districtSelect) {
        divisionSelect.addEventListener('change', function() {
            const divisionId = this.value;
            districtSelect.innerHTML = '<option value="">-- জেলা নির্বাচন করুন --</option>';

            if (divisionId) {
                fetch(`ajax_handler.php?action=get_districts&division_id=${divisionId}`)
                    .then(response => response.json())
                    .then(data => {
                        data.forEach(district => {
                            const option = document.createElement('option');
                            option.value = district.id;
                            option.textContent = district.name;
                            districtSelect.appendChild(option);
                        });
                        districtSelect.disabled = false;
                    })
                    .catch(error => console.error('Error loading districts:', error));
            } else {
                districtSelect.disabled = true;
            }
        });
    }

    // Handle division and district selection for donor UPDATE
    const donorDivisionSelect = document.getElementById('donor_division_id');
    const donorDistrictSelect = document.getElementById('donor_district_id');

    if (donorDivisionSelect && donorDistrictSelect) {
        donorDivisionSelect.addEventListener('change', function() {
            const divisionId = this.value;
            donorDistrictSelect.innerHTML = '<option value="">-- জেলা নির্বাচন করুন --</option>';

            if (divisionId) {
                fetch(`ajax_handler.php?action=get_districts&division_id=${divisionId}`)
                    .then(response => response.json())
                    .then(data => {
                        data.forEach(district => {
                            const option = document.createElement('option');
                            option.value = district.id;
                            option.textContent = district.name;
                            donorDistrictSelect.appendChild(option);
                        });
                        donorDistrictSelect.disabled = false;
                    })
                    .catch(error => console.error('Error loading districts:', error));
            } else {
                donorDistrictSelect.disabled = true;
            }
        });
    }

    // Handle donor availability toggle
    const toggleBtn = document.getElementById('toggle-availability');
    if (toggleBtn) {
        toggleBtn.addEventListener('click', function() {
            fetch('ajax_handler.php?action=toggle_donor_availability')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        toggleBtn.textContent = data.new_availability;
                        toggleBtn.setAttribute('data-current', data.new_availability);
                        // Update class for styling
                        toggleBtn.className = 'btn btn-toggle ' + (data.new_availability === 'Available' ? 'available' : 'unavailable');
                    } else {
                        alert('Error: ' + data.error);
                    }
                })
                .catch(error => {
                    console.error('Error toggling availability:', error);
                    alert('An error occurred while updating availability.');
                });
        });
    }
</script>
<?php $conn->close(); include_once('includes/footer.php'); ?>
