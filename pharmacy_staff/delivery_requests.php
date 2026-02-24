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

// Generate Invoice Number
function generateDeliveryInvoiceNumber($pharmacy_id) {
    global $conn;
    $prefix = "INV-" . $pharmacy_id . "-";
    $date = date('Ymd');
    $random = rand(1000, 9999);
    return $prefix . $date . "-" . $random;
}

// Handle Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = (int)$_POST['order_id'];
    $new_status = $_POST['status'];
    
    $conn->begin_transaction();
    try {
        // Get old status to check if we already deducted stock
        $stmt = $conn->prepare("SELECT status FROM pharmacy_orders WHERE id = ? AND pharmacy_id = ?");
        $stmt->bind_param("ii", $order_id, $pharmacy_id);
        $stmt->execute();
        $old_status = $stmt->get_result()->fetch_assoc()['status'] ?? '';
        $stmt->close();

        // Update status
        $stmt = $conn->prepare("UPDATE pharmacy_orders SET status = ? WHERE id = ? AND pharmacy_id = ?");
        $stmt->bind_param("sii", $new_status, $order_id, $pharmacy_id);
        $stmt->execute();
        $stmt->close();

        // Deduct stock if status changed to 'Delivered' and wasn't already 'Delivered'
        if ($new_status === 'Delivered' && $old_status !== 'Delivered') {
            $items_stmt = $conn->prepare("SELECT medicine_id, quantity FROM pharmacy_order_items WHERE order_id = ?");
            $items_stmt->bind_param("i", $order_id);
            $items_stmt->execute();
            $items_result = $items_stmt->get_result();

            while ($item = $items_result->fetch_assoc()) {
                $med_id = $item['medicine_id'];
                $qty_to_deduct = $item['quantity'];

                // FIFO: Deduct from oldest batches first (by expiry_date)
                $stock_stmt = $conn->prepare("
                    SELECT id, quantity FROM pharmacy_stock 
                    WHERE pharmacy_id = ? AND medicine_id = ? AND quantity > 0
                    ORDER BY expiry_date ASC
                ");
                $stock_stmt->bind_param("ii", $pharmacy_id, $med_id);
                $stock_stmt->execute();
                $stock_result = $stock_stmt->get_result();

                while ($qty_to_deduct > 0 && $row = $stock_result->fetch_assoc()) {
                    $stock_id = $row['id'];
                    $available_qty = $row['quantity'];
                    
                    $deduction = min($qty_to_deduct, $available_qty);
                    
                    $update_stock = $conn->prepare("UPDATE pharmacy_stock SET quantity = quantity - ? WHERE id = ?");
                    $update_stock->bind_param("ii", $deduction, $stock_id);
                    $update_stock->execute();
                    $update_stock->close();

                    $qty_to_deduct -= $deduction;
                }
                $stock_stmt->close();
            }
            $items_stmt->close();
        }

        // Create invoice when status changes to 'Processing' (so invoice can be given to customer at delivery time)
        if ($new_status === 'Processing' && $old_status !== 'Processing') {
            // Check if invoice already exists for this order
            $check_invoice = $conn->prepare("SELECT id FROM pharmacy_invoices WHERE notes = ?");
            $check_notes = "Home Delivery Order #" . $order_id;
            $check_invoice->bind_param("s", $check_notes);
            $check_invoice->execute();
            $existing_invoice = $check_invoice->get_result()->fetch_assoc();
            $check_invoice->close();
            
            if (!$existing_invoice) {
                // Create invoice for the processing order
                $order_stmt = $conn->prepare("
                    SELECT po.*, u.full_name as customer_name, u.phone as customer_phone 
                    FROM pharmacy_orders po 
                    JOIN users u ON po.user_id = u.id 
                    WHERE po.id = ?
                ");
                $order_stmt->bind_param("i", $order_id);
                $order_stmt->execute();
                $order_data = $order_stmt->get_result()->fetch_assoc();
                $order_stmt->close();
                
                if ($order_data) {
                    // Generate invoice number
                    $invoice_number = generateDeliveryInvoiceNumber($pharmacy_id);
                    $customer_name = $order_data['customer_name'];
                    $customer_phone = $order_data['contact_number'] ?: $order_data['customer_phone'];
                    $total_amount = $order_data['total_amount'];
                    $subtotal = $total_amount;
                    $discount = 0.00;
                    $tax = 0.00;
                    
                    // Insert invoice
                    $notes = "Home Delivery Order #" . $order_id;
                    $invoice_stmt = $conn->prepare("
                        INSERT INTO pharmacy_invoices 
                        (invoice_number, pharmacy_id, created_by, customer_name, customer_phone, subtotal, discount, tax, total_amount, payment_method, payment_status, notes) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Cash', 'Paid', ?)
                    ");
                    $invoice_stmt->bind_param("siissdddss", $invoice_number, $pharmacy_id, $user_id, $customer_name, $customer_phone, $subtotal, $discount, $tax, $total_amount, $notes);
                    $invoice_stmt->execute();
                    $invoice_id = $conn->insert_id;
                    $invoice_stmt->close();
                    
                    // Get order items and create invoice items
                    $order_items_stmt = $conn->prepare("SELECT * FROM pharmacy_order_items WHERE order_id = ?");
                    $order_items_stmt->bind_param("i", $order_id);
                    $order_items_stmt->execute();
                    $order_items_result = $order_items_stmt->get_result();
                    
                    while ($order_item = $order_items_result->fetch_assoc()) {
                        $medicine_id = $order_item['medicine_id'];
                        $quantity = $order_item['quantity'];
                        $unit_price = $order_item['unit_price'];
                        $total_price = $quantity * $unit_price;
                        
                        // Get batch number from stock (oldest batch)
                        $batch_stmt = $conn->prepare("
                            SELECT batch_number FROM pharmacy_stock 
                            WHERE pharmacy_id = ? AND medicine_id = ? AND quantity > 0
                            ORDER BY expiry_date ASC LIMIT 1
                        ");
                        $batch_stmt->bind_param("ii", $pharmacy_id, $medicine_id);
                        $batch_stmt->execute();
                        $batch_result = $batch_stmt->get_result();
                        $batch_row = $batch_result->fetch_assoc();
                        $batch_number = $batch_row['batch_number'] ?? null;
                        $batch_stmt->close();
                        
                        // Insert invoice item
                        $invoice_item_stmt = $conn->prepare("
                            INSERT INTO pharmacy_invoice_items 
                            (invoice_id, medicine_id, batch_number, quantity, unit_price, total_price) 
                            VALUES (?, ?, ?, ?, ?, ?)
                        ");
                        $invoice_item_stmt->bind_param("iisidd", $invoice_id, $medicine_id, $batch_number, $quantity, $unit_price, $total_price);
                        $invoice_item_stmt->execute();
                        $invoice_item_stmt->close();
                    }
                    $order_items_stmt->close();
                }
            }
        }

        $conn->commit();
        $success = "Order status updated successfully.";
        if ($new_status === 'Processing') {
            $success .= " Invoice has been created for this order.";
        }
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Failed to update status: " . $e->getMessage();
    }
}

// Filtering and Search logic
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$date_filter = $_GET['date'] ?? '';

$where_clauses = ["po.pharmacy_id = ?"];
$params = [$pharmacy_id];
$types = "i";

if ($search) {
    $where_clauses[] = "(po.id LIKE ? OR u.full_name LIKE ? OR u.phone LIKE ? OR po.contact_number LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
    $types .= "ssss";
}

if ($status_filter) {
    $where_clauses[] = "po.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if ($date_filter) {
    $where_clauses[] = "DATE(po.created_at) = ?";
    $params[] = $date_filter;
    $types .= "s";
}

$where_sql = implode(" AND ", $where_clauses);

// Fetch Orders
$orders_query = "
    SELECT po.*, u.full_name as customer_name, u.phone as customer_phone
    FROM pharmacy_orders po
    JOIN users u ON po.user_id = u.id
    WHERE $where_sql
    ORDER BY po.created_at DESC
";
$stmt = $conn->prepare($orders_query);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$orders_result = $stmt->get_result();
$orders = [];
$order_ids = [];

while ($row = $orders_result->fetch_assoc()) {
    $orders[] = $row;
    $order_ids[] = $row['id'];
}
$stmt->close();

// Resolve N+1 query: Fetch all items for the retrieved orders
$order_items = [];
if (!empty($order_ids)) {
    $in_clause = implode(',', array_fill(0, count($order_ids), '?'));
    $items_query = "SELECT order_id, medicine_name, quantity FROM pharmacy_order_items WHERE order_id IN ($in_clause)";
    $items_stmt = $conn->prepare($items_query);
    $items_stmt->bind_param(str_repeat('i', count($order_ids)), ...$order_ids);
    $items_stmt->execute();
    $items_res = $items_stmt->get_result();
    while ($item = $items_res->fetch_assoc()) {
        $order_items[$item['order_id']][] = $item;
    }
    $items_stmt->close();
}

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
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <?php if(isset($error)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <!-- Filter and Search Section -->
    <div class="filter-section">
        <form method="GET" class="filter-form">
            <div class="form-group">
                <div class="search-input-wrapper">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" name="search" class="form-control" placeholder="Search by ID, Name or Phone" value="<?= htmlspecialchars($search) ?>">
                </div>
            </div>
            <div class="form-group">
                <select name="status" class="form-control">
                    <option value="">All Statuses</option>
                    <option value="Pending" <?= $status_filter === 'Pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="Processing" <?= $status_filter === 'Processing' ? 'selected' : '' ?>>Processing</option>
                    <option value="Out for Delivery" <?= $status_filter === 'Out for Delivery' ? 'selected' : '' ?>>Out for Delivery</option>
                    <option value="Delivered" <?= $status_filter === 'Delivered' ? 'selected' : '' ?>>Delivered</option>
                    <option value="Cancelled" <?= $status_filter === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                </select>
            </div>
            <div class="form-group">
                <input type="date" name="date" class="form-control" value="<?= htmlspecialchars($date_filter) ?>">
            </div>
            <div class="form-group buttons-group">
                <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filter</button>
                <?php if($search || $status_filter || $date_filter): ?>
                    <a href="delivery_requests.php" class="btn btn-secondary"><i class="fas fa-times"></i> Clear</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="table-container">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Order details</th>
                        <th>Customer</th>
                        <th>Address</th>
                        <th>Items</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(!empty($orders)): ?>
                        <?php foreach($orders as $order): ?>
                        <tr>
                            <td>
                                <span class="order-number">#<?= $order['id'] ?></span>
                                <div class="order-time"><i class="far fa-clock"></i> <?= date('d M, h:i A', strtotime($order['created_at'])) ?></div>
                            </td>
                            <td>
                                <span class="customer-name"><?= htmlspecialchars($order['customer_name']) ?></span>
                                <div class="customer-phone"><i class="fas fa-phone-alt" style="font-size:10px;"></i> <?= htmlspecialchars($order['contact_number'] ?: $order['customer_phone']) ?></div>
                            </td>
                            <td>
                                <div class="delivery-address" title="<?= htmlspecialchars($order['delivery_address']) ?>">
                                    <i class="fas fa-map-marker-alt" style="color:#e11d48; margin-right:4px;"></i> <?= htmlspecialchars($order['delivery_address']) ?>
                                </div>
                            </td>
                            <td>
                                <?php 
                                    $items = $order_items[$order['id']] ?? [];
                                    $itemCount = count($items);
                                ?>
                                <div class="items-tooltip-container">
                                    <span class="items-count">📦 <?= $itemCount ?> Items</span>
                                    <div class="items-tooltip">
                                        <?php if($itemCount > 0): ?>
                                            <?php foreach($items as $item): ?>
                                                <div class="tooltip-item">
                                                    <span><?= htmlspecialchars($item['medicine_name']) ?></span>
                                                    <span class="qtybadge">x<?= $item['quantity'] ?></span>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <div>No items found</div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="total-amount">৳<?= number_format($order['total_amount'], 2) ?></span>
                            </td>
                            <td>
                                <?php
                                    $badgeClass = '';
                                    switch($order['status']) {
                                        case 'Pending': $badgeClass = 'badge-pending'; break;
                                        case 'Processing': $badgeClass = 'badge-processing'; break;
                                        case 'Out for Delivery': $badgeClass = 'badge-outfordelivery'; break;
                                        case 'Delivered': $badgeClass = 'badge-delivered'; break;
                                        case 'Cancelled': $badgeClass = 'badge-cancelled'; break;
                                        default: $badgeClass = 'badge-pending';
                                    }
                                ?>
                                <span class="badge <?= $badgeClass ?>">
                                    <?= htmlspecialchars($order['status']) ?>
                                </span>
                            </td>
                            <td>
                                <form method="POST" class="action-form">
                                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                    <input type="hidden" name="update_status" value="1">
                                    <select name="status" onchange="this.form.submit()" class="form-control status-select <?= $order['status'] === 'Delivered' || $order['status'] === 'Cancelled' ? 'disabled-select' : '' ?>" <?= $order['status'] === 'Delivered' || $order['status'] === 'Cancelled' ? 'disabled' : '' ?>>
                                        <option value="Pending" <?= $order['status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                                        <option value="Processing" <?= $order['status'] === 'Processing' ? 'selected' : '' ?>>Processing</option>
                                        <option value="Out for Delivery" <?= $order['status'] === 'Out for Delivery' ? 'selected' : '' ?>>Out for Delivery</option>
                                        <option value="Delivered" <?= $order['status'] === 'Delivered' ? 'selected' : '' ?>>Delivered</option>
                                        <option value="Cancelled" <?= $order['status'] === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                    </select>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7">
                                <div class="empty-state">
                                    <div class="empty-icon-wrapper">
                                        <i class="fas fa-box-open"></i>
                                    </div>
                                    <h3>No Delivery Requests Found</h3>
                                    <p>Incoming home delivery orders will appear here</p>
                                    <?php if($search || $status_filter || $date_filter): ?>
                                        <a href="delivery_requests.php" class="btn btn-primary" style="margin-top: 15px;">Clear Filters</a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
/* Page Styles */
.page-content { padding: 30px; background-color: #f8fafc; min-height: calc(100vh - 70px);}
.page-header-section { margin-bottom: 24px; }
.page-header-info h1 { font-size: 26px; color: #1e293b; margin-bottom: 6px; font-weight: 700; }
.page-header-info p { color: #64748b; font-size: 15px;}

/* Alerts */
.alert { padding: 16px; border-radius: 12px; margin-bottom: 24px; font-weight: 500; display: flex; align-items: center; gap: 10px; }
.alert-success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
.alert-danger { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }

/* Filter Section */
.filter-section {
    background: white;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
    margin-bottom: 24px;
}

.filter-form {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    align-items: flex-end;
}

.form-group {
    flex: 1;
    min-width: 200px;
}

.search-input-wrapper {
    position: relative;
}

.search-icon {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
}

.search-input-wrapper .form-control {
    padding-left: 40px;
}

.form-control {
    width: 100%;
    padding: 10px 14px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 14px;
    color: #334155;
    transition: all 0.3s ease;
}

.form-control:focus {
    border-color: #3b82f6;
    outline: none;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.buttons-group {
    flex: 0 0 auto;
    display: flex;
    gap: 10px;
}

.btn {
    padding: 10px 20px;
    border-radius: 8px;
    font-weight: 600;
    font-size: 14px;
    cursor: pointer;
    transition: all 0.2s ease;
    border: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
}

.btn-primary { background: #3b82f6; color: white; }
.btn-primary:hover { background: #2563eb; }
.btn-secondary { background: #f1f5f9; color: #475569; }
.btn-secondary:hover { background: #e2e8f0; color: #1e293b; }

/* Table Styles */
.table-container { background: white; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); overflow: hidden; }
.table-responsive { overflow-x: auto; }
.data-table { width: 100%; border-collapse: collapse; white-space: nowrap; }
.data-table th { background: #f8fafc; padding: 16px 20px; text-align: left; font-weight: 600; color: #475569; font-size: 13px; text-transform: uppercase; border-bottom: 1px solid #e2e8f0; letter-spacing: 0.5px; }
.data-table td { padding: 16px 20px; border-bottom: 1px solid #e2e8f0; vertical-align: middle; }
.data-table tr:last-child td { border-bottom: none; }
.data-table tr:hover { background-color: #f8fafc; }

/* Components */
.order-number { font-weight: 700; color: #0f172a; font-size: 15px;}
.order-time { font-size: 12px; color: #64748b; margin-top: 6px; display: flex; align-items: center; gap:4px; }
.customer-name { font-weight: 600; color: #1e293b; font-size: 14px;}
.customer-phone { font-size: 13px; color: #64748b; margin-top: 4px; display: flex; align-items: center; gap:4px; }
.delivery-address { font-size: 13px; color: #475569; max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.total-amount { font-weight: 700; color: #059669; font-size: 15px;}

.items-count { background: #f1f5f9; color: #3b82f6; padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; border: 1px solid #e2e8f0; transition: all 0.2s; }
.items-tooltip-container { position: relative; display: inline-block; cursor: pointer; }
.items-tooltip-container:hover .items-count { background: #e0f2fe; border-color: #bae6fd; }

.items-tooltip { 
    display: none; position: absolute; bottom: 100%; left: 50%; transform: translateX(-50%); 
    background: #1e293b; color: white; padding: 12px; border-radius: 8px; font-size: 13px; 
    white-space: nowrap; z-index: 10; margin-bottom: 10px; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); 
    min-width: 180px;
}
.items-tooltip::after {
    content: ''; position: absolute; top: 100%; left: 50%; margin-left: -6px; border-width: 6px; border-style: solid; border-color: #1e293b transparent transparent transparent;
}
.items-tooltip-container:hover .items-tooltip { display: block; animation: fadeIn 0.2s ease-in-out; }
.tooltip-item { display:flex; justify-content: space-between; align-items:center; margin-bottom: 6px; gap: 15px; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 6px;}
.tooltip-item:last-child { margin-bottom: 0; border-bottom: none; padding-bottom: 0;}
.qtybadge { background: rgba(255,255,255,0.2); padding: 2px 6px; border-radius: 4px; font-size: 11px; font-weight: 600;}

@keyframes fadeIn {
    from { opacity: 0; transform: translate(-50%, 5px); }
    to { opacity: 1; transform: translate(-50%, 0); }
}

.badge { padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; display: inline-flex; align-items:center;}
.badge-pending { background: #fef9e7; color: #b7950b; border: 1px solid #fcf3cf;}
.badge-processing { background: #eff6ff; color: #2563eb; border: 1px solid #dbeafe;}
.badge-outfordelivery { background: #fdf4ff; color: #c026d3; border: 1px solid #fae8ff;}
.badge-delivered { background: #ecfdf5; color: #059669; border: 1px solid #d1fae5;}
.badge-cancelled { background: #fef2f2; color: #dc2626; border: 1px solid #fee2e2;}

.action-form { margin: 0; }
.status-select { 
    padding: 8px 30px 8px 12px; border: 1px solid #e2e8f0; border-radius: 6px; 
    font-size: 13px; font-weight: 500; color: #475569; outline: none; cursor: pointer; 
    appearance: none; background-image: url("data:image/svg+xml;charset=US-ASCII,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%22292.4%22%20height%3D%22292.4%22%3E%3Cpath%20fill%3D%22%2394a3b8%22%20d%3D%22M287%2069.4a17.6%2017.6%200%200%200-13-5.4H18.4c-5%200-9.3%201.8-12.9%205.4A17.6%2017.6%200%200%200%200%2082.2c0%205%201.8%209.3%205.4%2012.9l128%20127.9c3.6%203.6%207.8%205.4%2012.8%205.4s9.2-1.8%2012.8-5.4L287%2095c3.5-3.5%205.4-7.8%205.4-12.8%200-5-1.9-9.2-5.5-12.8z%22%2F%3E%3C%2Fsvg%3E");
    background-repeat: no-repeat, repeat; background-position: right .7em top 50%, 0 0; background-size: .65em auto, 100%;
}
.status-select:focus { border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59,130,246,0.1); }
.status-select.disabled-select { background-color: #f1f5f9; cursor: not-allowed; opacity: 0.7; }

.empty-state { text-align: center; padding: 60px 20px; color: #64748b; }
.empty-icon-wrapper { width: 80px; height: 80px; background: #f1f5f9; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; }
.empty-state i { font-size: 32px; color: #94a3b8;}
.empty-state h3 { color: #1e293b; font-size: 18px; margin-bottom: 8px; font-weight: 600;}
.empty-state p { font-size: 14px; }

@media (max-width: 768px) {
    .filter-form { flex-direction: column; align-items: stretch; }
    .buttons-group { justify-content: space-between; gap: 10px; }
    .buttons-group .btn { flex: 1; justify-content: center; }
}
</style>

<?php include_once('includes/footer.php'); ?>

