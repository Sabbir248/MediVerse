<?php
include_once('includes/db_config.php');
include_once('includes/header.php');

// Security: Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$user_id = $_SESSION['user_id'];
$upload_dir = 'uploads/';
$error_msg = '';
$success_msg = '';

// --- Handle User's Own File Upload ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['record_file'])) {
    $record_type = $_POST['record_type'];
    $record_date = $_POST['record_date'];
    $file = $_FILES['record_file'];
    $allowed_types = ['application/pdf', 'image/jpeg', 'image/png'];

    if (in_array($file['type'], $allowed_types) && $file['size'] <= 5 * 1024 * 1024) { // Max 5MB
        $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $unique_filename = "user_{$user_id}_" . uniqid() . "." . $file_extension;
        $file_path = $upload_dir . $unique_filename;
        if (move_uploaded_file($file['tmp_name'], $file_path)) {
            $stmt = $conn->prepare("INSERT INTO medical_records (patient_id, record_type, file_path, record_date) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("isss", $user_id, $record_type, $file_path, $record_date);
            if ($stmt->execute()) {
                $success_msg = 'আপনার রেকর্ড সফলভাবে আপলোড হয়েছে।';
            }
        }
    } else {
        $error_msg = 'অবৈধ ফাইল। শুধুমাত্র PDF, JPG, বা PNG (সর্বোচ্চ 5MB) আপলোড করা যাবে।';
    }
}

// --- Fetch Digital Prescriptions ---
$sql_prescriptions = "SELECT p.id AS prescription_id, a.appointment_date, u.full_name AS doctor_name FROM prescriptions p JOIN appointments a ON p.appointment_id = a.id JOIN doctor_schedules ds ON a.doctor_schedule_id = ds.id JOIN doctors d ON ds.doctor_id = d.id JOIN users u ON d.user_id = u.id WHERE a.patient_id = ? ORDER BY a.appointment_date DESC";
$stmt_presc = $conn->prepare($sql_prescriptions);
$stmt_presc->bind_param("i", $user_id);
$stmt_presc->execute();
$prescriptions = $stmt_presc->get_result();

// --- Fetch Lab Reports from lab_appointments table ---
$sql_lab_reports = "
    SELECT la.id, la.appointment_date, la.report_file_path, lt.test_name, h.name as hospital_name
    FROM lab_appointments la
    JOIN lab_schedules ls ON la.schedule_id = ls.id
    JOIN hospital_branches hb ON ls.branch_id = hb.id
    JOIN hospitals h ON hb.hospital_id = h.id
    JOIN lab_tests lt ON la.test_id = lt.id
    WHERE la.patient_id = ? AND la.status = 'Report_Ready' AND la.report_file_path IS NOT NULL
    ORDER BY la.appointment_date DESC
";
$stmt_lab = $conn->prepare($sql_lab_reports);
$stmt_lab->bind_param("i", $user_id);
$stmt_lab->execute();
$lab_reports = $stmt_lab->get_result();

// --- Fetch User-Uploaded Medical Records ---
$records_stmt = $conn->prepare("SELECT id, record_type, file_path, record_date FROM medical_records WHERE patient_id = ? ORDER BY record_date DESC");
$records_stmt->bind_param("i", $user_id);
$records_stmt->execute();
$records = $records_stmt->get_result();
?>

