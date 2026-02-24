<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include_once('../includes/db_config.php');

if (!in_array($_SESSION['admin_user_role'] ?? '', ['SuperHospitalAdmin', 'SystemAdmin'])) {
    echo "<p class='admin-content'>Permission Denied.</p>";
    include_once('includes/footer.php');
    exit();
}

$branch_id = $_SESSION['admin_current_branch_id'] ?? ($_SESSION['admin_branch_id'] ?? 0);
$hosp_stmt = $conn->prepare("SELECT hospital_id FROM hospital_branches WHERE id = ?");
$hosp_stmt->bind_param("i", $branch_id);
$hosp_stmt->execute();
$hospital_id = $hosp_stmt->get_result()->fetch_assoc()['hospital_id'] ?? 0;
$hosp_stmt->close();
$hosp_info_stmt = $conn->prepare("SELECT name, license_number FROM hospitals WHERE id = ?");
$hosp_info_stmt->bind_param("i", $hospital_id);
$hosp_info_stmt->execute();
$hospital_info = $hosp_info_stmt->get_result()->fetch_assoc();
$hosp_info_stmt->close();

$error = ''; $success = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_branch'])) {
    $branch_name = $_POST['branch_name'];
    $upazila_id = (int)$_POST['upazila_id'];
    $address = $_POST['address'];
    $hotline = $_POST['hotline'];
    
    try {
        $stmt = $conn->prepare("INSERT INTO hospital_branches (hospital_id, branch_name, upazila_id, address, hotline, status) VALUES (?, ?, ?, ?, ?, 'Pending')");
        $stmt->bind_param("isiss", $hospital_id, $branch_name, $upazila_id, $address, $hotline);
        if ($stmt->execute()) {
            $success = "নতুন শাখার জন্য আপনার আবেদনটি সফলভাবে জমা হয়েছে।";
        }
    } catch (Exception $e) { $error = "একটি ত্রুটি ঘটেছে: " . $e->getMessage(); }
    header("Location: branches.php?success=".urlencode($success)."&error=".urlencode($error)); exit();
}

// Handle Branch Update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_branch'])) {
    $b_id = (int)$_POST['branch_id'];
    $branch_name = $_POST['branch_name'];
    $address = $_POST['address'];
    $hotline = $_POST['hotline'];
    $status = $_POST['status'];
    
    try {
        $stmt = $conn->prepare("UPDATE hospital_branches SET branch_name = ?, address = ?, hotline = ?, status = ? WHERE id = ? AND hospital_id = ?");
        $stmt->bind_param("ssssii", $branch_name, $address, $hotline, $status, $b_id, $hospital_id);
        if ($stmt->execute()) {
            $success = "শাখার তথ্য সফলভাবে আপডেট হয়েছে।";
        } else {
            $error = "আপডেট করতে ব্যর্থ হয়েছে।";
        }
    } catch (Exception $e) { $error = "ত্রুটি: " . $e->getMessage(); }
    header("Location: branches.php?success=".urlencode($success)."&error=".urlencode($error)); exit();
}

$upazilas = $conn->query("SELECT u.id, u.name as upazila_name, d.name as district_name FROM upazilas u JOIN districts d ON u.district_id = d.id ORDER BY d.name, u.name ASC");
$branches_list_stmt = $conn->prepare(
    "SELECT 
        hb.id, hb.branch_name, hb.address, hb.hotline, hb.status, hb.upazila_id, 
        GROUP_CONCAT(u.full_name SEPARATOR ', ') as admin_names
     FROM hospital_branches hb
     LEFT JOIN branch_admins ba ON hb.id = ba.branch_id
     LEFT JOIN users u ON ba.user_id = u.id
     WHERE hb.hospital_id = ?
     GROUP BY hb.id
     ORDER BY FIELD(hb.status, 'Pending', 'Active', 'Inactive'), hb.branch_name"
);
$branches_list_stmt->bind_param("i", $hospital_id);
$branches_list_stmt->execute();
$branches = $branches_list_stmt->get_result();

// Statistics
$total_branches = $branches ? $branches->num_rows : 0;
$branches->data_seek(0);
$active_branches = 0;
$pending_branches = 0;
$inactive_branches = 0;
while ($br = $branches->fetch_assoc()) {
    if ($br['status'] === 'Active') $active_branches++;
    elseif ($br['status'] === 'Pending') $pending_branches++;
    else $inactive_branches++;
}
$branches->data_seek(0);

include_once('includes/header.php');
?>

