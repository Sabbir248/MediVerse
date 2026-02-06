<?php
// Start session first
if (session_status() === PHP_SESSION_NONE) { session_start(); }

include_once('../includes/db_config.php');

// Security Check
$is_admin = in_array($_SESSION['admin_user_role'] ?? '', ['SuperHospitalAdmin', 'SubHospitalAdmin', 'SystemAdmin']);
if (!$is_admin) {
    echo "<p class='admin-content'>Permission Denied.</p>";
    exit();
}

$invoice_id = (int)($_GET['id'] ?? 0);

// Fetch invoice details
$stmt = $conn->prepare("
    SELECT bi.*, b.user_id, u.full_name as generated_by_name
    FROM bed_invoices bi
    JOIN bookings b ON bi.booking_id = b.id
    LEFT JOIN branch_admins a ON bi.generated_by = a.id
    LEFT JOIN users u ON a.user_id = u.id
    WHERE bi.id = ?
");
$stmt->bind_param("i", $invoice_id);
$stmt->execute();
$invoice = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$invoice) {
    include_once('includes/header.php');
    echo "<div class='admin-main-content'><section class='admin-content'><p class='error-msg'>ইনভয়েস পাওয়া যায়নি।</p></section></div>";
    include_once('includes/footer.php');
    exit();
}

// Handle payment status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_paid'])) {
    $stmt = $conn->prepare("UPDATE bed_invoices SET payment_status = 'Paid', paid_at = NOW() WHERE id = ?");
    $stmt->bind_param("i", $invoice_id);
    $stmt->execute();
    $stmt->close();
    
    header("Location: view_bed_invoice.php?id={$invoice_id}&success=" . urlencode("পেমেন্ট সম্পন্ন হিসেবে চিহ্নিত করা হয়েছে।"));
    exit();
}

include_once('includes/header.php');
?>

<style>
.invoice-container {
    max-width: 800px;
    margin: 0 auto;
    background: white;
    border-radius: 15px;
    box-shadow: 0 5px 30px rgba(0,0,0,0.1);
    overflow: hidden;
}
.invoice-header {
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: white;
    padding: 30px;
    text-align: center;
}
.invoice-header h1 {
    font-size: 28px;
    margin-bottom: 5px;
}
.invoice-header .subtitle {
    opacity: 0.9;
    font-size: 14px;
}
.invoice-number {
    background: rgba(255,255,255,0.2);
    display: inline-block;
    padding: 8px 20px;
    border-radius: 20px;
    margin-top: 15px;
    font-weight: 600;
}

.invoice-body {
    padding: 30px;
}

.invoice-meta {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 2px dashed #eee;
}
.meta-box h4 {
    color: #667eea;
    font-size: 12px;
    text-transform: uppercase;
    margin-bottom: 10px;
}
.meta-box p {
    margin: 5px 0;
    color: #333;
}

.invoice-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 30px;
}
.invoice-table th {
    background: #f8f9fa;
    padding: 12px;
    text-align: left;
    font-size: 13px;
    color: #666;
    text-transform: uppercase;
}
.invoice-table td {
    padding: 15px 12px;
    border-bottom: 1px solid #eee;
}
.invoice-table .text-right {
    text-align: right;
}

