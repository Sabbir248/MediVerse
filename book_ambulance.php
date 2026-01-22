<?php
include_once('includes/db_config.php');
include_once('includes/header.php');

if (!isset($_SESSION['user_id'])) { header("Location: login.php?redirect_url=" . urlencode($_SERVER['REQUEST_URI'])); exit(); }
if (!isset($_GET['branch_id'])) { /* ... Invalid Request ... */ }
$branch_id = (int)$_GET['branch_id'];
$patient_id = $_SESSION['user_id'];
$error = ''; $success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $patient_name = $_POST['patient_name'];
    $patient_phone = $_POST['patient_phone'];
    $pickup = $_POST['pickup_location'];
    $destination = $_POST['destination'];
    
    $stmt = $conn->prepare("INSERT INTO ambulance_bookings (patient_id, branch_id, patient_name, patient_phone, pickup_location, destination) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iissss", $patient_id, $branch_id, $patient_name, $patient_phone, $pickup, $destination);
    if ($stmt->execute()) {
        $success = "আপনার অ্যাম্বুলেন্স বুকিং-এর আবেদনটি সফলভাবে জমা হয়েছে। হাসপাতাল কর্তৃপক্ষ শীঘ্রই আপনার সাথে যোগাযোগ করবে।";
    } else { $error = "আবেদন জমা দিতে সমস্যা হয়েছে।"; }
}
// ... (Fetch branch details for display) ...
?>
<main>
    <div class="booking-container">
        <h1>অ্যাম্বুলেন্সের জন্য আবেদন</h1>
        <?php if($success): ?>
            <p class="success-msg"><?= $success ?></p>
        <?php else: ?>
            <!-- ... (Display Branch Info) ... -->
            <form action="book_ambulance.php?branch_id=<?= $branch_id ?>" method="POST">
                <div class="form-group"><label>রোগীর নাম</label><input type="text" name="patient_name" required></div>
                <div class="form-group"><label>যোগাযোগের নম্বর</label><input type="text" name="patient_phone" required></div>
                <div class="form-group"><label>পিক-আপ লোকেশন</label><input type="text" name="pickup_location" required></div>
                <div class="form-group"><label>গন্তব্য</label><input type="text" name="destination" required></div>
                <button type="submit" class="btn btn-confirm-booking">আবেদন জমা দিন</button>
            </form>
        <?php endif; ?>
    </div>
</main>
