<?php 
include_once('includes/header.php');

// Security check: Show full dashboard only if the technician is verified
if ($_SESSION['technician_status'] !== 'Verified') {
    echo "<div class='admin-main-content'><section class='admin-content'><div class='notice-box'><h3>আপনার প্রোফাইল ভেরিফাই করা হয়নি।</h3><p>সিস্টেম অ্যাডমিনের অ্যাপ্রুভালের জন্য অপেক্ষা করুন।</p></div></section></div>";
    include_once('includes/footer.php'); 
    exit();
}

$technician_id = $_SESSION['technician_id'];
$error = ''; $success = '';

// --- Handle Report Upload ---
if (isset($_FILES['report_file']) && isset($_POST['appointment_id'])) {
    $appointment_id = (int)$_POST['appointment_id'];
    $upload_dir = '../uploads/lab_reports/';
    if (!is_dir($upload_dir)) { mkdir($upload_dir, 0755, true); }
    $file = $_FILES['report_file'];
    $allowed_types = ['application/pdf', 'image/jpeg', 'image/png'];
    if (in_array($file['type'], $allowed_types) && $file['size'] <= 5 * 1024 * 1024) {
        $app_info_q = $conn->query("SELECT patient_id, test_id FROM lab_appointments WHERE id = $appointment_id");
        $app_info = $app_info_q->fetch_assoc();
        $patient_id = $app_info['patient_id']; $test_id = $app_info['test_id'];
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $new_filename = "report_{$patient_id}_{$test_id}_" . time() . "." . $file_ext;
        $db_path = 'uploads/lab_reports/' . $new_filename;
        $move_path = '../' . $db_path;
        if (move_uploaded_file($file['tmp_name'], $move_path)) {
            $stmt = $conn->prepare("UPDATE lab_appointments SET report_file_path = ?, status = 'Report_Ready' WHERE id = ?");
            $stmt->bind_param("si", $db_path, $appointment_id);
            if ($stmt->execute()) {
                $test_name = $conn->query("SELECT test_name FROM lab_tests WHERE id = $test_id")->fetch_assoc()['test_name'];
                $message = "আপনার '{$test_name}' টেস্টের রিপোর্ট তৈরি হয়েছে।";
                $stmt_notify = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                $stmt_notify->bind_param("is", $patient_id, $message);
                $stmt_notify->execute();
                $success = "রিপোর্ট সফলভাবে আপলোড করা হয়েছে।";
            }
        }
    } else { $error = "অবৈধ ফাইল। শুধুমাত্র PDF, JPG, PNG (সর্বোচ্চ 5MB) আপলোড করা যাবে।"; }
    header("Location: dashboard.php?success=" . urlencode($success) . "&error=" . urlencode($error)); exit();
}

// --- Fetch Current Assignment Info ---
$current_assignment = null;
$assignment_sql = "SELECT h.name as hospital_name, hb.branch_name FROM branch_technician_assoc bta JOIN hospital_branches hb ON bta.branch_id = hb.id JOIN hospitals h ON hb.hospital_id = h.id WHERE bta.technician_id = ? AND bta.status = 'Active' LIMIT 1";
$assignment_stmt = $conn->prepare($assignment_sql);
$assignment_stmt->bind_param("i", $technician_id);
$assignment_stmt->execute();
$assignment_result = $assignment_stmt->get_result();
if($assignment_result->num_rows > 0){
    $current_assignment = $assignment_result->fetch_assoc();
}
$assignment_stmt->close();

// --- Fetch Appointments with Filters ---
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_hospital_id = isset($_GET['hospital_id']) ? (int)$_GET['hospital_id'] : '';
$filter_date = isset($_GET['appointment_date']) ? $_GET['appointment_date'] : '';

$base_sql = "SELECT la.id, la.appointment_date, la.serial_number, la.status, la.report_file_path, u.full_name as patient_name, lt.test_name, h.name as hospital_name FROM lab_appointments la JOIN users u ON la.patient_id = u.id JOIN lab_tests lt ON la.test_id = lt.id JOIN lab_schedules ls ON la.schedule_id = ls.id JOIN hospital_branches hb ON ls.branch_id = hb.id JOIN hospitals h ON hb.hospital_id = h.id";
$where_confirmed = ["la.status = 'Confirmed'"];
$where_ready = ["la.status = 'Report_Ready'"];
if ($filter_hospital_id) { $where_confirmed[] = "h.id = $filter_hospital_id"; $where_ready[] = "h.id = $filter_hospital_id"; }
if ($filter_date) { $where_confirmed[] = "la.appointment_date = '$filter_date'"; $where_ready[] = "la.appointment_date = '$filter_date'"; }
if ($search_query) { $where_confirmed[] = "la.serial_number = '$search_query'"; $where_ready[] = "la.serial_number = '$search_query'"; }
$sql_confirmed = $base_sql . " WHERE " . implode(' AND ', $where_confirmed) . " ORDER BY la.appointment_date, la.serial_number ASC";
$confirmed_appointments = $conn->query($sql_confirmed);
$sql_ready = $base_sql . " WHERE " . implode(' AND ', $where_ready) . " ORDER BY la.updated_at DESC LIMIT 20";
$ready_appointments = $conn->query($sql_ready);

