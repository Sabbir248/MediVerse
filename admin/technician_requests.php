<?php
include_once('includes/header.php');
if ($_SESSION['admin_user_role'] !== 'SuperHospitalAdmin') { /* ... */ }

$hospital_id = $conn->query("SELECT hospital_id FROM hospital_branches WHERE id = ".$_SESSION['admin_branch_id'])->fetch_assoc()['hospital_id'];
$success = ''; $error = '';

// --- Handle Approve/Reject Action (FINAL LOGIC) ---
if(isset($_GET['action']) && isset($_GET['assoc_id'])){
    $assoc_id = (int)$_GET['assoc_id'];
    $action = $_GET['action'];
    
    if ($action === 'approve') {
        // On approval, set status to 'Active' and joining_date to today
        $stmt = $conn->prepare("UPDATE branch_technician_assoc SET status = 'Active', joining_date = CURDATE() WHERE id = ? AND status = 'Pending'");
        $stmt->bind_param("i", $assoc_id);
        $success = "টেকনিশিয়ানের আবেদনটি সফলভাবে অ্যাপ্রুভ করা হয়েছে।";
    } elseif ($action === 'reject') {
        // On rejection, set status to 'Rejected'
        $stmt = $conn->prepare("UPDATE branch_technician_assoc SET status = 'Rejected' WHERE id = ? AND status = 'Pending'");
        $stmt->bind_param("i", $assoc_id);
        $success = "টেকনিশিয়ানের আবেদনটি বাতিল করা হয়েছে।";
    }
    
    if (isset($stmt) && $stmt->execute() && $stmt->affected_rows > 0) {
        // Notification logic can be added here
    } else {
        $error = "অ্যাকশন সম্পন্ন করা যায়নি অথবা আবেদনটি আর পেন্ডিং নেই।";
    }
    header("Location: technician_requests.php?success=" . urlencode($success) . "&error=" . urlencode($error));
    exit();
}

// Fetch pending technician join requests for this super admin's hospital
$requests = $conn->query("SELECT bta.id, u.full_name, t.qualifications, hb.branch_name FROM branch_technician_assoc bta JOIN lab_technicians t ON bta.technician_id = t.id JOIN users u ON t.user_id = u.id JOIN hospital_branches hb ON bta.branch_id = hb.id WHERE hb.hospital_id = $hospital_id AND bta.status = 'Pending'");
?>
<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>টেকনিশিয়ান যোগদানের আবেদন</h1>
        <?php if(!empty($_GET['success'])): ?><p class="success-msg"><?= htmlspecialchars(urldecode($_GET['success'])) ?></p><?php endif; ?>
        <?php if(!empty($_GET['error'])): ?><p class="error-msg"><?= htmlspecialchars(urldecode($_GET['error'])) ?></p><?php endif; ?>

        <div class="table-container">
             <h3>পেন্ডিং আবেদনসমূহ</h3>
             <table class="data-table">
                <thead><tr><th>টেকনিশিয়ানের নাম</th><th>ডিগ্রী</th><th>আবেদকৃত শাখা</th><th>অ্যাকশন</th></tr></thead>
                <tbody>
                    <?php if($requests && $requests->num_rows > 0): ?>
                        <?php while($req = $requests->fetch_assoc()): ?>
                        <tr>
                            <td data-label="নাম"><?= htmlspecialchars($req['full_name']) ?></td>
                            <td data-label="ডিগ্রী"><?= htmlspecialchars($req['qualifications']) ?></td>
                            <td data-label="শাখা"><?= htmlspecialchars($req['branch_name']) ?></td>
                            <td data-label="অ্যাকশন">
                                <a href="technician_requests.php?assoc_id=<?= $req['id'] ?>&action=approve" class="btn-action btn-complete" onclick="return confirm('Approve?')">Approve</a>
                                <a href="technician_requests.php?assoc_id=<?= $req['id'] ?>&action=reject" class="btn-action btn-delete" onclick="return confirm('Reject?')">Reject</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="4">নতুন কোনো টেকনিশিয়ানের আবেদন পেন্ডিং নেই।</td></tr>
                    <?php endif; ?>
                </tbody>
             </table>
        </div>
    </section>
</div>
