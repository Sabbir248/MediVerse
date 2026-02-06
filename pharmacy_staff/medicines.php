<?php
session_start();
require_once('../includes/db_config.php');

$user_id = $_SESSION['user_id'] ?? 0;
$stmt = $conn->prepare("SELECT ps.*, p.* FROM pharmacy_staff ps JOIN pharmacies p ON ps.pharmacy_id = p.id WHERE ps.user_id = ? AND ps.status = 'Active'");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$staff_data = $stmt->get_result()->fetch_assoc();

if (!$staff_data) {
    die("Access Denied");
}

$pharmacy_id = $staff_data['pharmacy_id'];

// Fetch Stock
$stock = $conn->query("
    SELECT ps.*, m.name, m.generic_name, m.category, m.strength, m.unit_type,
           CASE 
               WHEN ps.quantity <= 0 THEN 'Out of Stock'
               WHEN ps.quantity <= ps.reorder_level THEN 'Low Stock'
               WHEN ps.expiry_date <= CURDATE() THEN 'Expired'
               ELSE 'Available'
           END AS stock_status
    FROM pharmacy_stock ps
    JOIN medicines m ON ps.medicine_id = m.id
    WHERE ps.pharmacy_id = $pharmacy_id
    ORDER BY m.name
");

include_once('includes/header.php');
?>

<style>
/* Medicines Stock Page Styles */
.medicines-page {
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
    vertical-align: middle;
}

.data-table td strong {
    font-weight: 700;
    color: #1a1a2e;
}

.data-table td small {
    display: block;
    color: #718096;
    font-size: 12px;
    margin-top: 4px;
}

.data-table .category {
    background: #e3f2fd;
    color: #1565c0;
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
}

.data-table .batch {
    font-family: monospace;
    background: #f8fafc;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
}

.data-table .price {
    font-weight: 700;
    color: #27ae60;
}

/* Status Badge */
.badge {
    display: inline-flex;
    align-items: center;
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
}

.badge-success {
    background: linear-gradient(135deg, #d4efdf 0%, #a9dfbf 100%);
    color: #27ae60;
}

.badge-warning {
    background: linear-gradient(135deg, #fef9e7 0%, #fcf3cf 100%);
    color: #b7950b;
}

.badge-danger {
    background: linear-gradient(135deg, #fadbd8 0%, #f5b7b1 100%);
    color: #c0392b;
}

.badge-info {
    background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
    color: #1565c0;
}

/* Quantity Badge */
.qty-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 14px;
    background: #f8fafc;
    border-radius: 10px;
    font-weight: 700;
}

.qty-badge.low {
    background: linear-gradient(135deg, #fadbd8 0%, #f5b7b1 100%);
    color: #c0392b;
}

.qty-badge.normal {
    background: linear-gradient(135deg, #d4efdf 0%, #a9dfbf 100%);
    color: #27ae60;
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
    .medicines-page {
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

<div class="medicines-page">
    <!-- Page Header -->
    <div class="page-header">
        <div class="page-header-info">
            <h1>💊 Medicine Stock</h1>
            <p><?= htmlspecialchars($staff_data['name']) ?> - Inventory Management</p>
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
                    <th>Medicine Name</th>
                    <th>Category</th>
                    <th>Batch</th>
                    <th>Quantity</th>
                    <th>Price</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if($stock && $stock->num_rows > 0): ?>
                    <?php while($s = $stock->fetch_assoc()): 
                        $status_class = '';
                        if ($s['stock_status'] === 'Out of Stock') $status_class = 'badge-danger';
                        elseif ($s['stock_status'] === 'Low Stock') $status_class = 'badge-warning';
                        elseif ($s['stock_status'] === 'Expired') $status_class = 'badge-info';
                        else $status_class = 'badge-success';
                        
                        $qty_class = '';
                        if ($s['stock_status'] === 'Low Stock' || $s['stock_status'] === 'Out of Stock') $qty_class = 'low';
                        else $qty_class = 'normal';
                    ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($s['name']) ?></strong>
                            <small><?= htmlspecialchars($s['generic_name']) ?> - <?= htmlspecialchars($s['strength']) ?></small>
                        </td>
                        <td><span class="category"><?= htmlspecialchars($s['category']) ?></span></td>
                        <td><span class="batch"><?= htmlspecialchars($s['batch_number']) ?></span></td>
                        <td>
                            <span class="qty-badge <?= $qty_class ?>">
                                <?= $s['quantity'] ?> <?= $s['unit_type'] ?>
                            </span>
                        </td>
                        <td><span class="price">৳<?= number_format($s['price_per_piece'], 2) ?></span></td>
                        <td><span class="badge <?= $status_class ?>"><?= $s['stock_status'] ?></span></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6">
                            <div class="empty-state">
                                <div class="empty-state-icon">💊</div>
                                <h3>No medicines in stock</h3>
                                <p>Medicine inventory will appear here</p>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include_once('includes/footer.php'); ?>
