<?php
include_once('includes/db_config.php');
include_once('includes/header.php');

// Security check for logged-in user
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect_url=lab_tests.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $patient_id = $_SESSION['user_id'];
    $test_id = (int)$_POST['test_id'];
    $branch_id = (int)$_POST['branch_id'];
    $appointment_date = $_POST['appointment_date'];

    // Find the correct schedule ID based on branch and date's weekday
    $day_name = date('l', strtotime($appointment_date));
    $schedule_q = $conn->query("SELECT id FROM lab_schedules WHERE branch_id = $branch_id AND day_of_week = '$day_name' LIMIT 1");
    
    if ($schedule_q && $schedule_q->num_rows > 0) {
        $schedule_id = $schedule_q->fetch_assoc()['id'];

        // --- All data is ready, insert the pending appointment ---
        try {
            $patient_name = $_SESSION['user_full_name']; // Get from session
            $patient_phone_q = $conn->query("SELECT phone FROM users WHERE id = $patient_id");
            $patient_phone = $patient_phone_q->fetch_assoc()['phone'];

            $stmt = $conn->prepare("INSERT INTO lab_appointments (patient_id, test_id, schedule_id, appointment_date, status) VALUES (?, ?, ?, ?, 'Pending')");
            // Assuming patient_name and phone for lab booking are same as user's profile
            $stmt->bind_param("iiis", $patient_id, $test_id, $schedule_id, $appointment_date);
            if ($stmt->execute()) {
                $success = "আপনার ল্যাব টেস্টের আবেদনটি সফলভাবে জমা হয়েছে। ল্যাব থেকে কনফার্মেশনের জন্য অপেক্ষা করুন।";
            }
        } catch (Exception $e) {
            $error = "একটি ত্রুটি ঘটেছে: " . $e->getMessage();
        }
    } else {
        $error = "নির্বাচিত তারিখে এই শাখায় কোনো ল্যাব শিডিউল পাওয়া যায়নি।";
    }
} else {
    // If someone accesses this page directly, redirect them
    header("Location: lab_tests.php");
    exit();
}
?>
<main>
    <div class="booking-container">
        <?php if ($success): ?>
            <div class="success-container" style="text-align: center;">
                <div class="success-icon">✅</div>
                <h1>আবেদন সফল হয়েছে!</h1>
                <p><?= htmlspecialchars($success) ?></p>
                <a href="dashboard.php" class="btn">ড্যাশবোর্ডে ফিরে যান</a>
            </div>
        <?php else: ?>
             <div class="success-container" style="text-align: center;">
                <div class="success-icon" style="font-size: 50px;">❌</div>
                <h1>আবেদন ব্যর্থ হয়েছে!</h1>
                <p><?= htmlspecialchars($error) ?></p>
                <a href="lab_tests.php" class="btn">আবার চেষ্টা করুন</a>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php include_once('includes/footer.php'); ?>
