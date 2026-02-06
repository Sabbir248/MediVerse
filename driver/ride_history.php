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

// Filter
$status_filter = $_GET['status'] ?? 'all';
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Build query
$where = "WHERE ar.driver_id = ?";
$params = [$driver['id']];
$types = "i";

if ($status_filter !== 'all') {
    $where .= " AND ar.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

// Count total
$count_sql = "SELECT COUNT(*) as total FROM ambulance_rides ar $where";
$count_stmt = $conn->prepare($count_sql);
$count_stmt->bind_param($types, ...$params);
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total / $per_page);

// Get rides
$sql = "SELECT ar.*
        FROM ambulance_rides ar
        $where
        ORDER BY ar.created_at DESC
        LIMIT ? OFFSET ?";
$params[] = $per_page;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$rides = $stmt->get_result();

// Get stats
$stats_stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN status = 'Cancelled' THEN 1 ELSE 0 END) as cancelled,
        SUM(CASE WHEN status IN ('Accepted', 'Driver En Route', 'Arrived', 'In Progress') THEN 1 ELSE 0 END) as ongoing
    FROM ambulance_rides WHERE driver_id = ?
");
$stats_stmt->bind_param("i", $driver['id']);
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();

$page_title = "রাইড হিস্ট্রি";
include 'includes/header.php';
?>

