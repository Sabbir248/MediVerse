<?php
include_once('includes/header.php');
if (!in_array($_SESSION['admin_user_role'], ['SuperHospitalAdmin', 'SubHospitalAdmin'])) {  }
$branch_id = $_SESSION['admin_branch_id'];
$success = ''; $error = '';


if (isset($_GET['action']) && $_GET['action'] === 'release' && isset($_GET['booking_id'])) {
    $booking_id_to_release = (int)$_GET['booking_id'];

   
    $booking_q = $conn->query("SELECT bed_id FROM bed_bookings WHERE id = $booking_id_to_release AND branch_id = $branch_id");
    if ($booking = $booking_q->fetch_assoc()) {
        $bed_id_to_release = $booking['bed_id'];
        
        $conn->begin_transaction();
        try {
            
            $conn->query("UPDATE bed_bookings SET release_date = NOW() WHERE id = $booking_id_to_release");
            
           
            if ($bed_id_to_release) {
                $conn->query("UPDATE beds SET status = 'Available' WHERE id = $bed_id_to_release");
            }
            
            $conn->commit();
            $success = "রোগীকে সফলভাবে রিলিজ করা হয়েছে এবং বেডটি খালি দেখানো হচ্ছে।";
        } catch (Exception $e) {
            $conn->rollback();
            $error = "একটি ত্রুটি ঘটেছে: " . $e->getMessage();
        }
    } else {
        $error = "অবৈধ বুকিং আইডি।";
    }
    header("Location: booking_history.php?success=" . urlencode($success) . "&error=" . urlencode($error));
    exit();
}



$history = $conn->query(
    "SELECT * FROM bed_bookings 
     WHERE branch_id = $branch_id AND status IN ('Confirmed', 'Rejected') 
     ORDER BY CASE WHEN status = 'Confirmed' AND release_date IS NULL THEN 0 ELSE 1 END, created_at DESC"
);
?>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>বেড বুকিং-এর ইতিহাস</h1>
        <?php if(!empty($_GET['success'])): ?><p class="success-msg"><?= htmlspecialchars(urldecode($_GET['success'])) ?></p><?php endif; ?>
        <?php if(!empty($_GET['error'])): ?><p class="error-msg"><?= htmlspecialchars(urldecode($_GET['error'])) ?></p><?php endif; ?>

        <div class="table-container">
            <table class="data-table">
                <thead><tr><th>রোগীর নাম</th><th>ফোন</th><th>বেডের ধরন</th><th>আবেদনের সময়</th><th>স্ট্যাটাস</th><th>অ্যাকশন/রিলিজ তারিখ</th></tr></thead>
                <tbody>
                    <?php if($history && $history->num_rows > 0): ?>
                        <?php while($item = $history->fetch_assoc()): ?>
                        <tr>
                            <td data-label="রোগীর নাম"><?= htmlspecialchars($item['patient_name']) ?></td>
                            <td data-label="ফোন"><?= htmlspecialchars($item['patient_phone']) ?></td>
                            <td data-label="বেডের ধরন"><span class="bed-type-badge type-<?= strtolower($item['bed_type']) ?>"><?= $item['bed_type'] ?></span></td>
                            <td data-label="আবেদন"><?= date("d M, Y", strtotime($item['created_at'])) ?></td>
                            <td data-label="স্ট্যাটাস">
                                <?php
                                    if ($item['status'] === 'Confirmed' && $item['release_date'] === null) {
                                        echo '<span class="status-badge status-admitted">Admitted</span>';
                                    } elseif ($item['status'] === 'Confirmed' && $item['release_date'] !== null) {
                                        echo '<span class="status-badge status-released">Released</span>';
                                    } else { 
                                        echo '<span class="status-badge status-rejected">Rejected</span>';
                                    }
                                ?>
                            </td>
                            <td data-label="অ্যাকশন">
                                <?php if ($item['status'] === 'Confirmed' && $item['release_date'] === null): ?>
                                    <a href="booking_history.php?booking_id=<?= $item['id'] ?>&action=release" class="btn-action btn-release" onclick="return confirm('আপনি কি নিশ্চিতভাবে এই রোগীকে রিলিজ করতে চান? বেডটি খালি হয়ে যাবে।')">Release Patient</a>
                                <?php elseif ($item['release_date'] !== null): ?>
                                    <?= date("d M, Y", strtotime($item['release_date'])) ?>
                                <?php else: ?>
                                    N/A
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6">কোনো বুকিং-এর ইতিহাস পাওয়া যায়নি।</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php 
$conn->close();
include_once('includes/footer.php'); 
?>
