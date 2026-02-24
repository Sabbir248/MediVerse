<?php
session_start();
require_once('../includes/db_config.php');

$user_id = $_SESSION['user_id'] ?? 0;
$stmt = $conn->prepare("SELECT ps.pharmacy_id, p.name FROM pharmacy_staff ps JOIN pharmacies p ON ps.pharmacy_id = p.id WHERE ps.user_id = ? AND ps.status = 'Active'");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$staff_data = $stmt->get_result()->fetch_assoc();

if (!$staff_data) {
    die("Access Denied");
}

$pharmacy_id = $staff_data['pharmacy_id'];

// Fetch Invoices
$inv_stmt = $conn->prepare("
    SELECT id, invoice_number, customer_name, customer_phone, total_amount, created_at 
    FROM pharmacy_invoices 
    WHERE pharmacy_id = ? 
    ORDER BY created_at DESC
");
$inv_stmt->bind_param("i", $pharmacy_id);
$inv_stmt->execute();
$invoices = $inv_stmt->get_result();

include_once('includes/header.php');
?>

<style>
/* Invoices Page Styles */
.invoices-page {
    background: #f8fafc;
    min-height: calc(100vh - 70px);
    padding: 30px;
}

/* Page Header */
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.page-header-info h1 {
    font-size: 28px;
    font-weight: 700;
    color: #1a1a2e;
    margin: 0 0 5px 0;
    display: flex;
    align-items: center;
    gap: 12px;
}

.page-header-info p {
    font-size: 14px;
    color: #718096;
    margin: 0;
}

.btn-back {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 20px;
    background: white;
    color: #5a6c7d;
    text-decoration: none;
    border-radius: 12px;
    font-weight: 600;
    font-size: 14px;
    transition: all 0.3s ease;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
}

.btn-back:hover {
    background: #27ae60;
    color: white;
}

/* Table Container */
.table-container {
    background: white;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
}

/* Data Table */
.data-table {
    width: 100%;
    border-collapse: collapse;
}

.data-table thead {
    background: linear-gradient(135deg, #27ae60 0%, #1e8449 100%);
}

.data-table th {
    padding: 18px 24px;
    text-align: left;
    font-size: 12px;
    font-weight: 700;
    color: white;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.data-table tbody tr {
    border-bottom: 1px solid #f0f0f0;
    transition: all 0.3s ease;
}

.data-table tbody tr:hover {
    background: #f8fafc;
}

.data-table tbody tr:last-child {
    border-bottom: none;
}

.data-table td {
    padding: 18px 24px;
    font-size: 14px;
    color: #1a1a2e;
}

.data-table td strong {
    color: #27ae60;
    font-weight: 700;
}

.data-table .amount {
    font-size: 16px;
    font-weight: 800;
    color: #27ae60;
}

.data-table .date {
    color: #718096;
    font-size: 13px;
}

/* Action Buttons */
.btn-action {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 10px 16px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.3s ease;
}

.btn-view {
    background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
    color: white;
}

.btn-view:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(39, 174, 96, 0.35);
    color: white;
}

/* Status Badge */
.status-badge {
    display: inline-flex;
    align-items: center;
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
}

.status-badge.success {
    background: linear-gradient(135deg, #d4efdf 0%, #a9dfbf 100%);
    color: #27ae60;
}

.status-badge.warning {
    background: linear-gradient(135deg, #fef9e7 0%, #fcf3cf 100%);
    color: #b7950b;
}

.status-badge.danger {
    background: linear-gradient(135deg, #fadbd8 0%, #f5b7b1 100%);
    color: #c0392b;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 60px 40px;
}

.empty-state-icon {
    font-size: 48px;
    margin-bottom: 15px;
}

.empty-state h3 {
    font-size: 20px;
    font-weight: 700;
    color: #1a1a2e;
    margin: 0 0 8px 0;
}

.empty-state p {
    color: #718096;
    margin: 0;
}

/* Responsive */
@media (max-width: 768px) {
    .invoices-page {
        padding: 20px 15px;
    }
    
    .page-header {
        flex-direction: column;
        gap: 15px;
        align-items: flex-start;
    }
    
    .data-table {
        display: block;
        overflow-x: auto;
    }
}
</style>

<div class="invoices-page">
    <!-- Page Header -->
    <div class="page-header">
        <div class="page-header-info">
            <h1>📄 Invoices</h1>
            <p>Sales History - <?= htmlspecialchars($staff_data['name']) ?></p>
        </div>
        <a href="dashboard.php" class="btn-back">
            ← Back to Dashboard
        </a>
    </div>

    <!-- Table Container -->
    <div class="table-container">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Invoice #</th>
                    <th>Customer</th>
                    <th>Mobile</th>
                    <th>Amount</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if($invoices && $invoices->num_rows > 0): ?>
                    <?php while($inv = $invoices->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($inv['invoice_number']) ?></strong></td>
                        <td><?= htmlspecialchars($inv['customer_name'] ?? 'Walk-in') ?></td>
                        <td><?= htmlspecialchars($inv['customer_phone'] ?? 'N/A') ?></td>
                        <td><span class="amount">৳<?= number_format($inv['total_amount'], 2) ?></span></td>
                        <td><span class="date"><?= date('d M, h:i A', strtotime($inv['created_at'])) ?></span></td>
                        <td>
                            <a href="print_invoice.php?invoice_id=<?= $inv['id'] ?>" class="btn-action btn-view" target="_blank">
                                🖨️ Print
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6">
                            <div class="empty-state">
                                <div class="empty-state-icon">📄</div>
                                <h3>No invoices found</h3>
                                <p>Sales invoices will appear here</p>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include_once('includes/footer.php'); ?>
