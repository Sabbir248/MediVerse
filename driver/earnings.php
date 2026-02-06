<?php
session_start();
require_once '../includes/db_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'AmbulanceDriver') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get driver info
$stmt = $conn->prepare("SELECT ad.*, u.full_name, u.email, u.profile_image FROM ambulance_drivers ad JOIN users u ON ad.user_id = u.id WHERE ad.user_id = ? AND ad.deleted_at IS NULL");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$driver = $stmt->get_result()->fetch_assoc();

if (!$driver) {
    die("Driver profile not found.");
}

// Date range filter
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Get earnings summary
$summary_stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total_rides,
        COALESCE(SUM(fare_amount), 0) as total_fare,
        COALESCE(SUM(commission_amount), 0) as total_commission,
        COALESCE(SUM(net_earning), 0) as total_earnings
    FROM driver_earnings 
    WHERE driver_id = ? AND earning_date BETWEEN ? AND ?
");
$summary_stmt->bind_param("iss", $driver['id'], $start_date, $end_date);
$summary_stmt->execute();
$summary = $summary_stmt->get_result()->fetch_assoc();

// Get daily earnings
$daily_stmt = $conn->prepare("
    SELECT earning_date, 
           COUNT(*) as rides,
           SUM(fare_amount) as fare,
           SUM(net_earning) as earnings
    FROM driver_earnings 
    WHERE driver_id = ? AND earning_date BETWEEN ? AND ?
    GROUP BY earning_date
    ORDER BY earning_date DESC
");
$daily_stmt->bind_param("iss", $driver['id'], $start_date, $end_date);
$daily_stmt->execute();
$daily_earnings = $daily_stmt->get_result();

// Get recent transactions
$transactions_stmt = $conn->prepare("
    SELECT de.*, ar.pickup_address, ar.destination_address
    FROM driver_earnings de
    LEFT JOIN ambulance_rides ar ON de.ride_id = ar.id
    WHERE de.driver_id = ?
    ORDER BY de.created_at DESC
    LIMIT 20
");
$transactions_stmt->bind_param("i", $driver['id']);
$transactions_stmt->execute();
$transactions = $transactions_stmt->get_result();

$page_title = "আর্নিংস";
include 'includes/header.php';
?>

<style>
    :root {
        --primary-red: #d32f2f;
        --primary-red-dark: #b71c1c;
        --success-green: #27ae60;
        --purple-color: #8e44ad;
        --orange-color: #f39c12;
        --text-dark: #2c3e50;
        --text-light: #7f8c8d;
        --card-shadow: 0 4px 20px rgba(0,0,0,0.08);
    }
    
    .filter-card {
        background: white;
        border-radius: 16px;
        padding: 25px;
        margin-bottom: 25px;
        box-shadow: var(--card-shadow);
    }
    
    .filter-form {
        display: flex;
        gap: 20px;
        align-items: flex-end;
        flex-wrap: wrap;
    }
    
    .filter-form .form-group {
        flex: 1;
        min-width: 150px;
    }
    
    .filter-form label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: var(--text-dark);
        font-size: 14px;
    }
    
    .filter-form input {
        width: 100%;
        padding: 14px 18px;
        border: 2px solid #e0e0e0;
        border-radius: 12px;
        font-size: 15px;
        font-family: inherit;
        transition: all 0.3s;
    }
    
    .filter-form input:focus {
        outline: none;
        border-color: var(--primary-red);
        box-shadow: 0 0 0 4px rgba(211, 47, 47, 0.1);
    }
    
    .filter-btn {
        background: linear-gradient(135deg, var(--primary-red), var(--primary-red-dark));
        color: white;
        border: none;
        padding: 14px 28px;
        border-radius: 12px;
        cursor: pointer;
        font-size: 15px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s;
        box-shadow: 0 4px 15px rgba(211, 47, 47, 0.3);
    }
    
    .filter-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(211, 47, 47, 0.4);
    }
    
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 20px;
        margin-bottom: 30px;
    }
    
    .stat-card {
        background: white;
        border-radius: 18px;
        padding: 28px 20px;
        text-align: center;
        box-shadow: var(--card-shadow);
        transition: all 0.3s;
        position: relative;
        overflow: hidden;
    }
    
    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 30px rgba(0,0,0,0.12);
    }
    
    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
    }
    
    .stat-card.rides::before { background: linear-gradient(90deg, #667eea, #764ba2); }
    .stat-card.fare::before { background: linear-gradient(90deg, #8e44ad, #9b59b6); }
    .stat-card.commission::before { background: linear-gradient(90deg, #f39c12, #e67e22); }
    .stat-card.earnings::before { background: linear-gradient(90deg, #27ae60, #2ecc71); }
    
    .stat-card .icon {
        width: 65px;
        height: 65px;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 18px;
        font-size: 24px;
    }
    
    .stat-card.rides .icon { 
        background: linear-gradient(135deg, #667eea20, #764ba220); 
        color: #667eea; 
    }
    
    .stat-card.fare .icon { 
        background: linear-gradient(135deg, #8e44ad20, #9b59b620); 
        color: #8e44ad; 
    }
    
    .stat-card.commission .icon { 
        background: linear-gradient(135deg, #f39c1220, #e67e2220); 
        color: #f39c12; 
    }
    
    .stat-card.earnings .icon { 
        background: linear-gradient(135deg, #27ae6020, #2ecc7120); 
        color: #27ae60; 
    }
    
    .stat-card .value { 
        font-size: 32px; 
        font-weight: 700; 
        color: var(--text-dark); 
        line-height: 1.2;
    }
    
    .stat-card .label { 
        font-size: 14px; 
        color: var(--text-light); 
        margin-top: 8px;
        font-weight: 500;
    }
    
    .section-card {
        background: white;
        border-radius: 18px;
        padding: 28px;
        margin-bottom: 25px;
        box-shadow: var(--card-shadow);
    }
    
    .section-card h3 {
        margin-bottom: 25px;
        color: var(--text-dark);
        font-size: 20px;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    
    .section-card h3 i {
        color: var(--primary-red);
    }
    
    .daily-list { 
        display: flex; 
        flex-direction: column; 
        gap: 12px; 
    }
    
    .daily-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 20px 25px;
        background: linear-gradient(135deg, #f8f9fa, #ffffff);
        border-radius: 14px;
        border: 1px solid #eee;
        transition: all 0.3s;
    }
    
    .daily-item:hover {
        transform: translateX(5px);
        border-color: var(--primary-red);
        box-shadow: 0 5px 15px rgba(211, 47, 47, 0.08);
    }
    
    .daily-item .date {
        font-weight: 600; 
        color: var(--text-dark);
        font-size: 16px;
    }
    
    .daily-item .rides { 
        color: var(--text-light); 
        font-size: 14px;
        margin-top: 4px;
    }
    
    .daily-item .amount { 
        font-weight: 700; 
        color: var(--success-green);
        font-size: 22px;
    }
    
    .transaction-list { 
        display: flex; 
        flex-direction: column; 
        gap: 12px; 
    }
    
    .transaction-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 20px 25px;
        background: linear-gradient(135deg, #f8f9fa, #ffffff);
        border-radius: 14px;
        border: 1px solid #eee;
        transition: all 0.3s;
    }
    
    .transaction-item:hover {
        transform: translateX(5px);
        border-color: var(--primary-red);
        box-shadow: 0 5px 15px rgba(211, 47, 47, 0.08);
    }
    
    .transaction-info .date {
        font-weight: 600;
        color: var(--text-dark);
        font-size: 15px;
    }
    
    .transaction-info .route { 
        font-size: 14px; 
        color: var(--text-light); 
        margin-top: 5px;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .transaction-info .route i {
        color: var(--primary-red);
    }
    
    .transaction-amount { 
        font-weight: 700; 
        color: var(--success-green);
        font-size: 20px;
    }
    
    .empty-state { 
        text-align: center; 
        padding: 60px 40px; 
        color: var(--text-light);
        background: linear-gradient(135deg, #f8f9fa, #fff);
        border-radius: 16px;
        border: 2px dashed #ddd;
    }
    
    .empty-state i { 
        font-size: 60px; 
        opacity: 0.3; 
        margin-bottom: 20px; 
        display: block;
    }
    
    .empty-state p {
        margin: 0;
        font-size: 16px;
    }
    
    @media (max-width: 992px) {
        .stats-grid { grid-template-columns: repeat(2, 1fr); }
    }
    
    @media (max-width: 768px) {
        .filter-form { flex-direction: column; align-items: stretch; }
        .filter-form .form-group { min-width: 100%; }
        .filter-btn { width: 100%; justify-content: center; }
    }
    
    @media (max-width: 500px) {
        .stats-grid { grid-template-columns: 1fr; }
        .daily-item { flex-direction: column; gap: 10px; text-align: center; }
        .transaction-item { flex-direction: column; gap: 12px; text-align: center; }
    }
</style>

<div class="filter-card">
    <form class="filter-form" method="GET">
        <div class="form-group">
            <label><i class="fas fa-calendar"></i> শুরুর তারিখ</label>
            <input type="date" name="start_date" value="<?php echo $start_date; ?>">
        </div>
        <div class="form-group">
            <label><i class="fas fa-calendar"></i> শেষ তারিখ</label>
            <input type="date" name="end_date" value="<?php echo $end_date; ?>">
        </div>
        <button type="submit" class="filter-btn">
            <i class="fas fa-filter"></i> ফিল্টার
        </button>
    </form>
</div>

<div class="stats-grid">
    <div class="stat-card rides">
        <div class="icon"><i class="fas fa-car"></i></div>
        <div class="value"><?php echo $summary['total_rides']; ?></div>
        <div class="label">মোট রাইড</div>
    </div>
    <div class="stat-card fare">
        <div class="icon"><i class="fas fa-money-bill"></i></div>
        <div class="value">৳<?php echo number_format($summary['total_fare']); ?></div>
        <div class="label">মোট ভাড়া</div>
    </div>
    <div class="stat-card commission">
        <div class="icon"><i class="fas fa-percent"></i></div>
        <div class="value">৳<?php echo number_format($summary['total_commission']); ?></div>
        <div class="label">কমিশন</div>
    </div>
    <div class="stat-card earnings">
        <div class="icon"><i class="fas fa-wallet"></i></div>
        <div class="value">৳<?php echo number_format($summary['total_earnings']); ?></div>
        <div class="label">নেট আর্নিং</div>
    </div>
</div>

<div class="section-card">
    <h3><i class="fas fa-calendar-day"></i> দৈনিক আর্নিং</h3>
    <?php if ($daily_earnings->num_rows > 0): ?>
    <div class="daily-list">
        <?php while ($day = $daily_earnings->fetch_assoc()): ?>
        <div class="daily-item">
            <div>
                <div class="date"><?php echo date('d M, Y', strtotime($day['earning_date'])); ?></div>
                <div class="rides"><?php echo $day['rides']; ?> রাইড</div>
            </div>
            <div class="amount">৳<?php echo number_format($day['earnings']); ?></div>
        </div>
        <?php endwhile; ?>
    </div>
    <?php else: ?>
    <div class="empty-state">
        <i class="fas fa-chart-line"></i>
        <p>এই সময়ে কোনো আর্নিং নেই</p>
    </div>
    <?php endif; ?>
</div>

<div class="section-card">
    <h3><i class="fas fa-list"></i> সাম্প্রতিক ট্রানজ্যাকশন</h3>
    <?php if ($transactions->num_rows > 0): ?>
    <div class="transaction-list">
        <?php while ($tx = $transactions->fetch_assoc()): ?>
        <div class="transaction-item">
            <div class="transaction-info">
                <div class="date"><?php echo date('d M, h:i A', strtotime($tx['created_at'])); ?></div>
                <div class="route">
                    <i class="fas fa-map-marker-alt"></i>
                    <?php echo htmlspecialchars(mb_substr($tx['pickup_address'] ?? '', 0, 30)); ?> → 
                    <?php echo htmlspecialchars(mb_substr($tx['destination_address'] ?? '', 0, 30)); ?>
                </div>
            </div>
            <div class="transaction-amount">৳<?php echo number_format($tx['net_earning']); ?></div>
        </div>
        <?php endwhile; ?>
    </div>
    <?php else: ?>
    <div class="empty-state">
        <i class="fas fa-receipt"></i>
        <p>কোনো ট্রানজ্যাকশন নেই</p>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