<main>
    <section class="page-header"><div class="container"><h1>আমার ড্যাশবোর্ড</h1></div></section>
    
    <div class="dashboard-container">
        <?php include_once('includes/dashboard_sidebar.php'); ?>
        
        <section class="dashboard-content">
            <h2>আমার মেডিকেল রেকর্ডস</h2>
            <?php if($error_msg): ?><p class="error-msg"><?= $error_msg ?></p><?php endif; ?>
            <?php if($success_msg): ?><p class="success-msg"><?= $success_msg ?></p><?php endif; ?>
            
            <!-- Section 1: Lab Reports -->
            <div class="table-container">
                <h3>ল্যাবরেটরি রিপোর্ট</h3>
                <table class="records-table">
                    <thead><tr><th>টেস্টের তারিখ</th><th>টেস্টের নাম</th><th>হাসপাতাল</th><th>অ্যাকশন</th></tr></thead>
                    <tbody>
                        <?php if($lab_reports && $lab_reports->num_rows > 0): ?>
                            <?php while($report = $lab_reports->fetch_assoc()): ?>
                                <tr>
                                    <td data-label="তারিখ"><?= date("d M, Y", strtotime($report['appointment_date'])) ?></td>
                                    <td data-label="টেস্ট"><?= htmlspecialchars($report['test_name']) ?></td>
                                    <td data-label="হাসপাতাল"><?= htmlspecialchars($report['hospital_name']) ?></td>
                                    <td data-label="অ্যাকশন"><a href="<?= htmlspecialchars($report['report_file_path']) ?>" class="btn-action btn-view" target="_blank">রিপোর্ট দেখুন</a></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="4">আপনার কোনো ল্যাব রিপোর্ট পাওয়া যায়নি।</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Section 2: Digital Prescriptions -->
            <div class="table-container" style="margin-top: 40px;">
                <h3>ডিজিটাল প্রেসক্রিপশন</h3>
                <table class="records-table">
                    <thead><tr><th>অ্যাপয়েন্টমেন্টের তারিখ</th><th>ডাক্তারের নাম</th><th>অ্যাকশন</th></tr></thead>
                    <tbody>
                        <?php if($prescriptions && $prescriptions->num_rows > 0): ?>
                            <?php while($presc = $prescriptions->fetch_assoc()): ?>
                                <tr>
                                    <td data-label="তারিখ"><?= date("d M, Y", strtotime($presc['appointment_date'])) ?></td>
                                    <td data-label="ডাক্তার"><?= htmlspecialchars($presc['doctor_name']) ?></td>
                                    <td data-label="অ্যাকশন"><a href="view_prescription.php?id=<?= $presc['prescription_id'] ?>" class="btn-action btn-view" target="_blank">দেখুন</a></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="3">আপনার কোনো ডিজিটাল প্রেসক্রিপশন পাওয়া যায়নি।</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Section 3: User Uploaded Records -->
            <div class="form-container" style="margin-top: 40px;">
                <h3>আপনার ব্যক্তিগত রেকর্ড আপলোড করুন</h3>
                <form action="records.php" method="POST" enctype="multipart/form-data" class="upload-form">
                    <div class="form-row">
                        <div class="form-group"><label>রেকর্ডের ধরন</label><input type="text" name="record_type" required></div>
                        <div class="form-group"><label>রেকর্ডের তারিখ</label><input type="date" name="record_date" required></div>
                    </div>
                    <div class="form-group"><label>ফাইল (PDF, JPG, PNG)</label><input type="file" name="record_file" required></div>
                    <button type="submit" class="btn">আপলোড করুন</button>
                </form>
            </div>
            <div class="table-container">
                <h3>আমার আপলোডকৃত রেকর্ডস</h3>
                <table class="records-table">
                    <thead><tr><th>রেকর্ডের ধরন</th><th>তারিখ</th><th>অ্যাকশন</th></tr></thead>
                    <tbody>
                        <?php if($records && $records->num_rows > 0): ?>
                            <?php while($rec = $records->fetch_assoc()): ?>
                                <tr>
                                    <td data-label="রেকর্ডের ধরন"><?= htmlspecialchars($rec['record_type']) ?></td>
                                    <td data-label="তারিখ"><?= date("d M, Y", strtotime($rec['record_date'])) ?></td>
                                    <td data-label="অ্যাকশন"><a href="<?= htmlspecialchars($rec['file_path']) ?>" class="btn-action btn-download" target="_blank">দেখুন</a></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="3">আপনি কোনো ব্যক্তিগত রেকর্ড আপলোড করেননি।</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</main>
<?php $conn->close(); include_once('includes/footer.php'); ?>
