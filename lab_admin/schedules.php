<?php
include_once('includes/header.php');
include_once('../includes/SoftDeleteManager.php');
include_once('../includes/ActivityLog.php');

// Security check and get branch_id from session
if (!isset($_SESSION['admin_branch_id']) || empty($_SESSION['admin_branch_id'])) {
    echo "<div class='admin-main-content'><p class='admin-content error-msg'>আপনি কোনো শাখায় নির্ধারিত নন।</p></div>";
    include_once('includes/footer.php');
    exit();
}
$branch_id = $_SESSION['admin_branch_id'];
$error = ''; 
$success = '';

// Initialize soft delete manager
$activityLog = new ActivityLog($conn);
$softDelete = new SoftDeleteManager($conn, $activityLog, $_SESSION['admin_user_id'] ?? $_SESSION['user_id']);

// Fetch available lab tests for this branch
$lab_tests = [];
$tests_stmt = $conn->prepare("
    SELECT lt.id, lt.test_name, lt.test_code, lt.price 
    FROM lab_tests lt
    INNER JOIN branch_lab_tests blt ON lt.id = blt.test_id
    WHERE blt.branch_id = ? AND blt.is_available = 1 AND lt.deleted_at IS NULL
    ORDER BY lt.test_name
");
$tests_stmt->bind_param("i", $branch_id);
$tests_stmt->execute();
$tests_result = $tests_stmt->get_result();
while ($row = $tests_result->fetch_assoc()) {
    $lab_tests[] = $row;
}

// Fetch existing schedules for this branch
$all_schedules = [];
$check_col = $conn->query("SHOW COLUMNS FROM lab_schedules LIKE 'schedule_name'");
$has_schedule_name = $check_col && $check_col->num_rows > 0;
$order_by = $has_schedule_name ? 'schedule_name, day_of_week' : 'day_of_week';
$sched_stmt = $conn->prepare("SELECT id, test_type_id, schedule_name, day_of_week, start_time, end_time, patient_capacity FROM lab_schedules WHERE branch_id = ? AND deleted_at IS NULL ORDER BY {$order_by}");
$sched_stmt->bind_param("i", $branch_id);
$sched_stmt->execute();
$sched_result = $sched_stmt->get_result();
while ($row = $sched_result->fetch_assoc()) {
    $all_schedules[$row['test_type_id'] ?? 'general'][] = $row;
}

// Handle Add/Update Schedule Form Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_schedule'])) {
    $conn->query("ALTER TABLE lab_schedules ADD COLUMN IF NOT EXISTS test_type_id INT(10) UNSIGNED DEFAULT NULL AFTER branch_id");
    $conn->query("ALTER TABLE lab_schedules ADD COLUMN IF NOT EXISTS schedule_name VARCHAR(100) DEFAULT NULL AFTER test_type_id");
    
    $test_type_id = $_POST['test_type_id'] ?? null;
    $schedule_name = $_POST['schedule_name'] ?? 'সাধারণ শিডিউল';
    $days = $_POST['days_of_week'] ?? [];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $capacity = (int)$_POST['patient_capacity'];

    if (empty($days)) {
        $error = "অনুগ্রহ করে কমপক্ষে একটি কর্মদিবস নির্বাচন করুন।";
    } elseif (empty($start_time) || empty($end_time) || $capacity <= 0) {
        $error = "অনুগ্রহ করে সকল ফিল্ড সঠিকভাবে পূরণ করুন।";
    } elseif ($start_time >= $end_time) {
        $error = "শুরুর সময় অবশ্যই শেষের সময়ের আগে হতে হবে।";
    } else {
        $conn->begin_transaction();
        try {
            if ($test_type_id === '' || $test_type_id === 'null') {
                $test_type_id = null;
            }
            
            if ($test_type_id === null) {
                $stmt_select = $conn->prepare("SELECT id FROM lab_schedules WHERE branch_id = ? AND test_type_id IS NULL AND deleted_at IS NULL");
                $stmt_select->bind_param("i", $branch_id);
            } else {
                $stmt_select = $conn->prepare("SELECT id FROM lab_schedules WHERE branch_id = ? AND test_type_id = ? AND deleted_at IS NULL");
                $stmt_select->bind_param("ii", $branch_id, $test_type_id);
            }
            $stmt_select->execute();
            $old_schedules = $stmt_select->get_result();
            while ($old_sch = $old_schedules->fetch_assoc()) {
                $softDelete->softDelete('lab_schedules', $old_sch['id']);
            }
            $stmt_select->close();
            
            $stmt = $conn->prepare("INSERT INTO lab_schedules (branch_id, test_type_id, schedule_name, day_of_week, start_time, end_time, patient_capacity) VALUES (?, ?, ?, ?, ?, ?, ?)");
            
            foreach($days as $day) {
                $stmt->bind_param("iissssi", $branch_id, $test_type_id, $schedule_name, $day, $start_time, $end_time, $capacity);
                $stmt->execute();
            }
            
            $conn->commit();
            $success = "শিডিউল সফলভাবে আপডেট করা হয়েছে।";
            
            $all_schedules = [];
            $order_by = $has_schedule_name ? 'schedule_name, day_of_week' : 'day_of_week';
            $sched_stmt = $conn->prepare("SELECT id, test_type_id, schedule_name, day_of_week, start_time, end_time, patient_capacity FROM lab_schedules WHERE branch_id = ? AND deleted_at IS NULL ORDER BY {$order_by}");
            $sched_stmt->bind_param("i", $branch_id);
            $sched_stmt->execute();
            $sched_result = $sched_stmt->get_result();
            while ($row = $sched_result->fetch_assoc()) {
                $all_schedules[$row['test_type_id'] ?? 'general'][] = $row;
            }
        } catch (Exception $e) {
            $conn->rollback();
            $error = "একটি ত্রুটি ঘটেছে: " . $e->getMessage();
        }
    }
}

