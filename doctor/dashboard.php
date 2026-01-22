<?php 
include_once('includes/header.php');
$doctor_id = $_SESSION['doctor_id'];

// Check verification status
$status_q = $conn->prepare("SELECT is_verified FROM doctors WHERE id = ?");
$status_q->bind_param("i", $doctor_id);
$status_q->execute();
$verification_status = $status_q->get_result()->fetch_assoc()['is_verified'];

// --- Display content based on verification status ---
if ($verification_status !== 'Verified'): ?>
    <div class="admin-main-content">
        <?php include_once('includes/sidebar.php'); ?>
        <section class="admin-content">
            <?php if ($verification_status === 'Pending'): ?>
                <div class="notice-box"><h3>আপনার প্রোফাইল পর্যালোচনার অধীনে আছে</h3><p>অ্যাপ্রুভ হওয়ার পর আপনি ড্যাশবোর্ডের সকল ফিচার ব্যবহার করতে পারবেন।</p></div>
            <?php else: // Rejected ?>
                <div class="error-msg"><h3>আপনার আবেদনটি বাতিল করা হয়েছে</h3><p>বিস্তারিত জানতে সাপোর্টে যোগাযোগ করুন।</p></div>
            <?php endif; ?>
        </section>
    </div>
<?php else: // If Doctor is Verified, show the full dashboard
    // --- Fetch data for the verified doctor's dashboard ---
    // 1. Fetch pending hospital invitations
    $invitations = $conn->query("SELECT hda.id, h.name as hospital_name, hda.joining_date FROM hospital_doctor_assoc hda JOIN hospitals h ON hda.hospital_id = h.id WHERE hda.doctor_id = $doctor_id AND hda.status = 'Pending'");
    // 2. Fetch stats
    $total_scheduled = $conn->query("SELECT COUNT(a.id) as count FROM appointments a JOIN doctor_schedules ds ON a.doctor_schedule_id = ds.id WHERE ds.doctor_id = $doctor_id AND a.status = 'Scheduled' AND a.appointment_date >= CURDATE()")->fetch_assoc()['count'];
    $total_completed_today = $conn->query("SELECT COUNT(a.id) as count FROM appointments a JOIN doctor_schedules ds ON a.doctor_schedule_id = ds.id WHERE ds.doctor_id = $doctor_id AND a.status = 'Completed' AND DATE(a.updated_at) = CURDATE()")->fetch_assoc()['count'];
    ?>
    <div class="admin-main-content">
        <?php include_once('includes/sidebar.php'); ?>
        <section class="admin-content">
            <h1>ডাক্তার ড্যাশবোর্ড</h1>
            
            <div class="stats-grid">
                <div class="stat-card"><h4>আসন্ন অ্যাপয়েন্টমেন্ট</h4><p><?= $total_scheduled ?></p></div>
                <div class="stat-card"><h4>আজ সম্পন্ন হয়েছে</h4><p><?= $total_completed_today ?></p></div>
            </div>

            <div class="table-container">
                <h3>হাসপাতালে যোগদানের আবেদন</h3>
                <table class="data-table">
                    <thead><tr><th>হাসপাতালের নাম</th><th>সম্ভাব্য যোগদানের তারিখ</th><th>অ্যাকশন</th></tr></thead>
                    <tbody>
                        <?php if($invitations && $invitations->num_rows > 0): ?>
                            <?php while($inv = $invitations->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($inv['hospital_name']) ?></td>
                                <td><?= date("d M, Y", strtotime($inv['joining_date'])) ?></td>
                                <td>
                                    <a href="dashboard.php?assoc_id=<?= $inv['id'] ?>&action=accept" class="btn-action btn-complete">Accept</a>
                                    <a href="dashboard.php?assoc_id=<?= $inv['id'] ?>&action=reject" class="btn-action btn-delete">Reject</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="3">আপনার জন্য নতুন কোনো যোগদানের আবেদন নেই।</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
<?php 
endif;
$conn->close();
include_once('includes/footer.php'); 
?>
