<?php
// Start session first
if (session_status() === PHP_SESSION_NONE) { session_start(); }

include_once('../includes/db_config.php');

// Security Check
$is_admin = in_array($_SESSION['admin_user_role'] ?? '', ['SuperHospitalAdmin', 'SubHospitalAdmin', 'SystemAdmin']);
$has_branch = isset($_SESSION['admin_branch_id']) || ($_SESSION['admin_user_role'] ?? '') === 'SystemAdmin';
if (!$is_admin || !$has_branch) {
    echo "<p class='admin-content'>Permission Denied.</p>";
    include_once('includes/footer.php');
    exit();
}
$branch_id = $_SESSION['admin_current_branch_id'] ?? ($_SESSION['admin_branch_id'] ?? 0);
$admin_id = $_SESSION['admin_user_id'] ?? 0;
$hospital_name = $_SESSION['admin_hospital_name'] ?? 'হাসপাতাল';
$success = '';
$error = '';

// Handle Release Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'release') {
    $booking_id = (int)($_POST['booking_id'] ?? 0);
    
    // Get booking details
    $stmt = $conn->prepare("
        SELECT b.*, bd.bed_number, bd.bed_type, bd.cost_per_day, u.full_name as patient_name,
               hb.branch_name, h.name as hospital_name
        FROM bookings b
        JOIN beds bd ON b.reference_id = bd.id
        JOIN users u ON b.user_id = u.id
        JOIN hospital_branches hb ON b.branch_id = hb.id
        JOIN hospitals h ON hb.hospital_id = h.id
        WHERE b.id = ? AND b.branch_id = ? AND b.booking_type = 'bed' AND b.status = 'Confirmed'
    ");
    $stmt->bind_param("ii", $booking_id, $branch_id);
    $stmt->execute();
    $booking = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if ($booking) {
        $conn->begin_transaction();
        try {
            $now = date('Y-m-d H:i:s');
            $admission_date = $booking['admission_date'] ?? $booking['created_at'];
            
            // Calculate days
            $admission_dt = new DateTime($admission_date);
            $release_dt = new DateTime($now);
            $interval = $admission_dt->diff($release_dt);
            $total_days = $interval->days;
            if ($total_days == 0) $total_days = 1; // Minimum 1 day charge
            
            // Calculate total cost
            $cost_per_day = (float)$booking['cost_per_day'];
            $total_cost = $total_days * $cost_per_day;
            
            // Generate invoice number
            $invoice_number = 'BED-' . date('Ymd') . '-' . str_pad($booking_id, 5, '0', STR_PAD_LEFT);
            
            // Update booking with release date
            $stmt = $conn->prepare("UPDATE bookings SET status = 'Released', release_date = ?, final_cost = ? WHERE id = ?");
            $stmt->bind_param("sdi", $now, $total_cost, $booking_id);
            $stmt->execute();
            $stmt->close();
            
            // Update bed status to Available
            $stmt = $conn->prepare("UPDATE beds SET status = 'Available' WHERE id = ?");
            $stmt->bind_param("i", $booking['reference_id']);
            $stmt->execute();
            $stmt->close();
            
            // Create invoice
            $stmt = $conn->prepare("
                INSERT INTO bed_invoices 
                (booking_id, patient_name, admission_date, release_date, total_days, bed_type, bed_number, 
                 cost_per_day, total_cost, hospital_name, branch_name, invoice_number, generated_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param(
                "isssissddsssi",
                $booking_id, $booking['patient_name'], $admission_date, $now, $total_days,
                $booking['bed_type'], $booking['bed_number'], $cost_per_day, $total_cost,
                $booking['hospital_name'], $booking['branch_name'], $invoice_number, $admin_id
            );
            $stmt->execute();
            $invoice_id = $stmt->insert_id;
            $stmt->close();
            
            // Send notification to patient
            $message = "🏥 আপনার {$hospital_name} থেকে বেড রিলিজ করা হয়েছে।\n";
            $message .= "📋 ইনভয়েস নম্বর: {$invoice_number}\n";
            $message .= "📅 মোট থাকা: {$total_days} দিন\n";
            $message .= "💰 মোট বিল: ৳" . number_format($total_cost, 2);
            
            $stmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
            $stmt->bind_param("is", $booking['user_id'], $message);
            $stmt->execute();
            $stmt->close();
            
            $conn->commit();
            $success = "রোগী সফলভাবে রিলিজ করা হয়েছে। ইনভয়েস নম্বর: {$invoice_number}";
            
            // Redirect to invoice page
            header("Location: view_bed_invoice.php?id={$invoice_id}&success=" . urlencode($success));
            exit();
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = "রিলিজ করতে সমস্যা হয়েছে: " . $e->getMessage();
        }
    } else {
        $error = "অবৈধ বুকিং অথবা ইতিমধ্যে রিলিজ করা হয়েছে।";
    }
}

// Fetch admitted patients
$stmt = $conn->prepare("
    SELECT b.*, bd.bed_number, bd.bed_type, bd.cost_per_day, 
           u.full_name as patient_name, u.phone as patient_phone,
           DATEDIFF(NOW(), COALESCE(b.admission_date, b.created_at)) as days_admitted
    FROM bookings b
    JOIN beds bd ON b.reference_id = bd.id
    JOIN users u ON b.user_id = u.id
    WHERE b.branch_id = ? AND b.booking_type = 'bed' AND b.status = 'Confirmed' AND b.deleted_at IS NULL
    ORDER BY b.admission_date ASC
");
$stmt->bind_param("i", $branch_id);
$stmt->execute();
$admitted_patients = $stmt->get_result();
$stmt->close();

// Get statistics
$total_admitted = $admitted_patients->num_rows;
$stmt_revenue = $conn->prepare("SELECT SUM(total_cost) as total FROM bed_invoices bi JOIN bookings b ON bi.booking_id = b.id WHERE b.branch_id = ? AND bi.generated_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
$stmt_revenue->bind_param("i", $branch_id);
$stmt_revenue->execute();
$monthly_revenue = $stmt_revenue->get_result()->fetch_assoc()['total'] ?? 0;

include_once('includes/header.php');
?>

<style>
/* Admitted Patients Page Styles */

/* Statistics Cards */
.admitted-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.admitted-stat-card {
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

.admitted-stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
}

.admitted-stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
}

.admitted-stat-icon.patients { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); }
.admitted-stat-icon.revenue { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
.admitted-stat-icon.beds { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }

.admitted-stat-info h3 {
    margin: 0;
    font-size: 28px;
    font-weight: 700;
    color: #2c3e50;
}

.admitted-stat-info p {
    margin: 5px 0 0;
    color: #7f8c8d;
    font-size: 14px;
}

/* Patient Card */
.patient-card {
    background: #fff;
    border-radius: 16px;
    padding: 25px;
    margin-bottom: 20px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid #eee;
    transition: all 0.3s ease;
}

.patient-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
}

.patient-card.border-normal { border-left: 5px solid #27ae60; }
.patient-card.border-warning { border-left: 5px solid #f39c12; }
.patient-card.border-critical { border-left: 5px solid #e74c3c; }

.patient-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid #f0f0f0;
}

.patient-info-box {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.patient-name {
    font-size: 20px;
    font-weight: 600;
    color: #2c3e50;
    display: flex;
    align-items: center;
    gap: 10px;
}

.patient-phone {
    color: #7f8c8d;
    font-size: 14px;
    display: flex;
    align-items: center;
    gap: 6px;
}

/* Days Badge */
.days-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 10px 18px;
    border-radius: 25px;
    font-weight: 700;
    font-size: 15px;
}

.days-badge.normal { background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%); color: #155724; }
.days-badge.warning { background: linear-gradient(135deg, #fff3cd 0%, #ffeeba 100%); color: #856404; }
.days-badge.critical { background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%); color: #721c24; }

/* Bed Info Grid */
.bed-info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
    gap: 15px;
    margin-bottom: 20px;
}

.bed-info-item {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 12px;
    text-align: center;
    transition: all 0.3s ease;
}

.bed-info-item:hover {
    background: #f0f2f5;
}

.bed-info-item label {
    display: block;
    font-size: 12px;
    color: #95a5a6;
    text-transform: uppercase;
    margin-bottom: 6px;
    font-weight: 600;
}

.bed-info-item span {
    font-size: 16px;
    font-weight: 700;
    color: #2c3e50;
}

/* Cost Preview Card */
.cost-preview-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 12px;
    padding: 20px 25px;
    margin: 20px 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    color: #fff;
}

.cost-preview-label {
    font-size: 14px;
    opacity: 0.9;
}

.cost-preview-amount {
    font-size: 28px;
    font-weight: 700;
}

/* Notes */
.patient-notes {
    background: #f8f9fa;
    padding: 12px 16px;
    border-radius: 10px;
    font-size: 14px;
    color: #5a6c7d;
    margin-bottom: 20px;
    border-left: 4px solid #667eea;
}

.patient-notes strong {
    color: #2c3e50;
}

/* Release Button */
.release-btn {
    background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
    color: white;
    border: none;
    padding: 14px 28px;
    border-radius: 10px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(231, 76, 60, 0.3);
}

.release-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(231, 76, 60, 0.4);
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
    background: rgba(0, 0, 0, 0.8);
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
    padding: 30px;
    border-radius: 16px;
    max-width: 450px;
    width: 90%;
    text-align: center;
    animation: scaleIn 0.3s ease;
}

@keyframes scaleIn {
    from { transform: scale(0.9); opacity: 0; }
    to { transform: scale(1); opacity: 1; }
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 2px solid #f0f0f0;
}

.modal-header h3 {
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
    color: #2c3e50;
    font-size: 20px;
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

.modal-details {
    text-align: left;
}

.modal-detail-row {
    display: flex;
    justify-content: space-between;
    padding: 12px 0;
    border-bottom: 1px solid #f0f0f0;
}

.modal-detail-row:last-of-type {
    border-bottom: none;
}

.modal-detail-row strong {
    color: #5a6c7d;
    font-weight: 500;
}

.modal-detail-row span {
    color: #2c3e50;
    font-weight: 600;
}

.modal-cost-preview {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 12px;
    padding: 20px;
    margin: 20px 0;
    color: #fff;
}

.modal-cost-label {
    font-size: 14px;
    opacity: 0.9;
}

.modal-cost-amount {
    font-size: 32px;
    font-weight: 700;
    margin-top: 5px;
}

.modal-warning {
    background: #fff5f5;
    color: #e74c3c;
    padding: 12px 16px;
    border-radius: 10px;
    font-size: 13px;
    display: flex;
    align-items: center;
    gap: 10px;
    margin-top: 15px;
}

.modal-buttons {
    display: flex;
    gap: 15px;
    margin-top: 25px;
}

.modal-btn {
    flex: 1;
    padding: 14px 20px;
    border-radius: 10px;
    border: none;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
}

.modal-btn.cancel {
    background: #f0f0f0;
    color: #5a6c7d;
}

.modal-btn.cancel:hover {
    background: #e0e0e0;
}

.modal-btn.confirm {
    background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
    color: #fff;
}

.modal-btn.confirm:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(231, 76, 60, 0.4);
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 80px 20px;
    background: #fff;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
}

.empty-state-icon {
    font-size: 70px;
    margin-bottom: 25px;
    color: #27ae60;
}

.empty-state h3 {
    margin: 0 0 10px;
    color: #2c3e50;
    font-size: 22px;
}

.empty-state p {
    margin: 0;
    color: #7f8c8d;
    font-size: 15px;
}

/* Responsive */
@media (max-width: 768px) {
    .admitted-stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .patient-header {
        flex-direction: column;
        gap: 15px;
    }
    
    .cost-preview-card {
        flex-direction: column;
        gap: 10px;
        text-align: center;
    }
    
    .modal-buttons {
        flex-direction: column;
    }
}
</style>

<!-- Release Confirmation Modal -->
<div class="modal-overlay" id="releaseModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>🏥 রোগী রিলিজ</h3>
            <button class="modal-close" onclick="closeReleaseModal()">×</button>
        </div>
        <div id="releaseDetails"></div>
        <form method="POST" id="releaseForm">
            <input type="hidden" name="action" value="release">
            <input type="hidden" name="booking_id" id="releaseBookingId">
            <div class="modal-buttons">
                <button type="button" class="modal-btn cancel" onclick="closeReleaseModal()">বাতিল</button>
                <button type="submit" class="modal-btn confirm">✓ রিলিজ ও ইনভয়েস</button>
            </div>
        </form>
    </div>
</div>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        
        <!-- Page Header -->
        <div class="page-header" style="margin-bottom: 30px;">
            <h1 style="font-size: 28px; margin: 0 0 8px 0; color: #2c3e50;">
                <span style="margin-right: 10px;">🏥</span>ভর্তিকৃত রোগী
            </h1>
            <p style="margin: 0; color: #7f8c8d;">বর্তমানে ভর্তি থাকা রোগীদের তালিকা এবং প্রয়োজনে রিলিজ করুন</p>
        </div>

        <!-- Success/Error Messages -->
        <?php if(!empty($_GET['error']) || $error): ?>
            <div class="alert alert-error">
                <span class="alert-icon">⚠️</span>
                <span><?= htmlspecialchars($_GET['error'] ?? $error) ?></span>
            </div>
        <?php endif; ?>
        <?php if(!empty($_GET['success']) || $success): ?>
            <div class="alert alert-success">
                <span class="alert-icon">✅</span>
                <span><?= htmlspecialchars($_GET['success'] ?? $success) ?></span>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="admitted-stats-grid">
            <div class="admitted-stat-card">
                <div class="admitted-stat-icon patients">🏥</div>
                <div class="admitted-stat-info">
                    <h3><?= $total_admitted ?></h3>
                    <p>বর্তমানে ভর্তি</p>
                </div>
            </div>
            <div class="admitted-stat-card">
                <div class="admitted-stat-icon revenue">💰</div>
                <div class="admitted-stat-info">
                    <h3>৳<?= number_format($monthly_revenue, 0) ?></h3>
                    <p>এই মাসের আয়</p>
                </div>
            </div>
            <div class="admitted-stat-card">
                <div class="admitted-stat-icon beds">🛏️</div>
                <div class="admitted-stat-info">
                    <h3><?= $total_admitted ?></h3>
                    <p>ব্যবহৃত বেড</p>
                </div>
            </div>
        </div>

        <!-- Patients List -->
        <?php if($admitted_patients && $admitted_patients->num_rows > 0): ?>
            <?php 
            $admitted_patients->data_seek(0);
            while($patient = $admitted_patients->fetch_assoc()): 
                $days = max(1, (int)$patient['days_admitted']);
                $estimated_cost = $days * (float)$patient['cost_per_day'];
                
                $day_class = $days > 14 ? 'critical' : ($days > 7 ? 'warning' : 'normal');
                $card_class = 'border-' . $day_class;
            ?>
            <div class="patient-card <?= $card_class ?>">
                <div class="patient-header">
                    <div class="patient-info-box">
                        <span class="patient-name">👤 <?= htmlspecialchars($patient['patient_name']) ?></span>
                        <span class="patient-phone">📞 <?= htmlspecialchars($patient['patient_phone']) ?></span>
                    </div>
                    <span class="days-badge <?= $day_class ?>">
                        <?= $days > 14 ? '🔴' : ($days > 7 ? '🟡' : '🟢') ?> <?= $days ?> দিন
                    </span>
                </div>
                
                <div class="bed-info-grid">
                    <div class="bed-info-item">
                        <label>বেড নম্বর</label>
                        <span>🛏️ <?= htmlspecialchars($patient['bed_number']) ?></span>
                    </div>
                    <div class="bed-info-item">
                        <label>বেড টাইপ</label>
                        <span><?= htmlspecialchars($patient['bed_type']) ?></span>
                    </div>
                    <div class="bed-info-item">
                        <label>দৈনিক ভাড়া</label>
                        <span>৳<?= number_format($patient['cost_per_day'], 0) ?></span>
                    </div>
                    <div class="bed-info-item">
                        <label>ভর্তির তারিখ</label>
                        <span><?= date("d M, Y", strtotime($patient['admission_date'] ?? $patient['created_at'])) ?></span>
                    </div>
                </div>
                
                <div class="cost-preview-card">
                    <div>
                        <div class="cost-preview-label">আনুমানিক বিল</div>
                        <div style="font-size: 12px; opacity: 0.8;">(<?= $days ?> দিন × ৳<?= number_format($patient['cost_per_day'], 0) ?>)</div>
                    </div>
                    <div class="cost-preview-amount">৳<?= number_format($estimated_cost, 2) ?></div>
                </div>
                
                <?php if($patient['notes']): ?>
                <div class="patient-notes">
                    <strong>📝 নোট:</strong> <?= htmlspecialchars($patient['notes']) ?>
                </div>
                <?php endif; ?>
                
                <button type="button" class="release-btn" onclick="openReleaseModal(<?= $patient['id'] ?>, '<?= htmlspecialchars($patient['patient_name'], ENT_QUOTES) ?>', <?= $days ?>, <?= $patient['cost_per_day'] ?>, <?= $estimated_cost ?>)">
                    🚪 রিলিজ করুন
                </button>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">🏥</div>
                <h3>কোনো ভর্তিকৃত রোগী নেই</h3>
                <p>বর্তমানে আপনার শাখায় কোনো রোগী ভর্তি নেই।</p>
            </div>
        <?php endif; ?>

    </section>
</div>

<script>
function openReleaseModal(bookingId, patientName, days, costPerDay, estimatedCost) {
    document.getElementById('releaseBookingId').value = bookingId;
    document.getElementById('releaseDetails').innerHTML = `
        <div class="modal-details">
            <div class="modal-detail-row">
                <strong>রোগীর নাম</strong>
                <span>${patientName}</span>
            </div>
            <div class="modal-detail-row">
                <strong>মোট থাকা</strong>
                <span>${days} দিন</span>
            </div>
            <div class="modal-detail-row">
                <strong>দৈনিক ভাড়া</strong>
                <span>৳${costPerDay.toLocaleString()}</span>
            </div>
        </div>
        <div class="modal-cost-preview">
            <div class="modal-cost-label">মোট বিল (আনুমানিক)</div>
            <div class="modal-cost-amount">৳${estimatedCost.toLocaleString('en-IN', {minimumFractionDigits: 2})}</div>
        </div>
        <div class="modal-warning">
            ⚠️ রিলিজ করলে স্বয়ংক্রিয়ভাবে ইনভয়েস তৈরি হবে
        </div>
    `;
    document.getElementById('releaseModal').style.display = 'flex';
}

function closeReleaseModal() {
    document.getElementById('releaseModal').style.display = 'none';
}

document.getElementById('releaseModal').addEventListener('click', function(e) {
    if (e.target === this) closeReleaseModal();
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeReleaseModal();
});
</script>

<?php include_once('includes/footer.php'); ?>
