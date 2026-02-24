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

$pharmacy_id = $pharmacy_admin['pharmacy_id'];
$pharmacy_name = $pharmacy_admin['name'];

// Calculate statistics
$total_invoices = 0;
$total_revenue = 0;
$today_invoices = 0;
$today_revenue = 0;
$today_date = date('Y-m-d');

$inv_stats_stmt = $conn->prepare("SELECT id, total_amount, created_at FROM pharmacy_invoices WHERE pharmacy_id = ? ORDER BY created_at DESC");
$inv_stats_stmt->bind_param("i", $pharmacy_id);
$inv_stats_stmt->execute();
$invoices_result = $inv_stats_stmt->get_result();
if ($invoices_result) {
    $total_invoices = $invoices_result->num_rows;
    $invoices_result->data_seek(0);
    while ($inv = $invoices_result->fetch_assoc()) {
        $total_revenue += $inv['total_amount'];
        if (date('Y-m-d', strtotime($inv['created_at'])) === $today_date) {
            $today_invoices++;
            $today_revenue += $inv['total_amount'];
        }
    }
    $invoices_result->data_seek(0);
}

// Filter by status
$filter = $_GET['filter'] ?? 'all';
$where_clause = "WHERE pharmacy_id = ?";
$filter_params = [$pharmacy_id];
$filter_types = "i";
if ($filter === 'today') {
    $where_clause .= " AND DATE(created_at) = CURDATE()";
} elseif ($filter === 'week') {
    $where_clause .= " AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
} elseif ($filter === 'month') {
    $where_clause .= " AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
}

