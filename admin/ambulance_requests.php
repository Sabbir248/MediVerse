<?php
session_start();
include_once('../includes/db_config.php');

// --- Handle ALL Actions: Confirm, On The Way, Completed, Reject ---
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    $booking_id = 0;
    
    // For confirm action, booking_id can be in POST (from form) or GET (from link)
    if ($action === 'confirm' && isset($_POST['booking_id'])) {
        $booking_id = (int)$_POST['booking_id'];
    } elseif (isset($_GET['booking_id'])) {
        $booking_id = (int)$_GET['booking_id'];
    }
    
    if (!empty($booking_id) || $action === 'confirm') {
        $branch_id = $_SESSION['admin_current_branch_id'] ?? ($_SESSION['admin_branch_id'] ?? 0);
        
        $conn->begin_transaction();
        try {
            if ($action === 'confirm') {
                $ambulance_id = isset($_POST['ambulance_id']) ? (int)$_POST['ambulance_id'] : 0;
                if (empty($ambulance_id)) throw new Exception("Please select an available ambulance.");
                
                $stmt_update_ambulance = $conn->prepare("UPDATE ambulances SET status = 'On-Duty' WHERE id = ? AND branch_id = ? AND status = 'Available'");
                $stmt_update_ambulance->bind_param("ii", $ambulance_id, $branch_id);
                $stmt_update_ambulance->execute();
                $stmt = $conn->prepare("UPDATE bookings SET status = 'Confirmed', reference_id = ? WHERE id = ? AND branch_id = ?");
                $stmt->bind_param("iii", $ambulance_id, $booking_id, $branch_id);
                $stmt->execute();
                
                $success = "Request confirmed and ambulance assigned.";

            } elseif ($action === 'on_the_way') {
                $stmt = $conn->prepare("UPDATE bookings SET status = 'On The Way' WHERE id = ? AND branch_id = ? AND status = 'Confirmed'");
                $stmt->bind_param("ii", $booking_id, $branch_id);
                $stmt->execute();
                $success = "Status updated to 'On The Way'.";

            } elseif ($action === 'completed') {
                $stmt = $conn->prepare("SELECT reference_id FROM bookings WHERE id = ? AND booking_type = 'ambulance'");
                $stmt->bind_param("i", $booking_id);
                $stmt->execute();
                $ambulance_id_q = $stmt->get_result();
                $ambulance_id = $ambulance_id_q->fetch_assoc()['reference_id'];
                $stmt->close();
                
                $stmt = $conn->prepare("UPDATE bookings SET status = 'Completed' WHERE id = ? AND branch_id = ?");
                $stmt->bind_param("ii", $booking_id, $branch_id);
                $stmt->execute();
                
                if($ambulance_id) { 
                    $stmt = $conn->prepare("UPDATE ambulances SET status = 'Available' WHERE id = ?");
                    $stmt->bind_param("i", $ambulance_id);
                    $stmt->execute();
                }
                $success = "Booking marked as 'Completed'.";

            } elseif ($action === 'reject') {
                 // First check if the booking exists
                 $check_stmt = $conn->prepare("SELECT id, status, booking_type FROM bookings WHERE id = ?");
                 $check_stmt->bind_param("i", $booking_id);
                 $check_stmt->execute();
                 $check_result = $check_stmt->get_result();
                 $booking_exists = $check_result->fetch_assoc();
                 $check_stmt->close();
                  
                 if (!$booking_exists) {
                     $error = "Booking ID $booking_id not found in database.";
                 } else {
                     $role = $_SESSION['admin_user_role'];
                     if ($role === 'SuperHospitalAdmin') {
                         $stmt = $conn->prepare("UPDATE bookings SET status = 'Cancelled' WHERE id = ?");
                         $stmt->bind_param("i", $booking_id);
                     } else {
                         $stmt = $conn->prepare("UPDATE bookings SET status = 'Cancelled' WHERE id = ? AND branch_id = ?");
                         $stmt->bind_param("ii", $booking_id, $branch_id);
                     }
                     $stmt->execute();
                     $affected = $stmt->affected_rows;
                     $stmt->close();
                      
                     if ($affected > 0) {
                         $success = "Booking request has been cancelled.";
                     } else {
                         $error = "Could not cancel booking ID: $booking_id. Status: " . ($booking_exists['status'] ?? 'unknown') . ". Please check permissions.";
                     }
                 }
            }
            $conn->commit();
        } catch (Exception $e) { $conn->rollback(); $error = "An error occurred: " . $e->getMessage(); }
        header("Location: ambulance_requests.php?success=" . urlencode($success) . "&error=" . urlencode($error));
        exit();
    }
}

