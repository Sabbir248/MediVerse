<?php
session_start();
require_once('../includes/db_config.php');

// Check pharmacy staff access
$user_id = $_SESSION['user_id'] ?? 0;
$stmt = $conn->prepare("SELECT ps.*, p.* FROM pharmacy_staff ps JOIN pharmacies p ON ps.pharmacy_id = p.id WHERE ps.user_id = ? AND ps.status = 'Active'");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$staff_data = $stmt->get_result()->fetch_assoc();

if (!$staff_data) {
    die("Access Denied");
}

$pharmacy_id = $staff_data['pharmacy_id'];
$pharmacy_name = $staff_data['name'];

// Get user details
$stmt = $conn->prepare("SELECT u.full_name, u.profile_image FROM users u WHERE u.id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();
$user_full_name = $user_data['full_name'] ?? 'Staff';
$profile_image = $user_data['profile_image'] ?? '';

// Get Stats
$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));
$stats = [];

// Today's Sales (prepared statement + range comparison instead of DATE())
$sales_stmt = $conn->prepare("SELECT COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total FROM pharmacy_invoices WHERE pharmacy_id = ? AND created_at >= ? AND created_at < ?");
$sales_stmt->bind_param("iss", $pharmacy_id, $today, $tomorrow);
$sales_stmt->execute();
$sales_data = $sales_stmt->get_result()->fetch_assoc();
$stats['today_invoices'] = $sales_data['count'];
$stats['today_sales'] = $sales_data['total'];
$sales_stmt->close();

// Stock Stats (2 COUNTs merged into 1 query)
$stock_stmt = $conn->prepare("SELECT SUM(quantity > 0) as total_medicines, SUM(quantity <= reorder_level) as low_stock FROM pharmacy_stock WHERE pharmacy_id = ?");
$stock_stmt->bind_param("i", $pharmacy_id);
$stock_stmt->execute();
$stock_data = $stock_stmt->get_result()->fetch_assoc();
$stats['total_medicines'] = $stock_data['total_medicines'] ?? 0;
$stats['low_stock'] = $stock_data['low_stock'] ?? 0;
$stock_stmt->close();

// Pending Orders
$orders_stmt = $conn->prepare("SELECT COUNT(*) as count FROM pharmacy_orders WHERE pharmacy_id = ? AND status = 'Pending'");
$orders_stmt->bind_param("i", $pharmacy_id);
$orders_stmt->execute();
$stats['pending_orders'] = $orders_stmt->get_result()->fetch_assoc()['count'];
$orders_stmt->close();

// Recent Invoices (SELECT specific columns instead of *)
$inv_stmt = $conn->prepare("SELECT id, invoice_number, total_amount, created_at FROM pharmacy_invoices WHERE pharmacy_id = ? ORDER BY created_at DESC LIMIT 5");
$inv_stmt->bind_param("i", $pharmacy_id);
$inv_stmt->execute();
$recent_invoices = $inv_stmt->get_result();

// Recent Orders (SELECT specific columns instead of *)
$ord_stmt = $conn->prepare("SELECT id, status, total_amount, created_at FROM pharmacy_orders WHERE pharmacy_id = ? ORDER BY created_at DESC LIMIT 5");
$ord_stmt->bind_param("i", $pharmacy_id);
$ord_stmt->execute();
$recent_orders = $ord_stmt->get_result();

include_once('includes/header.php');
?>

<style>
/* Pharmacy Staff Dashboard Styles */
.dashboard-content {
    padding: 30px;
    background: #f8fafc;
    min-height: calc(100vh - 70px);
}

/* Welcome Section */
.welcome-section {
    background: linear-gradient(135deg, #27ae60 0%, #1e8449 100%);
    border-radius: 20px;
    padding: 30px;
    margin-bottom: 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: relative;
    overflow: hidden;
    color: white;
}

.welcome-section::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -10%;
    width: 300px;
    height: 300px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 50%;
}

.welcome-text h1 {
    font-size: 28px;
    font-weight: 700;
    margin: 0 0 8px 0;
}

.welcome-text p {
    margin: 0;
    opacity: 0.9;
    font-size: 15px;
}

.welcome-actions {
    display: flex;
    gap: 12px;
    position: relative;
    z-index: 1;
}

.btn-new-sale {
    padding: 14px 24px;
    background: white;
    color: #27ae60;
    border: none;
    border-radius: 12px;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 8px;
}

