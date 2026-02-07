<?php 
// Handle Report Upload BEFORE including header (to allow redirects)
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include_once('../includes/db_config.php');

// Get technician_id early for upload handling
$technician_id = null;
if (isset($_SESSION['admin_user_id'])) {
    $stmt = $conn->prepare("SELECT id FROM lab_technicians WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['admin_user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($tech_profile = $result->fetch_assoc()) {
        $technician_id = $tech_profile['id'];
    }
    $stmt->close();
}

$redirect_url = null;
if (isset($_FILES['report_file']) && isset($_POST['appointment_id']) && $technician_id) {
    $appointment_id = (int)$_POST['appointment_id'];
    $upload_dir = '../uploads/lab_reports/';
    if (!is_dir($upload_dir)) { mkdir($upload_dir, 0755, true); }
    $file = $_FILES['report_file'];
    $allowed_types = ['application/pdf', 'image/jpeg', 'image/png'];
    $error = '';
    $success = '';
    
    if (in_array($file['type'], $allowed_types) && $file['size'] <= 5 * 1024 * 1024) {
        $app_info_stmt = $conn->prepare("SELECT user_id, reference_id FROM bookings WHERE id = ?");
        $app_info_stmt->bind_param("i", $appointment_id);
        $app_info_stmt->execute();
        $app_info = $app_info_stmt->get_result()->fetch_assoc();
        $patient_id = $app_info['user_id'];
        $test_id = $app_info['reference_id'];
        $app_info_stmt->close();
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $new_filename = "report_{$patient_id}_{$test_id}_" . time() . "." . $file_ext;
        $db_path = 'uploads/lab_reports/' . $new_filename;
        $move_path = '../' . $db_path;
        if (move_uploaded_file($file['tmp_name'], $move_path)) {
            $stmt = $conn->prepare("UPDATE bookings SET report_file_path = ?, status = 'Report_Ready' WHERE id = ?");
            $stmt->bind_param("si", $db_path, $appointment_id);
            if ($stmt->execute()) {
                $test_name_stmt = $conn->prepare("SELECT test_name FROM lab_tests WHERE id = ?");
                $test_name_stmt->bind_param("i", $test_id);
                $test_name_stmt->execute();
                $test_name = $test_name_stmt->get_result()->fetch_assoc()['test_name'];
                $test_name_stmt->close();
                $message = "আপনার '{$test_name}' টেস্টের রিপোর্ট তৈরি হয়েছে।";
                $stmt_notify = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                $stmt_notify->bind_param("is", $patient_id, $message);
                $stmt_notify->execute();
                $success = "রিপোর্ট সফলভাবে আপলোড করা হয়েছে।";
            }
        }
    } else { $error = "অবৈধ ফাইল। শুধুমাত্র PDF, JPG, PNG (সর্বোচ্চ 5MB) আপলোড করা যাবে।"; }
    header("Location: dashboard.php?success=" . urlencode($success) . "&error=" . urlencode($error));
    exit();
}

include_once('includes/header.php');

// Security check: Show full dashboard only if the technician is verified
if ($_SESSION['technician_status'] !== 'Verified') {
    echo "<div class='admin-main-content'><section class='admin-content'><div class='notice-box'><h3>আপনার প্রোফাইল ভেরিফাই করা হয়নি।</h3><p>সিস্টেম অ্যাডমিনের অ্যাপ্রুভালের জন্য অপেক্ষা করুন।</p></div></section></div>";
    include_once('includes/footer.php'); 
    exit();
}

$technician_id = $_SESSION['technician_id'];
$error = isset($_GET['error']) ? $_GET['error'] : ''; 
$success = isset($_GET['success']) ? $_GET['success'] : '';

// Fetch Current Assignment Info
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

// Fetch Appointments with Filters
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_hospital_id = isset($_GET['hospital_id']) ? (int)$_GET['hospital_id'] : '';
$filter_date = isset($_GET['appointment_date']) ? $_GET['appointment_date'] : '';

