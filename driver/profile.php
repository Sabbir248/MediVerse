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

// Handle profile picture upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_photo'])) {
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $filename = $_FILES['profile_image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_filename = 'driver_' . $user_id . '_' . time() . '.' . $ext;
            $upload_path = '../uploads/profile/' . $new_filename;
            
            if (!is_dir('../uploads/profile')) {
                mkdir('../uploads/profile', 0777, true);
            }
            
            if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $upload_path)) {
                if ($driver['profile_image'] && file_exists('../' . $driver['profile_image'])) {
                    unlink('../' . $driver['profile_image']);
                }
                
                $db_path = 'uploads/profile/' . $new_filename;
                $stmt = $conn->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
                $stmt->bind_param("si", $db_path, $user_id);
                if ($stmt->execute()) {
                    $driver['profile_image'] = $db_path;
                    $success = "প্রোফাইল ছবি আপলোড হয়েছে!";
                }
            } else {
                $error = "ফাইল আপলোড করতে সমস্যা হয়েছে!";
            }
        } else {
            $error = "শুধুমাত্র JPG, PNG, GIF, WEBP ফাইল গ্রহণযোগ্য!";
        }
    } else {
        $error = "অনুগ্রহ করে একটি ছবি সিলেক্ট করুন!";
    }
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $ambulance_number = trim($_POST['ambulance_number']);
    $ambulance_type = $_POST['ambulance_type'];
    
    $stmt = $conn->prepare("UPDATE users SET full_name = ?, phone = ? WHERE id = ?");
    $stmt->bind_param("ssi", $full_name, $phone, $user_id);
    $stmt->execute();
    
    $stmt = $conn->prepare("UPDATE ambulance_drivers SET ambulance_number = ?, ambulance_type = ? WHERE user_id = ?");
    $stmt->bind_param("ssi", $ambulance_number, $ambulance_type, $user_id);
    
    if ($stmt->execute()) {
        $success = "প্রোফাইল আপডেট হয়েছে!";
        $stmt = $conn->prepare("
            SELECT ad.*, u.full_name, u.phone, u.email, u.profile_image
            FROM ambulance_drivers ad
            JOIN users u ON ad.user_id = u.id
            WHERE ad.user_id = ?
        ");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $driver = $stmt->get_result()->fetch_assoc();
    } else {
        $error = "আপডেট করতে সমস্যা হয়েছে!";
    }
}

$page_title = "প্রোফাইল";
include 'includes/header.php';
?>

