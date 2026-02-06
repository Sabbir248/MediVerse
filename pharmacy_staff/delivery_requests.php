<?php
session_start();
require_once('../includes/db_config.php');

// Check pharmacy staff access
$user_id = $_SESSION['user_id'] ?? 0;
$stmt = $conn->prepare("
    SELECT ps.*, p.* 
    FROM pharmacy_staff ps
    JOIN pharmacies p ON ps.pharmacy_id = p.id
    WHERE ps.user_id = ? AND ps.status = 'Active'
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$staff_data = $stmt->get_result()->fetch_assoc();

if (!$staff_data) {
    die("Access Denied: You are not an active pharmacy staff member.");
}

$pharmacy_id = $staff_data['pharmacy_id'];

// Handle Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = (int)$_POST['order_id'];
    $new_status = $_POST['status'];
    
    $stmt = $conn->prepare("UPDATE pharmacy_orders SET status = ? WHERE id = ? AND pharmacy_id = ?");
    $stmt->bind_param("sii", $new_status, $order_id, $pharmacy_id);
    if ($stmt->execute()) {
        $success = "Order status updated successfully.";
    } else {
        $error = "Failed to update status.";
    }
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
            <h1>🚚 Delivery Requests</h1>
            <p>Manage incoming home delivery orders</p>
        </div>
    </div>

    <?php if(isset($success)): ?>
        <div style="background: #dcfce7; color: #166534; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <div class="table-container">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Order ID</th>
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
                        <td>
                            <span class="order-number">#<?= $order['id'] ?></span>
                            <div class="order-time"><?= date('d M, h:i A', strtotime($order['created_at'])) ?></div>
                        </td>
                        <td>
                            <span class="customer-name"><?= htmlspecialchars($order['customer_name']) ?></span>
                            <div class="customer-phone"><?= htmlspecialchars($order['contact_number'] ?: $order['customer_phone']) ?></div>
                        </td>
                        <td>
                            <div class="delivery-address"><?= htmlspecialchars($order['delivery_address']) ?></div>
                        </td>
                        <td>
                            <?php 
                                $items = json_decode($order['items_json'], true);
                                $itemCount = count($items ?? []);
                            ?>
                            <div class="items-tooltip-container">
                                <span class="items-count">📦 <?= $itemCount ?> Items</span>
                                <div class="items-tooltip">
                                    <?php foreach(($items ?? []) as $item): ?>
                                        <div><?= htmlspecialchars($item['name']) ?> x<?= $item['quantity'] ?></div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="total-amount">৳<?= number_format($order['total_amount'], 2) ?></span>
                        </td>
                        <td>
                            <span class="badge badge-<?= 
                                $order['status'] === 'Pending' ? 'warning' : 
                                ($order['status'] === 'Delivered' ? 'success' : 
                                ($order['status'] === 'Cancelled' ? 'danger' : 'info')) 
                            ?>">
                                <?= $order['status'] ?>
                            </span>
                        </td>
                        <td>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                <input type="hidden" name="update_status" value="1">
                                <select name="status" onchange="this.form.submit()" class="form-control status-select">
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
                                <h3>No New Requests</h3>
                                <p>Incoming delivery orders will appear here</p>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
/* Page Styles */
.page-content { padding: 30px; }
.page-header-section { margin-bottom: 30px; }
.page-header-info h1 { font-size: 28px; color: #1e293b; margin-bottom: 5px; }
.page-header-info p { color: #64748b; }

/* Table Styles */
.table-container { background: white; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); overflow: hidden; }
.data-table { width: 100%; border-collapse: collapse; }
.data-table th { background: #f8fafc; padding: 16px; text-align: left; font-weight: 600; color: #475569; font-size: 13px; text-transform: uppercase; border-bottom: 1px solid #e2e8f0; }
.data-table td { padding: 16px; border-bottom: 1px solid #e2e8f0; vertical-align: middle; }
.data-table tr:last-child td { border-bottom: none; }

/* Components */
.order-number { font-weight: 700; color: #3b82f6; }
.order-time { font-size: 12px; color: #94a3b8; margin-top: 4px; }
.customer-name { font-weight: 600; color: #1e293b; }
.customer-phone { font-size: 13px; color: #64748b; }
.delivery-address { font-size: 13px; color: #475569; max-width: 250px; line-height: 1.4; }
.total-amount { font-weight: 700; color: #059669; }

.items-count { background: #eff6ff; color: #3b82f6; padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
.items-tooltip-container { position: relative; display: inline-block; cursor: pointer; }
.items-tooltip { 
    display: none; position: absolute; bottom: 100%; left: 50%; transform: translateX(-50%); 
    background: #1e293b; color: white; padding: 10px; border-radius: 8px; font-size: 12px; 
    white-space: nowrap; z-index: 10; margin-bottom: 8px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); 
}
.items-tooltip-container:hover .items-tooltip { display: block; }

.badge { padding: 6px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; text-transform: uppercase; }
.badge-warning { background: #fffbeb; color: #d97706; }
.badge-info { background: #eff6ff; color: #2563eb; }
.badge-success { background: #dcfce7; color: #166534; }
.badge-danger { background: #fef2f2; color: #dc2626; }

.status-select { padding: 8px; border: 1px solid #e2e8f0; border-radius: 6px; font-size: 13px; color: #475569; outline: none; cursor: pointer; }
.status-select:focus { border-color: #3b82f6; box-shadow: 0 0 0 2px rgba(59,130,246,0.1); }

.empty-state { text-align: center; padding: 60px; color: #94a3b8; }
.empty-state i { font-size: 48px; margin-bottom: 15px; display: block; opacity: 0.5; }
</style>

<?php include_once('includes/footer.php'); ?>
