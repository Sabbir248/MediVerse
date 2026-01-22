<?php
include_once('includes/header.php');
if ($_SESSION['technician_status'] !== 'Verified') {
    echo "<p class='admin-content error-msg'>Your profile is not verified. You cannot apply.</p>";
    include_once('includes/footer.php'); exit();
}
$technician_id = $_SESSION['technician_id'];
$user_id = $_SESSION['admin_user_id'];
$success = ''; $error = '';

// --- Handle Join Request Submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_to_join'])) {
    $branch_id = (int)$_POST['branch_id'];
    try {
        // Check if an active or pending request already exists for this technician at this branch
        $check_q = $conn->query("SELECT id FROM branch_technician_assoc WHERE branch_id = $branch_id AND technician_id = $technician_id AND status IN ('Active', 'Pending')");
        if ($check_q->num_rows > 0) {
            throw new Exception("আপনি ইতিমধ্যে এই শাখায় একটি সক্রিয় বা পেন্ডিং আবেদন করেছেন।");
        }
        
        // Joining date will be set upon approval. We use CURDATE() as a placeholder.
        $stmt = $conn->prepare("INSERT INTO branch_technician_assoc (branch_id, technician_id, joining_date, status, requested_by_user_id) VALUES (?, ?, CURDATE(), 'Pending', ?)");
        $stmt->bind_param("iii", $branch_id, $technician_id, $user_id);
        if ($stmt->execute()) {
            $success = "আপনার আবেদনটি সফলভাবে জমা হয়েছে। সংশ্লিষ্ট হাসপাতাল কর্তৃপক্ষের অ্যাপ্রুভালের জন্য অপেক্ষা করুন।";
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Fetch data for filters
$divisions = $conn->query("SELECT * FROM divisions ORDER BY name");
$districts = []; $upazilas = []; $branches = [];
$selected_division = $_GET['division_id'] ?? '';
$selected_district = $_GET['district_id'] ?? '';
$selected_upazila = $_GET['upazila_id'] ?? '';

if ($selected_division) { $districts = $conn->query("SELECT * FROM districts WHERE division_id = $selected_division ORDER BY name"); }
if ($selected_district) { $upazilas = $conn->query("SELECT * FROM upazilas WHERE district_id = $selected_district ORDER BY name"); }
if ($selected_upazila) {
    $branches = $conn->query("SELECT h.name, hb.id, hb.branch_name FROM hospital_branches hb JOIN hospitals h ON hb.hospital_id = h.id WHERE hb.upazila_id = $selected_upazila AND hb.status = 'Active' AND h.status = 'Active'");
}
?>
<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>হাসপাতালে যোগদানের জন্য আবেদন</h1>
        <p>আপনার পছন্দের এলাকা অনুযায়ী হাসপাতাল খুঁজে আবেদন করুন।</p>
        <?php if($error): ?><p class="error-msg"><?= $error ?></p><?php endif; ?>
        <?php if($success): ?><p class="success-msg"><?= $success ?></p><?php endif; ?>

        <div class="form-container">
            <h3>এলাকা নির্বাচন করে হাসপাতাল খুঁজুন</h3>
            <form id="filter-form" method="GET" action="join_hospital.php" class="data-form">
                <div class="form-row">
                    <div class="form-group"><label>বিভাগ</label><select name="division_id" onchange="this.form.submit()"><option value="">-- নির্বাচন করুন --</option><?php while($div = $divisions->fetch_assoc()): ?><option value="<?= $div['id'] ?>" <?= $selected_division == $div['id'] ? 'selected' : '' ?>><?= $div['name'] ?></option><?php endwhile; ?></select></div>
                    <div class="form-group"><label>জেলা</label><select name="district_id" onchange="this.form.submit()" <?= !$selected_division ? 'disabled' : '' ?>><option value="">-- নির্বাচন করুন --</option><?php if($districts){ while($dist = $districts->fetch_assoc()): ?><option value="<?= $dist['id'] ?>" <?= $selected_district == $dist['id'] ? 'selected' : '' ?>><?= $dist['name'] ?></option><?php endwhile; } ?></select></div>
                    <div class="form-group"><label>উপজেলা</label><select name="upazila_id" onchange="this.form.submit()" <?= !$selected_district ? 'disabled' : '' ?>><option value="">-- নির্বাচন করুন --</option><?php if($upazilas){ while($up = $upazilas->fetch_assoc()): ?><option value="<?= $up['id'] ?>" <?= $selected_upazila == $up['id'] ? 'selected' : '' ?>><?= $up['name'] ?></option><?php endwhile; } ?></select></div>
                </div>
            </form>
        </div>

        <?php if($selected_upazila && $branches): ?>
        <div class="table-container">
            <h3>"<?= $upazilas->fetch_assoc()['name'] ?? '' ?>" উপজেলার হাসপাতালের শাখাসমূহ</h3>
            <table class="data-table">
                <thead><tr><th>হাসপাতাল</th><th>শাখা</th><th>অ্যাকশন</th></tr></thead>
                <tbody>
                    <?php if($branches->num_rows > 0): while($br = $branches->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($br['name']) ?></td>
                        <td><?= htmlspecialchars($br['branch_name']) ?></td>
                        <td>
                            <form action="join_hospital.php" method="POST">
                                <input type="hidden" name="branch_id" value="<?= $br['id'] ?>">
                                <button type="submit" name="apply_to_join" class="btn-action btn-complete">Apply to Join</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="3">এই উপজেলায় কোনো অনুমোদিত হাসপাতাল পাওয়া যায়নি।</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </section>
</div>
