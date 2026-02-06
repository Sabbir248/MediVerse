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
if (isset($_GET['action']) && isset($_GET['tech_id'])) {
    $tech_id = (int)$_GET['tech_id'];
    $action = $_GET['action'];
    $allowed_actions = ['approve', 'reject', 'inactive', 'reverify'];
    
    if (in_array($action, $allowed_actions)) {
        $conn->begin_transaction();
        try {
            // Get technician user_id for notification
            $stmt_user_id = $conn->prepare("SELECT user_id FROM lab_technicians WHERE id = ?");
            $stmt_user_id->bind_param("i", $tech_id);
            $stmt_user_id->execute();
            $tech_user = $stmt_user_id->get_result()->fetch_assoc();
            
            $message = '';
            $now = date('Y-m-d H:i:s');
            
            if ($action === 'approve') {
                // First time verification
                $stmt_update = $conn->prepare("UPDATE lab_technicians SET status = 'Verified', verification_date = ?, last_verification_date = ?, verified_by = ?, verification_notes = NULL WHERE id = ?");
                $stmt_update->bind_param("ssii", $now, $now, $admin_id, $tech_id);
                $stmt_update->execute();
                $message = "আপনার ল্যাব টেকনিশিয়ান প্রোফাইল ভেরিফাই করা হয়েছে। এখন আপনি অ্যাপয়েন্টমেন্ট দেখতে ও রিপোর্ট আপলোড করতে পারবেন।";
            } 
            elseif ($action === 'reject') {
                $reason = $_GET['reason'] ?? 'কোনো কারণ দেওয়া হয়নি।';
                $stmt_update = $conn->prepare("UPDATE lab_technicians SET status = 'Rejected', verification_notes = ? WHERE id = ?");
                $stmt_update->bind_param("si", $reason, $tech_id);
                $stmt_update->execute();
                $message = "আপনার ল্যাব টেকনিশিয়ান আবেদন রিজেক্ট করা হয়েছে। কারণ: " . $reason;
            } 
            elseif ($action === 'inactive') {
                $reason = $_GET['reason'] ?? 'প্রশাসনিক কারণে নিষ্ক্রিয় করা হয়েছে।';
                $stmt_update = $conn->prepare("UPDATE lab_technicians SET status = 'Inactive', verification_notes = ? WHERE id = ?");
                $stmt_update->bind_param("si", $reason, $tech_id);
                $stmt_update->execute();
                $message = "আপনার ল্যাব টেকনিশিয়ান অ্যাকাউন্ট নিষ্ক্রিয় করা হয়েছে। কারণ: " . $reason;
            } 
            elseif ($action === 'reverify') {
                // Re-verification - activate inactive technician with new verification date
                $stmt_update = $conn->prepare("UPDATE lab_technicians SET status = 'Verified', last_verification_date = ?, verified_by = ?, verification_notes = NULL WHERE id = ?");
                $stmt_update->bind_param("sii", $now, $admin_id, $tech_id);
                $stmt_update->execute();
                $message = "আপনার ল্যাব টেকনিশিয়ান অ্যাকাউন্ট পুনরায় ভেরিফাই করা হয়েছে এবং সক্রিয় করা হয়েছে।";
            }
            
            // Send notification
            if($tech_user && $message) {
                $stmt_notify = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                $stmt_notify->bind_param("is", $tech_user['user_id'], $message);
                $stmt_notify->execute();
            }
            
            $conn->commit();
            $success = "টেকনিশিয়ানের স্ট্যাটাস সফলভাবে আপডেট করা হয়েছে।";
        } catch (Exception $e) { 
            $conn->rollback(); 
            $error = "একটি ত্রুটি ঘটেছে: " . $e->getMessage(); 
        }
        header("Location: technician_verification.php?success=" . urlencode($success ?? '') . "&error=" . urlencode($error ?? '')); 
        exit();
    }
}

include_once('includes/header.php');

