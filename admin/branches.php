<?php
include_once('includes/header.php');
if ($_SESSION['admin_user_role'] !== 'SuperHospitalAdmin') {
    echo "<p class='admin-content'>Permission Denied.</p>"; include_once('includes/footer.php'); exit();
}

$hospital_id_q = $conn->query("SELECT hospital_id FROM hospital_branches WHERE id = ".$_SESSION['admin_branch_id']);
$hospital_id = $hospital_id_q->fetch_assoc()['hospital_id'];
$hospital_info_q = $conn->query("SELECT name, license_number FROM hospitals WHERE id = $hospital_id");
$hospital_info = $hospital_info_q->fetch_assoc();

$error = ''; $success = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_branch'])) {
    $branch_name = $_POST['branch_name'];
    $upazila_id = (int)$_POST['upazila_id'];
    $address = $_POST['address'];
    $hotline = $_POST['hotline'];
    
    try {
        $stmt = $conn->prepare("INSERT INTO hospital_branches (hospital_id, branch_name, upazila_id, address, hotline, status) VALUES (?, ?, ?, ?, ?, 'Pending')");
        $stmt->bind_param("isiss", $hospital_id, $branch_name, $upazila_id, $address, $hotline);
        if ($stmt->execute()) {
            $success = "নতুন শাখার জন্য আপনার আবেদনটি সফলভাবে জমা হয়েছে।";
        }
    } catch (Exception $e) { $error = "একটি ত্রুটি ঘটেছে: " . $e->getMessage(); }
    header("Location: branches.php?success=".urlencode($success)."&error=".urlencode($error)); exit();
}

$upazilas = $conn->query("SELECT u.id, u.name as upazila_name, d.name as district_name FROM upazilas u JOIN districts d ON u.district_id = d.id ORDER BY d.name, u.name ASC");
// --- THIS IS THE KEY FIX: The query now fetches admin names from the `branch_admins` table ---
$branches = $conn->query(
    "SELECT 
        hb.*, 
        GROUP_CONCAT(u.full_name SEPARATOR ', ') as admin_names
     FROM hospital_branches hb
     LEFT JOIN branch_admins ba ON hb.id = ba.branch_id
     LEFT JOIN users u ON ba.user_id = u.id
     WHERE hb.hospital_id = $hospital_id
     GROUP BY hb.id
     ORDER BY FIELD(hb.status, 'Pending', 'Active', 'Inactive'), hb.branch_name"
);
?>
<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>শাখা ম্যানেজমেন্ট (<?= htmlspecialchars($hospital_info['name']) ?>)</h1>
        <?php if(!empty($_GET['error'])): ?><p class="error-msg"><?= htmlspecialchars(urldecode($_GET['error'])) ?></p><?php endif; ?>
        <?php if(!empty($_GET['success'])): ?><p class="success-msg"><?= htmlspecialchars(urldecode($_GET['success'])) ?></p><?php endif; ?>

        <div class="form-container">
            <h3>নতুন শাখার জন্য আবেদন করুন</h3>
            <form action="branches.php" method="POST" class="data-form">
                <div class="form-group"><label>লাইসেন্স (অপরিবর্তনযোগ্য)</label><input type="text" value="<?= htmlspecialchars($hospital_info['license_number']) ?>" disabled></div>
                <div class="form-row">
                    <div class="form-group"><label>নতুন শাখার নাম</label><input type="text" name="branch_name" required></div>
                    <div class="form-group"><label>হটলাইন</label><input type="text" name="hotline"></div>
                </div>
                <div class="form-group"><label>উপজেলা</label><select name="upazila_id" required><option value="">-- উপজেলা --</option><?php if($upazilas){ $upazilas->data_seek(0); while($u = $upazilas->fetch_assoc()): ?><option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['upazila_name'] . ', ' . $u['district_name']) ?></option><?php endwhile; } ?></select></div>
                <div class="form-group"><label>সম্পূর্ণ ঠিকানা</label><input type="text" name="address" required></div>
                <div class="button-container"><button type="submit" name="add_branch" class="btn btn-primary-action">আবেদন জমা দিন</button></div>
            </form>
        </div>

        <div class="table-container">
            <h3>আপনার হাসপাতালের সকল শাখা</h3>
            <table class="data-table">
                <thead><tr><th>শাখার নাম</th><th>স্ট্যাটাস</th><th>অ্যাডমিন(গণ)</th></tr></thead>
                <tbody>
                    <?php if ($branches && $branches->num_rows > 0): ?>
                        <?php while($br = $branches->fetch_assoc()): ?>
                        <tr>
                            <td data-label="শাখা"><?= htmlspecialchars($br['branch_name']) ?></td>
                            <td data-label="স্ট্যাটাস"><span class="status-badge status-<?= strtolower($br['status']) ?>"><?= $br['status'] ?></span></td>
                            <!-- Display admin names, which can be multiple now -->
                            <td data-label="অ্যাডমিন"><?= htmlspecialchars($br['admin_names'] ?? 'N/A') ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="3">এই হাসপাতালের জন্য কোনো শাখা তৈরি করা হয়নি।</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
