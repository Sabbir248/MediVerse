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
if (isset($_GET['action']) && isset($_GET['branch_id'])) {
    $branch_id = (int)$_GET['branch_id'];
    $action = $_GET['action'];
    $allowed_actions = ['approve'=>'Active', 'reject'=>'Rejected', 'suspend'=>'Suspended', 'activate'=>'Active'];
    
    if (array_key_exists($action, $allowed_actions)) {
        $status = $allowed_actions[$action];
        $conn->begin_transaction();
        try {
            $stmt_update = $conn->prepare("UPDATE hospital_branches SET status = ? WHERE id = ?");
            $stmt_update->bind_param("si", $status, $branch_id);
            $stmt_update->execute();
            
            $stmt_admin = $conn->prepare("SELECT user_id FROM branch_admins WHERE branch_id = ? LIMIT 1");
            $stmt_admin->bind_param("i", $branch_id);
            $stmt_admin->execute();
            $branch_admin = $stmt_admin->get_result()->fetch_assoc();
            
            if($branch_admin && $branch_admin['user_id']) {
                $message = "আপনার হাসপাতাল শাখার স্ট্যাটাস '{$status}'-এ পরিবর্তন করা হয়েছে।";
                $stmt_notify = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                $stmt_notify->bind_param("is", $branch_admin['user_id'], $message);
                $stmt_notify->execute();
            }
            $conn->commit();
            $success = "শাখার স্ট্যাটাস সফলভাবে আপডেট করা হয়েছে।";
        } catch (Exception $e) { 
            $conn->rollback(); 
            $error = "একটি ত্রুটি ঘটেছে: " . $e->getMessage(); 
        }
        // Determine redirect tab based on new status
        $redirect_tab = 'pending';
        if ($status === 'Active') $redirect_tab = 'active';
        elseif ($status === 'Suspended') $redirect_tab = 'suspended';

        header("Location: branch_requests.php?tab=$redirect_tab&success=" . urlencode($success ?? '') . "&error=" . urlencode($error ?? '')); 
        exit();
    }
}

include_once('includes/header.php');

// Fetch branches based on tab selection
$tab = $_GET['tab'] ?? 'pending';
if ($tab === 'active') {
    $sql = "SELECT hb.id, hb.branch_name, hb.address, hb.hotline, hb.status, hb.created_at,
            h.name as hospital_name
            FROM hospital_branches hb 
            LEFT JOIN hospitals h ON hb.hospital_id = h.id
            WHERE hb.status = 'Active' AND hb.deleted_at IS NULL
            ORDER BY hb.created_at DESC";
} elseif ($tab === 'suspended') {
    $sql = "SELECT hb.id, hb.branch_name, hb.address, hb.hotline, hb.status, hb.created_at,
            h.name as hospital_name
            FROM hospital_branches hb 
            LEFT JOIN hospitals h ON hb.hospital_id = h.id
            WHERE hb.status = 'Suspended' AND hb.deleted_at IS NULL
            ORDER BY hb.branch_name ASC";
} else {
    $sql = "SELECT hb.id, hb.branch_name, hb.address, hb.hotline, hb.status, hb.created_at,
            h.name as hospital_name
            FROM hospital_branches hb 
            LEFT JOIN hospitals h ON hb.hospital_id = h.id
            WHERE hb.status IN ('Pending', 'Rejected') AND hb.deleted_at IS NULL
            ORDER BY FIELD(hb.status, 'Pending', 'Rejected'), h.name ASC";
}
$branches_stmt = $conn->prepare($sql);
$branches_stmt->execute();
$branches_list = $branches_stmt->get_result();

// Get stats
$stat_sql = "SELECT 
    SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'Active' THEN 1 ELSE 0 END) as active,
    SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected,
    SUM(CASE WHEN status = 'Suspended' THEN 1 ELSE 0 END) as suspended
    FROM hospital_branches WHERE deleted_at IS NULL";
$stats = $conn->query($stat_sql)->fetch_assoc();
?>

