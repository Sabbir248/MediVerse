<?php
include_once('../includes/db_config.php');
include_once('includes/header.php');

if ($_SESSION['admin_user_role'] !== 'SystemAdmin') { exit("Permission Denied."); }
$success = ''; $error = '';

// --- Handle ALL Actions: Approve, Reject, Deactivate, Activate ---
if (isset($_GET['action']) && isset($_GET['branch_id'])) {
    $branch_id = (int)$_GET['branch_id'];
    $action = $_GET['action'];
    $status = '';

    // Map actions to the correct database status
    if ($action === 'approve') { $status = 'Active'; } 
    elseif ($action === 'reject') { $status = 'Rejected'; } 
    elseif ($action === 'deactivate') { $status = 'Inactive'; } 
    elseif ($action === 'activate') { $status = 'Active'; }
    
    if (!empty($status)) {
        $stmt = $conn->prepare("UPDATE hospital_branches SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $status, $branch_id);
        if($stmt->execute() && $stmt->affected_rows > 0){
            $success = "শাখার স্ট্যাটাস সফলভাবে '{$status}'-এ পরিবর্তন করা হয়েছে।";
        } else { $error = "স্ট্যাটাস পরিবর্তন করা যায়নি।"; }
    } else { $error = "অবৈধ অ্যাকশন।"; }
    header("Location: branch_requests.php?success=" . urlencode($success) . "&error=" . urlencode($error)); 
    exit();
}

// Fetch PENDING branch requests for the first table
$pending_requests = $conn->query("SELECT hb.*, h.name as hospital_name FROM hospital_branches hb JOIN hospitals h ON hb.hospital_id = h.id WHERE hb.status = 'Pending' ORDER BY hb.created_at DESC");

// Fetch ALL other branches for the history/management table
$all_branches = $conn->query("SELECT hb.*, h.name as hospital_name FROM hospital_branches hb JOIN hospitals h ON hb.hospital_id = h.id WHERE hb.status != 'Pending' ORDER BY h.name, hb.branch_name");
?>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>শাখা ম্যানেজমেন্ট</h1>
        <?php if(!empty($_GET['success'])): ?><p class="success-msg"><?= htmlspecialchars(urldecode($_GET['success'])) ?></p><?php endif; ?>
        <?php if(!empty($_GET['error'])): ?><p class="error-msg"><?= htmlspecialchars(urldecode($_GET['error'])) ?></p><?php endif; ?>

        <!-- Section 1: Pending Requests -->
        <div class="table-container">
            <h3>নতুন শাখার আবেদনসমূহ</h3>
            <table class="data-table">
                <thead><tr><th>হাসপাতাল</th><th>নতুন শাখা</th><th>আবেদনের তারিখ</th><th>অ্যাকশন</th></tr></thead>
                <tbody>
                    <?php if($pending_requests && $pending_requests->num_rows > 0): ?>
                        <?php while($req = $pending_requests->fetch_assoc()): ?>
                        <tr>
                            <td data-label="হাসপাতাল"><?= htmlspecialchars($req['hospital_name']) ?></td>
                            <td data-label="শাখা"><?= htmlspecialchars($req['branch_name']) ?></td>
                            <td data-label="তারিখ"><?= date("d M, Y", strtotime($req['created_at'])) ?></td>
                            <td data-label="অ্যাকশন">
                                <a href="branch_requests.php?branch_id=<?= $req['id'] ?>&action=approve" class="btn-action btn-complete" onclick="return confirm('Approve?')">Approve</a>
                                <a href="branch_requests.php?branch_id=<?= $req['id'] ?>&action=reject" class="btn-action btn-delete" onclick="return confirm('Reject?')">Reject</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="4">নতুন কোনো শাখার আবেদন পেন্ডিং নেই।</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Section 2: All Other Branches -->
        <div class="table-container" style="margin-top: 40px;">
            <h3>সকল শাখার তালিকা ও ইতিহাস</h3>
            <table class="data-table">
                <thead><tr><th>হাসপাতাল</th><th>শাখা</th><th>অ্যাপ্রুভালের তারিখ</th><th>স্ট্যাটাস</th><th>অ্যাকশন</th></tr></thead>
                <tbody>
                    <?php if($all_branches && $all_branches->num_rows > 0): ?>
                        <?php while($branch = $all_branches->fetch_assoc()): ?>
                        <tr>
                            <td data-label="হাসপাতাল"><?= htmlspecialchars($branch['hospital_name']) ?></td>
                            <td data-label="শাখা"><?= htmlspecialchars($branch['branch_name']) ?></td>
                            <td data-label="তারিখ"><?= date("d M, Y", strtotime($branch['updated_at'])) ?></td>
                            <td data-label="স্ট্যাটাস"><span class="status-badge status-<?= strtolower($branch['status']) ?>"><?= $branch['status'] ?></span></td>
                            <td data-label="অ্যাকশন">
                                <?php if($branch['status'] === 'Active'): ?>
                                    <a href="branch_requests.php?branch_id=<?= $branch['id'] ?>&action=deactivate" class="btn-action btn-deactivate" onclick="return confirm('Deactivate?')">Deactivate</a>
                                <?php else: ?>
                                    <a href="branch_requests.php?branch_id=<?= $branch['id'] ?>&action=activate" class="btn-action btn-activate" onclick="return confirm('Activate?')">Activate</a>
                                
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5">কোনো শাখার ইতিহাস পাওয়া যায়নি।</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