<style>
    :root {
        --primary-red: #d32f2f;
        --primary-red-dark: #b71c1c;
        --success-green: #27ae60;
        --warning-orange: #f39c12;
        --blue-color: #3498db;
        --text-dark: #2c3e50;
        --text-light: #7f8c8d;
        --card-shadow: 0 4px 20px rgba(0,0,0,0.08);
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
    
    .stat-card.total::before { background: linear-gradient(90deg, #3498db, #2980b9); }
    .stat-card.completed::before { background: linear-gradient(90deg, #27ae60, #2ecc71); }
    .stat-card.cancelled::before { background: linear-gradient(90deg, #e74c3c, #c0392b); }
    .stat-card.ongoing::before { background: linear-gradient(90deg, #f39c12, #e67e22); }
    
    .stat-card .icon {
        width: 60px;
        height: 60px;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 15px;
        font-size: 24px;
    }
    
    .stat-card.total .icon { 
        background: linear-gradient(135deg, #3498db20, #2980b920); 
        color: #3498db; 
    }
    
    .stat-card.completed .icon { 
        background: linear-gradient(135deg, #27ae6020, #2ecc7120); 
        color: #27ae60; 
    }
    
    .stat-card.cancelled .icon { 
        background: linear-gradient(135deg, #e74c3c20, #c0392b20); 
        color: #e74c3c; 
    }
    
    .stat-card.ongoing .icon { 
        background: linear-gradient(135deg, #f39c1220, #e67e2220); 
        color: #f39c12; 
    }
    
    .stat-card .value { 
        font-size: 36px; 
        font-weight: 700; 
        line-height: 1;
        margin-bottom: 8px;
    }
    
    .stat-card.total .value { color: #3498db; }
    .stat-card.completed .value { color: #27ae60; }
    .stat-card.cancelled .value { color: #e74c3c; }
    .stat-card.ongoing .value { color: #f39c12; }
    
    .stat-card .label { 
        font-size: 14px; 
        color: var(--text-light); 
        font-weight: 500;
    }
    
    .filter-tabs {
        display: flex;
        gap: 12px;
        margin-bottom: 25px;
        flex-wrap: wrap;
    }
    
    .filter-tabs a {
        padding: 12px 24px;
        background: white;
        border-radius: 25px;
        text-decoration: none;
        color: var(--text-dark);
        font-size: 14px;
        font-weight: 600;
        box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        transition: all 0.3s;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .filter-tabs a:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(0,0,0,0.12);
    }
    
    .filter-tabs a.active { 
        background: linear-gradient(135deg, var(--primary-red), var(--primary-red-dark)); 
        color: white; 
        box-shadow: 0 5px 20px rgba(211, 47, 47, 0.35);
    }
    
    .filter-tabs a i {
        font-size: 14px;
    }
    
    .rides-list { 
        display: flex; 
        flex-direction: column; 
        gap: 18px; 
    }
    
    .ride-card {
        background: white;
        border-radius: 18px;
        padding: 28px;
        box-shadow: var(--card-shadow);
        transition: all 0.3s;
    }
    
    .ride-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 30px rgba(0,0,0,0.12);
    }
    
    .ride-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 20px;
    }
    
    .ride-id { 
        font-weight: 700; 
        color: var(--text-dark);
        font-size: 18px;
        margin-bottom: 5px;
    }
    
    .ride-date { 
        color: var(--text-light); 
        font-size: 14px;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .ride-date i {
        color: var(--primary-red);
    }
    
    .status-badge {
        padding: 8px 18px;
        border-radius: 25px;
        font-size: 13px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    
    .status-badge.Completed { 
        background: linear-gradient(135deg, #d4edda, #c3e6cb); 
        color: #155724; 
    }
    
    .status-badge.Cancelled { 
        background: linear-gradient(135deg, #f8d7da, #f5c6cb); 
        color: #721c24; 
    }
    
    .status-badge.Accepted, 
    .status-badge.Requested { 
        background: linear-gradient(135deg, #fff3cd, #ffeeba); 
        color: #856404; 
    }
    
    .status-badge.Driver En Route,
    .status-badge.Arrived,
    .status-badge.In Progress { 
        background: linear-gradient(135deg, #d1ecf1, #bee5eb); 
        color: #0c5460; 
    }
    
    .ride-route { 
        display: flex; 
        flex-direction: column; 
        gap: 18px; 
        margin-bottom: 20px;
        padding: 20px;
        background: linear-gradient(135deg, #f8f9fa, #fff);
        border-radius: 14px;
    }
    
    .route-point { 
        display: flex; 
        align-items: flex-start; 
        gap: 15px; 
    }
    
    .route-icon { 
        width: 40px;
        height: 40px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    
    .route-icon.pickup { 
        background: linear-gradient(135deg, #27ae60, #2ecc71); 
        color: white; 
    }
    
    .route-icon.destination { 
        background: linear-gradient(135deg, #e74c3c, #c0392b); 
        color: white; 
    }
    
    .route-address { 
        color: var(--text-dark); 
        font-size: 15px;
        line-height: 1.5;
        padding-top: 8px;
    }
    
    .ride-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-top: 20px;
        border-top: 1px solid #f0f0f0;
    }
    
    .patient-info { 
        color: var(--text-light); 
        font-size: 14px;
        display: flex;
        align-items: center;
        gap: 15px;
    }
    
    .patient-info i {
        color: var(--primary-red);
        width: 16px;
    }
    
    .fare { 
        font-size: 26px; 
        font-weight: 700; 
        color: var(--success-green);
    }
    
    .pagination {
        display: flex;
        justify-content: center;
        gap: 10px;
        margin-top: 35px;
    }
    
    .pagination a {
        padding: 12px 18px;
        background: white;
        border-radius: 12px;
        text-decoration: none;
        color: var(--text-dark);
        font-weight: 600;
        box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        transition: all 0.3s;
    }
    
    .pagination a:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(0,0,0,0.12);
    }
    
    .pagination a.active { 
        background: linear-gradient(135deg, var(--primary-red), var(--primary-red-dark)); 
        color: white; 
        box-shadow: 0 5px 20px rgba(211, 47, 47, 0.35);
    }
    
    .empty-state { 
        text-align: center; 
        padding: 80px 40px; 
        color: var(--text-light);
        background: linear-gradient(135deg, #f8f9fa, #fff);
        border-radius: 18px;
        border: 2px dashed #ddd;
    }
    
    .empty-state i { 
        font-size: 70px; 
        opacity: 0.3; 
        margin-bottom: 25px; 
        display: block;
    }
    
    .empty-state h3 {
        color: var(--text-dark);
        margin-bottom: 10px;
        font-size: 22px;
    }
    
    .empty-state p {
        margin: 0;
        font-size: 16px;
    }
    
    @media (max-width: 992px) {
        .stats-grid { grid-template-columns: repeat(2, 1fr); }
    }
    
    @media (max-width: 768px) {
        .ride-header { 
            flex-direction: column; 
            align-items: flex-start; 
            gap: 15px; 
        }
        
        .ride-footer {
            flex-direction: column;
            gap: 15px;
            align-items: flex-start;
        }
    }
    
    @media (max-width: 500px) {
        .stats-grid { grid-template-columns: 1fr 1fr; gap: 12px; }
        .stat-card { padding: 20px 15px; }
        .stat-card .value { font-size: 28px; }
        .filter-tabs { justify-content: center; }
    }
</style>

<div class="stats-grid">
    <div class="stat-card total">
        <div class="icon"><i class="fas fa-car"></i></div>
        <div class="value"><?php echo $stats['total']; ?></div>
        <div class="label">মোট রাইড</div>
    </div>
    <div class="stat-card completed">
        <div class="icon"><i class="fas fa-check-circle"></i></div>
        <div class="value"><?php echo $stats['completed']; ?></div>
        <div class="label">সম্পন্ন</div>
    </div>
    <div class="stat-card cancelled">
        <div class="icon"><i class="fas fa-times-circle"></i></div>
        <div class="value"><?php echo $stats['cancelled']; ?></div>
        <div class="label">বাতিল</div>
    </div>
    <div class="stat-card ongoing">
        <div class="icon"><i class="fas fa-spinner"></i></div>
        <div class="value"><?php echo $stats['ongoing']; ?></div>
        <div class="label">চলমান</div>
    </div>
</div>

<div class="filter-tabs">
    <a href="?status=all" class="<?php echo $status_filter === 'all' ? 'active' : ''; ?>">
        <i class="fas fa-list"></i> সব
    </a>
    <a href="?status=Completed" class="<?php echo $status_filter === 'Completed' ? 'active' : ''; ?>">
        <i class="fas fa-check"></i> সম্পন্ন
    </a>
    <a href="?status=Cancelled" class="<?php echo $status_filter === 'Cancelled' ? 'active' : ''; ?>">
        <i class="fas fa-times"></i> বাতিল
    </a>
    <a href="?status=Accepted" class="<?php echo $status_filter === 'Accepted' ? 'active' : ''; ?>">
        <i class="fas fa-clock"></i> চলমান
    </a>
</div>

<?php if ($rides->num_rows > 0): ?>
<div class="rides-list">
    <?php while ($ride = $rides->fetch_assoc()): ?>
    <div class="ride-card">
        <div class="ride-header">
            <div>
                <div class="ride-id">রাইড #<?php echo $ride['id']; ?></div>
                <div class="ride-date"><i class="fas fa-calendar-alt"></i> <?php echo date('d M Y, h:i A', strtotime($ride['created_at'])); ?></div>
            </div>
            <span class="status-badge <?php echo $ride['status']; ?>">
                <?php 
                $status_labels = ['Requested' => '⏳ অপেক্ষমান', 'Accepted' => '✓ গৃহীত', 'Driver En Route' => '🚗 যাচ্ছি', 'Arrived' => '📍 পৌঁছেছি', 'In Progress' => '🏥 চলছে', 'Completed' => '✓ সম্পন্ন', 'Cancelled' => '✗ বাতিল'];
                echo $status_labels[$ride['status']] ?? $ride['status']; 
                ?>
            </span>
        </div>
        
        <div class="ride-route">
            <div class="route-point">
                <div class="route-icon pickup"><i class="fas fa-map-marker-alt"></i></div>
                <div class="route-address"><?php echo htmlspecialchars($ride['pickup_address'] ?? 'N/A'); ?></div>
            </div>
            <div class="route-point">
                <div class="route-icon destination"><i class="fas fa-hospital"></i></div>
                <div class="route-address"><?php echo htmlspecialchars($ride['destination_address'] ?? 'N/A'); ?></div>
            </div>
        </div>
        
        <div class="ride-footer">
            <div class="patient-info">
                <i class="fas fa-user"></i> <?php echo htmlspecialchars($ride['patient_name'] ?? 'N/A'); ?>
                <?php if ($ride['patient_phone']): ?>
                | <i class="fas fa-phone"></i> <?php echo $ride['patient_phone']; ?>
                <?php endif; ?>
            </div>
            <div class="fare">৳<?php echo number_format($ride['final_fare'] ?? $ride['estimated_fare'] ?? 0); ?></div>
        </div>
    </div>
    <?php endwhile; ?>
</div>

<?php if ($total_pages > 1): ?>
<div class="pagination">
    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
    <a href="?status=<?php echo $status_filter; ?>&page=<?php echo $i; ?>" 
       class="<?php echo $page === $i ? 'active' : ''; ?>"><?php echo $i; ?></a>
    <?php endfor; ?>
</div>
<?php endif; ?>

<?php else: ?>
<div class="empty-state">
    <i class="fas fa-car-side"></i>
    <h3>কোনো রাইড নেই</h3>
    <p>এই ক্যাটাগরিতে কোনো রাইড পাওয়া যায়নি</p>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