function buildAppointmentQuery($status, $order_by, $search_query = '', $filter_hospital_id = 0, $filter_date = '') {
    global $conn;
    $base_sql = "SELECT la.id, la.appointment_date, la.serial_number, la.status, la.report_file_path, u.full_name as patient_name, lt.test_name, h.name as hospital_name FROM bookings la JOIN users u ON la.user_id = u.id JOIN lab_tests lt ON la.reference_id = lt.id JOIN lab_schedules ls ON la.doctor_schedule_id = ls.id JOIN hospital_branches hb ON ls.branch_id = hb.id JOIN hospitals h ON hb.hospital_id = h.id WHERE la.booking_type = 'lab_test' AND la.status = ?";
    $params = [$status];
    $types = "s";
    if ($filter_hospital_id > 0) {
        $base_sql .= " AND h.id = ?";
        $params[] = $filter_hospital_id;
        $types .= "i";
    }
    if (!empty($filter_date)) {
        $base_sql .= " AND la.appointment_date = ?";
        $params[] = $filter_date;
        $types .= "s";
    }
    if (!empty($search_query)) {
        $base_sql .= " AND la.serial_number = ?";
        $params[] = $search_query;
        $types .= "s";
    }
    $base_sql .= $order_by;
    $stmt = $conn->prepare($base_sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    return $stmt->get_result();
}

$confirmed_appointments = buildAppointmentQuery('Confirmed', " ORDER BY la.appointment_date, la.serial_number ASC", $search_query, $filter_hospital_id, $filter_date);
$ready_appointments = buildAppointmentQuery('Report_Ready', " ORDER BY la.updated_at DESC LIMIT 20", $search_query, $filter_hospital_id, $filter_date);

$hospitals_stmt = $conn->prepare("SELECT id, name FROM hospitals WHERE status='Active' ORDER BY name ASC");
$hospitals_stmt->execute();
$hospitals = $hospitals_stmt->get_result();
?>

<style>
    .lab-tech-dashboard { padding: 0; }
    .page-header {
        background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        border-radius: 16px;
        padding: 35px;
        margin-bottom: 30px;
        color: white;
        box-shadow: 0 10px 30px rgba(17, 153, 142, 0.3);
    }
    .page-header h1 { font-size: 28px; margin: 0 0 10px 0; display: flex; align-items: center; gap: 15px; }
    .page-header p { margin: 0; opacity: 0.95; font-size: 16px; }
    
    .assignment-card {
        background: white;
        border-radius: 16px;
        padding: 30px;
        margin-bottom: 30px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
        display: flex;
        align-items: center;
        gap: 25px;
    }
    .assignment-icon {
        width: 70px; height: 70px;
        background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        border-radius: 16px;
        display: flex; align-items: center; justify-content: center;
        font-size: 32px; flex-shrink: 0;
    }
    .assignment-details h2 { margin: 0 0 5px 0; color: #2c3e50; font-size: 22px; }
    
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 25px;
        margin-bottom: 35px;
    }
    .stat-card {
        background: white;
        border-radius: 16px;
        padding: 28px;
        text-align: center;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        transition: all 0.3s ease;
    }
    .stat-card:hover { transform: translateY(-5px); box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1); }
    .stat-card .icon {
        width: 60px; height: 60px; border-radius: 14px;
        display: flex; align-items: center; justify-content: center;
        font-size: 26px; margin: 0 auto 18px;
    }
    .stat-card.pending .icon { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white; }
    .stat-card.ready .icon { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; }
    .stat-card h3 { font-size: 36px; margin: 0; color: #2c3e50; font-weight: 700; }
    
    .content-card { background: white; border-radius: 16px; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06); margin-bottom: 30px; overflow: hidden; }
    .card-header { padding: 25px 30px; background: #f8f9fa; border-bottom: 1px solid #eee; }
    .card-body { padding: 30px; }
    
    .filter-bar { background: #f8f9fa; border-radius: 12px; padding: 25px; margin-bottom: 30px; border: 1px solid #eee; }
    .filter-form { 
        display: grid; 
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); 
        gap: 20px; 
        align-items: end; 
    }
    .filter-group { position: relative; }
    .filter-group label { display: block; margin-bottom: 8px; font-weight: 500; color: #555; }
    .filter-group input, .filter-group select {
        width: 100%; padding: 12px; border: 2px solid #e0e0e0; border-radius: 10px; font-size: 14px; transition: all 0.3s;
        box-sizing: border-box;
    }
    .filter-group input:focus, .filter-group select:focus { outline: none; border-color: #11998e; box-shadow: 0 0 0 3px rgba(17, 153, 142, 0.1); }
    .filter-btn {
        width: 100%;
        padding: 12px 20px; background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        color: white; border: none; border-radius: 10px; font-weight: 600; cursor: pointer;
        transition: transform 0.3s, box-shadow 0.3s;
        height: 48px; display: inline-flex; align-items: center; justify-content: center;
    }
    .filter-btn:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(17, 153, 142, 0.3); }
    .filter-btn i { margin-right: 8px; }
    .filter-btn-group { display: flex; flex-direction: column; }

    .table-responsive { overflow-x: auto; -webkit-overflow-scrolling: touch; }
    .appointment-table { width: 100%; border-collapse: collapse; min-width: 800px; }
    .appointment-table th { background: #f8f9fa; padding: 18px 20px; text-align: left; border-bottom: 2px solid #eee; }
    .appointment-table td { padding: 20px; border-bottom: 1px solid #f0f0f0; }

    .btn-upload, .btn-view {
        padding: 10px 20px; color: white; border-radius: 8px; font-weight: 600; text-decoration: none; display: inline-block;
    }
    .btn-upload { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); border: none; }
    .btn-view { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
    
    .empty-state { text-align: center; padding: 40px 20px; color: #7f8c8d; }
    .empty-state i { font-size: 50px; color: #ddd; margin-bottom: 15px; display: block; }

    @media (max-width: 992px) {
        .stats-grid { grid-template-columns: 1fr 1fr; }
        .filter-form { gap: 15px; }
        .filter-group { min-width: 150px; }
        .filter-btn { height: 45px; }
    }

    @media (max-width: 768px) {
        .page-header { padding: 25px; text-align: center; }
        .page-header h1 { justify-content: center; flex-direction: column; text-align: center; }
        .assignment-card { flex-direction: column; text-align: center; padding: 20px; }
        .stats-grid { grid-template-columns: 1fr; }
        .filter-bar { padding: 20px; }
        .filter-form { flex-direction: column; }
        .filter-group { width: 100%; min-width: 100%; }
        .filter-btn-group { width: 100%; display: flex; }
        .filter-btn { width: 100%; height: 48px; font-size: 15px; }
        .card-body { padding: 15px; }
        .upload-form { flex-direction: column; gap: 10px; }
        .upload-form input[type="file"] { width: 100%; }
        .upload-form button { width: 100%; }
    }
</style>
        
        <!-- Page Header -->
        <div class="page-header">
            <h1><i class="fas fa-flask"></i> ল্যাব টেকনিশিয়ান ড্যাশবোর্ড</h1>
            <p>কনফার্ম হওয়া অ্যাপয়েন্টমেন্ট খুঁজুন এবং রোগীদের রিপোর্ট আপলোড করুন।</p>
        </div>
        
        <!-- Current Assignment -->
        <div class="assignment-card">
            <div class="assignment-icon">🏥</div>
            <div class="assignment-details">
                <h4>আপনার বর্তমান কর্মস্থল</h4>
                <?php if ($current_assignment): ?>
                    <h2><?= htmlspecialchars($current_assignment['hospital_name']) ?></h2>
                    <p><?= htmlspecialchars($current_assignment['branch_name']) ?></p>
                <?php else: ?>
                    <h2>কোনো হাসপাতালে নিযুক্ত নন</h2>
                    <p>আপনি বর্তমানে কোনো শাখায় সক্রিয়ভাবে নিযুক্ত নন।</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Stats -->
        <?php 
        $pending_count = $confirmed_appointments ? $confirmed_appointments->num_rows : 0;
        $ready_count = $ready_appointments ? $ready_appointments->num_rows : 0;
        ?>
        <div class="stats-grid">
            <div class="stat-card pending">
                <div class="icon"><i class="fas fa-clock"></i></div>
                <h3><?= $pending_count ?></h3>
                <p>রিপোর্ট অপেক্ষায়</p>
            </div>
            <div class="stat-card ready">
                <div class="icon"><i class="fas fa-check-circle"></i></div>
                <h3><?= $ready_count ?></h3>
                <p>রিপোর্ট সম্পন্ন</p>
            </div>
        </div>
        
        <!-- Filter Bar -->
        <div class="filter-bar">
            <form action="dashboard.php" method="GET" class="filter-form">
                <div class="filter-group">
                    <label>সিরিয়াল নম্বর</label>
                    <input type="number" name="search" placeholder="সিরিয়াল নম্বর লিখুন..." value="<?= htmlspecialchars($search_query) ?>">
                </div>
                <div class="filter-group">
                    <label>হাসপাতাল</label>
                    <select name="hospital_id">
                        <option value="">সকল হাসপাতাল</option>
                        <?php if($hospitals) { $hospitals->data_seek(0); while($h = $hospitals->fetch_assoc()): ?>
                            <option value="<?= $h['id'] ?>" <?= ($filter_hospital_id == $h['id']) ? 'selected' : '' ?>><?= htmlspecialchars($h['name']) ?></option>
                        <?php endwhile; } ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>তারিখ</label>
                    <input type="date" name="appointment_date" value="<?= htmlspecialchars($filter_date) ?>">
                </div>
                <div class="filter-group filter-btn-group">
                    <label>&nbsp;</label>
                    <button type="submit" class="filter-btn"><i class="fas fa-search"></i> খুঁজুন</button>
                </div>
            </form>
        </div>
        
        <!-- Appointments to Upload -->
        <div class="content-card">
            <div class="card-header">
                <h3><i class="fas fa-cloud-upload-alt"></i> রিপোর্ট আপলোড করুন</h3>
            </div>
            <div class="card-body">
                <?php if($confirmed_appointments && $confirmed_appointments->num_rows > 0): ?>
                    <div class="table-responsive">
                    <table class="appointment-table">
                        <thead>
                            <tr>
                                <th>রোগী</th>
                                <th>হাসপাতাল</th>
                                <th>টেস্ট</th>
                                <th>তারিখ ও সিরিয়াল</th>
                                <th>ফাইল</th>
                                <th>অ্যাকশন</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $confirmed_appointments->data_seek(0);
                            while($app = $confirmed_appointments->fetch_assoc()): 
                            ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($app['patient_name']) ?></strong></td>
                                <td><?= htmlspecialchars($app['hospital_name']) ?></td>
                                <td><?= htmlspecialchars($app['test_name']) ?></td>
                                <td><?= date("d M, Y", strtotime($app['appointment_date'])) ?> <br><small>(সিরিয়াল: <?= $app['serial_number'] ?>)</small></td>
                                <td>
                                    <form action="dashboard.php" method="POST" enctype="multipart/form-data" class="upload-form">
                                        <input type="hidden" name="appointment_id" value="<?= $app['id'] ?>">
                                        <input type="file" name="report_file" required>
                                </td>
                                <td><button type="submit" class="btn-upload"><i class="fas fa-upload"></i> আপলোড</button></form></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-clipboard-check"></i>
                        <h4>কোনো অপেক্ষমাণ অ্যাপয়েন্টমেন্ট নেই</h4>
                        <p>রিপোর্ট আপলোড করার জন্য কোনো কনফার্মড অ্যাপয়েন্টমেন্ট নেই।</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Recently Uploaded -->
        <div class="content-card">
            <div class="card-header">
                <h3><i class="fas fa-history"></i> সাম্প্রতিক আপলোডকৃত রিপোর্ট</h3>
            </div>
            <div class="card-body">
                <?php if($ready_appointments && $ready_appointments->num_rows > 0): ?>
                    <div class="table-responsive">
                    <table class="appointment-table">
                        <thead>
                            <tr>
                                <th>রোগী</th>
                                <th>হাসপাতাল</th>
                                <th>টেস্ট</th>
                                <th>তারিখ ও সিরিয়াল</th>
                                <th>অ্যাকশন</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($app = $ready_appointments->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($app['patient_name']) ?></strong></td>
                                <td><?= htmlspecialchars($app['hospital_name']) ?></td>
                                <td><?= htmlspecialchars($app['test_name']) ?></td>
                                <td><?= date("d M, Y", strtotime($app['appointment_date'])) ?> <br><small>(সিরিয়াল: <?= $app['serial_number'] ?>)</small></td>
                                <td><a href="../<?= htmlspecialchars($app['report_file_path']) ?>" target="_blank" class="btn-view"><i class="fas fa-eye"></i> দেখুন</a></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-file-medical-alt"></i>
                        <h4>কোনো রিপোর্ট নেই</h4>
                        <p>সম্প্রতি কোনো রিপোর্ট আপলোড করা হয়নি।</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
    </div><!-- .dashboard-content-wrapper -->
</div><!-- .lab-tech-dashboard -->

<?php include_once('includes/footer.php'); ?>
