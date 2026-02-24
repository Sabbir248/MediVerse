<?php 
include_once('../includes/db_config.php');


// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_user_role']) || $_SESSION['admin_user_role'] !== 'SystemAdmin') { 
    header("Location: index.php");
    exit("Permission Denied."); 
}
$admin_id = $_SESSION['admin_user_id'];
$success = ''; $error = '';

// Handle All Actions BEFORE including header
if (isset($_GET['action']) && isset($_GET['driver_id'])) {
    $driver_id = (int)$_GET['driver_id'];
    $action = $_GET['action'];
    $allowed_actions = ['approve'=>'Verified', 'reject'=>'Rejected', 'suspend'=>'Suspended', 'activate'=>'Verified'];
    
    if (array_key_exists($action, $allowed_actions)) {
        $status = $allowed_actions[$action];
        $conn->begin_transaction();
        try {
            $stmt_update = $conn->prepare("UPDATE ambulance_drivers SET status = ?, verified_by = ?, verified_at = NOW() WHERE id = ?");
            $stmt_update->bind_param("sii", $status, $admin_id, $driver_id);
            $stmt_update->execute();
            
            $driver_user_stmt = $conn->prepare("SELECT user_id FROM ambulance_drivers WHERE id = ?");
            $driver_user_stmt->bind_param("i", $driver_id);
            $driver_user_stmt->execute();
            $driver_user = $driver_user_stmt->get_result()->fetch_assoc();
            
            if ($driver_user) {
                $message = "আপনার অ্যাম্বুলেন্স ড্রাইভার প্রোফাইলের স্ট্যাটাস '{$status}'-এ পরিবর্তন করা হয়েছে।";
                $stmt_notify = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                $stmt_notify->bind_param("is", $driver_user['user_id'], $message);
                $stmt_notify->execute();
            }
            
            $conn->commit();
            $success = "ড্রাইভারের স্ট্যাটাস সফলভাবে আপডেট করা হয়েছে।";
        } catch (Exception $e) { 
            $conn->rollback(); 
            $error = "একটি ত্রুটি ঘটেছে: " . $e->getMessage(); 
        }
        header("Location: driver_verification.php?success=" . urlencode($success) . "&error=" . urlencode($error)); 
        exit();
    }
}

include_once('includes/header.php');

// Fetch drivers based on tab selection
$tab = $_GET['tab'] ?? 'pending';

if ($tab === 'verified') {
    $sql = "SELECT ad.id, ad.user_id, ad.driving_license_number, ad.ambulance_number, ad.ambulance_type, 
            ad.driver_type, ad.license_document, ad.vehicle_document, ad.status, 
            ad.verified_at, u.full_name, u.phone, u.email 
            FROM ambulance_drivers ad 
            JOIN users u ON ad.user_id = u.id 
            WHERE ad.status = 'Verified' AND ad.deleted_at IS NULL 
            ORDER BY ad.verified_at DESC";
} elseif ($tab === 'suspended') {
    $sql = "SELECT ad.id, ad.user_id, ad.driving_license_number, ad.ambulance_number, ad.ambulance_type, 
            ad.driver_type, ad.license_document, ad.vehicle_document, ad.status, 
            ad.verified_at, u.full_name, u.phone, u.email 
            FROM ambulance_drivers ad 
            JOIN users u ON ad.user_id = u.id 
            WHERE ad.status = 'Suspended' AND ad.deleted_at IS NULL 
            ORDER BY u.full_name ASC";
} else {
    $sql = "SELECT ad.id, ad.user_id, ad.driving_license_number, ad.ambulance_number, ad.ambulance_type, 
            ad.driver_type, ad.license_document, ad.vehicle_document, ad.status, 
            ad.verified_at, u.full_name, u.phone, u.email 
            FROM ambulance_drivers ad 
            JOIN users u ON ad.user_id = u.id 
            WHERE ad.status IN ('Pending', 'Rejected') AND ad.deleted_at IS NULL 
            ORDER BY FIELD(ad.status, 'Pending', 'Rejected'), u.full_name ASC";
}

$drivers_stmt = $conn->prepare($sql);
$drivers_stmt->execute();
$drivers_list = $drivers_stmt->get_result();

// Get stats
$stat_sql = "SELECT 
    SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'Verified' THEN 1 ELSE 0 END) as verified,
    SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected,
    SUM(CASE WHEN status = 'Suspended' THEN 1 ELSE 0 END) as suspended
    FROM ambulance_drivers WHERE deleted_at IS NULL";
$stats = $conn->query($stat_sql)->fetch_assoc();
?>