$hospitals = $conn->query("SELECT id, name FROM hospitals WHERE status='Active' ORDER BY name ASC");
?>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>ল্যাব টেকনিশিয়ান ড্যাশবোর্ড</h1>

        <!-- Current Assignment Info Box -->
        <div class="assignment-info-box">
            <div class="assignment-icon">🏥</div>
            <div>
                <h4>আপনার বর্তমান কর্মস্থল</h4>
                <?php if ($current_assignment): ?>
                    <p><strong><?= htmlspecialchars($current_assignment['hospital_name']) ?></strong> - <?= htmlspecialchars($current_assignment['branch_name']) ?></p>
                <?php else: ?>
                    <p>আপনি বর্তমানে কোনো শাখায় সক্রিয়ভাবে নিযুক্ত নন।</p>
                <?php endif; ?>
            </div>
        </div>

        <p style="margin-top: 30px;">কনফার্ম হওয়া অ্যাপয়েন্টমেন্ট খুঁজুন এবং রোগীদের রিপোর্ট আপলোড করুন।</p>
        
        <!-- Filter Bar -->
        <div class="filter-container">
            <form action="dashboard.php" method="GET" class="filter-form">
                <div class="filter-item"><input type="number" name="search" placeholder="সিরিয়াল নম্বর..." value="<?= htmlspecialchars($search_query) ?>"></div>
                <div class="filter-item"><select name="hospital_id"><option value="">সকল হাসপাতাল</option><?php if($hospitals) { $hospitals->data_seek(0); while($h = $hospitals->fetch_assoc()): ?><option value="<?= $h['id'] ?>" <?= ($filter_hospital_id == $h['id']) ? 'selected' : '' ?>><?= htmlspecialchars($h['name']) ?></option><?php endwhile; } ?></select></div>
                <div class="filter-item"><input type="date" name="appointment_date" value="<?= htmlspecialchars($filter_date) ?>"></div>
                <div class="filter-item"><button type="submit" class="btn btn-filter">🔍 খুঁজুন</button></div>
            </form>
        </div>

        <!-- Table 1: Appointments to Upload Reports For -->
        <div class="table-container">
            <h3>রিপোর্ট আপলোড করুন (কনফার্মড)</h3>
            <table class="data-table">
                <thead><tr><th>রোগীর নাম</th><th>হাসপাতাল</th><th>টেস্ট</th><th>তারিখ ও সিরিয়াল</th><th>রিপোর্ট ফাইল</th><th>অ্যাকশন</th></tr></thead>
                <tbody>
                    <?php if($confirmed_appointments && $confirmed_appointments->num_rows > 0): ?>
                        <?php while($app = $confirmed_appointments->fetch_assoc()): ?>
                        <tr>
                            <td data-label="রোগী"><?= htmlspecialchars($app['patient_name']) ?></td><td data-label="হাসপাতাল"><?= htmlspecialchars($app['hospital_name']) ?></td><td data-label="টেস্ট"><?= htmlspecialchars($app['test_name']) ?></td>
                            <td data-label="সিরিয়াল"><?= date("d M, Y", strtotime($app['appointment_date'])) ?> (S: <?= $app['serial_number'] ?>)</td>
                            <td data-label="ফাইল">
                                <form action="dashboard.php" method="POST" enctype="multipart/form-data" class="upload-inline-form">
                                    <input type="hidden" name="appointment_id" value="<?= $app['id'] ?>"><input type="file" name="report_file" required>
                            </td>
                            <td data-label="অ্যাকশন"><button type="submit" class="btn-action btn-upload">আপলোড</button></form></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6">রিপোর্ট আপলোড করার জন্য কোনো কনফার্মড অ্যাপয়েন্টমেন্ট নেই।</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Table 2: Recently Uploaded Reports -->
        <div class="table-container" style="margin-top:40px">
            <h3>সাম্প্রতিক আপলোডকৃত রিপোর্ট</h3>
            <table class="data-table">
                <thead><tr><th>রোগীর নাম</th><th>হাসপাতাল</th><th>টেস্ট</th><th>তারিখ ও সিরিয়াল</th><th>অ্যাকশন</th></tr></thead>
                <tbody>
                    <?php if($ready_appointments && $ready_appointments->num_rows > 0): ?>
                        <?php while($app = $ready_appointments->fetch_assoc()): ?>
                        <tr>
                            <td data-label="রোগী"><?= htmlspecialchars($app['patient_name']) ?></td><td data-label="হাসপাতাল"><?= htmlspecialchars($app['hospital_name']) ?></td><td data-label="টেস্ট"><?= htmlspecialchars($app['test_name']) ?></td><td data-label="সিরিয়াল"><?= date("d M, Y", strtotime($app['appointment_date'])) ?> (S: <?= $app['serial_number'] ?>)</td>
                            <td data-label="অ্যাকশন"><a href="../<?= htmlspecialchars($app['report_file_path']) ?>" target="_blank" class="btn-action btn-view">রিপোর্ট দেখুন</a></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5">সম্প্রতি কোনো রিপোর্ট আপলোড করা হয়নি।</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php include_once('includes/footer.php'); ?>
