<?php
include_once('includes/header.php');
include_once('../includes/ActivityLog.php');
include_once('../includes/SoftDeleteManager.php');

if ($_SESSION['admin_user_role'] !== 'SuperHospitalAdmin') {
    echo "<p class='admin-content'>You do not have permission to access this page.</p>"; include_once('includes/footer.php'); exit();
}

$super_admin_id = $_SESSION['admin_user_id'];
$branch_id = $_SESSION['admin_current_branch_id'] ?? ($_SESSION['admin_branch_id'] ?? 0);
$error = ''; $success = ''; $new_admin_credentials = null;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$stmt = $conn->prepare("SELECT hospital_id FROM hospital_branches WHERE id = ?");
$stmt->bind_param("i", $branch_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
if (!$row) {
    echo "<div class='alert alert-error'>শাখা খুঁজে পাওয়া যায়নি। অনুগ্রহ করে পুনরায় লগইন করুন।</div>";
    include_once('includes/footer.php');
    exit();
}
$hospital_id = $row['hospital_id'];
$stmt->close();

// --- Handle New Admin Creation ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_admin'])) {
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $role = $_POST['role']; 
    $branch_to_assign = (int)$_POST['branch_id'];

    $generated_password = bin2hex(random_bytes(6));
    $password_hash = password_hash($generated_password, PASSWORD_BCRYPT);
    
    if (empty($branch_to_assign) || !in_array($role, ['SuperHospitalAdmin', 'SubHospitalAdmin', 'LabAdmin'])) {
        $error = "অনুগ্রহ করে সকল ফিল্ড সঠিকভাবে পূরণ করুন।";
    } else {
        $conn->begin_transaction();
        try {
            // Step 1: Create the new user
            $stmt_user = $conn->prepare("INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, ?)");
            $stmt_user->bind_param("sssss", $full_name, $email, $phone, $password_hash, $role);
            $stmt_user->execute();
            $new_admin_id = $stmt_user->insert_id;

            // Step 2: Assign the new admin to the selected branch
            $stmt_assign = $conn->prepare("INSERT INTO branch_admins (branch_id, user_id, role) VALUES (?, ?, ?)");
            $stmt_assign->bind_param("iis", $branch_to_assign, $new_admin_id, $role);
            $stmt_assign->execute();
            
            $conn->commit();
            $success = "নতুন {$role} অ্যাকাউন্ট সফলভাবে তৈরি এবং শাখায় নিযুক্ত করা হয়েছে।";
            $new_admin_credentials = ['email' => $email, 'password' => $generated_password, 'role' => $role];

        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            if ($e->getCode() == 1062) {
                if (strpos($e->getMessage(), 'email') || strpos($e->getMessage(), 'phone')) { $error = "এই ইমেইল বা ফোন নম্বরটি ইতিমধ্যে ব্যবহৃত হয়েছে।"; } 
                elseif (strpos($e->getMessage(), 'branch_user_unique')) { $error = "এই অ্যাডমিন ইতিমধ্যে এই শাখায় নিযুক্ত আছেন।"; }
                else { $error = 'একটি ডুপ্লিকেট তথ্য পাওয়া গেছে।'; }
            } else { $error = "একটি ত্রুটি ঘটেছে: " . $e->getMessage(); }
        }
    }
}
// --- Handle Activate/Deactivate action ---
elseif (isset($_GET['toggle_active']) && isset($_GET['user_id'])) {
    $user_id = (int)$_GET['user_id'];
    $toggle_to = (int)$_GET['toggle_active'];

    if ($toggle_to !== 0 && $toggle_to !== 1) {
        $error = "অবৈধ অ্যাকশন।";
    } else {
        $check_stmt = $conn->prepare("SELECT u.id FROM users u JOIN branch_admins ba ON u.id = ba.user_id JOIN hospital_branches hb ON ba.branch_id = hb.id WHERE u.id = ? AND hb.hospital_id = ? AND u.role IN ('SuperHospitalAdmin', 'SubHospitalAdmin', 'LabAdmin')");
        $check_stmt->bind_param("ii", $user_id, $hospital_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            $update_stmt = $conn->prepare("UPDATE users SET is_active = ? WHERE id = ?");
            $update_stmt->bind_param("ii", $toggle_to, $user_id);
            if ($update_stmt->execute()) {
                $message = $toggle_to ? "অ্যাডমিন সফলভাবে অ্যাক্টিভেট করা হয়েছে।" : "অ্যাডমিন সফলভাবে ডিঅ্যাক্টিভেট করা হয়েছে।";
                header("Location: manage_admins.php?success=" . urlencode($message));
                exit();
            } else {
                $error = "অ্যাডমিন স্ট্যাটাস আপডেট করতে ব্যর্থ।";
            }
        } else {
            $error = "অ্যাডমিন খুঁজে পাওয়া যায়নি বা অনুমতি নেই।";
        }
    }
    }


