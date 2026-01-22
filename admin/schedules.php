<?php
include_once('../includes/db_config.php');
include_once('includes/header.php');

// Security Check for Hospital Admins
if (!in_array($_SESSION['admin_user_role'], ['SuperHospitalAdmin', 'SubHospitalAdmin']) || !isset($_SESSION['admin_branch_id'])) {
    echo "<p class='admin-content'>You do not have permission to access this page.</p>";
    include_once('includes/footer.php');
    exit();
}
$branch_id = $_SESSION['admin_branch_id'];
$error = ''; $success = '';

// --- Handle Form Submission (Add New Schedule) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_schedule'])) {
    $doctor_id = (int)$_POST['doctor_id'];
    $days_of_week = $_POST['days_of_week'] ?? [];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $fee = $_POST['consultation_fee'];
    
    if (empty($days_of_week)) {
        $error = "অনুগ্রহ করে কমপক্ষে একটি দিন নির্বাচন করুন।";
    } elseif ($start_time >= $end_time) {
        $error = "শুরুর সময় শেষের সময়ের আগে হতে হবে।";
    } else {
        $conn->begin_transaction();
        try {
            $conflict_found = false;
            foreach ($days_of_week as $day) {
                $conflict_check = $conn->prepare("SELECT id FROM doctor_schedules WHERE doctor_id = ? AND day_of_week = ? AND NOT (? <= start_time OR ? >= end_time)");
                $conflict_check->bind_param("isss", $doctor_id, $day, $end_time, $start_time);
                $conflict_check->execute();
                if ($conflict_check->get_result()->num_rows > 0) {
                    $error = "ডাক্তারের '{$day}' বারের শিডিউলের সাথে এই সময়টি কনফ্লিক্ট করছে।";
                    $conflict_found = true;
                    break;
                }
            }

            if (!$conflict_found) {
                $stmt = $conn->prepare("INSERT INTO doctor_schedules (doctor_id, branch_id, day_of_week, start_time, end_time, consultation_fee) VALUES (?, ?, ?, ?, ?, ?)");
                foreach ($days_of_week as $day) {
                    $stmt->bind_param("iisssd", $doctor_id, $branch_id, $day, $start_time, $end_time, $fee);
                    $stmt->execute();
                }
                $conn->commit();
                $success = count($days_of_week) . "টি দিনের জন্য নতুন শিডিউল সফলভাবে যোগ করা হয়েছে।";
            } else {
                $conn->rollback();
            }
        } catch (Exception $e) {
            $conn->rollback();
            $error = "একটি ত্রুটি ঘটেছে: " . $e->getMessage();
        }
    }
}

// --- Handle Delete Request ---
if (isset($_GET['delete_id'])) {
    $delete_id = (int)$_GET['delete_id'];
    $stmt = $conn->prepare("DELETE FROM doctor_schedules WHERE id = ? AND branch_id = ?");
    $stmt->bind_param("ii", $delete_id, $branch_id);
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $success = "শিডিউল সফলভাবে ডিলিট করা হয়েছে।";
    }
    header("Location: schedules.php?success=" . urlencode($success));
    exit();
}

// --- Fetch Active Doctors for THIS specific Hospital to add to schedule ---
$hospital_id_q = $conn->query("SELECT hospital_id FROM hospital_branches WHERE id = $branch_id");
$hospital_id = $hospital_id_q ? $hospital_id_q->fetch_assoc()['hospital_id'] : null;

$doctors_result = null;
if ($hospital_id) {
    $sql_doctors = "
        SELECT d.id, u.full_name 
        FROM doctors d 
        JOIN users u ON d.user_id = u.id
        JOIN hospital_doctor_assoc hda ON d.id = hda.doctor_id
        WHERE d.is_verified = 'Verified' 
          AND hda.hospital_id = $hospital_id
          AND hda.status = 'Active' -- Only Active doctors in this hospital
        ORDER BY u.full_name ASC
    ";
    $doctors_result = $conn->query($sql_doctors);
}