$inv_list_stmt = $conn->prepare("
    SELECT pi.id, pi.invoice_number, pi.customer_name, pi.customer_phone, pi.total_amount, pi.created_at,
           (SELECT COUNT(*) FROM pharmacy_invoice_items WHERE invoice_id = pi.id) as item_count
    FROM pharmacy_invoices pi 
    $where_clause 
    ORDER BY pi.created_at DESC
");
$inv_list_stmt->bind_param($filter_types, ...$filter_params);
$inv_list_stmt->execute();
$invoices = $inv_list_stmt->get_result();

include_once('includes/header.php');
?>

<div class="page-content">
    <div class="page-header">
        <h1>📄 Invoices</h1>
        <p><?= htmlspecialchars($pharmacy_name) ?> - View and manage sales invoices</p>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon stat-primary">📄</div>
            <div class="stat-info">
                <h3><?= $total_invoices ?></h3>
                <p>Total Invoices</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-success">💰</div>
            <div class="stat-info">
                <h3>৳<?= number_format($total_revenue, 0) ?></h3>
                <p>Total Revenue</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-warning">📅</div>
            <div class="stat-info">
                <h3><?= $today_invoices ?></h3>
                <p>Today's Invoices</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-info">📈</div>
            <div class="stat-info">
                <h3>৳<?= number_format($today_revenue, 0) ?></h3>
                <p>Today's Revenue</p>
            </div>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="dashboard-card" style="margin-bottom: 25px;">
        <div class="card-body">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                <div class="filter-tabs">
                    <a href="?filter=all" class="filter-tab <?= $filter === 'all' ? 'active' : '' ?>">All</a>
                    <a href="?filter=today" class="filter-tab <?= $filter === 'today' ? 'active' : '' ?>">Today</a>
                    <a href="?filter=week" class="filter-tab <?= $filter === 'week' ? 'active' : '' ?>">This Week</a>
                    <a href="?filter=month" class="filter-tab <?= $filter === 'month' ? 'active' : '' ?>">This Month</a>
                </div>
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="invoiceSearch" placeholder="Search invoices..." onkeyup="searchInvoices()">
                </div>
            </div>
        </div>
    </div>

    <!-- Invoices Table -->
    <div class="dashboard-card">
        <div class="card-header">
            <h3>📋 Invoice List</h3>
            <span class="badge badge-info"><?= $invoices ? $invoices->num_rows : 0 ?> Invoices</span>
        </div>
        <div class="card-body">
            <?php if ($invoices && $invoices->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="simple-table" id="invoiceTable">
                        <thead>
                            <tr>
                                <th>Invoice #</th>
                                <th>Customer</th>
                                <th>Items</th>
                                <th>Amount</th>
                                <th>Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($inv = $invoices->fetch_assoc()): 
                                $customer_name = $inv['customer_name'] ?? 'Walk-in';
                                $initial = mb_substr($customer_name, 0, 1, 'UTF-8');
                                $item_count = $inv['item_count'];
                            ?>
                            <tr>
                                <td><span class="bed-number"><?= htmlspecialchars($inv['invoice_number']) ?></span></td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <div style="width: 36px; height: 36px; border-radius: 50%; background: linear-gradient(135deg, var(--pharmacy-primary), var(--pharmacy-secondary)); color: white; display: flex; align-items: center; justify-content: center; font-weight: 600;">
                                            <?= htmlspecialchars($initial) ?>
                                        </div>
                                        <div>
                                            <div style="font-weight: 500;"><?= htmlspecialchars($customer_name) ?></div>
                                            <div style="font-size: 12px; color: #95a5a6;"><?= htmlspecialchars($inv['customer_phone'] ?? 'N/A') ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge badge-info"><?= $item_count ?> Items</span></td>
                                <td><span class="badge badge-success">৳<?= number_format($inv['total_amount'], 2) ?></span></td>
                                <td><?= date('d M Y, h:i A', strtotime($inv['created_at'])) ?></td>
                                <td>
                                    <button class="btn btn-primary" onclick="viewInvoice(<?= $inv['id'] ?>)">View</button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">📄</div>
                    <h3>No Invoices Found</h3>
                    <p>There are no invoices to display for this period.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function viewInvoice(id) {
    window.open('view_invoice.php?invoice_id=' + id, '_blank');
}

function searchInvoices() {
    const input = document.getElementById('invoiceSearch');
    const filter = input.value.toUpperCase();
    const table = document.getElementById('invoiceTable');
    const tr = table.getElementsByTagName('tr');

    for (let i = 1; i < tr.length; i++) {
        let found = false;
        const tds = tr[i].getElementsByTagName('td');
        for (let j = 0; j < tds.length; j++) {
            if (tds[j]) {
                const textValue = tds[j].textContent || tds[j].innerText;
                if (textValue.toUpperCase().indexOf(filter) > -1) {
                    found = true;
                    break;
                }
            }
        }
        tr[i].style.display = found ? '' : 'none';
    }
}
</script>

<style>
.filter-tabs {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.filter-tab {
    padding: 10px 20px;
    background: #f8f9fa;
    border: 2px solid #e0e0e0;
    border-radius: 25px;
    font-size: 14px;
    font-weight: 500;
    color: #636e72;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
}

.filter-tab:hover {
    border-color: var(--pharmacy-primary);
    color: var(--pharmacy-primary);
}

.filter-tab.active {
    background: var(--pharmacy-primary);
    border-color: var(--pharmacy-primary);
    color: white;
}

.search-box {
    position: relative;
}

.search-box input {
    padding: 12px 20px 12px 45px;
    border: 2px solid #e0e0e0;
    border-radius: 25px;
    font-size: 14px;
    width: 200px;
    transition: all 0.3s ease;
}

.search-box input:focus {
    outline: none;
    border-color: var(--pharmacy-primary);
    width: 250px;
}

.search-box i {
    position: absolute;
    left: 18px;
    top: 50%;
    transform: translateY(-50%);
    color: #b2bec3;
}

.table-responsive {
    overflow-x: auto;
}

.bed-number {
    font-weight: 600;
    color: var(--pharmacy-primary);
}
</style>

<?php include_once('includes/footer.php'); ?>