// Fetch technicians based on tab selection
$tab = $_GET['tab'] ?? 'pending';
if ($tab === 'verified') {
    $sql = "SELECT t.id, t.user_id, u.full_name, u.phone, u.email, t.qualifications, t.status, 
            t.verification_date, t.last_verification_date, t.verification_notes, 
        admin.full_name as verified_by_name
        FROM lab_technicians t 
        LEFT JOIN users u ON t.user_id = u.id 
        LEFT JOIN branch_admins ad ON t.verified_by = ad.id
        LEFT JOIN users admin ON ad.user_id = admin.id
        WHERE t.status = 'Verified' AND t.deleted_at IS NULL
        ORDER BY t.last_verification_date DESC";
} elseif ($tab === 'inactive') {
    $sql = "SELECT t.id, t.user_id, u.full_name, u.phone, u.email, t.qualifications, t.status, 
            t.verification_date, t.last_verification_date, t.verification_notes,
        admin.full_name as verified_by_name
        FROM lab_technicians t 
        LEFT JOIN users u ON t.user_id = u.id 
        LEFT JOIN branch_admins ad ON t.verified_by = ad.id
        LEFT JOIN users admin ON ad.user_id = admin.id
        WHERE t.status = 'Inactive' AND t.deleted_at IS NULL
        ORDER BY u.full_name ASC";
} else {
    $sql = "SELECT t.id, t.user_id, u.full_name, u.phone, u.email, t.qualifications, t.status, 
            t.verification_date, t.last_verification_date, t.verification_notes,
        admin.full_name as verified_by_name
        FROM lab_technicians t 
        LEFT JOIN users u ON t.user_id = u.id 
        LEFT JOIN branch_admins ad ON t.verified_by = ad.id
        LEFT JOIN users admin ON ad.user_id = admin.id
        WHERE t.status IN ('Pending', 'Rejected') AND t.deleted_at IS NULL
        ORDER BY FIELD(t.status, 'Pending', 'Rejected'), u.full_name ASC";
}
$technicians_stmt = $conn->prepare($sql);
$technicians_stmt->execute();
$technicians_list = $technicians_stmt->get_result();

// Get stats
$stat_sql = "SELECT 
    SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'Verified' THEN 1 ELSE 0 END) as verified,
    SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected,
    SUM(CASE WHEN status = 'Inactive' THEN 1 ELSE 0 END) as inactive
    FROM lab_technicians WHERE deleted_at IS NULL";
$stats = $conn->query($stat_sql)->fetch_assoc();
?>

