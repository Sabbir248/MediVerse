<?php 
include_once('../includes/db_config.php');
include_once('includes/header.php');

// Security Check: Only System Admins can access this page.
if ($_SESSION['admin_user_role'] !== 'SystemAdmin') {
    echo "<p class='admin-content'>Permission Denied.</p>"; 
    include_once('includes/footer.php'); 
    exit();
}

$error = ''; $success = '';

// --- Handle Create New System Admin ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_system_admin'])) {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    
    // Validation
    if (empty($full_name) || empty($email) || empty($phone)) {
        $error = "সকল প্রয়োজনীয় তথ্য পূরণ করুন।";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "সঠিক ইমেইল ঠিকানা দিন।";
    } else {
        // Check if email already exists
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check_stmt->bind_param("s", $email);
        $check_stmt->execute();
        if ($check_stmt->get_result()->num_rows > 0) {
            $error = "এই ইমেইল ইতিমধ্যে ব্যবহৃত হয়েছে।";
        } else {
            // Auto-generate password (12 characters)
            $password = bin2hex(random_bytes(6)); // 12 characters hex
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert new user with SystemAdmin role
            $insert_stmt = $conn->prepare("INSERT INTO users (full_name, email, phone, password_hash, role, is_active) VALUES (?, ?, ?, ?, 'SystemAdmin', 1)");
            $insert_stmt->bind_param("ssss", $full_name, $email, $phone, $hashed_password);
            
            if ($insert_stmt->execute()) {
                $new_user_id = $conn->insert_id;
                $success = "নতুন সিস্টেম অ্যাডমিন সফলভাবে তৈরি হয়েছে!<br><br>
                            <strong>আইডি:</strong> {$new_user_id}<br>
                            <strong>নাম:</strong> {$full_name}<br>
                            <strong>ইমেইল:</strong> {$email}<br>
                            <strong>ফোন:</strong> {$phone}<br>
                            <strong>পাসওয়ার্ড:</strong> <code style='background: #f0f0f0; padding: 3px 8px; border-radius: 4px; font-size: 16px;'>{$password}</code><br>
                            <small style='color: #e74c3c;'>(এই পাসওয়ার্ডটি সেভ করুন। পরবর্তীতে দেখা যাবে না!)</small>";
            } else {
                $error = "ব্যবহারকারী তৈরি করতে ব্যর্থ হয়েছে।";
            }
        }
    }
}

// --- Handle User Role & Assignment Update from Modal ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_user'])) {
    $user_id = (int)$_POST['user_id'];
    $new_role = $_POST['role'];
    $allowed_roles = ['Patient', 'Doctor', 'Technician', 'HospitalAdmin', 'SuperHospitalAdmin', 'LabAdmin', 'SystemAdmin'];

    // Prevent SystemAdmin from demoting themselves
    if ($user_id === $_SESSION['admin_user_id'] && $new_role !== 'SystemAdmin') {
        $error = "আপনি নিজের ভূমিকা পরিবর্তন করতে পারবেন না।";
    } elseif (in_array($new_role, $allowed_roles)) {
        $conn->begin_transaction();
        try {
            // Update the user's role first
            $stmt_role = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
            $stmt_role->bind_param("si", $new_role, $user_id);
            $stmt_role->execute();

            // Handle role-specific assignments
            if (in_array($new_role, ['HospitalAdmin', 'SuperHospitalAdmin', 'LabAdmin'])) {
                $branch_id = (int)$_POST['branch_id'];
                if (empty($branch_id)) throw new Exception("অনুগ্রহ করে হাসপাতাল/ল্যাব শাখা নির্বাচন করুন।");
                
                // First, remove this user from any other branch they might be admin of
                $stmt_remove = $conn->prepare("DELETE FROM branch_admins WHERE user_id = ?");
                $stmt_remove->bind_param("i", $user_id);
                $stmt_remove->execute();
                
                // Then, assign them to the new branch
                $stmt_branch = $conn->prepare("INSERT INTO branch_admins (branch_id, user_id, role) VALUES (?, ?, ?)");
                $stmt_branch->bind_param("iis", $branch_id, $user_id, $new_role);
                $stmt_branch->execute();
            } 
            elseif ($new_role === 'Doctor') {
                $spec_id = (int)$_POST['specialization_id'];
                $qualifications = trim($_POST['qualifications_doc']);
                if (empty($spec_id) || empty($qualifications)) throw new Exception("অনুগ্রহ করে বিশেষজ্ঞতা এবং ডিগ্রী পূরণ করুন।");

                $stmt_doctor = $conn->prepare("INSERT INTO doctors (user_id, specialization_id, qualifications) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE specialization_id = VALUES(specialization_id), qualifications = VALUES(qualifications)");
                $stmt_doctor->bind_param("iis", $user_id, $spec_id, $qualifications);
                $stmt_doctor->execute();
            }
            elseif ($new_role === 'Technician') {
                $qualifications = trim($_POST['qualifications_tech']);
                if (empty($qualifications)) throw new Exception("অনুগ্রহ করে টেকনিশিয়ানের ডিগ্রী পূরণ করুন।");

                $stmt_tech = $conn->prepare("INSERT INTO lab_technicians (user_id, qualifications, status) VALUES (?, ?, 'Pending') ON DUPLICATE KEY UPDATE qualifications = VALUES(qualifications)");
                $stmt_tech->bind_param("is", $user_id, $qualifications);
                $stmt_tech->execute();
            }
            
            $conn->commit();
            $success = "ব্যবহারকারীর তথ্য সফলভাবে আপডেট করা হয়েছে।";

        } catch (Exception $e) {
            $conn->rollback();
            $error = $e->getMessage();
        }
    } else {
        $error = "অবৈধ ভূমিকা।";
    }
}

