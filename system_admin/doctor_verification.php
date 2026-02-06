<?php 
include_once('../includes/db_config.php');


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_user_role']) || $_SESSION['admin_user_role'] !== 'SystemAdmin') { 
    header("Location: index.php");
    exit("Permission Denied."); 
}
$admin_id = $_SESSION['admin_user_id'];

// Handle Actions BEFORE including header
if (isset($_GET['action']) && isset($_GET['doctor_id'])) {
    $doctor_id = (int)$_GET['doctor_id'];
    $action = $_GET['action'];
    $allowed_actions = ['approve'=>'Verified', 'reject'=>'Rejected', 'suspend'=>'Inactive', 'activate'=>'Verified'];
    
    if (array_key_exists($action, $allowed_actions)) {
        $status = $allowed_actions[$action];
        $conn->begin_transaction();
        try {
            $stmt_update = $conn->prepare("UPDATE doctors SET is_verified = ? WHERE id = ?");
            $stmt_update->bind_param("si", $status, $doctor_id);
            $stmt_update->execute();
            
            $stmt_user_id = $conn->prepare("SELECT user_id FROM doctors WHERE id = ?");
            $stmt_user_id->bind_param("i", $doctor_id);
            $stmt_user_id->execute();
            $doc_user = $stmt_user_id->get_result()->fetch_assoc();
            
            if($doc_user) {
                $message = "আপনার ডাক্তার প্রোফাইলের স্ট্যাটাস '{$status}'-এ পরিবর্তন করা হয়েছে।";
                $stmt_notify = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                $stmt_notify->bind_param("is", $doc_user['user_id'], $message);
                $stmt_notify->execute();
            }
            $conn->commit();
            $success = "ডাক্তারের স্ট্যাটাস সফলভাবে আপডেট করা হয়েছে।";
        } catch (Exception $e) { 
            $conn->rollback(); 
            $error = "একটি ত্রুটি ঘটেছে: " . $e->getMessage(); 
        }
        header("Location: doctor_verification.php?success=" . urlencode($success ?? '') . "&error=" . urlencode($error ?? '')); 
        exit();
    }
}

include_once('includes/header.php');

// Fetch doctors based on tab selection
$tab = $_GET['tab'] ?? 'pending';
if ($tab === 'verified') {
    $sql = "SELECT d.id, d.user_id, u.full_name, u.phone, u.email, d.qualifications, d.is_verified as status,
            s.name_bn as specialization
            FROM doctors d 
            LEFT JOIN users u ON d.user_id = u.id 
            LEFT JOIN specializations s ON d.specialization_id = s.id
            WHERE d.is_verified = 'Verified' AND d.deleted_at IS NULL
            ORDER BY u.full_name ASC";
} elseif ($tab === 'inactive') {
    $sql = "SELECT d.id, d.user_id, u.full_name, u.phone, u.email, d.qualifications, d.is_verified as status,
            s.name_bn as specialization
            FROM doctors d 
            LEFT JOIN users u ON d.user_id = u.id 
            LEFT JOIN specializations s ON d.specialization_id = s.id
            WHERE d.is_verified = 'Inactive' AND d.deleted_at IS NULL
            ORDER BY u.full_name ASC";
} else {
    $sql = "SELECT d.id, d.user_id, u.full_name, u.phone, u.email, d.qualifications, d.is_verified as status,
            s.name_bn as specialization
            FROM doctors d 
            LEFT JOIN users u ON d.user_id = u.id 
            LEFT JOIN specializations s ON d.specialization_id = s.id
            WHERE d.is_verified IN ('Pending', 'Rejected') AND d.deleted_at IS NULL
            ORDER BY FIELD(d.is_verified, 'Pending', 'Rejected'), u.full_name ASC";
}
$doctors_stmt = $conn->prepare($sql);
$doctors_stmt->execute();
$doctors_list = $doctors_stmt->get_result();

