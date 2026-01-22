<?php
include_once('includes/db_config.php');
include_once('includes/header.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect_url=" . urlencode($_SERVER['REQUEST_URI']));
    exit();
}
if (!isset($_GET['branch_id']) || !isset($_GET['bed_type'])) {
    echo "<p class='container'>Invalid Request.</p>"; include_once('includes/footer.php'); exit();
}

$branch_id = (int)$_GET['branch_id'];
$bed_type = $_GET['bed_type'];
$patient_id = $_SESSION['user_id'];
$error = ''; $success = '';

// Fetch details for display
$details_q = $conn->query("SELECT h.name, hb.branch_name FROM hospital_branches hb JOIN hospitals h ON hb.hospital_id = h.id WHERE hb.id = $branch_id");
$details = $details_q->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $patient_name = $_POST['patient_name'];
    $patient_phone = $_POST['patient_phone'];
    $notes = $_POST['notes'];

    $stmt = $conn->prepare("INSERT INTO bed_bookings (patient_id, branch_id, bed_type, patient_name, patient_phone, notes) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iissss", $patient_id, $branch_id, $bed_type, $patient_name, $patient_phone, $notes);
    if ($stmt->execute()) {
        $success = "আপনার বেড বুকিং-এর আবেদনটি সফলভাবে জমা হয়েছে। হাসপাতাল কর্তৃপক্ষ শীঘ্রই আপনার সাথে যোগাযোগ করবে।";
    } else {
        $error = "আবেদন জমা দিতে সমস্যা হয়েছে।";
    }
}
?>
<main>
    <div class="booking-container">
        <h1 class="booking-title">বেডের জন্য আবেদন</h1>
        
        <?php if($success): ?>
            <p class="success-msg"><?= $success ?></p>
            <a href="dashboard.php" class="btn btn-primary-action" style="width:auto;">ড্যাশবোর্ডে ফিরে যান</a>
        <?php else: ?>
            <div class="booking-details-card">
                <h2><?= htmlspecialchars($details['name']) ?></h2>
                <p><?= htmlspecialchars($details['branch_name']) ?></p>
                <hr>
                <div class="info-row">
                    <span>🛌</span><p><strong>বেডের ধরন: <?= htmlspecialchars($bed_type) ?></strong></p>
                </div>
            </div>
            <div class="booking-form-card">
                <form action="book_bed.php?branch_id=<?= $branch_id ?>&bed_type=<?= $bed_type ?>" method="POST">
                    <?php if($error): ?><p class="error-msg"><?= $error ?></p><?php endif; ?>
                    <div class="form-group"><label>রোগীর নাম</label><input type="text" name="patient_name" required></div>
                    <div class="form-group"><label>যোগাযোগের নম্বর</label><input type="text" name="patient_phone" required></div>
                    <div class="form-group"><label>রোগীর অবস্থা সম্পর্কে সংক্ষিপ্ত নোট (ঐচ্ছিক)</label><textarea name="notes" rows="3"></textarea></div>
                    <button type="submit" class="btn btn-confirm-booking">আবেদন জমা দিন</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php include_once('includes/footer.php'); ?>
