<?php 
include_once('../includes/db_config.php');
include_once('includes/header.php');

if ($_SESSION['admin_user_role'] !== 'SystemAdmin') {
    echo "<p class='admin-content'>Permission Denied.</p>"; include_once('includes/footer.php'); exit();
}

// Force mysqli to throw exceptions on error for robust error handling in try...catch block
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$error = ''; $success = ''; $new_admin_credentials = null;

// --- Handle New Hospital & Super Admin Creation ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_hospital'])) {
    $hospital_name = $_POST['hospital_name'];
    $hospital_type = $_POST['hospital_type'];
    $license_number = $_POST['license_number'];
    $branch_name = $_POST['branch_name'];
    $upazila_id = (int)$_POST['upazila_id'];
    $address = $_POST['address'];
    $hotline = $_POST['hotline'];
    $admin_full_name = $_POST['admin_full_name'];
    $admin_email = $_POST['admin_email'];
    $admin_phone = $_POST['admin_phone'];
    
    $generated_password = bin2hex(random_bytes(6));
    $password_hash = password_hash($generated_password, PASSWORD_BCRYPT);
    
    try {
        $conn->begin_transaction();

        // Step 1: Create the Super Admin User
        $stmt_user = $conn->prepare("INSERT INTO users (full_name, email, phone, password_hash, role, is_active) VALUES (?, ?, ?, ?, 'SuperHospitalAdmin', 1)");
        $stmt_user->bind_param("ssss", $admin_full_name, $admin_email, $admin_phone, $password_hash);
        $stmt_user->execute();
        $new_admin_user_id = $stmt_user->insert_id;

        // Step 2: Create the main Hospital (with 2-year license for Private hospitals)
        if ($hospital_type === 'Private') {
            $stmt_hosp = $conn->prepare("INSERT INTO hospitals (name, hospital_type, license_number, license_expiry_date, status) VALUES (?, ?, ?, DATE_ADD(CURDATE(), INTERVAL 2 YEAR), 'Active')");
        } else {
            $stmt_hosp = $conn->prepare("INSERT INTO hospitals (name, hospital_type, license_number, status) VALUES (?, ?, ?, 'Active')");
        }
        $stmt_hosp->bind_param("sss", $hospital_name, $hospital_type, $license_number);
        $stmt_hosp->execute();
        $new_hospital_id = $stmt_hosp->insert_id;

        // Step 3: Create the Main Branch
        $stmt_branch = $conn->prepare("INSERT INTO hospital_branches (hospital_id, branch_name, upazila_id, address, hotline, is_main_branch, status) VALUES (?, ?, ?, ?, ?, 1, 'Active')");
        $stmt_branch->bind_param("isiss", $new_hospital_id, $branch_name, $upazila_id, $address, $hotline);
        $stmt_branch->execute();
        $new_branch_id = $stmt_branch->insert_id;
        
        // Step 4: Assign the new Super Admin to the new main branch
        $stmt_assign = $conn->prepare("INSERT INTO branch_admins (branch_id, user_id, role) VALUES (?, ?, 'SuperHospitalAdmin')");
        $stmt_assign->bind_param("ii", $new_branch_id, $new_admin_user_id);
        $stmt_assign->execute();

        $conn->commit();
        $success = "নতুন হাসপাতাল এবং এর সুপার অ্যাডমিন অ্যাকাউন্ট সফলভাবে তৈরি করা হয়েছে।";
        $new_admin_credentials = ['email' => $admin_email, 'password' => $generated_password];

    } catch (mysqli_sql_exception $e) {
        $conn->rollback();
        // Provide specific, user-friendly error messages for duplicate entries
        if ($e->getCode() == 1062) { // 1062 is the error code for duplicate entry
            $message = $e->getMessage();
            if (strpos($message, 'license_number')) {
                $error = 'এই লাইসেন্স নম্বরটি (' . htmlspecialchars($license_number) . ') ইতিমধ্যে ব্যবহৃত হয়েছে।';
            } elseif (strpos($message, 'email')) {
                $error = 'অ্যাডমিনের ইমেইলটি (' . htmlspecialchars($admin_email) . ') ইতিমধ্যে ব্যবহৃত হয়েছে।';
            } elseif (strpos($message, 'phone')) {
                $error = 'অ্যাডমিনের ফোন নম্বরটি (' . htmlspecialchars($admin_phone) . ') ইতিমধ্যে ব্যবহৃত হয়েছে।';
            } else {
                $error = 'একটি ডুপ্লিকেট তথ্য পাওয়া গেছে। অনুগ্রহ করে সকল তথ্য যাচাই করুন।';
            }
        } else {
            $error = "একটি অপ্রত্যাশিত ডেটাবেস ত্রুটি ঘটেছে।";
        }
    }
}
// Handle License Renewal
elseif ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['renew_license'])) {
    $hospital_id_to_renew = (int)$_POST['hospital_id'];
    $new_expiry_date = $_POST['new_expiry_date'];
    
    // Validate date
    if (!empty($new_expiry_date) && strtotime($new_expiry_date) > time()) {
        try {
            $conn->begin_transaction();
            
            // Update hospital: set new expiry date and reactivate
            $stmt = $conn->prepare("UPDATE hospitals SET license_expiry_date = ?, status = 'Active' WHERE id = ?");
            $stmt->bind_param("si", $new_expiry_date, $hospital_id_to_renew);
            $stmt->execute();
            
            // Reactivate all branches
            $stmt_branch = $conn->prepare("UPDATE hospital_branches SET status = 'Active' WHERE hospital_id = ? AND deleted_at IS NULL");
            $stmt_branch->bind_param("i", $hospital_id_to_renew);
            $stmt_branch->execute();
            
            // Clear notification history for fresh tracking
            $stmt_clear = $conn->prepare("DELETE FROM license_notifications WHERE hospital_id = ?");
            $stmt_clear->bind_param("i", $hospital_id_to_renew);
            $stmt_clear->execute();
            
            // Send reactivation notification to Super Admin(s)
            $admin_stmt = $conn->prepare("
                SELECT u.id AS user_id FROM users u
                JOIN branch_admins ba ON u.id = ba.user_id
                JOIN hospital_branches hb ON ba.branch_id = hb.id
                WHERE hb.hospital_id = ? AND u.role = 'SuperHospitalAdmin' AND hb.deleted_at IS NULL
            ");
            $admin_stmt->bind_param("i", $hospital_id_to_renew);
            $admin_stmt->execute();
            $admins = $admin_stmt->get_result();
            
            $reactivation_msg = "আপনার হাসপাতালের লাইসেন্স নবায়ন করা হয়েছে। নতুন মেয়াদ: " . date('d M, Y', strtotime($new_expiry_date)) . "। সিস্টেম অ্যাক্সেস পুনরায় সক্রিয় করা হয়েছে।";
            while ($admin = $admins->fetch_assoc()) {
                $notif_stmt = $conn->prepare("INSERT INTO notifications (user_id, message, is_read, created_at) VALUES (?, ?, 0, NOW())");
                $notif_stmt->bind_param("is", $admin['user_id'], $reactivation_msg);
                $notif_stmt->execute();
            }
            
            $conn->commit();
            $success = "হাসপাতালের লাইসেন্স সফলভাবে নবায়ন করা হয়েছে। নতুন মেয়াদ: " . date('d M, Y', strtotime($new_expiry_date));
        } catch (Exception $e) {
            $conn->rollback();
            $error = "লাইসেন্স নবায়নে সমস্যা হয়েছে: " . $e->getMessage();
        }
    } else {
        $error = "অনুগ্রহ করে একটি বৈধ ভবিষ্যত তারিখ নির্বাচন করুন।";
    }
}
// Handle Status Toggle
elseif (isset($_GET['action']) && isset($_GET['hospital_id'])) {
    $hospital_id_to_toggle = (int)$_GET['hospital_id'];
    $action = $_GET['action'];
    
    if ($action === 'activate') {
        $status = 'Active';
        // Also reactivate branches when activating
        $stmt_b = $conn->prepare("UPDATE hospital_branches SET status = 'Active' WHERE hospital_id = ? AND deleted_at IS NULL");
        $stmt_b->bind_param("i", $hospital_id_to_toggle);
        $stmt_b->execute();
    } else {
        $status = 'Inactive';
    }
    $stmt = $conn->prepare("UPDATE hospitals SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $hospital_id_to_toggle);
    $stmt->execute();
    header("Location: hospitals.php"); exit();
}

// Fetch data for forms and tables
$hospitals_stmt = $conn->prepare("SELECT h.id, h.name, h.hospital_type, h.license_number, h.license_expiry_date, h.status, h.created_at, h.branch_count FROM vw_active_hospitals h ORDER BY h.created_at DESC");
$hospitals_stmt->execute();
$hospitals_list = $hospitals_stmt->get_result();
$divisions_stmt = $conn->prepare("SELECT id, name FROM divisions ORDER BY name ASC");
$divisions_stmt->execute();
$divisions = $divisions_stmt->get_result();

// Get hospital stats
$stat_sql = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'Active' THEN 1 ELSE 0 END) as active,
    SUM(CASE WHEN status = 'Inactive' THEN 1 ELSE 0 END) as inactive,
    SUM(CASE WHEN status = 'LicenseExpired' THEN 1 ELSE 0 END) as license_expired,
    SUM(CASE WHEN hospital_type = 'Government' THEN 1 ELSE 0 END) as government,
    SUM(CASE WHEN hospital_type = 'Private' THEN 1 ELSE 0 END) as private
    FROM hospitals WHERE deleted_at IS NULL";
$stats = $conn->query($stat_sql)->fetch_assoc();
?>

<style>
/* Hospital Stats Cards */
.hospital-stat-cards {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
    margin-bottom: 25px;
}
.hospital-stat-card {
    color: white;
    padding: 20px;
    border-radius: 10px;
    text-align: center;
}
.hospital-stat-card .number {
    font-size: 28px;
    font-weight: bold;
}
.hospital-stat-card.total { background: linear-gradient(135deg, #667eea, #764ba2); }
.hospital-stat-card.active { background: linear-gradient(135deg, #27ae60, #2ecc71); }
.hospital-stat-card.inactive { background: linear-gradient(135deg, #e74c3c, #c0392b); }
.hospital-stat-card.license-expired { background: linear-gradient(135deg, #e67e22, #d35400); }
.hospital-stat-card.government { background: linear-gradient(135deg, #3498db, #2980b9); }

/* License badges */
.license-badge { display: inline-block; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 600; }
.license-badge.valid { background: #d4edda; color: #155724; }
.license-badge.warning { background: #fff3cd; color: #856404; }
.license-badge.expired { background: #f8d7da; color: #721c24; }
.license-badge.na { background: #e9ecef; color: #6c757d; }

/* Renewal Modal */
.modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; justify-content: center; align-items: center; }
.modal-overlay.active { display: flex; }
.modal-box { background: #fff; padding: 30px; border-radius: 12px; max-width: 450px; width: 90%; box-shadow: 0 10px 40px rgba(0,0,0,0.2); }
.modal-box h3 { margin-top: 0; color: #2c3e50; }
.modal-box .form-group { margin-bottom: 15px; }
.modal-box .form-group label { display: block; margin-bottom: 5px; font-weight: 600; color: #555; }
.modal-box .form-group input { width: 100%; padding: 10px; border: 2px solid #ddd; border-radius: 8px; font-size: 14px; }
.modal-box .btn-row { display: flex; gap: 10px; justify-content: flex-end; }
.btn-renew { background: linear-gradient(135deg, #27ae60, #2ecc71); color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-weight: 600; }
.btn-cancel-modal { background: #95a5a6; color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-weight: 600; }

/* Responsive */
@media (max-width: 1024px) {
    .hospital-stat-cards { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 576px) {
    .hospital-stat-cards { grid-template-columns: 1fr !important; }
    .hospital-stat-card { padding: 15px; }
    .hospital-stat-card .number { font-size: 22px; }
    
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
    }
    .data-table td {
        display: block !important;
        padding: 12px 10px !important;
        border: none !important;
        border-bottom: 1px solid #f0f0f0 !important;
        text-align: left !important;
        font-size: 14px !important;
    }
    .data-table td:last-child { border-bottom: none !important; }
    .data-table td::before {
        content: attr(data-label) !important;
        font-weight: 700 !important;
        color: #667eea !important;
        display: block !important;
        margin-bottom: 8px !important;
        font-size: 12px !important;
        text-transform: uppercase !important;
    }
    .btn-action { padding: 10px 16px !important; font-size: 13px !important; margin: 3px !important; display: inline-block !important; }
}
</style>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    
    <section class="admin-content">
        <h1>🏥 হাসপাতাল ম্যানেজমেন্ট</h1>
        <p>নতুন হাসপাতাল এবং এর প্রধান শাখার জন্য একটি সুপার অ্যাডমিন অ্যাকাউন্ট একসাথে তৈরি করুন।</p>
        
        <?php if($error): ?><p class="error-msg"><?= $error ?></p><?php endif; ?>
        <?php if($success): ?><p class="success-msg"><?= $success ?></p><?php endif; ?>

        <!-- Stats Cards -->
        <div class="hospital-stat-cards" style="grid-template-columns: repeat(5, 1fr);">
            <div class="hospital-stat-card total">
                <div class="number"><?= $stats['total'] ?? 0 ?></div>
                <div>মোট হাসপাতাল</div>
            </div>
            <div class="hospital-stat-card active">
                <div class="number"><?= $stats['active'] ?? 0 ?></div>
                <div>অ্যাক্টিভ</div>
            </div>
            <div class="hospital-stat-card inactive">
                <div class="number"><?= $stats['inactive'] ?? 0 ?></div>
                <div>নিষ্ক্রিয়</div>
            </div>
            <div class="hospital-stat-card license-expired">
                <div class="number"><?= $stats['license_expired'] ?? 0 ?></div>
                <div>লাইসেন্স মেয়াদোত্তীর্ণ</div>
            </div>
            <div class="hospital-stat-card government">
                <div class="number"><?= $stats['government'] ?? 0 ?></div>
                <div>সরকারি</div>
            </div>
        </div>

        <?php if($new_admin_credentials): ?>
            <div class="credentials-box">
                <h4>নতুন সুপার অ্যাডমিন অ্যাকাউন্টের তথ্য</h4>
                <p><strong>ইমেইল:</strong> <?= htmlspecialchars($new_admin_credentials['email']) ?></p>
                <p><strong>পাসওয়ার্ড:</strong> <strong style="color: #c0392b;"><?= htmlspecialchars($new_admin_credentials['password']) ?></strong></p>
            </div>
        <?php endif; ?>

        <div class="form-container">
            <h3>নতুন হাসপাতাল এবং অ্যাডমিন যোগ করুন</h3>
            <form action="hospitals.php" method="POST" class="data-form">
                <fieldset><legend>হাসপাতালের তথ্য</legend><div class="form-row"><div class="form-group"><label>হাসপাতালের নাম</label><input type="text" name="hospital_name" required></div><div class="form-group"><label>ধরণ</label><select name="hospital_type" required><option value="Government">সরকারি</option><option value="Private">বেসরকারি</option></select></div><div class="form-group"><label>লাইসেন্স নম্বর</label><input type="text" name="license_number" required></div></div></fieldset>
                <fieldset><legend>প্রধান শাখার তথ্য</legend><div class="form-row"><div class="form-group"><label>শাখার নাম</label><input type="text" name="branch_name" placeholder="e.g., Main Branch" required></div><div class="form-group"><label>বিভাগ</label><select name="division_id" id="division_id" required><option value="">-- বিভাগ নির্বাচন করুন --</option><?php if ($divisions) { $divisions->data_seek(0); while($d = $divisions->fetch_assoc()): ?><option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['name']) ?></option><?php endwhile; } ?></select></div></div><div class="form-row"><div class="form-group"><label>জেলা</label><select name="district_id" id="district_id" required disabled><option value="">-- প্রথমে বিভাগ নির্বাচন করুন --</option></select></div><div class="form-group"><label>উপজেলা</label><select name="upazila_id" id="upazila_id" required disabled><option value="">-- প্রথমে জেলা নির্বাচন করুন --</option></select></div></div><div class="form-group"><label>সম্পূর্ণ ঠিকানা</label><input type="text" name="address" required></div><div class="form-group"><label>হটলাইন</label><input type="text" name="hotline"></div></fieldset>
                <fieldset><legend>সুপার অ্যাডমিনের তথ্য</legend><div class="form-row"><div class="form-group"><label>অ্যাডমিনের পুরো নাম</label><input type="text" name="admin_full_name" required></div><div class="form-group"><label>অ্যাডমিনের ইমেইল</label><input type="email" name="admin_email" required></div><div class="form-group"><label>অ্যাডমিনের ফোন</label><input type="text" name="admin_phone" required></div></div></fieldset>
                <div class="button-container"><button type="submit" name="add_hospital" class="btn btn-primary-action">হাসপাতাল ও অ্যাডমিন তৈরি করুন</button></div>
            </form>
        </div>

        <div class="table-container">
             <h3>নিবন্ধিত সকল হাসপাতাল</h3>
             <table class="data-table">
                <thead><tr><th>হাসপাতালের নাম</th><th>লাইসেন্স নম্বর</th><th>লাইসেন্স মেয়াদ</th><th>শাখা</th><th>তৈরির তারিখ</th><th>স্ট্যাটাস</th><th>অ্যাকশন</th></tr></thead>
                <tbody>
                    <?php if($hospitals_list && $hospitals_list->num_rows > 0): ?>
                        <?php while($h = $hospitals_list->fetch_assoc()): 
                            $license_class = 'na';
                            $license_text = 'N/A';
                            if (!empty($h['license_expiry_date'])) {
                                $expiry = strtotime($h['license_expiry_date']);
                                $days_left = (int)((($expiry - strtotime(date('Y-m-d'))) / 86400));
                                if ($days_left < 0) {
                                    $license_class = 'expired';
                                    $license_text = date('d M, Y', $expiry) . ' (মেয়াদোত্তীর্ণ)';
                                } elseif ($days_left <= 30) {
                                    $license_class = 'warning';
                                    $license_text = date('d M, Y', $expiry) . ' (' . $days_left . ' দিন বাকি)';
                                } else {
                                    $license_class = 'valid';
                                    $license_text = date('d M, Y', $expiry);
                                }
                            }
                            $status_labels = ['Active' => 'Active', 'Inactive' => 'Inactive', 'LicenseExpired' => 'লাইসেন্স মেয়াদোত্তীর্ণ'];
                        ?>
                        <tr>
                            <td data-label="নাম"><strong><?= htmlspecialchars($h['name']) ?></strong><small><?= $h['hospital_type'] ?></small></td>
                            <td data-label="লাইসেন্স নম্বর"><?= htmlspecialchars($h['license_number']) ?></td>
                            <td data-label="লাইসেন্স মেয়াদ"><span class="license-badge <?= $license_class ?>"><?= $license_text ?></span></td>
                            <td data-label="শাখা"><?= $h['branch_count'] ?></td>
                            <td data-label="তারিখ"><?= date("d M, Y", strtotime($h['created_at'])) ?></td>
                            <td data-label="স্ট্যাটাস"><span class="status-badge status-<?= strtolower($h['status']) ?>"><?= $status_labels[$h['status']] ?? $h['status'] ?></span></td>
                            <td data-label="অ্যাকশন">
                                <?php if ($h['status'] === 'Active'): ?>
                                    <a href="hospitals.php?hospital_id=<?= $h['id'] ?>&action=deactivate" class="btn-action btn-deactivate" onclick="return confirm('Are you sure?')" style="margin-bottom:5px;display:inline-block;">Deactivate</a>
                                <?php elseif ($h['status'] === 'LicenseExpired'): ?>
                                    <button class="btn-action btn-activate" onclick="openRenewModal(<?= $h['id'] ?>, '<?= htmlspecialchars($h['name']) ?>')" style="margin-bottom:5px;">🔑 লাইসেন্স নবায়ন</button>
                                <?php else: ?>
                                    <a href="hospitals.php?hospital_id=<?= $h['id'] ?>&action=activate" class="btn-action btn-activate" onclick="return confirm('Are you sure?')" style="margin-bottom:5px;display:inline-block;">Activate</a>
                                <?php endif; ?>
                                <?php if ($h['hospital_type'] === 'Private' && $h['status'] === 'Active'): ?>
                                    <button class="btn-action" style="background:#3498db;color:#fff;border:none;cursor:pointer;" onclick="openRenewModal(<?= $h['id'] ?>, '<?= htmlspecialchars($h['name']) ?>')">🔑 নবায়ন</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="7">কোনো হাসপাতাল পাওয়া যায়নি।</td></tr>
                    <?php endif; ?>
                </tbody>
             </table>
        </div>
    </section>
</div>
<style>
.credentials-box{border:2px dashed var(--admin-success);padding:20px;margin-bottom:30px;border-radius:8px;background-color:#f0fff0}
.credentials-box h4{margin-top:0}
fieldset{border:1px solid #ddd;padding:20px;border-radius:8px;margin-bottom:20px}
legend{font-weight:700;color:var(--admin-primary);padding:0 10px}

@media (max-width: 992px) {
    .form-row { grid-template-columns: 1fr 1fr !important; }
}
@media (max-width: 768px) {
    .form-row { grid-template-columns: 1fr !important; }
}
</style>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const divisionSelect = document.getElementById('division_id');
    const districtSelect = document.getElementById('district_id');
    const upazilaSelect = document.getElementById('upazila_id');

    divisionSelect.addEventListener('change', function() {
        const divisionId = this.value;
        districtSelect.innerHTML = '<option value="">-- জেলা নির্বাচন করুন --</option>';
        upazilaSelect.innerHTML = '<option value="">-- প্রথমে জেলা নির্বাচন করুন --</option>';
        districtSelect.disabled = true;
        upazilaSelect.disabled = true;

        if (divisionId) {
            fetch(`../ajax_handler.php?action=get_districts&division_id=${divisionId}`)
                .then(response => response.json())
                .then(data => {
                    data.forEach(district => {
                        const option = document.createElement('option');
                        option.value = district.id;
                        option.textContent = district.name;
                        districtSelect.appendChild(option);
                    });
                    districtSelect.disabled = false;
                });
        }
    });

    districtSelect.addEventListener('change', function() {
        const districtId = this.value;
        upazilaSelect.innerHTML = '<option value="">-- উপজেলা নির্বাচন করুন --</option>';
        upazilaSelect.disabled = true;

        if (districtId) {
            fetch(`../ajax_handler.php?action=get_upazilas&district_id=${districtId}`)
                .then(response => response.json())
                .then(data => {
                    data.forEach(upazila => {
                        const option = document.createElement('option');
                        option.value = upazila.id;
                        option.textContent = upazila.name;
                        upazilaSelect.appendChild(option);
                    });
                    upazilaSelect.disabled = false;
                });
        }
    });
});

    // --- License Renewal Modal ---
    function openRenewModal(hospitalId, hospitalName) {
        document.getElementById('renew_hospital_id').value = hospitalId;
        document.getElementById('renew_hospital_name').textContent = hospitalName;
        // Default to 2 years from today
        const today = new Date();
        today.setFullYear(today.getFullYear() + 2);
        document.getElementById('new_expiry_date').value = today.toISOString().split('T')[0];
        document.getElementById('renewModal').classList.add('active');
    }
    function closeRenewModal() {
        document.getElementById('renewModal').classList.remove('active');
    }

</script>

<!-- License Renewal Modal -->
<div class="modal-overlay" id="renewModal">
    <div class="modal-box">
        <h3>🔑 লাইসেন্স নবায়ন</h3>
        <p>হাসপাতাল: <strong id="renew_hospital_name"></strong></p>
        <form action="hospitals.php" method="POST">
            <input type="hidden" name="renew_license" value="1">
            <input type="hidden" name="hospital_id" id="renew_hospital_id" value="">
            <div class="form-group">
                <label>নতুন লাইসেন্স মেয়াদ তারিখ</label>
                <input type="date" name="new_expiry_date" id="new_expiry_date" required min="<?= date('Y-m-d', strtotime('+1 day')) ?>">
            </div>
            <div class="btn-row">
                <button type="button" class="btn-cancel-modal" onclick="closeRenewModal()">বাতিল</button>
                <button type="submit" class="btn-renew">✅ লাইসেন্স নবায়ন করুন</button>
            </div>
        </form>
    </div>
</div>

<style>
/* Modal Styles */
.modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; display: none; justify-content: center; align-items: center; }
.modal-overlay.active { display: flex; }
.modal-box { background: #fff; padding: 25px; border-radius: 10px; width: 400px; max-width: 90%; box-shadow: 0 5px 15px rgba(0,0,0,0.3); animation: slideIn 0.3s ease; }
.modal-box h3 { margin-top: 0; color: #333; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px; margin-bottom: 20px; }
.btn-row { display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; }
.btn-renew { background: #27ae60; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; font-weight: 600; }
.btn-cancel-modal { background: #e74c3c; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; }
@keyframes slideIn { from { transform: translateY(-20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
</style>

<?php include_once('includes/footer.php'); ?>
