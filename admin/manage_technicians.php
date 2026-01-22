<?php
include_once('includes/header.php');

// Security check: Only SuperHospitalAdmins can access
if ($_SESSION['admin_user_role'] !== 'SuperHospitalAdmin') {
    echo "<p class='admin-content'>Permission Denied.</p>"; include_once('includes/footer.php'); exit();
}

$hospital_id_q = $conn->query("SELECT hospital_id FROM hospital_branches WHERE id = ".$_SESSION['admin_branch_id']);
$hospital_id = $hospital_id_q->fetch_assoc()['hospital_id'];
$error = ''; $success = '';

// --- Handle Actions: Add, Resign ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_technician_to_hospital'])) {
    $technician_id = (int)$_POST['technician_id'];
    $joining_date = $_POST['joining_date'];
    $branch_id = (int)$_POST['branch_id'];

    try {
        $active_check = $conn->query("SELECT id FROM branch_technician_assoc WHERE technician_id = $technician_id AND status = 'Active'");
        if ($active_check->num_rows > 0) {
            throw new Exception("এই টেকনিশিয়ান ইতিমধ্যে অন্য কোনো শাখায় সক্রিয় আছেন।");
        }
        $stmt = $conn->prepare("INSERT INTO branch_technician_assoc (branch_id, technician_id, joining_date, status, requested_by_user_id) VALUES (?, ?, ?, 'Active', ?)");
        $stmt->bind_param("iisi", $branch_id, $technician_id, $joining_date, $_SESSION['admin_user_id']);
        if ($stmt->execute()) { $success = "নতুন টেকনিশিয়ানকে সফলভাবে হাসপাতালে যোগ করা হয়েছে।"; }
    } catch (Exception $e) { $error = $e->getMessage(); }
} 
elseif (isset($_GET['action']) && $_GET['action'] === 'resign' && isset($_GET['assoc_id'])) {
    $assoc_id = (int)$_GET['assoc_id'];
    $stmt = $conn->prepare("UPDATE branch_technician_assoc SET leaving_date = CURDATE(), status = 'Inactive' WHERE id = ? AND branch_id IN (SELECT id FROM hospital_branches WHERE hospital_id = ?)");
    $stmt->bind_param("ii", $assoc_id, $hospital_id);
    $stmt->execute();
    header("Location: manage_technicians.php?success=" . urlencode("টেকনিশিয়ানের পদত্যাগ রেকর্ড করা হয়েছে।"));
    exit();
}

// --- Fetch Data for the page ---
$technicians_to_add = $conn->query("SELECT t.id, u.full_name FROM lab_technicians t JOIN users u ON t.user_id = u.id WHERE t.status = 'Verified' AND t.id NOT IN (SELECT technician_id FROM branch_technician_assoc WHERE status = 'Active')");
$branches = $conn->query("SELECT id, branch_name FROM hospital_branches WHERE hospital_id = $hospital_id AND status = 'Active'");
$hospital_technicians = $conn->query("SELECT bta.id, u.full_name, t.qualifications, bta.joining_date, bta.leaving_date, bta.status, hb.branch_name FROM branch_technician_assoc bta JOIN lab_technicians t ON bta.technician_id = t.id JOIN users u ON t.user_id = u.id JOIN hospital_branches hb ON bta.branch_id = hb.id WHERE hb.hospital_id = $hospital_id ORDER BY bta.status, u.full_name");
?>
<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>ল্যাব টেকনিশিয়ান ম্যানেজমেন্ট</h1>
        <p>আপনার হাসপাতালে নতুন টেকনিশিয়ান যোগ করুন এবং তাদের কার্যকাল পরিচালনা করুন।</p>
        <?php if($error): ?><p class="error-msg"><?= $error ?></p><?php endif; ?>
        <?php if($success || !empty($_GET['success'])): ?><p class="success-msg"><?= $success ?: htmlspecialchars(urldecode($_GET['success'])) ?></p><?php endif; ?>

    

        <div class="table-container">
             <h3>আপনার হাসপাতালের সকল টেকনিশিয়ান</h3>
             <table class="data-table">
                <thead><tr><th>নাম (ডিগ্রী)</th><th>শাখা</th><th>যোগদানের তারিখ</th><th>স্ট্যাটাস</th><th>পদত্যাগের তারিখ/অ্যাকশন</th></tr></thead>
                <tbody>
                    <?php if($hospital_technicians && $hospital_technicians->num_rows > 0): ?>
                        <?php while($tech = $hospital_technicians->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($tech['full_name']) ?></strong><small><?= htmlspecialchars($tech['qualifications']) ?></small></td>
                            <td><?= htmlspecialchars($tech['branch_name']) ?></td>
                            <td><?= date("d M, Y", strtotime($tech['joining_date'])) ?></td>
                            <td><span class="status-badge status-<?= strtolower($tech['status']) ?>"><?= $tech['status'] ?></span></td>
                            <td>
                                <?php if ($tech['status'] === 'Active'): ?>
                                    <a href="manage_technicians.php?assoc_id=<?= $tech['id'] ?>&action=resign" class="btn-action btn-deactivate" onclick="return confirm('আপনি কি নিশ্চিত যে এই টেকনিশিয়ান পদত্যাগ করেছেন?')">Resign</a>
                                <?php elseif ($tech['leaving_date']): ?>
                                    <?= date("d M, Y", strtotime($tech['leaving_date'])) ?>
                                <?php else: echo 'N/A'; endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5">আপনার হাসপাতালে কোনো টেকনিশিয়ান নিযুক্ত নেই।</td></tr>
                    <?php endif; ?>
                </tbody>
             </table>
        </div>
    </section>
</div>
