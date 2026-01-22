<?php
include_once('includes/header.php');

// Security: Only SuperHospitalAdmins can access this page
if ($_SESSION['admin_user_role'] !== 'SuperHospitalAdmin') {
    echo "<p class='admin-content'>You do not have permission to access this page.</p>";
    include_once('includes/footer.php');
    exit();
}

$super_admin_id = $_SESSION['admin_user_id'];
$branch_id = $_SESSION['admin_branch_id'];
$error = ''; $success = '';

// Find the hospital ID of the logged-in Super Admin
$hospital_id_q = $conn->query("SELECT hospital_id FROM hospital_branches WHERE id = $branch_id");
$hospital_id = $hospital_id_q->fetch_assoc()['hospital_id'];

// --- Handle SEND INVITATION to Doctor ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_invitation'])) {
    $doctor_id = (int)$_POST['doctor_id'];
    $joining_date = $_POST['joining_date'];

    try {
        // Check if an active or pending invitation already exists for this doctor at this hospital
        $active_check = $conn->query("SELECT id FROM hospital_doctor_assoc WHERE hospital_id = $hospital_id AND doctor_id = $doctor_id AND status IN ('Active', 'Pending')");
        if ($active_check->num_rows > 0) {
            throw new Exception("এই ডাক্তারের জন্য ইতিমধ্যে একটি সক্রিয় বা পেন্ডিং আবেদন রয়েছে।");
        }
        
        $stmt = $conn->prepare("INSERT INTO hospital_doctor_assoc (hospital_id, doctor_id, joining_date, status, invited_by_admin_id) VALUES (?, ?, ?, 'Pending', ?)");
        $stmt->bind_param("iisi", $hospital_id, $doctor_id, $joining_date, $super_admin_id);
        if ($stmt->execute()) {
            $success = "ডাক্তারের কাছে যোগদানের আবেদন সফলভাবে পাঠানো হয়েছে।";
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// --- Handle Resign Action ---
if (isset($_GET['action']) && $_GET['action'] === 'resign' && isset($_GET['assoc_id'])) {
    $assoc_id_to_update = (int)$_GET['assoc_id'];
    $stmt = $conn->prepare("UPDATE hospital_doctor_assoc SET leaving_date = CURDATE(), status = 'Inactive' WHERE id = ? AND hospital_id = ?");
    $stmt->bind_param("ii", $assoc_id_to_update, $hospital_id);
    $stmt->execute();
    header("Location: manage_doctors.php?success=" . urlencode("ডাক্তারের পদত্যাগ রেকর্ড করা হয়েছে।"));
    exit();
}


// Fetch doctors to invite (verified, but not currently active/pending at this hospital)
$doctors_to_add = $conn->query("SELECT d.id, u.full_name, s.name_bn FROM doctors d JOIN users u ON d.user_id = u.id JOIN specializations s ON d.specialization_id = s.id WHERE d.is_verified = 'Verified' AND d.id NOT IN (SELECT doctor_id FROM hospital_doctor_assoc WHERE hospital_id = $hospital_id AND status IN ('Active', 'Pending')) ORDER BY u.full_name");

// Fetch all doctor association history for this hospital
$hospital_doctors = $conn->query("SELECT hda.id, u.full_name, s.name_bn as specialization, hda.joining_date, hda.leaving_date, hda.status FROM hospital_doctor_assoc hda JOIN doctors d ON hda.doctor_id = d.id JOIN users u ON d.user_id = u.id JOIN specializations s ON d.specialization_id = s.id WHERE hda.hospital_id = $hospital_id ORDER BY FIELD(hda.status, 'Active', 'Pending', 'Inactive', 'Rejected'), hda.joining_date DESC");
?>
<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>ডাক্তার ম্যানেজমেন্ট</h1>
        <p>আপনার হাসপাতালে ডাক্তারদের যোগদানের জন্য আবেদন পাঠান এবং তাদের কার্যকালের ইতিহাস দেখুন।</p>
        
        <?php if($error): ?><p class="error-msg"><?= $error ?></p><?php endif; ?>
        <?php if($success): ?><p class="success-msg"><?= $success ?></p><?php endif; ?>
        <?php if(!empty($_GET['success'])): ?><p class="success-msg"><?= htmlspecialchars(urldecode($_GET['success'])) ?></p><?php endif; ?>

        <div class="form-container">
            <h3>ডাক্তারকে যোগদানের জন্য আবেদন পাঠান</h3>
            <form action="manage_doctors.php" method="POST" class="data-form">
                <div class="form-row">
                    <div class="form-group">
                        <label>ভেরিফাইড ডাক্তার নির্বাচন করুন</label>
                        <select name="doctor_id" required>
                            <option value="">-- ডাক্তার নির্বাচন করুন --</option>
                            <?php if ($doctors_to_add) { while($doc = $doctors_to_add->fetch_assoc()): ?>
                                <option value="<?= $doc['id'] ?>"><?= htmlspecialchars($doc['full_name'] . ' (' . $doc['name_bn'] . ')') ?></option>
                            <?php endwhile; } ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>সম্ভাব্য যোগদানের তারিখ</label>
                        <input type="date" name="joining_date" required>
                    </div>
                </div>
                <div class="button-container"><button type="submit" name="send_invitation" class="btn btn-primary-action">আবেদন পাঠান</button></div>
            </form>
        </div>

        <div class="table-container">
             <h3>আপনার হাসপাতালের ডাক্তারদের ইতিহাস</h3>
             <table class="data-table">
                <thead><tr><th>নাম (বিশেষত্ব)</th><th>যোগদানের তারিখ</th><th>স্ট্যাটাস</th><th>পদত্যাগের তারিখ/অ্যাকশন</th></tr></thead>
                <tbody>
                    <?php if($hospital_doctors && $hospital_doctors->num_rows > 0): ?>
                        <?php while($doc = $hospital_doctors->fetch_assoc()): ?>
                        <tr>
                            <td data-label="নাম"><strong><?= htmlspecialchars($doc['full_name']) ?></strong><small><?= htmlspecialchars($doc['specialization']) ?></small></td>
                            <td data-label="যোগদান"><?= date("d M, Y", strtotime($doc['joining_date'])) ?></td>
                            <td data-label="স্ট্যাটাস"><span class="status-badge status-<?= strtolower($doc['status']) ?>"><?= $doc['status'] ?></span></td>
                            <td data-label="অ্যাকশন">
                                <?php if ($doc['status'] === 'Active'): ?>
                                    <a href="manage_doctors.php?assoc_id=<?= $doc['id'] ?>&action=resign" class="btn-action btn-deactivate" onclick="return confirm('আপনি কি নিশ্চিত যে এই ডাক্তার পদত্যাগ করেছেন?')">Resign</a>
                                <?php elseif ($doc['leaving_date']): ?>
                                    <?= date("d M, Y", strtotime($doc['leaving_date'])) ?>
                                <?php else: ?>
                                    <span style="color:#999;">N/A</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="4">আপনার হাসপাতালে কোনো ডাক্তার নিযুক্ত নেই।</td></tr>
                    <?php endif; ?>
                </tbody>
             </table>
        </div>
    </section>
</div>
<?php include_once('includes/footer.php'); ?>
