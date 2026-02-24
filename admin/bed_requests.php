<?php
// Start session first
if (session_status() === PHP_SESSION_NONE) { session_start(); }

include_once('../includes/db_config.php');

// UPDATED Security Check - SystemAdmins don't need branch_id
$is_admin = in_array($_SESSION['admin_user_role'] ?? '', ['SuperHospitalAdmin', 'SubHospitalAdmin', 'SystemAdmin']);
$has_branch = isset($_SESSION['admin_branch_id']) || ($_SESSION['admin_user_role'] ?? '') === 'SystemAdmin';
if (!$is_admin || !$has_branch) {
    echo "<p class='admin-content'>Permission Denied.</p>";
    include_once('includes/footer.php');
    exit();
}
$branch_id = $_SESSION['admin_current_branch_id'] ?? ($_SESSION['admin_branch_id'] ?? 0);
$success = '';
$error = '';

// Handle POST actions (confirm/reject with reason)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $booking_id = (int)($_POST['booking_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $rejection_reason = trim($_POST['rejection_reason'] ?? '');
    
    $booking_q = $conn->prepare("SELECT b.user_id, b.bed_type FROM bookings b WHERE b.id = ? AND b.branch_id = ? AND b.booking_type = 'bed' AND b.status = 'Pending'");
    $booking_q->bind_param("ii", $booking_id, $branch_id);
    $booking_q->execute();
    $booking_q = $booking_q->get_result();
    
    if ($booking = $booking_q->fetch_assoc()) {
        $user_id = $booking['user_id']; 
        $bed_type = $booking['bed_type'];
        $hospital_name = $_SESSION['admin_hospital_name'] ?? 'হাসপাতাল';
        
        if ($action === 'confirm') {
            $stmt_bed = $conn->prepare("SELECT id FROM vw_available_beds WHERE branch_id = ? AND bed_type = ? LIMIT 1");
            $stmt_bed->bind_param("is", $branch_id, $bed_type);
            $stmt_bed->execute();
            $bed_q = $stmt_bed->get_result();
            
            if ($bed = $bed_q->fetch_assoc()) {
                $available_bed_id = $bed['id'];
                $conn->begin_transaction();
                try {
                    $stmt = $conn->prepare("UPDATE beds SET status = 'Occupied' WHERE id = ?");
                    $stmt->bind_param("i", $available_bed_id);
                    $stmt->execute();
                    
                    // Set admission_date to now when confirming
                    $stmt = $conn->prepare("UPDATE bookings SET status = 'Confirmed', reference_id = ?, admission_date = NOW() WHERE id = ?");
                    $stmt->bind_param("ii", $available_bed_id, $booking_id);
                    $stmt->execute();
                    
                    $message = "✅ অভিনন্দন! {$hospital_name}-এ আপনার {$bed_type} বেডের আবেদনটি অনুমোদন করা হয়েছে।";
                    $stmt_notify = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                    $stmt_notify->bind_param("is", $user_id, $message);
                    $stmt_notify->execute();
                    
                    $conn->commit();
                    $success = "রিকুয়েস্ট অনুমোদন করা হয়েছে এবং রোগীকে নোটিফিকেশন পাঠানো হয়েছে।";
                } catch (Exception $e) {
                    $conn->rollback();
                    $error = "একটি সমস্যা হয়েছে: " . $e->getMessage();
                }
            } else {
                $error = "এই মুহূর্তে '{$bed_type}' ধরনের কোনো বেড খালি নেই।";
            }
        } elseif ($action === 'reject') {
            $stmt = $conn->prepare("UPDATE bookings SET status = 'Rejected', rejection_reason = ? WHERE id = ?");
            $stmt->bind_param("si", $rejection_reason, $booking_id);
            $stmt->execute();
            
            $reason_text = $rejection_reason ? " কারণ: " . $rejection_reason : "";
            $message = "❌ দুঃখিত, {$hospital_name}-এ আপনার {$bed_type} বেডের আবেদনটি প্রত্যাখ্যান করা হয়েছে।{$reason_text}";
            $stmt_notify = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
            $stmt_notify->bind_param("is", $user_id, $message);
            $stmt_notify->execute();
            
            $success = "রিকুয়েস্ট প্রত্যাখ্যান করা হয়েছে এবং রোগীকে নোটিফিকেশন পাঠানো হয়েছে।";
        }
    } else {
        $error = "অবৈধ রিকুয়েস্ট অথবা এটি ইতিমধ্যে প্রসেস করা হয়েছে।";
    }
    
    header("Location: bed_requests.php?success=" . urlencode($success) . "&error=" . urlencode($error)); 
    exit();
}

