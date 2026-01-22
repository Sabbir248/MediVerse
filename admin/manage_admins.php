<?php
include_once('includes/header.php');

if ($_SESSION['admin_user_role'] !== 'SuperHospitalAdmin') {
    echo "<p class='admin-content'>You do not have permission to access this page.</p>"; include_once('includes/footer.php'); exit();
}

$super_admin_id = $_SESSION['admin_user_id'];
$branch_id = $_SESSION['admin_branch_id'];
$error = ''; $success = ''; $new_admin_credentials = null;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$hospital_id_q = $conn->query("SELECT hospital_id FROM hospital_branches WHERE id = $branch_id");
$hospital_id = $hospital_id_q->fetch_assoc()['hospital_id'];

// --- Handle New Admin Creation (FINAL & CORRECTED LOGIC) ---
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

            // Step 2: Assign the new admin to the selected branch in the `branch_admins` table
            $stmt_assign = $conn->prepare("INSERT INTO branch_admins (branch_id, user_id, role) VALUES (?, ?, ?)");
            $stmt_assign->bind_param("iis", $branch_to_assign, $new_admin_id, $role);
            $stmt_assign->execute();
            
            $conn->commit();
            $success = "নতুন {$role} অ্যাকাউন্ট সফলভাবে তৈরি এবং শাখায় নিযুক্ত করা হয়েছে।";
            $new_admin_credentials = ['email' => $email, 'password' => $generated_password, 'role' => $role];

        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            if ($e->getCode() == 1062) { // Duplicate entry
                if (strpos($e->getMessage(), 'email') || strpos($e->getMessage(), 'phone')) { $error = "এই ইমেইল বা ফোন নম্বরটি ইতিমধ্যে ব্যবহৃত হয়েছে।"; } 
                elseif (strpos($e->getMessage(), 'branch_user_unique')) { $error = "এই অ্যাডমিন ইতিমধ্যে এই শাখায় নিযুক্ত আছেন।"; }
                else { $error = 'একটি ডুপ্লিকেট তথ্য পাওয়া গেছে।'; }
            } else { $error = "একটি ত্রুটি ঘটেছে: " . $e->getMessage(); }
        }
    }
}
// --- Handle Activate/Deactivate action (remains the same) ---
elseif (isset($_GET['toggle_active']) && isset($_GET['user_id'])) {
    // ...
}

// Fetch data for the page
$branches_result = $conn->query("SELECT id, branch_name FROM hospital_branches WHERE hospital_id = $hospital_id");
$admins_result = $conn->query("SELECT u.id, u.full_name, u.role, u.is_active, hb.branch_name FROM users u JOIN branch_admins ba ON u.id = ba.user_id JOIN hospital_branches hb ON ba.branch_id = hb.id WHERE hb.hospital_id = $hospital_id AND u.role IN ('SuperHospitalAdmin', 'SubHospitalAdmin', 'LabAdmin')");
?>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>অ্যাডমিন ম্যানেজমেন্ট</h1>
        <p>আপনার হাসপাতালের বিভিন্ন শাখার জন্য নতুন অ্যাডমিন তৈরি এবং তাদের অ্যাকাউন্ট পরিচালনা করুন।</p>
        
        <?php if($error): ?><p class="error-msg"><?= $error ?></p><?php endif; ?>
        <?php if(!empty($_GET['success'])): ?><p class="success-msg"><?= htmlspecialchars(urldecode($_GET['success'])) ?></p><?php endif; ?>
        <?php if($success): ?><p class="success-msg"><?= $success ?></p><?php endif; ?>

        <?php if($new_admin_credentials): ?>
            <div class="credentials-box">
                <h4>নতুন <?= htmlspecialchars($new_admin_credentials['role']) ?> অ্যাকাউন্টের তথ্য</h4>
                <p><strong>ইমেইল:</strong> <?= htmlspecialchars($new_admin_credentials['email']) ?></p>
                <p><strong>পাসওয়ার্ড:</strong> <strong style="color: #c0392b;"><?= htmlspecialchars($new_admin_credentials['password']) ?></strong></p>
            </div>
        <?php endif; ?>

        <div class="form-container">
            <h3>নতুন অ্যাডমিন যোগ করুন</h3>
            <form action="manage_admins.php" method="POST" class="data-form">
                <div class="form-row">
                    <div class="form-group"><label>পুরো নাম</label><input type="text" name="full_name" required></div>
                    <div class="form-group"><label>ভূমিকা (Role)</label><select name="role" required><option value="SubHospitalAdmin">সাব-অ্যাডমিন</option><option value="LabAdmin">ল্যাব অ্যাডমিন</option><option value="SuperHospitalAdmin">সুপার অ্যাডমিন</option></select></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>ইমেইল</label><input type="email" name="email" required></div>
                    <div class="form-group"><label>ফোন</label><input type="text" name="phone" required></div>
                </div>
                <div class="form-group">
                    <label>কোন শাখায় নিযুক্ত করবেন?</label>
                    <select name="branch_id" required>
                        <option value="">-- শাখা নির্বাচন করুন --</option>
                        <?php if($branches_result) { $branches_result->data_seek(0); while($branch = $branches_result->fetch_assoc()): ?>
                        <option value="<?= $branch['id'] ?>"><?= htmlspecialchars($branch['branch_name']) ?></option>
                        <?php endwhile; } ?>
                    </select>
                </div>
                <input type="hidden" name="password" value="auto">
                <div class="button-container"><button type="submit" name="add_admin" class="btn btn-primary-action">অ্যাডমিন তৈরি করুন</button></div>
            </form>
        </div>

        <div class="table-container">
             <h3>আপনার হাসপাতালের সকল অ্যাডমিন</h3>
             <table class="data-table">
                <thead><tr><th>নাম</th><th>ভূমিকা</th><th>নিযুক্ত শাখা</th><th>স্ট্যাটাস</th><th>অ্যাকশন</th></tr></thead>
                <tbody>
                    <?php if($admins_result && $admins_result->num_rows > 0): ?>
                        <?php while($admin = $admins_result->fetch_assoc()): ?>
                        <tr>
                            <td data-label="নাম"><?= htmlspecialchars($admin['full_name']) ?></td>
                            <td data-label="ভূমিকা"><?= htmlspecialchars($admin['role']) ?></td>
                            <td data-label="শাখা"><?= htmlspecialchars($admin['branch_name'] ?? 'N/A') ?></td>
                            <td data-label="স্ট্যাটাস"><span class="status-badge status-<?= $admin['is_active'] ? 'active' : 'inactive' ?>"><?= $admin['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                            <td data-label="অ্যাকশন">
                                <?php if ($admin['id'] !== $super_admin_id): ?>
                                    <?php if ($admin['is_active']): ?>
                                        <a href="manage_admins.php?user_id=<?= $admin['id'] ?>&toggle_active=0" class="btn-action btn-deactivate" onclick="return confirm('Deactivate?')">Deactivate</a>
                                    <?php else: ?>
                                        <a href="manage_admins.php?user_id=<?= $admin['id'] ?>&toggle_active=1" class="btn-action btn-activate" onclick="return confirm('Activate?')">Activate</a>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5">এই হাসপাতালে অন্য কোনো অ্যাডমিন নিযুক্ত নেই।</td></tr>
                    <?php endif; ?>
                </tbody>
             </table>
        </div>
    </section>
</div>