<style>
/* Branches Page Styles */
.branch-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.branch-stat-card {
    background: linear-gradient(135deg, #fff 0%, #f8f9fa 100%);
    border-radius: 12px;
    padding: 25px;
    display: flex;
    align-items: center;
    gap: 20px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
    border: 1px solid #eee;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.branch-stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
}

.branch-stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
}

.branch-stat-icon.total { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
.branch-stat-icon.active { background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); }
.branch-stat-icon.pending { background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%); }
.branch-stat-icon.inactive { background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); }

.branch-stat-info h3 {
    margin: 0;
    font-size: 28px;
    font-weight: 700;
    color: #2c3e50;
}

.branch-stat-info p {
    margin: 5px 0 0;
    color: #7f8c8d;
    font-size: 14px;
}

/* Form Card */
.branch-form-card {
    background: #fff;
    border-radius: 16px;
    padding: 30px;
    margin-bottom: 30px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid #eee;
}

.branch-form-card .card-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 2px solid #f0f0f0;
}

.branch-form-card .card-header-icon {
    width: 45px;
    height: 45px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}

.branch-form-card .card-header h3 {
    margin: 0;
    font-size: 20px;
    color: #2c3e50;
}

.branch-form-card .card-header span {
    font-size: 13px;
    color: #95a5a6;
    display: block;
    margin-top: 3px;
}

.branch-form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
    margin-bottom: 20px;
}

.branch-form-group {
    display: flex;
    flex-direction: column;
}

.branch-form-group label {
    font-weight: 600;
    color: #34495e;
    margin-bottom: 8px;
    font-size: 14px;
}

.branch-form-group input,
.branch-form-group select {
    padding: 14px 16px;
    border: 2px solid #e0e0e0;
    border-radius: 10px;
    font-size: 15px;
    transition: all 0.3s ease;
    background: #fafafa;
}

.branch-form-group input:focus,
.branch-form-group select:focus {
    outline: none;
    border-color: #667eea;
    background: #fff;
    box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
}

.branch-form-group input:disabled {
    background: #e9ecef;
    cursor: not-allowed;
}

.submit-btn {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
    border: none;
    padding: 14px 28px;
    border-radius: 10px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 10px;
}

.submit-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
}

/* Table Card */
.branch-table-card {
    background: #fff;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid #eee;
}

.branch-table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 25px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
}