<style>
.branch-stat-cards {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
    margin-bottom: 25px;
}
.branch-stat-card {
    color: white;
    padding: 20px;
    border-radius: 10px;
    text-align: center;
}
.branch-stat-card .number {
    font-size: 28px;
    font-weight: bold;
}
.branch-stat-card.pending { background: linear-gradient(135deg, #f39c12, #e67e22); }
.branch-stat-card.active { background: linear-gradient(135deg, #27ae60, #2ecc71); }
.branch-stat-card.rejected { background: linear-gradient(135deg, #e74c3c, #c0392b); }
.branch-stat-card.suspended { background: linear-gradient(135deg, #95a5a6, #7f8c8d); }

.branch-tabs {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
}
.branch-tabs a {
    padding: 10px 20px;
    background: #ecf0f1;
    color: #333;
    text-decoration: none;
    border-radius: 5px;
    font-weight: 500;
}
.branch-tabs a.active {
    background: #667eea;
    color: white;
}

.branch-status {
    padding: 4px 10px;
    border-radius: 5px;
    font-size: 12px;
    display: inline-block;
    color: white;
}
.branch-status.pending { background: #f39c12; }
.branch-status.active { background: #27ae60; }
.branch-status.rejected { background: #e74c3c; }
.branch-status.suspended { background: #95a5a6; }

.branch-btn {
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
.branch-btn.approve { background: #27ae60; }
.branch-btn.reject { background: #e74c3c; }
.branch-btn.suspend { background: #95a5a6; }
.branch-btn.activate { background: #3498db; }
.branch-btn:hover { opacity: 0.85; }

.verification-info {
    font-size: 12px;
    color: #666;
    margin-top: 5px;
}
.verification-info .date {
    color: #1a73e8;
    font-weight: 500;
}

/* Modal for reason input */
.modal-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    z-index: 1000;
    justify-content: center;
    align-items: center;
}
.modal-content {
    background: white;
    padding: 30px;
    border-radius: 15px;
    max-width: 450px;
    width: 90%;
    box-shadow: 0 10px 40px rgba(0,0,0,0.2);
}
.modal-content h3 {
    margin: 0 0 20px 0;
    color: #333;
}
.modal-content textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 8px;
    min-height: 100px;
    font-size: 14px;
    margin-bottom: 15px;
}
.modal-buttons {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
}
.modal-btn {
    padding: 10px 20px;
    border-radius: 8px;
    border: none;
    cursor: pointer;
    font-size: 14px;
}
.modal-btn.cancel {
    background: #ecf0f1;
    color: #333;
}
.modal-btn.confirm {
    background: #e74c3c;
    color: white;
}
.modal-btn.confirm.suspend-btn {
    background: #95a5a6;
}

@media (max-width: 1024px) {
    .branch-stat-cards { grid-template-columns: repeat(2, 1fr); }
}

@media (max-width: 768px) {
    .branch-stat-cards { grid-template-columns: repeat(2, 1fr); gap: 10px; }
    .branch-stat-card { padding: 15px; }
    .branch-stat-card .number { font-size: 22px; }
    .branch-tabs { flex-wrap: wrap; }
    .branch-tabs a { flex: 1; text-align: center; min-width: 100px; font-size: 13px; padding: 8px 12px; }
}

@media (max-width: 576px) {
    .branch-stat-cards { grid-template-columns: 1fr !important; }
    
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
    .branch-btn { padding: 10px 16px !important; font-size: 13px !important; margin: 3px !important; display: inline-block !important; }
    .branch-tabs a { padding: 12px 15px !important; font-size: 13px !important; }
}
</style>

<!-- Modal for Reject/Suspend with reason -->
<div class="modal-overlay" id="reasonModal">
    <div class="modal-content">
        <h3 id="modalTitle">কারণ উল্লেখ করুন</h3>
        <textarea id="reasonText" placeholder="কেন এই অ্যাকশন নেওয়া হচ্ছে..."></textarea>
        <div class="modal-buttons">
            <button class="modal-btn cancel" onclick="closeModal()">বাতিল</button>
            <button class="modal-btn confirm" id="confirmBtn" onclick="confirmAction()">নিশ্চিত করুন</button>
        </div>
    </div>
</div>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>🏥 শাখা অনুমোদন ও ম্যানেজমেন্ট</h1>
        <p>হাসপাতাল শাখার আবেদন পর্যালোচনা, অনুমোদন, সাসপেন্ড করুন এবং পুনরায় সক্রিয় করুন।</p>
        
        <?php if(!empty($_GET['success'])): ?><p class="success-msg"><?= htmlspecialchars(urldecode($_GET['success'])) ?></p><?php endif; ?>
        <?php if(!empty($_GET['error'])): ?><p class="error-msg"><?= htmlspecialchars(urldecode($_GET['error'])) ?></p><?php endif; ?>

        <!-- Stats Cards -->
        <div class="branch-stat-cards">
            <div class="branch-stat-card pending">
                <div class="number"><?= $stats['pending'] ?? 0 ?></div>
                <div>পেন্ডিং আবেদন</div>
            </div>
            <div class="branch-stat-card active">
                <div class="number"><?= $stats['active'] ?? 0 ?></div>
                <div>অ্যাক্টিভ</div>
            </div>
            <div class="branch-stat-card suspended">
                <div class="number"><?= $stats['suspended'] ?? 0 ?></div>
                <div>সাসপেন্ডেড</div>
            </div>
            <div class="branch-stat-card rejected">
                <div class="number"><?= $stats['rejected'] ?? 0 ?></div>
                <div>রিজেক্টেড</div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="branch-tabs">
            <a href="branch_requests.php?tab=pending" class="<?= $tab === 'pending' ? 'active' : '' ?>">📋 আবেদন (<?= $stats['pending'] ?? 0 ?>)</a>
            <a href="branch_requests.php?tab=active" class="<?= $tab === 'active' ? 'active' : '' ?>">✅ অ্যাক্টিভ (<?= $stats['active'] ?? 0 ?>)</a>
            <a href="branch_requests.php?tab=suspended" class="<?= $tab === 'suspended' ? 'active' : '' ?>">⏸️ সাসপেন্ডেড (<?= $stats['suspended'] ?? 0 ?>)</a>
        </div>

        <!-- Table -->
        <div class="table-container">
            <h3>
                <?php 
                if ($tab === 'active') echo 'সকল অ্যাক্টিভ শাখা';
                elseif ($tab === 'suspended') echo 'সাসপেন্ডেড শাখার তালিকা';
                else echo 'নতুন আবেদন ও রিজেক্টেড';
                ?>
            </h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>শাখার তথ্য</th>
                        <th>হাসপাতাল</th>
                        <th>স্ট্যাটাস</th>
                        <th>অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($branches_list && $branches_list->num_rows > 0): ?>
                        <?php while($branch = $branches_list->fetch_assoc()): ?>
                        <tr>
                            <td data-label="শাখার তথ্য">
                                <strong><?= htmlspecialchars($branch['branch_name'] ?? 'N/A') ?></strong><br>
                                <small>📍 <?= htmlspecialchars($branch['address'] ?? 'N/A') ?></small><br>
                                <small>📞 <?= htmlspecialchars($branch['hotline'] ?? 'N/A') ?></small>
                            </td>
                            <td data-label="হাসপাতাল">
                                <span style="background:#e8f5e9;color:#2e7d32;padding:3px 8px;border-radius:12px;font-size:12px;">
                                    <?= htmlspecialchars($branch['hospital_name'] ?? 'N/A') ?>
                                </span>
                            </td>
                            <td data-label="স্ট্যাটাস">
                                <?php 
                                $status_labels = ['Pending' => 'পেন্ডিং', 'Active' => 'অ্যাক্টিভ', 'Rejected' => 'রিজেক্টেড', 'Suspended' => 'সাসপেন্ডেড'];
                                $status_class = strtolower($branch['status']);
                                ?>
                                <span class="branch-status <?= $status_class ?>">
                                    <?= $status_labels[$branch['status']] ?? $branch['status'] ?>
                                </span>
                                
                                <?php if($branch['created_at']): ?>
                                <div class="verification-info">
                                    <small>আবেদন: <?= date("d M, Y", strtotime($branch['created_at'])) ?></small>
                                </div>
                                <?php endif; ?>
                            </td>
                            <td data-label="অ্যাকশন">
                                <?php if($branch['status'] === 'Pending'): ?>
                                    <a href="branch_requests.php?branch_id=<?= $branch['id'] ?>&action=approve" class="branch-btn approve" onclick="return confirm('শাখাটি অনুমোদন করতে চান?')">✓ Approve</a>
                                    <button class="branch-btn reject" onclick="openModal(<?= $branch['id'] ?>, 'reject', 'রিজেক্ট করার কারণ')">✗ Reject</button>
                                <?php elseif($branch['status'] === 'Active'): ?>
                                    <button class="branch-btn suspend" onclick="openModal(<?= $branch['id'] ?>, 'suspend', 'সাসপেন্ড করার কারণ')">⏸️ Suspend</button>
                                <?php elseif($branch['status'] === 'Suspended'): ?>
                                    <a href="branch_requests.php?branch_id=<?= $branch['id'] ?>&action=activate" class="branch-btn activate" onclick="return confirm('শাখাটি পুনরায় সক্রিয় করতে চান?')">🔄 Activate</a>
                                <?php elseif($branch['status'] === 'Rejected'): ?>
                                    <a href="branch_requests.php?branch_id=<?= $branch['id'] ?>&action=approve" class="branch-btn approve" onclick="return confirm('শাখাটি অনুমোদন করতে চান?')">✓ Approve</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align:center;padding:30px;">এই সেকশনে কোনো শাখার তথ্য নেই।</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<script>
let currentBranchId = null;
let currentAction = null;

function openModal(branchId, action, title) {
    currentBranchId = branchId;
    currentAction = action;
    document.getElementById('modalTitle').textContent = title;
    document.getElementById('reasonText').value = '';
    document.getElementById('reasonModal').style.display = 'flex';
    
    const confirmBtn = document.getElementById('confirmBtn');
    if (action === 'suspend') {
        confirmBtn.className = 'modal-btn confirm suspend-btn';
        confirmBtn.textContent = 'সাসপেন্ড করুন';
    } else {
        confirmBtn.className = 'modal-btn confirm';
        confirmBtn.textContent = 'রিজেক্ট করুন';
    }
}

function closeModal() {
    document.getElementById('reasonModal').style.display = 'none';
    currentBranchId = null;
    currentAction = null;
}

function confirmAction() {
    const reason = document.getElementById('reasonText').value.trim();
    if (!reason) {
        alert('অনুগ্রহ করে কারণ উল্লেখ করুন।');
        return;
    }
    
    const url = `branch_requests.php?branch_id=${currentBranchId}&action=${currentAction}&reason=${encodeURIComponent(reason)}`;
    window.location.href = url;
}

// Close modal when clicking outside
document.getElementById('reasonModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});
</script>

<?php include_once('includes/footer.php'); ?>
