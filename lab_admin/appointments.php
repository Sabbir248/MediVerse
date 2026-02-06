<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/db_config.php';

// Security check - allow both LabAdmin and HospitalAdmin
if (!isset($_SESSION['admin_user_id']) || !in_array($_SESSION['admin_user_role'], ['LabAdmin', 'HospitalAdmin'])) {
    header('Location: ../admin/index.php');
    exit();
}

$branch_id = $_SESSION['admin_branch_id'] ?? 0;
$success = '';
$error = '';

// Get current status filter
$status_filter = $_GET['status'] ?? 'Pending';
$valid_statuses = ['Pending', 'Confirmed', 'In Progress', 'Report_Ready', 'Cancelled'];
if (!in_array($status_filter, $valid_statuses)) {
    $status_filter = 'Pending';
}

// Get technicians for this branch with their specializations
$technicians_query = $conn->prepare("
    SELECT lt.id, u.full_name, GROUP_CONCAT(ltc.category_name SEPARATOR ', ') as specializations,
           GROUP_CONCAT(ltc.id) as category_ids
    FROM lab_technicians lt
    JOIN users u ON lt.user_id = u.id
    JOIN branch_technician_assoc bta ON lt.id = bta.technician_id
    LEFT JOIN technician_specializations ts ON lt.id = ts.technician_id
    LEFT JOIN lab_test_categories ltc ON ts.category_id = ltc.id
    WHERE bta.branch_id = ? AND lt.status = 'Verified' AND bta.status = 'Active' AND lt.deleted_at IS NULL
    GROUP BY lt.id
    ORDER BY u.full_name
");
$technicians_query->bind_param("i", $branch_id);
$technicians_query->execute();
$technicians = $technicians_query->get_result()->fetch_all(MYSQLI_ASSOC);
$technicians_query->close();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $appointment_id = (int)($_POST['appointment_id'] ?? 0);
    
    if ($action === 'approve' && $appointment_id > 0) {
        $technician_id = (int)($_POST['technician_id'] ?? 0);
        
        if ($technician_id > 0) {
            $stmt = $conn->prepare("UPDATE bookings SET status = 'Confirmed', assigned_technician_id = ? WHERE id = ? AND booking_type = 'lab_test'");
            $stmt->bind_param("ii", $technician_id, $appointment_id);
            if ($stmt->execute()) {
                $success = "অ্যাপয়েন্টমেন্ট অনুমোদিত এবং টেকনিশিয়ানকে অ্যাসাইন করা হয়েছে।";
            }
            $stmt->close();
        } else {
            $error = "অনুগ্রহ করে একজন টেকনিশিয়ান নির্বাচন করুন।";
        }
    } elseif ($action === 'cancel' && $appointment_id > 0) {
        $stmt = $conn->prepare("UPDATE bookings SET status = 'Cancelled' WHERE id = ? AND booking_type = 'lab_test'");
        $stmt->bind_param("i", $appointment_id);
        if ($stmt->execute()) {
            $success = "অ্যাপয়েন্টমেন্ট বাতিল করা হয়েছে।";
        }
        $stmt->close();
    }
    
    header("Location: appointments.php?status=" . urlencode($status_filter) . "&msg=" . urlencode($success) . "&err=" . urlencode($error));
    exit();
}

// Get message from redirect
$success = $_GET['msg'] ?? '';
$error = $_GET['err'] ?? '';

