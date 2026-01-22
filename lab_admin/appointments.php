<?php
include_once('includes/header.php');

// Security Check and get branch_id
if (!isset($_SESSION['admin_branch_id']) || empty($_SESSION['admin_branch_id'])) {
    echo "<div class='admin-main-content'><p class='admin-content error-msg'>You are not assigned to any branch.</p></div>";
    include_once('includes/footer.php');
    exit();
}
$branch_id = $_SESSION['admin_branch_id'];
$success = ''; $error = '';

// --- Handle Confirm/Reject Action ---
if (isset($_GET['action']) && isset($_GET['id'])) {
    $appointment_id = (int)$_GET['id'];
    $action = $_GET['action'];

    // Ensure the appointment belongs to this admin's branch before taking action
    $check_q = $conn->query(
        "SELECT la.id FROM lab_appointments la
         JOIN lab_schedules ls ON la.schedule_id = ls.id
         WHERE la.id = $appointment_id AND ls.branch_id = $branch_id AND la.status = 'Pending'"
    );

    if ($check_q && $check_q->num_rows > 0) {
        $conn->begin_transaction();
        try {
            if ($action === 'confirm') {
                // Fetch appointment details to generate serial number
                $app_details_q = $conn->query("SELECT appointment_date, schedule_id, patient_id, test_id FROM lab_appointments WHERE id = $appointment_id");
                $app_details = $app_details_q->fetch_assoc();
                
                // Find capacity and current confirmed count for the day
                $schedule_info_q = $conn->query("SELECT patient_capacity FROM lab_schedules WHERE id = " . $app_details['schedule_id']);
                $capacity = $schedule_info_q->fetch_assoc()['patient_capacity'];
                
                $count_q = $conn->query("SELECT COUNT(id) as count FROM lab_appointments WHERE schedule_id = ".$app_details['schedule_id']." AND appointment_date = '".$app_details['appointment_date']."' AND status = 'Confirmed'");
                $confirmed_count = $count_q->fetch_assoc()['count'];

                if ($confirmed_count >= $capacity) {
                    throw new Exception("এই দিনের জন্য রোগী ধারণক্ষমতা পূর্ণ হয়ে গেছে।");
                }
                
                $serial = $confirmed_count + 1;
                
                $stmt = $conn->prepare("UPDATE lab_appointments SET status = 'Confirmed', serial_number = ? WHERE id = ?");
                $stmt->bind_param("ii", $serial, $appointment_id);
                $stmt->execute();
                
                $test_name = $conn->query("SELECT test_name FROM lab_tests WHERE id = " . $app_details['test_id'])->fetch_assoc()['test_name'];
                $message = "আপনার '{$test_name}' টেস্টের আবেদনটি কনফার্ম করা হয়েছে। আপনার অ্যাপয়েন্টমেন্টের তারিখ: " . date("d M, Y", strtotime($app_details['appointment_date'])) . ", সিরিয়াল নম্বর: {$serial}।";
                $stmt_notify = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                $stmt_notify->bind_param("is", $app_details['patient_id'], $message);
                $stmt_notify->execute();
                
                $success = "আবেদনটি সফলভাবে কনফার্ম করা হয়েছে।";

            } elseif ($action === 'reject') {
                $stmt = $conn->prepare("UPDATE lab_appointments SET status = 'Cancelled' WHERE id = ?");
                $stmt->bind_param("i", $appointment_id);
                $stmt->execute();
                
                // Optional: Send rejection notification
                $patient_id = $conn->query("SELECT patient_id FROM lab_appointments WHERE id = $appointment_id")->fetch_assoc()['patient_id'];
                $message = "দুঃখিত, আপনার ল্যাব টেস্টের আবেদনটি এই মুহূর্তে রাখা সম্ভব হচ্ছে না।";
                $stmt_notify = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                $stmt_notify->bind_param("is", $patient_id, $message);
                $stmt_notify->execute();
                
                $success = "আবেদনটি বাতিল করা হয়েছে।";
            }
            $conn->commit();
        } catch (Exception $e) {
            $conn->rollback();
            $error = $e->getMessage();
        }
    } else {
        $error = "অবৈধ রিকুয়েস্ট অথবা এটি ইতিমধ্যে প্রসেস করা হয়েছে।";
    }

    header("Location: appointments.php?success=" . urlencode($success) . "&error=" . urlencode($error));
    exit();
}

// Fetch pending lab appointments for this branch
$appointments = $conn->query("SELECT la.id, la.appointment_date, u.full_name, lt.test_name FROM lab_appointments la JOIN users u ON la.patient_id = u.id JOIN lab_tests lt ON la.test_id = lt.id JOIN lab_schedules ls ON la.schedule_id = ls.id WHERE ls.branch_id = $branch_id AND la.status = 'Pending' ORDER BY la.created_at ASC");
?>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>ল্যাব অ্যাপয়েন্টমেন্ট আবেদন</h1>
        <p>রোগীদের নতুন টেস্টের আবেদনগুলো এখানে `Confirm` বা `Reject` করুন।</p>

        <?php if(!empty($_GET['success'])): ?><p class="success-msg"><?= htmlspecialchars(urldecode($_GET['success'])) ?></p><?php endif; ?>
        <?php if(!empty($_GET['error'])): ?><p class="error-msg"><?= htmlspecialchars(urldecode($_GET['error'])) ?></p><?php endif; ?>
        
        <div class="table-container">
            <h3>পেন্ডিং আবেদনসমূহ</h3>
            <table class="data-table">
                <thead><tr><th>রোগীর নাম</th><th>টেস্ট</th><th>আবেদনের তারিখ</th><th>অ্যাকশন</th></tr></thead>
                <tbody>
                    <?php if($appointments && $appointments->num_rows > 0): ?>
                        <?php while($app = $appointments->fetch_assoc()): ?>
                        <tr>
                            <td data-label="রোগী"><?= htmlspecialchars($app['full_name']) ?></td>
                            <td data-label="টেস্ট"><?= htmlspecialchars($app['test_name']) ?></td>
                            <td data-label="তারিখ"><?= date("d M, Y", strtotime($app['appointment_date'])) ?></td>
                            <td data-label="অ্যাকশন">
                                <a href="appointments.php?id=<?= $app['id'] ?>&action=confirm" class="btn-action btn-complete" onclick="return confirm('Confirm this request?')">Confirm</a>
                                <a href="appointments.php?id=<?= $app['id'] ?>&action=reject" class="btn-action btn-delete" onclick="return confirm('Reject this request?')">Reject</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="4">কোনো পেন্ডিং আবেদন নেই।</td></tr>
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
