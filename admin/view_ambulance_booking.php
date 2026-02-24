<?php
include_once('includes/header.php');

// Security checks
if (!in_array($_SESSION['admin_user_role'], ['SuperHospitalAdmin', 'SubHospitalAdmin']) || !isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "<p class='admin-content'>Permission Denied.</p>"; include_once('includes/footer.php'); exit();
}

$booking_id = (int)$_GET['id'];
$role = $_SESSION['admin_user_role'];
$admin_branch_id = $_SESSION['admin_current_branch_id'] ?? ($_SESSION['admin_branch_id'] ?? 0);

// Fetch all details for this specific booking
$stmt = $conn->prepare(
    "SELECT ab.*, hb.hospital_id, h.name as hospital_name, hb.branch_name, u.full_name as patient_name, u.phone as patient_phone, NULL as vehicle_number, NULL as driver_phone
     FROM bookings ab
     JOIN hospital_branches hb ON ab.branch_id = hb.id
     JOIN hospitals h ON hb.hospital_id = h.id
     LEFT JOIN users u ON ab.user_id = u.id
     WHERE ab.id = ? AND ab.booking_type = 'ambulance'
");
$stmt->bind_param("i", $booking_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    echo "<p class='admin-content'>Booking not found.</p>"; include_once('includes/footer.php'); exit();
}
$booking = $result->fetch_assoc();
$stmt->close();

// --- FINAL PERMISSION CHECK ---
$is_allowed = false;
if ($role === 'SubHospitalAdmin' && $booking['branch_id'] == $admin_branch_id) {
    $is_allowed = true;
} elseif ($role === 'SuperHospitalAdmin') {
    $stmt = $conn->prepare("SELECT hospital_id FROM hospital_branches WHERE id = ?");
    $stmt->bind_param("i", $admin_branch_id);
    $stmt->execute();
    $result_hosp = $stmt->get_result();
    $super_admin_hospital_id = $result_hosp->fetch_assoc()['hospital_id'];
    $stmt->close();
    if ($booking['hospital_id'] == $super_admin_hospital_id) {
        $is_allowed = true;
    }
}

if (!$is_allowed) {
    echo "<p class='admin-content'>You do not have permission to view this booking's details.</p>"; include_once('includes/footer.php'); exit();
}
?>

<head>
    <style>
        @media print {
            body {
                background-color: white;
            }
            .admin-header, .admin-sidebar, .admin-main-content .button-container, .hide-on-print {
                display: none !important;
            }
            .admin-main-content {
                display: block;
                width: 100%;
                padding: 0;
            }
            .admin-content {
                padding: 0;
            }
            .details-view-container {
                box-shadow: none;
                border: none;
                padding: 0;
            }
        }
        @page {
            size: A4;
            margin: 20mm;
        }
    </style>
</head>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <!-- ========================================= -->
        <!-- NEW: HEADER WITH PRINT BUTTON -->
        <!-- ========================================= -->
        <div class="page-title-with-action">
            <h1>বুকিং বিবরণী - #<?= $booking['id'] ?></h1>
            <button onclick="window.print()" class="btn btn-primary-action" style="width: auto;">🖨️ প্রিন্ট করুন</button>
        </div>
        
        <div class="details-view-container">
            <!-- Patient Details -->
            <div class="details-card">
                <h3>রোগীর তথ্য</h3>
                <div class="details-row"><label>নাম:</label><span><?= htmlspecialchars($booking['patient_name']) ?></span></div>
                <div class="details-row"><label>ফোন:</label><span><?= htmlspecialchars($booking['patient_phone']) ?></span></div>
            </div>

            <!-- Booking Details -->
            <div class="details-card">
                <h3>বুকিং-এর বিবরণ</h3>
                <div class="details-row"><label>পিক-আপ লোকেশন:</label><span><?= htmlspecialchars($booking['pickup_location']) ?></span></div>
                <div class="details-row"><label>গন্তব্য:</label><span><?= htmlspecialchars($booking['destination']) ?></span></div>
                <div class="details-row"><label>আবেদনের সময়:</label><span><?= date("d M Y, h:i A", strtotime($booking['created_at'])) ?></span></div>
                <div class="details-row"><label>শেষ আপডেট:</label><span><?= date("d M Y, h:i A", strtotime($booking['updated_at'])) ?></span></div>
                <div class="details-row"><label>চূড়ান্ত স্ট্যাটাস:</label><span><span class="status-badge status-<?= strtolower($booking['status']) ?>"><?= $booking['status'] ?></span></span></div>
            </div>

            <!-- Ambulance Details -->
            <div class="details-card">
                <h3>অ্যাম্বুলেন্সের বিবরণ</h3>
                <div class="details-row"><label>বরাদ্দকৃত গাড়ি:</label><span><?= htmlspecialchars($booking['vehicle_number'] ?? 'N/A') ?></span></div>
                <div class="details-row"><label>ড্রাইভারের ফোন:</label><span><?= htmlspecialchars($booking['driver_phone'] ?? 'N/A') ?></span></div>
                <div class="details-row"><label>হাসপাতাল:</label><span><?= htmlspecialchars($booking['hospital_name']) ?></span></div>
                <div class="details-row"><label>শাখা:</label><span><?= htmlspecialchars($booking['branch_name']) ?></span></div>
            </div>
        </div>

        <div class="button-container hide-on-print" style="justify-content: flex-start;">
            <a href="ambulance_history.php" class="btn btn-secondary">← ইতিহাসে ফিরে যান</a>
        </div>
    </section>
</div>

<?php 
$conn->close();
include_once('includes/footer.php'); 
?>
