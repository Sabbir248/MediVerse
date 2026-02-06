<?php
include_once('includes/header.php');

// Handle form actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $booking_id = (int)($_POST['booking_id'] ?? 0);
    
    if ($action === 'start_test' && $booking_id > 0) {
        // Change status to "In Progress"
        $stmt = $conn->prepare("UPDATE bookings SET status = 'In Progress' WHERE id = ? AND assigned_technician_id = ? AND booking_type = 'lab_test'");
        $stmt->bind_param("ii", $booking_id, $technician_id);
        $stmt->execute();
        $stmt->close();
        header("Location: index.php?success=1");
        exit();
    }
    
    if ($action === 'upload_result' && $booking_id > 0) {
        // Handle file upload
        if (isset($_FILES['result_file']) && $_FILES['result_file']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/lab_reports/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_ext = strtolower(pathinfo($_FILES['result_file']['name'], PATHINFO_EXTENSION));
            $allowed_exts = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];
            
            if (in_array($file_ext, $allowed_exts)) {
                $filename = 'report_' . $booking_id . '_' . time() . '.' . $file_ext;
                $filepath = $upload_dir . $filename;
                
                if (move_uploaded_file($_FILES['result_file']['tmp_name'], $filepath)) {
                    $relative_path = 'uploads/lab_reports/' . $filename;
                    $stmt = $conn->prepare("UPDATE bookings SET report_file_path = ?, status = 'Report_Ready' WHERE id = ? AND assigned_technician_id = ?");
                    $stmt->bind_param("sii", $relative_path, $booking_id, $technician_id);
                    $stmt->execute();
                    $stmt->close();
                    header("Location: index.php?uploaded=1");
                    exit();
                }
            }
        }
        header("Location: index.php?error=upload");
        exit();
    }
}

// Fetching same stats as original index.php but adapting to shared layout
$today = date('Y-m-d');