.btn-new-sale:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(255, 255, 255, 0.3);
}

/* Stats Grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    border-radius: 18px;
    padding: 24px;
    display: flex;
    align-items: center;
    gap: 18px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 4px;
    height: 100%;
}

.stat-card.primary::before { background: #27ae60; }
.stat-card.success::before { background: #3498db; }
.stat-card.warning::before { background: #f39c12; }
.stat-card.danger::before { background: #e74c3c; }

.stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
}

.stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
}

.stat-card.primary .stat-icon {
    background: linear-gradient(135deg, #d4efdf 0%, #a9dfbf 100%);
    color: #27ae60;
}

.stat-card.success .stat-icon {
    background: linear-gradient(135deg, #d6eaf8 0%, #aed6f1 100%);
    color: #3498db;
}

.stat-card.warning .stat-icon {
    background: linear-gradient(135deg, #fef9e7 0%, #fcf3cf 100%);
    color: #f39c12;
}

.stat-card.danger .stat-icon {
    background: linear-gradient(135deg, #fadbd8 0%, #f5b7b1 100%);
    color: #e74c3c;
}

.stat-info h3 {
    font-size: 26px;
    font-weight: 800;
    color: #1a1a2e;
    margin: 0 0 4px 0;
}

.stat-info p {
    font-size: 13px;
    color: #718096;
    margin: 0;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* Dashboard Grid */
.dashboard-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
    gap: 25px;
}

.dashboard-card {
    background: white;
    border-radius: 18px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
    overflow: hidden;
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 24px;
    border-bottom: 1px solid #f0f0f0;
}

.card-header h3 {
    font-size: 17px;
    font-weight: 700;
    color: #1a1a2e;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.card-header h3 i {
    color: #27ae60;
}

.btn-link {
    color: #27ae60;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    padding: 8px 14px;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.btn-link:hover {
    background: #e8f5e9;
}

.card-body {
    padding: 0;
}

/* Table */
.simple-table {
    width: 100%;
    border-collapse: collapse;
}

.simple-table th {
    padding: 14px 24px;
    text-align: left;
    font-size: 12px;
    font-weight: 700;
    color: #718096;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    background: #f8fafc;
}

.simple-table td {
    padding: 16px 24px;
    font-size: 14px;
    color: #1a1a2e;
    border-bottom: 1px solid #f0f0f0;
}

.simple-table tr:last-child td {
    border-bottom: none;
}

.simple-table tr:hover {
    background: #f8fafc;
}

.invoice-link {
    color: #27ae60;
    font-weight: 600;
    text-decoration: none;
}

.invoice-link:hover {
    text-decoration: underline;
}

.amount {
    font-weight: 700;
    color: #27ae60;
}

.status-badge {
    display: inline-block;
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
}