// --- Handle Soft Delete (Branch Admin Assignment) ---
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['admin_id'])) {
    $activityLog = new ActivityLog($conn);
    $softDelete = new SoftDeleteManager($conn, $activityLog);
    // admin_id here refers to the USER ID, we need to find the branch_admin ID
    $user_id = (int)$_GET['admin_id'];
    
    // Find the branch_admin record for this user in this hospital
    $find_stmt = $conn->prepare("SELECT ba.id, u.full_name FROM branch_admins ba JOIN hospital_branches hb ON ba.branch_id = hb.id JOIN users u ON ba.user_id = u.id WHERE u.id = ? AND hb.hospital_id = ? AND ba.deleted_at IS NULL");
    $find_stmt->bind_param("ii", $user_id, $hospital_id);
    $find_stmt->execute();
    $ba_record = $find_stmt->get_result()->fetch_assoc();
    $find_stmt->close();
    
    if ($ba_record) {
        if ($softDelete->softDelete('branch_admins', $ba_record['id'])) {
            $success = "অ্যাডমিন ({$ba_record['full_name']}) কে সফলভাবে মুছে ফেলা হয়েছে।";
        } else {
            $error = "মুছে ফেলা যায়নি।";
        }
    } else {
        $error = "অ্যাডমিন রেকর্ড পাওয়া যায়নি।";
    }
}

// --- Handle Restore ---
if (isset($_GET['action']) && $_GET['action'] === 'restore' && isset($_GET['ba_id'])) {
    $activityLog = new ActivityLog($conn);
    $softDelete = new SoftDeleteManager($conn, $activityLog);
    if ($softDelete->restore('branch_admins', (int)$_GET['ba_id'])) {
        $success = "অ্যাডমিন সফলভাবে পুনরুদ্ধার করা হয়েছে!";
    } else {
        $error = "পুনরুদ্ধার ব্যর্থ।";
    }
}

// Fetch data for the page
$stmt_branches = $conn->prepare("SELECT id, branch_name FROM hospital_branches WHERE hospital_id = ?");
$stmt_branches->bind_param("i", $hospital_id);
$stmt_branches->execute();
$branches_result = $stmt_branches->get_result();
$stmt_branches->close();

$stmt_admins = $conn->prepare("SELECT u.id, u.full_name, u.role, u.is_active, hb.branch_name FROM users u JOIN branch_admins ba ON u.id = ba.user_id JOIN hospital_branches hb ON ba.branch_id = hb.id WHERE hb.hospital_id = ? AND u.role IN ('SuperHospitalAdmin', 'SubHospitalAdmin', 'LabAdmin') AND ba.deleted_at IS NULL");
$stmt_admins->bind_param("i", $hospital_id);
$stmt_admins->execute();
$admins_result = $stmt_admins->get_result();
$stmt_admins->close();

// Statistics
$total_admins = $admins_result->num_rows;
$admins_result->data_seek(0);
$active_admins = 0;
$inactive_admins = 0;
while ($admin = $admins_result->fetch_assoc()) {
    if ($admin['is_active']) $active_admins++;
    else $inactive_admins++;
}

$admins_result->data_seek(0);

// Fetch Deleted Admins
$deleted_admins_stmt = $conn->prepare("SELECT ba.id as ba_id, u.full_name, u.role, hb.branch_name, ba.deleted_at, del_u.full_name as deleted_by_name FROM branch_admins ba JOIN users u ON ba.user_id = u.id JOIN hospital_branches hb ON ba.branch_id = hb.id LEFT JOIN users del_u ON ba.deleted_by = del_u.id WHERE hb.hospital_id = ? AND ba.deleted_at IS NOT NULL ORDER BY ba.deleted_at DESC");
$deleted_admins_stmt->bind_param("i", $hospital_id);
$deleted_admins_stmt->execute();
$deleted_admins = $deleted_admins_stmt->get_result();
$deleted_admins_count = $deleted_admins->num_rows;
// Statement already closed above or will be closed by script end. Avoiding double close.
?>