// Get my assigned tests - now using assigned_technician_id for direct assignment
$stmt = $conn->prepare("
    SELECT b.id, b.appointment_date as test_date, b.serial_number, b.status, b.created_at, b.updated_at,
           b.prescription_file, b.report_file_path,
           lt.test_name, lt.price,
           u.full_name as patient_name, u.phone, u.blood_group, u.date_of_birth
    FROM bookings b
    JOIN lab_tests lt ON b.reference_id = lt.id
    JOIN users u ON b.user_id = u.id
    WHERE b.assigned_technician_id = ? AND b.booking_type = 'lab_test' AND b.status IN ('Confirmed', 'In Progress', 'Report_Ready')
    ORDER BY b.appointment_date ASC, b.created_at ASC
");
$stmt->bind_param("i", $technician_id);
$stmt->execute();
$my_tests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Separate by status
$in_progress_tests = array_filter($my_tests, fn($t) => $t['status'] === 'In Progress');
$confirmed_tests = array_filter($my_tests, fn($t) => $t['status'] === 'Confirmed');
$completed_tests = array_filter($my_tests, fn($t) => $t['status'] === 'Report_Ready');


// Today's completed - using assigned_technician_id
$stmt = $conn->prepare("
    SELECT COUNT(*) as count FROM bookings b
    WHERE b.assigned_technician_id = ? AND b.booking_type = 'lab_test' AND b.status = 'Report_Ready' AND DATE(b.updated_at) = ?
");
$stmt->bind_param("is", $technician_id, $today);
$stmt->execute();
$today_completed = $stmt->get_result()->fetch_assoc()['count'];

// Total completed this month
$month_start = date('Y-m-01');
$stmt = $conn->prepare("
    SELECT COUNT(*) as count FROM bookings b
    WHERE b.assigned_technician_id = ? AND b.booking_type = 'lab_test' AND b.status = 'Report_Ready' AND DATE(b.updated_at) >= ?
");
$stmt->bind_param("is", $technician_id, $month_start);
$stmt->execute();
$month_completed = $stmt->get_result()->fetch_assoc()['count'];

// Recent completed tests - using assigned_technician_id
$stmt = $conn->prepare("
    SELECT b.id, b.updated_at as completed_at, lt.test_name as name, u.full_name as patient_name
    FROM bookings b
    JOIN lab_tests lt ON b.reference_id = lt.id
    JOIN users u ON b.user_id = u.id
    WHERE b.assigned_technician_id = ? AND b.booking_type = 'lab_test' AND b.status = 'Report_Ready'
    ORDER BY b.updated_at DESC
    LIMIT 5
");
$stmt->bind_param("i", $technician_id);
$stmt->execute();
$recent_completed = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<style>
    .tech-dashboard { padding: 0; }
    .welcome-banner {
        background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        border-radius: 16px; padding: 35px; margin-bottom: 30px; color: white;
        box-shadow: 0 10px 30px rgba(17, 153, 142, 0.3);
    }
    .welcome-banner h2 { font-size: 28px; margin-bottom: 10px; display: flex; align-items: center; gap: 15px; }
    .welcome-banner p { opacity: 0.95; font-size: 16px; }
    
    .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
    .stat-card {
        background: white; padding: 25px; border-radius: 16px; text-align: center;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05); border-bottom: 4px solid #11998e;
        transition: transform 0.3s, box-shadow 0.3s;
    }
    .stat-card:hover { transform: translateY(-5px); box-shadow: 0 8px 25px rgba(0,0,0,0.1); }
    .stat-card .icon {
        width: 60px; height: 60px; border-radius: 14px; display: flex; align-items: center; justify-content: center;
        font-size: 26px; margin: 0 auto 15px;
    }
    .stat-card.pending .icon { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white; }
    .stat-card.inprogress .icon { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; }
    .stat-card.today .icon { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); color: white; }
    .stat-card.month .icon { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
    .stat-card .number { font-size: 32px; font-weight: bold; color: #2c3e50; }
    .stat-card .label { color: #666; margin-top: 8px; font-size: 14px; }

    .main-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 25px; }
    .content-card { background: white; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); margin-bottom: 25px; overflow: hidden; }
    .card-header { padding: 20px 25px; background: linear-gradient(135deg, #f8f9fa, #fff); border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center; }
    .card-header h3 { margin: 0; font-size: 18px; color: #2c3e50; display: flex; align-items: center; gap: 10px; }
    .card-header h3 i { color: #11998e; }
    .card-body { padding: 25px; }

    .test-item { padding: 20px; border: 1px solid #eee; border-radius: 12px; margin-bottom: 15px; position: relative; transition: box-shadow 0.3s; }
    .test-item:hover { box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
    .test-item.in-progress { border-left: 5px solid #4facfe; background: linear-gradient(90deg, rgba(79, 172, 254, 0.05) 0%, transparent 100%); }
    .test-item.pending { border-left: 5px solid #f5576c; background: linear-gradient(90deg, rgba(245, 87, 108, 0.05) 0%, transparent 100%); }
    .test-item h4 { margin: 0 0 8px 0; color: #2c3e50; font-size: 16px; }
    .test-item p { margin: 0 0 5px 0; color: #555; font-size: 14px; }
    .test-item small { color: #7f8c8d; }
    
    .btn-action { padding: 10px 20px; border-radius: 8px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; cursor: pointer; border: none; transition: transform 0.3s, box-shadow 0.3s; }
    .btn-primary { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; }
    .btn-success { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); color: white; }
    .btn-action:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
    
    .recent-item { padding: 15px 0; border-bottom: 1px solid #f0f0f0; }
    .recent-item:last-child { border-bottom: none; }
    .recent-item strong { display: block; color: #2c3e50; margin-bottom: 5px; }
    .recent-item p { margin: 0; font-size: 13px; color: #7f8c8d; }
    
    .empty-state { text-align: center; padding: 40px 20px; color: #7f8c8d; }
    .empty-state i { font-size: 50px; color: #ddd; margin-bottom: 15px; display: block; }
    
    /* Admin Layout Responsive Fixes */
    @media (max-width: 992px) {
        .admin-main-content, .admin-sidebar { width: 100% !important; max-width: 100% !important; flex: none !important; }
        .admin-body-container { flex-direction: column; }
        .admin-sidebar { min-height: auto; max-height: none; }
        .admin-content { margin-left: 0; padding: 20px; min-height: calc(100vh - 70px); }
    }
    
    @media (max-width: 1024px) { .main-grid { grid-template-columns: 1fr; } }
    
    @media (max-width: 768px) {
        .welcome-banner { padding: 25px; text-align: center; }
        .welcome-banner h2 { justify-content: center; flex-direction: column; font-size: 24px; }
        .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 15px; }
        .stat-card { padding: 20px; }
        .stat-card .number { font-size: 28px; }
        .stat-card .icon { width: 50px; height: 50px; font-size: 22px; }
        .card-body { padding: 15px; }
        .test-item { padding: 15px; }
        .action-btns { flex-direction: column; }
        .btn-action { width: 100%; justify-content: center; }
    }
    
    @media (max-width: 576px) {
        .admin-content { padding: 15px; }
        .welcome-banner { padding: 20px; border-radius: 12px; }
        .welcome-banner h2 { font-size: 22px; }
        .stats-grid { grid-template-columns: 1fr; }
        .stat-card { padding: 18px; }
        .stat-card .number { font-size: 26px; }
        .card-header { padding: 15px 20px; }
        .card-header h3 { font-size: 16px; }
    }
</style>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content tech-dashboard">
        
        <div class="welcome-banner">
            <h2>স্বাগতম, <?= htmlspecialchars($_SESSION['admin_user_full_name'] ?? 'Lab Technician') ?>!</h2>
            <p><i class="fas fa-flask"></i> ল্যাব টেকনিশিয়ান প্যানেল</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card pending">
                <div class="icon"><i class="fas fa-clock"></i></div>
                <div class="number"><?= count($confirmed_tests) ?></div>
                <div class="label">অ্যাসাইনড টেস্ট</div>
            </div>
            <div class="stat-card inprogress">
                <div class="icon"><i class="fas fa-spinner"></i></div>
                <div class="number"><?= count($in_progress_tests) ?></div>
                <div class="label">চলমান টেস্ট</div>
            </div>
            <div class="stat-card today">
                <div class="icon"><i class="fas fa-check-circle"></i></div>
                <div class="number"><?= $today_completed ?></div>
                <div class="label">আজ সম্পন্ন</div>
            </div>
            <div class="stat-card month">
                <div class="icon"><i class="fas fa-calendar-check"></i></div>
                <div class="number"><?= $month_completed ?></div>
                <div class="label">এই মাসে সম্পন্ন</div>
            </div>
        </div>

        <div class="main-grid">
            <div class="left-col">
                <!-- In Progress -->
                <?php if (!empty($in_progress_tests)): ?>
                <div class="content-card">
                    <div class="card-header">
                        <h3><i class="fas fa-spinner fa-spin"></i> চলমান টেস্ট</h3>
                    </div>
                    <div class="card-body">
                        <?php foreach ($in_progress_tests as $test): ?>
                            <div class="test-item in-progress">
                                <h4><?= htmlspecialchars($test['test_name']) ?></h4>
                                <p>রোগী: <strong><?= htmlspecialchars($test['patient_name']) ?></strong></p>
                                <small>শুরু: <?= date('h:i A', strtotime($test['updated_at'] ?? $test['created_at'])) ?></small>
                                <div style="margin-top: 15px;">
                                    <button class="btn-action btn-success" onclick="openUploadModal(<?= $test['id'] ?>)"><i class="fas fa-upload"></i> রেজাল্ট আপলোড</button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Assigned Tests (Ready to Start) -->
                <div class="content-card">
                    <div class="card-header">
                        <h3><i class="fas fa-clock"></i> অ্যাসাইনড টেস্ট (<?= count($confirmed_tests) ?>)</h3>
                    </div>
                    <div class="card-body">
                        <?php if (empty($confirmed_tests)): ?>
                            <div class="empty-state">
                                <i class="fas fa-clipboard-check"></i>
                                <h4>কোনো অ্যাসাইনড টেস্ট নেই</h4>
                                <p>এই মুহূর্তে আপনাকে কোনো টেস্ট অ্যাসাইন করা হয়নি।</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($confirmed_tests as $test): ?>
                                <div class="test-item pending">
                                    <h4><i class="fas fa-flask" style="color: #f5576c;"></i> <?= htmlspecialchars($test['test_name']) ?></h4>
                                    <p><i class="fas fa-user" style="color: #7f8c8d;"></i> রোগী: <strong><?= htmlspecialchars($test['patient_name']) ?></strong></p>
                                    <p><small><i class="fas fa-calendar"></i> <?= date('d M, Y', strtotime($test['test_date'])) ?></small></p>
                                    <?php if (!empty($test['prescription_file'])): ?>
                                        <p><a href="../<?= htmlspecialchars($test['prescription_file']) ?>" target="_blank" class="btn-action" style="padding: 5px 10px; font-size: 12px; background: #9b59b6;"><i class="fas fa-file-prescription"></i> প্রেসক্রিপশন</a></p>
                                    <?php endif; ?>
                                    <div style="margin-top: 15px;">
                                        <form method="POST">
                                            <input type="hidden" name="booking_id" value="<?= $test['id'] ?>">
                                            <button type="submit" name="action" value="start_test" class="btn-action btn-primary"><i class="fas fa-play"></i> টেস্ট শুরু করুন</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="right-col">
                <div class="content-card">
                    <div class="card-header">
                        <h3><i class="fas fa-history"></i> সম্প্রতি সম্পন্ন</h3>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_completed)): ?>
                            <div class="empty-state">
                                <i class="fas fa-file-medical-alt"></i>
                                <h4>কোনো রেকর্ড নেই</h4>
                                <p>সম্প্রতি কোনো টেস্ট সম্পন্ন হয়নি।</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($recent_completed as $completed): ?>
                                <div class="recent-item">
                                    <strong><i class="fas fa-check-circle" style="color: #27ae60;"></i> <?= htmlspecialchars($completed['test_name'] ?? $completed['name']) ?></strong>
                                    <p><i class="fas fa-user"></i> <?= htmlspecialchars($completed['patient_name']) ?></p>
                                    <small class="text-muted"><i class="fas fa-clock"></i> <?= date('d M, h:i A', strtotime($completed['completed_at'])) ?></small>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Simple Modal for Result Upload (Adapt as needed) -->
<div id="uploadModal" class="modal" style="display:none; position:fixed; z-index:2000; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.5);">
    <div style="background:white; margin:10% auto; padding:30px; border-radius:15px; max-width:500px;">
        <h3><i class="fas fa-upload"></i> রেজাল্ট আপলোড</h3>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="booking_id" id="upload_booking_id">
            <input type="hidden" name="action" value="upload_result">
            <div style="margin:20px 0;">
                <input type="file" name="result_file" required>
            </div>
            <textarea name="result_notes" placeholder="নোট..." style="width:100%; height:80px; margin-bottom:15px;"></textarea>
            <button type="submit" class="btn-action btn-success" style="width:100%;">আপলোড</button>
            <button type="button" onclick="closeModal()" style="width:100%; margin-top:10px; background:#666; color:white;" class="btn-action">বন্ধ করুন</button>
        </form>
    </div>
</div>

<script>
    function openUploadModal(id) { document.getElementById('upload_booking_id').value = id; document.getElementById('uploadModal').style.display='block'; }
    function closeModal() { document.getElementById('uploadModal').style.display='none'; }
</script>

<?php include_once('includes/footer.php'); ?>
