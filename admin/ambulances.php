<?php
session_start();
include_once('../includes/db_config.php');
include_once('../includes/ActivityLog.php');
include_once('../includes/SoftDeleteManager.php');

// Handle Status Toggle FIRST (before any HTML output)
if (isset($_GET['id']) && isset($_GET['status']) && (isset($_SESSION['admin_branch_id']) || isset($_SESSION['admin_current_branch_id']))) {
    $branch_id = $_SESSION['admin_current_branch_id'] ?? ($_SESSION['admin_branch_id'] ?? 0);
    $amb_id = (int)$_GET['id'];
    $status = $_GET['status'] === 'Available' ? 'Available' : 'On-Duty';
    $stmt = $conn->prepare("UPDATE ambulances SET status = ? WHERE id = ? AND branch_id = ?");
    $stmt->bind_param("sii", $status, $amb_id, $branch_id);
    $stmt->execute();
    $stmt->close();
    header("Location: ambulances.php"); exit();
}

// Handle Soft Delete (before HTML output)
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['amb_id'])) {
    $branch_id = $_SESSION['admin_current_branch_id'] ?? ($_SESSION['admin_branch_id'] ?? 0);
    $activityLog = new ActivityLog($conn);
    $softDelete = new SoftDeleteManager($conn, $activityLog);
    $amb_id = (int)$_GET['amb_id'];
    $verify = $conn->prepare("SELECT id FROM ambulances WHERE id = ? AND branch_id = ? AND deleted_at IS NULL");
    $verify->bind_param("ii", $amb_id, $branch_id);
    $verify->execute();
    if ($verify->get_result()->num_rows > 0) {
        $softDelete->softDelete('ambulances', $amb_id);
    }
    $verify->close();
    header("Location: ambulances.php?msg=deleted"); exit();
}

// Handle Restore (before HTML output)
if (isset($_GET['action']) && $_GET['action'] === 'restore' && isset($_GET['amb_id'])) {
    $activityLog = new ActivityLog($conn);
    $softDelete = new SoftDeleteManager($conn, $activityLog);
    $softDelete->restore('ambulances', (int)$_GET['amb_id']);
    header("Location: ambulances.php?msg=restored"); exit();
}

include_once('includes/header.php');

// Security Check for Hospital Admins
if (!in_array($_SESSION['admin_user_role'], ['SuperHospitalAdmin', 'SubHospitalAdmin'])) {
    echo "<p class='admin-content'>Permission Denied.</p>";
    include_once('includes/footer.php'); 
    exit();
}
$branch_id = $_SESSION['admin_current_branch_id'] ?? ($_SESSION['admin_branch_id'] ?? 0);
$error = ''; $success = '';
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'deleted') $success = "অ্যাম্বুলেন্স মুছে ফেলা হয়েছে।";
    if ($_GET['msg'] === 'restored') $success = "অ্যাম্বুলেন্স পুনরুদ্ধার করা হয়েছে!";
}

// Handle Add Ambulance
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_ambulance'])) {
        $v_num = $_POST['vehicle_number'];
        $d_phone = $_POST['driver_phone'];
        $stmt = $conn->prepare("INSERT INTO ambulances (branch_id, vehicle_number, driver_phone, status) VALUES (?, ?, ?, 'Available')");
        $stmt->bind_param("iss", $branch_id, $v_num, $d_phone);
        if($stmt->execute()) { $success = "নতুন অ্যাম্বুলেন্স যোগ করা হয়েছে।"; }
        else { $error = "এই গাড়ির নম্বরটি ইতিমধ্যে বিদ্যমান।"; }
        $stmt->close();
    }
}

// Fetch ambulances for this branch
$stmt = $conn->prepare("SELECT id, vehicle_number, driver_phone, status FROM vw_active_ambulances WHERE branch_id = ?");
$stmt->bind_param("i", $branch_id);
$stmt->execute();
$ambulances = $stmt->get_result();
$stmt->close();

// Get statistics
$total_ambulances = $ambulances->num_rows;
$ambulances->data_seek(0);
$available_count = 0;
$on_duty_count = 0;
while ($amb = $ambulances->fetch_assoc()) {
    if ($amb['status'] === 'Available') $available_count++;
    else $on_duty_count++;
}
$ambulances->data_seek(0);

// Get soft-deleted ambulances
$del_amb_stmt = $conn->prepare("SELECT a.*, u.full_name as deleted_by_name FROM ambulances a LEFT JOIN users u ON a.deleted_by = u.id WHERE a.branch_id = ? AND a.deleted_at IS NOT NULL ORDER BY a.deleted_at DESC");
$del_amb_stmt->bind_param("i", $branch_id);
$del_amb_stmt->execute();
$deleted_ambulances = $del_amb_stmt->get_result();
$deleted_amb_count = $deleted_ambulances->num_rows;
$del_amb_stmt->close();
?>

<style>
/* Ambulances Page Styles */

/* Statistics Cards */
.ambulance-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.ambulance-stat-card {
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

.ambulance-stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
}

.ambulance-stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
}