// --- Fetch Existing Schedules for this specific branch ---
$schedules = $conn->query("SELECT ds.*, u.full_name FROM doctor_schedules ds JOIN doctors d ON ds.doctor_id = d.id JOIN users u ON d.user_id = u.id WHERE ds.branch_id = $branch_id ORDER BY u.full_name, FIELD(ds.day_of_week, 'Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday')");
?>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>ডাক্তার শিডিউল ম্যানেজমেন্ট</h1>
        <p>আপনার শাখার ডাক্তারদের চেম্বারের সময়সূচী যোগ করুন।</p>
        
        <div class="form-container">
            <h3>নতুন শিডিউল যোগ করুন</h3>
            <?php if($error): ?><p class="error-msg"><?= $error ?></p><?php endif; ?>
            <?php if(!empty($_GET['success'])): ?><p class="success-msg"><?= htmlspecialchars(urldecode($_GET['success'])) ?></p><?php endif; ?>
            <?php if($success): ?><p class="success-msg"><?= $success ?></p><?php endif; ?>
            
            <form action="schedules.php" method="POST" class="data-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="doctor_id">ডাক্তার নির্বাচন করুন (শুধুমাত্র অ্যাক্টিভ)</label>
                        <select name="doctor_id" required>
                            <option value="">-- ডাক্তার --</option>
                            <?php if ($doctors_result && $doctors_result->num_rows > 0) { while($doc = $doctors_result->fetch_assoc()): ?>
                                <option value="<?= $doc['id'] ?>"><?= htmlspecialchars($doc['full_name']) ?></option>
                            <?php endwhile; } else { ?>
                                <option value="" disabled>এই হাসপাতালে কোনো অ্যাক্টিভ ডাক্তার নেই</option>
                            <?php } ?>
                        </select>
                    </div>
                </div>
                <div class="form-group day-selector-container">
                    <label>দিন(গুলো) নির্বাচন করুন</label>
                    <div class="day-selector">
                        <label class="day-checkbox-label"><input type="checkbox" name="days_of_week[]" value="Saturday"><span class="day-name">Saturday</span></label>
                        <label class="day-checkbox-label"><input type="checkbox" name="days_of_week[]" value="Sunday"><span class="day-name">Sunday</span></label>
                        <label class="day-checkbox-label"><input type="checkbox" name="days_of_week[]" value="Monday"><span class="day-name">Monday</span></label>
                        <label class="day-checkbox-label"><input type="checkbox" name="days_of_week[]" value="Tuesday"><span class="day-name">Tuesday</span></label>
                        <label class="day-checkbox-label"><input type="checkbox" name="days_of_week[]" value="Wednesday"><span class="day-name">Wednesday</span></label>
                        <label class="day-checkbox-label"><input type="checkbox" name="days_of_week[]" value="Thursday"><span class="day-name">Thursday</span></label>
                        <label class="day-checkbox-label"><input type="checkbox" name="days_of_week[]" value="Friday"><span class="day-name">Friday</span></label>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>শুরুর সময়</label><input type="time" name="start_time" required></div>
                    <div class="form-group"><label>শেষের সময়</label><input type="time" name="end_time" required></div>
                     <div class="form-group"><label>ফি (৳)</label><input type="number" name="consultation_fee" min="0" step="10" required></div>
                </div>
                <div class="button-container"><button type="submit" name="add_schedule" class="btn btn-primary-action">শিডিউল যোগ করুন</button></div>
            </form>
        </div>

        <div class="table-container">
             <h3>বিদ্যমান শিডিউলসমূহ</h3>
             <table class="data-table">
                <thead><tr><th>ডাক্তারের নাম</th><th>বার</th><th>সময়</th><th>ফি (৳)</th><th>অ্যাকশন</th></tr></thead>
                <tbody>
                    <?php if($schedules && $schedules->num_rows > 0): ?>
                        <?php while($sch = $schedules->fetch_assoc()): ?>
                        <tr>
                            <td data-label="ডাক্তার"><?= htmlspecialchars($sch['full_name']) ?></td>
                            <td data-label="বার"><?= htmlspecialchars($sch['day_of_week']) ?></td>
                            <td data-label="সময়"><?= date("h:i A", strtotime($sch['start_time'])) ?> - <?= date("h:i A", strtotime($sch['end_time'])) ?></td>
                            <td data-label="ফি"><?= htmlspecialchars($sch['consultation_fee']) ?></td>
                            <td data-label="অ্যাকশন"><a href="schedules.php?delete_id=<?= $sch['id'] ?>" class="btn-delete" onclick="return confirm('আপনি কি নিশ্চিত?')">ডিলিট</a></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5">এই শাখার জন্য কোনো শিডিউল তৈরি করা হয়নি।</td></tr>
                    <?php endif; ?>
                </tbody>
             </table>
        </div>
    </section>
</div>
<?php if($doctors_result) $doctors_result->data_seek(0); include_once('includes/footer.php'); ?>
