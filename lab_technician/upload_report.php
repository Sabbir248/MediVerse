<?php
include_once('includes/header.php');
if ($_SESSION['technician_status'] !== 'Verified') { /* ... Permission Denied ... */ }

$appointment_id = isset($_GET['appointment_id']) ? (int)$_GET['appointment_id'] : 0;
$error = ''; $success = '';

// Handle Report Upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['report_file'])) {
    $upload_dir = '../uploads/lab_reports/';
    if (!is_dir($upload_dir)) { mkdir($upload_dir, 0755, true); }
    $file = $_FILES['report_file'];
    
    if ($file['error'] === 0 && $file['size'] <= 5 * 1024 * 1024) { // Max 5MB
        $patient_id_q = $conn->query("SELECT patient_id FROM lab_appointments WHERE id = $appointment_id");
        $patient_id = $patient_id_q->fetch_assoc()['patient_id'];

        $file_ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $new_filename = "report_{$patient_id}_{$appointment_id}_" . time() . "." . $file_ext;
        $db_path = 'uploads/lab_reports/' . $new_filename;
        $move_path = '../' . $db_path;

        if (move_uploaded_file($file['tmp_name'], $move_path)) {
            $stmt = $conn->prepare("UPDATE lab_appointments SET report_file_path = ?, status = 'Report_Ready' WHERE id = ?");
            $stmt->bind_param("si", $db_path, $appointment_id);
            if ($stmt->execute()) {
                // Send notification
                $conn->query("INSERT INTO notifications (user_id, message) VALUES ($patient_id, 'আপনার ল্যাব টেস্টের রিপোর্ট তৈরি হয়েছে। আপনি ড্যাশবোর্ড থেকে এটি ডাউনলোড করতে পারেন।')");
                $success = "রিপোর্ট সফলভাবে আপলোড করা হয়েছে এবং রোগীকে নোটিফিকেশন পাঠানো হয়েছে।";
            }
        }
    } else { $error = "ফাইল আপলোডে সমস্যা হয়েছে। ফাইলের আকার 5MB-এর কম হতে হবে।"; }
}

// Fetch appointment details for display
$app_details_q = $conn->query("SELECT u.full_name as patient_name, lt.test_name FROM lab_appointments la JOIN users u ON la.patient_id = u.id JOIN lab_tests lt ON la.test_id = lt.id WHERE la.id = $appointment_id");
$app_details = $app_details_q->fetch_assoc();
?>
<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>রিপোর্ট আপলোড</h1>
        <div class="form-container">
            <?php if($success): ?>
                <p class="success-msg"><?= $success ?></p>
                <a href="dashboard.php" class="btn">ড্যাশবোর্ডে ফিরে যান</a>
            <?php else: ?>
                <?php if($error): ?><p class="error-msg"><?= $error ?></p><?php endif; ?>
                <h3>রোগীর তথ্য</h3>
                <p><strong>নাম:</strong> <?= htmlspecialchars($app_details['patient_name']) ?></p>
                <p><strong>টেস্ট:</strong> <?= htmlspecialchars($app_details['test_name']) ?></p>
                <hr>
                <form action="upload_report.php?appointment_id=<?= $appointment_id ?>" method="POST" enctype="multipart/form-data" class="data-form">
                    <div class="form-group">
                        <label for="report_file">রিপোর্ট ফাইলটি নির্বাচন করুন (PDF, JPG, PNG)</label>
                        <input type="file" name="report_file" required>
                    </div>
                    <button type="submit" class="btn btn-primary-action">রিপোর্ট আপলোড করুন</button>
                </form>
            <?php endif; ?>
        </div>
    </section>
</div>