// Fetch data for the page
$system_admins_stmt = $conn->prepare("SELECT id, full_name, email, phone, is_active FROM users WHERE role = 'SystemAdmin' ORDER BY id DESC");
$system_admins_stmt->execute();
$system_admins = $system_admins_stmt->get_result();

$users_stmt = $conn->prepare("SELECT id, full_name, email, role FROM vw_active_users ORDER BY id DESC");
$users_stmt->execute();
$users_result = $users_stmt->get_result();

$branches_stmt = $conn->prepare("SELECT hb.id, h.name, hb.branch_name FROM hospital_branches hb JOIN hospitals h ON hb.hospital_id = h.id ORDER BY h.name, hb.branch_name ASC");
$branches_stmt->execute();
$branches = $branches_stmt->get_result();

$specializations_stmt = $conn->prepare("SELECT id, name_bn FROM specializations ORDER BY name_bn ASC");
$specializations_stmt->execute();
$specializations = $specializations_stmt->get_result();
?>

<style>
    .create-admin-section {
        background: white;
        border-radius: 16px;
        padding: 30px;
        margin-bottom: 30px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    }
    
    .create-admin-section h3 {
        margin-bottom: 25px;
        color: #2c3e50;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    
    .create-admin-section h3 i {
        color: #d32f2f;
    }
    
    .form-row {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 20px;
        margin-bottom: 20px;
    }
    
    .form-group {
        margin-bottom: 20px;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #2c3e50;
    }
    
    .form-group input {
        width: 100%;
        padding: 14px 18px;
        border: 2px solid #e0e0e0;
        border-radius: 12px;
        font-size: 16px;
        transition: all 0.3s;
    }
    
    .form-group input:focus {
        outline: none;
        border-color: #d32f2f;
        box-shadow: 0 0 0 4px rgba(211, 47, 47, 0.1);
    }
    
    .btn-submit {
        background: linear-gradient(135deg, #d32f2f, #b71c1c);
        color: white;
        border: none;
        padding: 16px 35px;
        border-radius: 12px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 10px;
        transition: all 0.3s;
    }
    
    .btn-submit:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(211, 47, 47, 0.35);
    }
    
    .success-box {
        background: linear-gradient(135deg, #d4edda, #c3e6cb);
        border: 1px solid #b1dfbb;
        border-radius: 12px;
        padding: 25px;
        margin-bottom: 25px;
        color: #155724;
    }
    
    .success-box strong {
        font-size: 18px;
        display: block;
        margin-bottom: 15px;
    }
    
    .error-box {
        background: linear-gradient(135deg, #f8d7da, #f5c6cb);
        border: 1px solid #f5c6cb;
        border-radius: 12px;
        padding: 15px 20px;
        margin-bottom: 25px;
        color: #721c24;
    }
    
    .password-display {
        background: #f8f9fa;
        padding: 15px 20px;
        border-radius: 8px;
        font-family: monospace;
        font-size: 20px;
        margin: 15px 0;
        border: 2px dashed #ddd;
    }
    
    .admin-list {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 20px;
        margin-top: 25px;
    }
    
    .admin-card {
        background: linear-gradient(135deg, #f8f9fa, #fff);
        border: 2px solid #eee;
        border-radius: 14px;
        padding: 20px;
        transition: all 0.3s;
    }
    
    .admin-card:hover {
        border-color: #d32f2f;
        box-shadow: 0 5px 20px rgba(211, 47, 47, 0.1);
    }
    
    .admin-card-header {
        display: flex;
        align-items: center;
        gap: 15px;
        margin-bottom: 15px;
    }
    
    .admin-avatar {
        width: 50px;
        height: 50px;
        background: linear-gradient(135deg, #d32f2f, #b71c1c);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 20px;
        font-weight: 700;
    }
    
    .admin-card-info h4 {
        margin: 0;
        color: #2c3e50;
        font-size: 16px;
    }
    
    .admin-card-info p {
        margin: 3px 0 0 0;
        color: #7f8c8d;
        font-size: 13px;
    }
    
    .admin-status {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }
    
    .admin-status.active {
        background: #d4edda;
        color: #155724;
    }
    
    .admin-status.inactive {
        background: #f8d7da;
        color: #721c24;
    }
    
    @media (max-width: 768px) {
        .form-row {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>সিস্টেম অ্যাডমিন ম্যানেজমেন্ট</h1>
        
        <?php if($error): ?>
            <div class="error-box"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
        <?php endif; ?>
        
        <?php if($success): ?>
            <div class="success-box">
                <i class="fas fa-check-circle" style="font-size: 24px;"></i>
                <?= $success ?>
            </div>
        <?php endif; ?>

        <!-- Create New System Admin Section -->
        <div class="create-admin-section">
            <h3><i class="fas fa-user-plus"></i> নতুন সিস্টেম অ্যাডমিন তৈরি করুন</h3>
            <p style="color: #666; margin-bottom: 20px;">নিচের তথ্য দিয়ে নতুন সিস্টেম অ্যাডমিন অ্যাকাউন্ট তৈরি করুন। পাসওয়ার্ড স্বয়ংক্রিয়ভাবে তৈরি হবে।</p>
            
            <form action="users.php" method="POST">
                <input type="hidden" name="create_system_admin" value="1">
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> পূর্ণ নাম</label>
                        <input type="text" name="full_name" placeholder="নাম লিখুন" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> ইমেইল</label>
                        <input type="email" name="email" placeholder="ইমেইল লিখুন" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> ফোন নম্বর</label>
                        <input type="tel" name="phone" placeholder="ফোন নম্বর লিখুন" required>
                    </div>
                </div>
                
                <button type="submit" class="btn-submit">
                    <i class="fas fa-plus-circle"></i> অ্যাডমিন তৈরি করুন
                </button>
            </form>
        </div>

        <!-- Existing System Admins List -->
        <div class="create-admin-section">
            <h3><i class="fas fa-users"></i> বিদ্যমান সিস্টেম অ্যাডমিন</h3>
            <?php if($system_admins && $system_admins->num_rows > 0): ?>
                <div class="admin-list">
                    <?php while($admin = $system_admins->fetch_assoc()): ?>
                        <div class="admin-card">
                            <div class="admin-card-header">
                                <div class="admin-avatar">
                                    <?php echo mb_substr($admin['full_name'], 0, 1); ?>
                                </div>
                                <div class="admin-card-info">
                                    <h4><?= htmlspecialchars($admin['full_name']) ?></h4>
                                    <p><?= htmlspecialchars($admin['email']) ?></p>
                                </div>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span class="admin-status <?php echo $admin['is_active'] == 1 ? 'active' : 'inactive'; ?>">
                                    <i class="fas fa-circle" style="font-size: 8px;"></i>
                                    <?php echo $admin['is_active'] == 1 ? 'Active' : 'Inactive'; ?>
                                </span>
                                <span style="color: #666; font-size: 13px;">
                                    <i class="fas fa-phone"></i> <?= htmlspecialchars($admin['phone']) ?>
                                </span>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p style="color: #999; text-align: center; padding: 30px;">
                    <i class="fas fa-user-slash" style="font-size: 40px; opacity: 0.3; display: block; margin-bottom: 10px;"></i>
                    কোনো সিস্টেম অ্যাডমিন নেই
                </p>
            <?php endif; ?>
        </div>

        <h2 style="margin: 30px 0 20px 0; color: #2c3e50;">সকল ব্যবহারকারী</h2>
        <p style="color: #666; margin-bottom: 20px;">সরাসরি ব্যবহারকারীর ভূমিকা এবং সংশ্লিষ্ট তথ্য পরিবর্তন করুন।</p>

        <div class="table-container">
             <table class="data-table">
                <thead><tr><th>ID</th><th>নাম</th><th>ইমেইল</th><th>ভূমিকা</th><th>অ্যাকশন</th></tr></thead>
                <tbody>
                    <?php if($users_result) { while($user = $users_result->fetch_assoc()): ?>
                    <tr>
                        <td data-label="ID"><?= $user['id'] ?></td>
                        <td data-label="নাম"><?= htmlspecialchars($user['full_name']) ?></td>
                        <td data-label="ইমেইল"><?= htmlspecialchars($user['email']) ?></td>
                        <td data-label="ভূমিকা"><?= htmlspecialchars($user['role']) ?></td>
                        <td data-label="অ্যাকশন">
                            <button class="btn-action btn-edit manage-user-btn" 
                                    data-userid="<?= $user['id'] ?>" 
                                    data-name="<?= htmlspecialchars($user['full_name'])?>"
                                    data-role="<?= $user['role'] ?>">
                                Manage
                            </button>
                        </td>
                    </tr>
                    <?php endwhile; } ?>
                </tbody>
             </table>
        </div>
    </section>
</div>

<!-- Manage User Modal -->
<div id="manage-user-modal" class="modal">
    <div class="modal-content">
        <span class="close-modal-btn">&times;</span>
        <h3>Manage User: <span id="modal-user-name"></span></h3>
        <form action="users.php" method="POST" class="data-form">
            <input type="hidden" name="user_id" id="modal-user-id">
            
            <div class="form-group">
                <label for="modal-role">ভূমিকা (Role)</label>
                <select name="role" id="modal-role" onchange="toggleExtraFields()">
                    <option value="Patient">Patient</option>
                    <option value="Doctor">Doctor</option>
                    <option value="Technician">Lab Technician</option>
                    <option value="SubHospitalAdmin">Sub Hospital Admin</option>
                    <option value="SuperHospitalAdmin">Super Hospital Admin</option>
                    <option value="LabAdmin">Lab Admin</option>
                    <option value="SystemAdmin">System Admin</option>
                </select>
            </div>

            <div id="doctor-fields" class="extra-fields" style="display:none;">
                <div class="form-group"><label>বিশেষত্ব</label><select name="specialization_id"><?php if($specializations) {$specializations->data_seek(0); while($spec = $specializations->fetch_assoc()): ?><option value="<?= $spec['id'] ?>"><?= htmlspecialchars($spec['name_bn'] ?? '') ?></option><?php endwhile;} ?></select></div>
                <div class="form-group"><label>ডিগ্রীসমূহ</label><input type="text" name="qualifications_doc" placeholder="e.g., MBBS, FCPS"></div>
            </div>

            <div id="technician-fields" class="extra-fields" style="display:none;">
                <div class="form-group"><label>ডিগ্রীসমূহ</label><input type="text" name="qualifications_tech" placeholder="e.g., B.Sc in Medical Technology"></div>
            </div>

            <div id="admin-fields" class="extra-fields" style="display:none;">
                <div class="form-group">
                    <label>হাসপাতাল/ল্যাব শাখা</label>
                    <select name="branch_id">
                         <option value="">-- শাখা নির্বাচন করুন --</option>
                        <?php if($branches) { $branches->data_seek(0); while($h = $branches->fetch_assoc()): ?>
                        <option value="<?= $h['id'] ?>"><?= htmlspecialchars($h['name'] . ' - ' . $h['branch_name']) ?></option>
                        <?php endwhile; } ?>
                    </select>
                </div>
            </div>

            <button type="submit" name="update_user" class="btn btn-primary-action">আপডেট করুন</button>
        </form>
    </div>
</div>

<script>
const modal = document.getElementById('manage-user-modal');
const manageBtns = document.querySelectorAll('.manage-user-btn');
const closeModalBtn = document.querySelector('.close-modal-btn');
if(modal) {
    manageBtns.forEach(btn => {
        btn.onclick = function() {
            document.getElementById('modal-user-id').value = this.dataset.userid;
            document.getElementById('modal-user-name').innerText = this.dataset.name;
            document.getElementById('modal-role').value = this.dataset.role;
            toggleExtraFields();
            modal.style.display = "block";
        }
    });
    closeModalBtn.onclick = () => { modal.style.display = "none"; }
    window.onclick = (event) => { if (event.target == modal) modal.style.display = "none"; }
}
function toggleExtraFields() {
    const selectedRole = document.getElementById('modal-role').value;
    document.getElementById('doctor-fields').style.display = (selectedRole === 'Doctor') ? 'block' : 'none';
    document.getElementById('technician-fields').style.display = (selectedRole === 'Technician') ? 'block' : 'none';
    document.getElementById('admin-fields').style.display = (['HospitalAdmin', 'SuperHospitalAdmin', 'LabAdmin', 'SubHospitalAdmin'].includes(selectedRole)) ? 'block' : 'none';
}
</script>

<?php include_once('includes/footer.php'); ?>