<style>
/* Admin Management Page Styles */
.admin-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.admin-stat-card {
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

.admin-stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
}

.admin-stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
}

.admin-stat-icon.total { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
.admin-stat-icon.active { background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); }
.admin-stat-icon.inactive { background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); }

.admin-stat-info h3 {
    margin: 0;
    font-size: 28px;
    font-weight: 700;
    color: #2c3e50;
}

.admin-stat-info p {
    margin: 5px 0 0;
    color: #7f8c8d;
    font-size: 14px;
}

/* Form Card */
.admin-form-card {
    background: #fff;
    border-radius: 16px;
    padding: 30px;
    margin-bottom: 30px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid #eee;
}

.admin-form-card .card-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 2px solid #f0f0f0;
}

.admin-form-card .card-header-icon {
    width: 45px;
    height: 45px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}

.admin-form-card .card-header h3 {
    margin: 0;
    font-size: 20px;
    color: #2c3e50;
}

.admin-form-card .card-header span {
    font-size: 13px;
    color: #95a5a6;
    display: block;
    margin-top: 3px;
}

.admin-form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
    margin-bottom: 20px;
}

.admin-form-group {
    display: flex;
    flex-direction: column;
}

.admin-form-group label {
    font-weight: 600;
    color: #34495e;
    margin-bottom: 8px;
    font-size: 14px;
}

.admin-form-group input,
.admin-form-group select {
    padding: 14px 16px;
    border: 2px solid #e0e0e0;
    border-radius: 10px;
    font-size: 15px;
    transition: all 0.3s ease;
    background: #fafafa;
}