<style>
.tech-stat-cards {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
    margin-bottom: 25px;
}
.tech-stat-card {
    color: white;
    padding: 20px;
    border-radius: 10px;
    text-align: center;
}
.tech-stat-card .number {
    font-size: 28px;
    font-weight: bold;
}
.tech-stat-card.pending { background: linear-gradient(135deg, #f39c12, #e67e22); }
.tech-stat-card.verified { background: linear-gradient(135deg, #27ae60, #2ecc71); }
.tech-stat-card.rejected { background: linear-gradient(135deg, #e74c3c, #c0392b); }
.tech-stat-card.inactive { background: linear-gradient(135deg, #95a5a6, #7f8c8d); }

.tech-tabs {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
}
.tech-tabs a {
    padding: 10px 20px;
    background: #ecf0f1;
    color: #333;
    text-decoration: none;
    border-radius: 5px;
    font-weight: 500;
}
.tech-tabs a.active {
    background: #667eea;
    color: white;
}

.tech-status {
    padding: 4px 10px;
    border-radius: 5px;
    font-size: 12px;
    display: inline-block;
    color: white;
}
.tech-status.pending { background: #f39c12; }
.tech-status.verified { background: #27ae60; }
.tech-status.rejected { background: #e74c3c; }
.tech-status.inactive { background: #95a5a6; }

.tech-btn {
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
.tech-btn.approve { background: #27ae60; }
.tech-btn.reject { background: #e74c3c; }
.tech-btn.inactive { background: #95a5a6; }
.tech-btn.reverify { background: #3498db; }
.tech-btn:hover { opacity: 0.85; }

.doc-link {
    color: #3498db;
    text-decoration: none;
    font-size: 13px;
    display: block;
    margin: 3px 0;
}
.doc-link:hover { text-decoration: underline; }

.specialization-badge {
    display: inline-block;
    background: #e8f5e9;
    color: #2e7d32;
    padding: 3px 8px;
    border-radius: 12px;
    font-size: 11px;
    margin: 2px;
}
.specialization-badge.primary {
    background: #c8e6c9;
    border: 1px solid #4caf50;
    font-weight: 600;
}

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
.modal-btn.confirm.inactive-btn {
    background: #95a5a6;
}

@media (max-width: 1024px) {
    .tech-stat-cards { grid-template-columns: repeat(2, 1fr); }
}

@media (max-width: 768px) {
    .tech-stat-cards { grid-template-columns: repeat(2, 1fr); gap: 10px; }
    .tech-stat-card { padding: 15px; }
    .tech-stat-card .number { font-size: 22px; }
    .tech-tabs { flex-wrap: wrap; }
    .tech-tabs a { flex: 1; text-align: center; min-width: 100px; font-size: 13px; padding: 8px 12px; }
}

@media (max-width: 576px) {
    .tech-stat-cards { grid-template-columns: 1fr !important; }
    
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
    .tech-btn { padding: 10px 16px !important; font-size: 13px !important; margin: 3px !important; display: inline-block !important; }
}
</style>

<!-- Modal for Reject/Inactive with reason -->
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
        <h1>👨‍🔬 টেকনিশিয়ান ভেরিফিকেশন ও ম্যানেজমেন্ট</h1>
        <p>ল্যাব টেকনিশিয়ানদের আবেদন পর্যালোচনা, ভেরিফাই, নিষ্ক্রিয় করুন এবং পুনরায় সক্রিয় করুন।</p>
        
        <?php if(!empty($_GET['success'])): ?><p class="success-msg"><?= htmlspecialchars(urldecode($_GET['success'])) ?></p><?php endif; ?>
        <?php if(!empty($_GET['error'])): ?><p class="error-msg"><?= htmlspecialchars(urldecode($_GET['error'])) ?></p><?php endif; ?>

        <!-- Stats Cards -->
        <div class="tech-stat-cards">
            <div class="tech-stat-card pending">
                <div class="number"><?= $stats['pending'] ?? 0 ?></div>
                <div>পেন্ডিং আবেদন</div>
            </div>
            <div class="tech-stat-card verified">
                <div class="number"><?= $stats['verified'] ?? 0 ?></div>
                <div>ভেরিফাইড ও সক্রিয়</div>
            </div>
            <div class="tech-stat-card inactive">
                <div class="number"><?= $stats['inactive'] ?? 0 ?></div>
                <div>নিষ্ক্রিয়</div>
            </div>
            <div class="tech-stat-card rejected">
                <div class="number"><?= $stats['rejected'] ?? 0 ?></div>
                <div>রিজেক্টেড</div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="tech-tabs">
            <a href="technician_verification.php?tab=pending" class="<?= $tab === 'pending' ? 'active' : '' ?>">📋 আবেদন (<?= $stats['pending'] ?? 0 ?>)</a>
            <a href="technician_verification.php?tab=verified" class="<?= $tab === 'verified' ? 'active' : '' ?>">✅ ভেরিফাইড (<?= $stats['verified'] ?? 0 ?>)</a>
            <a href="technician_verification.php?tab=inactive" class="<?= $tab === 'inactive' ? 'active' : '' ?>">⏸️ নিষ্ক্রিয় (<?= $stats['inactive'] ?? 0 ?>)</a>
        </div>

        <!-- Table -->
        <div class="table-container">
            <h3>
                <?php 
                if ($tab === 'verified') echo 'সকল ভেরিফাইড ও সক্রিয় টেকনিশিয়ান';
                elseif ($tab === 'inactive') echo 'নিষ্ক্রিয় টেকনিশিয়ানের তালিকা';
                else echo 'নতুন আবেদন ও রিজেক্টেড';
                ?>
            </h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>টেকনিশিয়ান তথ্য</th>
                        <th>বিশেষজ্ঞতা</th>
                        <th>যোগ্যতা ও ডকুমেন্টস</th>
                        <th>ভেরিফিকেশন তথ্য</th>
                        <th>অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($technicians_list && $technicians_list->num_rows > 0): ?>
                        <?php while($tech = $technicians_list->fetch_assoc()): ?>
                        <tr>
                            <td data-label="টেকনিশিয়ান তথ্য">
                                <strong><?= htmlspecialchars($tech['full_name'] ?? 'N/A') ?></strong><br>
                                <small>📞 <?= htmlspecialchars($tech['phone'] ?? 'N/A') ?></small><br>
                                <small>📧 <?= htmlspecialchars($tech['email'] ?? 'N/A') ?></small>
                            </td>
                            <td data-label="বিশেষজ্ঞতা">
                                <?php 
                                $spec_stmt = $conn->prepare("
                                    SELECT ltc.category_name, ltc.category_name_bn, ts.is_primary 
                                    FROM technician_specializations ts 
                                    JOIN lab_test_categories ltc ON ts.category_id = ltc.id 
                                    WHERE ts.technician_id = ?
                                    ORDER BY ts.is_primary DESC
                                ");
                                $spec_stmt->bind_param("i", $tech['id']);
                                $spec_stmt->execute();
                                $specs = $spec_stmt->get_result();
                                $has_specs = false;
                                while($spec = $specs->fetch_assoc()) {
                                    $has_specs = true;
                                    // Use Bengali name if available and valid, otherwise English
                                    $bn_name = $spec['category_name_bn'];
                                    $en_name = $spec['category_name'];
                                    // Check if Bengali name is valid (not empty and has Bengali characters)
                                    $is_valid_bn = !empty(trim($bn_name)) && preg_match('/[অ-ঔ]/', $bn_name);
                                    $name = $is_valid_bn ? $bn_name : $en_name;
                                    $is_primary = $spec['is_primary'] ? ' primary' : '';
                                    echo "<span class='specialization-badge{$is_primary}'>" . htmlspecialchars($name) . "</span>";
                                }
                                if(!$has_specs) echo '<span style="color:#999;font-size:12px;">কোনো বিশেষজ্ঞতা নেই</span>';
                                $spec_stmt->close();
                                ?>
                            </td>
                            <td data-label="যোগ্যতা ও ডকুমেন্টস">
                                <strong>যোগ্যতা:</strong> <?= htmlspecialchars($tech['qualifications'] ?? 'N/A') ?>
                                <hr style="margin: 8px 0; border: none; border-top: 1px solid #eee;">
                                <?php 
                                $docs_stmt = $conn->prepare("SELECT file_path, document_name FROM technician_documents WHERE technician_user_id = ?");
                                if($docs_stmt) {
                                    $docs_stmt->bind_param("i", $tech['user_id']);
                                    $docs_stmt->execute();
                                    $docs_q = $docs_stmt->get_result();
                                    $has_docs = false;
                                    while($doc = $docs_q->fetch_assoc()) {
                                        $has_docs = true;
                                        echo '<a href="../' . htmlspecialchars($doc['file_path']) . '" target="_blank" class="doc-link">📄 ' . htmlspecialchars($doc['document_name'] ?? 'Document') . '</a>';
                                    }
                                    if(!$has_docs) echo '<span style="color:#999;font-size:12px;">কোনো ডকুমেন্ট নেই</span>';
                                }
                                ?>
                            </td>
                            <td data-label="ভেরিফিকেশন তথ্য">
                                <?php 
                                $status_labels = ['Pending' => 'পেন্ডিং', 'Verified' => 'ভেরিফাইড', 'Rejected' => 'রিজেক্টেড', 'Inactive' => 'নিষ্ক্রিয়'];
                                $status_class = strtolower($tech['status']);
                                ?>
                                <span class="tech-status <?= $status_class ?>">
                                    <?= $status_labels[$tech['status']] ?? $tech['status'] ?>
                                </span>
                                
                                <?php if($tech['verification_date']): ?>
                                <div class="verification-info">
                                    <strong>প্রথম ভেরিফিকেশন:</strong><br>
                                    <span class="date"><?= date("d M, Y", strtotime($tech['verification_date'])) ?></span>
                                </div>
                                <?php endif; ?>
                                
                                <?php if($tech['last_verification_date'] && $tech['last_verification_date'] !== $tech['verification_date']): ?>
                                <div class="verification-info">
                                    <strong>সর্বশেষ ভেরিফিকেশন:</strong><br>
                                    <span class="date"><?= date("d M, Y", strtotime($tech['last_verification_date'])) ?></span>
                                </div>
                                <?php endif; ?>
                                
                                <?php if($tech['verified_by_name']): ?>
                                <div class="verification-info">
                                    <small>ভেরিফাইড বাই: <?= htmlspecialchars($tech['verified_by_name']) ?></small>
                                </div>
                                <?php endif; ?>
                                
                                <?php if($tech['verification_notes']): ?>
                                <div class="verification-info" style="color: #e74c3c;">
                                    <strong>নোট:</strong> <?= htmlspecialchars($tech['verification_notes']) ?>
                                </div>
                                <?php endif; ?>
                            </td>
                            <td data-label="অ্যাকশন">
                                <?php if($tech['status'] === 'Pending'): ?>
                                    <a href="technician_verification.php?tech_id=<?= $tech['id'] ?>&action=approve" class="tech-btn approve" onclick="return confirm('টেকনিশিয়ানকে ভেরিফাই করতে চান?')">✓ Approve</a>
                                    <button class="tech-btn reject" onclick="openModal(<?= $tech['id'] ?>, 'reject', 'রিজেক্ট করার কারণ')">✗ Reject</button>
                                <?php elseif($tech['status'] === 'Verified'): ?>
                                    <button class="tech-btn inactive" onclick="openModal(<?= $tech['id'] ?>, 'inactive', 'নিষ্ক্রিয় করার কারণ')">⏸️ Inactive</button>
                                <?php elseif($tech['status'] === 'Inactive'): ?>
                                    <a href="technician_verification.php?tech_id=<?= $tech['id'] ?>&action=reverify" class="tech-btn reverify" onclick="return confirm('টেকনিশিয়ানকে পুনরায় ভেরিফাই ও সক্রিয় করতে চান?')">🔄 Re-verify</a>
                                <?php elseif($tech['status'] === 'Rejected'): ?>
                                    <a href="technician_verification.php?tech_id=<?= $tech['id'] ?>&action=approve" class="tech-btn approve" onclick="return confirm('টেকনিশিয়ানকে ভেরিফাই করতে চান?')">✓ Approve</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align:center;padding:30px;">এই সেকশনে কোনো টেকনিশিয়ানের তথ্য নেই।</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<script>
let currentTechId = null;
let currentAction = null;

function openModal(techId, action, title) {
    currentTechId = techId;
    currentAction = action;
    document.getElementById('modalTitle').textContent = title;
    document.getElementById('reasonText').value = '';
    document.getElementById('reasonModal').style.display = 'flex';
    
    const confirmBtn = document.getElementById('confirmBtn');
    if (action === 'inactive') {
        confirmBtn.className = 'modal-btn confirm inactive-btn';
        confirmBtn.textContent = 'নিষ্ক্রিয় করুন';
    } else {
        confirmBtn.className = 'modal-btn confirm';
        confirmBtn.textContent = 'রিজেক্ট করুন';
    }
}

function closeModal() {
    document.getElementById('reasonModal').style.display = 'none';
    currentTechId = null;
    currentAction = null;
}

function confirmAction() {
    const reason = document.getElementById('reasonText').value.trim();
    if (!reason) {
        alert('অনুগ্রহ করে কারণ উল্লেখ করুন।');
        return;
    }
    
    const url = `technician_verification.php?tech_id=${currentTechId}&action=${currentAction}&reason=${encodeURIComponent(reason)}`;
    window.location.href = url;
}

// Close modal when clicking outside
document.getElementById('reasonModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});
</script>

<?php include_once('includes/footer.php'); ?>