// Handle Delete Schedule
if (isset($_GET['delete']) && isset($_GET['test_type'])) {
    $delete_test_type = $_GET['test_type'];
    $conn->begin_transaction();
    try {
        if ($delete_test_type === 'general' || $delete_test_type === 'null') {
            $stmt_select = $conn->prepare("SELECT id FROM lab_schedules WHERE branch_id = ? AND test_type_id IS NULL AND deleted_at IS NULL");
            $stmt_select->bind_param("i", $branch_id);
        } else {
            $stmt_select = $conn->prepare("SELECT id FROM lab_schedules WHERE branch_id = ? AND test_type_id = ? AND deleted_at IS NULL");
            $stmt_select->bind_param("ii", $branch_id, $delete_test_type);
        }
        $stmt_select->execute();
        $schedules_to_delete = $stmt_select->get_result();
        while ($sch = $schedules_to_delete->fetch_assoc()) {
            $softDelete->softDelete('lab_schedules', $sch['id']);
        }
        $stmt_select->close();
        
        $conn->commit();
        $success = "শিডিউল মুছে ফেলা হয়েছে।";
        echo "<script>window.location.href = 'schedules.php';</script>";
        exit();
    } catch (Exception $e) {
        $conn->rollback();
        $error = "ত্রুটি: " . $e->getMessage();
    }
}

function getTestName($test_id, $lab_tests) {
    if ($test_id === null) return 'সাধারণ শিডিউল';
    foreach ($lab_tests as $test) {
        if ($test['id'] == $test_id) return $test['test_name'];
    }
    return 'অজানা টেস্ট';
}

function formatDays($days) {
    $days_map = [
        'Saturday' => 'শনি', 'Sunday' => 'রবি', 'Monday' => 'সোম', 
        'Tuesday' => 'মঙ্গল', 'Wednesday' => 'বুধ', 'Thursday' => 'বৃহঃ', 'Friday' => 'শুক্র'
    ];
    $bangla_days = array_map(function($d) use ($days_map) {
        return $days_map[$d] ?? $d;
    }, $days);
    return implode(', ', $bangla_days);
}

function getScheduleName($schedule) {
    return $schedule['schedule_name'] ?? 'সাধারণ শিডিউল';
}
?>

