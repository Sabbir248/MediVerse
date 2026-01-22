<?php 
include_once('../includes/db_config.php');
include_once('includes/header.php');

if ($_SESSION['admin_user_role'] !== 'SystemAdmin') { exit("Permission Denied."); }
$admin_id = $_SESSION['admin_user_id'];
$success = ''; $error = '';

// Handle All Actions
if (isset($_GET['action']) && isset($_GET['doctor_id'])) {
    $doctor_id = (int)$_GET['doctor_id'];
    $action = $_GET['action'];
    $allowed_actions = ['approve'=>'Verified', 'reject'=>'Rejected', 'deactivate'=>'Inactive', 'activate'=>'Verified'];
    
    if (array_key_exists($action, $allowed_actions)) {
        $status = $allowed_actions[$action];
        $conn->begin_transaction();
        try {
            $stmt_update = $conn->prepare("UPDATE doctors SET is_verified = ? WHERE id = ?");
            $stmt_update->bind_param("si", $status, $doctor_id);
            $stmt_update->execute();
            
            $stmt_history = $conn->prepare("INSERT INTO doctor_verification_history (doctor_id, status, changed_by_admin_id) VALUES (?, ?, ?)");
            $stmt_history->bind_param("isi", $doctor_id, $status, $admin_id);
            $stmt_history->execute();

            $doc_user_id_q = $conn->query("SELECT user_id FROM doctors WHERE id = $doctor_id");
            if($doc_user_id_q && $doc_user_id_q->num_rows > 0) {
                $doc_user_id = $doc_user_id_q->fetch_assoc()['user_id'];
                $message = "আপনার MediVerse ডাক্তার প্রোফাইলের স্ট্যাটাস '{$status}'-এ পরিবর্তন করা হয়েছে।";
                $stmt_notify = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                $stmt_notify->bind_param("is", $doc_user_id, $message);
                $stmt_notify->execute();
            }
            $conn->commit();
            $success = "ডাক্তারের স্ট্যাটাস সফলভাবে '{$status}'-এ পরিবর্তন করা হয়েছে।";
        } catch (Exception $e) { $conn->rollback(); $error = "একটি ত্রুটি ঘটেছে: " . $e->getMessage(); }
        header("Location: doctor_verification.php?success=" . urlencode($success) . "&error=" . urlencode($error)); 
        exit();
    }
}

// Fetch doctors based on tab selection
$tab = $_GET['tab'] ?? 'pending';
if ($tab === 'verified') {
    $sql = "SELECT d.id, u.id as user_id, u.full_name, s.name_bn, d.is_verified FROM doctors d JOIN users u ON d.user_id = u.id JOIN specializations s ON d.specialization_id = s.id WHERE d.is_verified = 'Verified' ORDER BY u.full_name ASC";
} else {
    $sql = "SELECT d.id, u.id as user_id, u.full_name, s.name_bn, d.is_verified FROM doctors d JOIN users u ON d.user_id = u.id JOIN specializations s ON d.specialization_id = s.id WHERE d.is_verified IN ('Pending', 'Rejected', 'Inactive') ORDER BY FIELD(d.is_verified, 'Pending', 'Rejected', 'Inactive'), u.full_name ASC";
}
$doctors_list = $conn->query($sql);

