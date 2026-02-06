<?php
include_once('includes/db_config.php');
include_once('includes/header.php');

// Security: Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$user_id = $_SESSION['user_id'];

// --- Handle Ambulance Booking Cancellation ---
if (isset($_GET['action']) && $_GET['action'] === 'cancel_ambulance' && isset($_GET['booking_id'])) {
    $booking_id_to_cancel = (int)$_GET['booking_id'];
    
    // Security check: Make sure the booking belongs to the logged-in user and is still 'Pending'
    $stmt = $conn->prepare("UPDATE bookings SET status = 'Cancelled' WHERE id = ? AND user_id = ? AND status = 'Pending' AND booking_type = 'ambulance'");
    $stmt->bind_param("ii", $booking_id_to_cancel, $user_id);
    $stmt->execute();
    
    // Redirect to the dashboard to show the updated status and clear URL parameters
    header("Location: dashboard.php");
    exit();
}

// --- Fetch Dashboard Statistics ---
$stmt_appointments = $conn->prepare("SELECT COUNT(id) AS count FROM vw_active_appointments WHERE user_id = ?");
$stmt_appointments->bind_param("i", $user_id);
$stmt_appointments->execute();
$total_appointments = $stmt_appointments->get_result()->fetch_assoc()['count'];

$stmt_prescriptions = $conn->prepare("SELECT COUNT(p.id) AS count FROM vw_active_prescriptions p JOIN vw_active_appointments a ON p.booking_id = a.id WHERE a.user_id = ?");
$stmt_prescriptions->bind_param("i", $user_id);
$stmt_prescriptions->execute();
$total_prescriptions = $stmt_prescriptions->get_result()->fetch_assoc()['count'];

// Fetch medical records count
$stmt_records = $conn->prepare("SELECT COUNT(id) AS count FROM vw_active_medical_records WHERE user_id = ?");
$stmt_records->bind_param("i", $user_id);
$stmt_records->execute();
$total_records = $stmt_records->get_result()->fetch_assoc()['count'];
$user_name = $_SESSION['user_full_name'] ?? 'User';

// --- Fetch User's Ambulance Booking Status ---
$sql_ambulance = "
    SELECT 
        ab.id, ab.pickup_location, ab.status, ab.created_at,
        h.name as hospital_name,
        NULL as vehicle_number, NULL as driver_phone
    FROM bookings ab
    JOIN hospital_branches hb ON ab.branch_id = hb.id
    JOIN hospitals h ON hb.hospital_id = h.id
    WHERE ab.user_id = ? AND ab.booking_type = 'ambulance' AND ab.deleted_at IS NULL
    ORDER BY ab.created_at DESC
    LIMIT 5
";
$stmt_ambulance = $conn->prepare($sql_ambulance);
$stmt_ambulance->bind_param("i", $user_id);
$stmt_ambulance->execute();
$ambulance_bookings = $stmt_ambulance->get_result();

// --- Fetch Upcoming Doctor Appointments ---
$sql_app = "SELECT b.appointment_date, b.serial_number, b.status, u.full_name AS doctor_name FROM bookings b JOIN doctor_schedules ds ON b.doctor_schedule_id = ds.id JOIN doctors d ON ds.doctor_id = d.id JOIN users u ON d.user_id = u.id WHERE b.user_id = ? AND b.booking_type = 'doctor' AND b.appointment_date >= CURDATE() AND b.deleted_at IS NULL AND d.deleted_at IS NULL AND ds.deleted_at IS NULL ORDER BY b.appointment_date ASC LIMIT 5";
$stmt_app = $conn->prepare($sql_app);
$stmt_app->bind_param("i", $user_id);
$stmt_app->execute();
$appointments = $stmt_app->get_result();
?>

