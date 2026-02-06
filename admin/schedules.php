<?php
session_start();
include_once('../includes/db_config.php');
include_once('../includes/SoftDeleteManager.php');
include_once('../includes/ActivityLog.php');

// --- Handle Delete Request FIRST (before any HTML output) ---
if (isset($_GET['delete_id']) && (isset($_SESSION['admin_branch_id']) || isset($_SESSION['admin_current_branch_id']))) {
    $delete_id = (int)$_GET['delete_id'];
    
    // Initialize soft delete manager
    $activityLog = new ActivityLog($conn);
    $softDelete = new SoftDeleteManager($conn, $activityLog, $_SESSION['admin_user_id'] ?? $_SESSION['user_id']);
    
    // First, get the doctor_id and day_of_week of the schedule being deleted
    $get_schedule = $conn->prepare("SELECT doctor_id, day_of_week FROM doctor_schedules WHERE id = ? AND deleted_at IS NULL");
    $get_schedule->bind_param("i", $delete_id);
    $get_schedule->execute();
    $schedule_info = $get_schedule->get_result()->fetch_assoc();
    $get_schedule->close();
    
    if ($schedule_info) {
        $doctor_id = $schedule_info['doctor_id'];
        $day_of_week = $schedule_info['day_of_week'];
        
        // Get ALL schedule IDs for this doctor on this day (across all branches)
        $all_schedules_stmt = $conn->prepare("SELECT id FROM doctor_schedules WHERE doctor_id = ? AND day_of_week = ? AND deleted_at IS NULL");
        $all_schedules_stmt->bind_param("is", $doctor_id, $day_of_week);
        $all_schedules_stmt->execute();
        $all_schedules = $all_schedules_stmt->get_result();
        
        $total_deleted = 0;
        $total_appts_cancelled = 0;
        
        // Soft delete all appointments for all these schedules
        while ($sch = $all_schedules->fetch_assoc()) {
            $sch_id = $sch['id'];
            
            // Count appointments for this schedule
            $count_appts = $conn->prepare("SELECT id FROM vw_active_appointments WHERE doctor_schedule_id = ?");
            $count_appts->bind_param("i", $sch_id);
            $count_appts->execute();
            $appts_count = $count_appts->get_result()->num_rows;
            $total_appts_cancelled += $appts_count;
            $count_appts->close();
            
            // Soft delete appointments
            $appts_to_delete = $conn->prepare("SELECT id FROM vw_active_appointments WHERE doctor_schedule_id = ?");
            $appts_to_delete->bind_param("i", $sch_id);
            $appts_to_delete->execute();
            $appts_result = $appts_to_delete->get_result();
            while ($appt = $appts_result->fetch_assoc()) {
                $softDelete->softDelete('bookings', $appt['id']);
            }
            $appts_to_delete->close();
            
            // Soft delete the schedule
            $deleted = $softDelete->softDelete('doctor_schedules', $sch_id);
            if ($deleted) {
                $total_deleted++;
            }
        }
        $all_schedules_stmt->close();
        
        $success = "ডাক্তারের '{$day_of_week}' বারের সব শিডিউল সফলভাবে ডিলিট করা হয়েছে।";
        if ($total_appts_cancelled > 0) {
            $success .= " ({$total_appts_cancelled}টি অ্যাপয়েন্টমেন্টও বাতিল করা হয়েছে।)";
        }
    } else {
        $error = "শিডিউল খুঁজে পাওয়া যায়নি।";
    }
    
    header("Location: schedules.php?" . (isset($error) ? "error=" . urlencode($error) : "success=" . urlencode($success)));
    exit();
}

include_once('includes/header.php');

// Security Check for Hospital Admins
if (!in_array($_SESSION['admin_user_role'], ['SuperHospitalAdmin', 'SubHospitalAdmin']) || (!isset($_SESSION['admin_branch_id']) && !isset($_SESSION['admin_current_branch_id']))) {
    echo "<p class='admin-content'>You do not have permission to access this page.</p>";
    include_once('includes/footer.php');
    exit();
}
$branch_id = $_SESSION['admin_current_branch_id'] ?? ($_SESSION['admin_branch_id'] ?? 0);
$error = ''; $success = '';