<style>
    .schedules-page {
        padding: 0;
    }
    
    .page-header {
        background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        border-radius: 16px;
        padding: 35px;
        margin-bottom: 30px;
        color: white;
        box-shadow: 0 10px 30px rgba(245, 87, 108, 0.3);
    }
    
    .page-header h1 {
        font-size: 28px;
        margin: 0 0 10px 0;
        display: flex;
        align-items: center;
        gap: 15px;
    }
    
    .page-header p {
        margin: 0;
        opacity: 0.95;
        font-size: 16px;
    }
    
    .alert-card {
        border-radius: 12px;
        padding: 20px 25px;
        margin-bottom: 25px;
        display: flex;
        align-items: center;
        gap: 15px;
    }
    
    .alert-card.success {
        background: linear-gradient(135deg, #d4fc79 0%, #96e6a1 100%);
        border: 1px solid #27ae60;
    }
    
    .alert-card.error {
        background: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%);
        border: 1px solid #e74c3c;
    }
    
    .alert-card i {
        font-size: 24px;
        flex-shrink: 0;
    }
    
    .alert-card.success i {
        color: #27ae60;
    }
    
    .alert-card.error i {
        color: #e74c3c;
    }
    
    .alert-card p {
        margin: 0;
        color: #2c3e50;
        font-size: 15px;
    }
    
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
    }
    
    .card-header h3 {
        margin: 0;
        font-size: 20px;
        color: #2c3e50;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    
    .card-header h3 i {
        color: #f5576c;
    }
    
    .card-body {
        padding: 30px;
    }
    
    .form-section {
        background: #f8f9fa;
        border-radius: 12px;
        padding: 30px;
        margin-bottom: 30px;
    }
    
    .form-section h4 {
        margin: 0 0 25px 0;
        color: #2c3e50;
        font-size: 18px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .form-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 25px;
    }
    
    .form-group {
        margin-bottom: 0;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 10px;
        color: #2c3e50;
        font-weight: 500;
        font-size: 14px;
    }
    
    .form-group select,
    .form-group input {
        width: 100%;
        padding: 14px 18px;
        border: 2px solid #e0e0e0;
        border-radius: 10px;
        font-size: 14px;
        transition: border-color 0.3s ease;
        background: white;
    }
    
    .form-group select:focus,
    .form-group input:focus {
        outline: none;
        border-color: #f5576c;
    }
    
    .day-selector {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 10px;
    }
    
    .day-checkbox-label {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 12px 18px;
        background: white;
        border: 2px solid #e0e0e0;
        border-radius: 10px;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .day-checkbox-label:hover {
        border-color: #f5576c;
    }
    
    .day-checkbox-label input[type="checkbox"]:checked + .day-name {
        color: #f5576c;
        font-weight: 600;
    }
    
    .day-checkbox-label:has(input:checked) {
        border-color: #f5576c;
        background: #fff5f5;
    }
    
    .day-name {
        font-size: 14px;
        color: #2c3e50;
    }
    
    .submit-btn {
        width: 100%;
        padding: 16px;
        background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        color: white;
        border: none;
        border-radius: 12px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    
    .submit-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(245, 87, 108, 0.4);
    }
    
    .schedule-group {
        background: #f8f9fa;
        border-radius: 12px;
        padding: 25px;
        margin-bottom: 25px;
        border-left: 5px solid #f5576c;
    }
    
    .schedule-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        flex-wrap: wrap;
        gap: 15px;
    }
    
    .schedule-header h4 {
        margin: 0;
        color: #2c3e50;
        font-size: 18px;
    }
    
    .delete-btn {
        padding: 10px 20px;
        background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
        color: white;
        border: none;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 500;
        cursor: pointer;
        text-decoration: none;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    
    .delete-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(231, 76, 60, 0.4);
    }
    
    .schedule-table {
        width: 100%;
        border-collapse: collapse;
    }
    
    .schedule-table thead th {
        background: #fff;
        padding: 15px 20px;
        text-align: left;
        font-weight: 600;
        color: #2c3e50;
        font-size: 14px;
        border-bottom: 2px solid #e0e0e0;
    }
    
    .schedule-table tbody tr {
        background: white;
        transition: background 0.3s ease;
    }
    
    .schedule-table tbody tr:hover {
        background: #fafafa;
    }
    
    .schedule-table td {
        padding: 15px 20px;
        border-bottom: 1px solid #eee;
        color: #2c3e50;
        font-size: 14px;
    }
    
    .empty-state {
        text-align: center;
        padding: 60px 30px;
        color: #7f8c8d;
    }
    
    .empty-state i {
        font-size: 60px;
        color: #ddd;
        margin-bottom: 20px;
    }
    
    .empty-state h4 {
        margin: 0 0 10px 0;
        color: #2c3e50;
    }
    
    .empty-state p {
        margin: 0;
    }
    
    @media (max-width: 768px) {
        .page-header {
            padding: 25px;
        }
        
        .page-header h1 {
            font-size: 24px;
        }
        
        .form-grid {
            grid-template-columns: 1fr;
        }
        
        .schedule-header {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .schedule-table {
            display: block;
            overflow-x: auto;
        }
    }
</style>

<div class="schedules-page">
        
        <!-- Page Header -->
        <div class="page-header">
            <h1><i class="fas fa-calendar-alt"></i> ল্যাবরেটরি শিডিউল ম্যানেজমেন্ট</h1>
            <p>প্রতিটি ধরনের ল্যাব টেস্টের জন্য আলাদা শিডিউল সেট করুন।</p>
        </div>
        
        <!-- Alerts -->
        <?php if($error): ?>
            <div class="alert-card error">
                <i class="fas fa-exclamation-circle"></i>
                <p><?= htmlspecialchars($error) ?></p>
            </div>
        <?php endif; ?>
        
        <?php if($success): ?>
            <div class="alert-card success">
                <i class="fas fa-check-circle"></i>
                <p><?= htmlspecialchars($success) ?></p>
            </div>
        <?php endif; ?>
        
        <!-- Schedule Form -->
        <div class="content-card">
            <div class="card-header">
                <h3><i class="fas fa-plus-circle"></i> নতুন শিডিউল যোগ/আপডেট করুন</h3>
            </div>
            <div class="card-body">
                <div class="form-section">
                    <form action="schedules.php" method="POST" class="data-form">
                        <div class="form-grid">
                            <div class="form-group">
                                <label>টেস্টের ধরন নির্বাচন করুন (ঐচ্ছিক)</label>
                                <select name="test_type_id" id="test_type_id">
                                    <option value="">-- সাধারণ শিডিউল (সব টেস্টের জন্য) --</option>
                                    <?php foreach($lab_tests as $test): ?>
                                        <option value="<?= $test['id'] ?>"><?= htmlspecialchars($test['test_name']) ?> (<?= htmlspecialchars($test['test_code']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>শিডিউলের ধরন নির্বাচন করুন</label>
                                <select name="schedule_name" required>
                                    <option value="">-- শিডিউলের ধরন নির্বাচন করুন --</option>
                                    <option value="সকালের শিফট">সকালের শিফট (সাধারণত ৯টা - ৫টা)</option>
                                    <option value="বিকেলের শিফট">বিকেলের শিফট (সাধারণত ২টা - ৮টা)</option>
                                    <option value="24 ঘণ্টা খোলা">24 ঘণ্টা খোলা</option>
                                    <option value="জরুরি সেবা">জরুরি সেবা (Emergency)</option>
                                    <option value="VIP সেবা">VIP সেবা</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>কর্মদিবস(গুলো) নির্বাচন করুন</label>
                            <div class="day-selector">
                                <?php $days_map = ['Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday']; ?>
                                <?php $bangla_days = ['শনি', 'রবি', 'সোম', 'মঙ্গল', 'বুধ', 'বৃহঃ', 'শুক্র']; ?>
                                <?php foreach($days_map as $index => $day): ?>
                                    <label class="day-checkbox-label">
                                        <input type="checkbox" name="days_of_week[]" value="<?= $day ?>">
                                        <span class="day-name"><?= $bangla_days[$index] ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <div class="form-grid" style="margin-top: 25px;">
                            <div class="form-group">
                                <label>শুরুর সময়</label>
                                <input type="time" name="start_time" value="09:00" required>
                            </div>
                            <div class="form-group">
                                <label>শেষের সময়</label>
                                <input type="time" name="end_time" value="17:00" required>
                            </div>
                            <div class="form-group">
                                <label>দৈনিক ধারণক্ষমতা (রোগী)</label>
                                <input type="number" name="patient_capacity" value="20" min="1" required>
                            </div>
                        </div>
                        
                        <button type="submit" name="add_schedule" class="submit-btn"><i class="fas fa-save"></i> শিডিউল সেভ করুন</button>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Existing Schedules -->
        <div class="content-card">
            <div class="card-header">
                <h3><i class="fas fa-list"></i> বর্তমান শিডিউলসমূহ</h3>
            </div>
            <div class="card-body">
                <?php if (empty($all_schedules)): ?>
                    <div class="empty-state">
                        <i class="fas fa-calendar-times"></i>
                        <h4>কোনো শিডিউল নেই</h4>
                        <p>কোনো শিডিউল সেট করা হয়নি। উপরের ফর্ম ব্যবহার করে নতুন শিডিউল যোগ করুন।</p>
                    </div>
                <?php else: ?>
                    <?php foreach($all_schedules as $test_id => $schedules): ?>
                        <?php 
                            $schedule_name = getScheduleName($schedules[0]);
                            $test_name = getTestName($test_id, $lab_tests);
                        ?>
                        <div class="schedule-group">
                            <div class="schedule-header">
                                <h4><i class="fas fa-flask"></i> <?= htmlspecialchars($test_name) ?> - <?= htmlspecialchars($schedule_name) ?></h4>
                                <a href="schedules.php?delete=1&test_type=<?= urlencode($test_id) ?>" class="delete-btn" onclick="return confirm('এই শিডিউল মুছে ফেলতে চান?');">
                                    <i class="fas fa-trash"></i> মুছুন
                                </a>
                            </div>
                            <table class="schedule-table">
                                <thead>
                                    <tr>
                                        <th>কর্মদিবস</th>
                                        <th>সময়</th>
                                        <th>দৈনিক ধারণক্ষমতা</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($schedules as $sched): ?>
                                        <tr>
                                            <td><?= formatDays([$sched['day_of_week']]) ?></td>
                                            <td><?= htmlspecialchars($sched['start_time']) ?> - <?= htmlspecialchars($sched['end_time']) ?></td>
                                            <td><?= htmlspecialchars($sched['patient_capacity']) ?> জন</td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
</div>

<?php 
$conn->close();
include_once('includes/footer.php'); 
?>
