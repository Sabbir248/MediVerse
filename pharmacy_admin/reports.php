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

// Date Filter Logic
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$filter_type = $_GET['filter'] ?? 'custom';

if (isset($_GET['filter'])) {
    if ($_GET['filter'] === 'today') {
        $start_date = date('Y-m-d');
        $end_date = date('Y-m-d');
    } elseif ($_GET['filter'] === 'this_month') {
        $start_date = date('Y-m-01');
        $end_date = date('Y-m-t');
    }
}

// Fetch Revenue Data (In-Store from Invoices)
$revenue_stmt = $conn->prepare("
    SELECT DATE(created_at) as date, COUNT(*) as invoice_count, SUM(total_amount) as revenue 
    FROM pharmacy_invoices 
    WHERE pharmacy_id = ? 
    AND DATE(created_at) BETWEEN ? AND ?
    GROUP BY DATE(created_at)
    ORDER BY date DESC
");
$revenue_stmt->bind_param("iss", $pharmacy_id, $start_date, $end_date);
$revenue_stmt->execute();
$revenue_data = $revenue_stmt->get_result();

// Fetch Home Delivery Revenue
$delivery_stmt = $conn->prepare("
    SELECT SUM(total_amount) as total 
    FROM pharmacy_orders 
    WHERE pharmacy_id = ? 
    AND status = 'Delivered' 
    AND DATE(created_at) BETWEEN ? AND ?
");
$delivery_stmt->bind_param("iss", $pharmacy_id, $start_date, $end_date);
$delivery_stmt->execute();
$delivery_result = $delivery_stmt->get_result();
$delivery_revenue = $delivery_result->fetch_assoc()['total'] ?? 0;

// Calculate Totals
$in_store_revenue = 0;
$total_invoices = 0;
$chart_labels = [];
$chart_data = [];

$report_rows = [];
if ($revenue_data) {
    while ($row = $revenue_data->fetch_assoc()) {
        $in_store_revenue += $row['revenue'];
        $total_invoices += $row['invoice_count'];
        $chart_labels[] = date('d M', strtotime($row['date']));
        $chart_data[] = $row['revenue'];
        $report_rows[] = $row;
    }
    $chart_labels = array_reverse($chart_labels);
    $chart_data = array_reverse($chart_data);
}

$total_revenue = $in_store_revenue + $delivery_revenue;

include_once('includes/header.php');
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="page-content">
    <!-- Page Header -->
    <div class="page-header">
        <h1>📊 Revenue Reports</h1>
        <p><?= htmlspecialchars($pharmacy_name) ?> - Track your financial performance</p>
    </div>

    <!-- Filter Section -->
    <div class="dashboard-card" style="margin-bottom: 25px;">
        <div class="card-body">
            <form method="GET" class="filter-form">
                <div class="filter-tabs">
                    <button type="submit" name="filter" value="today" class="filter-tab <?= $filter_type === 'today' ? 'active' : '' ?>">Today</button>
                    <button type="submit" name="filter" value="this_month" class="filter-tab <?= $filter_type === 'this_month' ? 'active' : '' ?>">This Month</button>
                </div>
                <div class="date-range-picker">
                    <input type="date" name="start_date" value="<?= $start_date ?>" class="date-input">
                    <span class="date-separator">to</span>
                    <input type="date" name="end_date" value="<?= $end_date ?>" class="date-input">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon stat-primary">💰</div>
            <div class="stat-info">
                <h3>৳<?= number_format($total_revenue, 0) ?></h3>
                <p>Total Revenue</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-success">🏪</div>
            <div class="stat-info">
                <h3>৳<?= number_format($in_store_revenue, 0) ?></h3>
                <p>In-Store Sales</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-warning">🚚</div>
            <div class="stat-info">
                <h3>৳<?= number_format($delivery_revenue, 0) ?></h3>
                <p>Home Delivery</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-info">📄</div>
            <div class="stat-info">
                <h3><?= $total_invoices ?></h3>
                <p>Total Invoices</p>
            </div>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="dashboard-grid">
        <!-- Revenue Trend Chart -->
        <div class="dashboard-card">
            <div class="card-header">
                <h3>📈 Revenue Trend</h3>
            </div>
            <div class="card-body">
                <canvas id="revenueChart" height="280"></canvas>
            </div>
        </div>

        <!-- Sales Source Chart -->
        <div class="dashboard-card">
            <div class="card-header">
                <h3>🍩 Sales Source</h3>
            </div>
            <div class="card-body" style="display: flex; align-items: center; justify-content: center;">
                <canvas id="sourceChart" height="280"></canvas>
            </div>
        </div>
    </div>

    <!-- Detailed Table -->
    <div class="dashboard-card">
        <div class="card-header">
            <h3>📋 Daily Breakdown</h3>
            <span class="badge badge-info"><?= count($report_rows) ?> Days</span>
        </div>
        <div class="card-body">
            <?php if (!empty($report_rows)): ?>
                <div class="table-responsive">
                    <table class="simple-table">
                        <thead>
                            <tr>
                                <th>📅 Date</th>
                                <th>📄 Invoices</th>
                                <th>💵 Revenue</th>
                                <th>📊 Daily Avg</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($report_rows as $row): ?>
                            <tr>
                                <td>
                                    <span class="date-badge">
                                        <?= date('d M Y', strtotime($row['date'])) ?>
                                    </span>
                                </td>
                                <td><span class="badge badge-info"><?= $row['invoice_count'] ?></span></td>
                                <td><span class="amount-badge">৳<?= number_format($row['revenue'], 2) ?></span></td>
                                <td>৳<?= number_format($row['revenue'] / max($row['invoice_count'], 1), 2) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">📊</div>
                    <h3>No Data Available</h3>
                    <p>No sales data found for the selected period.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
<?php if (!empty($chart_labels)): ?>
// Line Chart - Revenue Trend
const revenueCtx = document.getElementById('revenueChart').getContext('2d');
new Chart(revenueCtx, {
    type: 'line',
    data: {
        labels: <?= json_encode($chart_labels) ?>,
        datasets: [{
            label: 'Revenue (BDT)',
            data: <?= json_encode($chart_data) ?>,
            borderColor: '#4e54c8',
            backgroundColor: 'rgba(78, 84, 200, 0.1)',
            fill: true,
            tension: 0.4,
            pointBackgroundColor: '#4e54c8',
            pointBorderColor: '#fff',
            pointBorderWidth: 2,
            pointRadius: 4,
            pointHoverRadius: 6
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: true,
                position: 'top',
                labels: {
                    usePointStyle: true,
                    padding: 20
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                grid: {
                    color: 'rgba(0,0,0,0.05)'
                },
                ticks: {
                    callback: function(value) {
                        return '৳' + value.toLocaleString();
                    }
                }
            },
            x: {
                grid: {
                    display: false
                }
            }
        }
    }
});

// Doughnut Chart - Sales Source
const sourceCtx = document.getElementById('sourceChart').getContext('2d');
const inStoreData = <?= $in_store_revenue ?>;
const deliveryData = <?= $delivery_revenue ?>;

if (inStoreData > 0 || deliveryData > 0) {
    new Chart(sourceCtx, {
        type: 'doughnut',
        data: {
            labels: ['In-Store Sales', 'Home Delivery'],
            datasets: [{
                data: [inStoreData, deliveryData],
                backgroundColor: ['#4e54c8', '#27ae60'],
                borderColor: ['#fff', '#fff'],
                borderWidth: 3,
                hoverOffset: 10
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '65%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        usePointStyle: true,
                        padding: 20,
                        font: {
                            size: 13
                        }
                    }
                }
            }
        }
    });
} else {
    document.getElementById('sourceChart').parentElement.innerHTML = '<div class="empty-state"><p>No sales data available</p></div>';
}
<?php else: ?>
document.getElementById('revenueChart').parentElement.innerHTML = '<div class="empty-state"><p>No data for selected period</p></div>';
document.getElementById('sourceChart').parentElement.innerHTML = '<div class="empty-state"><p>No sales data available</p></div>';
<?php endif; ?>
</script>

<style>
/* Reports Page Specific Styles */
.page-content {
    padding: 0;
}

.filter-form {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.filter-tabs {
    display: flex;
    gap: 10px;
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

.date-range-picker {
    display: flex;
    align-items: center;
    gap: 10px;
}

.date-input {
    padding: 10px 15px;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    font-size: 14px;
    transition: all 0.3s ease;
}

.date-input:focus {
    outline: none;
    border-color: var(--pharmacy-primary);
}

.date-separator {
    color: #95a5a6;
    font-weight: 500;
}

.stat-card {
    background: white;
    border-radius: 15px;
    padding: 25px;
    display: flex;
    align-items: center;
    gap: 20px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.08);
    transition: transform 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-5px);
}

.stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
}

.stat-primary .stat-icon { background: linear-gradient(135deg, var(--pharmacy-primary), var(--pharmacy-secondary)); }
.stat-success .stat-icon { background: linear-gradient(135deg, #27ae60, #2ecc71); }
.stat-warning .stat-icon { background: linear-gradient(135deg, #f39c12, #f1c40f); }
.stat-info .stat-icon { background: linear-gradient(135deg, #3498db, #5dade2); }

.stat-info h3 {
    margin: 0;
    font-size: 26px;
    font-weight: 700;
    color: #2c3e50;
}

.stat-info p {
    margin: 5px 0 0;
    color: #7f8c8d;
    font-size: 14px;
}

.date-badge {
    font-weight: 500;
    color: #2d3436;
}

.amount-badge {
    background: linear-gradient(135deg, #27ae60, #2ecc71);
    color: white;
    padding: 6px 14px;
    border-radius: 20px;
    font-weight: 600;
    font-size: 14px;
}

.table-responsive {
    overflow-x: auto;
}

.empty-state {
    text-align: center;
    padding: 50px 20px;
    color: #95a5a6;
}

.empty-icon {
    font-size: 50px;
    margin-bottom: 15px;
}

.empty-state h3 {
    margin: 0 0 10px;
    color: #7f8c8d;
}

.empty-state p {
    margin: 0;
    font-size: 14px;
}

@media (max-width: 768px) {
    .filter-form {
        flex-direction: column;
        align-items: stretch;
    }
    
    .filter-tabs {
        justify-content: center;
        flex-wrap: wrap;
    }
    
    .date-range-picker {
        flex-wrap: wrap;
        justify-content: center;
    }
    
    .stat-card {
        padding: 20px;
    }
    
    .stat-icon {
        width: 50px;
        height: 50px;
        font-size: 24px;
    }
    
    .stat-info h3 {
        font-size: 22px;
    }
}
</style>

<?php include_once('includes/footer.php'); ?>