<style>
    :root {
        --primary-red: #d32f2f;
        --primary-red-dark: #b71c1c;
        --success-green: #27ae60;
        --text-dark: #2c3e50;
        --text-light: #7f8c8d;
        --bg-light: #f8f9fa;
        --card-shadow: 0 4px 20px rgba(0,0,0,0.08);
    }
    
    .profile-card {
        background: white;
        border-radius: 20px;
        padding: 35px;
        box-shadow: var(--card-shadow);
        margin-bottom: 25px;
    }
    
    .profile-header {
        display: flex;
        align-items: center;
        gap: 30px;
        margin-bottom: 35px;
        padding-bottom: 30px;
        border-bottom: 1px solid #f0f0f0;
    }
    
    .avatar {
        width: 120px;
        height: 120px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--primary-red), var(--primary-red-dark));
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 42px;
        font-weight: bold;
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(211, 47, 47, 0.3);
        flex-shrink: 0;
    }
    
    .avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .avatar-upload {
        position: relative;
        display: inline-block;
    }
    
    .avatar-edit {
        position: absolute;
        bottom: 5px;
        right: 5px;
        width: 40px;
        height: 40px;
        background: linear-gradient(135deg, var(--primary-red), var(--primary-red-dark));
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        cursor: pointer;
        border: 4px solid white;
        box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        transition: all 0.3s ease;
    }
    
    .avatar-edit:hover {
        transform: scale(1.1);
    }
    
    .avatar-edit input {
        display: none;
    }
    
    .photo-upload-form {
        display: none;
    }
    
    .profile-info h2 { 
        margin-bottom: 8px; 
        color: var(--text-dark);
        font-size: 26px;
    }
    
    .profile-info p { 
        color: var(--text-light);
        font-size: 15px;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .profile-info p i {
        color: var(--primary-red);
    }
    
    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 18px;
        border-radius: 25px;
        font-size: 14px;
        margin-top: 12px;
        font-weight: 600;
    }
    
    .status-badge.verified { 
        background: linear-gradient(135deg, #d4edda, #c3e6cb); 
        color: #155724; 
    }
    
    .status-badge.pending { 
        background: linear-gradient(135deg, #fff3cd, #ffeeba); 
        color: #856404; 
    }
    
    .status-badge.rejected { 
        background: linear-gradient(135deg, #f8d7da, #f5c6cb); 
        color: #721c24; 
    }
    
    .status-badge.suspended { 
        background: linear-gradient(135deg, #e2e3e5, #d6d8db); 
        color: #383d41; 
    }
    
    .form-group { 
        margin-bottom: 25px; 
    }
    
    .form-group label {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 10px;
        font-weight: 600;
        color: var(--text-dark);
        font-size: 15px;
    }
    
    .form-group label i {
        color: var(--primary-red);
        width: 18px;
    }
    
    .form-group input, .form-group select {
        width: 100%;
        padding: 16px 20px;
        border: 2px solid #e0e0e0;
        border-radius: 14px;
        font-size: 16px;
        font-family: inherit;
        transition: all 0.3s ease;
    }
    
    .form-group input:focus, .form-group select:focus {
        outline: none;
        border-color: var(--primary-red);
        box-shadow: 0 0 0 4px rgba(211, 47, 47, 0.1);
    }
    
    .form-group input:disabled {
        background: linear-gradient(135deg, #f8f9fa, #e9ecef);
        cursor: not-allowed;
    }
    
    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 25px;
    }
    
    @media (max-width: 768px) {
        .form-row {
            grid-template-columns: 1fr;
        }
    }
    
    .btn-submit {
        background: linear-gradient(135deg, var(--primary-red), var(--primary-red-dark));
        color: white;
        border: none;
        padding: 18px 35px;
        border-radius: 14px;
        font-size: 17px;
        font-weight: 600;
        cursor: pointer;
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        transition: all 0.3s ease;
        box-shadow: 0 5px 20px rgba(211, 47, 47, 0.3);
    }
    
    .btn-submit:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 30px rgba(211, 47, 47, 0.4);
    }
    
    .doc-section {
        margin-top: 30px;
    }
    
    .doc-section h3 {
        margin-bottom: 25px;
        color: var(--text-dark);
        font-size: 20px;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    
    .doc-section h3 i {
        color: var(--primary-red);
    }
    
    .doc-list {
        display: flex;
        flex-direction: column;
        gap: 18px;
    }
    
    .doc-item {
        padding: 25px;
        background: linear-gradient(135deg, #f8f9fa, #fff);
        border-radius: 16px;
        display: flex;
        align-items: center;
        gap: 20px;
        border: 2px solid #eee;
        transition: all 0.3s ease;
    }
    
    .doc-item:hover {
        border-color: var(--primary-red);
        box-shadow: 0 8px 25px rgba(211, 47, 47, 0.1);
        transform: translateX(5px);
    }
    
    .doc-item > i { 
        color: var(--primary-red); 
        font-size: 32px;
        width: 60px;
        height: 60px;
        background: linear-gradient(135deg, rgba(211, 47, 47, 0.1), rgba(211, 47, 47, 0.05));
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    
    .doc-info {
        flex: 1;
        display: flex;
        flex-direction: column;
        gap: 5px;
    }
    
    .doc-info .doc-name {
        font-weight: 600;
        color: var(--text-dark);
        font-size: 16px;
    }
    
    .doc-info .doc-number {
        color: var(--text-light);
        font-size: 14px;
    }
    
    .doc-view-btn {
        background: linear-gradient(135deg, var(--primary-red), var(--primary-red-dark));
        color: white;
        padding: 12px 25px;
        border-radius: 12px;
        text-decoration: none;
        font-size: 14px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s ease;
        flex-shrink: 0;
    }
    
    .doc-view-btn:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(211, 47, 47, 0.35);
        color: white;
    }
    
    .no-docs {
        text-align: center;
        padding: 60px 40px;
        color: var(--text-light);
        background: linear-gradient(135deg, #f8f9fa, #fff);
        border-radius: 16px;
        border: 2px dashed #ddd;
    }
    
    .no-docs i {
        font-size: 60px;
        opacity: 0.3;
        margin-bottom: 20px;
        display: block;
    }
    
    .no-docs p {
        margin: 0;
        font-size: 16px;
    }
    
    .alert {
        padding: 18px 25px;
        border-radius: 14px;
        margin-bottom: 25px;
        display: flex;
        align-items: center;
        gap: 15px;
        font-weight: 500;
    }
    
    .alert-success {
        background: linear-gradient(135deg, #d4edda, #c3e6cb);
        color: #155724;
        border: 1px solid #b1dfbb;
    }
    
    .alert-danger {
        background: linear-gradient(135deg, #f8d7da, #f5c6cb);
        color: #721c24;
        border: 1px solid #f5c6cb;
    }
    
    .alert i {
        font-size: 22px;
    }
    
    @media (max-width: 600px) {
        .profile-card {
            padding: 25px 20px;
        }
        
        .profile-header {
            flex-direction: column;
            text-align: center;
        }
        
        .doc-item {
            flex-direction: column;
            text-align: center;
        }
        
        .doc-view-btn {
            width: 100%;
            justify-content: center;
        }
    }
</style>

<?php if ($success): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i>
        <span><?php echo htmlspecialchars($success); ?></span>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle"></i>
        <span><?php echo htmlspecialchars($error); ?></span>
    </div>
<?php endif; ?>

<div class="profile-card">
    <div class="profile-header">
        <div class="avatar-upload">
            <div class="avatar">
                <?php if ($driver['profile_image'] && file_exists('../' . $driver['profile_image'])): ?>
                    <img src="../<?php echo htmlspecialchars($driver['profile_image']); ?>" alt="Profile">
                <?php else: ?>
                    <?php echo mb_substr($driver['full_name'], 0, 1); ?>
                <?php endif; ?>
            </div>
            <label class="avatar-edit" title="ছবি পরিবর্তন করুন">
                <i class="fas fa-camera"></i>
                <input type="file" id="profileImageInput" accept="image/*" onchange="uploadProfileImage(this)">
            </label>
        </div>
        <div class="profile-info">
            <h2><?php echo htmlspecialchars($driver['full_name']); ?></h2>
            <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($driver['email']); ?></p>
            <span class="status-badge <?php echo strtolower($driver['status']); ?>">
                <?php 
                $status_labels = ['Pending' => '⏳ যাচাইয়ের অপেক্ষায়', 'Verified' => '✓ যাচাইকৃত', 'Rejected' => '✗ বাতিল', 'Suspended' => '⚠ স্থগিত'];
                echo $status_labels[$driver['status']] ?? $driver['status']; 
                ?>
            </span>
        </div>
    </div>
    
    <form method="POST">
        <input type="hidden" name="update_profile" value="1">
        
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-user"></i> পূর্ণ নাম</label>
                <input type="text" name="full_name" value="<?php echo htmlspecialchars($driver['full_name']); ?>" required>
            </div>
            <div class="form-group">
                <label><i class="fas fa-envelope"></i> ইমেইল</label>
                <input type="email" value="<?php echo htmlspecialchars($driver['email']); ?>" disabled>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-phone"></i> ফোন নম্বর</label>
                <input type="text" name="phone" value="<?php echo htmlspecialchars($driver['phone']); ?>" required>
            </div>
            <div class="form-group">
                <label><i class="fas fa-car"></i> গাড়ি নম্বর</label>
                <input type="text" name="ambulance_number" value="<?php echo htmlspecialchars($driver['ambulance_number'] ?? ''); ?>" required>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label><i class="fas fa-ambulance"></i> অ্যাম্বুলেন্স টাইপ</label>
                <select name="ambulance_type">
                    <option value="Basic" <?php echo $driver['ambulance_type'] === 'Basic' ? 'selected' : ''; ?>>বেসিক</option>
                    <option value="ICU" <?php echo $driver['ambulance_type'] === 'ICU' ? 'selected' : ''; ?>>ICU</option>
                    <option value="NICU" <?php echo $driver['ambulance_type'] === 'NICU' ? 'selected' : ''; ?>>NICU</option>
                </select>
            </div>
            <div class="form-group">
                <label><i class="fas fa-id-card"></i> লাইসেন্স নম্বর</label>
                <input type="text" value="<?php echo htmlspecialchars($driver['driving_license_number'] ?? ''); ?>" disabled>
            </div>
        </div>
        
        <button type="submit" class="btn-submit">
            <i class="fas fa-save"></i> আপডেট করুন
        </button>
    </form>
</div>

<div class="profile-card doc-section">
    <h3><i class="fas fa-file-alt"></i> ডকুমেন্টস</h3>
    <div class="doc-list">
        <?php 
        $has_docs = false;
        
        function getDocPath($doc) {
            if (empty($doc)) return '';
            if (strpos($doc, 'uploads/') === 0) {
                return $doc;
            }
            return 'uploads/driver_docs/' . $doc;
        }
        
        if (!empty($driver['license_document'])): 
            $has_docs = true;
        ?>
        <div class="doc-item">
            <i class="fas fa-id-card"></i>
            <div class="doc-info">
                <span class="doc-name">ড্রাইভিং লাইসেন্স</span>
                <span class="doc-number"><?php echo htmlspecialchars($driver['driving_license_number'] ?? ''); ?></span>
            </div>
            <a href="view_document.php?type=license" target="_blank" class="doc-view-btn">
                <i class="fas fa-eye"></i> দেখুন
            </a>
        </div>
        <?php endif; ?>
        
        <?php if (!empty($driver['vehicle_document'])): 
            $has_docs = true;
        ?>
        <div class="doc-item">
            <i class="fas fa-ambulance"></i>
            <div class="doc-info">
                <span class="doc-name">গাড়ির কাগজপত্র</span>
                <span class="doc-number"><?php echo htmlspecialchars($driver['ambulance_number'] ?? ''); ?></span>
            </div>
            <a href="view_document.php?type=vehicle" target="_blank" class="doc-view-btn">
                <i class="fas fa-eye"></i> দেখুন
            </a>
        </div>
        <?php endif; ?>
        
        <?php if (!$has_docs): ?>
        <div class="no-docs">
            <i class="fas fa-folder-open"></i>
            <p>কোন ডকুমেন্ট আপলোড করা হয়নি</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Hidden form for profile image upload -->
<form id="photoUploadForm" method="POST" enctype="multipart/form-data" style="display: none;">
    <input type="hidden" name="upload_photo" value="1">
    <input type="file" name="profile_image" id="hiddenFileInput">
</form>

<script>
function uploadProfileImage(input) {
    if (input.files && input.files[0]) {
        // Check file size (max 5MB)
        const fileSize = input.files[0].size / 1024 / 1024;
        if (fileSize > 5) {
            alert('ফাইল সাইজ ৫ এমবি এর বেশি হতে পারবে না!');
            input.value = '';
            return;
        }
        
        document.getElementById('hiddenFileInput').files = input.files;
        document.getElementById('photoUploadForm').submit();
    }
}
</script>

<?php include 'includes/footer.php'; ?>