include_once('includes/header.php');

// Security Check for Hospital Admins
if (!in_array($_SESSION['admin_user_role'], ['SuperHospitalAdmin', 'SubHospitalAdmin'])) {
    echo "<p class='admin-content'>Permission Denied.</p>"; include_once('includes/footer.php'); exit();
}
$role = $_SESSION['admin_user_role'];
$branch_id = $_SESSION['admin_current_branch_id'] ?? ($_SESSION['admin_branch_id'] ?? 0);

// Find the hospital ID for the logged-in admin
$stmt = $conn->prepare("SELECT hospital_id FROM hospital_branches WHERE id = ?");
$stmt->bind_param("i", $branch_id);
$stmt->execute();
$hospital_id = $stmt->get_result()->fetch_assoc()['hospital_id'];
$stmt->close();

// Fetch "active" requests from bookings table (hospital-based ambulance)
$hospital_bookings = [];
// Both SuperHospitalAdmin and SubHospitalAdmin now see only their currently selected branch
$stmt = $conn->prepare("
    SELECT b.*, hb.branch_name, u.full_name as patient_name, u.phone as patient_phone 
    FROM bookings b 
    LEFT JOIN hospital_branches hb ON b.branch_id = hb.id 
    LEFT JOIN users u ON b.user_id = u.id
    WHERE b.branch_id = ? AND b.booking_type = 'ambulance' AND b.status IN ('Pending', 'Confirmed', 'On The Way') 
    ORDER BY FIELD(b.status, 'Pending', 'Confirmed', 'On The Way'), b.created_at ASC
");
$stmt->bind_param("i", $branch_id);
$stmt->execute();
$hospital_bookings_result = $stmt->get_result();
while ($row = $hospital_bookings_result->fetch_assoc()) {
    $row['source'] = 'hospital';
    $hospital_bookings[] = $row;
}
$stmt->close();

// Fetch available ambulances for the branch
$stmt = $conn->prepare("SELECT id, vehicle_number FROM vw_available_ambulances WHERE branch_id = ?");
$stmt->bind_param("i", $branch_id);
$stmt->execute();
$available_ambulances = $stmt->get_result();
$stmt->close();

// Count requests by status
$pending_count = 0;
$confirmed_count = 0;
$on_the_way_count = 0;
foreach ($hospital_bookings as $req) {
    if ($req['status'] === 'Pending') $pending_count++;
    elseif ($req['status'] === 'Confirmed') $confirmed_count++;
    elseif ($req['status'] === 'On The Way') $on_the_way_count++;
}

// Merge and sort all requests
$all_requests = $hospital_bookings;
usort($all_requests, function($a, $b) {
    $status_priority = ['Pending' => 1, 'Requested' => 1, 'Confirmed' => 2, 'Accepted' => 2, 'On The Way' => 3, 'Driver En Route' => 3, 'Arrived' => 4, 'In Progress' => 5];
    $status_a = $status_priority[$a['status']] ?? 10;
    $status_b = $status_priority[$b['status']] ?? 10;
    if ($status_a != $status_b) return $status_a - $status_b;
    $date_a = strtotime($a['created_at'] ?? $a['requested_at']);
    $date_b = strtotime($b['created_at'] ?? $b['requested_at']);
    return $date_a - $date_b;
});
?>

<style>
/* Ambulance Requests Page Styles */

/* Statistics Cards */
.request-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.request-stat-card {
    background: linear-gradient(135deg, #fff 0%, #f8f9fa 100%);
    border-radius: 12px;
    padding: 25px;
    display: flex;
    align-items: center;
    gap: 20px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
    border: 1px solid #eee;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.request-stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
}

.request-stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
}

.request-stat-icon.pending { background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%); }
.request-stat-icon.confirmed { background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); }
.request-stat-icon.onway { background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%); }