// --- Handle Form Submission (Add New Schedule) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_schedule'])) {
    $doctor_id = (int)$_POST['doctor_id'];
    $days_of_week = $_POST['days_of_week'] ?? [];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $fee = $_POST['consultation_fee'];
    
    if (empty($days_of_week)) {
        $error = "অনুগ্রহ করে কমপক্ষে একটি দিন নির্বাচন করুন।";
    } elseif ($start_time >= $end_time) {
        $error = "শুরুর সময় শেষের সময়ের আগে হতে হবে।";
    } else {
        $conn->begin_transaction();
        try {
            $conflict_found = false;
            foreach ($days_of_week as $day) {
                $conflict_check = $conn->prepare("SELECT id FROM doctor_schedules WHERE doctor_id = ? AND day_of_week = ? AND NOT (? <= start_time OR ? >= end_time)");
                $conflict_check->bind_param("isss", $doctor_id, $day, $end_time, $start_time);
                $conflict_check->execute();
                if ($conflict_check->get_result()->num_rows > 0) {
                    $error = "ডাক্তারের '{$day}' বারের শিডিউলের সাথে এই সময়টি কনফ্লিক্ট করছে।";
                    $conflict_found = true;
                    break;
                }
            }

            if (!$conflict_found) {
                $stmt = $conn->prepare("INSERT INTO doctor_schedules (doctor_id, branch_id, day_of_week, start_time, end_time, consultation_fee) VALUES (?, ?, ?, ?, ?, ?)");
                foreach ($days_of_week as $day) {
                    $stmt->bind_param("iisssd", $doctor_id, $branch_id, $day, $start_time, $end_time, $fee);
                    $stmt->execute();
                }
                $conn->commit();
                $success = count($days_of_week) . "টি দিনের জন্য নতুন শিডিউল সফলভাবে যোগ করা হয়েছে।";
            } else {
                $conn->rollback();
            }
        } catch (Exception $e) {
            $conn->rollback();
            $error = "একটি ত্রুটি ঘটেছে: " . $e->getMessage();
        }
    }
}

// --- Fetch Active Doctors for THIS specific Hospital to add to schedule ---
$hospital_id_stmt = $conn->prepare("SELECT hospital_id FROM hospital_branches WHERE id = ?");
$hospital_id_stmt->bind_param("i", $branch_id);
$hospital_id_stmt->execute();
$hospital_id = $hospital_id_stmt->get_result()->fetch_assoc()['hospital_id'];
$hospital_id_stmt->close();

$doctors_result = null;
if ($hospital_id) {
    $sql_doctors = "
        SELECT d.id, u.full_name 
        FROM doctors d 
        JOIN users u ON d.user_id = u.id
        JOIN hospital_doctor_assoc hda ON d.id = hda.doctor_id
        WHERE d.is_verified = 'Verified' 
          AND hda.hospital_id = ?
          AND hda.status = 'Active'
        ORDER BY u.full_name ASC
    ";
    $stmt_doctors = $conn->prepare($sql_doctors);
    $stmt_doctors->bind_param("i", $hospital_id);
    $stmt_doctors->execute();
    $doctors_result = $stmt_doctors->get_result();
    $stmt_doctors->close();
}

// --- Fetch Existing Schedules for this specific branch ---
$stmt = $conn->prepare("SELECT ds.*, u.full_name FROM doctor_schedules ds JOIN doctors d ON ds.doctor_id = d.id JOIN users u ON d.user_id = u.id WHERE ds.branch_id = ? ORDER BY u.full_name, FIELD(ds.day_of_week, 'Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday')");
$stmt->bind_param("i", $branch_id);
$stmt->execute();
$schedules = $stmt->get_result();
$stmt->close();

// Get statistics
$total_schedules = $schedules->num_rows;
$schedules->data_seek(0);
$unique_doctors = [];
while ($sch = $schedules->fetch_assoc()) {
    $unique_doctors[$sch['doctor_id']] = $sch['full_name'];
}
$unique_doctors_count = count($unique_doctors);
$schedules->data_seek(0);
?>

<style>
/* Schedules Page Styles */

/* Statistics Cards */
.schedule-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.schedule-stat-card {
    background: linear-gradient(135deg, #fff 0%, #f8f9fa 100%);
    border-radius: 12px;
    padding: 25px;
    display: flex;
    align-items: center;
    gap: 20px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
    border: 1px solid #eee;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.schedule-stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
}

.schedule-stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
}

.schedule-stat-icon.schedules { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
.schedule-stat-icon.doctors { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); }
.schedule-stat-icon.days { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }

.schedule-stat-info h3 {
    margin: 0;
    font-size: 28px;
    font-weight: 700;
    color: #2c3e50;
}

