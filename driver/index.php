<?php
session_start();
require_once '../includes/db_config.php';

// Check if user is ambulance driver
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'AmbulanceDriver') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get driver info
$stmt = $conn->prepare("
    SELECT ad.*, u.full_name, u.phone, u.email, u.profile_image
    FROM ambulance_drivers ad
    JOIN users u ON ad.user_id = u.id
    WHERE ad.user_id = ? AND ad.deleted_at IS NULL
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$driver = $stmt->get_result()->fetch_assoc();

if (!$driver) {
    die("Driver profile not found.");
}

$success = $error = '';

// Handle status toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $redirect = true;
    
    if ($action === 'toggle_online') {
        $new_status = $driver['is_online'] ? 0 : 1;
        $stmt = $conn->prepare("UPDATE ambulance_drivers SET is_online = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("ii", $new_status, $driver['id']);
        if ($stmt->execute()) {
            $_SESSION['success'] = $new_status ? "আপনি এখন অনলাইনে আছেন!" : "আপনি এখন অফলাইনে আছেন";
        }
    } elseif ($action === 'accept_ride') {
        $ride_id = (int)$_POST['ride_id'];
        $stmt = $conn->prepare("
            UPDATE ambulance_rides 
            SET driver_id = ?, status = 'Accepted', accepted_at = NOW()
            WHERE id = ? AND status = 'Requested'
        ");
        $stmt->bind_param("ii", $driver['id'], $ride_id);
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $_SESSION['success'] = "রাইড গ্রহণ করা হয়েছে!";
        } else {
            $_SESSION['error'] = "রাইড গ্রহণ করতে ব্যর্থ!";
        }
    } elseif ($action === 'update_ride_status') {
        $ride_id = (int)$_POST['ride_id'];
        $new_status = $_POST['status'];
        $allowed_statuses = ['Driver En Route', 'Arrived', 'In Progress', 'Completed', 'Cancelled'];
        
        if (in_array($new_status, $allowed_statuses)) {
            $conn->begin_transaction();
            
            try {
                $stmt = $conn->prepare("
                    UPDATE ambulance_rides 
                    SET status = ?, 
                        started_at = IF(? = 'In Progress', NOW(), started_at),
                        completed_at = IF(? = 'Completed', NOW(), completed_at),
                        cancelled_at = IF(? = 'Cancelled', NOW(), cancelled_at)
                    WHERE id = ? AND driver_id = ?
                ");
                $stmt->bind_param("ssssii", $new_status, $new_status, $new_status, $new_status, $ride_id, $driver['id']);
                $stmt->execute();
                
                if ($new_status === 'Completed') {
                    $check_stmt = $conn->prepare("SELECT id FROM driver_earnings WHERE ride_id = ?");
                    $check_stmt->bind_param("i", $ride_id);
                    $check_stmt->execute();
                    $existing_earning = $check_stmt->get_result()->fetch_assoc();
                    
                    if (!$existing_earning) {
                        $ride_stmt = $conn->prepare("SELECT estimated_fare, final_fare FROM ambulance_rides WHERE id = ?");
                        $ride_stmt->bind_param("i", $ride_id);
                        $ride_stmt->execute();
                        $ride_data = $ride_stmt->get_result()->fetch_assoc();
                        
                        $fare_amount = $ride_data['final_fare'] ?? $ride_data['estimated_fare'] ?? 0;
                        $commission_percent = 10;
                        $commission_amount = $fare_amount * ($commission_percent / 100);
                        $net_earning = $fare_amount - $commission_amount;
                        
                        $earning_stmt = $conn->prepare("
                            INSERT IGNORE INTO driver_earnings (driver_id, ride_id, fare_amount, commission_percent, commission_amount, net_earning, earning_date)
                            VALUES (?, ?, ?, ?, ?, ?, CURDATE())
                        ");
                        $earning_stmt->bind_param("iidddd", $driver['id'], $ride_id, $fare_amount, $commission_percent, $commission_amount, $net_earning);
                        $earning_stmt->execute();
                        
                    $rides_update = $conn->prepare("UPDATE ambulance_drivers SET total_rides = total_rides + 1 WHERE id = ?");
                    $rides_update->bind_param("i", $driver['id']);
                    $rides_update->execute();
                    }
                }
                
                $conn->commit();
                $_SESSION['success'] = "স্ট্যাটাস আপডেট হয়েছে!";
                
            } catch (Exception $e) {
                $conn->rollback();
                $_SESSION['error'] = "স্ট্যাটাস আপডেট করতে ব্যর্থ!";
            }
        }
    } elseif ($action === 'update_availability') {
        $is_available = isset($_POST['is_available']) ? 1 : 0;
        $stmt = $conn->prepare("UPDATE ambulance_drivers SET is_available = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("ii", $is_available, $driver['id']);
        if ($stmt->execute()) {
            $_SESSION['success'] = "উপলব্ধতা আপডেট করা হয়েছে!";
        }
    } else {
        $redirect = false;
    }

    if ($redirect) {
        header("Location: index.php");
        exit();
    }
}

// Get messages from session
$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);

// Get pending ride requests (nearby - within 5km)
$pending_rides = [];
if ($driver['is_online'] && $driver['is_available'] && $driver['current_latitude']) {
    $lat = $driver['current_latitude'];
    $lng = $driver['current_longitude'];
    
    $pending_stmt = $conn->prepare("
        SELECT ar.id, ar.pickup_address, ar.destination_address, ar.ambulance_type, ar.estimated_fare, ar.requested_at,
               (6371 * acos(cos(radians(?)) * cos(radians(pickup_latitude)) 
               * cos(radians(pickup_longitude) - radians(?)) 
               + sin(radians(?)) * sin(radians(pickup_latitude)))) AS distance
        FROM ambulance_rides ar
        WHERE ar.status = 'Requested'
            AND ar.ambulance_type = ?
            AND ar.requested_at > DATE_SUB(NOW(), INTERVAL 30 MINUTE)
        HAVING distance < 5
        ORDER BY distance ASC
        LIMIT 5
    ");
    $pending_stmt->bind_param("ddds", $lat, $lng, $lat, $driver['ambulance_type']);
    $pending_stmt->execute();
    $pending_rides = $pending_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Get current active ride
$active_ride = null;
$stmt = $conn->prepare("
    SELECT ar.*, ar.patient_name, ar.patient_phone
    FROM ambulance_rides ar
    WHERE ar.driver_id = ? AND ar.status IN ('Accepted', 'Driver En Route', 'Arrived', 'In Progress')
    ORDER BY ar.created_at DESC LIMIT 1
");
$stmt->bind_param("i", $driver['id']);
$stmt->execute();
$active_ride = $stmt->get_result()->fetch_assoc();

// Get today's stats from driver_earnings table
$today_str = date('Y-m-d');
$tomorrow_str = date('Y-m-d', strtotime('+1 day'));
$stats_stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total_rides,
        COUNT(*) as completed,
        COALESCE(SUM(net_earning), 0) as earnings
    FROM driver_earnings
    WHERE driver_id = ? AND earning_date = CURDATE()
");
$stats_stmt->bind_param("i", $driver['id']);
$stats_stmt->execute();
$today_stats = $stats_stmt->get_result()->fetch_assoc();

// If no earnings today, check ambulance_rides for today's ride count
if (!$today_stats['total_rides']) {
    $today_rides_stmt = $conn->prepare("
        SELECT COUNT(*) as total, SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) as completed
        FROM ambulance_rides WHERE driver_id = ? AND created_at >= ? AND created_at < ?
    ");
    $today_rides_stmt->bind_param("iss", $driver['id'], $today_str, $tomorrow_str);
    $today_rides_stmt->execute();
    $today_rides = $today_rides_stmt->get_result()->fetch_assoc();
    $today_stats['total_rides'] = $today_rides['total'] ?? 0;
    $today_stats['completed'] = $today_rides['completed'] ?? 0;
}

// Get recent completed rides (specific columns instead of SELECT *)
$recent_stmt = $conn->prepare("
    SELECT ar.id, ar.pickup_address, ar.destination_address, ar.final_fare, ar.estimated_fare, ar.completed_at, ar.patient_name
    FROM ambulance_rides ar
    WHERE ar.driver_id = ? AND ar.status = 'Completed'
    ORDER BY ar.completed_at DESC
    LIMIT 5
");
$recent_stmt->bind_param("i", $driver['id']);
$recent_stmt->execute();
$recent_rides = $recent_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get earnings summary from driver_earnings table
$weekly_stmt = $conn->prepare("
    SELECT COALESCE(SUM(net_earning), 0) as total
    FROM driver_earnings
    WHERE driver_id = ? 
        AND earning_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
");
$weekly_stmt->bind_param("i", $driver['id']);
$weekly_stmt->execute();
$weekly_earnings = $weekly_stmt->get_result()->fetch_assoc()['total'] ?? 0;

$monthly_stmt = $conn->prepare("
    SELECT COALESCE(SUM(net_earning), 0) as total
    FROM driver_earnings
    WHERE driver_id = ? 
        AND earning_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
");
$monthly_stmt->bind_param("i", $driver['id']);
$monthly_stmt->execute();
$monthly_earnings = $monthly_stmt->get_result()->fetch_assoc()['total'] ?? 0;

// Get pricing (specific columns instead of SELECT *)
$pricing_stmt = $conn->prepare("SELECT base_fare, per_km_rate, ambulance_type FROM ambulance_pricing WHERE ambulance_type = ?");
$pricing_stmt->bind_param("s", $driver['ambulance_type']);
$pricing_stmt->execute();
$pricing = $pricing_stmt->get_result()->fetch_assoc();

$page_title = "ড্যাশবোর্ড";
include 'includes/header.php';
?>

<style>
    /* Dashboard Specific Styles */
    :root {
        --primary-red: #d32f2f;
        --primary-red-dark: #b71c1c;
        --success-green: #27ae60;
        --warning-orange: #f39c12;
        --purple-color: #8e44ad;
        --text-dark: #2c3e50;
        --text-light: #7f8c8d;
        --bg-light: #f8f9fa;
        --card-shadow: 0 4px 20px rgba(0,0,0,0.08);
        --card-hover-shadow: 0 8px 30px rgba(0,0,0,0.12);
    }
    
    .online-status-card {
        background: linear-gradient(135deg, var(--primary-red) 0%, var(--primary-red-dark) 100%);
        border-radius: 20px;
        padding: 30px 35px;
        color: white;
        margin-bottom: 30px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-shadow: 0 10px 40px rgba(211, 47, 47, 0.3);
        position: relative;
        overflow: hidden;
    }
    
    .online-status-card::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -10%;
        width: 300px;
        height: 300px;
        background: rgba(255,255,255,0.1);
        border-radius: 50%;
    }
    
    .online-status-card::after {
        content: '';
        position: absolute;
        bottom: -30%;
        left: -5%;
        width: 200px;
        height: 200px;
        background: rgba(255,255,255,0.05);
        border-radius: 50%;
    }
    
    .online-status-card.online {
        background: linear-gradient(135deg, #27ae60 0%, #1e8449 100%);
        box-shadow: 0 10px 40px rgba(39, 174, 96, 0.3);
    }
    
    .online-status-card.busy {
        background: linear-gradient(135deg, #f39c12 0%, #d68910 100%);
        box-shadow: 0 10px 40px rgba(243, 156, 18, 0.3);
    }
    
    .status-info {
        position: relative;
        z-index: 1;
    }
    
    .status-info h2 { 
        font-size: 26px; 
        margin-bottom: 8px; 
        display: flex;
        align-items: center;
        gap: 12px;
    }
    
    .status-info p { 
        opacity: 0.9; 
        font-size: 15px;
    }
    
    .status-info .location-status {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin-top: 12px;
        background: rgba(255,255,255,0.2);
        padding: 8px 16px;
        border-radius: 25px;
        font-size: 13px;
    }
    
    .status-info .location-status i { 
        animation: pulse 2s infinite;
    }
    
    @keyframes pulse {
        0%, 100% { opacity: 1; transform: scale(1); }
        50% { opacity: 0.7; transform: scale(1.1); }
    }
    
    .online-toggle-box {
        display: flex;
        align-items: center;
        gap: 15px;
        background: rgba(255,255,255,0.2);
        padding: 15px 25px;
        border-radius: 35px;
        position: relative;
        z-index: 1;
    }
    
    .online-toggle-box span {
        font-weight: 600;
        font-size: 15px;
    }
    
    .toggle-switch { 
        position: relative; 
        width: 60px; 
        height: 32px; 
    }
    
    .toggle-switch input { 
        opacity: 0; 
        width: 0; 
        height: 0; 
    }
    
    .slider {
        position: absolute;
        cursor: pointer;
        top: 0; left: 0; right: 0; bottom: 0;
        background-color: rgba(0,0,0,0.3);
        transition: .4s;
        border-radius: 32px;
    }
    
    .slider:before {
        position: absolute;
        content: "";
        height: 26px;
        width: 26px;
        left: 3px;
        bottom: 3px;
        background-color: white;
        transition: .4s;
        border-radius: 50%;
        box-shadow: 0 2px 5px rgba(0,0,0,0.2);
    }
    
    input:checked + .slider { 
        background-color: rgba(255,255,255,0.4); 
    }
    
    input:checked + .slider:before { 
        transform: translateX(28px); 
    }
    
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 25px;
        margin-bottom: 30px;
    }
    
    .stat-card {
        background: white;
        border-radius: 20px;
        padding: 30px 25px;
        text-align: center;
        box-shadow: var(--card-shadow);
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }
    
    .stat-card:hover { 
        transform: translateY(-5px); 
        box-shadow: var(--card-hover-shadow);
    }
    
    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 5px;
    }
    
    .stat-card.rides::before { 
        background: linear-gradient(90deg, #667eea, #764ba2); 
    }
    
    .stat-card.completed::before { 
        background: linear-gradient(90deg, #27ae60, #2ecc71); 
    }
    
    .stat-card.earnings::before { 
        background: linear-gradient(90deg, #f39c12, #e74c3c); 
    }
    
    .stat-card .icon {
        width: 70px;
        height: 70px;
        border-radius: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 20px;
        font-size: 28px;
    }
    
    .stat-card.rides .icon { 
        background: linear-gradient(135deg, #667eea20, #764ba220); 
        color: #667eea; 
    }
    
    .stat-card.completed .icon { 
        background: linear-gradient(135deg, #27ae6020, #2ecc7120); 
        color: #27ae60; 
    }
    
    .stat-card.earnings .icon { 
        background: linear-gradient(135deg, #f39c1220, #e74c3c20); 
        color: #f39c12; 
    }
    
    .stat-value { 
        font-size: 38px; 
        font-weight: 700; 
        color: var(--text-dark); 
        line-height: 1;
        margin-bottom: 8px;
    }
    
    .stat-label { 
        color: var(--text-light); 
        font-size: 14px; 
        font-weight: 500;
    }
    
    .card {
        background: white;
        border-radius: 20px;
        box-shadow: var(--card-shadow);
        margin-bottom: 25px;
        overflow: hidden;
    }
    
    .card-header {
        padding: 22px 28px;
        border-bottom: 1px solid #f0f0f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: linear-gradient(135deg, #fafafa 0%, #f5f5f5 100%);
    }
    
    .card-header h3 { 
        color: var(--text-dark); 
        margin: 0; 
        font-size: 18px;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    
    .card-header h3 i { 
        color: var(--primary-red); 
    }
    
    .card-header a {
        color: var(--primary-red);
        font-weight: 600;
        font-size: 14px;
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 5px;
        transition: all 0.3s;
    }
    
    .card-header a:hover {
        opacity: 0.8;
        transform: translateX(3px);
    }
    
    .card-body { 
        padding: 28px; 
    }
    
    .active-ride-card {
        background: linear-gradient(135deg, #fff9e6 0%, #fff3cd 100%);
        border: 2px solid #f39c12;
        animation: glow 2s infinite;
        border-radius: 20px;
    }
    
    @keyframes glow {
        0%, 100% { box-shadow: 0 5px 25px rgba(243, 156, 18, 0.2); }
        50% { box-shadow: 0 5px 35px rgba(243, 156, 18, 0.35); }
    }
    
    .active-ride-card .card-header {
        background: linear-gradient(135deg, #fff9e6 0%, #ffe8a0 100%);
    }
    
    .ride-info-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }
    
    .ride-info-header h4 { 
        font-size: 20px; 
        color: var(--text-dark); 
        margin: 0;
    }
    
    .ride-info-header a { 
        color: var(--primary-red); 
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
    }
    
    .ride-route {
        background: white;
        border-radius: 16px;
        padding: 25px;
        margin-bottom: 25px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
    
    .route-point {
        display: flex;
        align-items: flex-start;
        gap: 18px;
        position: relative;
        padding-bottom: 25px;
    }
    
    .route-point:last-child { 
        padding-bottom: 0; 
    }
    
    .route-point:not(:last-child)::before {
        content: '';
        position: absolute;
        left: 20px;
        top: 48px;
        bottom: 0;
        width: 3px;
        background: linear-gradient(180deg, #27ae60, #e74c3c);
        border-style: dashed;
    }
    
    .route-icon {
        width: 42px;
        height: 42px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 16px;
        flex-shrink: 0;
        box-shadow: 0 4px 15px rgba(0,0,0,0.15);
    }
    
    .route-icon.pickup { 
        background: linear-gradient(135deg, #27ae60, #2ecc71); 
    }
    
    .route-icon.destination { 
        background: linear-gradient(135deg, #d32f2f, #e74c3c); 
    }
    
    .route-text small { 
        color: var(--text-light); 
        display: block; 
        margin-bottom: 5px; 
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .route-text strong { 
        color: var(--text-dark); 
        font-size: 15px;
        line-height: 1.4;
    }
    
    .ride-actions { 
        display: flex; 
        gap: 15px; 
        flex-wrap: wrap;
    }
    
    .btn {
        padding: 16px 32px;
        border: none;
        border-radius: 14px;
        cursor: pointer;
        font-size: 16px;
        font-weight: 600;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 10px;
    }
    
    .btn-success { 
        background: linear-gradient(135deg, #27ae60, #2ecc71); 
        color: white;
        box-shadow: 0 5px 20px rgba(39, 174, 96, 0.35);
    }
    
    .btn-success:hover { 
        transform: translateY(-3px); 
        box-shadow: 0 8px 30px rgba(39, 174, 96, 0.45);
    }
    
    .btn-primary { 
        background: linear-gradient(135deg, #667eea, #764ba2); 
        color: white;
        box-shadow: 0 5px 20px rgba(102, 126, 234, 0.35);
    }
    
    .btn-primary:hover { 
        transform: translateY(-3px);
        box-shadow: 0 8px 30px rgba(102, 126, 234, 0.45);
    }
    
    .btn-danger {
        background: linear-gradient(135deg, #d32f2f, #e74c3c);
        color: white;
    }
    
    .ride-request-card {
        border: 2px solid #e0e0e0;
        border-radius: 18px;
        padding: 25px;
        margin-bottom: 18px;
        transition: all 0.3s ease;
        background: white;
    }
    
    .ride-request-card:hover { 
        border-color: var(--primary-red); 
        box-shadow: 0 10px 30px rgba(211, 47, 47, 0.12);
        transform: translateY(-3px);
    }
    
    .request-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 18px;
    }
    
    .ambulance-type-badge {
        background: linear-gradient(135deg, #d32f2f, #b71c1c);
        color: white;
        padding: 8px 18px;
        border-radius: 25px;
        font-size: 13px;
        font-weight: 600;
    }
    
    .distance-badge {
        color: var(--text-light);
        font-size: 14px;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    
    .distance-badge i { 
        color: var(--primary-red); 
    }
    
    .request-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 18px;
        padding-top: 18px;
        border-top: 1px solid #f0f0f0;
    }
    
    .fare-amount {
        font-size: 28px;
        font-weight: 700;
        color: #27ae60;
    }
    
    .no-rides {
        text-align: center;
        padding: 60px 30px;
        color: #999;
    }
    
    .no-rides i { 
        font-size: 70px; 
        margin-bottom: 25px; 
        opacity: 0.2; 
        display: block;
    }
    
    .no-rides h4 { 
        margin-bottom: 8px; 
        color: #666;
        font-size: 18px;
    }
    
    .no-rides p {
        font-size: 14px;
    }
    
    .dashboard-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
        gap: 25px;
    }
    
    .earnings-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
        margin-bottom: 30px;
    }
    
    .earning-box {
        text-align: center;
        padding: 25px;
        background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
        border-radius: 16px;
        border: 1px solid #eee;
        transition: all 0.3s;
    }
    
    .earning-box:hover {
        transform: translateY(-3px);
        box-shadow: 0 5px 20px rgba(0,0,0,0.08);
    }
    
    .earning-box .amount { 
        font-size: 32px; 
        font-weight: 700; 
        color: #27ae60;
        margin-bottom: 8px;
        line-height: 1;
    }
    
    .earning-box .label { 
        color: var(--text-light); 
        font-size: 14px;
        font-weight: 500;
    }
    
    .recent-ride-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 18px 0;
        border-bottom: 1px solid #f0f0f0;
        transition: all 0.3s;
    }
    
    .recent-ride-item:hover {
        padding-left: 10px;
        background: linear-gradient(90deg, #f8f9fa, transparent);
        margin: 0 -15px;
        padding-right: 15px;
    }
    
    .recent-ride-item:last-child { 
        border-bottom: none; 
    }
    
    .recent-ride-info h5 { 
        color: var(--text-dark); 
        margin-bottom: 5px; 
        font-size: 15px;
    }
    
    .recent-ride-info small { 
        color: var(--text-light); 
        font-size: 12px;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    .recent-ride-amount { 
        font-weight: 700; 
        color: #27ae60;
        font-size: 18px;
    }
    
    .profile-summary {
        display: flex;
        align-items: center;
        gap: 25px;
        padding-bottom: 25px;
        border-bottom: 1px solid #f0f0f0;
        margin-bottom: 25px;
    }
    
    .profile-avatar {
        width: 90px;
        height: 90px;
        background: linear-gradient(135deg, #d32f2f, #b71c1c);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 36px;
        box-shadow: 0 8px 25px rgba(211, 47, 47, 0.3);
        overflow: hidden;
        flex-shrink: 0;
    }
    
    .profile-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .profile-details h4 { 
        color: var(--text-dark); 
        margin-bottom: 8px;
        font-size: 20px;
    }
    
    .profile-details p { 
        color: var(--text-light); 
        font-size: 14px; 
        margin-bottom: 6px;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .profile-details p i {
        color: var(--primary-red);
        width: 16px;
    }
    
    .profile-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 16px;
        border-radius: 25px;
        font-size: 13px;
        margin-top: 10px;
        font-weight: 600;
    }
    
    .badge-verified { 
        background: linear-gradient(135deg, #d4edda, #c3e6cb); 
        color: #155724; 
    }
    
    .badge-pending { 
        background: linear-gradient(135deg, #fff3cd, #ffeeba); 
        color: #856404; 
    }
    
    .vehicle-stats {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 18px;
    }
    
    .vehicle-stat {
        text-align: center;
        padding: 20px;
        background: linear-gradient(135deg, #f8f9fa, #ffffff);
        border-radius: 14px;
        border: 1px solid #eee;
        transition: all 0.3s;
    }
    
    .vehicle-stat:hover {
        transform: translateY(-3px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.08);
    }
    
    .vehicle-stat .label { 
        color: var(--text-light); 
        font-size: 13px; 
        margin-bottom: 8px;
        font-weight: 500;
    }
    
    .vehicle-stat .value { 
        font-weight: 700; 
        color: var(--text-dark);
        font-size: 18px;
    }
    
    .alert {
        padding: 18px 25px;
        border-radius: 14px;
        margin-bottom: 25px;
        display: flex;
        align-items: center;
        gap: 15px;
        font-weight: 500;
    }
    
    .alert-success {
        background: linear-gradient(135deg, #d4edda, #c3e6cb);
        color: #155724;
        border: 1px solid #b1dfbb;
    }
    
    .alert-danger {
        background: linear-gradient(135deg, #f8d7da, #f5c6cb);
        color: #721c24;
        border: 1px solid #f5c6cb;
    }
    
    .alert-warning {
        background: linear-gradient(135deg, #fff3cd, #ffeeba);
        color: #856404;
        border: 1px solid #ffeeba;
    }
    
    .alert i {
        font-size: 22px;
    }
    
    /* Refresh button styling */
    .refresh-btn {
        background: var(--primary-red);
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 25px;
        cursor: pointer;
        font-size: 14px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s;
    }
    
    .refresh-btn:hover {
        background: var(--primary-red-dark);
        transform: scale(1.05);
    }
    
    .refresh-btn i {
        transition: transform 0.3s;
    }
    
    .refresh-btn.loading i {
        animation: spin 1s linear infinite;
    }
    
    @keyframes spin {
        100% { transform: rotate(360deg); }
    }
    
    .countdown {
        color: var(--text-light);
        font-size: 14px;
        font-weight: 600;
    }
    
    @media (max-width: 992px) {
        .online-status-card { 
            flex-direction: column; 
            gap: 25px; 
            text-align: center;
            padding: 35px 30px;
        }
        
        .stats-grid { 
            grid-template-columns: repeat(2, 1fr); 
        }
        
        .dashboard-grid { 
            grid-template-columns: 1fr; 
        }
        
        .ride-actions { 
            flex-direction: column; 
        }
        
        .btn { 
            width: 100%; 
            justify-content: center; 
        }
    }
    
    @media (max-width: 576px) {
        .stats-grid { 
            grid-template-columns: 1fr; 
            gap: 15px;
        }
        
        .stat-card { 
            padding: 25px 20px;
        }
        
        .stat-value { 
            font-size: 32px; 
        }
        
        .earnings-grid { 
            grid-template-columns: 1fr; 
        }
        
        .profile-summary {
            flex-direction: column;
            text-align: center;
        }
        
        .online-toggle-box {
            width: 100%;
            justify-content: center;
        }
    }
</style>

<?php if ($success): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i>
        <span><?php echo htmlspecialchars($success); ?></span>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle"></i>
        <span><?php echo htmlspecialchars($error); ?></span>
    </div>
<?php endif; ?>

<?php if ($driver['status'] === 'Pending'): ?>
    <div class="alert alert-warning">
        <i class="fas fa-clock"></i>
        <span>আপনার অ্যাকাউন্ট যাচাইয়ের অপেক্ষায় আছে। অনুগ্রহ করে অপেক্ষা করুন।</span>
    </div>
<?php endif; ?>

<!-- Online Status Card -->
<div class="online-status-card <?php echo $active_ride ? 'busy' : ($driver['is_online'] ? 'online' : ''); ?>">
    <div class="status-info">
        <?php if ($active_ride): ?>
            <h2><i class="fas fa-car-side"></i> রাইড চলছে</h2>
            <p><?php echo htmlspecialchars($active_ride['patient_name'] ?? ''); ?> - <?php echo $active_ride['status']; ?></p>
        <?php elseif ($driver['is_online']): ?>
            <h2><i class="fas fa-signal"></i> আপনি অনলাইনে আছেন</h2>
            <p>নতুন রাইড রিকোয়েস্টের জন্য অপেক্ষা করুন</p>
            <div class="location-status" id="locationStatus">
                <i class="fas fa-location-dot"></i> লোকেশন খোঁজা হচ্ছে...
            </div>
        <?php else: ?>
            <h2><i class="fas fa-power-off"></i> আপনি অফলাইনে আছেন</h2>
            <p>রাইড পেতে অনলাইন হন</p>
        <?php endif; ?>
    </div>
    
    <form method="POST" id="onlineForm">
        <input type="hidden" name="action" value="toggle_online">
        <div class="online-toggle-box">
            <span><?php echo $driver['is_online'] ? 'অনলাইন' : 'অফলাইন'; ?></span>
            <label class="toggle-switch">
                <input type="checkbox" <?php echo $driver['is_online'] ? 'checked' : ''; ?> 
                       onchange="document.getElementById('onlineForm').submit()">
                <span class="slider"></span>
            </label>
        </div>
    </form>
</div>

<!-- Today's Stats -->
<div class="stats-grid">
    <div class="stat-card rides">
        <div class="icon"><i class="fas fa-route"></i></div>
        <div class="stat-value"><?php echo $today_stats['total_rides'] ?? 0; ?></div>
        <div class="stat-label">আজকের রাইড</div>
    </div>
    <div class="stat-card completed">
        <div class="icon"><i class="fas fa-check-circle"></i></div>
        <div class="stat-value"><?php echo $today_stats['completed'] ?? 0; ?></div>
        <div class="stat-label">সম্পন্ন</div>
    </div>
    <div class="stat-card earnings">
        <div class="icon"><i class="fas fa-money-bill-wave"></i></div>
        <div class="stat-value">৳<?php echo number_format($today_stats['earnings'] ?? 0); ?></div>
        <div class="stat-label">আজকের আয়</div>
    </div>
</div>

<!-- Active Ride -->
<?php if ($active_ride): ?>
<div class="card active-ride-card">
    <div class="card-header">
        <h3><i class="fas fa-car-side"></i> চলমান রাইড</h3>
        <span class="ambulance-type-badge"><?php echo $active_ride['ambulance_type']; ?></span>
    </div>
    <div class="card-body">
        <div class="ride-info-header">
            <h4><?php echo htmlspecialchars($active_ride['patient_name'] ?? 'রোগী'); ?></h4>
            <a href="tel:<?php echo $active_ride['patient_phone'] ?? ''; ?>">
                <i class="fas fa-phone"></i> <?php echo $active_ride['patient_phone'] ?? ''; ?>
            </a>
        </div>
        
        <div class="ride-route">
            <div class="route-point">
                <div class="route-icon pickup"><i class="fas fa-map-marker-alt"></i></div>
                <div class="route-text">
                    <small>পিকআপ লোকেশন</small>
                    <strong><?php echo htmlspecialchars($active_ride['pickup_address'] ?? ''); ?></strong>
                </div>
            </div>
            <div class="route-point">
                <div class="route-icon destination"><i class="fas fa-hospital"></i></div>
                <div class="route-text">
                    <small>গন্তব্য</small>
                    <strong><?php echo htmlspecialchars($active_ride['destination_address'] ?? ''); ?></strong>
                </div>
            </div>
        </div>
        
        <div class="ride-actions">
            <?php if ($active_ride['status'] === 'Accepted'): ?>
                <form method="POST" style="flex: 1;">
                    <input type="hidden" name="action" value="update_ride_status">
                    <input type="hidden" name="ride_id" value="<?php echo $active_ride['id']; ?>">
                    <input type="hidden" name="status" value="In Progress">
                    <button type="submit" class="btn btn-success" style="width: 100%;">
                        <i class="fas fa-user-check"></i> রোগী তুলেছি
                    </button>
                </form>
            <?php else: ?>
                <form method="POST" style="flex: 1;">
                    <input type="hidden" name="action" value="update_ride_status">
                    <input type="hidden" name="ride_id" value="<?php echo $active_ride['id']; ?>">
                    <input type="hidden" name="status" value="Completed">
                    <button type="submit" class="btn btn-success" style="width: 100%;">
                        <i class="fas fa-flag-checkered"></i> রাইড সম্পন্ন (৳<?php echo number_format($active_ride['final_fare'] ?? $active_ride['estimated_fare'] ?? 0); ?>)
                    </button>
                </form>
            <?php endif; ?>
            <a href="https://maps.google.com/?q=<?php echo $active_ride['destination_latitude'] ?? ''; ?>,<?php echo $active_ride['destination_longitude'] ?? ''; ?>" 
               target="_blank" class="btn btn-primary">
                <i class="fas fa-directions"></i> নেভিগেট
            </a>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Pending Ride Requests -->
<?php if ($driver['is_online'] && !$active_ride && $driver['status'] === 'Verified'): ?>
<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-bell"></i> নতুন রিকোয়েস্ট</h3>
        <div style="display: flex; align-items: center; gap: 12px;">
            <button onclick="refreshRequests()" id="refreshBtn" class="refresh-btn">
                <i class="fas fa-sync-alt" id="refreshIcon"></i> রিফ্রেশ
            </button>
            <span id="countdown" class="countdown">১৫s</span>
        </div>
    </div>
    <div class="card-body" id="pendingRidesContainer">
        <?php if (empty($pending_rides)): ?>
            <div class="no-rides">
                <i class="fas fa-search"></i>
                <h4>কোন নতুন রিকোয়েস্ট নেই</h4>
                <p>আশেপাশে কোন রাইড রিকোয়েস্ট নেই। অনুগ্রহ করে অপেক্ষা করুন।</p>
            </div>
        <?php else: ?>
            <?php foreach ($pending_rides as $ride): ?>
                <div class="ride-request-card">
                    <div class="request-header">
                        <span class="ambulance-type-badge"><?php echo $ride['ambulance_type']; ?></span>
                        <span class="distance-badge">
                            <i class="fas fa-location-arrow"></i> <?php echo number_format($ride['distance'], 1); ?> কিমি দূরে
                        </span>
                    </div>
                    
                    <div class="ride-route" style="background: #f8f9fa;">
                        <div class="route-point">
                            <div class="route-icon pickup"><i class="fas fa-map-marker-alt"></i></div>
                            <div class="route-text">
                                <small>পিকআপ</small>
                                <strong><?php echo htmlspecialchars($ride['pickup_address']); ?></strong>
                            </div>
                        </div>
                        <div class="route-point">
                            <div class="route-icon destination"><i class="fas fa-hospital"></i></div>
                            <div class="route-text">
                                <small>গন্তব্য</small>
                                <strong><?php echo htmlspecialchars($ride['destination_address'] ?? ''); ?></strong>
                            </div>
                        </div>
                    </div>
                    
                    <div class="request-footer">
                        <span class="fare-amount">৳<?php echo number_format($ride['estimated_fare'] ?? 0); ?></span>
                        <form method="POST">
                            <input type="hidden" name="action" value="accept_ride">
                            <input type="hidden" name="ride_id" value="<?php echo $ride['id']; ?>">
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-check"></i> গ্রহণ করুন
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<div class="dashboard-grid">
    <!-- Earnings -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-wallet"></i> আয়ের সারাংশ</h3>
            <a href="earnings.php"><i class="fas fa-arrow-right"></i> সব দেখুন</a>
        </div>
        <div class="card-body">
            <div class="earnings-grid">
                <div class="earning-box">
                    <div class="amount">৳<?php echo number_format($weekly_earnings); ?></div>
                    <div class="label">গত ৭ দিন</div>
                </div>
                <div class="earning-box">
                    <div class="amount">৳<?php echo number_format($monthly_earnings); ?></div>
                    <div class="label">এই মাসে</div>
                </div>
            </div>
            
            <h4 style="margin-bottom: 18px; color: var(--text-dark); font-size: 16px; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-history" style="color: var(--text-light);"></i> সাম্প্রতিক রাইড
            </h4>
            <?php if (empty($recent_rides)): ?>
                <p style="color: var(--text-light); text-align: center; padding: 30px;">কোন রাইড নেই</p>
            <?php else: ?>
                <?php foreach ($recent_rides as $ride): ?>
                    <div class="recent-ride-item">
                        <div class="recent-ride-info">
                            <h5><?php echo htmlspecialchars($ride['patient_name'] ?? 'রোগী'); ?></h5>
                            <small><i class="fas fa-clock"></i> <?php echo date('d M, h:i A', strtotime($ride['completed_at'])); ?></small>
                        </div>
                        <div class="recent-ride-amount">৳<?php echo number_format($ride['final_fare'] ?? $ride['estimated_fare'] ?? 0); ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Profile -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-user"></i> প্রোফাইল</h3>
            <a href="profile.php"><i class="fas fa-edit"></i> এডিট</a>
        </div>
        <div class="card-body">
            <div class="profile-summary">
                <div class="profile-avatar">
                    <?php if ($driver['profile_image'] && file_exists('../' . $driver['profile_image'])): ?>
                        <img src="../<?php echo htmlspecialchars($driver['profile_image']); ?>" alt="Profile">
                    <?php else: ?>
                        <i class="fas fa-user"></i>
                    <?php endif; ?>
                </div>
                <div class="profile-details">
                    <h4><?php echo htmlspecialchars($driver['full_name']); ?></h4>
                    <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($driver['phone']); ?></p>
                    <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($driver['email']); ?></p>
                    <span class="profile-badge <?php echo $driver['status'] === 'Verified' ? 'badge-verified' : 'badge-pending'; ?>">
                        <?php echo $driver['status'] === 'Verified' ? '✓ যাচাইকৃত' : '⏳ অপেক্ষমান'; ?>
                    </span>
                </div>
            </div>
            
            <div class="vehicle-stats">
                <div class="vehicle-stat">
                    <div class="label">অ্যাম্বুলেন্স টাইপ</div>
                    <div class="value"><?php echo $driver['ambulance_type']; ?></div>
                </div>
                <div class="vehicle-stat">
                    <div class="label">গাড়ি নম্বর</div>
                    <div class="value"><?php echo htmlspecialchars($driver['ambulance_number'] ?? 'N/A'); ?></div>
                </div>
                <div class="vehicle-stat">
                    <div class="label">মোট রাইড</div>
                    <div class="value"><?php echo $driver['total_rides'] ?? 0; ?></div>
                </div>
                <div class="vehicle-stat">
                    <div class="label">বেস ভাড়া</div>
                    <div class="value">৳<?php echo number_format($pricing['base_fare'] ?? 0); ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Location tracking
    let watchId = null;
    
    function updateLocationStatus(status, color) {
        const el = document.getElementById('locationStatus');
        if (el) {
            el.innerHTML = '<i class="fas fa-location-dot"></i> ' + status;
            el.style.color = color || 'inherit';
        }
    }
    
    function startLocationTracking() {
        if (!navigator.geolocation) {
            updateLocationStatus('লোকেশন সাপোর্ট নেই', '#e74c3c');
            return;
        }
        
        updateLocationStatus('লোকেশন খোঁজা হচ্ছে...', '#f39c12');
        
        watchId = navigator.geolocation.watchPosition(
            function(position) {
                updateLocation(position.coords.latitude, position.coords.longitude);
                updateLocationStatus('লাইভ লোকেশন ON', '#2ecc71');
            },
            function(error) {
                if (error.code === 1) {
                    updateLocationStatus('লোকেশন পার্মিশন দিন', '#e74c3c');
                } else {
                    updateLocationStatus('লোকেশন এরর', '#e74c3c');
                }
            },
            { enableHighAccuracy: true, maximumAge: 30000, timeout: 27000 }
        );
    }
    
    function updateLocation(lat, lng) {
        fetch('../ajax_handler.php?action=update_driver_location', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `lat=${lat}&lng=${lng}`
        }).catch(err => console.log('Location update failed:', err));
    }
    
    // Start tracking if driver is online
    <?php if ($driver['is_online']): ?>
    startLocationTracking();
    <?php endif; ?>
    
    // Auto-refresh pending rides every 15 seconds with countdown
    <?php if ($driver['is_online'] && !$active_ride && $driver['status'] === 'Verified'): ?>
    let countdown = 15;
    const countdownEl = document.getElementById('countdown');
    
    function updateCountdown() {
        countdown--;
        if (countdownEl) {
            countdownEl.textContent = countdown + 's';
        }
        if (countdown <= 0) {
            refreshRequests();
        }
    }
    
    setInterval(updateCountdown, 1000);
    <?php endif; ?>
    
    // Manual refresh function
    function refreshRequests() {
        const btn = document.getElementById('refreshBtn');
        const icon = document.getElementById('refreshIcon');
        if (btn) {
            btn.classList.add('loading');
            btn.disabled = true;
        }
        if (icon) icon.classList.add('fa-spin');
        location.reload();
    }
</script>

<?php include 'includes/footer.php'; ?>
