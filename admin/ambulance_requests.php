<?php
include_once('includes/header.php');

// Security Check for Hospital Admins
if (!in_array($_SESSION['admin_user_role'], ['SuperHospitalAdmin', 'SubHospitalAdmin'])) {
    echo "<p class='admin-content'>Permission Denied.</p>"; include_once('includes/footer.php'); exit();
}
$branch_id = $_SESSION['admin_branch_id'];
$success = ''; $error = '';

// --- Handle ALL Actions: Confirm, On The Way, Completed, Reject ---
if (isset($_GET['action']) && isset($_GET['booking_id'])) {
    $booking_id = (int)$_GET['booking_id'];
    $action = $_GET['action'];

    $conn->begin_transaction();
    try {
        if ($action === 'confirm' && isset($_POST['ambulance_id'])) {
            $ambulance_id = (int)$_POST['ambulance_id'];
            if (empty($ambulance_id)) throw new Exception("Please select an available ambulance.");
            
            $conn->query("UPDATE ambulances SET status = 'On-Duty' WHERE id = $ambulance_id AND branch_id = $branch_id AND status = 'Available'");
            $stmt = $conn->prepare("UPDATE ambulance_bookings SET status = 'Confirmed', ambulance_id = ? WHERE id = ? AND branch_id = ?");
            $stmt->bind_param("iii", $ambulance_id, $booking_id, $branch_id);
            $stmt->execute();
            
            // Notification logic here...
            $success = "Request confirmed and ambulance assigned.";

        } elseif ($action === 'on_the_way') {
            $stmt = $conn->prepare("UPDATE ambulance_bookings SET status = 'On The Way' WHERE id = ? AND branch_id = ? AND status = 'Confirmed'");
            $stmt->bind_param("ii", $booking_id, $branch_id);
            $stmt->execute();
            $success = "Status updated to 'On The Way'.";

        } elseif ($action === 'completed') {
            $ambulance_id_q = $conn->query("SELECT ambulance_id FROM ambulance_bookings WHERE id = $booking_id");
            $ambulance_id = $ambulance_id_q->fetch_assoc()['ambulance_id'];
            $conn->query("UPDATE ambulance_bookings SET status = 'Completed' WHERE id = $booking_id AND branch_id = $branch_id");
            if($ambulance_id) { $conn->query("UPDATE ambulances SET status = 'Available' WHERE id = $ambulance_id"); }
            $success = "Booking marked as 'Completed'.";

        } elseif ($action === 'reject') {
             $conn->query("UPDATE ambulance_bookings SET status = 'Cancelled' WHERE id = $booking_id AND branch_id = $branch_id AND status = 'Pending'");
             $success = "Booking request has been cancelled.";
        }
        $conn->commit();
    } catch (Exception $e) { $conn->rollback(); $error = "An error occurred: " . $e->getMessage(); }
    header("Location: ambulance_requests.php?success=" . urlencode($success) . "&error=" . urlencode($error));
    exit();
}

