<?php
session_start();
require_once('../includes/db_config.php');

// Check pharmacy admin access
$user_id = $_SESSION['user_id'] ?? 0;
$stmt = $conn->prepare("SELECT pa.*, p.* FROM pharmacy_admins pa JOIN pharmacies p ON pa.pharmacy_id = p.id WHERE pa.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$pharmacy_admin = $stmt->get_result()->fetch_assoc();

if (!$pharmacy_admin) {
    die("Access Denied");
}

if ($pharmacy_admin['pharmacy_type'] !== 'Outside') {
    die("Access Denied: This feature is only for Outside Pharmacies.");
}

$pharmacy_id = $pharmacy_admin['pharmacy_id'];

// Handle Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = (int)$_POST['order_id'];
    $new_status = $_POST['status'];
    
    $stmt = $conn->prepare("UPDATE pharmacy_orders SET status = ? WHERE id = ? AND pharmacy_id = ?");
    $stmt->bind_param("sii", $new_status, $order_id, $pharmacy_id);
    $stmt->execute();
    $stmt->close();
}

// Fetch Orders
$orders = $conn->query("
    SELECT po.*, u.full_name as customer_name, u.phone as customer_phone
    FROM pharmacy_orders po
    JOIN users u ON po.user_id = u.id
    WHERE po.pharmacy_id = $pharmacy_id 
    ORDER BY po.created_at DESC
");

include_once('includes/header.php');
?>

<div class="page-content">
    <div class="page-header-section">
        <div class="page-header-info">
            <h1>🚚 Delivery Orders</h1>
            <p>Manage home delivery requests</p>
        </div>
    </div>

    <div class="table-container">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Customer</th>
                    <th>Address</th>
                    <th>Items</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if($orders && $orders->num_rows > 0): ?>
                    <?php while($order = $orders->fetch_assoc()): ?>
                    <tr>
                        <td data-label="Order #">
                            <span class="order-number">#<?= $order['id'] ?></span>
                            <div class="order-time"><?= date('d M, h:i A', strtotime($order['created_at'])) ?></div>
                        </td>
                        <td data-label="Customer">
                            <span class="customer-name"><?= htmlspecialchars($order['customer_name']) ?></span>
                            <div class="customer-phone"><?= htmlspecialchars($order['contact_number'] ?: $order['customer_phone']) ?></div>
                        </td>
                        <td data-label="Address">
                            <div class="delivery-address"><?= htmlspecialchars($order['delivery_address']) ?></div>
                        </td>
                        <td data-label="Items">
                            <?php 
                                $items_stmt2 = $conn->prepare("SELECT COUNT(*) as cnt FROM pharmacy_order_items WHERE order_id = ?");
                                $items_stmt2->bind_param("i", $order['id']);
                                $items_stmt2->execute();
                                $itemCount = $items_stmt2->get_result()->fetch_assoc()['cnt'];
                                $items_stmt2->close();
                            ?>
                            <span class="items-count">📦 <?= $itemCount ?> Items</span>
                        </td>
                        <td data-label="Amount">
                            <span class="total-amount">৳<?= number_format($order['total_amount'], 2) ?></span>
                        </td>
                        <td data-label="Status">
                            <span class="badge badge-<?= 
                                $order['status'] === 'Pending' ? 'warning' : 
                                ($order['status'] === 'Delivered' ? 'success' : 
                                ($order['status'] === 'Cancelled' ? 'danger' : 'info')) 
                            ?>">
                                <?= $order['status'] ?>
                            </span>
                        </td>
                        <td data-label="Action">
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                <input type="hidden" name="update_status" value="1">
                                <select name="status" onchange="this.form.submit()" class="form-control">
                                    <option value="Pending" <?= $order['status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="Processing" <?= $order['status'] === 'Processing' ? 'selected' : '' ?>>Processing</option>
                                    <option value="Out for Delivery" <?= $order['status'] === 'Out for Delivery' ? 'selected' : '' ?>>Out for Delivery</option>
                                    <option value="Delivered" <?= $order['status'] === 'Delivered' ? 'selected' : '' ?>>Delivered</option>
                                    <option value="Cancelled" <?= $order['status'] === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                </select>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                <i class="fas fa-box-open"></i>
                                <h3>No Delivery Orders Yet</h3>
                                <p>When customers place orders, they will appear here</p>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include_once('includes/footer.php'); ?>

<style>
/* Delivery Orders Page Styles */
.page-content {
    padding: 35px;
}

.page-header-section {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 35px;
    flex-wrap: wrap;
    gap: 20px;
}

.page-header-info h1 {
    font-size: 32px;
    color: #2c3e50;
    margin: 0 0 8px 0;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 15px;
}

.page-header-info p {
    color: #7f8c8d;
    margin: 0;
    font-size: 15px;
}

/* Table Container */
.table-container {
    background: white;
    border-radius: 20px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.08);
    overflow: hidden;
    border: 1px solid #f0f2f5;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
}

.data-table thead {
    background: linear-gradient(135deg, #27ae60, #2ecc71);
}

.data-table thead th {
    padding: 18px 20px;
    text-align: left;
    color: white;
    font-weight: 600;
    font-size: 14px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.data-table tbody tr {
    border-bottom: 1px solid #f0f2f5;
    transition: all 0.3s;
}

.data-table tbody tr:hover {
    background: #f8f9fa;
}

.data-table tbody tr:last-child {
    border-bottom: none;
}

.data-table td {
    padding: 18px 20px;
    vertical-align: middle;
    color: #2c3e50;
    font-size: 14px;
}

/* Status Badges */
.badge {
    padding: 8px 16px;
    border-radius: 50px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: inline-block;
}

.status-badge { /* Added for consistency if used elsewhere */
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    display: inline-block;
}

.badge-success {
    background: linear-gradient(135deg, #d4edda, #c3e6cb);
    color: #155724;
}

.badge-warning {
    background: linear-gradient(135deg, #fff3cd, #ffeeba);
    color: #856404;
}

.badge-danger {
    background: linear-gradient(135deg, #f8d7da, #f5c6cb);
    color: #721c24;
}

.badge-info {
    background: linear-gradient(135deg, #d1ecf1, #bee5eb);
    color: #0c5460;
}

/* Status Select */
.form-control {
    padding: 10px 14px;
    border: 2px solid #e8ecf1;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
    color: #2c3e50;
    background: white;
    cursor: pointer;
    transition: all 0.3s;
    min-width: 140px;
    box-sizing: border-box;
}

.form-control:focus {
    outline: none;
    border-color: #27ae60;
    box-shadow: 0 0 0 4px rgba(39, 174, 96, 0.1);
}

/* Order Card */
.order-number {
    font-weight: 700;
    color: #2c3e50;
    font-size: 15px;
}

.order-time {
    color: #95a5a6;
    font-size: 13px;
    margin-top: 4px;
}

.customer-name {
    font-weight: 600;
    color: #2c3e50;
}

.customer-phone {
    color: #7f8c8d;
    font-size: 13px;
    margin-top: 4px;
}

.delivery-address {
    color: #7f8c8d;
    font-size: 13px;
    max-width: 400px;
    line-height: 1.5;
}

.items-count {
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: white;
    padding: 8px 14px;
    border-radius: 10px;
    font-weight: 600;
    font-size: 13px;
}

.total-amount {
    font-size: 20px;
    font-weight: 700;
    color: #27ae60;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 80px 40px;
}

.empty-state i {
    font-size: 80px;
    background: linear-gradient(135deg, #27ae60, #2ecc71);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 25px;
    display: block;
}

.empty-state h3 {
    font-size: 24px;
    color: #2c3e50;
    margin: 0 0 12px 0;
}

.empty-state p {
    color: #95a5a6;
    margin: 0;
    font-size: 16px;
}

/* Responsive Styles */
@media (max-width: 992px) {
    .page-header-section {
        flex-direction: column;
        align-items: flex-start;
    }
}

@media (max-width: 768px) {
    .page-content {
        padding: 15px 10px;
    }

    .page-header-info h1 {
        font-size: 24px;
    }

    /* Table to Card Layout */
    .data-table thead {
        display: none;
    }

    .data-table, .data-table tbody, .data-table tr, .data-table td {
        display: block;
        width: 100%;
    }

    .data-table tbody tr {
        margin-bottom: 20px;
        background: #fff;
        border: 1px solid #f0f2f5;
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.03);
        overflow: hidden;
    }

    .data-table td {
        display: block;
        text-align: left;
        padding: 12px 15px;
        position: relative;
        border-bottom: 1px solid #f8f9fa;
        word-break: break-word;
    }

    .data-table td::before {
        content: attr(data-label);
        display: block;
        font-weight: 700;
        color: #94a3b8;
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 4px;
    }

    .data-table td:last-child {
        border-bottom: none;
        background: #f8fafc;
        text-align: center;
        padding: 15px;
    }

    .data-table td:last-child::before {
        display: none;
    }

    .delivery-address {
        max-width: 100%;
    }

    .form-control {
        width: 100%;
        min-width: unset;
    }
}
</style>
