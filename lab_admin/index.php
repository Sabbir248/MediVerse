<?php
session_start();
include_once('../includes/db_config.php');

// Check lab admin access
$user_id = null;
$branch_id = null;

if (isset($_SESSION['admin_user_id']) && $_SESSION['admin_user_role'] === 'LabAdmin') {
    $user_id = $_SESSION['admin_user_id'];
    $branch_id = $_SESSION['admin_branch_id'] ?? null;
} elseif (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT role, branch_id FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user['role'] !== 'LabAdmin') {
        header('Location: ../index.php');
        exit;
    }
    $branch_id = $user['branch_id'];
} else {
    header('Location: ../admin/index.php');
    exit;
}

// Get branch info
if ($branch_id) {
    $branch_stmt = $conn->prepare("
        SELECT hb.*, h.name as hospital_name 
        FROM hospital_branches hb 
        JOIN hospitals h ON hb.hospital_id = h.id 
        WHERE hb.id = ?
    ");
    $branch_stmt->bind_param("i", $branch_id);
    $branch_stmt->execute();
    $branch = $branch_stmt->get_result()->fetch_assoc();
} else {
    echo "Access Denied: No branch assigned.";
    exit;
}

// Dashboard statistics
$today = date('Y-m-d');

// Today's bookings
$stmt = $conn->prepare("
    SELECT COUNT(*) as count 
    FROM bookings b
    JOIN lab_schedules ls ON b.doctor_schedule_id = ls.id
    WHERE ls.branch_id = ? AND b.booking_type = 'lab_test' AND DATE(b.appointment_date) = ?
");
$stmt->bind_param("is", $branch_id, $today);
$stmt->execute();
$today_bookings = $stmt->get_result()->fetch_assoc()['count'];

// Pending tests
$stmt = $conn->prepare("
    SELECT COUNT(*) as count 
    FROM bookings b
    JOIN lab_schedules ls ON b.doctor_schedule_id = ls.id
    WHERE ls.branch_id = ? AND b.booking_type = 'lab_test' AND b.status = 'Pending'
");
$stmt->bind_param("i", $branch_id);
$stmt->execute();
$pending_tests = $stmt->get_result()->fetch_assoc()['count'];

// In Progress tests
$stmt = $conn->prepare("
    SELECT COUNT(*) as count 
    FROM bookings b
    JOIN lab_schedules ls ON b.doctor_schedule_id = ls.id
    WHERE ls.branch_id = ? AND b.booking_type = 'lab_test' AND b.status = 'In Progress'
");
$stmt->bind_param("i", $branch_id);
$stmt->execute();
$in_progress = $stmt->get_result()->fetch_assoc()['count'];

// Completed today
$stmt = $conn->prepare("
    SELECT COUNT(*) as count 
    FROM bookings b
    JOIN lab_schedules ls ON b.doctor_schedule_id = ls.id
    WHERE ls.branch_id = ? AND b.booking_type = 'lab_test' AND b.status = 'Completed' AND DATE(b.updated_at) = ?
");
$stmt->bind_param("is", $branch_id, $today);
$stmt->execute();
$completed_today = $stmt->get_result()->fetch_assoc()['count'];

// Monthly revenue
$month_start = date('Y-m-01');
$stmt = $conn->prepare("
    SELECT COALESCE(SUM(lt.price), 0) as revenue 
    FROM bookings b
    JOIN lab_schedules ls ON b.doctor_schedule_id = ls.id
    JOIN lab_tests lt ON b.reference_id = lt.id
    WHERE ls.branch_id = ? AND b.booking_type = 'lab_test' AND b.status = 'Completed' AND DATE(b.appointment_date) >= ?
");
$stmt->bind_param("is", $branch_id, $month_start);
$stmt->execute();
$monthly_revenue = $stmt->get_result()->fetch_assoc()['revenue'];

// Recent bookings
$stmt = $conn->prepare("
    SELECT b.*, lt.test_name as test_name, lt.price, u.full_name as patient_name, u.phone
    FROM bookings b
    JOIN lab_schedules ls ON b.doctor_schedule_id = ls.id
    JOIN lab_tests lt ON b.reference_id = lt.id
    JOIN users u ON b.user_id = u.id
    WHERE ls.branch_id = ? AND b.booking_type = 'lab_test'
    ORDER BY b.created_at DESC
    LIMIT 10
");
$stmt->bind_param("i", $branch_id);
$stmt->execute();
$recent_bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Top tests this month
$stmt = $conn->prepare("
    SELECT lt.test_name, COUNT(*) as count, SUM(lt.price) as revenue
    FROM bookings b
    JOIN lab_schedules ls ON b.doctor_schedule_id = ls.id
    JOIN lab_tests lt ON b.reference_id = lt.id
    WHERE ls.branch_id = ? AND b.booking_type = 'lab_test' AND DATE(b.appointment_date) >= ?
    GROUP BY lt.id
    ORDER BY count DESC
    LIMIT 5
");
$stmt->bind_param("is", $branch_id, $month_start);
$stmt->execute();
$top_tests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ল্যাব অ্যাডমিন ড্যাশবোর্ড - MediVerse</title>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../admin/admin_style.css">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #1a5f4a 0%, #2d8a6e 100%);
            --pink-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Noto Sans Bengali', sans-serif; }
        
        .dashboard-page { padding: 0; }
        
        .page-header {
            background: var(--primary-gradient);
            border-radius: 16px;
            padding: 35px;
            margin-bottom: 30px;
            color: white;
            box-shadow: 0 10px 30px rgba(26, 95, 74, 0.3);
        }
        
        .page-header h1 {
            font-size: 28px;
            margin: 0 0 10px 0;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .page-header p { margin: 0; opacity: 0.95; font-size: 16px; }
        
        .branch-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255,255,255,0.2);
            padding: 8px 16px;
            border-radius: 8px;
            margin-top: 15px;
            font-size: 14px;
        }
        
        /* Stats Grid */
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px; }
        
        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
            display: flex;
            align-items: center;
            gap: 20px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
        }
        
        .stat-card.blue::before { background: linear-gradient(180deg, #1976d2, #42a5f5); }
        .stat-card.orange::before { background: linear-gradient(180deg, #f57c00, #ff9800); }
        .stat-card.purple::before { background: linear-gradient(180deg, #9c27b0, #ba68c8); }
        .stat-card.green::before { background: linear-gradient(180deg, #388e3c, #66bb6a); }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.12);
        }
        
        .stat-icon {
            width: 70px;
            height: 70px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            position: relative;
            z-index: 1;
        }
        
        .stat-card.blue .stat-icon { background: linear-gradient(135deg, #e3f2fd, #bbdefb); color: #1976d2; }
        .stat-card.orange .stat-icon { background: linear-gradient(135deg, #fff3e0, #ffe0b2); color: #f57c00; }
        .stat-card.purple .stat-icon { background: linear-gradient(135deg, #f3e5f5, #e1bee7); color: #9c27b0; }
        .stat-card.green .stat-icon { background: linear-gradient(135deg, #e8f5e9, #c8e6c9); color: #388e3c; }
        
        .stat-info { position: relative; z-index: 1; }
        .stat-info h3 { font-size: 32px; color: #2c3e50; margin-bottom: 5px; font-weight: 700; }
        .stat-info p { color: #7f8c8d; font-size: 13px; font-weight: 500; }
        
        /* Content Card */
        .content-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
            margin-bottom: 30px;
            overflow: hidden;
        }
        
        .card-header {
            padding: 25px 30px;
            background: linear-gradient(135deg, #f8f9fa, #fff);
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-header h3 {
            margin: 0;
            font-size: 20px;
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .card-header h3 i { color: #1a5f4a; }
        .card-header a { color: #1a5f4a; text-decoration: none; font-size: 14px; font-weight: 500; }
        
        .card-body { padding: 0; }
        
        /* Table */
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table thead th {
            background: #f8f9fa;
            padding: 16px 25px;
            text-align: left;
            font-weight: 600;
            color: #2c3e50;
            font-size: 13px;
            text-transform: uppercase;
        }
        .data-table tbody td {
            padding: 16px 25px;
            border-bottom: 1px solid #eee;
            color: #2c3e50;
            font-size: 14px;
        }
        .data-table tbody tr:hover { background: #fafafa; }
        
        .patient-cell strong { display: block; color: #2c3e50; margin-bottom: 4px; }
        .patient-cell span { font-size: 13px; color: #999; }
        
        /* Status Badges */
        .status { display: inline-block; padding: 6px 14px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .status-pending { background: #fff3e0; color: #e65100; }
        .status-confirmed { background: #e3f2fd; color: #1565c0; }
        .status-progress { background: #f3e5f5; color: #7b1fa2; }
        .status-completed { background: #e8f5e9; color: #2e7d32; }
        .status-cancelled { background: #ffebee; color: #c62828; }
        
        /* Test List */
        .test-list { padding: 20px 30px; }
        .test-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 18px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        .test-item:last-child { border-bottom: none; padding-bottom: 0; }
        .test-item:first-child { padding-top: 0; }
        .test-name { font-weight: 600; color: #2c3e50; font-size: 15px; }
        .test-count { font-size: 13px; color: #999; }
        .test-revenue { font-weight: 700; color: #1a5f4a; font-size: 16px; }
        
        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            padding: 20px 30px;
        }
        
        .action-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 25px 20px;
            border-radius: 12px;
            text-decoration: none;
            transition: all 0.3s ease;
            gap: 12px;
        }
        
        .action-btn i { font-size: 26px; }
        .action-btn span { font-size: 14px; font-weight: 600; }
        
        .action-btn.pending { background: #fff3e0; color: #e65100; border: 2px solid #ffcc80; }
        .action-btn.technician { background: #f3e5f5; color: #7b1fa2; border: 2px solid #ce93d8; }
        .action-btn.schedule { background: #e3f2fd; color: #1565c0; border: 2px solid #90caf9; }
        .action-btn.all { background: #e8f5e9; color: #2e7d32; border: 2px solid #a5d6a7; }
        
        .action-btn:hover { transform: translateY(-3px); box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        
        /* Empty State */
        .empty-state { text-align: center; padding: 50px; color: #999; }
        .empty-state i { font-size: 48px; margin-bottom: 15px; opacity: 0.4; }
        
        /* Right Column Grid */
        .right-column { display: flex; flex-direction: column; gap: 25px; }
        
        @media (max-width: 1200px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .content-grid { grid-template-columns: 1fr; }
            .right-column { display: grid; grid-template-columns: 1fr 1fr; }
        }
        @media (max-width: 768px) {
            .stats-grid { grid-template-columns: 1fr; }
            .right-column { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <?php include_once('includes/header.php'); ?>
    
    <div class="admin-body-container">
        <?php include_once('includes/sidebar.php'); ?>
        
        <main class="admin-main-content">
            <div class="admin-content">
                <div class="dashboard-page">
                    <!-- Page Header -->
                    <div class="page-header">
                        <h1><i class="fas fa-flask"></i> ল্যাব অ্যাডমিন ড্যাশবোর্ড</h1>
                        <p>আপনার ল্যাবের সামগ্রিক পরিস্থিতি দেখুন</p>
                        <?php if ($branch): ?>
                        <div class="branch-badge">
                            <i class="fas fa-hospital"></i>
                            <?= htmlspecialchars($branch['hospital_name']) ?> - <?= htmlspecialchars($branch['branch_name']) ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Stats -->
                    <div class="stats-grid">
                        <div class="stat-card blue">
                            <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
                            <div class="stat-info">
                                <h3><?= $today_bookings ?></h3>
                                <p>আজকের বুকিং</p>
                            </div>
                        </div>
                        <div class="stat-card orange">
                            <div class="stat-icon"><i class="fas fa-clock"></i></div>
                            <div class="stat-info">
                                <h3><?= $pending_tests ?></h3>
                                <p>পেন্ডিং টেস্ট</p>
                            </div>
                        </div>
                        <div class="stat-card purple">
                            <div class="stat-icon"><i class="fas fa-flask"></i></div>
                            <div class="stat-info">
                                <h3><?= $in_progress ?></h3>
                                <p>চলমান টেস্ট</p>
                            </div>
                        </div>
                        <div class="stat-card green">
                            <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
                            <div class="stat-info">
                                <h3>৳<?= number_format($monthly_revenue) ?></h3>
                                <p>চলতি মাসের আয়</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Content Grid -->
                    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 25px;">
                        <!-- Recent Bookings -->
                        <div class="content-card">
                            <div class="card-header">
                                <h3><i class="fas fa-list"></i> সাম্প্রতিক বুকিং</h3>
                                <a href="appointments.php">সব দেখুন →</a>
                            </div>
                            <div class="card-body">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>রোগী</th>
                                            <th>টেস্ট</th>
                                            <th>তারিখ</th>
                                            <th>স্ট্যাটাস</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($recent_bookings)): ?>
                                            <tr><td colspan="4" class="empty-state">কোনো বুকিং পাওয়া যায়নি</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($recent_bookings as $booking): ?>
                                                <?php
                                                    $status_class = 'status-pending';
                                                    if($booking['status'] == 'Confirmed') $status_class = 'status-confirmed';
                                                    elseif($booking['status'] == 'In Progress') $status_class = 'status-progress';
                                                    elseif($booking['status'] == 'Completed') $status_class = 'status-completed';
                                                    elseif($booking['status'] == 'Cancelled') $status_class = 'status-cancelled';
                                                ?>
                                                <tr>
                                                    <td class="patient-cell">
                                                        <strong><?= htmlspecialchars($booking['patient_name']) ?></strong>
                                                        <span><?= htmlspecialchars($booking['phone']) ?></span>
                                                    </td>
                                                    <td><?= htmlspecialchars($booking['test_name']) ?></td>
                                                    <td><?= date('d M Y', strtotime($booking['appointment_date'])) ?></td>
                                                    <td><span class="status <?= $status_class ?>"><?= $booking['status'] ?></span></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        
                        <!-- Right Column -->
                        <div class="right-column">
                            <!-- Popular Tests -->
                            <div class="content-card">
                                <div class="card-header">
                                    <h3><i class="fas fa-chart-pie"></i> জনপ্রিয় টেস্ট</h3>
                                </div>
                                <div class="test-list">
                                    <?php if (empty($top_tests)): ?>
                                        <div class="empty-state">ডাটা নেই</div>
                                    <?php else: ?>
                                        <?php foreach ($top_tests as $index => $test): ?>
                                            <div class="test-item">
                                                <div>
                                                    <div class="test-name"><?= htmlspecialchars($test['test_name']) ?></div>
                                                    <div class="test-count"><?= $test['count'] ?> টি বুকিং</div>
                                                </div>
                                                <div class="test-revenue">৳<?= number_format($test['revenue']) ?></div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <!-- Quick Actions -->
                            <div class="content-card">
                                <div class="card-header">
                                    <h3><i class="fas fa-bolt"></i> দ্রুত অ্যাকশন</h3>
                                </div>
                                <div class="quick-actions">
                                    <a href="appointments.php?status=Pending" class="action-btn pending">
                                        <i class="fas fa-clock"></i>
                                        <span>পেন্ডিং বুকিং</span>
                                    </a>
                                    <a href="technicians.php" class="action-btn technician">
                                        <i class="fas fa-users"></i>
                                        <span>টেকনিশিয়ান</span>
                                    </a>
                                    <a href="schedules.php" class="action-btn schedule">
                                        <i class="fas fa-calendar-alt"></i>
                                        <span>শিডিউল</span>
                                    </a>
                                    <a href="appointments.php" class="action-btn all">
                                        <i class="fas fa-flask"></i>
                                        <span>সব টেস্ট</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