.invoice-total {
    background: linear-gradient(135deg, #27ae60, #2ecc71);
    color: white;
    padding: 20px 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.invoice-total .label {
    font-size: 18px;
}
.invoice-total .amount {
    font-size: 32px;
    font-weight: 700;
}

.payment-status {
    display: inline-block;
    padding: 8px 20px;
    border-radius: 20px;
    font-weight: 600;
    font-size: 14px;
}
.status-pending {
    background: #fff3cd;
    color: #856404;
}
.status-paid {
    background: #d4edda;
    color: #155724;
}

.invoice-actions {
    display: flex;
    gap: 15px;
    justify-content: center;
    padding: 30px;
    background: #f8f9fa;
}
.action-btn {
    padding: 12px 25px;
    border-radius: 8px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    border: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
}
.btn-print {
    background: #3498db;
    color: white;
}
.btn-paid {
    background: #27ae60;
    color: white;
}
.btn-back {
    background: #ecf0f1;
    color: #333;
}

.generated-info {
    text-align: center;
    padding: 15px;
    color: #666;
    font-size: 12px;
    border-top: 1px solid #eee;
}

@media print {
    .admin-header, .admin-sidebar, .invoice-actions, .btn-back { display: none !important; }
    .admin-main-content { margin: 0 !important; padding: 0 !important; }
    .admin-content { padding: 0 !important; }
    .invoice-container { box-shadow: none; }
     .success-msg { display: none !important; }
}

@media (max-width: 600px) {
    .invoice-meta { grid-template-columns: 1fr; }
    .invoice-total { flex-direction: column; gap: 10px; text-align: center; }
    .invoice-actions { flex-direction: column; }
}
</style>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <?php if(!empty($_GET['success'])): ?><p class="success-msg"><?= htmlspecialchars($_GET['success']) ?></p><?php endif; ?>
        
        <div class="invoice-container">
            <div class="invoice-header">
                <h1><?= htmlspecialchars($invoice['hospital_name']) ?></h1>
                <p class="subtitle"><?= htmlspecialchars($invoice['branch_name']) ?></p>
                <div class="invoice-number">📋 <?= htmlspecialchars($invoice['invoice_number']) ?></div>
            </div>
            
            <div class="invoice-body">
                <div class="invoice-meta">
                    <div class="meta-box">
                        <h4>রোগীর তথ্য</h4>
                        <p><strong><?= htmlspecialchars($invoice['patient_name']) ?></strong></p>
                        <p>বেড: <?= htmlspecialchars($invoice['bed_number']) ?> (<?= htmlspecialchars($invoice['bed_type']) ?>)</p>
                    </div>
                    <div class="meta-box" style="text-align: right;">
                        <h4>ইনভয়েস তারিখ</h4>
                        <p><?= date("d F, Y", strtotime($invoice['generated_at'])) ?></p>
                        <p><?= date("h:i A", strtotime($invoice['generated_at'])) ?></p>
                        <span class="payment-status <?= $invoice['payment_status'] === 'Paid' ? 'status-paid' : 'status-pending' ?>">
                            <?= $invoice['payment_status'] === 'Paid' ? '✓ পেমেন্ট সম্পন্ন' : '⏳ বকেয়া' ?>
                        </span>
                    </div>
                </div>
                
                <table class="invoice-table">
                    <thead>
                        <tr>
                            <th>বিবরণ</th>
                            <th class="text-right">পরিমাণ</th>
                            <th class="text-right">দর</th>
                            <th class="text-right">মোট</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>
                                <strong>বেড ভাড়া (<?= htmlspecialchars($invoice['bed_type']) ?>)</strong><br>
                                <small style="color: #666;">
                                    ভর্তি: <?= date("d M, Y h:i A", strtotime($invoice['admission_date'])) ?><br>
                                    রিলিজ: <?= date("d M, Y h:i A", strtotime($invoice['release_date'])) ?>
                                </small>
                            </td>
                            <td class="text-right"><?= $invoice['total_days'] ?> দিন</td>
                            <td class="text-right">৳<?= number_format($invoice['cost_per_day'], 2) ?></td>
                            <td class="text-right"><strong>৳<?= number_format($invoice['total_cost'], 2) ?></strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <div class="invoice-total">
                <span class="label">সর্বমোট</span>
                <span class="amount">৳<?= number_format($invoice['total_cost'], 2) ?></span>
            </div>
            
            <div class="generated-info">
                তৈরি করেছেন: <?= htmlspecialchars($invoice['generated_by_name'] ?? 'System') ?> | 
                <?= date("d/m/Y h:i A", strtotime($invoice['generated_at'])) ?>
                <?php if($invoice['payment_status'] === 'Paid' && $invoice['paid_at']): ?>
                <br>পেমেন্ট তারিখ: <?= date("d/m/Y h:i A", strtotime($invoice['paid_at'])) ?>
                <?php endif; ?>
            </div>
            
            <div class="invoice-actions">
                <a href="admitted_patients.php" class="action-btn btn-back"><i class="fas fa-arrow-left"></i> ফিরে যান</a>
                <button onclick="window.print()" class="action-btn btn-print"><i class="fas fa-print"></i> প্রিন্ট করুন</button>
                <?php if($invoice['payment_status'] === 'Pending'): ?>
                <form method="POST" style="display: inline;">
                    <button type="submit" name="mark_paid" class="action-btn btn-paid" onclick="return confirm('পেমেন্ট সম্পন্ন হিসেবে চিহ্নিত করতে চান?')">
                        <i class="fas fa-check"></i> পেমেন্ট সম্পন্ন
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>

<?php include_once('includes/footer.php'); ?>