// Fetch all "active" requests (Pending, Confirmed, On The Way) for this branch
$requests = $conn->query("SELECT * FROM ambulance_bookings WHERE branch_id = $branch_id AND status IN ('Pending', 'Confirmed', 'On The Way') ORDER BY FIELD(status, 'Pending', 'Confirmed', 'On The Way'), created_at ASC");
$available_ambulances = $conn->query("SELECT id, vehicle_number FROM ambulances WHERE branch_id = $branch_id AND status = 'Available'");
?>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>অ্যাম্বুলেন্স বুকিং রিকুয়েস্ট</h1>
        <?php if(!empty($_GET['success'])): ?><p class="success-msg"><?= htmlspecialchars(urldecode($_GET['success'])) ?></p><?php endif; ?>
        <?php if(!empty($_GET['error'])): ?><p class="error-msg"><?= htmlspecialchars(urldecode($_GET['error'])) ?></p><?php endif; ?>

        <div class="table-container">
            <h3>অ্যাক্টিভ রিকুয়েস্টসমূহ</h3>
            <table class="data-table">
                <thead><tr><th>রোগীর নাম</th><th>ফোন</th><th>পিক-আপ</th><th>স্ট্যাটাস</th><th>অ্যাকশন</th></tr></thead>
                <tbody>
                    <?php if($requests && $requests->num_rows > 0): ?>
                        <?php while($req = $requests->fetch_assoc()): ?>
                        <tr>
                            <td data-label="নাম"><?= htmlspecialchars($req['patient_name']) ?></td>
                            <td data-label="ফোন"><?= htmlspecialchars($req['patient_phone']) ?></td>
                            <td data-label="পিক-আপ"><?= htmlspecialchars($req['pickup_location']) ?></td>
                            <td data-label="স্ট্যাটাস"><span class="status-badge status-<?= str_replace(' ', '_', strtolower($req['status'])) ?>"><?= $req['status'] ?></span></td>
                            <td data-label="অ্যাকশন">
                                <?php if ($req['status'] === 'Pending'): ?>
                                    <button class="btn-action btn-complete open-confirm-modal-btn" data-bookingid="<?= $req['id'] ?>">Confirm</button>
                                    <a href="ambulance_requests.php?booking_id=<?= $req['id'] ?>&action=reject" class="btn-action btn-delete" onclick="return confirm('Are you sure?')">Reject</a>
                                <?php elseif ($req['status'] === 'Confirmed'): ?>
                                    <a href="ambulance_requests.php?booking_id=<?= $req['id'] ?>&action=on_the_way" class="btn-action btn-on-the-way" onclick="return confirm('Mark as On The Way?')">On The Way</a>
                                <?php elseif ($req['status'] === 'On The Way'): ?>
                                    <a href="ambulance_requests.php?booking_id=<?= $req['id'] ?>&action=completed" class="btn-action btn-activate" onclick="return confirm('Mark as Completed?')">Completed</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5">কোনো অ্যাক্টিভ রিকুয়েস্ট নেই।</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<!-- Confirmation Modal -->
<div id="confirm-booking-modal" class="modal">
    <div class="modal-content">
        <span class="close-modal-btn">&times;</span>
        <h3>অ্যাম্বুলেন্স বরাদ্দ করুন</h3>
        <form action="ambulance_requests.php?action=confirm" method="POST" class="data-form">
            <input type="hidden" name="booking_id" id="modal_booking_id">
            <div class="form-group">
                <label>উপলব্ধ অ্যাম্বুলেন্স</label>
                <select name="ambulance_id" required>
                    <option value="">-- অ্যাম্বুলেন্স নির্বাচন করুন --</option>
                    <?php if($available_ambulances && $available_ambulances->num_rows > 0): ?>
                        <?php while($amb = $available_ambulances->fetch_assoc()): ?>
                        <option value="<?= $amb['id'] ?>"><?= htmlspecialchars($amb['vehicle_number']) ?></option>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <option value="" disabled>কোনো অ্যাম্বুলেন্স উপলব্ধ নেই</option>
                    <?php endif; ?>
                </select>
            </div>
            <button type="submit" name="confirm_booking" class="btn btn-primary-action">কনফার্ম এবং বরাদ্দ করুন</button>
        </form>
    </div>
</div>

<script>
    const modal = document.getElementById('confirm-booking-modal');
    if (modal) {
        const openModalBtns = document.querySelectorAll('.open-confirm-modal-btn');
        const closeModalBtn = modal.querySelector('.close-modal-btn');
        const modalBookingIdInput = document.getElementById('modal_booking_id');
        openModalBtns.forEach(btn => {
            btn.onclick = function() {
                modalBookingIdInput.value = this.dataset.bookingid;
                modal.style.display = "block";
            }
        });
        closeModalBtn.onclick = () => { modal.style.display = "none"; }
        window.onclick = (event) => { if (event.target == modal) modal.style.display = "none"; }
    }
</script>

<?php include_once('includes/footer.php'); ?>