<style>
/* Stats Cards */
.driver-stat-cards {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
    margin-bottom: 25px;
}
.driver-stat-card {
    color: white;
    padding: 20px;
    border-radius: 10px;
    text-align: center;
}
.driver-stat-card .number {
    font-size: 28px;
    font-weight: bold;
}
.driver-stat-card.pending { background: linear-gradient(135deg, #f39c12, #e67e22); }
.driver-stat-card.verified { background: linear-gradient(135deg, #27ae60, #2ecc71); }
.driver-stat-card.rejected { background: linear-gradient(135deg, #e74c3c, #c0392b); }
.driver-stat-card.suspended { background: linear-gradient(135deg, #95a5a6, #7f8c8d); }

/* Tabs */
.driver-tabs {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
}
.driver-tabs a {
    padding: 10px 20px;
    background: #ecf0f1;
    color: #333;
    text-decoration: none;
    border-radius: 5px;
    font-weight: 500;
}
.driver-tabs a.active {
    background: #667eea;
    color: white;
}

/* Document Links */
.doc-list {
    display: flex;
    flex-direction: column;
    gap: 5px;
}
.doc-link {
    color: #3498db;
    text-decoration: none;
    font-size: 13px;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}
.doc-link:hover {
    text-decoration: underline;
}

/* Status Badges */
.driver-status {
    padding: 4px 10px;
    border-radius: 5px;
    font-size: 12px;
    display: inline-block;
    color: white;
}
.driver-status.pending { background: #f39c12; }
.driver-status.verified { background: #27ae60; }
.driver-status.rejected { background: #e74c3c; }
.driver-status.suspended { background: #95a5a6; }

/* Action Buttons */
.driver-btn {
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
.driver-btn.approve { background: #27ae60; }
.driver-btn.reject { background: #e74c3c; }
.driver-btn.suspend { background: #95a5a6; }
.driver-btn.activate { background: #3498db; }
.driver-btn:hover { opacity: 0.85; }

/* Verification Info */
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

/* Responsive */
@media (max-width: 1024px) {
    .driver-stat-cards { grid-template-columns: repeat(2, 1fr); }
}

@media (max-width: 768px) {
    .driver-stat-cards { grid-template-columns: repeat(2, 1fr); gap: 10px; }
    .driver-stat-card { padding: 15px; }
    .driver-stat-card .number { font-size: 22px; }
    .driver-tabs { flex-wrap: wrap; }
    .driver-tabs a { flex: 1; text-align: center; min-width: 100px; font-size: 13px; padding: 8px 12px; }
}

@media (max-width: 576px) {
    .driver-stat-cards { grid-template-columns: 1fr !important; }
    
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
    .driver-btn { padding: 10px 16px !important; font-size: 13px !important; margin: 3px !important; display: inline-block !important; }
    .driver-tabs a { padding: 12px 15px !important; font-size: 13px !important; }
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
        <h1>🚑 ড্রাইভার ভেরিফিকেশন ও ম্যানেজমেন্ট</h1>
        <p>অ্যাম্বুলেন্স ড্রাইভারদের আবেদন পর্যালোচনা, ভেরিফাই, সাসপেন্ড করুন এবং পুনরায় সক্রিয় করুন।</p>
        
        <?php if(!empty($_GET['success'])): ?><p class="success-msg"><?= htmlspecialchars(urldecode($_GET['success'])) ?></p><?php endif; ?>
        <?php if(!empty($_GET['error'])): ?><p class="error-msg"><?= htmlspecialchars(urldecode($_GET['error'])) ?></p><?php endif; ?>

        <!-- Stats Cards -->
        <div class="driver-stat-cards">
            <div class="driver-stat-card pending">
                <div class="number"><?= $stats['pending'] ?? 0 ?></div>
                <div>পেন্ডিং আবেদন</div>
            </div>
            <div class="driver-stat-card verified">
                <div class="number"><?= $stats['verified'] ?? 0 ?></div>
                <div>ভেরিফাইড ও সক্রিয়</div>
            </div>
            <div class="driver-stat-card suspended">
                <div class="number"><?= $stats['suspended'] ?? 0 ?></div>
                <div>সাসপেন্ডেড</div>
            </div>
            <div class="driver-stat-card rejected">
                <div class="number"><?= $stats['rejected'] ?? 0 ?></div>
                <div>রিজেক্টেড</div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="driver-tabs">
            <a href="driver_verification.php?tab=pending" class="<?= $tab === 'pending' ? 'active' : '' ?>">📋 আবেদন (<?= $stats['pending'] ?? 0 ?>)</a>
            <a href="driver_verification.php?tab=verified" class="<?= $tab === 'verified' ? 'active' : '' ?>">✅ ভেরিফাইড (<?= $stats['verified'] ?? 0 ?>)</a>
            <a href="driver_verification.php?tab=suspended" class="<?= $tab === 'suspended' ? 'active' : '' ?>">⏸️ সাসপেন্ডেড (<?= $stats['suspended'] ?? 0 ?>)</a>
        </div>

        <!-- Table -->
        <div class="table-container">
            <h3>
                <?php 
                if ($tab === 'verified') echo 'সকল ভেরিফাইড ও সক্রিয় ড্রাইভার';
                elseif ($tab === 'suspended') echo 'সাসপেন্ডেড ড্রাইভারের তালিকা';
                else echo 'নতুন আবেদন ও রিজেক্টেড';
                ?>
            </h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ড্রাইভার তথ্য</th>
                        <th>গাড়ির তথ্য</th>
                        <th>ডকুমেন্টস</th>
                        <th>ভেরিফিকেশন তথ্য</th>
                        <th>অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($drivers_list && $drivers_list->num_rows > 0): ?>
                        <?php while($driver = $drivers_list->fetch_assoc()): ?>
                        <tr>
                            <td data-label="ড্রাইভার তথ্য">
                                <strong><?= htmlspecialchars($driver['full_name']) ?></strong><br>
                                <small>📞 <?= htmlspecialchars($driver['phone']) ?></small><br>
                                <small>📧 <?= htmlspecialchars($driver['email']) ?></small><br>
                                <small>🪪 <?= htmlspecialchars($driver['driving_license_number'] ?? 'N/A') ?></small>
                            </td>
                            <td data-label="গাড়ির তথ্য">
                                <strong><?= htmlspecialchars($driver['ambulance_number']) ?></strong><br>
                                <span style="background:#3498db;color:white;padding:3px 8px;border-radius:5px;font-size:12px;">
                                    <?= htmlspecialchars($driver['ambulance_type']) ?>
                                </span><br>
                                <small><?= htmlspecialchars($driver['driver_type']) ?></small>
                            </td>
                            <td data-label="ডকুমেন্টস">
                                <div class="doc-list">
                                    <?php if ($driver['license_document']): ?>
                                        <a href="../uploads/driver_docs/<?= htmlspecialchars($driver['license_document']) ?>" target="_blank" class="doc-link">📄 লাইসেন্স</a>
                                    <?php endif; ?>
                                    <?php if ($driver['vehicle_document']): ?>
                                        <a href="../uploads/driver_docs/<?= htmlspecialchars($driver['vehicle_document']) ?>" target="_blank" class="doc-link">📄 গাড়ির কাগজ</a>
                                    <?php endif; ?>
                                    <?php if (!$driver['license_document'] && !$driver['vehicle_document']): ?>
                                        <span style="color:#999;font-size:12px;">কোনো ডকুমেন্ট নেই</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td data-label="ভেরিফিকেশন তথ্য">
                                <?php 
                                $status_labels = ['Pending' => 'পেন্ডিং', 'Verified' => 'ভেরিফাইড', 'Rejected' => 'রিজেক্টেড', 'Suspended' => 'সাসপেন্ডেড'];
                                $status_class = strtolower($driver['status']);
                                ?>
                                <span class="driver-status <?= $status_class ?>">
                                    <?= $status_labels[$driver['status']] ?? $driver['status'] ?>
                                </span>
                                
                                <?php if($driver['verified_at']): ?>
                                <div class="verification-info">
                                    <strong>ভেরিফাইড তারিখ:</strong><br>
                                    <span class="date"><?= date("d M, Y", strtotime($driver['verified_at'])) ?></span>
                                </div>
                                <?php endif; ?>
                            </td>
                            <td data-label="অ্যাকশন">
                                <?php if($driver['status'] === 'Pending'): ?>
                                    <a href="driver_verification.php?driver_id=<?= $driver['id'] ?>&action=approve" class="driver-btn approve" onclick="return confirm('ড্রাইভারকে ভেরিফাই করতে চান?')">✓ Approve</a>
                                    <button class="driver-btn reject" onclick="openModal(<?= $driver['id'] ?>, 'reject', 'রিজেক্ট করার কারণ')">✗ Reject</button>
                                <?php elseif($driver['status'] === 'Verified'): ?>
                                    <button class="driver-btn suspend" onclick="openModal(<?= $driver['id'] ?>, 'suspend', 'সাসপেন্ড করার কারণ')">⏸️ Suspend</button>
                                <?php elseif($driver['status'] === 'Suspended'): ?>
                                    <a href="driver_verification.php?driver_id=<?= $driver['id'] ?>&action=activate" class="driver-btn activate" onclick="return confirm('ড্রাইভারকে পুনরায় সক্রিয় করতে চান?')">🔄 Activate</a>
                                <?php elseif($driver['status'] === 'Rejected'): ?>
                                    <a href="driver_verification.php?driver_id=<?= $driver['id'] ?>&action=approve" class="driver-btn approve" onclick="return confirm('ড্রাইভারকে ভেরিফাই করতে চান?')">✓ Approve</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align:center;padding:30px;">এই সেকশনে কোনো ড্রাইভারের তথ্য নেই।</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<script>
let currentDriverId = null;
let currentAction = null;

function openModal(driverId, action, title) {
    currentDriverId = driverId;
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
    currentDriverId = null;
    currentAction = null;
}

function confirmAction() {
    const reason = document.getElementById('reasonText').value.trim();
    if (!reason) {
        alert('অনুগ্রহ করে কারণ উল্লেখ করুন।');
        return;
    }
    
    const url = `driver_verification.php?driver_id=${currentDriverId}&action=${currentAction}&reason=${encodeURIComponent(reason)}`;
    window.location.href = url;
}

// Close modal when clicking outside
document.getElementById('reasonModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});
</script>

<?php include_once('includes/footer.php'); ?>
