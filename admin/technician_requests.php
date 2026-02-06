<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include_once('../includes/db_config.php');

if (!in_array($_SESSION['admin_user_role'] ?? '', ['SuperHospitalAdmin', 'SystemAdmin'])) {
    echo "<p class='admin-content'>Permission Denied.</p>";
    include_once('includes/footer.php');
    exit();
}

$branch_id = $_SESSION['admin_current_branch_id'] ?? ($_SESSION['admin_branch_id'] ?? 0);
$stmt = $conn->prepare("SELECT hospital_id FROM hospital_branches WHERE id = ?");
$stmt->bind_param("i", $branch_id);
$stmt->execute();
$result = $stmt->get_result();
$hospital_id = $result->fetch_assoc()['hospital_id'] ?? 0;
$stmt->close();
$success = ''; $error = '';

// --- Handle Approve/Reject Action ---
if(isset($_GET['action']) && isset($_GET['assoc_id'])){
    $assoc_id = (int)$_GET['assoc_id'];
    $action = $_GET['action'];
    
    if ($action === 'approve') {
        $stmt = $conn->prepare("UPDATE branch_technician_assoc SET status = 'Active', joining_date = CURDATE() WHERE id = ? AND status = 'Pending'");
        $stmt->bind_param("i", $assoc_id);
        $success = "টেকনিশিয়ানের আবেদনটি সফলভাবে অ্যাপ্রুভ করা হয়েছে।";
    } elseif ($action === 'reject') {
        $stmt = $conn->prepare("UPDATE branch_technician_assoc SET status = 'Rejected' WHERE id = ? AND status = 'Pending'");
        $stmt->bind_param("i", $assoc_id);
        $success = "টেকনিশিয়ানের আবেদনটি বাতিল করা হয়েছে।";
    }
    
    if (isset($stmt) && $stmt->execute() && $stmt->affected_rows > 0) {
        // Success
    } else {
        $error = "অ্যাকশন সম্পন্ন করা যায়নি অথবা আবেদনটি আর পেন্ডিং নেই।";
    }
    header("Location: technician_requests.php?success=" . urlencode($success) . "&error=" . urlencode($error));
    exit();
}

// Fetch pending technician join requests
$requests_stmt = $conn->prepare("SELECT bta.id, u.full_name, t.qualifications, hb.branch_name FROM branch_technician_assoc bta JOIN lab_technicians t ON bta.technician_id = t.id JOIN users u ON t.user_id = u.id JOIN hospital_branches hb ON bta.branch_id = hb.id WHERE hb.hospital_id = ? AND bta.status = 'Pending'");
$requests_stmt->bind_param("i", $hospital_id);
$requests_stmt->execute();
$requests = $requests_stmt->get_result();
$requests_stmt->close();

$pending_count = $requests->num_rows;
$requests->data_seek(0);

include_once('includes/header.php');
?>

<style>
/* Technician Requests Page Styles */
.req-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.req-stat-card {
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

.req-stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
}

.req-stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
}

.req-stat-icon.pending { background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%); }
.req-stat-icon.success { background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); }
.req-stat-icon.total { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }

.req-stat-info h3 {
    margin: 0;
    font-size: 28px;
    font-weight: 700;
    color: #2c3e50;
}

.req-stat-info p {
    margin: 5px 0 0;
    color: #7f8c8d;
    font-size: 14px;
}

/* Table Card */
.req-table-card {
    background: #fff;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid #eee;
}

.req-table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 25px;
    background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
    color: #fff;
}

.req-table-header h3 {
    margin: 0;
    font-size: 18px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.req-table-header .req-count {
    background: rgba(255, 255, 255, 0.2);
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 14px;
}

.req-table-wrapper {
    overflow-x: auto;
}

.req-data-table {
    width: 100%;
    border-collapse: collapse;
}

.req-data-table thead {
    background: #f8f9fa;
}

.req-data-table th {
    padding: 16px 20px;
    text-align: left;
    font-weight: 600;
    color: #5a6c7d;
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 2px solid #e9ecef;
}

.req-data-table td {
    padding: 16px 20px;
    border-bottom: 1px solid #f0f0f0;
    vertical-align: middle;
}

.req-data-table tbody tr {
    transition: background 0.3s ease;
}

.req-data-table tbody tr:hover {
    background: #f8f9fa;
}

.req-info {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.req-name {
    font-weight: 600;
    color: #2c3e50;
    font-size: 15px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.req-qual {
    font-size: 13px;
    color: #7f8c8d;
}

.branch-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
    border-radius: 20px;
    font-size: 13px;
    color: #1565c0;
    font-weight: 500;
}

.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 14px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.status-badge.pending {
    background: linear-gradient(135deg, #fff3cd 0%, #ffeeba 100%);
    color: #856404;
}

.status-badge::before {
    content: '';
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: currentColor;
}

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
    margin-right: 8px;
}

.action-btn.approve {
    background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
    color: #fff;
}

.action-btn.reject {
    background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
    color: #fff;
}

.action-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
}

/* Alerts */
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
    .req-stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}
