<?php
include_once('includes/header.php');

// Security check and get branch_id from session
if (!isset($_SESSION['admin_branch_id']) || empty($_SESSION['admin_branch_id'])) {
    echo "<div class='admin-main-content'><p class='admin-content error-msg'>You are not assigned to any branch.</p></div>";
    include_once('includes/footer.php');
    exit();
}
$branch_id = $_SESSION['admin_branch_id'];
$error = ''; $success = '';

// --- Handle Add/Update Schedule Form Submission ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_schedule'])) {
    $days = $_POST['days_of_week'] ?? [];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $capacity = (int)$_POST['patient_capacity'];

    // Validation
    if (empty($days)) {
        $error = "অনুগ্রহ করে কমপক্ষে একটি কর্মদিবস নির্বাচন করুন।";
    } elseif (empty($start_time) || empty($end_time) || $capacity <= 0) {
        $error = "অনুগ্রহ করে সকল ফিল্ড সঠিকভাবে পূরণ করুন।";
    } elseif ($start_time >= $end_time) {
        $error = "শুরুর সময় অবশ্যই শেষের সময়ের আগে হতে হবে।";
    } else {
        $conn->begin_transaction();
        try {
            // First, delete all old schedules for this specific branch to replace them with the new one.
            // This simplifies schedule management to one time-slot per lab branch.
            $conn->query("DELETE FROM lab_schedules WHERE branch_id = $branch_id");
            
            // Then, insert the new schedules for each selected day.
            $stmt = $conn->prepare("INSERT INTO lab_schedules (branch_id, day_of_week, start_time, end_time, patient_capacity) VALUES (?, ?, ?, ?, ?)");
            foreach($days as $day) {
                $stmt->bind_param("isssi", $branch_id, $day, $start_time, $end_time, $capacity);
                $stmt->execute();
            }
            
            $conn->commit();
            $success = "ল্যাব শিডিউল সফলভাবে আপডেট করা হয়েছে।";
        } catch (Exception $e) {
            $conn->rollback();
            $error = "একটি ত্রুটি ঘটেছে: " . $e->getMessage();
        }
    }
}

// --- Fetch existing schedule for this branch to pre-fill the form ---
// We fetch one record for time/capacity and all days for checkboxes.
$schedule_result = $conn->query("SELECT * FROM lab_schedules WHERE branch_id = $branch_id LIMIT 1");
$schedule = $schedule_result->fetch_assoc();

$existing_days = [];
if($schedule) {
    $days_result = $conn->query("SELECT day_of_week FROM lab_schedules WHERE branch_id = $branch_id");
    while($row = $days_result->fetch_assoc()) {
        $existing_days[] = $row['day_of_week'];
    }
}
?>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>ল্যাবরেটরি সময়সূচী ম্যানেজমেন্ট</h1>
        <p>আপনার ল্যাবের সাপ্তাহিক কর্মঘণ্টা এবং প্রতিদিনের রোগী ধারণক্ষমতা নির্ধারণ করুন।</p>
        
        <div class="form-container">
            <h3>শিডিউল সেট/আপডেট করুন</h3>
            <?php if($error): ?><p class="error-msg"><?= htmlspecialchars($error) ?></p><?php endif; ?>
            <?php if($success): ?><p class="success-msg"><?= htmlspecialchars($success) ?></p><?php endif; ?>
            
            <form action="schedules.php" method="POST" class="data-form">
                <div class="form-group day-selector-container">
                    <label>কর্মদিবস(গুলো) নির্বাচন করুন</label>
                    <div class="day-selector">
                        <?php $days_map = ['Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday']; ?>
                        <?php foreach($days_map as $day): ?>
                            <label class="day-checkbox-label">
                                <input type="checkbox" name="days_of_week[]" value="<?= $day ?>" <?= in_array($day, $existing_days) ? 'checked' : '' ?>>
                                <span class="day-name"><?= $day ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>শুরুর সময়</label>
                        <input type="time" name="start_time" value="<?= htmlspecialchars($schedule['start_time'] ?? '09:00') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>শেষের সময়</label>
                        <input type="time" name="end_time" value="<?= htmlspecialchars($schedule['end_time'] ?? '17:00') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>দৈনিক ধারণক্ষমতা (রোগী)</label>
                        <input type="number" name="patient_capacity" value="<?= htmlspecialchars($schedule['patient_capacity'] ?? '20') ?>" min="1" required>
                    </div>
                </div>
                <div class="button-container">
                    <button type="submit" name="add_schedule" class="btn btn-primary-action">শিডিউল সেভ করুন</button>
                </div>
            </form>
        </div>
    </section>
</div>

<?php 
$conn->close();
include_once('includes/footer.php'); 
?>