.ambulance-stat-icon.total { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
.ambulance-stat-icon.available { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); }
.ambulance-stat-icon.onduty { background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%); }

.ambulance-stat-info h3 {
    margin: 0;
    font-size: 28px;
    font-weight: 700;
    color: #2c3e50;
}

.ambulance-stat-info p {
    margin: 5px 0 0;
    color: #7f8c8d;
    font-size: 14px;
}

/* Form Card Styles */
.ambulance-form-card {
    background: #fff;
    border-radius: 16px;
    padding: 30px;
    margin-bottom: 30px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid #eee;
}

.ambulance-form-card .card-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 2px solid #f0f0f0;
}

.ambulance-form-card .card-header-icon {
    width: 45px;
    height: 45px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}

.ambulance-form-card .card-header h3 {
    margin: 0;
    font-size: 20px;
    color: #2c3e50;
}

.ambulance-form-card .card-header span {
    font-size: 13px;
    color: #95a5a6;
    display: block;
    margin-top: 3px;
}

/* Form Grid */
.ambulance-form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 20px;
}

.ambulance-form-group {
    display: flex;
    flex-direction: column;
}

.ambulance-form-group label {
    font-weight: 600;
    color: #34495e;
    margin-bottom: 8px;
    font-size: 14px;
}

.ambulance-form-group input {
    padding: 14px 16px;
    border: 2px solid #e0e0e0;
    border-radius: 10px;
    font-size: 15px;
    transition: all 0.3s ease;
    background: #fafafa;
}

.ambulance-form-group input:focus {
    outline: none;
    border-color: #667eea;
    background: #fff;
    box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
}

.ambulance-form-group input::placeholder {
    color: #aaa;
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
.ambulance-table-card {
    background: #fff;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid #eee;
}

.ambulance-table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 25px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
}

.ambulance-table-header h3 {
    margin: 0;
    font-size: 18px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.ambulance-table-header .ambulance-count {
    background: rgba(255, 255, 255, 0.2);
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 14px;
}

.ambulance-table-wrapper {
    overflow-x: auto;
}

.ambulance-data-table {
    width: 100%;
    border-collapse: collapse;
}

.ambulance-data-table thead {
    background: #f8f9fa;
}

.ambulance-data-table th {
    padding: 16px 20px;
    text-align: left;
    font-weight: 600;
    color: #5a6c7d;
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 2px solid #e9ecef;
}

.ambulance-data-table td {
    padding: 16px 20px;
    border-bottom: 1px solid #f0f0f0;
    vertical-align: middle;
}

.ambulance-data-table tbody tr {
    transition: background 0.3s ease;
}

.ambulance-data-table tbody tr:hover {
    background: #f8f9fa;
}

/* Vehicle Info */
.vehicle-info-box {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.vehicle-number {
    font-weight: 700;
    font-size: 16px;
    color: #2c3e50;
    display: flex;
    align-items: center;
    gap: 8px;
}

.driver-phone {
    font-size: 14px;
    color: #7f8c8d;
    display: flex;
    align-items: center;
    gap: 6px;
}

/* Status Badge */
.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 16px;
    border-radius: 25px;
    font-size: 13px;
    font-weight: 600;
}

.status-badge.available {
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    color: #155724;
}

.status-badge.on-duty {
    background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%);
    color: #fff;
}

.status-badge::before {
    content: '';
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: currentColor;
}

/* Action Buttons */
.action-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 10px 18px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
}

.action-btn.on-duty-btn {
    background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%);
    color: #fff;
}

.action-btn.available-btn {
    background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
    color: #fff;
}