.status-badge.pending {
    background: linear-gradient(135deg, #fef9e7 0%, #fcf3cf 100%);
    color: #b7950b;
}

.status-badge.completed {
    background: linear-gradient(135deg, #d4efdf 0%, #a9dfbf 100%);
    color: #27ae60;
}

.status-badge.cancelled {
    background: linear-gradient(135deg, #fadbd8 0%, #f5b7b1 100%);
    color: #c0392b;
}

.time {
    color: #718096;
    font-size: 13px;
}

/* Quick Actions */
.quick-actions-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 15px;
    padding: 20px 24px;
}

.quick-action-btn {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
    padding: 20px 15px;
    background: #f8fafc;
    border-radius: 14px;
    text-decoration: none;
    transition: all 0.3s ease;
    border: 2px solid transparent;
}

.quick-action-btn:hover {
    background: white;
    border-color: #27ae60;
    transform: translateY(-2px);
    box-shadow: 0 5px 20px rgba(39, 174, 96, 0.15);
}

.quick-action-btn i {
    font-size: 24px;
    color: #27ae60;
}

.quick-action-btn span {
    font-size: 13px;
    font-weight: 600;
    color: #1a1a2e;
}

/* Responsive */
@media (max-width: 768px) {
    .dashboard-content {
        padding: 20px 15px;
    }
    
    .welcome-section {
        flex-direction: column;
        text-align: center;
        gap: 20px;
    }
    
    .welcome-text h1 {
        font-size: 24px;
    }
    
    .welcome-actions {
        width: 100%;
        justify-content: center;
    }
    
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .dashboard-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 480px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="dashboard-content">
    <!-- Welcome Section -->
    <div class="welcome-section">
        <div class="welcome-text">
            <h1>👋 Hello, <?= htmlspecialchars($user_full_name) ?>!</h1>
            <p>Welcome to <?= htmlspecialchars($pharmacy_name) ?> Staff Panel</p>
        </div>
        <div class="welcome-actions">
            <a href="pos.php" class="btn-new-sale">
                <i class="fas fa-cash-register"></i>
                New Sale
            </a>
        </div>
    </div>

    <!-- Stats Grid -->
    <div class="stats-grid">
        <div class="stat-card primary">
            <div class="stat-icon">
                <i class="fas fa-file-invoice-dollar"></i>
            </div>
            <div class="stat-info">
                <h3><?= $stats['today_invoices'] ?></h3>
                <p>Today's Invoices</p>
            </div>
        </div>
        
        <div class="stat-card success">
            <div class="stat-icon">
                <i class="fas fa-coins"></i>
            </div>
            <div class="stat-info">
                <h3>৳<?= number_format($stats['today_sales'], 0) ?></h3>
                <p>Today's Sales</p>
            </div>
        </div>
        
        <div class="stat-card warning">
            <div class="stat-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-info">
                <h3><?= $stats['low_stock'] ?></h3>
                <p>Low Stock Items</p>
            </div>
        </div>
        
        <div class="stat-card danger">
            <div class="stat-icon">
                <i class="fas fa-clipboard-list"></i>
            </div>
            <div class="stat-info">
                <h3><?= $stats['pending_orders'] ?></h3>
                <p>Pending Orders</p>
            </div>
        </div>
    </div>

    <!-- Dashboard Grid -->
    <div class="dashboard-grid">
        <!-- Recent Sales -->
        <div class="dashboard-card">
            <div class="card-header">
                <h3><i class="fas fa-shopping-cart"></i> Recent Sales</h3>
                <a href="invoices.php" class="btn-link">View All →</a>
            </div>
            <div class="card-body">
                <table class="simple-table">
                    <thead>
                        <tr>
                            <th>Invoice</th>
                            <th>Amount</th>
                            <th>Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($recent_invoices && $recent_invoices->num_rows > 0): ?>
                            <?php while($inv = $recent_invoices->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <a href="print_invoice.php?id=<?= $inv['id'] ?>" class="invoice-link" target="_blank">
                                        <?= htmlspecialchars($inv['invoice_number']) ?>
                                    </a>
                                </td>
                                <td class="amount">৳<?= number_format($inv['total_amount'], 2) ?></td>
                                <td class="time"><?= date('h:i A', strtotime($inv['created_at'])) ?></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" style="text-align: center; color: #718096; padding: 30px;">No sales today</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Orders -->
        <div class="dashboard-card">
            <div class="card-header">
                <h3><i class="fas fa-truck"></i> Recent Orders</h3>
                <a href="delivery_requests.php" class="btn-link">View All →</a>
            </div>
            <div class="card-body">
                <table class="simple-table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Status</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($recent_orders && $recent_orders->num_rows > 0): ?>
                            <?php while($order = $recent_orders->fetch_assoc()): ?>
                            <tr>
                                <td>#<?= $order['id'] ?></td>
                                <td>
                                    <span class="status-badge <?= strtolower($order['status']) ?>">
                                        <?= htmlspecialchars($order['status']) ?>
                                    </span>
                                </td>
                                <td class="amount">৳<?= number_format($order['total_amount'], 2) ?></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" style="text-align: center; color: #718096; padding: 30px;">No recent orders</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="dashboard-card" style="grid-column: 1 / -1;">
            <div class="card-header">
                <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
            </div>
            <div class="quick-actions-grid">
                <a href="pos.php" class="quick-action-btn">
                    <i class="fas fa-cash-register"></i>
                    <span>New Sale</span>
                </a>
                <a href="medicines.php" class="quick-action-btn">
                    <i class="fas fa-pills"></i>
                    <span>Medicines</span>
                </a>
                <a href="invoices.php" class="quick-action-btn">
                    <i class="fas fa-file-invoice"></i>
                    <span>Invoices</span>
                </a>
                <a href="profile.php" class="quick-action-btn">
                    <i class="fas fa-user"></i>
                    <span>Profile</span>
                </a>
            </div>
        </div>
    </div>
</div>

<?php include_once('includes/footer.php'); ?>
