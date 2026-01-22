<?php
include_once('includes/header.php');

if ($_SESSION['admin_user_role'] !== 'SuperHospitalAdmin') { exit("Permission Denied."); }
$hospital_id = $conn->query("SELECT hospital_id FROM hospital_branches WHERE id = ".$_SESSION['admin_branch_id'])->fetch_assoc()['hospital_id'];
$error = ''; $success = '';

// --- Handle Add/Update Test Price for a Branch ---
if (isset($_POST['add_test'])) {
    $branch_id = (int)$_POST['branch_id'];
    $test_id = (int)$_POST['test_id'];
    $price = $_POST['price'];

    try {
        $stmt = $conn->prepare("INSERT INTO branch_lab_tests (branch_id, test_id, price) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE price = VALUES(price)");
        $stmt->bind_param("iid", $branch_id, $test_id, $price);
        if ($stmt->execute()) { $success = "টেস্টের মূল্য সফলভাবে সেট/আপডেট করা হয়েছে।"; }
    } catch (Exception $e) { $error = "একটি ত্রুটি ঘটেছে: " . $e->getMessage(); }
}

// --- Handle Toggle Availability ---
if (isset($_GET['toggle_test']) && isset($_GET['id'])) {
    $assoc_id = (int)$_GET['id'];
    $status = (int)$_GET['status'];
    $conn->query("UPDATE branch_lab_tests SET is_available = $status WHERE id = $assoc_id");
    header("Location: manage_lab_tests.php"); exit();
}

// --- Fetch data for the page ---
$branches = $conn->query("SELECT id, branch_name FROM hospital_branches WHERE hospital_id = $hospital_id AND status = 'Active'");
$all_tests = $conn->query("SELECT id, test_name FROM lab_tests ORDER BY test_name");
$branch_tests = $conn->query(
    "SELECT blt.*, lt.test_name, hb.branch_name 
     FROM branch_lab_tests blt
     JOIN lab_tests lt ON blt.test_id = lt.id
     JOIN hospital_branches hb ON blt.branch_id = hb.id
     WHERE hb.hospital_id = $hospital_id
     ORDER BY hb.branch_name, lt.test_name"
);
?>
<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>ল্যাব টেস্ট ম্যানেজমেন্ট</h1>
        <p>আপনার হাসপাতালের বিভিন্ন শাখার জন্য ল্যাব টেস্ট, তাদের মূল্য এবং প্রাপ্যতা নির্ধারণ করুন।</p>
        <?php if($error): ?><p class="error-msg"><?= $error ?></p><?php endif; ?>
        <?php if($success): ?><p class="success-msg"><?= $success ?></p><?php endif; ?>

        <div class="form-container">
            <h3>শাখার জন্য টেস্ট যোগ/আপডেট করুন</h3>
            <form action="manage_lab_tests.php" method="POST" class="data-form">
                <div class="form-row">
                    <div class="form-group"><label>শাখা নির্বাচন করুন</label>
                        <select name="branch_id" required>
                            <option value="">-- শাখা --</option>
                            <?php if($branches) { while($br = $branches->fetch_assoc()): ?><option value="<?= $br['id'] ?>"><?= htmlspecialchars($br['branch_name']) ?></option><?php endwhile; } ?>
                        </select>
                    </div>
                    <div class="form-group"><label>টেস্ট নির্বাচন করুন</label>
                        <select name="test_id" required>
                            <option value="">-- টেস্ট --</option>
                            <?php if($all_tests) { while($test = $all_tests->fetch_assoc()): ?><option value="<?= $test['id'] ?>"><?= htmlspecialchars($test['test_name']) ?></option><?php endwhile; } ?>
                        </select>
                    </div>
                    <div class="form-group"><label>মূল্য (৳)</label><input type="number" name="price" min="0" required></div>
                </div>
                <div class="button-container"><button type="submit" name="add_test" class="btn btn-primary-action">সেভ করুন</button></div>
            </form>
        </div>

        <div class="table-container">
             <h3>আপনার হাসপাতালের সকল শাখার টেস্ট তালিকা</h3>
             <table class="data-table">
                <thead><tr><th>শাখা</th><th>টেস্টের নাম</th><th>মূল্য (৳)</th><th>স্ট্যাটাস</th><th>অ্যাকশন</th></tr></thead>
                <tbody>
                    <?php if($branch_tests && $branch_tests->num_rows > 0): ?>
                        <?php while($bt = $branch_tests->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($bt['branch_name']) ?></td>
                            <td><?= htmlspecialchars($bt['test_name']) ?></td>
                            <td><?= htmlspecialchars($bt['price']) ?></td>
                            <td><span class="status-badge <?= $bt['is_available'] ? 'status-active' : 'status-inactive' ?>"><?= $bt['is_available'] ? 'On' : 'Off' ?></span></td>
                            <td>
                                <?php if ($bt['is_available']): ?>
                                    <a href="?id=<?= $bt['id'] ?>&toggle_test=0" class="btn-action btn-deactivate">Off</a>
                                <?php else: ?>
                                    <a href="?id=<?= $bt['id'] ?>&toggle_test=1" class="btn-action btn-activate">On</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5">আপনার হাসপাতালের কোনো শাখার জন্য টেস্ট যোগ করা হয়নি।</td></tr>
                    <?php endif; ?>
                </tbody>
             </table>
        </div>
    </section>
</div>
