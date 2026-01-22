<?php
include_once('../includes/db_config.php');
include_once('includes/header.php');

// UPDATED Security Check
if (!in_array($_SESSION['admin_user_role'], ['SuperHospitalAdmin', 'SubHospitalAdmin']) || !isset($_SESSION['admin_branch_id'])) {
    echo "<p class='admin-content'>Permission Denied.</p>"; include_once('includes/footer.php'); exit();
}
$branch_id = $_SESSION['admin_branch_id'];
$success = ''; $error = '';

if (isset($_GET['action']) && isset($_GET['booking_id'])) {
    $booking_id = (int)$_GET['booking_id'];
    $action = $_GET['action'];
    $booking_q = $conn->query("SELECT * FROM bed_bookings WHERE id = $booking_id AND branch_id = $branch_id AND status = 'Pending'");
    if ($booking = $booking_q->fetch_assoc()) {
        $patient_id = $booking['patient_id']; $bed_type = $booking['bed_type'];
        $hospital_name = $_SESSION['admin_hospital_name'];
        if ($action === 'confirm') {
            $bed_q = $conn->query("SELECT id FROM beds WHERE branch_id = $branch_id AND bed_type = '$bed_type' AND status = 'Available' LIMIT 1");
            if ($bed = $bed_q->fetch_assoc()) {
                $available_bed_id = $bed['id'];
                $conn->begin_transaction();
                try {
                    $conn->query("UPDATE beds SET status = 'Occupied' WHERE id = $available_bed_id");
                    $conn->query("UPDATE bed_bookings SET status = 'Confirmed', bed_id = $available_bed_id WHERE id = $booking_id");
                    $message = "অভিনন্দন! {$hospital_name}-এ আপনার {$bed_type} বেডের আবেদনটি কনফার্ম করা হয়েছে।";
                    $stmt_notify = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                    $stmt_notify->bind_param("is", $patient_id, $message); $stmt_notify->execute();
                    $conn->commit();
                    $success = "রিকুয়েস্ট কনফার্ম করা হয়েছে এবং রোগীকে নোটিফিকেশন পাঠানো হয়েছে।";
                } catch (Exception $e) { $conn->rollback(); $error = "একটি সমস্যা হয়েছে: " . $e->getMessage(); }
            } else { $error = "এই মুহূর্তে '{$bed_type}' ধরনের কোনো বেড খালি নেই।"; }
        } elseif ($action === 'reject') {
            $conn->query("UPDATE bed_bookings SET status = 'Rejected' WHERE id = $booking_id");
            $message = "দুঃখিত, {$hospital_name}-এ আপনার {$bed_type} বেডের আবেদনটি এই মুহূর্তে রাখা সম্ভব হচ্ছে না।";
            $stmt_notify = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
            $stmt_notify->bind_param("is", $patient_id, $message); $stmt_notify->execute();
            $success = "রিকুয়েস্ট বাতিল করা হয়েছে এবং রোগীকে নোটিফিকেশন পাঠানো হয়েছে।";
        }
    } else { $error = "অবৈধ রিকুয়েস্ট অথবা এটি ইতিমধ্যে প্রসেস করা হয়েছে।"; }
    header("Location: bed_requests.php?success=" . urlencode($success) . "&error=" . urlencode($error)); 
    exit();
}

$requests = $conn->query("SELECT * FROM bed_bookings WHERE branch_id = $branch_id AND status = 'Pending' ORDER BY created_at ASC");
?>
<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>বেড বুকিং রিকুয়েস্ট</h1>
        <?php if(!empty($_GET['success'])): ?><p class="success-msg"><?= htmlspecialchars($_GET['success']) ?></p><?php endif; ?>
        <?php if(!empty($_GET['error'])): ?><p class="error-msg"><?= htmlspecialchars($_GET['error']) ?></p><?php endif; ?>
        <div class="table-container">
            <table class="data-table">
                <thead><tr><th>রোগীর নাম</th><th>ফোন</th><th>বেডের ধরন</th><th>আবেদনের সময়</th><th>অ্যাকশন</th></tr></thead>
                <tbody>
                    <?php if($requests && $requests->num_rows > 0): ?>
                        <?php while($req = $requests->fetch_assoc()): ?>
                        <tr>
                            <td data-label="রোগীর নাম"><?= htmlspecialchars($req['patient_name']) ?></td><td data-label="ফোন"><?= htmlspecialchars($req['patient_phone']) ?></td><td data-label="বেডের ধরন"><span class="bed-type-badge type-<?= strtolower($req['bed_type']) ?>"><?= $req['bed_type'] ?></span></td><td data-label="সময়"><?= date("d M, Y h:i A", strtotime($req['created_at'])) ?></td>
                            <td data-label="অ্যাকশন"><a href="bed_requests.php?booking_id=<?= $req['id'] ?>&action=confirm" class="btn-action btn-complete" onclick="return confirm('Confirm?')">Confirm</a><a href="bed_requests.php?booking_id=<?= $req['id'] ?>&action=reject" class="btn-action btn-delete" style="margin-left: 5px;" onclick="return confirm('Reject?')">Reject</a></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5">কোনো পেন্ডিং রিকুয়েস্ট নেই।</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php include_once('includes/footer.php'); ?>