.request-stat-info h3 {
    margin: 0;
    font-size: 28px;
    font-weight: 700;
    color: #2c3e50;
}

.request-stat-info p {
    margin: 5px 0 0;
    color: #7f8c8d;
    font-size: 14px;
}

/* Request Card */
.request-card {
    background: #fff;
    border-radius: 16px;
    padding: 25px;
    margin-bottom: 20px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid #eee;
    transition: all 0.3s ease;
}

.request-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
}

.request-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid #f0f0f0;
}

.patient-info-box {
    display: flex;
    align-items: center;
    gap: 15px;
}

.patient-avatar {
    width: 55px;
    height: 55px;
    border-radius: 50%;
    background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    font-weight: 700;
    box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
}

.patient-details h3 {
    margin: 0 0 4px 0;
    font-size: 18px;
    color: #2c3e50;
}

.patient-details a {
    color: #3498db;
    text-decoration: none;
    font-size: 14px;
    transition: color 0.2s;
}

.patient-details a:hover {
    color: #2980b9;
}

/* Status Badge */
.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 10px 16px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 600;
}

.status-badge.pending {
    background: linear-gradient(135deg, #fff3cd 0%, #ffeeba 100%);
    color: #856404;
}

.status-badge.confirmed {
    background: linear-gradient(135deg, #d1ecf1 0%, #bee5eb 100%);
    color: #0c5460;
}

.status-badge.on_the_way,
.status-badge.on-the-way {
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    color: #155724;
}

.status-badge::before {
    content: '';
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: currentColor;
}

/* Location Info */
.location-grid {
    display: grid;
    grid-template-columns: 1fr auto 1fr;
    gap: 15px;
    align-items: center;
    margin-bottom: 20px;
}

.location-item {
    display: flex;
    align-items: flex-start;
    gap: 12px;
}

.location-icon {
    width: 45px;
    height: 45px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    flex-shrink: 0;
}

.location-icon.pickup {
    background: linear-gradient(135deg, #d1ecf1 0%, #bee5eb 100%);
}

.location-icon.destination {
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
}

.location-text .label {
    display: block;
    font-size: 12px;
    color: #95a5a6;
    margin-bottom: 4px;
    font-weight: 600;
}

.location-text strong {
    display: block;
    font-size: 15px;
    color: #2c3e50;
    line-height: 1.4;
}

.location-arrow {
    color: #667eea;
    font-size: 24px;
}

/* Request Time */
.request-time {
    font-size: 13px;
    color: #7f8c8d;
    display: flex;
    align-items: center;
    gap: 8px;
    padding-top: 15px;
    border-top: 1px solid #f0f0f0;
}

/* Action Buttons */
.action-buttons {
    display: flex;
    gap: 12px;
    margin-top: 20px;
    padding-top: 15px;
    border-top: 1px solid #f0f0f0;
}

.action-btn {
    flex: 1;
    padding: 12px 20px;
    border: none;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    text-decoration: none;
}

.action-btn.confirm {
    background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
    color: #fff;
}

.action-btn.confirm:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(39, 174, 96, 0.4);
}

.action-btn.reject {
    background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
    color: #fff;
}

.action-btn.reject:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(231, 76, 60, 0.4);
}

.action-btn.onway {
    background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%);
    color: #fff;
}

.action-btn.onway:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(155, 89, 182, 0.4);
}

.action-btn.completed {
    background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
    color: #fff;
}

.action-btn.completed:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(52, 152, 219, 0.4);
}

/* Alert Messages */
.alert {
    padding: 16px 20px;
    border-radius: 10px;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    gap: 12px;
    animation: slideIn 0.3s ease;
}

@keyframes slideIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

.alert-success {
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    color: #155724;
    border: 1px solid #b1dfbb;
}

.alert-error {
    background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.alert-icon {
    font-size: 20px;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 80px 20px;
    background: #fff;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
}

.empty-state-icon {
    font-size: 70px;
    margin-bottom: 25px;
}

.empty-state h3 {
    margin: 0 0 10px;
    color: #2c3e50;
    font-size: 22px;
}

.empty-state p {
    margin: 0;
    color: #7f8c8d;
    font-size: 15px;
}

/* Modal Styles */
.modal-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.8);
    z-index: 9999;
    justify-content: center;
    align-items: center;
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.modal-content {
    background: #fff;
    padding: 30px;
    border-radius: 16px;
    max-width: 500px;
    width: 90%;
    max-height: 90vh;
    overflow-y: auto;
    animation: scaleIn 0.3s ease;
}