$stmt = $conn->prepare("SELECT b.id, b.user_id, b.bed_type, b.notes, b.created_at, b.status, b.prescription_file, u.full_name as user_name, u.phone as user_phone FROM bookings b LEFT JOIN users u ON b.user_id = u.id WHERE b.branch_id = ? AND b.booking_type = 'bed' AND b.status = 'Pending' AND b.deleted_at IS NULL ORDER BY b.created_at ASC");
$stmt->bind_param("i", $branch_id);
$stmt->execute();
$requests = $stmt->get_result();
$stmt->close();

include_once('includes/header.php');
?>

<style>
/* Bed Requests Page Styles */
.requests-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.request-stat-card {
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

.request-stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
}

.request-stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
}

.request-stat-icon.pending { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
.request-stat-icon.icu { background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%); }
.request-stat-icon.ccu { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
.request-stat-icon.cabin { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); }

.request-stat-info h3 {
    margin: 0;
    font-size: 28px;
    font-weight: 700;
    color: #2c3e50;
}

.request-stat-info p {
    margin: 5px 0 0;
    color: #7f8c8d;
    font-size: 14px;
}

/* Requests Table Card */
.requests-table-card {
    background: #fff;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid #eee;
}

.requests-table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 25px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
}

.requests-table-header h3 {
    margin: 0;
    font-size: 18px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.requests-table-header .request-count {
    background: rgba(255, 255, 255, 0.2);
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 14px;
}

.requests-table-wrapper {
    overflow-x: auto;
}

.requests-data-table {
    width: 100%;
    border-collapse: collapse;
}

.requests-data-table thead {
    background: #f8f9fa;
}

.requests-data-table th {
    padding: 16px 20px;
    text-align: left;
    font-weight: 600;
    color: #5a6c7d;
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 2px solid #e9ecef;
}

.requests-data-table td {
    padding: 16px 20px;
    border-bottom: 1px solid #f0f0f0;
    vertical-align: middle;
}

.requests-data-table tbody tr {
    transition: background 0.3s ease;
}

.requests-data-table tbody tr:hover {
    background: #f8f9fa;
}

/* Patient Info */
.patient-info-box {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.patient-name {
    font-weight: 600;
    color: #2c3e50;
    font-size: 15px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.patient-name .verified-icon {
    color: #27ae60;
    font-size: 14px;
}

.patient-contact {
    font-size: 13px;
    color: #7f8c8d;
    display: flex;
    align-items: center;
    gap: 6px;
}

.patient-time {
    font-size: 12px;
    color: #95a5a6;
    display: flex;
    align-items: center;
    gap: 6px;
    margin-top: 4px;
}

/* Bed Type Badge */
.bed-type-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 14px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
}

.bed-type-badge.icu { background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%); color: #fff; }
.bed-type-badge.ccu { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: #fff; }
.bed-type-badge.cabin { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: #fff; }
.bed-type-badge.ward { background: linear-gradient(135deg, #a18cd1 0%, #fbc2eb 100%); color: #fff; }
.bed-type-badge.vip { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: #fff; }

/* Notes */
.notes-box {
    background: #f8f9fa;
    padding: 10px 14px;
    border-radius: 8px;
    font-size: 13px;
    color: #5a6c7d;
    max-width: 200px;
    word-wrap: break-word;
    border-left: 3px solid #667eea;
}

.notes-box.empty {
    color: #95a5a6;
    font-style: italic;
    border-left-color: #ddd;
}

/* Prescription Preview */
.prescription-preview {
    width: 50px;
    height: 50px;
    border-radius: 8px;
    object-fit: cover;
    cursor: pointer;
    transition: all 0.3s ease;
    border: 2px solid #e9ecef;
}

.prescription-preview:hover {
    transform: scale(1.1);
    border-color: #667eea;
    box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
}

.prescription-pdf-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 14px;
    background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
    color: #fff;
    border-radius: 8px;
    text-decoration: none;
    font-size: 12px;
    font-weight: 600;
    transition: all 0.3s ease;
}

.prescription-pdf-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(231, 76, 60, 0.4);
}

.no-prescription {
    display: flex;
    align-items: center;
    gap: 6px;
    color: #e74c3c;
    font-size: 12px;
    padding: 8px 12px;
    background: #fdf2f2;
    border-radius: 8px;
}

/* Action Buttons */
.action-buttons-group {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.btn-action {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 10px 18px;
    border: none;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-approve {
    background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
    color: #fff;
}

.btn-approve:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(39, 174, 96, 0.4);
}

.btn-reject {
    background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
    color: #fff;
}

.btn-reject:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(231, 76, 60, 0.4);
}

/* Reject Form */
.reject-form-container {
    display: none;
    margin-top: 12px;
    padding: 15px;
    background: #fff5f5;
    border-radius: 10px;
    border: 1px solid #fecaca;
    animation: slideDown 0.3s ease;
}

@keyframes slideDown {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

.reject-form-container textarea {
    width: 100%;
    padding: 12px;
    border: 2px solid #fecaca;
    border-radius: 8px;
    font-size: 13px;
    margin-bottom: 10px;
    resize: vertical;
    min-height: 60px;
    font-family: inherit;
}

.reject-form-container textarea:focus {
    outline: none;
    border-color: #e74c3c;
}

.reject-actions {
    display: flex;
    gap: 10px;
}

.btn-confirm-reject {
    background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
    color: #fff;
    border: none;
    padding: 10px 18px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-confirm-reject:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(231, 76, 60, 0.4);
}

.btn-cancel {
    background: #95a5a6;
    color: #fff;
    border: none;
    padding: 10px 18px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-cancel:hover {
    background: #7f8c8d;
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

/* Modal Styles */
.modal-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.85);
    z-index: 9999;
    justify-content: center;
    align-items: center;
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.modal-content {
    background: #fff;
    padding: 25px;
    border-radius: 16px;
    max-width: 90%;
    max-height: 90%;
    overflow: auto;
    position: relative;
    animation: scaleIn 0.3s ease;
}

@keyframes scaleIn {
    from { transform: scale(0.9); opacity: 0; }
    to { transform: scale(1); opacity: 1; }
}

.modal-content img {
    max-width: 100%;
    max-height: 70vh;
    border-radius: 8px;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid #f0f0f0;
}

.modal-header h3 {
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
    color: #2c3e50;
}

.modal-close {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: #fdf2f2;
    color: #e74c3c;
    border: none;
    font-size: 20px;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
}

.modal-close:hover {
    background: #e74c3c;
    color: #fff;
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
    .requests-stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .action-buttons-group {
        flex-direction: column;
    }
    
    .btn-action {
        width: 100%;
        justify-content: center;
    }
    
    .reject-actions {
        flex-direction: column;
    }
}
</style>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        
        <!-- Page Header -->
        <div class="page-header" style="margin-bottom: 30px;">
            <h1 style="font-size: 28px; margin: 0 0 8px 0; color: #2c3e50;">
                <span style="margin-right: 10px;">📋</span>বেড বুকিং রিকুয়েস্ট
            </h1>
            <p style="margin: 0; color: #7f8c8d;">রোগীদের প্রেসক্রিপশন যাচাই করে বেড বুকিং অনুমোদন বা প্রত্যাখ্যান করুন</p>
        </div>

        <!-- Success/Error Messages -->
        <?php if(!empty($_GET['success'])): ?>
            <div class="alert alert-success">
                <span class="alert-icon">✅</span>
                <span><?= htmlspecialchars(urldecode($_GET['success'])) ?></span>
            </div>
        <?php endif; ?>
        <?php if(!empty($_GET['error'])): ?>
            <div class="alert alert-error">
                <span class="alert-icon">⚠️</span>
                <span><?= htmlspecialchars(urldecode($_GET['error'])) ?></span>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <?php
        // Count by bed type
        $pending_count = $requests->num_rows;
        $icu_count = 0;
        $ccu_count = 0;
        $cabin_count = 0;
        $requests->data_seek(0);
        while ($req = $requests->fetch_assoc()) {
            if ($req['bed_type'] === 'ICU') $icu_count++;
            elseif ($req['bed_type'] === 'CCU') $ccu_count++;
            elseif ($req['bed_type'] === 'Cabin') $cabin_count++;
        }
        $requests->data_seek(0);
        ?>
        <div class="requests-stats-grid">
            <div class="request-stat-card">
                <div class="request-stat-icon pending">📋</div>
                <div class="request-stat-info">
                    <h3><?= $pending_count ?></h3>
                    <p>মোট পেন্ডিং</p>
                </div>
            </div>
            <div class="request-stat-card">
                <div class="request-stat-icon icu">🛏️</div>
                <div class="request-stat-info">
                    <h3><?= $icu_count ?></h3>
                    <p>ICU রিকুয়েস্ট</p>
                </div>
            </div>
            <div class="request-stat-card">
                <div class="request-stat-icon ccu">🛏️</div>
                <div class="request-stat-info">
                    <h3><?= $ccu_count ?></h3>
                    <p>CCU রিকুয়েস্ট</p>
                </div>
            </div>
            <div class="request-stat-card">
                <div class="request-stat-icon cabin">🛏️</div>
                <div class="request-stat-info">
                    <h3><?= $cabin_count ?></h3>
                    <p>Cabin রিকুয়েস্ট</p>
                </div>
            </div>
        </div>

        <!-- Requests Table -->
        <div class="requests-table-card">
            <div class="requests-table-header">
                <h3>📋 পেন্ডিং রিকুয়েস্ট</h3>
                <span class="request-count"><?= $pending_count ?> টি</span>
            </div>
            <div class="requests-table-wrapper">
                <?php if($requests && $requests->num_rows > 0): ?>
                    <table class="requests-data-table">
                        <thead>
                            <tr>
                                <th>রোগীর তথ্য</th>
                                <th>বেডের ধরন</th>
                                <th>নোট</th>
                                <th>প্রেসক্রিপশন</th>
                                <th>অ্যাকশন</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($req = $requests->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <div class="patient-info-box">
                                            <span class="patient-name">
                                                👤 <?= htmlspecialchars($req['user_name'] ?? 'N/A') ?>
                                            </span>
                                            <span class="patient-contact">
                                                📞 <?= htmlspecialchars($req['user_phone'] ?? 'N/A') ?>
                                            </span>
                                            <span class="patient-time">
                                                🕐 <?= date("d M, Y h:i A", strtotime($req['created_at'])) ?>
                                            </span>
                                        </div>
                                    </td>
                                    <td>
                                        <?php 
                                        $bed_type = strtolower($req['bed_type'] ?? 'general');
                                        $type_class = in_array($bed_type, ['icu', 'ccu', 'cabin', 'ward', 'vip']) ? $bed_type : 'ward';
                                        ?>
                                        <span class="bed-type-badge <?= $type_class ?>"><?= htmlspecialchars($req['bed_type'] ?? 'N/A') ?></span>
                                    </td>
                                    <td>
                                        <?php if(!empty($req['notes'])): ?>
                                            <div class="notes-box"><?= htmlspecialchars($req['notes']) ?></div>
                                        <?php else: ?>
                                            <div class="notes-box empty">কোনো নোট নেই</div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if(!empty($req['prescription_file'])): ?>
                                            <?php 
                                            $file_ext = strtolower(pathinfo($req['prescription_file'], PATHINFO_EXTENSION));
                                            $is_image = in_array($file_ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                                            ?>
                                            <?php if($is_image): ?>
                                                <img src="../<?= htmlspecialchars($req['prescription_file']) ?>" 
                                                     alt="Prescription" 
                                                     class="prescription-preview"
                                                     onclick="showPrescription('../<?= htmlspecialchars($req['prescription_file']) ?>')">
                                            <?php else: ?>
                                                <a href="../<?= htmlspecialchars($req['prescription_file']) ?>" 
                                                   target="_blank" class="prescription-pdf-btn">
                                                    📄 PDF দেখুন
                                                </a>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <div class="no-prescription">
                                                ⚠️ প্রেসক্রিপশন নেই
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons-group">
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="booking_id" value="<?= $req['id'] ?>">
                                                <input type="hidden" name="action" value="confirm">
                                                <button type="submit" class="btn-action btn-approve" onclick="return confirm('প্রেসক্রিপশন যাচাই করেছেন? অনুমোদন করতে চান?')">
                                                    ✅ অনুমোদন
                                                </button>
                                            </form>
                                            <button type="button" class="btn-action btn-reject" onclick="showRejectForm(<?= $req['id'] ?>)">
                                                ❌ প্রত্যাখ্যান
                                            </button>
                                        </div>
                                        
                                        <!-- Reject Form -->
                                        <div class="reject-form-container" id="reject-form-<?= $req['id'] ?>">
                                            <form method="POST">
                                                <input type="hidden" name="booking_id" value="<?= $req['id'] ?>">
                                                <input type="hidden" name="action" value="reject">
                                                <textarea name="rejection_reason" placeholder="প্রত্যাখ্যানের কারণ লিখুন (যেমন: প্রেসক্রিপশনে বেড রেফার নেই)"></textarea>
                                                <div class="reject-actions">
                                                    <button type="submit" class="btn-confirm-reject">
                                                        ❌ নিশ্চিত করুন
                                                    </button>
                                                    <button type="button" class="btn-cancel" onclick="hideRejectForm(<?= $req['id'] ?>)">
                                                        বাতিল
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">📋</div>
                        <h3>কোনো পেন্ডিং রিকুয়েস্ট নেই</h3>
                        <p>এই মুহূর্তে কোনো নতুন বেড বুকিং রিকুয়েস্ট পাওয়া যায়নি।</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </section>
</div>

<!-- Prescription Modal -->
<div class="modal-overlay" id="prescriptionModal" onclick="closePrescription()">
    <div class="modal-content" onclick="event.stopPropagation()">
        <div class="modal-header">
            <h3>📄 প্রেসক্রিপশন</h3>
            <button class="modal-close" onclick="closePrescription()">×</button>
        </div>
        <img id="modalPrescriptionImage" src="" alt="Prescription">
    </div>
</div>

<script>
function showPrescription(src) {
    document.getElementById('modalPrescriptionImage').src = src;
    document.getElementById('prescriptionModal').style.display = 'flex';
}

function closePrescription() {
    document.getElementById('prescriptionModal').style.display = 'none';
}

function showRejectForm(id) {
    document.getElementById('reject-form-' + id).style.display = 'block';
}

function hideRejectForm(id) {
    document.getElementById('reject-form-' + id).style.display = 'none';
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closePrescription();
    }
});
</script>

<?php include_once('includes/footer.php'); ?>