.branch-table-header h3 {
    margin: 0;
    font-size: 18px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.branch-table-header .branch-count {
    background: rgba(255, 255, 255, 0.2);
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 14px;
}

.branch-table-wrapper {
    overflow-x: auto;
}

.branch-data-table {
    width: 100%;
    border-collapse: collapse;
}

.branch-data-table thead {
    background: #f8f9fa;
}

.branch-data-table th {
    padding: 16px 20px;
    text-align: left;
    font-weight: 600;
    color: #5a6c7d;
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 2px solid #e9ecef;
}

.branch-data-table td {
    padding: 16px 20px;
    border-bottom: 1px solid #f0f0f0;
    vertical-align: middle;
}

.branch-data-table tbody tr {
    transition: background 0.3s ease;
}

.branch-data-table tbody tr:hover {
    background: #f8f9fa;
}

.branch-name {
    font-weight: 600;
    color: #2c3e50;
    font-size: 15px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.admin-info {
    font-size: 14px;
    color: #5a6c7d;
    display: flex;
    align-items: center;
    gap: 6px;
}

.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 14px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.status-badge.active {
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    color: #155724;
}

.status-badge.pending {
    background: linear-gradient(135deg, #fff3cd 0%, #ffeeba 100%);
    color: #856404;
}

.status-badge.inactive {
    background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
    color: #721c24;
}

.status-badge::before {
    content: '';
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: currentColor;
}

/* Alerts */
.alert {
    padding: 16px 20px;
    border-radius: 10px;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    gap: 12px;
    animation: slideIn 0.3s ease;
}

@keyframes slideIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

.alert-success {
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    color: #155724;
    border: 1px solid #b1dfbb;
}

.alert-error {
    background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.alert-icon {
    font-size: 20px;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: #95a5a6;
}

.empty-state-icon {
    font-size: 60px;
    margin-bottom: 20px;
    opacity: 0.5;
}

.empty-state h3 {
    margin: 0 0 10px;
    color: #7f8c8d;
}

.empty-state p {
    margin: 0;
    font-size: 14px;
}

/* Responsive */
@media (max-width: 768px) {
    .branch-stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .branch-form-grid {
        grid-template-columns: 1fr;
    }
}

/* Modal Styles */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
    backdrop-filter: blur(5px);
}

.modal-content {
    background-color: #fff;
    margin: 5% auto;
    padding: 30px;
    border-radius: 16px;
    width: 90%;
    max-width: 600px;
    box-shadow: 0 15px 50px rgba(0,0,0,0.2);
    position: relative;
}

.close-modal {
    position: absolute;
    right: 20px;
    top: 20px;
    font-size: 24px;
    cursor: pointer;
    color: #94a3b8;
}

.edit-btn {
    padding: 6px 12px;
    background: #f1f5f9;
    color: #475569;
    border-radius: 6px;
    border: 1px solid #e2e8f0;
    cursor: pointer;
    font-size: 13px;
    font-weight: 600;
    transition: all 0.2s;
}

.edit-btn:hover {
    background: #e2e8f0;
    color: #1e293b;
}
</style>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        
        <!-- Page Header -->
        <div class="page-header" style="margin-bottom: 30px;">
            <h1 style="font-size: 28px; margin: 0 0 8px 0; color: #2c3e50;">
                <span style="margin-right: 10px;">🏢</span>শাখা ম্যানেজমেন্ট
            </h1>
            <p style="margin: 0; color: #7f8c8d;">
                <?= htmlspecialchars($hospital_info['name'] ?? '') ?> - নতুন শাখা যোগ করুন এবং বিদ্যমান শাখা পরিচালনা করুন
            </p>
        </div>

        <!-- Alerts -->
        <?php if(!empty($_GET['error'])): ?>
            <div class="alert alert-error">
                <span class="alert-icon">⚠️</span>
                <span><?= htmlspecialchars(urldecode($_GET['error'])) ?></span>
            </div>
        <?php endif; ?>
        <?php if(!empty($_GET['success'])): ?>
            <div class="alert alert-success">
                <span class="alert-icon">✅</span>
                <span><?= htmlspecialchars(urldecode($_GET['success'])) ?></span>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="branch-stats-grid">
            <div class="branch-stat-card">
                <div class="branch-stat-icon total">🏢</div>
                <div class="branch-stat-info">
                    <h3><?= $total_branches ?></h3>
                    <p>মোট শাখা</p>
                </div>
            </div>
            <div class="branch-stat-card">
                <div class="branch-stat-icon active">✓</div>
                <div class="branch-stat-info">
                    <h3><?= $active_branches ?></h3>
                    <p>সক্রিয়</p>
                </div>
            </div>
            <div class="branch-stat-card">
                <div class="branch-stat-icon pending">⏳</div>
                <div class="branch-stat-info">
                    <h3><?= $pending_branches ?></h3>
                    <p>মুলতুবি</p>
                </div>
            </div>
            <div class="branch-stat-card">
                <div class="branch-stat-icon inactive">✕</div>
                <div class="branch-stat-info">
                    <h3><?= $inactive_branches ?></h3>
                    <p>নিষ্ক্রিয়</p>
                </div>
            </div>
        </div>

        <!-- Add Branch Form -->
        <div class="branch-form-card">
            <div class="card-header">
                <div class="card-header-icon">➕</div>
                <div>
                    <h3>নতুন শাখার জন্য আবেদন করুন</h3>
                    <span>হাসপাতালের নতুন শাখা যোগ করুন</span>
                </div>
            </div>
            <form action="branches.php" method="POST" class="data-form">
                <div class="branch-form-grid">
                    <div class="branch-form-group">
                        <label>লাইসেন্স নম্বর (অপরিবর্তনযোগ্য)</label>
                        <input type="text" value="<?= htmlspecialchars($hospital_info['license_number'] ?? '') ?>" disabled>
                    </div>
                    <div class="branch-form-group">
                        <label>নতুন শাখার নাম</label>
                        <input type="text" name="branch_name" placeholder="শাখার নাম" required>
                    </div>
                    <div class="branch-form-group">
                        <label>হটলাইন</label>
                        <input type="text" name="hotline" placeholder="হটলাইন নম্বর">
                    </div>
                </div>
                <div class="branch-form-grid">
                    <div class="branch-form-group">
                        <label>উপজেলা</label>
                        <select name="upazila_id" required>
                            <option value="">-- উপজেলা --</option>
                            <?php if($upazilas){ $upazilas->data_seek(0); while($u = $upazilas->fetch_assoc()): ?>
                                <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['upazila_name'] . ', ' . $u['district_name']) ?></option>
                            <?php endwhile; } ?>
                        </select>
                    </div>
                    <div class="branch-form-group">
                        <label>সম্পূর্ণ ঠিকানা</label>
                        <input type="text" name="address" placeholder="পূর্ণ ঠিকানা" required>
                    </div>
                </div>
                <button type="submit" name="add_branch" class="submit-btn">
                    ➕ আবেদন জমা দিন
                </button>
            </form>
        </div>

        <!-- Branches Table -->
        <div class="branch-table-card">
            <div class="branch-table-header">
                <h3>📋 সকল শাখা</h3>
                <span class="branch-count"><?= $total_branches ?> টি</span>
            </div>
            <div class="branch-table-wrapper">
                <?php if ($branches && $branches->num_rows > 0): ?>
                    <table class="branch-data-table">
                        <thead>
                            <tr>
                                <th>শাখার নাম / হটলাইন</th>
                                <th>ঠিকানা</th>
                                <th>স্ট্যাটাস</th>
                                <th>অ্যাডমিন</th>
                                <th>অ্যাকশন</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($br = $branches->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div class="branch-name">🏢 <?= htmlspecialchars($br['branch_name'] ?? '') ?></div>
                                    <div style="font-size: 12px; color: #64748b; margin-top: 4px;">📞 <?= htmlspecialchars($br['hotline'] ?? 'হটলাইন সেট করা নেই') ?></div>
                                </td>
                                <td>
                                    <div style="font-size: 14px; color: #475569; max-width: 250px;"><?= htmlspecialchars($br['address'] ?? '') ?></div>
                                </td>
                                <td>
                                    <span class="status-badge <?= strtolower($br['status'] ?? '') ?>">
                                        <?= $br['status'] ?? '' ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="admin-info">👤 <?= htmlspecialchars($br['admin_names'] ?? 'N/A') ?></span>
                                </td>
                                <td>
                                    <button class="edit-btn" onclick='openEditModal(<?= json_encode($br) ?>)'>
                                        ✏️ এডিট
                                    </button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">🏢</div>
                        <h3>কোনো শাখা নেই</h3>
                        <p>এই হাসপাতালের জন্য কোনো শাখা তৈরি করা হয়নি।</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </section>
</div>

<!-- Edit Branch Modal -->
<div id="editBranchModal" class="modal">
    <div class="modal-content">
        <span class="close-modal" onclick="closeEditModal()">&times;</span>
        <div class="card-header" style="border-bottom: 2px solid #f0f0f0; margin-bottom: 20px; padding-bottom: 10px;">
            <h3 style="margin:0;">📝 শাখার তথ্য আপডেট করুন</h3>
        </div>
        <form action="branches.php" method="POST">
            <input type="hidden" name="branch_id" id="edit_branch_id">
            <div class="branch-form-grid" style="grid-template-columns: 1fr 1fr;">
                <div class="branch-form-group">
                    <label>শাখার নাম</label>
                    <input type="text" name="branch_name" id="edit_branch_name" required>
                </div>
                <div class="branch-form-group">
                    <label>হটলাইন</label>
                    <input type="text" name="hotline" id="edit_hotline" placeholder="হটলাইন নম্বর">
                </div>
            </div>
            <div class="branch-form-group" style="margin-top: 15px;">
                <label>সম্পূর্ণ ঠিকানা</label>
                <input type="text" name="address" id="edit_address" required>
            </div>
            <div class="branch-form-group" style="margin-top: 15px;">
                <label>স্ট্যাটাস</label>
                <select name="status" id="edit_status" required>
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                    <option value="Pending">Pending</option>
                </select>
            </div>
            <div style="margin-top: 25px; display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" class="submit-btn" style="background: #94a3b8;" onclick="closeEditModal()">বাতিল</button>
                <button type="submit" name="update_branch" class="submit-btn">সেভ করুন</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditModal(branch) {
    document.getElementById('edit_branch_id').value = branch.id;
    document.getElementById('edit_branch_name').value = branch.branch_name;
    document.getElementById('edit_hotline').value = branch.hotline;
    document.getElementById('edit_address').value = branch.address;
    document.getElementById('edit_status').value = branch.status;
    document.getElementById('editBranchModal').style.display = 'block';
}

function closeEditModal() {
    document.getElementById('editBranchModal').style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
    let modal = document.getElementById('editBranchModal');
    if (event.target == modal) {
        closeEditModal();
    }
}
</script>

<?php include_once('includes/footer.php'); ?>
