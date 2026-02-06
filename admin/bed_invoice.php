<?php
include_once('../includes/db_config.php');
include_once('../includes/ActivityLog.php');
include_once('includes/header.php');

if (!isset($_SESSION['admin_user_id']) || !isset($_SESSION['branch_id'])) {
    header("Location: index.php?error=auth");
    exit();
}

$branch_id = $_SESSION['branch_id'];
$admin_user_id = $_SESSION['admin_user_id'];

$error = '';
$success = '';

// Handle discharge action
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['discharge_patient'])) {
    $admission_id = (int)$_POST['admission_id'];
    $additional_charges = floatval($_POST['additional_charges'] ?? 0);
    $discount = floatval($_POST['discount'] ?? 0);
    $notes = trim($_POST['notes'] ?? '');
    
    $conn->begin_transaction();
    try {
        // Get admission details
        $adm_stmt = $conn->prepare("
            SELECT ba.*, b.daily_rate, b.bed_number, bt.type_name as bed_type,
                   u.full_name as patient_name, bk.id as booking_id
            FROM bed_admissions ba
            JOIN beds b ON ba.bed_id = b.id
            JOIN bed_types bt ON b.bed_type_id = bt.id
            JOIN users u ON ba.patient_user_id = u.id
            JOIN bookings bk ON ba.booking_id = bk.id
            WHERE ba.id = ? AND ba.status = 'Admitted'
        ");
        $adm_stmt->bind_param("i", $admission_id);
        $adm_stmt->execute();
        $admission = $adm_stmt->get_result()->fetch_assoc();
        $adm_stmt->close();
        
        if (!$admission) {
            throw new Exception("Invalid admission or already discharged.");
        }
        
        // Calculate days and cost
        $admission_date = new DateTime($admission['admission_date']);
        $discharge_date = new DateTime();
        $total_days = max(1, $discharge_date->diff($admission_date)->days);
        
        $cost_per_day = $admission['cost_per_day'] ?: $admission['daily_rate'];
        $total_cost = $total_days * $cost_per_day;
        $final_amount = $total_cost + $additional_charges - $discount;
        
        // Update admission record
        $update_adm = $conn->prepare("
            UPDATE bed_admissions 
            SET actual_discharge_date = NOW(),
                total_days = ?,
                total_cost = ?,
                additional_charges = ?,
                discount = ?,
                final_amount = ?,
                discharge_approved_by = ?,
                status = 'Discharged',
                notes = ?
            WHERE id = ?
        ");
        $update_adm->bind_param("iddddiis", $total_days, $total_cost, $additional_charges, $discount, $final_amount, $admin_user_id, $notes, $admission_id);
        $update_adm->execute();
        $update_adm->close();
        
        // Update bed status to available
        $update_bed = $conn->prepare("UPDATE beds SET status = 'Available' WHERE id = ?");
        $update_bed->bind_param("i", $admission['bed_id']);
        $update_bed->execute();
        $update_bed->close();
        
        // Generate invoice
        $invoice_number = 'INV-BED-' . date('Ymd') . '-' . str_pad($admission_id, 5, '0', STR_PAD_LEFT);
        
        $inv_stmt = $conn->prepare("
            INSERT INTO invoices (invoice_number, invoice_type, reference_id, reference_type, 
                patient_user_id, branch_id, subtotal, discount, total_amount, 
                paid_amount, due_amount, payment_status, generated_by)
            VALUES (?, 'Bed', ?, 'bed_admissions', ?, ?, ?, ?, ?, 0, ?, 'Pending', ?)
        ");
        $inv_stmt->bind_param("siiiiddddi", $invoice_number, $admission_id, $admission['patient_user_id'], $branch_id, $total_cost, $discount, $final_amount, $final_amount, $admin_user_id);
        $inv_stmt->execute();
        $invoice_id = $conn->insert_id;
        $inv_stmt->close();
        
        // Insert invoice items
        $item_stmt = $conn->prepare("
            INSERT INTO invoice_items (invoice_id, item_name, item_description, quantity, unit_price, total_price)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        // Bed charge item
        $item_name = "Bed Charge - " . $admission['bed_type'] . " (Bed #" . $admission['bed_number'] . ")";
        $item_desc = "Stay from " . $admission_date->format('d M Y') . " to " . $discharge_date->format('d M Y');
        $item_stmt->bind_param("issidd", $invoice_id, $item_name, $item_desc, $total_days, $cost_per_day, $total_cost);
        $item_stmt->execute();
        
        // Additional charges if any
        if ($additional_charges > 0) {
            $add_name = "Additional Charges";
            $add_desc = "Additional services and charges";
            $qty = 1;
            $item_stmt->bind_param("issidd", $invoice_id, $add_name, $add_desc, $qty, $additional_charges, $additional_charges);
            $item_stmt->execute();
        }
        $item_stmt->close();
        
        // Log activity
        if (class_exists('ActivityLog')) {
            $activityLog = new ActivityLog($conn, $admin_user_id);
            $activityLog->log('BED_MANAGEMENT', 'PATIENT_DISCHARGED', 
                "Patient {$admission['patient_name']} discharged from bed #{$admission['bed_number']}", 
                'bed_admissions', $admission_id, 'Success', [
                    'total_days' => $total_days,
                    'total_cost' => $total_cost,
                    'final_amount' => $final_amount,
                    'invoice_number' => $invoice_number
                ]);
        }
        
        $conn->commit();
        $success = "Patient discharged successfully! Invoice #$invoice_number generated. Total: ৳" . number_format($final_amount, 2);
        
    } catch (Exception $e) {
        $conn->rollback();
        $error = $e->getMessage();
    }
}

// Handle payment update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_payment'])) {
    $invoice_id = (int)$_POST['invoice_id'];
    $paid_amount = floatval($_POST['paid_amount']);
    $payment_method = $_POST['payment_method'];
    
    $inv_check = $conn->prepare("SELECT total_amount, paid_amount FROM invoices WHERE id = ?");
    $inv_check->bind_param("i", $invoice_id);
    $inv_check->execute();
    $inv_data = $inv_check->get_result()->fetch_assoc();
    $inv_check->close();
    
    if ($inv_data) {
        $new_paid = $inv_data['paid_amount'] + $paid_amount;
        $new_due = $inv_data['total_amount'] - $new_paid;
        $status = 'Partial';
        if ($new_due <= 0) {
            $status = 'Paid';
            $new_due = 0;
        }
        
        $update_inv = $conn->prepare("UPDATE invoices SET paid_amount = ?, due_amount = ?, payment_status = ?, payment_method = ? WHERE id = ?");
        $update_inv->bind_param("ddssi", $new_paid, $new_due, $status, $payment_method, $invoice_id);
        if ($update_inv->execute()) {
            $success = "Payment updated successfully!";
        }
        $update_inv->close();
    }
}

// Fetch current admissions
$admissions = [];
$adm_query = $conn->prepare("
    SELECT ba.*, b.bed_number, bt.type_name as bed_type, b.daily_rate,
           u.full_name as patient_name, u.phone as patient_phone,
           DATEDIFF(NOW(), ba.admission_date) as days_so_far,
           (DATEDIFF(NOW(), ba.admission_date) + 1) * COALESCE(ba.cost_per_day, b.daily_rate) as running_cost
    FROM bed_admissions ba
    JOIN beds b ON ba.bed_id = b.id
    JOIN bed_types bt ON b.bed_type_id = bt.id
    JOIN users u ON ba.patient_user_id = u.id
    JOIN bookings bk ON ba.booking_id = bk.id
    JOIN hospital_branches hb ON b.branch_id = hb.id
    WHERE hb.id = ? AND ba.status = 'Admitted'
    ORDER BY ba.admission_date ASC
");
$adm_query->bind_param("i", $branch_id);
$adm_query->execute();
$admissions = $adm_query->get_result()->fetch_all(MYSQLI_ASSOC);
$adm_query->close();

// Fetch recent invoices
$invoices = [];
$inv_query = $conn->prepare("
    SELECT i.*, u.full_name as patient_name
    FROM invoices i
    JOIN users u ON i.patient_user_id = u.id
    WHERE i.branch_id = ? AND i.invoice_type = 'Bed'
    ORDER BY i.created_at DESC
    LIMIT 20
");
$inv_query->bind_param("i", $branch_id);
$inv_query->execute();
$invoices = $inv_query->get_result()->fetch_all(MYSQLI_ASSOC);
$inv_query->close();
?>

<style>
.bed-invoice-container { max-width: 1400px; margin: 0 auto; }
.section-card {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 25px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
}
.section-card h3 {
    margin-top: 0;
    display: flex;
    align-items: center;
    gap: 10px;
    color: #2c3e50;
    border-bottom: 2px solid #3498db;
    padding-bottom: 10px;
}
.admissions-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 20px;
}
.admission-card {
    background: linear-gradient(135deg, #f8f9fa, #fff);
    border-radius: 10px;
    padding: 20px;
    border-left: 4px solid #3498db;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}
.admission-card .patient-name {
    font-size: 18px;
    font-weight: bold;
    color: #2c3e50;
    margin-bottom: 5px;
}
.admission-card .bed-info {
    color: #666;
    font-size: 14px;
    margin-bottom: 15px;
}
.admission-card .stats-row {
    display: flex;
    gap: 15px;
    margin-bottom: 15px;
}
.stat-box {
    flex: 1;
    background: #e8f4fd;
    padding: 10px;
    border-radius: 6px;
    text-align: center;
}
.stat-box .value {
    font-size: 24px;
    font-weight: bold;
    color: #2c3e50;
}
.stat-box .label {
    font-size: 12px;
    color: #666;
}
.stat-box.cost { background: #ffeaa7; }
.stat-box.cost .value { color: #d35400; }
.btn-discharge {
    background: linear-gradient(135deg, #e74c3c, #c0392b);
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 6px;
    cursor: pointer;
    width: 100%;
}
.btn-discharge:hover { background: linear-gradient(135deg, #c0392b, #a93226); }

.invoices-table {
    width: 100%;
    border-collapse: collapse;
}
.invoices-table th, .invoices-table td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #eee;
}
.invoices-table th { background: #f8f9fa; font-weight: 600; }
.invoices-table tr:hover { background: #f8f9fa; }
.status-badge {
    padding: 4px 12px;
    border-radius: 15px;
    font-size: 12px;
    font-weight: 600;
}
.status-Pending { background: #f39c12; color: white; }
.status-Partial { background: #3498db; color: white; }
.status-Paid { background: #27ae60; color: white; }

/* Discharge Modal */
.modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); }
.modal.active { display: flex; align-items: center; justify-content: center; }
.modal-content {
    background: white;
    border-radius: 12px;
    padding: 30px;
    max-width: 500px;
    width: 90%;
    max-height: 90vh;
    overflow-y: auto;
}
.modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.modal-header h3 { margin: 0; }
.modal-close { background: none; border: none; font-size: 24px; cursor: pointer; color: #999; }
.form-group { margin-bottom: 15px; }
.form-group label { display: block; margin-bottom: 5px; font-weight: 600; }
.form-group input, .form-group textarea, .form-group select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; }
.summary-box {
    background: #e8f4fd;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 15px;
}
.summary-row { display: flex; justify-content: space-between; margin-bottom: 8px; }
.summary-row.total { font-weight: bold; font-size: 18px; border-top: 2px solid #3498db; padding-top: 10px; margin-top: 10px; }

@media (max-width: 768px) {
    .admissions-grid { grid-template-columns: 1fr; }
    .stat-box .value { font-size: 18px; }
}
</style>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1><i class="fas fa-bed"></i> বেড রিলিজ ও ইনভয়েস</h1>
        
        <div class="bed-invoice-container">
            <?php if($success): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $success ?></div><?php endif; ?>
            <?php if($error): ?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div><?php endif; ?>
            
            <!-- Current Admissions -->
            <div class="section-card">
                <h3><i class="fas fa-procedures"></i> বর্তমানে ভর্তি রোগীসমূহ (<?= count($admissions) ?>)</h3>
                
                <?php if (!empty($admissions)): ?>
                <div class="admissions-grid">
                    <?php foreach ($admissions as $adm): ?>
                    <div class="admission-card">
                        <div class="patient-name"><i class="fas fa-user"></i> <?= htmlspecialchars($adm['patient_name']) ?></div>
                        <div class="bed-info">
                            <i class="fas fa-bed"></i> Bed #<?= $adm['bed_number'] ?> (<?= $adm['bed_type'] ?>) 
                            | <i class="fas fa-phone"></i> <?= htmlspecialchars($adm['patient_phone']) ?>
                        </div>
                        <div class="stats-row">
                            <div class="stat-box">
                                <div class="value"><?= max(1, $adm['days_so_far'] + 1) ?></div>
                                <div class="label">দিন</div>
                            </div>
                            <div class="stat-box">
                                <div class="value">৳<?= number_format($adm['cost_per_day'] ?: $adm['daily_rate']) ?></div>
                                <div class="label">প্রতিদিন</div>
                            </div>
                            <div class="stat-box cost">
                                <div class="value">৳<?= number_format($adm['running_cost']) ?></div>
                                <div class="label">মোট খরচ</div>
                            </div>
                        </div>
                        <div style="font-size: 13px; color: #666; margin-bottom: 10px;">
                            <i class="fas fa-calendar"></i> ভর্তি: <?= date('d M Y, h:i A', strtotime($adm['admission_date'])) ?>
                        </div>
                        <button class="btn-discharge" onclick="openDischargeModal(<?= htmlspecialchars(json_encode($adm)) ?>)">
                            <i class="fas fa-sign-out-alt"></i> রিলিজ ও ইনভয়েস তৈরি
                        </button>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <p style="text-align: center; color: #999; padding: 40px;"><i class="fas fa-info-circle"></i> বর্তমানে কোন রোগী ভর্তি নেই।</p>
                <?php endif; ?>
            </div>
            
            <!-- Recent Invoices -->
            <div class="section-card">
                <h3><i class="fas fa-file-invoice-dollar"></i> সাম্প্রতিক ইনভয়েস</h3>
                
                <?php if (!empty($invoices)): ?>
                <div style="overflow-x: auto;">
                    <table class="invoices-table">
                        <thead>
                            <tr>
                                <th>ইনভয়েস নং</th>
                                <th>রোগী</th>
                                <th>তারিখ</th>
                                <th>মোট</th>
                                <th>পরিশোধিত</th>
                                <th>বাকি</th>
                                <th>স্ট্যাটাস</th>
                                <th>অ্যাকশন</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($invoices as $inv): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($inv['invoice_number']) ?></strong></td>
                                <td><?= htmlspecialchars($inv['patient_name']) ?></td>
                                <td><?= date('d M Y', strtotime($inv['invoice_date'])) ?></td>
                                <td>৳<?= number_format($inv['total_amount'], 2) ?></td>
                                <td>৳<?= number_format($inv['paid_amount'], 2) ?></td>
                                <td>৳<?= number_format($inv['due_amount'], 2) ?></td>
                                <td><span class="status-badge status-<?= $inv['payment_status'] ?>"><?= $inv['payment_status'] ?></span></td>
                                <td>
                                    <?php if ($inv['payment_status'] != 'Paid'): ?>
                                    <button class="btn btn-sm btn-primary" onclick="openPaymentModal(<?= $inv['id'] ?>, <?= $inv['due_amount'] ?>)">
                                        <i class="fas fa-money-bill"></i> পেমেন্ট
                                    </button>
                                    <?php endif; ?>
                                    <a href="print_invoice.php?id=<?= $inv['id'] ?>" target="_blank" class="btn btn-sm btn-secondary">
                                        <i class="fas fa-print"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p style="text-align: center; color: #999; padding: 40px;"><i class="fas fa-info-circle"></i> কোন ইনভয়েস নেই।</p>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>

<!-- Discharge Modal -->
<div class="modal" id="dischargeModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-sign-out-alt"></i> রোগী রিলিজ করুন</h3>
            <button class="modal-close" onclick="closeDischargeModal()">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="admission_id" id="discharge_admission_id">
            
            <div class="summary-box">
                <div class="summary-row">
                    <span>রোগী:</span>
                    <strong id="d_patient_name"></strong>
                </div>
                <div class="summary-row">
                    <span>বেড:</span>
                    <span id="d_bed_info"></span>
                </div>
                <div class="summary-row">
                    <span>মোট দিন:</span>
                    <span id="d_total_days"></span>
                </div>
                <div class="summary-row">
                    <span>প্রতিদিন খরচ:</span>
                    <span id="d_daily_rate"></span>
                </div>
                <div class="summary-row">
                    <span>বেড চার্জ:</span>
                    <span id="d_bed_charge"></span>
                </div>
            </div>
            
            <div class="form-group">
                <label>অতিরিক্ত চার্জ (৳)</label>
                <input type="number" name="additional_charges" id="d_additional" value="0" min="0" step="0.01" onchange="calculateTotal()">
            </div>
            
            <div class="form-group">
                <label>ডিসকাউন্ট (৳)</label>
                <input type="number" name="discount" id="d_discount" value="0" min="0" step="0.01" onchange="calculateTotal()">
            </div>
            
            <div class="summary-box" style="background: #d4edda;">
                <div class="summary-row total">
                    <span>মোট পরিশোধযোগ্য:</span>
                    <strong id="d_final_amount">৳0</strong>
                </div>
            </div>
            
            <div class="form-group">
                <label>নোট (ঐচ্ছিক)</label>
                <textarea name="notes" rows="2" placeholder="কোন মন্তব্য থাকলে..."></textarea>
            </div>
            
            <button type="submit" name="discharge_patient" class="btn-discharge" style="margin-top: 15px;">
                <i class="fas fa-check-circle"></i> রিলিজ ও ইনভয়েস জেনারেট করুন
            </button>
        </form>
    </div>
</div>

<!-- Payment Modal -->
<div class="modal" id="paymentModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-money-bill"></i> পেমেন্ট আপডেট</h3>
            <button class="modal-close" onclick="closePaymentModal()">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="invoice_id" id="payment_invoice_id">
            
            <div class="form-group">
                <label>বাকি পরিমাণ</label>
                <input type="text" id="p_due_amount" disabled>
            </div>
            
            <div class="form-group">
                <label>পরিশোধের পরিমাণ (৳)</label>
                <input type="number" name="paid_amount" required min="1" step="0.01">
            </div>
            
            <div class="form-group">
                <label>পেমেন্ট মেথড</label>
                <select name="payment_method" required>
                    <option value="Cash">Cash</option>
                    <option value="Card">Card</option>
                    <option value="bKash">bKash</option>
                    <option value="Nagad">Nagad</option>
                    <option value="Bank Transfer">Bank Transfer</option>
                </select>
            </div>
            
            <button type="submit" name="update_payment" class="btn btn-primary" style="width: 100%;">
                <i class="fas fa-check"></i> পেমেন্ট সংরক্ষণ করুন
            </button>
        </form>
    </div>
</div>

<script>
let currentAdmission = null;

function openDischargeModal(admission) {
    currentAdmission = admission;
    document.getElementById('discharge_admission_id').value = admission.id;
    document.getElementById('d_patient_name').textContent = admission.patient_name;
    document.getElementById('d_bed_info').textContent = `Bed #${admission.bed_number} (${admission.bed_type})`;
    
    const days = Math.max(1, parseInt(admission.days_so_far) + 1);
    const dailyRate = parseFloat(admission.cost_per_day) || parseFloat(admission.daily_rate);
    const bedCharge = days * dailyRate;
    
    document.getElementById('d_total_days').textContent = days + ' দিন';
    document.getElementById('d_daily_rate').textContent = '৳' + dailyRate.toLocaleString();
    document.getElementById('d_bed_charge').textContent = '৳' + bedCharge.toLocaleString();
    
    document.getElementById('d_additional').value = 0;
    document.getElementById('d_discount').value = 0;
    calculateTotal();
    
    document.getElementById('dischargeModal').classList.add('active');
}

function closeDischargeModal() {
    document.getElementById('dischargeModal').classList.remove('active');
    currentAdmission = null;
}

function calculateTotal() {
    if (!currentAdmission) return;
    
    const days = Math.max(1, parseInt(currentAdmission.days_so_far) + 1);
    const dailyRate = parseFloat(currentAdmission.cost_per_day) || parseFloat(currentAdmission.daily_rate);
    const bedCharge = days * dailyRate;
    const additional = parseFloat(document.getElementById('d_additional').value) || 0;
    const discount = parseFloat(document.getElementById('d_discount').value) || 0;
    const total = bedCharge + additional - discount;
    
    document.getElementById('d_final_amount').textContent = '৳' + total.toLocaleString(undefined, {minimumFractionDigits: 2});
}

function openPaymentModal(invoiceId, dueAmount) {
    document.getElementById('payment_invoice_id').value = invoiceId;
    document.getElementById('p_due_amount').value = '৳' + dueAmount.toLocaleString(undefined, {minimumFractionDigits: 2});
    document.getElementById('paymentModal').classList.add('active');
}

function closePaymentModal() {
    document.getElementById('paymentModal').classList.remove('active');
}

// Close modals on outside click
document.querySelectorAll('.modal').forEach(modal => {
    modal.addEventListener('click', function(e) {
        if (e.target === this) {
            this.classList.remove('active');
        }
    });
});
</script>

<?php include_once('includes/footer.php'); ?>