.action-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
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
    .ambulance-stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .ambulance-form-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        
        <!-- Page Header -->
        <div class="page-header" style="margin-bottom: 30px;">
            <h1 style="font-size: 28px; margin: 0 0 8px 0; color: #2c3e50;">
                <span style="margin-right: 10px;">🚑</span>অ্যাম্বুলেন্স ম্যানেজমেন্ট
            </h1>
            <p style="margin: 0; color: #7f8c8d;">আপনার শাখার অ্যাম্বুলেন্স পরিচালনা করুন</p>
        </div>

        <!-- Success/Error Messages -->
        <?php if($error): ?>
            <div class="alert alert-error">
                <span class="alert-icon">⚠️</span>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>
        <?php if($success): ?>
            <div class="alert alert-success">
                <span class="alert-icon">✅</span>
                <span><?= htmlspecialchars($success) ?></span>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="ambulance-stats-grid">
            <div class="ambulance-stat-card">
                <div class="ambulance-stat-icon total">🚑</div>
                <div class="ambulance-stat-info">
                    <h3><?= $total_ambulances ?></h3>
                    <p>মোট অ্যাম্বুলেন্স</p>
                </div>
            </div>
            <div class="ambulance-stat-card">
                <div class="ambulance-stat-icon available">✓</div>
                <div class="ambulance-stat-info">
                    <h3><?= $available_count ?></h3>
                    <p>অপেক্ষায় আছে</p>
                </div>
            </div>
            <div class="ambulance-stat-card">
                <div class="ambulance-stat-icon onduty">🚨</div>
                <div class="ambulance-stat-info">
                    <h3><?= $on_duty_count ?></h3>
                    <p>ডিউটিতে আছে</p>
                </div>
            </div>
        </div>

        <!-- Add Ambulance Form -->
        <div class="ambulance-form-card">
            <div class="card-header">
                <div class="card-header-icon">➕</div>
                <div>
                    <h3>নতুন অ্যাম্বুলেন্স যোগ করুন</h3>
                    <span>নতুন অ্যাম্বুলেন্সের তথ্য দিন</span>
                </div>
            </div>
            <form action="ambulances.php" method="POST" class="data-form">
                <div class="ambulance-form-grid">
                    <div class="ambulance-form-group">
                        <label>গাড়ির নম্বর</label>
                        <input type="text" name="vehicle_number" placeholder="যেমন: ঢাকা-মেট্রো-১২৩৪" required>
                    </div>
                    <div class="ambulance-form-group">
                        <label>ড্রাইভারের ফোন নম্বর</label>
                        <input type="text" name="driver_phone" placeholder="ফোন নম্বর" required>
                    </div>
                </div>
                <button type="submit" name="add_ambulance" class="submit-btn">
                    ➕ অ্যাম্বুলেন্স যোগ করুন
                </button>
            </form>
        </div>

        <!-- Ambulances Table -->
        <div class="ambulance-table-card">
            <div class="ambulance-table-header">
                <h3>🚑 অ্যাম্বুলেন্স তালিকা</h3>
                <span class="ambulance-count"><?= $total_ambulances ?> টি</span>
            </div>
            <div class="ambulance-table-wrapper">
                <?php if($ambulances && $ambulances->num_rows > 0): ?>
                    <table class="ambulance-data-table">
                        <thead>
                            <tr>
                                <th>গাড়ির নম্বর</th>
                                <th>ড্রাইভারের ফোন</th>
                                <th>স্ট্যাটাস</th>
                                <th>অ্যাকশন</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($amb = $ambulances->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <div class="vehicle-info-box">
                                            <span class="vehicle-number">🚑 <?= htmlspecialchars($amb['vehicle_number']) ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="driver-phone">📞 <?= htmlspecialchars($amb['driver_phone']) ?></span>
                                    </td>
                                    <td>
                                        <?php if ($amb['status'] === 'Available'): ?>
                                            <span class="status-badge available">✓ অপেক্ষায়</span>
                                        <?php else: ?>
                                            <span class="status-badge on-duty">🚨 ডিউটিতে</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($amb['status'] === 'Available'): ?>
                                            <a href="?id=<?= $amb['id'] ?>&status=On-Duty" class="action-btn on-duty-btn">
                                                🚨 ডিউটিতে পাঠান
                                            </a>
                                        <?php else: ?>
                                            <a href="?id=<?= $amb['id'] ?>&status=Available" class="action-btn available-btn">
                                                ✓ অপেক্ষায় রাখুন
                                            </a>
                                        <?php endif; ?>
                                        <a href="ambulances.php?action=delete&amb_id=<?= $amb['id'] ?>" class="action-btn delete-btn" onclick="return confirm('অ্যাম্বুলেন্সটি মুছে ফেলতে চান? পরে পুনরুদ্ধার করা যাবে।')" style="background: linear-gradient(135deg, #eb3349 0%, #f45c43 100%); color: #fff;">
                                            🗑️
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">🚑</div>
                        <h3>কোনো অ্যাম্বুলেন্স নেই</h3>
                        <p>এই শাখার জন্য এখনো কোনো অ্যাম্বুলেন্স যোগ করা হয়নি।</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Deleted Ambulances Section -->
        <?php if ($deleted_amb_count > 0): ?>
        <div class="ambulance-table-card" style="margin-top: 24px; border-left: 4px solid #f44336;">
            <div class="ambulance-table-header" style="background: linear-gradient(135deg, #eb3349 0%, #f45c43 100%);">
                <h3>🗑️ মুছে ফেলা অ্যাম্বুলেন্স</h3>
                <span class="ambulance-count"><?= $deleted_amb_count ?> টি</span>
            </div>
            <div class="ambulance-table-wrapper">
                <table class="ambulance-data-table">
                    <thead>
                        <tr>
                            <th>গাড়ির নম্বর</th>
                            <th>মুছেছেন</th>
                            <th>মুছার তারিখ</th>
                            <th>অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($del = $deleted_ambulances->fetch_assoc()): ?>
                        <tr style="opacity: 0.7;">
                            <td><span class="vehicle-number">🚑 <?= htmlspecialchars($del['vehicle_number']) ?></span></td>
                            <td><?= htmlspecialchars($del['deleted_by_name'] ?? 'N/A') ?></td>
                            <td><?= date('d M, Y H:i', strtotime($del['deleted_at'])) ?></td>
                            <td>
                                <a href="ambulances.php?action=restore&amb_id=<?= $del['id'] ?>" class="action-btn available-btn" onclick="return confirm('পুনরুদ্ধার করতে চান?')">
                                    ♻️ পুনরুদ্ধার
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

    </section>
</div>

<?php include_once('includes/footer.php'); ?>
