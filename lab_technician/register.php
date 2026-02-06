<?php
// Safe session start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once('../includes/db_config.php');
include_once('../includes/validation.php');
include_once('../includes/csrf.php');

// Force mysqli to throw exceptions
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$error = '';
$success = false;
$old_input = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Verify CSRF token
    if (!csrf_verify()) {
        $error = 'অবৈধ অনুরোধ। অনুগ্রহ করে পেজ রিফ্রেশ করে আবার চেষ্টা করুন।';
    } else {
    // Store old input for form repopulation
    $old_input = [
        'full_name' => $_POST['full_name'] ?? '',
        'email' => $_POST['email'] ?? '',
        'phone' => $_POST['phone'] ?? '',
        'qualifications' => $_POST['qualifications'] ?? '',
        'specializations' => $_POST['specializations'] ?? []
    ];
    
    // Validate specializations
    $specializations = $_POST['specializations'] ?? [];
    if (empty($specializations)) {
        $error = 'অনুগ্রহ করে কমপক্ষে একটি বিশেষজ্ঞতা (Specialization) নির্বাচন করুন।';
    }
    
    // Validate input
    $validator = new Validator();
    
    // User data validation
    $validator->required('full_name', $_POST['full_name'] ?? '', 'পুরো নাম');
    $validator->minLength('full_name', $_POST['full_name'] ?? '', 2, 'পুরো নাম');
    $validator->maxLength('full_name', $_POST['full_name'] ?? '', 100, 'পুরো নাম');
    
    $validator->required('email', $_POST['email'] ?? '', 'ইমেইল');
    $validator->email('email', $_POST['email'] ?? '');
    
    $validator->required('phone', $_POST['phone'] ?? '', 'ফোন');
    $validator->phone('phone', $_POST['phone'] ?? '');
    
    $validator->required('password', $_POST['password'] ?? '', 'পাসওয়ার্ড');
    $validator->password('password', $_POST['password'] ?? '', 6);
    
    // Technician data validation
    $validator->required('qualifications', $_POST['qualifications'] ?? '', 'যোগ্যতা');
    $validator->maxLength('qualifications', $_POST['qualifications'] ?? '', 500, 'যোগ্যতা');
    
    // File validation
    $certificates = $_FILES['certificates'] ?? null;
    if (!$certificates || empty($certificates['name'][0])) {
        $error = 'অনুগ্রহ করে কমপক্ষে একটি সার্টিফিকেট আপলোড করুন।';
    }
    
    if ($validator->fails()) {
        $error = $validator->getFirstError();
    } elseif (empty($error)) {
        // Sanitize inputs
        $full_name = sanitize_string($_POST['full_name']);
        $email = sanitize_email($_POST['email']);
        $phone = sanitize_phone($_POST['phone']);
        $qualifications = sanitize_string($_POST['qualifications']);
        
        $conn->begin_transaction();
        try {
            // Step 1: Create the user with 'Technician' role
            $password_hash = password_hash($_POST['password'], PASSWORD_BCRYPT);
            $stmt_user = $conn->prepare("INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, 'Technician')");
            $stmt_user->bind_param("ssss", $full_name, $email, $phone, $password_hash);
            $stmt_user->execute();
            $new_user_id = $stmt_user->insert_id;

            // Step 2: Create the lab_technicians profile with 'Pending' status
            $stmt_tech = $conn->prepare("INSERT INTO lab_technicians (user_id, qualifications, status) VALUES (?, ?, 'Pending')");
            $stmt_tech->bind_param("is", $new_user_id, $qualifications);
            $stmt_tech->execute();
            $new_technician_id = $stmt_tech->insert_id;

            // Step 3: Handle Multiple File Uploads
            $upload_dir = '../uploads/technician_certificates/';
            if (!is_dir($upload_dir)) { mkdir($upload_dir, 0755, true); }
            
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf'];
            $max_size = 5 * 1024 * 1024; // 5MB
            
            $stmt_doc_file = $conn->prepare("INSERT INTO technician_documents (technician_user_id, file_path, document_name) VALUES (?, ?, ?)");

            foreach ($certificates['name'] as $key => $name) {
                if ($certificates['error'][$key] === 0) {
                    // Validate file type
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime_type = $finfo->file($certificates['tmp_name'][$key]);
                    
                    if (!in_array($mime_type, $allowed_types)) {
                        continue; // Skip invalid file types
                    }
                    
                    // Validate file size
                    if ($certificates['size'][$key] > $max_size) {
                        continue; // Skip files that are too large
                    }
                    
                    $file_tmp = $certificates['tmp_name'][$key];
                    $file_ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                    
                    // Only allow safe extensions
                    if (!in_array($file_ext, ['jpg', 'jpeg', 'png', 'gif', 'pdf'])) {
                        continue;
                    }
                    
                    $new_filename = "tech_{$new_user_id}_" . uniqid() . "." . $file_ext;
                    $db_path = 'uploads/technician_certificates/' . $new_filename;
                    $move_path = '../' . $db_path;
                    
                    if(move_uploaded_file($file_tmp, $move_path)){
                        $sanitized_name = sanitize_string($name);
                        $stmt_doc_file->bind_param("iss", $new_user_id, $db_path, $sanitized_name);
                        $stmt_doc_file->execute();
                    }
                }
            }

            // Save technician specializations
            $stmt_spec = $conn->prepare("INSERT INTO technician_specializations (technician_id, category_id, is_primary) VALUES (?, ?, ?)");
            $is_first = true;
            foreach ($specializations as $category_id) {
                $cat_id = (int)$category_id;
                $is_primary = $is_first ? 1 : 0;
                $stmt_spec->bind_param("iii", $new_technician_id, $cat_id, $is_primary);
                $stmt_spec->execute();
                $is_first = false;
            }

            $conn->commit();
            $success = true;
            
            // Regenerate CSRF token after successful submission
            CSRF::regenerate();

        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            if ($e->getCode() == 1062) {
                $error = 'এই ইমেইল অথবা ফোন নম্বর ইতিমধ্যে নিবন্ধিত।';
            } else {
                $error = "একটি ত্রুটি হয়েছে। অনুগ্রহ করে আবার চেষ্টা করুন।";
            }
        }
    }
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <title>ল্যাব টেকনিশিয়ান নিবন্ধন</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        /* Custom styles matching doctor registration */
        .auth-form {
            max-width: 600px;
            padding: 50px;
        }
        .auth-form h2 {
            text-align: center;
            margin-bottom: 30px;
            color: var(--secondary-color);
            font-size: 28px;
        }
        .form-section {
            margin-bottom: 30px;
            padding: 20px;
            background: #f9fafb;
            border-radius: 10px;
            border: 1px solid var(--border-color);
        }
        .form-section h4 {
            margin: 0 0 20px 0;
            color: var(--primary-color);
            font-size: 20px;
            border-bottom: 2px solid var(--primary-color);
            padding-bottom: 5px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--secondary-color);
        }
        .form-group input, .form-group select {
            width: 100%;
            box-sizing: border-box;
            padding: 12px;
            border: 1px solid var(--border-color);
            border-radius: 5px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        .form-group input:focus, .form-group select:focus {
            border-color: var(--primary-color);
            outline: none;
        }
        .btn-primary-action {
            width: 100%;
            padding: 15px;
            font-size: 18px;
            font-weight: 700;
            background: linear-gradient(45deg, var(--primary-color), var(--primary-hover));
            color: var(--white-color);
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: transform 0.3s;
        }
        .btn-primary-action:hover {
            transform: translateY(-2px);
        }
        .auth-switch {
            text-align: center;
            margin-top: 20px;
        }
        .auth-switch a {
            color: var(--primary-color);
            font-weight: 600;
            text-decoration: none;
        }
        .auth-switch a:hover {
            text-decoration: underline;
        }
        /* Label & section icons */
        .auth-form .form-group label {
            display: flex !important;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .auth-form .form-group .label-icon {
            flex-shrink: 0;
            width: 20px;
            height: 20px;
            margin-left: auto;
        }
        .auth-form .form-group .label-icon svg {
            width: 100%;
            height: 100%;
            display: block;
        }
        .auth-form .form-section h4 {
            display: flex !important;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .auth-form .form-section h4 .section-icon {
            flex-shrink: 0;
            width: 24px;
            height: 24px;
            margin-left: auto;
        }
        .auth-form .form-section h4 .section-icon svg {
            width: 100%;
            height: 100%;
            display: block;
        }
        
        /* Form Animations */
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
            50% { transform: scale(1.02); }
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
        
        .form-section {
            animation: fadeInUp 0.5s ease-out forwards;
            opacity: 0;
        }
        
        .form-section:nth-child(2) { animation-delay: 0.3s; }
        .form-section:nth-child(3) { animation-delay: 0.5s; }
        
        .form-group {
            animation: fadeInUp 0.5s ease-out forwards;
            opacity: 0;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            animation: pulse 0.3s ease-out;
            box-shadow: 0 0 0 3px rgba(39, 174, 96, 0.2);
        }
        
        .btn-primary-action:hover {
            animation: pulse 0.3s ease-out;
            transform: translateY(-2px);
        }
        
        .auth-switch {
            animation: fadeInUp 0.5s ease-out 0.7s both;
        }
        
        /* Custom File Upload Styling */
        .file-upload-wrapper {
            position: relative;
            margin-bottom: 20px;
        }
        
        .file-upload-area {
            border: 2px dashed var(--border-color);
            border-radius: 10px;
            padding: 30px 20px;
            text-align: center;
            background: linear-gradient(180deg, #fafbfc 0%, #f5f7f9 100%);
            transition: all 0.3s ease;
            cursor: pointer;
            position: relative;
        }
        
        .file-upload-area:hover {
            border-color: var(--primary-color);
            background: linear-gradient(180deg, #f0fdf4 0%, #dcfce7 100%);
        }
        
        .file-upload-area.dragover {
            border-color: var(--primary-color);
            background: linear-gradient(180deg, #dcfce7 0%, #bbf7d0 100%);
            transform: scale(1.02);
        }
        
        .file-upload-area .upload-icon {
            font-size: 48px;
            color: var(--primary-color);
            margin-bottom: 10px;
        }
        
        .file-upload-area .upload-text {
            font-size: 16px;
            color: var(--secondary-color);
            margin-bottom: 5px;
        }
        
        .file-upload-area .upload-hint {
            font-size: 13px;
            color: #7f8c8d;
        }
        
        .file-upload-area input[type="file"] {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }
        
        .file-preview-container {
            margin-top: 15px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .file-preview-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            background: var(--white-color);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-size: 14px;
            animation: fadeInUp 0.3s ease-out;
        }
        
        .file-preview-item .file-icon {
            color: var(--primary-color);
        }
        
        .file-preview-item .file-name {
            max-width: 150px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        .file-preview-item .file-remove {
            color: #e74c3c;
            cursor: pointer;
            margin-left: 5px;
            transition: transform 0.2s;
        }
        
        .file-preview-item .file-remove:hover {
            transform: scale(1.2);
        }
        
        .selected-files-count {
            display: inline-block;
            margin-top: 10px;
            padding: 5px 12px;
            background: var(--primary-color);
            color: white;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <form action="register.php" method="POST" class="auth-form" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <h2><i class="fas fa-flask"></i> ল্যাব টেকনিশিয়ান নিবন্ধন</h2>
            <?php if ($success): ?>
                <p class="success-msg" style="text-align: center; margin-bottom: 20px;">আপনার আবেদন সফলভাবে জমা দেওয়া হয়েছে। অ্যাডমিন যাচাইয়ের পরে আপনি লগইন করতে পারবেন।</p>
                <a href="login.php" class="btn-primary-action"><i class="fas fa-sign-in-alt"></i> লগইন পেজে যান</a>
            <?php else: ?>
                <?php if($error): ?><p class="error-msg" style="text-align: center; margin-bottom: 20px;"><?= e($error) ?></p><?php endif; ?>
                <div class="form-section">
                    <h4><i class="fas fa-user"></i> মৌলিক তথ্য <span class="section-icon" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#27ae60" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></span></h4>
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> পুরো নাম <span class="label-icon" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#27ae60" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></span></label>
                        <input type="text" name="full_name" value="<?= attr($old_input['full_name'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> ইমেইল <span class="label-icon" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#27ae60" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg></span></label>
                        <input type="email" name="email" value="<?= attr($old_input['email'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> ফোন <span class="label-icon" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#27ae60" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg></span></label>
                        <input type="text" name="phone" value="<?= attr($old_input['phone'] ?? '') ?>" required placeholder="01XXXXXXXXX">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> পাসওয়ার্ড (ন্যূনতম ৬ অক্ষর) <span class="label-icon" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#27ae60" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></span></label>
                        <input type="password" name="password" required minlength="6">
                    </div>
                </div>
                <div class="form-section">
                    <h4><i class="fas fa-flask"></i> পেশাদার তথ্য <span class="section-icon" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#27ae60" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg></span></h4>
                    <div class="form-group">
                        <label><i class="fas fa-graduation-cap"></i> যোগ্যতা <span class="label-icon" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#27ae60" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg></span></label>
                        <input type="text" name="qualifications" value="<?= attr($old_input['qualifications'] ?? '') ?>" placeholder="যেমন: B.Sc in Medical Technology (Lab)" required>
                    </div>
                    
                    <!-- Specialization Selection -->
                    <div class="form-group">
                        <label><i class="fas fa-microscope"></i> বিশেষজ্ঞতা (Specialization) <span class="label-icon" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#27ae60" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg></span></label>
                        <select name="specializations[]" id="specializationSelect" multiple required>
                            <?php
                            $categories = $conn->query("SELECT id, category_name FROM lab_test_categories WHERE deleted_at IS NULL ORDER BY category_name");
                            while($cat = $categories->fetch_assoc()):
                                $selected = isset($old_input['specializations']) && in_array($cat['id'], $old_input['specializations']) ? 'selected' : '';
                            ?>
                            <option value="<?= $cat['id'] ?>" <?= $selected ?>><?= htmlspecialchars($cat['category_name']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-file-medical"></i> সার্টিফিকেট/ডকুমেন্ট <span class="label-icon" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#27ae60" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/></svg></span></label>
                        <div class="file-upload-wrapper">
                            <div class="file-upload-area" id="techFileUploadArea">
                                <div class="upload-icon"><i class="fas fa-cloud-upload-alt"></i></div>
                                <div class="upload-text"><strong>ফাইল আপলোড করতে এখানে ক্লিক করুন বা ফাইল টেনে আনুন</strong></div>
                                <div class="upload-hint">সমর্থিত ফরম্যাট: JPG, PNG, GIF, PDF (সর্বোচ্চ ৫MB প্রতিটি)</div>
                                <input type="file" name="certificates[]" multiple required accept=".jpg,.jpeg,.png,.gif,.pdf" id="certificates">
                            </div>
                            <div class="selected-files-count" id="techSelectedCount" style="display: none;"></div>
                            <div class="file-preview-container" id="techFilePreview"></div>
                        </div>
                    </div>
                </div>
                <button type="submit" class="btn-primary-action"><i class="fas fa-user-plus"></i> নিবন্ধন করুন</button>
                <p class="auth-switch">ইতিমধ্যে একটি অ্যাকাউন্ট আছে? <a href="login.php"><i class="fas fa-sign-in-alt"></i> লগইন করুন</a></p>
            <?php endif; ?>
        </form>
    </div>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#specializationSelect').select2({
                placeholder: "আপনার বিশেষজ্ঞতা নির্বাচন করুন",
                allowClear: true,
                width: '100%'
            });
        });
        
        // File upload preview functionality for Lab Technician
        var techFileInput = document.getElementById('certificates');
        var techFileArea = document.getElementById('techFileUploadArea');
        var techPreviewContainer = document.getElementById('techFilePreview');
        var techCountBadge = document.getElementById('techSelectedCount');
        
        if (techFileInput) {
            techFileInput.addEventListener('change', function(e) {
                updateTechFilePreview(e.target.files);
            });
            
            // Drag and drop functionality
            if (techFileArea) {
                techFileArea.addEventListener('dragover', function(e) {
                    e.preventDefault();
                    techFileArea.classList.add('dragover');
                });
                
                techFileArea.addEventListener('dragleave', function(e) {
                    e.preventDefault();
                    techFileArea.classList.remove('dragover');
                });
                
                techFileArea.addEventListener('drop', function(e) {
                    e.preventDefault();
                    techFileArea.classList.remove('dragover');
                    var files = e.dataTransfer.files;
                    techFileInput.files = files;
                    updateTechFilePreview(files);
                });
            }
            
            function updateTechFilePreview(files) {
                techPreviewContainer.innerHTML = '';
                if (files.length > 0) {
                    techCountBadge.style.display = 'inline-block';
                    techCountBadge.textContent = files.length + 'টি ফাইল নির্বাচিত';
                    
                    for (var i = 0; i < files.length; i++) {
                        var file = files[i];
                        var fileIcon = getTechFileIcon(file.name);
                        var fileItem = document.createElement('div');
                        fileItem.className = 'file-preview-item';
                        fileItem.innerHTML = '<span class="file-icon"><i class="fas ' + fileIcon + '"></i></span>' +
                            '<span class="file-name" title="' + file.name + '">' + file.name + '</span>' +
                            '<span class="file-size">(' + formatTechFileSize(file.size) + ')</span>';
                        techPreviewContainer.appendChild(fileItem);
                    }
                } else {
                    techCountBadge.style.display = 'none';
                }
            }
            
            function getTechFileIcon(filename) {
                var ext = filename.split('.').pop().toLowerCase();
                if (['jpg', 'jpeg', 'png', 'gif'].indexOf(ext) !== -1) {
                    return 'fa-file-image';
                } else if (ext === 'pdf') {
                    return 'fa-file-pdf';
                } else {
                    return 'fa-file';
                }
            }
            
            function formatTechFileSize(bytes) {
                if (bytes < 1024) return bytes + ' B';
                else if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
                else return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
            }
        }
    </script>
</body>
</html>