// Fetch appointments based on status filter
$appointments_stmt = $conn->prepare("
    SELECT b.id, b.appointment_date, b.prescription_file, b.created_at, b.status,
           b.assigned_technician_id, b.report_file_path,
           u.full_name as patient_name, u.phone, lt.test_name, lt.category_id,
           tech_u.full_name as technician_name
    FROM bookings b 
    JOIN users u ON b.user_id = u.id 
    JOIN lab_tests lt ON b.reference_id = lt.id 
    JOIN lab_schedules ls ON b.doctor_schedule_id = ls.id
    LEFT JOIN lab_technicians tech ON b.assigned_technician_id = tech.id
    LEFT JOIN users tech_u ON tech.user_id = tech_u.id
    WHERE ls.branch_id = ? AND b.booking_type = 'lab_test' AND b.status = ? AND b.deleted_at IS NULL
    ORDER BY b.appointment_date ASC, b.created_at ASC
");
$appointments_stmt->bind_param("is", $branch_id, $status_filter);
$appointments_stmt->execute();
$appointments = $appointments_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$appointments_stmt->close();

// Get counts for tabs
$counts = [];
foreach ($valid_statuses as $s) {
    $count_stmt = $conn->prepare("
        SELECT COUNT(*) as count FROM bookings b 
        JOIN lab_schedules ls ON b.doctor_schedule_id = ls.id 
        WHERE ls.branch_id = ? AND b.booking_type = 'lab_test' AND b.status = ? AND b.deleted_at IS NULL
    ");
    $count_stmt->bind_param("is", $branch_id, $s);
    $count_stmt->execute();
    $counts[$s] = $count_stmt->get_result()->fetch_assoc()['count'];
    $count_stmt->close();
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ল্যাব অ্যাপয়েন্টমেন্ট - MediVerse</title>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../admin/admin_style.css">
    <style>
        :root { --primary: #4facfe; --success: #27ae60; --danger: #e74c3c; --warning: #f39c12; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Noto Sans Bengali', sans-serif; }
        
        .page-header {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            border-radius: 16px; padding: 30px; margin-bottom: 25px; color: white;
        }
        .page-header h1 { font-size: 26px; margin: 0; display: flex; align-items: center; gap: 12px; }
        
        .status-tabs { display: flex; gap: 10px; margin-bottom: 25px; flex-wrap: wrap; }
        .status-tab {
            padding: 12px 20px; border-radius: 10px; text-decoration: none;
            font-weight: 500; transition: all 0.3s; display: flex; align-items: center; gap: 8px;
            background: white; color: #666; border: 2px solid #e0e0e0;
        }
        .status-tab:hover { border-color: var(--primary); color: var(--primary); }
        .status-tab.active { background: var(--primary); color: white; border-color: var(--primary); }
        .status-tab .count { background: rgba(0,0,0,0.1); padding: 2px 8px; border-radius: 10px; font-size: 12px; }
        .status-tab.active .count { background: rgba(255,255,255,0.3); }
        
        .alert { padding: 15px 20px; border-radius: 10px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-danger { background: #f8d7da; color: #721c24; }
        
        .content-card { background: white; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); overflow: hidden; }
        .card-header { padding: 20px 25px; border-bottom: 1px solid #eee; }
        .card-header h3 { margin: 0; font-size: 18px; color: #333; display: flex; align-items: center; gap: 10px; }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .data-table thead {
            background: linear-gradient(135deg, #f8f9fa, #fff);
        }
        
        .data-table th {
            padding: 16px 20px;
            text-align: left;
            font-weight: 600;
            color: #2c3e50;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #eee;
        }
        
        .data-table td {
            padding: 18px 20px;
            border-bottom: 1px solid #f0f0f0;
            vertical-align: middle;
            color: #2c3e50;
            font-size: 14px;
        }
        
        .data-table tbody tr {
            transition: all 0.2s ease;
        }
        
        .data-table tbody tr:hover {
            background: linear-gradient(135deg, #fafafa, #f5f5f5);
        }
        
        .patient-info strong { display: block; color: #2c3e50; margin-bottom: 4px; font-size: 14px; }
        .patient-info span { color: #999; font-size: 13px; }
        
        .prescription-btn {
            background: linear-gradient(135deg, #9c27b0, #7b1fa2);
            color: white;
            padding: 8px 14px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            border: none;
            transition: all 0.3s ease;
        }
        .prescription-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(156, 39, 176, 0.4);
        }
        
        .action-form { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
        .action-form select { 
            padding: 10px 14px; 
            border: 2px solid #e0e0e0; 
            border-radius: 8px; 
            font-size: 13px; 
            min-width: 160px; 
            background: white; 
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .action-form select:focus { 
            outline: none; 
            border-color: #27ae60; 
            box-shadow: 0 0 0 3px rgba(39, 174, 96, 0.1);
        }
        
        .btn { 
            padding: 10px 16px; 
            border-radius: 8px; 
            border: none; 
            cursor: pointer; 
            font-size: 12px; 
            font-weight: 600; 
            display: inline-flex; 
            align-items: center; 
            gap: 6px; 
            transition: all 0.3s ease;
        }
        .btn-approve { 
            background: linear-gradient(135deg, #27ae60, #2ecc71); 
            color: white; 
        }
        .btn-cancel { 
            background: linear-gradient(135deg, #e74c3c, #c0392b); 
            color: white; 
            padding: 10px 14px;
        }
        .btn:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 4px 15px rgba(0,0,0,0.2); 
        }
        
        .no-prescription {
            color: #bbb;
            font-size: 13px;
            font-style: italic;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .action-cell {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .status-badge { padding: 6px 14px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .status-pending { background: linear-gradient(135deg, #fff3e0, #ffe0b2); color: #e65100; }
        .status-confirmed { background: linear-gradient(135deg, #e3f2fd, #bbdefb); color: #1565c0; }
        .status-in-progress { background: linear-gradient(135deg, #f3e5f5, #e1bee7); color: #7b1fa2; }
        .status-report_ready { background: linear-gradient(135deg, #e8f5e9, #c8e6c9); color: #2e7d32; }
        .status-cancelled { background: linear-gradient(135deg, #ffebee, #ffcdd2); color: #c62828; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        
        .empty-state { text-align: center; padding: 60px 20px; color: #888; }
        .empty-state i { font-size: 50px; margin-bottom: 15px; opacity: 0.4; }
        
        /* Modal */
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); z-index: 1000; align-items: center; justify-content: center; }
        .modal.active { display: flex; }
        .modal-content { background: white; border-radius: 16px; max-width: 90%; max-height: 90%; overflow: auto; }
        .modal-header { padding: 20px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center; }
        .modal-header h3 { margin: 0; }
        .modal-close { background: none; border: none; font-size: 24px; cursor: pointer; color: #666; }
        .modal-body { padding: 20px; }
        .modal-body img { max-width: 100%; height: auto; border-radius: 8px; }
        .modal-body embed { width: 100%; min-height: 500px; }
        
        @media (max-width: 992px) {
            .data-table { display: none; }
            .mobile-cards { display: block !important; }
        }
        .mobile-cards { display: none; padding: 15px; }
        .mobile-card { background: #f9f9f9; border-radius: 12px; padding: 15px; margin-bottom: 15px; }
        .mobile-card-header { display: flex; justify-content: space-between; margin-bottom: 10px; }
        .mobile-card-body { font-size: 14px; color: #666; }
        .mobile-card-body p { margin: 5px 0; display: flex; align-items: center; gap: 8px; }
        .mobile-card-actions { margin-top: 15px; padding-top: 15px; border-top: 1px solid #eee; }
    </style>
</head>
<body>
    <?php include_once('includes/header.php'); ?>
    
    <div class="admin-body-container">
        <?php include_once('includes/sidebar.php'); ?>
        
        <main class="admin-main-content">
            <div class="admin-content">
                <!-- Page Header -->
                <div class="page-header">
                    <h1><i class="fas fa-flask"></i> ল্যাব অ্যাপয়েন্টমেন্ট</h1>
                </div>
                
                <!-- Alerts -->
                <?php if ($success): ?>
                    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                
                <!-- Status Tabs -->
                <div class="status-tabs">
                    <?php 
                    $tab_icons = ['Pending' => 'clock', 'Confirmed' => 'check-circle', 'In Progress' => 'spinner', 'Report_Ready' => 'file-medical', 'Cancelled' => 'times-circle'];
                    $tab_labels = ['Pending' => 'পেন্ডিং', 'Confirmed' => 'অনুমোদিত', 'In Progress' => 'চলমান', 'Report_Ready' => 'রিপোর্ট প্রস্তুত', 'Cancelled' => 'বাতিল'];
                    foreach ($valid_statuses as $s): ?>
                        <a href="?status=<?= urlencode($s) ?>" class="status-tab <?= $s === $status_filter ? 'active' : '' ?>">
                            <i class="fas fa-<?= $tab_icons[$s] ?>"></i>
                            <?= $tab_labels[$s] ?>
                            <span class="count"><?= $counts[$s] ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
                
                <!-- Appointments Table -->
                <div class="content-card">
                    <div class="card-header">
                        <h3><i class="fas fa-list"></i> <?= $tab_labels[$status_filter] ?> অ্যাপয়েন্টমেন্ট</h3>
                    </div>
                    
                    <?php if (empty($appointments)): ?>
                        <div class="empty-state">
                            <i class="fas fa-clipboard-check"></i>
                            <h4>কোনো অ্যাপয়েন্টমেন্ট নেই</h4>
                        </div>
                    <?php else: ?>
                        <!-- Desktop Table -->
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>রোগী</th>
                                    <th>টেস্ট</th>
                                    <th>তারিখ</th>
                                    <th>প্রেসক্রিপশন</th>
                                    <?php if ($status_filter !== 'Pending'): ?><th>টেকনিশিয়ান</th><?php endif; ?>
                                    <th>অ্যাকশন</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($appointments as $app): ?>
                                <tr>
                                    <td class="patient-info">
                                        <strong><?= htmlspecialchars($app['patient_name']) ?></strong>
                                        <span><?= htmlspecialchars($app['phone']) ?></span>
                                    </td>
                                    <td><?= htmlspecialchars($app['test_name']) ?></td>
                                    <td><?= date("d M, Y", strtotime($app['appointment_date'])) ?></td>
                                    <td>
                                        <?php if ($app['prescription_file']): ?>
                                            <button class="prescription-btn" onclick="showPrescription('../<?= htmlspecialchars($app['prescription_file']) ?>')">
                                                <i class="fas fa-file-medical-alt"></i> দেখুন
                                            </button>
                                        <?php else: ?>
                                            <span class="no-prescription"><i class="fas fa-times-circle"></i> নেই</span>
                                        <?php endif; ?>
                                    </td>
                                    <?php if ($status_filter !== 'Pending'): ?>
                                        <td><?= htmlspecialchars($app['technician_name'] ?? 'অ্যাসাইন করা হয়নি') ?></td>
                                    <?php endif; ?>
                                    <td>
                                        <?php if ($status_filter === 'Pending'): ?>
                                            <div class="action-cell">
                                                <form method="POST" class="action-form">
                                                    <input type="hidden" name="action" value="approve">
                                                    <input type="hidden" name="appointment_id" value="<?= $app['id'] ?>">
                                                    <select name="technician_id" required>
                                                        <option value="">টেকনিশিয়ান</option>
                                                        <?php foreach ($technicians as $tech): ?>
                                                            <option value="<?= $tech['id'] ?>"><?= htmlspecialchars($tech['full_name']) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <button type="submit" class="btn btn-approve"><i class="fas fa-check"></i></button>
                                                </form>
                                                <form method="POST">
                                                    <input type="hidden" name="action" value="cancel">
                                                    <input type="hidden" name="appointment_id" value="<?= $app['id'] ?>">
                                                    <button type="submit" class="btn btn-cancel" onclick="return confirm('বাতিল করতে চান?');"><i class="fas fa-times"></i></button>
                                                </form>
                                            </div>
                                        <?php elseif ($status_filter === 'Report_Ready' && $app['report_file_path']): ?>
                                            <a href="../<?= htmlspecialchars($app['report_file_path']) ?>" target="_blank" class="btn btn-approve"><i class="fas fa-download"></i> রিপোর্ট</a>
                                        <?php else: ?>
                                            <span class="status-badge status-<?= strtolower(str_replace(' ', '-', $app['status'])) ?>"><?= $app['status'] ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        
                        <!-- Mobile Cards -->
                        <div class="mobile-cards">
                            <?php foreach ($appointments as $app): ?>
                            <div class="mobile-card">
                                <div class="mobile-card-header">
                                    <strong><?= htmlspecialchars($app['patient_name']) ?></strong>
                                    <span class="status-badge status-<?= strtolower(str_replace(' ', '-', $app['status'])) ?>"><?= $app['status'] ?></span>
                                </div>
                                <div class="mobile-card-body">
                                    <p><i class="fas fa-flask"></i> <?= htmlspecialchars($app['test_name']) ?></p>
                                    <p><i class="fas fa-calendar"></i> <?= date("d M, Y", strtotime($app['appointment_date'])) ?></p>
                                    <p><i class="fas fa-phone"></i> <?= htmlspecialchars($app['phone']) ?></p>
                                    <?php if ($app['prescription_file']): ?>
                                        <p><button class="prescription-btn" onclick="showPrescription('../<?= htmlspecialchars($app['prescription_file']) ?>')"><i class="fas fa-file-prescription"></i> প্রেসক্রিপশন</button></p>
                                    <?php endif; ?>
                                </div>
                                <?php if ($status_filter === 'Pending'): ?>
                                <div class="mobile-card-actions">
                                    <form method="POST" class="action-form">
                                        <input type="hidden" name="action" value="approve">
                                        <input type="hidden" name="appointment_id" value="<?= $app['id'] ?>">
                                        <select name="technician_id" required style="width: 100%; margin-bottom: 10px;">
                                            <option value="">টেকনিশিয়ান নির্বাচন</option>
                                            <?php foreach ($technicians as $tech): ?>
                                                <option value="<?= $tech['id'] ?>"><?= htmlspecialchars($tech['full_name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div style="display: flex; gap: 10px;">
                                            <button type="submit" class="btn btn-approve" style="flex:1;"><i class="fas fa-check"></i> অনুমোদন</button>
                                            <button type="button" class="btn btn-cancel" onclick="cancelAppointment(<?= $app['id'] ?>)"><i class="fas fa-times"></i></button>
                                        </div>
                                    </form>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Prescription Modal -->
    <div class="modal" id="prescriptionModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-file-prescription"></i> প্রেসক্রিপশন</h3>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-body" id="prescriptionContent"></div>
        </div>
    </div>
    
    <script>
    function showPrescription(url) {
        const modal = document.getElementById('prescriptionModal');
        const content = document.getElementById('prescriptionContent');
        const ext = url.split('.').pop().toLowerCase();
        
        if (ext === 'pdf') {
            content.innerHTML = '<embed src="' + url + '" type="application/pdf">';
        } else {
            content.innerHTML = '<img src="' + url + '" alt="প্রেসক্রিপশন">';
        }
        modal.classList.add('active');
    }
    
    function closeModal() {
        document.getElementById('prescriptionModal').classList.remove('active');
    }
    
    function cancelAppointment(id) {
        if (confirm('বাতিল করতে চান?')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = '<input type="hidden" name="action" value="cancel"><input type="hidden" name="appointment_id" value="' + id + '">';
            document.body.appendChild(form);
            form.submit();
        }
    }
    
    document.getElementById('prescriptionModal').addEventListener('click', function(e) {
        if (e.target === this) closeModal();
    });
    </script>
</body>
</html>