@keyframes scaleIn {
    from { transform: scale(0.9); opacity: 0; }
    to { transform: scale(1); opacity: 1; }
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 2px solid #f0f0f0;
}

.modal-header h3 {
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
    color: #2c3e50;
}

.modal-close {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: #fdf2f2;
    color: #e74c3c;
    border: none;
    font-size: 20px;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
}

.modal-close:hover {
    background: #e74c3c;
    color: #fff;
}

.modal-details {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 12px;
    margin-bottom: 20px;
}

.modal-detail-row {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px solid #e9ecef;
}

.modal-detail-row:last-child {
    border-bottom: none;
}

.modal-detail-row strong {
    color: #5a6c7d;
}

.modal-detail-row span {
    color: #2c3e50;
    font-weight: 600;
}

/* Ambulance Dropdown */
.ambulance-select-container {
    margin-bottom: 20px;
}

.select-label {
    display: block;
    font-weight: 600;
    color: #34495e;
    margin-bottom: 10px;
}

.ambulance-dropdown {
    position: relative;
}

.dropdown-selected {
    padding: 14px 16px;
    background: #f8f9fa;
    border: 2px solid #e9ecef;
    border-radius: 10px;
    cursor: pointer;
    display: flex;
    justify-content: space-between;
    align-items: center;
    transition: all 0.3s ease;
}

.dropdown-selected:hover {
    border-color: #667eea;
}

.dropdown-options {
    display: none;
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: #fff;
    border: 2px solid #e9ecef;
    border-radius: 10px;
    margin-top: 5px;
    max-height: 250px;
    overflow-y: auto;
    z-index: 100;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
}

.dropdown-options.show {
    display: block;
}

.ambulance-option {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px 16px;
    cursor: pointer;
    transition: background 0.2s ease;
    border-bottom: 1px solid #f0f0f0;
}

.ambulance-option:hover {
    background: #f8f9fa;
}

.ambulance-option:last-child {
    border-bottom: none;
}

.ambulance-option-icon {
    font-size: 24px;
}

.ambulance-option-info {
    flex: 1;
}

.ambulance-option-info strong {
    display: block;
    color: #2c3e50;
    font-size: 15px;
}

.ambulance-option-info span {
    font-size: 13px;
    color: #7f8c8d;
}

/* Ambulance Preview */
.ambulance-preview {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 12px;
    padding: 20px;
    color: #fff;
    margin-bottom: 20px;
}

.ambulance-preview h4 {
    margin: 0 0 15px 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.preview-details {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
}

.preview-details p {
    margin: 0;
    font-size: 13px;
    opacity: 0.9;
}

.preview-details strong {
    display: block;
    font-size: 14px;
    margin-bottom: 2px;
}

/* Modal Buttons */
.modal-buttons {
    display: flex;
    gap: 12px;
}

.modal-btn {
    flex: 1;
    padding: 14px 20px;
    border: none;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
}

.modal-btn.cancel {
    background: #f0f0f0;
    color: #5a6c7d;
}

.modal-btn.cancel:hover {
    background: #e0e0e0;
}

.modal-btn.confirm {
    background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
    color: #fff;
}

.modal-btn.confirm:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(39, 174, 96, 0.4);
}

.modal-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
    transform: none !important;
    box-shadow: none !important;
}