</style>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        
        <!-- Page Header -->
        <div class="page-header" style="margin-bottom: 30px;">
            <h1 style="font-size: 28px; margin: 0 0 8px 0; color: #2c3e50;">
                <span style="margin-right: 10px;">📝</span>টেকনিশিয়ান যোগদানের আবেদন
            </h1>
            <p style="margin: 0; color: #7f8c8d;">নতুন টেকনিশিয়ানদের যোগদানের অনুরোধ পর্যালোচনা ও অনুমোদন করুন</p>
        </div>

        <!-- Alerts -->
        <?php if(!empty($_GET['error'])): ?>
            <div class="alert alert-error">
                <span class="alert-icon">⚠️</span>
                <span><?= htmlspecialchars(urldecode($_GET['error'])) ?></span>
            </div>
        <?php endif; ?>
        <?php if(!empty($_GET['success'])): ?>
            <div class="alert alert-success">
                <span class="alert-icon">✅</span>
                <span><?= htmlspecialchars(urldecode($_GET['success'])) ?></span>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="req-stats-grid">
            <div class="req-stat-card">
                <div class="req-stat-icon pending">⏳</div>
                <div class="req-stat-info">
                    <h3><?= $pending_count ?></h3>
                    <p>মুলতুবি আবেদন</p>
                </div>
            </div>
            <div class="req-stat-card">
                <div class="req-stat-icon success">✓</div>
                <div class="req-stat-info">
                    <h3>সক্রিয়</h3>
                    <p>অনুমোদিত</p>
                </div>
            </div>
            <div class="req-stat-card">
                <div class="req-stat-icon total">👨‍🔬</div>
                <div class="req-stat-info">
                    <h3>টেকনিশিয়ান</h3>
                    <p>মোট</p>
                </div>
            </div>
        </div>

        <!-- Pending Requests Table -->
        <div class="req-table-card">
            <div class="req-table-header">
                <h3>📋 মুলতুবি আবেদন</h3>
                <span class="req-count"><?= $pending_count ?> জন</span>
            </div>
            <div class="req-table-wrapper">
                <?php if($requests && $requests->num_rows > 0): ?>
                    <table class="req-data-table">
                        <thead>
                            <tr>
                                <th>টেকনিশিয়ান</th>
                                <th>যোগ্যতা</th>
                                <th>শাখা</th>
                                <th>অ্যাকশন</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($req = $requests->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div class="req-info">
                                        <span class="req-name">👨‍🔬 <?= htmlspecialchars($req['full_name'] ?? '') ?></span>
                                    </div>
                                </td>
                                <td>
                                    <span class="req-qual">🎓 <?= htmlspecialchars($req['qualifications'] ?? '') ?></span>
                                </td>
                                <td>
                                    <span class="branch-badge">🏢 <?= htmlspecialchars($req['branch_name'] ?? '') ?></span>
                                </td>
                                <td>
                                    <a href="technician_requests.php?action=approve&assoc_id=<?= $req['id'] ?>" class="action-btn approve" onclick="return confirm('আপনি কি এই আবেদন অনুমোদন করতে চান?')">
                                        ✓ অনুমোদন
                                    </a>
                                    <a href="technician_requests.php?action=reject&assoc_id=<?= $req['id'] ?>" class="action-btn reject" onclick="return confirm('আপনি কি এই আবেদন বাতিল করতে চান?')">
                                        ✕ বাতিল
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">📝</div>
                        <h3>কোনো মুলতুবি আবেদন নেই</h3>
                        <p>সব টেকনিশিয়ান আবেদন পর্যালোচনা করা হয়েছে।</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </section>
</div>

<?php include_once('includes/footer.php'); ?>