.schedule-stat-info p {
    margin: 5px 0 0;
    color: #7f8c8d;
    font-size: 14px;
}

/* Form Card Styles */
.schedule-form-card {
    background: #fff;
    border-radius: 16px;
    padding: 30px;
    margin-bottom: 30px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid #eee;
}

.schedule-form-card .card-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 2px solid #f0f0f0;
}

.schedule-form-card .card-header-icon {
    width: 45px;
    height: 45px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}

.schedule-form-card .card-header h3 {
    margin: 0;
    font-size: 20px;
    color: #2c3e50;
}

.schedule-form-card .card-header span {
    font-size: 13px;
    color: #95a5a6;
    display: block;
    margin-top: 3px;
}

/* Form Grid */
.schedule-form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
    margin-bottom: 20px;
}

.schedule-form-group {
    display: flex;
    flex-direction: column;
}

.schedule-form-group label {
    font-weight: 600;
    color: #34495e;
    margin-bottom: 8px;
    font-size: 14px;
}

.schedule-form-group input,
.schedule-form-group select {
    padding: 14px 16px;
    border: 2px solid #e0e0e0;
    border-radius: 10px;
    font-size: 15px;
    transition: all 0.3s ease;
    background: #fafafa;
}

.schedule-form-group input:focus,
.schedule-form-group select:focus {
    outline: none;
    border-color: #667eea;
    background: #fff;
    box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
}

/* Day Selector */
.day-selector-container {
    margin-bottom: 20px;
}

.day-selector-container label {
    font-weight: 600;
    color: #34495e;
    margin-bottom: 12px;
    font-size: 14px;
    display: block;
}

.day-selector {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}

.day-checkbox-label {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 10px 16px;
    background: #f8f9fa;
    border-radius: 10px;
    cursor: pointer;
    transition: all 0.3s ease;
    border: 2px solid #e9ecef;
}

.day-checkbox-label:hover {
    background: #f0f2f5;
}

.day-checkbox-label input[type="checkbox"] {
    width: 18px;
    height: 18px;
    cursor: pointer;
    accent-color: #667eea;
}

.day-checkbox-label input[type="checkbox"]:checked + .day-name {
    color: #667eea;
    font-weight: 600;
}

.day-checkbox-label:has(input:checked) {
    border-color: #667eea;
    background: #eef2ff;
}

.day-name {
    font-size: 14px;
    color: #5a6c7d;
    transition: all 0.3s ease;
}

/* Submit Button */
.submit-btn {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
    border: none;
    padding: 14px 28px;
    border-radius: 10px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 10px;
}

.submit-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
}

/* Table Card Styles */
.schedule-table-card {
    background: #fff;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid #eee;
}

.schedule-table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 25px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
}

.schedule-table-header h3 {
    margin: 0;
    font-size: 18px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.schedule-table-header .schedule-count {
    background: rgba(255, 255, 255, 0.2);
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 14px;
}

.schedule-table-wrapper {
    overflow-x: auto;
}

.schedule-data-table {
    width: 100%;
    border-collapse: collapse;
}

.schedule-data-table thead {
    background: #f8f9fa;
}

.schedule-data-table th {
    padding: 16px 20px;
    text-align: left;
    font-weight: 600;
    color: #5a6c7d;
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 2px solid #e9ecef;
}

.schedule-data-table td {
    padding: 16px 20px;
    border-bottom: 1px solid #f0f0f0;
    vertical-align: middle;
}

.schedule-data-table tbody tr {
    transition: background 0.3s ease;
}

.schedule-data-table tbody tr:hover {
    background: #f8f9fa;
}

/* Doctor Info */
.doctor-info-box {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.doctor-name {
    font-weight: 600;
    color: #2c3e50;
    font-size: 15px;
    display: flex;
    align-items: center;
    gap: 8px;
}

/* Day Badge */
.day-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 14px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 600;
}

/* Time Badge */
.time-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 16px;
    background: linear-gradient(135deg, #e8f4fd 0%, #d1e8ff 100%);
    border-radius: 10px;
    font-size: 14px;
    font-weight: 600;
    color: #1565c0;
}

/* Fee Badge */
.fee-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 10px 16px;
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    border-radius: 10px;
    font-size: 15px;
    font-weight: 700;
    color: #155724;
}

/* Delete Button */
.btn-delete {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 10px 18px;
    background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
    color: #fff;
    border: none;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.3s ease;
}