// Fetch verification history
$history = $conn->query("SELECT h.*, u.full_name as doctor_name FROM doctor_verification_history h JOIN doctors d ON h.doctor_id = d.id JOIN users u ON d.user_id = u.id ORDER BY h.created_at DESC LIMIT 15");
?>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>ডাক্তার ম্যানেজমেন্ট</h1>
        <p>ডাক্তারদের আবেদন পর্যালোচনা, ভেরিফাই এবং তাদের অ্যাকাউন্ট সক্রিয়/নিষ্ক্রিয় করুন।</p>
        <?php if(!empty($_GET['success'])): ?><p class="success-msg"><?= htmlspecialchars(urldecode($_GET['success'])) ?></p><?php endif; ?>
        <?php if(!empty($_GET['error'])): ?><p class="error-msg"><?= htmlspecialchars(urldecode($_GET['error'])) ?></p><?php endif; ?>

        <div class="tab-nav">
            <a href="doctor_verification.php?tab=pending" class="<?= $tab !== 'verified' ? 'active' : '' ?>">আবেদন ও নিষ্ক্রিয়</a>
            <a href="doctor_verification.php?tab=verified" class="<?= $tab === 'verified' ? 'active' : '' ?>">ভেরিফাইড ডাক্তার</a>
        </div>

        <div class="table-container">
             <h3><?= $tab === 'verified' ? 'সকল ভেরিফাইড ডাক্তার' : 'আবেদন এবং নিষ্ক্রিয় ডাক্তারের তালিকা' ?></h3>
             <table class="data-table">
                <thead><tr><th>নাম (বিশেষত্ব)</th><th>ডকুমেন্টস</th><th>স্ট্যাটাস</th><th>অ্যাকশন</th></tr></thead>
                <tbody>
                    <?php if($doctors_list && $doctors_list->num_rows > 0): ?>
                        <?php while($doc = $doctors_list->fetch_assoc()): ?>
                        <tr>
                            <td data-label="নাম"><strong><?= htmlspecialchars($doc['full_name']) ?></strong><small><?= htmlspecialchars($doc['name_bn']) ?></small></td>
                            <td data-label="ডকুমেন্টস">
                                <div class="document-list">
                                <?php 
                                $docs_q = $conn->query("SELECT file_path, document_name FROM doctor_documents WHERE doctor_user_id = " . $doc['user_id']);
                                while($file = $docs_q->fetch_assoc()) {
                                    echo "<a href='../{$file['file_path']}' target='_blank' class='document-link'>📄 " . htmlspecialchars($file['document_name']) . "</a>";
                                }
                                ?>
                                </div>
                            </td>
                            <td data-label="স্ট্যাটাস"><span class="status-badge status-<?= strtolower($doc['is_verified']) ?>"><?= $doc['is_verified'] ?></span></td>
                            <td data-label="অ্যাকশন">
                                <?php if($doc['is_verified'] === 'Pending'): ?>
                                    <a href="doctor_verification.php?doctor_id=<?= $doc['id'] ?>&action=approve" class="btn-action btn-complete">Approve</a>
                                    <a href="doctor_verification.php?doctor_id=<?= $doc['id'] ?>&action=reject" class="btn-action btn-delete">Reject</a>
                                <?php elseif($doc['is_verified'] === 'Verified'): ?>
                                    <a href="doctor_verification.php?doctor_id=<?= $doc['id'] ?>&action=deactivate" class="btn-action btn-deactivate" onclick="return confirm('Are you sure?')">Deactivate</a>
                                <?php elseif($doc['is_verified'] === 'Inactive' || $doc['is_verified'] === 'Rejected'): ?>
                                    <a href="doctor_verification.php?doctor_id=<?= $doc['id'] ?>&action=activate" class="btn-action btn-activate" onclick="return confirm('Are you sure?')">Activate</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="4">এই সেকশনে কোনো ডাক্তারের তথ্য নেই।</td></tr>
                    <?php endif; ?>
                </tbody>
             </table>
        </div>
        
        <div class="table-container" style="margin-top: 40px;">
            <h3>সাম্প্রতিক ভেরিফিকেশন হিস্ট্রি</h3>
            <table class="data-table">
                <thead><tr><th>ডাক্তারের নাম</th><th>স্ট্যাটাস</th><th>পরিবর্তনের সময়</th></tr></thead>
                <tbody>
                    <?php if($history && $history->num_rows > 0): ?>
                        <?php while($h = $history->fetch_assoc()): ?>
                        <tr>
                            <td data-label="ডাক্তার"><?= htmlspecialchars($h['doctor_name']) ?></td>
                            <td data-label="স্ট্যাটাস"><span class="status-badge status-<?= strtolower($h['status']) ?>"><?= $h['status'] ?></span></td>
                            <td data-label="সময়"><?= date("d M, Y, h:i A", strtotime($h['created_at'])) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="3">কোনো ভেরিফিকেশন হিস্ট্রি নেই।</td></tr>
                    <?php endif; ?>
                </tbody>
             </table>
        </div>
    </section>
</div>