// Get stats
$stat_sql = "SELECT 
    SUM(CASE WHEN is_verified = 'Pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN is_verified = 'Verified' THEN 1 ELSE 0 END) as verified,
    SUM(CASE WHEN is_verified = 'Rejected' THEN 1 ELSE 0 END) as rejected,
    SUM(CASE WHEN is_verified = 'Inactive' THEN 1 ELSE 0 END) as inactive
    FROM doctors WHERE deleted_at IS NULL";
$stats = $conn->query($stat_sql)->fetch_assoc();
?>

<style>
.doc-stat-cards {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
    margin-bottom: 25px;
}
.doc-stat-card {
    color: white;
    padding: 20px;
    border-radius: 10px;
    text-align: center;
}
.doc-stat-card .number {
    font-size: 28px;
    font-weight: bold;
}
.doc-stat-card.pending { background: linear-gradient(135deg, #f39c12, #e67e22); }
.doc-stat-card.verified { background: linear-gradient(135deg, #27ae60, #2ecc71); }
.doc-stat-card.rejected { background: linear-gradient(135deg, #e74c3c, #c0392b); }
.doc-stat-card.inactive { background: linear-gradient(135deg, #95a5a6, #7f8c8d); }

.doc-tabs {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
}
.doc-tabs a {
    padding: 10px 20px;
    background: #ecf0f1;
    color: #333;
    text-decoration: none;
    border-radius: 5px;
    font-weight: 500;
}
.doc-tabs a.active {
    background: #667eea;
    color: white;
}

.doc-status {
    padding: 4px 10px;
    border-radius: 5px;
    font-size: 12px;
    display: inline-block;
    color: white;
}
.doc-status.pending { background: #f39c12; }
.doc-status.verified { background: #27ae60; }
.doc-status.rejected { background: #e74c3c; }
.doc-status.inactive { background: #95a5a6; }

.doc-btn {
    display: inline-block;
    padding: 6px 14px;
    border-radius: 5px;
    text-decoration: none;
    font-size: 12px;
    margin: 2px;
    color: white;
    cursor: pointer;
    border: none;
}
.doc-btn.approve { background: #27ae60; }
.doc-btn.reject { background: #e74c3c; }
.doc-btn.suspend { background: #95a5a6; }
.doc-btn.activate { background: #3498db; }
.doc-btn:hover { opacity: 0.85; }

.doc-link {
    color: #3498db;
    text-decoration: none;
    font-size: 13px;
    display: block;
    margin: 3px 0;
}
.doc-link:hover { text-decoration: underline; }

@media (max-width: 1024px) {
    .doc-stat-cards { grid-template-columns: repeat(2, 1fr); }
}

@media (max-width: 768px) {
    .doc-stat-cards { grid-template-columns: repeat(2, 1fr); gap: 10px; }
    .doc-stat-card { padding: 15px; }
    .doc-stat-card .number { font-size: 22px; }
    .doc-tabs { flex-wrap: wrap; }
    .doc-tabs a { flex: 1; text-align: center; min-width: 100px; font-size: 13px; padding: 8px 12px; }
}

@media (max-width: 576px) {
    .doc-stat-cards { grid-template-columns: 1fr !important; }
    
    .table-container { overflow-x: visible !important; padding: 15px !important; }
    .data-table { display: block !important; min-width: unset !important; border: none !important; }
    .data-table thead { display: none !important; }
    .data-table tbody { display: block !important; width: 100% !important; }
    .data-table tr {
        display: block !important;
        margin-bottom: 15px !important;
        border: 1px solid #ddd !important;
        border-radius: 10px !important;
        padding: 15px !important;
        background: #fff !important;
        box-shadow: 0 2px 5px rgba(0,0,0,0.08) !important;
        width: 100% !important;
    }
    .data-table td {
        display: block !important;
        padding: 12px 10px !important;
        border: none !important;
        border-bottom: 1px solid #f0f0f0 !important;
        text-align: left !important;
        color: #333 !important;
        font-size: 14px !important;
        width: 100% !important;
        box-sizing: border-box !important;
    }
    .data-table td:last-child { border-bottom: none !important; }
    .data-table td::before {
        content: attr(data-label) !important;
        font-weight: 700 !important;
        color: #1a73e8 !important;
        display: block !important;
        margin-bottom: 8px !important;
        font-size: 12px !important;
        text-transform: uppercase !important;
    }
    .data-table td strong, .data-table td small, .data-table td span { 
        display: inline !important; 
        color: #333 !important;
    }
    .doc-btn { padding: 10px 16px !important; font-size: 13px !important; margin: 3px !important; display: inline-block !important; }
}
</style>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>👨‍⚕️ ডাক্তার ভেরিফিকেশন ও ম্যানেজমেন্ট</h1>
        <p>ডাক্তারদের আবেদন পর্যালোচনা, ভেরিফাই, নিষ্ক্রিয় করুন এবং পুনরায় সক্রিয় করুন।</p>
        
        <?php if(!empty($_GET['success'])): ?><p class="success-msg"><?= htmlspecialchars(urldecode($_GET['success'])) ?></p><?php endif; ?>
        <?php if(!empty($_GET['error'])): ?><p class="error-msg"><?= htmlspecialchars(urldecode($_GET['error'])) ?></p><?php endif; ?>

        <!-- Stats Cards -->
        <div class="doc-stat-cards">
            <div class="doc-stat-card pending">
                <div class="number"><?= $stats['pending'] ?? 0 ?></div>
                <div>পেন্ডিং আবেদন</div>
            </div>
            <div class="doc-stat-card verified">
                <div class="number"><?= $stats['verified'] ?? 0 ?></div>
                <div>ভেরিফাইড ও সক্রিয়</div>
            </div>
            <div class="doc-stat-card inactive">
                <div class="number"><?= $stats['inactive'] ?? 0 ?></div>
                <div>নিষ্ক্রিয়</div>
            </div>
            <div class="doc-stat-card rejected">
                <div class="number"><?= $stats['rejected'] ?? 0 ?></div>
                <div>রিজেক্টেড</div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="doc-tabs">
            <a href="doctor_verification.php?tab=pending" class="<?= $tab === 'pending' ? 'active' : '' ?>">📋 আবেদন (<?= $stats['pending'] ?? 0 ?>)</a>
            <a href="doctor_verification.php?tab=verified" class="<?= $tab === 'verified' ? 'active' : '' ?>">✅ ভেরিফাইড (<?= $stats['verified'] ?? 0 ?>)</a>
            <a href="doctor_verification.php?tab=inactive" class="<?= $tab === 'inactive' ? 'active' : '' ?>">⏸️ নিষ্ক্রিয় (<?= $stats['inactive'] ?? 0 ?>)</a>
        </div>

        <!-- Table -->
        <div class="table-container">
            <h3>
                <?php 
                if ($tab === 'verified') echo 'সকল ভেরিফাইড ও সক্রিয় ডাক্তার';
                elseif ($tab === 'inactive') echo 'নিষ্ক্রিয় ডাক্তারের তালিকা';
                else echo 'নতুন আবেদন ও রিজেক্টেড';
                ?>
            </h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ডাক্তার তথ্য</th>
                        <th>বিশেষত্ব</th>
                        <th>যোগ্যতা</th>
                        <th>স্ট্যাটাস</th>
                        <th>অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($doctors_list && $doctors_list->num_rows > 0): ?>
                        <?php while($doc = $doctors_list->fetch_assoc()): ?>
                        <tr>
                            <td data-label="ডাক্তার তথ্য">
                                <strong><?= htmlspecialchars($doc['full_name'] ?? 'N/A') ?></strong><br>
                                <small>📞 <?= htmlspecialchars($doc['phone'] ?? 'N/A') ?></small><br>
                                <small>📧 <?= htmlspecialchars($doc['email'] ?? 'N/A') ?></small>
                            </td>
                            <td data-label="বিশেষত্ব">
                                <span style="background:#e8f5e9;color:#2e7d32;padding:3px 8px;border-radius:12px;font-size:12px;">
                                    <?= htmlspecialchars($doc['specialization'] ?? 'N/A') ?>
                                </span>
                            </td>
                            <td data-label="যোগ্যতা">
                                <?= htmlspecialchars($doc['qualifications'] ?? 'N/A') ?>
                            </td>
                            <td data-label="স্ট্যাটাস">
                                <?php 
                                $status_labels = ['Pending' => 'পেন্ডিং', 'Verified' => 'ভেরিফাইড', 'Rejected' => 'রিজেক্টেড', 'Inactive' => 'নিষ্ক্রিয়'];
                                $status_class = strtolower($doc['status']);
                                ?>
                                <span class="doc-status <?= $status_class ?>">
                                    <?= $status_labels[$doc['status']] ?? $doc['status'] ?>
                                </span>
                            </td>
                            <td data-label="অ্যাকশন">
                                <?php if($doc['status'] === 'Pending'): ?>
                                    <a href="doctor_verification.php?doctor_id=<?= $doc['id'] ?>&action=approve" class="doc-btn approve" onclick="return confirm('ডাক্তারকে ভেরিফাই করতে চান?')">✓ Approve</a>
                                    <a href="doctor_verification.php?doctor_id=<?= $doc['id'] ?>&action=reject" class="doc-btn reject" onclick="return confirm('ডাক্তারকে রিজেক্ট করতে চান?')">✗ Reject</a>
                                <?php elseif($doc['status'] === 'Verified'): ?>
                                    <a href="doctor_verification.php?doctor_id=<?= $doc['id'] ?>&action=suspend" class="doc-btn suspend" onclick="return confirm('ডাক্তারকে নিষ্ক্রিয় করতে চান?')">⏸️ Inactive</a>
                                <?php elseif($doc['status'] === 'Inactive'): ?>
                                    <a href="doctor_verification.php?doctor_id=<?= $doc['id'] ?>&action=activate" class="doc-btn activate" onclick="return confirm('ডাক্তারকে পুনরায় সক্রিয় করতে চান?')">🔄 Activate</a>
                                <?php elseif($doc['status'] === 'Rejected'): ?>
                                    <a href="doctor_verification.php?doctor_id=<?= $doc['id'] ?>&action=approve" class="doc-btn approve" onclick="return confirm('ডাক্তারকে ভেরিফাই করতে চান?')">✓ Approve</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align:center;padding:30px;">এই সেকশনে কোনো ডাক্তারের তথ্য নেই।</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php include_once('includes/footer.php'); ?>