/* Responsive */
@media (max-width: 768px) {
    .request-stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .location-grid {
        grid-template-columns: 1fr;
        gap: 10px;
    }
    
    .location-arrow {
        transform: rotate(90deg);
        margin: 5px 0 5px 25px;
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .action-btn {
        width: 100%;
    }
    
    .modal-buttons {
        flex-direction: column;
    }
}
</style>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        
        <!-- Page Header -->
        <div class="page-header" style="margin-bottom: 30px;">
            <h1 style="font-size: 28px; margin: 0 0 8px 0; color: #2c3e50;">
                <span style="margin-right: 10px;">🚑</span>অ্যাম্বুলেন্স রিকুয়েস্ট
            </h1>
            <p style="margin: 0; color: #7f8c8d;">অ্যাম্বুলেন্স বুকিং অনুরোধগুলি পরিচালনা করুন</p>
        </div>

        <!-- Success/Error Messages -->
        <?php if(!empty($_GET['success'])): ?>
            <div class="alert alert-success">
                <span class="alert-icon">✅</span>
                <span><?= htmlspecialchars(urldecode($_GET['success'])) ?></span>
            </div>
        <?php endif; ?>
        <?php if(!empty($_GET['error'])): ?>
            <div class="alert alert-error">
                <span class="alert-icon">⚠️</span>
                <span><?= htmlspecialchars(urldecode($_GET['error'])) ?></span>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="request-stats-grid">
            <div class="request-stat-card">
                <div class="request-stat-icon pending">⏳</div>
                <div class="request-stat-info">
                    <h3><?= $pending_count ?></h3>
                    <p>পেন্ডিং</p>
                </div>
            </div>
            <div class="request-stat-card">
                <div class="request-stat-icon confirmed">✓</div>
                <div class="request-stat-info">
                    <h3><?= $confirmed_count ?></h3>
                    <p>নিশ্চিত</p>
                </div>
            </div>
            <div class="request-stat-card">
                <div class="request-stat-icon onway">🚐</div>
                <div class="request-stat-info">
                    <h3><?= $on_the_way_count ?></h3>
                    <p>রাস্তায়</p>
                </div>
            </div>
        </div>

        <!-- Requests Cards -->
        <?php if(!empty($all_requests)): ?>
            <?php foreach($all_requests as $req): ?>
                <div class="request-card">
                    <div class="request-header">
                        <div class="patient-info-box">
                            <div class="patient-avatar"><?= strtoupper(substr($req['patient_name'] ?? 'P', 0, 1)) ?></div>
                            <div class="patient-details">
                                <h3><?= htmlspecialchars($req['patient_name'] ?? 'Unknown') ?></h3>
                                <a href="tel:<?= htmlspecialchars($req['patient_phone'] ?? '') ?>">📞 <?= htmlspecialchars($req['patient_phone'] ?? 'N/A') ?></a>
                            </div>
                        </div>
                        <?php
                        $status_class = str_replace(' ', '_', strtolower($req['status']));
                        $status_bn = [
                            'Pending' => 'পেন্ডিং',
                            'Confirmed' => 'নিশ্চিত',
                            'On The Way' => 'রাস্তায়',
                            'Completed' => 'সম্পন্ন',
                            'Cancelled' => 'বাতিল'
                        ];
                        ?>
                        <span class="status-badge <?= $status_class ?>"><?= $status_bn[$req['status']] ?? $req['status'] ?></span>
                    </div>
                    
                    <div class="location-grid">
                        <div class="location-item">
                            <div class="location-icon pickup">📍</div>
                            <div class="location-text">
                                <span class="label">পিকআপ</span>
                                <strong><?= htmlspecialchars($req['pickup_location'] ?? $req['pickup_address'] ?? 'N/A') ?></strong>
                            </div>
                        </div>
                        <div class="location-arrow">→</div>
                        <div class="location-item">
                            <div class="location-icon destination">🏁</div>
                            <div class="location-text">
                                <span class="label">গন্তব্য</span>
                                <strong><?= htmlspecialchars($req['destination'] ?? $req['destination_address'] ?? 'N/A') ?></strong>
                            </div>
                        </div>
                    </div>
                    
                    <div class="request-time">
                        🕐 অনুরোধ করা হয়েছে: <?= date('d M Y, h:i A', strtotime($req['created_at'] ?? $req['requested_at'])) ?>
                    </div>
                    
                    <div class="action-buttons">
                        <?php if (($req['status'] === 'Pending' || $req['status'] === 'Requested') && $req['source'] === 'hospital'): ?>
                            <button class="action-btn confirm open-confirm-modal-btn" 
                                data-bookingid="<?= $req['id'] ?>"
                                data-patientname="<?= htmlspecialchars($req['patient_name'] ?? '') ?>"
                                data-patientphone="<?= htmlspecialchars($req['patient_phone'] ?? '') ?>"
                                data-pickup="<?= htmlspecialchars($req['pickup_location'] ?? $req['pickup_address'] ?? '') ?>"
                                data-destination="<?= htmlspecialchars($req['destination'] ?? $req['destination_address'] ?? '') ?>">
                                ✓ নিশ্চিত করুন
                            </button>
                            <a href="ambulance_requests.php?booking_id=<?= $req['id'] ?>&action=reject" class="action-btn reject" onclick="return confirm('আপনি কি নিশ্চিত যে এই বুকিং বাতিল করতে চান?')">✕ বাতিল</a>
                        <?php elseif ($req['status'] === 'Confirmed' || $req['status'] === 'Accepted'): ?>
                            <a href="ambulance_requests.php?booking_id=<?= $req['id'] ?>&action=on_the_way" class="action-btn onway" onclick="return confirm('আপনি কি নিশ্চিত যে অ্যাম্বুলেন্স রাস্তায় রয়েছে চিহ্নিত করতে চান?')">🚐 রাস্তায়</a>
                        <?php elseif ($req['status'] === 'On The Way' || $req['status'] === 'Driver En Route'): ?>
                            <span class="status-badge on_the_way">🚐 রাস্তায় আছে</span>
                            <a href="ambulance_requests.php?booking_id=<?= $req['id'] ?>&action=completed" class="action-btn completed">✓ সম্পন্ন</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">🚑</div>
                <h3>কোনো রিকুয়েস্ট নেই</h3>
                <p>বর্তমানে কোনো অ্যাম্বুলেন্স বুকিং রিকুয়েস্ট পাওয়া যায়নি।</p>
            </div>
        <?php endif; ?>

    </section>
</div>

<!-- Confirmation Modal -->
<div id="confirmModal" class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header">
            <h3>🚑 রিকুয়েস্ট নিশ্চিত করুন</h3>
            <button class="modal-close" onclick="closeConfirmModal()">×</button>
        </div>
        <div class="modal-body">
            <div class="modal-details">
                <div class="modal-detail-row">
                    <strong>রিকুয়েস্ট আইডি</strong>
                    <span id="modal_booking_display"></span>
                </div>
                <div class="modal-detail-row">
                    <strong>রোগী</strong>
                    <span id="modal_patient_name"></span>
                </div>
                <div class="modal-detail-row">
                    <strong>ফোন</strong>
                    <span id="modal_patient_phone"></span>
                </div>
                <div class="modal-detail-row">
                    <strong>পিকআপ</strong>
                    <span id="modal_pickup_location"></span>
                </div>
                <div class="modal-detail-row">
                    <strong>গন্তব্য</strong>
                    <span id="modal_dropoff_location"></span>
                </div>
            </div>
            
            <form method="POST" action="ambulance_requests.php?action=confirm">
                <input type="hidden" name="booking_id" id="modal_booking_id">
                <div class="ambulance-select-container">
                    <label class="select-label">অ্যাম্বুলেন্স নির্বাচন করুন</label>
                    <div class="ambulance-dropdown">
                        <div class="dropdown-selected" id="dropdown_selected" onclick="toggleDropdown()">
                            <span>🚑 অ্যাম্বুলেন্স নির্বাচন করুন</span>
                            <span>▼</span>
                        </div>
                        <div class="dropdown-options" id="dropdown_options">
                            <?php if ($available_ambulances && $available_ambulances->num_rows > 0): ?>
                                <?php $available_ambulances->data_seek(0); while($amb = $available_ambulances->fetch_assoc()): ?>
                                    <div class="ambulance-option" onclick="selectAmbulance(<?= $amb['id'] ?>, '<?= htmlspecialchars($amb['vehicle_number']) ?>', '<?= htmlspecialchars($amb['vehicle_type'] ?? 'General') ?>', '<?= htmlspecialchars($amb['driver_name'] ?? 'N/A') ?>', '<?= htmlspecialchars($amb['driver_phone'] ?? 'N/A') ?>')">
                                        <div class="ambulance-option-icon">🚐</div>
                                        <div class="ambulance-option-info">
                                            <strong><?= htmlspecialchars($amb['vehicle_number']) ?></strong>
                                            <span><?= htmlspecialchars($amb['vehicle_type'] ?? 'General') ?> • <?= htmlspecialchars($amb['driver_name'] ?? 'N/A') ?></span>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="ambulance-option" style="cursor: default;">
                                    <div class="ambulance-option-icon">🚫</div>
                                    <div class="ambulance-option-info">
                                        <strong>কোনো অ্যাম্বুলেন্স নেই</strong>
                                        <span>প্রথমে অ্যাম্বুলেন্স যোগ করুন</span>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <input type="hidden" name="ambulance_id" id="selected_ambulance_id" required>
                </div>
                
                <div class="ambulance-preview" id="ambulance_preview" style="display: none;">
                    <h4>🚐 নির্বাচিত অ্যাম্বুলেন্স</h4>
                    <div class="preview-details">
                        <div>
                            <strong>গাড়ি</strong>
                            <span id="preview_vehicle"></span>
                        </div>
                        <div>
                            <strong>ধরন</strong>
                            <span id="preview_type"></span>
                        </div>
                        <div>
                            <strong>ড্রাইভার</strong>
                            <span id="preview_driver"></span>
                        </div>
                        <div>
                            <strong>ফোন</strong>
                            <span id="preview_driver_phone"></span>
                        </div>
                    </div>
                </div>
                
                <div class="modal-buttons">
                    <button type="button" onclick="closeConfirmModal()" class="modal-btn cancel">বাতিল</button>
                    <button type="submit" class="modal-btn confirm" id="confirm_submit_btn" disabled>✓ নিশ্চিত করুন</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleDropdown() {
    const dropdown = document.getElementById('dropdown_options');
    dropdown.classList.toggle('show');
}

function selectAmbulance(id, vehicle, type, driver, driverPhone) {
    document.getElementById('selected_ambulance_id').value = id;
    document.getElementById('dropdown_selected').innerHTML = '<span>🚐 ' + vehicle + ' - ' + type + '</span><span>✓</span>';
    
    const preview = document.getElementById('ambulance_preview');
    preview.style.display = 'block';
    document.getElementById('preview_vehicle').textContent = vehicle;
    document.getElementById('preview_type').textContent = type;
    document.getElementById('preview_driver').textContent = driver;
    document.getElementById('preview_driver_phone').textContent = driverPhone;
    
    document.getElementById('confirm_submit_btn').disabled = false;
    
    document.getElementById('dropdown_options').classList.remove('show');
}

function closeConfirmModal() {
    document.getElementById('confirmModal').style.display = 'none';
    document.getElementById('selected_ambulance_id').value = '';
    document.getElementById('dropdown_selected').innerHTML = '<span>🚑 অ্যাম্বুলেন্স নির্বাচন করুন</span><span>▼</span>';
    document.getElementById('ambulance_preview').style.display = 'none';
    document.getElementById('confirm_submit_btn').disabled = true;
    document.getElementById('dropdown_options').classList.remove('show');
}

document.querySelectorAll('.open-confirm-modal-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('modal_booking_id').value = this.dataset.bookingid;
        document.getElementById('modal_booking_display').textContent = this.dataset.bookingid;
        document.getElementById('modal_pickup_location').textContent = this.dataset.pickup || 'N/A';
        document.getElementById('modal_dropoff_location').textContent = this.dataset.destination || 'N/A';
        document.getElementById('modal_patient_name').textContent = this.dataset.patientname || 'N/A';
        document.getElementById('modal_patient_phone').textContent = this.dataset.patientphone || 'N/A';
        
        document.getElementById('confirmModal').style.display = 'flex';
    });
});

// Close dropdown when clicking outside
document.addEventListener('click', function(event) {
    const modal = document.getElementById('confirmModal');
    const dropdown = document.getElementById('dropdown_options');
    const selected = document.getElementById('dropdown_selected');
    
    if (event.target === modal) {
        closeConfirmModal();
    }
    
    if (!selected.contains(event.target) && !dropdown.contains(event.target)) {
        dropdown.classList.remove('show');
    }
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeConfirmModal();
});
</script>

<?php include_once('includes/footer.php'); ?>
