<?php
include_once('../includes/db_config.php');

$error = '';
$success = false;

// Fetch specializations for the dropdown
$specializations_result = $conn->query("SELECT id, name_bn FROM specializations ORDER BY name_bn ASC");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // User data
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $password = $_POST['password'];
    
    // Doctor data
    $qualifications = $_POST['qualifications'];
    $specialization_id = (int)$_POST['specialization_id'];
    $certificates = $_FILES['certificates'];
    
    // Validation
    if (empty($full_name) || empty($email) || empty($password) || empty($qualifications) || empty($specialization_id) || empty($certificates['name'][0])) {
        $error = 'অনুগ্রহ করে সকল আবশ্যক ফিল্ড পূরণ করুন এবং কমপক্ষে একটি সার্টিফিকেট আপলোড করুন।';
    } elseif(strlen($password) < 6) {
        $error = 'পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে।';
    } else {
        $conn->begin_transaction();
        try {
            // Step 1: Create the user with 'Doctor' role
            $stmt_user = $conn->prepare("INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, 'Doctor')");
            $stmt_user->bind_param("ssss", $full_name, $email, $phone, password_hash($password, PASSWORD_BCRYPT));
            $stmt_user->execute();
            $new_user_id = $stmt_user->insert_id;

            // Step 2: Create the doctor profile with 'Pending' status
            $stmt_doctor = $conn->prepare("INSERT INTO doctors (user_id, specialization_id, qualifications, is_verified) VALUES (?, ?, ?, 'Pending')");
            $stmt_doctor->bind_param("iis", $new_user_id, $specialization_id, $qualifications);
            $stmt_doctor->execute();

            // Step 3: Handle Multiple File Uploads
            $upload_dir = '../uploads/doctor_certificates/';
            if (!is_dir($upload_dir)) { mkdir($upload_dir, 0755, true); }
            
            $stmt_doc_file = $conn->prepare("INSERT INTO doctor_documents (doctor_user_id, file_path, document_name) VALUES (?, ?, ?)");

            foreach ($certificates['name'] as $key => $name) {
                if ($certificates['error'][$key] === 0) {
                    $file_tmp = $certificates['tmp_name'][$key];
                    $file_ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                    $new_filename = "doc_{$new_user_id}_" . uniqid() . "." . $file_ext;
                    $db_path = 'uploads/doctor_certificates/' . $new_filename;
                    $move_path = '../' . $db_path;
                    
                    if(move_uploaded_file($file_tmp, $move_path)){
                        $stmt_doc_file->bind_param("iss", $new_user_id, $db_path, $name);
                        $stmt_doc_file->execute();
                    }
                }
            }

            $conn->commit();
            $success = true;

        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            if ($e->getCode() == 1062) {
                $error = 'এই ইমেইল অথবা ফোন নম্বরটি ইতিমধ্যে ব্যবহৃত হয়েছে।';
            } else {
                $error = "একটি ত্রুটি ঘটেছে: " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <title>ডাক্তার রেজিস্ট্রেশন</title>
    <link rel="stylesheet" href="../admin/admin_style.css"> 
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style> /* Select2 Custom Styles */ </style>
</head>
<body>
    <div class="login-container" style="padding: 40px 20px;">
        <form action="register.php" method="POST" class="login-form" enctype="multipart/form-data">
            <h2>ডাক্তার হিসেবে রেজিস্ট্রেশন করুন</h2>
            <?php if ($success): ?>
                <p class="success-msg">আপনার আবেদনটি সফলভাবে জমা হয়েছে। সিস্টেম অ্যাডমিনের ভেরিফিকেশনের পর আপনি লগইন করতে পারবেন।</p>
                <a href="../admin/index.php" class="btn auth-btn">লগ-ইন পেজে যান</a>
            <?php else: ?>
                <?php if($error): ?><p class="error-msg"><?= htmlspecialchars($error) ?></p><?php endif; ?>
                <h4>প্রাথমিক তথ্য</h4>
                <div class="form-group"><label>পুরো নাম</label><input type="text" name="full_name" required></div>
                <div class="form-group"><label>ইমেইল</label><input type="email" name="email" required></div>
                <div class="form-group"><label>ফোন</label><input type="text" name="phone" required></div>
                <div class="form-group"><label>পাসওয়ার্ড</label><input type="password" name="password" required></div>
                <hr style="margin: 20px 0;">
                <h4>প্রফেশনাল তথ্য</h4>
                <div class="form-group"><label>ডিগ্রীসমূহ</label><input type="text" name="qualifications" placeholder="e.g., MBBS, FCPS (Cardiology)" required></div>
                <div class="form-group"><label>বিশেষত্ব</label><select name="specialization_id" id="specialization_id" required style="width: 100%;"><option value=""></option><?php while($spec = $specializations_result->fetch_assoc()): ?><option value="<?= $spec['id'] ?>"><?= htmlspecialchars($spec['name_bn']) ?></option><?php endwhile; ?></select></div>
                <div class="form-group"><label>সার্টিফিকেট/ডকুমেন্টস (Multiple files can be selected)</label><input type="file" name="certificates[]" multiple required></div>
                <button type="submit" class="btn auth-btn">রেজিস্ট্রেশন করুন</button>
                <p class="auth-switch">ইতিমধ্যে অ্যাকাউন্ট আছে? <a href="../admin/index.php">লগ-ইন করুন</a></p>
            <?php endif; ?>
        </form>
    </div>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script> $(document).ready(function() { $('#specialization_id').select2({ placeholder: "আপনার বিশেষত্ব খুঁজুন", allowClear: true }); }); </script>
</body>
</html>
