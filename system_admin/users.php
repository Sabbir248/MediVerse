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
                $conn->query("UPDATE hospital_branches SET admin_id = NULL WHERE admin_id = $user_id");
                // Then, assign them to the new branch
                $stmt_branch = $conn->prepare("UPDATE hospital_branches SET admin_id = ? WHERE id = ?");
                $stmt_branch->bind_param("ii", $user_id, $branch_id);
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
            $success = "ব্যবহারকারীর তথ্য সফলভাবে আপডেট করা হয়েছে।";

        } catch (Exception $e) {
            $conn->rollback();
            $error = $e->getMessage();
        }
    } else {
        $error = "অবৈধ ভূমিকা।";
    }
}

// Fetch data for the page
$users_result = $conn->query("SELECT id, full_name, email, role FROM users ORDER BY id DESC");
$branches = $conn->query("SELECT hb.id, h.name, hb.branch_name FROM hospital_branches hb JOIN hospitals h ON hb.hospital_id = h.id ORDER BY h.name, hb.branch_name ASC");
$specializations = $conn->query("SELECT id, name_bn FROM specializations ORDER BY name_bn ASC");
?>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>ব্যবহারকারী ম্যানেজমেন্ট</h1>
        <p>সরাসরি ব্যবহারকারীর ভূমিকা এবং সংশ্লিষ্ট তথ্য পরিবর্তন করুন।</p>
        <?php if($error): ?><p class="error-msg"><?= $error ?></p><?php endif; ?>
        <?php if($success): ?><p class="success-msg"><?= $success ?></p><?php endif; ?>

        <div class="table-container">
             <h3>সকল নিবন্ধিত ব্যবহারকারী</h3>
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
                                    data-name="<?= htmlspecialchars($user['full_name']) ?>"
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
                <div class="form-group"><label>বিশেষত্ব</label><select name="specialization_id"><?php if($specializations) {$specializations->data_seek(0); while($spec = $specializations->fetch_assoc()): ?><option value="<?= $spec['id'] ?>"><?= htmlspecialchars($spec['name_bn']) ?></option><?php endwhile;} ?></select></div>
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
