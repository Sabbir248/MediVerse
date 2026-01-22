<?php 
include_once('../includes/db_config.php');
include_once('includes/header.php');

if ($_SESSION['admin_user_role'] !== 'SystemAdmin') { exit("Permission Denied."); }
$admin_id = $_SESSION['admin_user_id'];
$success = '';
$error = '';

// --- THIS IS THE KEY FIX: Handle GET request for actions ---
if (isset($_GET['action']) && isset($_GET['tech_id'])) {
    $tech_id = (int)$_GET['tech_id'];
    $action = $_GET['action'];
    $status = '';

    if ($action === 'approve') {
        $status = 'Verified';
    } elseif ($action === 'reject') {
        $status = 'Rejected';
    }

    if (!empty($status)) {
        $conn->begin_transaction();
        try {
            $stmt_update = $conn->prepare("UPDATE lab_technicians SET status = ? WHERE id = ?");
            $stmt_update->bind_param("si", $status, $tech_id);
            $stmt_update->execute();
            
            // You can add a history log here if needed, similar to doctors

            $tech_user_id_q = $conn->query("SELECT user_id FROM lab_technicians WHERE id = $tech_id");
            if($tech_user_id_q && $tech_user_id_q->num_rows > 0) {
                $tech_user_id = $tech_user_id_q->fetch_assoc()['user_id'];
                $message = "আপনার MediVerse ল্যাব টেকনিশিয়ান প্রোফাইলের স্ট্যাটাস '{$status}' করা হয়েছে।";
                $stmt_notify = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                $stmt_notify->bind_param("is", $tech_user_id, $message);
                $stmt_notify->execute();
            }

            $conn->commit();
            $success = "টেকনিশিয়ানের স্ট্যাটাস সফলভাবে '{$status}'-এ পরিবর্তন করা হয়েছে।";
        } catch (Exception $e) {
            $conn->rollback();
            $error = "একটি ত্রুটি ঘটেছে: " . $e->getMessage();
        }
    } else {
        $error = "অবৈধ অ্যাকশন।";
    }

    // Redirect to show the message and prevent re-execution on refresh
    header("Location: technician_verification.php?success=" . urlencode($success) . "&error=" . urlencode($error)); 
    exit();
}

// Fetch pending technicians
$technicians = $conn->query("SELECT t.id, u.full_name, t.qualifications, t.status, u.id as user_id FROM lab_technicians t JOIN users u ON t.user_id = u.id WHERE t.status IN ('Pending', 'Rejected')");
?>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>ল্যাব টেকনিশিয়ান ভেরিফিকেশন</h1>
        <p>নতুন টেকনিশিয়ানদের আবেদন এবং তাদের ডকুমেন্টস পর্যালোচনা করুন।</p>
        
        <?php if(!empty($_GET['success'])): ?><p class="success-msg"><?= htmlspecialchars(urldecode($_GET['success'])) ?></p><?php endif; ?>
        <?php if(!empty($_GET['error'])): ?><p class="error-msg"><?= htmlspecialchars(urldecode($_GET['error'])) ?></p><?php endif; ?>

        <div class="table-container">
             <h3>পেন্ডিং ও রিজেক্টেড আবেদনসমূহ</h3>
             <table class="data-table">
                <thead><tr><th>নাম</th><th>ডিগ্রীসমূহ</th><th>ডকুমেন্টস</th><th>স্ট্যাটাস</th><th>অ্যাকশন</th></tr></thead>
                <tbody>
                    <?php if($technicians && $technicians->num_rows > 0): ?>
                        <?php while($tech = $technicians->fetch_assoc()): ?>
                        <tr>
                            <td data-label="নাম"><strong><?= htmlspecialchars($tech['full_name']) ?></strong></td>
                            <td data-label="ডিগ্রী"><?= htmlspecialchars($tech['qualifications']) ?></td>
                            <td data-label="ডকুমেন্টস">
                                <div class="document-list">
                                <?php 
                                $docs_q = $conn->query("SELECT file_path, document_name FROM technician_documents WHERE technician_user_id = " . $tech['user_id']);
                                if ($docs_q) {
                                    while($file = $docs_q->fetch_assoc()) {
                                        echo "<a href='../{$file['file_path']}' target='_blank' class='document-link'>📄 " . htmlspecialchars($file['document_name']) . "</a>";
                                    }
                                }
                                ?>
                                </div>
                            </td>
                            <td data-label="স্ট্যাটাস"><span class="status-badge status-<?= strtolower($tech['status']) ?>"><?= $tech['status'] ?></span></td>
                            <td data-label="অ্যাকশন">
                                <?php if ($tech['status'] === 'Pending'): ?>
                                    <a href="technician_verification.php?tech_id=<?= $tech['id'] ?>&action=approve" class="btn-action btn-complete" onclick="return confirm('Approve?')">Approve</a>
                                    <a href="technician_verification.php?tech_id=<?= $tech['id'] ?>&action=reject" class="btn-action btn-delete" onclick="return confirm('Reject?')">Reject</a>
                                <?php elseif ($tech['status'] === 'Rejected'): ?>
                                    <a href="technician_verification.php?tech_id=<?= $tech['id'] ?>&action=approve" class="btn-action btn-activate" onclick="return confirm('Re-Approve?')">Re-Approve</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5">কোনো নতুন আবেদন পেন্ডিং নেই।</td></tr>
                    <?php endif; ?>
                </tbody>
             </table>
        </div>
    </section>
</div>
