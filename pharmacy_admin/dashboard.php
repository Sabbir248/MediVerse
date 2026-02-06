<?php
session_start();
require_once('../includes/db_config.php');

// Check if user is pharmacy admin
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get pharmacy admin details
$stmt = $conn->prepare("
    SELECT pa.*, p.* 
    FROM pharmacy_admins pa
    JOIN pharmacies p ON pa.pharmacy_id = p.id
    WHERE pa.user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$pharmacy_admin = $stmt->get_result()->fetch_assoc();

if (!$pharmacy_admin) {
    die("Access Denied: You are not a pharmacy admin.");
}

$pharmacy_id = $pharmacy_admin['pharmacy_id'];
$pharmacy_name = $pharmacy_admin['name'];

// Get statistics
$stats = [];

// Total medicines in stock
$result = $conn->query("SELECT COUNT(*) as count FROM pharmacy_stock WHERE pharmacy_id = $pharmacy_id");
$stats['total_medicines'] = $result->fetch_assoc()['count'];

// Low stock items
$result = $conn->query("SELECT COUNT(*) as count FROM pharmacy_stock WHERE pharmacy_id = $pharmacy_id AND quantity <= reorder_level");
$stats['low_stock'] = $result->fetch_assoc()['count'];

// Today's sales
$result = $conn->query("SELECT COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total FROM pharmacy_invoices WHERE pharmacy_id = $pharmacy_id AND DATE(created_at) = CURDATE()");
$today = $result->fetch_assoc();
$stats['today_invoices'] = $today['count'];
$stats['today_sales'] = $today['total'];

// Total staff
$result = $conn->query("SELECT COUNT(*) as count FROM pharmacy_staff WHERE pharmacy_id = $pharmacy_id AND status = 'Active'");
$stats['total_staff'] = $result->fetch_assoc()['count'];

// Recent invoices
$recent_invoices = $conn->query("
    SELECT * FROM pharmacy_invoices 
    WHERE pharmacy_id = $pharmacy_id 
    ORDER BY created_at DESC 
    LIMIT 5
");

// Stock alerts
$stock_alerts = $conn->query("
    SELECT * FROM vw_pharmacy_stock_status 
    WHERE pharmacy_id = $pharmacy_id 
    AND stock_status IN ('Low Stock', 'Out of Stock', 'Expiring Soon', 'Expired')
    ORDER BY 
        CASE stock_status
            WHEN 'Out of Stock' THEN 1
            WHEN 'Expired' THEN 2
            WHEN 'Low Stock' THEN 3
            WHEN 'Expiring Soon' THEN 4
        END
    LIMIT 10
");

include_once('includes/header.php');
?>

<div class="dashboard-wrapper">
        <div class="page-header">
            <h1>💊 <?= htmlspecialchars($pharmacy_name) ?></h1>
            <p>Pharmacy Admin Dashboard</p>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card stat-primary">
                <div class="stat-icon"><i class="fas fa-pills"></i></div>
                <div class="stat-info">
                    <h3><?= $stats['total_medicines'] ?></h3>
                    <p>Total Medicines</p>
                </div>
            </div>
            <div class="stat-card stat-warning">
                <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
                <div class="stat-info">
                    <h3><?= $stats['low_stock'] ?></h3>
                    <p>Low Stock Alerts</p>
                </div>
            </div>
            <div class="stat-card stat-success">
                <div class="stat-icon"><i class="fas fa-receipt"></i></div>
                <div class="stat-info">
                    <h3><?= $stats['today_invoices'] ?></h3>
                    <p>Today's Invoices</p>
                </div>
            </div>
            <div class="stat-card stat-info">
                <div class="stat-icon"><i class="fas fa-dollar-sign"></i></div>
                <div class="stat-info">
                    <h3>৳<?= number_format($stats['today_sales'], 2) ?></h3>
                    <p>Today's Sales</p>
                </div>
            </div>
        </div>

        <div class="dashboard-grid">
            <!-- Stock Alerts -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h3><i class="fas fa-bell"></i> Stock Alerts</h3>
                    <a href="medicines.php" class="btn-link">View All</a>
                </div>
                <div class="card-body">
                    <?php if($stock_alerts && $stock_alerts->num_rows > 0): ?>
                        <table class="simple-table">
                            <thead>
                                <tr>
                                    <th>Medicine</th>
                                    <th>Quantity</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($alert = $stock_alerts->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($alert['medicine_name']) ?></strong><br>
                                        <small><?= htmlspecialchars($alert['generic_name']) ?></small>
                                    </td>
                                    <td><?= $alert['quantity'] ?></td>
                                    <td>
                                        <span class="badge badge-<?= 
                                            $alert['stock_status'] === 'Out of Stock' ? 'danger' : 
                                            ($alert['stock_status'] === 'Low Stock' ? 'warning' : 'info') 
                                        ?>">
                                            <?= $alert['stock_status'] ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p class="empty-message">No stock alerts. All good! ✓</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Invoices -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h3><i class="fas fa-file-invoice"></i> Recent Invoices</h3>
                    <a href="invoices.php" class="btn-link">View All</a>
                </div>
                <div class="card-body">
                    <?php if($recent_invoices && $recent_invoices->num_rows > 0): ?>
                        <table class="simple-table">
                            <thead>
                                <tr>
                                    <th>Invoice #</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($inv = $recent_invoices->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($inv['invoice_number']) ?></strong></td>
                                    <td><?= htmlspecialchars($inv['customer_name'] ?? 'Walk-in') ?></td>
                                    <td>৳<?= number_format($inv['total_amount'], 2) ?></td>
                                    <td><?= date('d M, h:i A', strtotime($inv['created_at'])) ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p class="empty-message">No invoices yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <h3>Quick Actions</h3>
            <div class="action-buttons">
                <a href="medicines.php" class="action-btn">
                    <i class="fas fa-pills"></i>
                    <span>Manage Medicines</span>
                </a>
                <a href="staff.php" class="action-btn">
                    <i class="fas fa-users"></i>
                    <span>Manage Staff</span>
                </a>
                <a href="invoices.php" class="action-btn">
                    <i class="fas fa-file-invoice-dollar"></i>
                    <span>View Invoices</span>
                </a>
                <?php if($pharmacy_admin['pharmacy_type'] === 'Outside'): ?>
                <a href="delivery_orders.php" class="action-btn">
                    <i class="fas fa-truck"></i>
                    <span>Delivery Orders</span>
                </a>
                <?php endif; ?>
            </div>
        </div>
</div>

<?php include_once('includes/footer.php'); ?>