.admin-form-group input:focus,
.admin-form-group select:focus {
    outline: none;
    border-color: #667eea;
    background: #fff;
    box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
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

/* Credentials Box */
.credentials-box {
    background: linear-gradient(135deg, #fff3cd 0%, #ffeeba 100%);
    border: 1px solid #ffc107;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 25px;
    animation: slideIn 0.3s ease;
}

@keyframes slideIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

.credentials-box h4 {
    margin: 0 0 15px;
    color: #856404;
    display: flex;
    align-items: center;
    gap: 10px;
}

.credentials-box p {
    margin: 8px 0;
    color: #5a4a08;
    font-size: 15px;
}

.credentials-box strong {
    color: #c0392b;
}

/* Table Card */
.admin-table-card {
    background: #fff;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid #eee;
}

.admin-table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 25px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
}

.admin-table-header h3 {
    margin: 0;
    font-size: 18px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.admin-table-header .admin-count {
    background: rgba(255, 255, 255, 0.2);
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 14px;
}

.admin-table-wrapper {
    overflow-x: auto;
}

.admin-data-table {
    width: 100%;
    border-collapse: collapse;
}

.admin-data-table thead {
    background: #f8f9fa;
}

.admin-data-table th {
    padding: 16px 20px;
    text-align: left;
    font-weight: 600;
    color: #5a6c7d;
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 2px solid #e9ecef;
}

.admin-data-table td {
    padding: 16px 20px;
    border-bottom: 1px solid #f0f0f0;
    vertical-align: middle;
}

.admin-data-table tbody tr {
    transition: background 0.3s ease;
}

.admin-data-table tbody tr:hover {
    background: #f8f9fa;
}

.admin-info {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.admin-name {
    font-weight: 600;
    color: #2c3e50;
    font-size: 15px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.admin-role {
    font-size: 13px;
    color: #7f8c8d;
}

.branch-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
    border-radius: 20px;
    font-size: 13px;
    color: #1565c0;
    font-weight: 500;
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

.action-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 10px 18px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.3s ease;
}

.action-btn.deactivate {
    background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
    color: #fff;
}

.action-btn.activate {
    background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
    color: #fff;
}

.action-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
}

.action-btn.delete-btn {
    background: linear-gradient(135deg, #eb3349 0%, #f45c43 100%);
    color: #fff;
    margin-left: 5px;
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
    .admin-stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .admin-form-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        
        <!-- Page Header -->
        <div class="page-header" style="margin-bottom: 30px;">
            <h1 style="font-size: 28px; margin: 0 0 8px 0; color: #2c3e50;">
                <span style="margin-right: 10px;">👥</span>অ্যাডমিন ম্যানেজমেন্ট
            </h1>
            <p style="margin: 0; color: #7f8c8d;">হাসপাতালের বিভিন্ন শাখার জন্য নতুন অ্যাডমিন তৈরি এবং পরিচালনা করুন</p>
        </div>

        <!-- Alerts -->
        <?php if($error): ?>
            <div class="alert alert-error">
                <span class="alert-icon">⚠️</span>
                <span><?= $error ?></span>
            </div>
        <?php endif; ?>
        <?php if(!empty($_GET['success'])): ?>
            <div class="alert alert-success">
                <span class="alert-icon">✅</span>
                <span><?= htmlspecialchars(urldecode($_GET['success'])) ?></span>
            </div>
        <?php endif; ?>
        <?php if($success): ?>
            <div class="alert alert-success">
                <span class="alert-icon">✅</span>
                <span><?= $success ?></span>
            </div>
        <?php endif; ?>

        <!-- Credentials Display -->
        <?php if($new_admin_credentials): ?>
            <div class="credentials-box">
                <h4>🔑 নতুন অ্যাডমিন অ্যাকাউন্ট তথ্য</h4>
                <p><strong>ভূমিকা:</strong> <?= htmlspecialchars($new_admin_credentials['role']) ?></p>
                <p><strong>ইমেইল:</strong> <?= htmlspecialchars($new_admin_credentials['email']) ?></p>
                <p><strong>পাসওয়ার্ড:</strong> <strong><?= htmlspecialchars($new_admin_credentials['password']) ?></strong> (এই পাসওয়ার্ডটি সংরক্ষণ করুন)</p>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="admin-stats-grid">
            <div class="admin-stat-card">
                <div class="admin-stat-icon total">👥</div>
                <div class="admin-stat-info">
                    <h3><?= $total_admins ?></h3>
                    <p>মোট অ্যাডমিন</p>
                </div>
            </div>
            <div class="admin-stat-card">
                <div class="admin-stat-icon active">✓</div>
                <div class="admin-stat-info">
                    <h3><?= $active_admins ?></h3>
                    <p>সক্রিয়</p>
                </div>
            </div>
            <div class="admin-stat-card">
                <div class="admin-stat-icon inactive">✕</div>
                <div class="admin-stat-info">
                    <h3><?= $inactive_admins ?></h3>
                    <p>নিষ্ক্রিয়</p>
                </div>
            </div>
        </div>

        <!-- Add Admin Form -->
        <div class="admin-form-card">
            <div class="card-header">
                <div class="card-header-icon">➕</div>
                <div>
                    <h3>নতুন অ্যাডমিন যোগ করুন</h3>
                    <span>হাসপাতালে নতুন অ্যাডমিন তৈরি করুন</span>
                </div>
            </div>
            <form action="manage_admins.php" method="POST" class="data-form">
                <div class="admin-form-grid">
                    <div class="admin-form-group">
                        <label>পুরো নাম</label>
                        <input type="text" name="full_name" placeholder="পুরো নাম" required>
                    </div>
                    <div class="admin-form-group">
                        <label>ভূমিকা</label>
                        <select name="role" required>
                            <option value="SubHospitalAdmin">সাব-অ্যাডমিন</option>
                            <option value="LabAdmin">ল্যাব অ্যাডমিন</option>
                            <option value="SuperHospitalAdmin">সুপার অ্যাডমিন</option>
                        </select>
                    </div>
                </div>
                <div class="admin-form-grid">
                    <div class="admin-form-group">
                        <label>ইমেইল</label>
                        <input type="email" name="email" placeholder="ইমেইল ঠিকানা" required>
                    </div>
                    <div class="admin-form-group">
                        <label>ফোন</label>
                        <input type="text" name="phone" placeholder="ফোন নম্বর" required>
                    </div>
                </div>
                <div class="admin-form-group">
                    <label>কোন শাখায় নিযুক্ত করবেন?</label>
                    <select name="branch_id" required>
                        <option value="">-- শাখা নির্বাচন করুন --</option>
                        <?php if($branches_result) { $branches_result->data_seek(0); while($branch = $branches_result->fetch_assoc()): ?>
                            <option value="<?= $branch['id'] ?>"><?= htmlspecialchars($branch['branch_name']) ?></option>
                        <?php endwhile; } ?>
                    </select>
                </div>
                <button type="submit" name="add_admin" class="submit-btn">
                    ➕ অ্যাডমিন তৈরি করুন
                </button>
            </form>
        </div>

        <!-- Admins Table -->
        <div class="admin-table-card">
            <div class="admin-table-header">
                <h3>📋 সকল অ্যাডমিন</h3>
                <span class="admin-count"><?= $total_admins ?> জন</span>
            </div>
            <div class="admin-table-wrapper">
                <?php if($admins_result && $admins_result->num_rows > 0): ?>
                    <table class="admin-data-table">
                        <thead>
                            <tr>
                                <th>নাম</th>
                                <th>ভূমিকা</th>
                                <th>শাখা</th>
                                <th>স্ট্যাটাস</th>
                                <th>অ্যাকশন</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($admin = $admins_result->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div class="admin-info">
                                        <span class="admin-name">👤 <?= htmlspecialchars($admin['full_name']) ?></span>
                                    </div>
                                </td>
                                <td>
                                    <span class="admin-role"><?= htmlspecialchars($admin['role']) ?></span>
                                </td>
                                <td>
                                    <span class="branch-badge">🏢 <?= htmlspecialchars($admin['branch_name'] ?? 'N/A') ?></span>
                                </td>
                                <td>
                                    <span class="status-badge <?= $admin['is_active'] ? 'active' : 'inactive' ?>">
                                        <?= $admin['is_active'] ? 'সক্রিয়' : 'নিষ্ক্রিয়' ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($admin['id'] !== $super_admin_id): ?>
                                        <?php if ($admin['is_active']): ?>
                                            <a href="manage_admins.php?user_id=<?= $admin['id'] ?>&toggle_active=0" class="action-btn deactivate" onclick="return confirm('আপনি কি এই অ্যাডমিনকে নিষ্ক্রিয় করতে চান?')">
                                                নিষ্ক্রিয়
                                            </a>
                                        <?php else: ?>
                                            <a href="manage_admins.php?user_id=<?= $admin['id'] ?>&toggle_active=1" class="action-btn activate" onclick="return confirm('আপনি কি এই অ্যাডমিনকে সক্রিয় করতে চান?')">
                                                সক্রিয়
                                            </a>
                                        <?php endif; ?>
                                        <a href="manage_admins.php?action=delete&admin_id=<?= $admin['id'] ?>" class="action-btn delete-btn" onclick="return confirm('আপনি কি নিশ্চিত? এই অ্যাডমিনকে হাসপাতাল থেকে মুছে ফেলা হবে (Soft Delete)।')">
                                            🗑️
                                        </a>
                                    <?php else: ?>
                                        <span style="color: #95a5a6; font-size: 13px;">(আপনি)</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">👥</div>
                        <h3>কোনো অ্যাডমিন নেই</h3>
                        <p>এই হাসপাতালে কোনো অ্যাডমিন নিযুক্ত নেই।</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Deleted Admins Section -->
        <?php if ($deleted_admins_count > 0): ?>
        <div class="admin-table-card" style="margin-top: 24px; border-left: 4px solid #f44336;">
            <div class="admin-table-header" style="background: linear-gradient(135deg, #eb3349 0%, #f45c43 100%);">
                <h3>🗑️ মুছে ফেলা অ্যাডমিন</h3>
                <span class="admin-count"><?= $deleted_admins_count ?> জন</span>
            </div>
            <div class="admin-table-wrapper">
                <table class="admin-data-table">
                    <thead>
                        <tr>
                            <th>নাম</th>
                            <th>ভূমিকা</th>
                            <th>শাখা</th>
                            <th>মুছেছেন</th>
                            <th>মুছার তারিখ</th>
                            <th>অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($del = $deleted_admins->fetch_assoc()): ?>
                        <tr style="opacity: 0.7;">
                            <td>
                                <div class="admin-info">
                                    <span class="admin-name">👤 <?= htmlspecialchars($del['full_name']) ?></span>
                                </div>
                            </td>
                            <td><span class="admin-role"><?= htmlspecialchars($del['role']) ?></span></td>
                            <td><span class="branch-badge">🏢 <?= htmlspecialchars($del['branch_name']) ?></span></td>
                            <td><?= htmlspecialchars($del['deleted_by_name'] ?? 'N/A') ?></td>
                            <td><?= date('d M, Y H:i', strtotime($del['deleted_at'])) ?></td>
                            <td>
                                <a href="manage_admins.php?action=restore&ba_id=<?= $del['ba_id'] ?>" class="action-btn activate" onclick="return confirm('পুনরুদ্ধার করতে চান?')">
                                    ♻️ পুনরুদ্ধার
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

    </section>
</div>

<?php include_once('includes/footer.php'); ?>