<main>
    <section class="page-header">
        <div class="container">
            <h1><?= htmlspecialchars($user_name) ?>, আপনাকে স্বাগতম!</h1>
            <p>আপনার ড্যাশবোর্ড থেকে সকল কার্যক্রম পরিচালনা করুন।</p>
        </div>
    </section>
    
    <div class="dashboard-container">
        <?php include_once('includes/dashboard_sidebar.php'); ?>
        
        <section class="dashboard-content">
            <!-- Statistics Section -->
            <div class="stats-grid">
                <div class="stat-card"><h4>মোট অ্যাপয়েন্টমেন্ট</h4><p><?= $total_appointments ?></p></div>
                <div class="stat-card"><h4>মোট প্রেসক্রিপশন</h4><p><?= $total_prescriptions ?></p></div>
                <div class="stat-card"><h4>আপলোডকৃত রেকর্ড</h4><p><?= $total_records ?></p></div>
            </div>

            <!-- Ambulance Booking Status Table -->
            <div class="table-container">
                <h3>আমার অ্যাম্বুলেন্স বুকিং স্ট্যাটাস</h3>
                <table class="data-table">
                    <thead><tr><th>হাসপাতাল</th><th>স্ট্যাটাস</th><th>ড্রাইভারের তথ্য</th><th>অ্যাকশন</th></tr></thead>
                    <tbody>
                        <?php if ($ambulance_bookings && $ambulance_bookings->num_rows > 0): ?>
                            <?php while($booking = $ambulance_bookings->fetch_assoc()): ?>
                            <tr>
                                <td data-label="হাসপাতাল"><?= htmlspecialchars($booking['hospital_name']) ?></td>
                                <td data-label="স্ট্যাটাস"><span class="status-badge status-<?= strtolower($booking['status']) ?>"><?= htmlspecialchars($booking['status']) ?></span></td>
                                <td data-label="ড্রাইভার">
                                    <?php if($booking['status'] === 'Confirmed' && !empty($booking['vehicle_number'])): ?>
                                        <div class="driver-info">
                                            <span>গাড়ি: <?= htmlspecialchars($booking['vehicle_number']) ?></span>
                                            <a href="tel:<?= htmlspecialchars($booking['driver_phone']) ?>" class="btn-call">📞 ড্রাইভারকে কল করুন</a>
                                        </div>
                                    <?php else: ?>
                                        <span style="color: #999;">অপেক্ষমান...</span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="অ্যাকশন">
                                    <?php if ($booking['status'] === 'Pending'): ?>
                                        <a href="dashboard.php?action=cancel_ambulance&booking_id=<?= $booking['id'] ?>" class="btn-action btn-cancel" onclick="return confirm('আপনি কি নিশ্চিতভাবে এই বুকিং রিকুয়েস্টটি বাতিল করতে চান?')">
                                            Cancel Request
                                        </a>
                                    <?php else: ?>
                                        <span>N/A</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="4">আপনি সম্প্রতি কোনো অ্যাম্বুলেন্স বুক করেননি।</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Upcoming Doctor Appointments Table -->
            <div class="table-container" style="margin-top: 40px;">
                <h3>আমার আসন্ন অ্যাপয়েন্টমেন্টসমূহ</h3>
                <table class="data-table">
                    <thead><tr><th>ডাক্তারের নাম</th><th>তারিখ</th><th>সিরিয়াল</th><th>স্ট্যাটাস</th></tr></thead>
                    <tbody>
                    <?php if($appointments && $appointments->num_rows > 0): ?>
                        <?php while($app = $appointments->fetch_assoc()): ?>
                            <tr>
                                <td data-label="ডাক্তার"><?= htmlspecialchars($app['doctor_name']) ?></td>
                                <td data-label="তারিখ"><?= date("d M, Y", strtotime($app['appointment_date'])) ?></td>
                                <td data-label="সিরিয়াল"><?= htmlspecialchars($app['serial_number']) ?></td>
                                <td data-label="স্ট্যাটাস"><span class="status-badge status-<?= strtolower($app['status']) ?>"><?= htmlspecialchars($app['status']) ?></span></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="4">আপনার কোনো আসন্ন অ্যাপয়েন্টমেন্ট নেই।</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</main>
<?php 
if($stmt_ambulance) $stmt_ambulance->close();
if($stmt_app) $stmt_app->close();
$conn->close(); 
include_once('includes/footer.php'); 
?>