.btn-delete:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(231, 76, 60, 0.4);
}

/* Alert Messages */
.alert {
    padding: 16px 20px;
    border-radius: 10px;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    gap: 12px;
    animation: slideIn 0.3s ease;
}

@keyframes slideIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

.alert-success {
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    color: #155724;
    border: 1px solid #b1dfbb;
}

.alert-error {
    background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.alert-icon {
    font-size: 20px;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: #95a5a6;
}

.empty-state-icon {
    font-size: 60px;
    margin-bottom: 20px;
    opacity: 0.5;
}

.empty-state h3 {
    margin: 0 0 10px;
    color: #7f8c8d;
}

.empty-state p {
    margin: 0;
    font-size: 14px;
}

/* Responsive */
@media (max-width: 768px) {
    .schedule-stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .schedule-form-grid {
        grid-template-columns: 1fr;
    }
    
    .day-selector {
        justify-content: center;
    }
}
</style>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        
        <!-- Page Header -->
        <div class="page-header" style="margin-bottom: 30px;">
            <h1 style="font-size: 28px; margin: 0 0 8px 0; color: #2c3e50;">
                <span style="margin-right: 10px;">📅</span>ডাক্তার শিডিউল
            </h1>
            <p style="margin: 0; color: #7f8c8d;">আপনার শাখার ডাক্তারদের চেম্বারের সময়সূচী যোগ করুন</p>
        </div>

        <!-- Success/Error Messages -->
        <?php if($error): ?>
            <div class="alert alert-error">
                <span class="alert-icon">⚠️</span>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>
        <?php if(!empty($_GET['success'])): ?>
            <div class="alert alert-success">
                <span class="alert-icon">✅</span>
                <span><?= htmlspecialchars(urldecode($_GET['success'])) ?></span>
            </div>
        <?php endif; ?>
        <?php if($success): ?>
            <div class="alert alert-success">
                <span class="alert-icon">✅</span>
                <span><?= htmlspecialchars($success) ?></span>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="schedule-stats-grid">
            <div class="schedule-stat-card">
                <div class="schedule-stat-icon schedules">📅</div>
                <div class="schedule-stat-info">
                    <h3><?= $total_schedules ?></h3>
                    <p>মোট শিডিউল</p>
                </div>
            </div>
            <div class="schedule-stat-card">
                <div class="schedule-stat-icon doctors">👨‍⚕️</div>
                <div class="schedule-stat-info">
                    <h3><?= $unique_doctors_count ?></h3>
                    <p>ডাক্তার</p>
                </div>
            </div>
            <div class="schedule-stat-card">
                <div class="schedule-stat-icon days">📆</div>
                <div class="schedule-stat-info">
                    <h3><?= $total_schedules ?></h3>
                    <p>সক্রিয় দিন</p>
                </div>
            </div>
        </div>

        <!-- Add Schedule Form -->
        <div class="schedule-form-card">
            <div class="card-header">
                <div class="card-header-icon">➕</div>
                <div>
                    <h3>নতুন শিডিউল যোগ করুন</h3>
                    <span>ডাক্তারের সাপ্তাহিক চেম্বার সময় নির্ধারণ করুন</span>
                </div>
            </div>
            <form action="schedules.php" method="POST" class="data-form">
                <div class="schedule-form-grid">
                    <div class="schedule-form-group">
                        <label for="doctor_id">ডাক্তার নির্বাচন করুন</label>
                        <select name="doctor_id" required>
                            <option value="">-- ডাক্তার --</option>
                            <?php if ($doctors_result && $doctors_result->num_rows > 0) { 
                                $doctors_result->data_seek(0);
                                while($doc = $doctors_result->fetch_assoc()): ?>
                                <option value="<?= $doc['id'] ?>"><?= htmlspecialchars($doc['full_name']) ?></option>
                            <?php endwhile; } else { ?>
                                <option value="" disabled>এই হাসপাতালে কোনো অ্যাক্টিভ ডাক্তার নেই</option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="schedule-form-group">
                        <label>শুরুর সময়</label>
                        <input type="time" name="start_time" required>
                    </div>
                    <div class="schedule-form-group">
                        <label>শেষের সময়</label>
                        <input type="time" name="end_time" required>
                    </div>
                    <div class="schedule-form-group">
                        <label>কনসাল্টেশন ফি (৳)</label>
                        <input type="number" name="consultation_fee" min="0" step="10" placeholder="ফি" required>
                    </div>
                </div>
                
                <div class="day-selector-container">
                    <label>দিন(গুলো) নির্বাচন করুন</label>
                    <div class="day-selector">
                        <label class="day-checkbox-label"><input type="checkbox" name="days_of_week[]" value="Saturday"><span class="day-name">শনি</span></label>
                        <label class="day-checkbox-label"><input type="checkbox" name="days_of_week[]" value="Sunday"><span class="day-name">রবি</span></label>
                        <label class="day-checkbox-label"><input type="checkbox" name="days_of_week[]" value="Monday"><span class="day-name">সোম</span></label>
                        <label class="day-checkbox-label"><input type="checkbox" name="days_of_week[]" value="Tuesday"><span class="day-name">মঙ্গল</span></label>
                        <label class="day-checkbox-label"><input type="checkbox" name="days_of_week[]" value="Wednesday"><span class="day-name">বুধ</span></label>
                        <label class="day-checkbox-label"><input type="checkbox" name="days_of_week[]" value="Thursday"><span class="day-name">বৃহ</span></label>
                        <label class="day-checkbox-label"><input type="checkbox" name="days_of_week[]" value="Friday"><span class="day-name">শুক্র</span></label>
                    </div>
                </div>
                
                <button type="submit" name="add_schedule" class="submit-btn">
                    ➕ শিডিউল যোগ করুন
                </button>
            </form>
        </div>

        <!-- Existing Schedules Table -->
        <div class="schedule-table-card">
            <div class="schedule-table-header">
                <h3>📋 বিদ্যমান শিডিউল</h3>
                <span class="schedule-count"><?= $total_schedules ?> টি</span>
            </div>
            <div class="schedule-table-wrapper">
                <?php if($schedules && $schedules->num_rows > 0): ?>
                    <table class="schedule-data-table">
                        <thead>
                            <tr>
                                <th>ডাক্তার</th>
                                <th>বার</th>
                                <th>সময়</th>
                                <th>কনসাল্টেশন ফি</th>
                                <th>অ্যাকশন</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($sch = $schedules->fetch_assoc()): 
                                $day_bangla = [
                                    'Saturday' => 'শনিবার',
                                    'Sunday' => 'রবিবার',
                                    'Monday' => 'সোমবার',
                                    'Tuesday' => 'মঙ্গলবার',
                                    'Wednesday' => 'বুধবার',
                                    'Thursday' => 'বৃহস্পতিবার',
                                    'Friday' => 'শুক্রবার'
                                ];
                                $current_day = $day_bangla[$sch['day_of_week']] ?? $sch['day_of_week'];
                                
                                // Generate color for day
                                $day_colors = [
                                    'Saturday' => '#667eea',
                                    'Sunday' => '#e74c3c',
                                    'Monday' => '#3498db',
                                    'Tuesday' => '#9b59b6',
                                    'Wednesday' => '#1abc9c',
                                    'Thursday' => '#f39c12',
                                    'Friday' => '#e91e63'
                                ];
                                $day_color = $day_colors[$sch['day_of_week']] ?? '#667eea';
                            ?>
                                <tr>
                                    <td>
                                        <div class="doctor-info-box">
                                            <span class="doctor-name">👨‍⚕️ <?= htmlspecialchars($sch['full_name']) ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="day-badge" style="background: <?= $day_color ?>20; color: <?= $day_color ?>;">
                                            <?= htmlspecialchars($current_day) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="time-badge">
                                            🕐 <?= date("h:i A", strtotime($sch['start_time'])) ?> - <?= date("h:i A", strtotime($sch['end_time'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="fee-badge">💰 ৳<?= number_format($sch['consultation_fee'], 0) ?></span>
                                    </td>
                                    <td>
                                        <a href="schedules.php?delete_id=<?= $sch['id'] ?>" class="btn-delete" onclick="return confirm('আপনি কি নিশ্চিত? এই ডাক্তারের <?= htmlspecialchars($sch['day_of_week']) ?> বারের সব শাখার শিডিউল এবং সব অ্যাপয়েন্টমেন্ট ডিলিট হয়ে যাবে।')">
                                            🗑️ ডিলিট
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">📅</div>
                        <h3>কোনো শিডিউল নেই</h3>
                        <p>এই শাখার জন্য এখনো কোনো শিডিউল যোগ করা হয়নি।</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </section>
</div>
<?php if($doctors_result) $doctors_result->data_seek(0); include_once('includes/footer.php'); ?>
