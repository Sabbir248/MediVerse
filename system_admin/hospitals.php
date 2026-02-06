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

        // Step 2: Create the main Hospital
        $stmt_hosp = $conn->prepare("INSERT INTO hospitals (name, hospital_type, license_number, status) VALUES (?, ?, ?, 'Active')");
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
// Handle Status Toggle
elseif (isset($_GET['action']) && isset($_GET['hospital_id'])) {
    $hospital_id_to_toggle = (int)$_GET['hospital_id'];
    $status = ($_GET['action'] === 'activate') ? 'Active' : 'Inactive';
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
.hospital-stat-card.government { background: linear-gradient(135deg, #3498db, #2980b9); }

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
        <div class="hospital-stat-cards">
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
                <thead><tr><th>হাসপাতালের নাম</th><th>লাইসেন্স</th><th>শাখা</th><th>তৈরির তারিখ</th><th>স্ট্যাটাস</th><th>অ্যাকশন</th></tr></thead>
                <tbody>
                    <?php if($hospitals_list && $hospitals_list->num_rows > 0): ?>
                        <?php while($h = $hospitals_list->fetch_assoc()): ?>
                        <tr>
                            <td data-label="নাম"><strong><?= htmlspecialchars($h['name']) ?></strong><small><?= $h['hospital_type'] ?></small></td>
                            <td data-label="লাইসেন্স"><?= htmlspecialchars($h['license_number']) ?></td>
                            <td data-label="শাখা"><?= $h['branch_count'] ?></td>
                            <td data-label="তারিখ"><?= date("d M, Y", strtotime($h['created_at'])) ?></td>
                            <td data-label="স্ট্যাটাস"><span class="status-badge status-<?= strtolower($h['status']) ?>"><?= $h['status'] ?></span></td>
                            <td data-label="অ্যাকশন">
                                <?php if ($h['status'] === 'Active'): ?>
                                    <a href="hospitals.php?hospital_id=<?= $h['id'] ?>&action=deactivate" class="btn-action btn-deactivate" onclick="return confirm('Are you sure?')">Deactivate</a>
                                <?php else: ?>
                                    <a href="hospitals.php?hospital_id=<?= $h['id'] ?>&action=activate" class="btn-action btn-activate" onclick="return confirm('Are you sure?')">Activate</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="7">কোনো হাসপাতাল পাওয়া যায়নি।</td></tr>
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
</script>

<?php include_once('includes/footer.php'); ?>
