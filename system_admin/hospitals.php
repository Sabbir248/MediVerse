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
$hospitals_list = $conn->query("SELECT h.*, COUNT(hb.id) AS branch_count FROM hospitals h LEFT JOIN hospital_branches hb ON h.id = hb.hospital_id GROUP BY h.id ORDER BY h.created_at DESC");
$upazilas = $conn->query("SELECT u.id, u.name as upazila_name, d.name as district_name FROM upazilas u JOIN districts d ON u.district_id = d.id ORDER BY d.name, u.name ASC");
?>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>হাসপাতাল ম্যানেজমেন্ট</h1>
        <p>নতুন হাসপাতাল এবং এর প্রধান শাখার জন্য একটি সুপার অ্যাডমিন অ্যাকাউন্ট একসাথে তৈরি করুন।</p>
        
        <?php if($error): ?><p class="error-msg"><?= $error ?></p><?php endif; ?>
        <?php if($success): ?><p class="success-msg"><?= $success ?></p><?php endif; ?>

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
                <fieldset><legend>প্রধান শাখার তথ্য</legend><div class="form-row"><div class="form-group"><label>শাখার নাম</label><input type="text" name="branch_name" placeholder="e.g., Main Branch" required></div><div class="form-group"><label>উপজেলা</label><select name="upazila_id" required><option value="">-- উপজেলা --</option><?php if ($upazilas) { $upazilas->data_seek(0); while($u = $upazilas->fetch_assoc()): ?><option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['upazila_name'] . ', ' . $u['district_name']) ?></option><?php endwhile; } ?></select></div></div><div class="form-group"><label>সম্পূর্ণ ঠিকানা</label><input type="text" name="address" required></div><div class="form-group"><label>হটলাইন</label><input type="text" name="hotline"></div></fieldset>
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
<style>.credentials-box{border:2px dashed var(--admin-success);padding:20px;margin-bottom:30px;border-radius:8px;background-color:#f0fff0}.credentials-box h4{margin-top:0}fieldset{border:1px solid #ddd;padding:20px;border-radius:8px;margin-bottom:20px}legend{font-weight:700;color:var(--admin-primary);padding:0 10px}</style>
<?php include_once('includes/footer.php'); ?>
