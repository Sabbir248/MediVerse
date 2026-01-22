<?php
// Includes
include_once('includes/db_config.php');
include_once('includes/header.php');

// --- User Authentication ---
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect_url=" . urlencode($_SERVER['REQUEST_URI']));
    exit();
}
$logged_in_patient_id = $_SESSION['user_id']; 

if (!isset($_GET['schedule_id']) || empty($_GET['schedule_id'])) {
    echo "<p class='container'>Invalid Schedule ID.</p>"; include_once('includes/footer.php'); exit();
}
$schedule_id = (int)$_GET['schedule_id'];

// --- Fetch Schedule and Doctor Details ---
$sql_schedule = "SELECT ds.doctor_id, ds.day_of_week, ds.consultation_fee, u.full_name, s.name_bn as specialization_bn, h.name as hospital_name, hb.address FROM doctor_schedules ds JOIN doctors d ON ds.doctor_id = d.id JOIN users u ON d.user_id = u.id JOIN specializations s ON d.specialization_id = s.id JOIN hospital_branches hb ON ds.branch_id = hb.id JOIN hospitals h ON hb.hospital_id = h.id WHERE ds.id = ?";
$stmt = $conn->prepare($sql_schedule);
$stmt->bind_param("i", $schedule_id);
$stmt->execute();
$schedule_details = $stmt->get_result()->fetch_assoc();

if (!$schedule_details) {
    echo "<p class='container'>Schedule not found.</p>"; include_once('includes/footer.php'); exit();
}
$doctor_id = $schedule_details['doctor_id'];

$day_of_week_map = ['Sunday'=>0, 'Monday'=>1, 'Tuesday'=>2, 'Wednesday'=>3, 'Thursday'=>4, 'Friday'=>5, 'Saturday'=>6];
$day_index = $day_of_week_map[$schedule_details['day_of_week']];

// --- Handle Form Submission ---
$error_message = '';
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $appointment_date = $_POST['appointment_date'];

    $date_obj = DateTime::createFromFormat('Y-m-d', $appointment_date);
    if (!$date_obj || $date_obj->format('Y-m-d') !== $appointment_date) {
        $error_message = 'অবৈধ তারিখ ফরম্যাট। অনুগ্রহ করে সঠিক তারিখ দিন।';
    } else {
        $stmt_check = $conn->prepare("SELECT a.id FROM appointments a JOIN doctor_schedules ds ON a.doctor_schedule_id = ds.id WHERE a.patient_id = ? AND ds.doctor_id = ? AND a.appointment_date = ? AND a.status = 'Scheduled'");
        $stmt_check->bind_param("iis", $logged_in_patient_id, $doctor_id, $appointment_date);
        $stmt_check->execute();
        
        if ($stmt_check->get_result()->num_rows > 0) {
            $error_message = "আপনি ইতিমধ্যে এই ডাক্তারের কাছে {$appointment_date} তারিখে একটি অ্যাপয়েন্টমেন্ট বুক করেছেন।";
        } else {
            $stmt_count = $conn->prepare("SELECT COUNT(id) as total_booked FROM appointments WHERE doctor_schedule_id = ? AND appointment_date = ?");
            $stmt_count->bind_param("is", $schedule_id, $appointment_date);
            $stmt_count->execute();
            $next_serial = $stmt_count->get_result()->fetch_assoc()['total_booked'] + 1;

            $sql_insert = "INSERT INTO appointments (patient_id, doctor_schedule_id, appointment_date, serial_number, status, final_cost) VALUES (?, ?, ?, ?, 'Scheduled', ?)";
            $stmt_insert = $conn->prepare($sql_insert);
            
            // --- THIS IS THE CORRECTED LINE ---
            // The type string must be 'iisid' (integer, integer, string, integer, double)
            $stmt_insert->bind_param("iisid", $logged_in_patient_id, $schedule_id, $appointment_date, $next_serial, $schedule_details['consultation_fee']);
            
            if ($stmt_insert->execute()) {
                $appointment_id = $stmt_insert->insert_id;
                $message = "Dr. {$schedule_details['full_name']} এর সাথে আপনার অ্যাপয়েন্টমেন্টটি {$appointment_date} তারিখে সফলভাবে বুক করা হয়েছে। আপনার সিরিয়াল নম্বর: {$next_serial}।";
                $stmt_notify = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                $stmt_notify->bind_param("is", $logged_in_patient_id, $message);
                $stmt_notify->execute();
                
                header("Location: appointment_success.php?appointment_id=" . $appointment_id);
                exit();
            } else {
                $error_message = "অ্যাপয়েন্টমেন্ট বুকিং ব্যর্থ হয়েছে।";
            }
        }
    }
}
?>

<main>
    <div class="booking-container">
        <h1 class="booking-title">অ্যাপয়েন্টমেন্ট কনফার্ম করুন</h1>
        <div class="booking-details-card">
            <h2>Dr. <?= htmlspecialchars($schedule_details['full_name']) ?></h2>
            <p class="spec"><?= htmlspecialchars($schedule_details['specialization_bn']) ?></p>
            <hr>
            <div class="info-row"><span>🏥</span><p><strong><?= htmlspecialchars($schedule_details['hospital_name']) ?></strong><br><?= htmlspecialchars($schedule_details['address']) ?></p></div>
            <div class="info-row"><span>🗓️</span><p><strong>শুধুমাত্র <?= htmlspecialchars($schedule_details['day_of_week']) ?></strong></p></div>
            <div class="info-row"><span>💰</span><p><strong>ফি: ৳<?= htmlspecialchars($schedule_details['consultation_fee']) ?></strong></p></div>
        </div>
        <div class="booking-form-card">
            <h2>তারিখ নির্বাচন করুন</h2>
            <form action="book_appointment.php?schedule_id=<?= $schedule_id ?>" method="POST" id="booking-form">
                <label for="appointment_date">অ্যাপয়েন্টমেন্টের তারিখ:</label>
                <input type="date" id="appointment_date" name="appointment_date" required>
                <?php if($error_message): ?><p class="error-msg"><?= $error_message ?></p><?php endif; ?>
                <button type="submit" class="btn btn-confirm-booking">কনফার্ম করুন</button>
            </form>
        </div>
    </div>
</main>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const datePicker = document.getElementById('appointment_date');
        const form = document.getElementById('booking-form');
        const validDayIndex = <?= $day_index ?>;
        const today = new Date().toISOString().split('T')[0];
        datePicker.setAttribute('min', today);
        form.addEventListener('submit', function(event) {
            if (!datePicker.value) {
                alert('অনুগ্রহ করে একটি তারিখ নির্বাচন করুন।');
                event.preventDefault(); return;
            }
            const selectedDate = new Date(datePicker.value);
            if (selectedDate.getUTCDay() !== validDayIndex) {
                alert('অনুগ্রহ করে একটি বৈধ <?= htmlspecialchars($schedule_details['day_of_week']) ?> নির্বাচন করুন।');
                event.preventDefault();
            }
        });
    });
</script>

<?php
$stmt->close();
$conn->close();
include_once('includes/footer.php');
?>
