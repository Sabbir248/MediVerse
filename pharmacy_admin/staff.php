<?php
session_start();
require_once('../includes/db_config.php');

// Check pharmacy admin access
$user_id = $_SESSION['user_id'] ?? 0;
$stmt = $conn->prepare("SELECT pa.*, p.* FROM pharmacy_admins pa JOIN pharmacies p ON pa.pharmacy_id = p.id WHERE pa.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$pharmacy_admin = $stmt->get_result()->fetch_assoc();

if (!$pharmacy_admin) {
    die("Access Denied");
}

$pharmacy_id = $pharmacy_admin['pharmacy_id'];
$success = '';
$error = '';

// Function to generate random password
function generatePassword($length = 10) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%';
    return substr(str_shuffle($chars), 0, $length);
}

// Create Staff Account
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_staff'])) {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = generatePassword();
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    $conn->begin_transaction();
    try {
        // Check if email already exists
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            throw new Exception("Email already exists!");
        }
        
        // Create user account
        $role = ($_POST['role'] === 'Admin') ? 'PharmacyAdmin' : 'PharmacyStaff';
        $stmt = $conn->prepare("INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $full_name, $email, $phone, $hashed_password, $role);
        $stmt->execute();
        $new_user_id = $conn->insert_id;
        $stmt->close();
        
        if ($role === 'PharmacyAdmin') {
            // Link to pharmacy admins
            $stmt = $conn->prepare("INSERT INTO pharmacy_admins (pharmacy_id, user_id) VALUES (?, ?)");
            $stmt->bind_param("ii", $pharmacy_id, $new_user_id);
            $stmt->execute();
            $stmt->close();
        } else {
            // Link to pharmacy staff
            $stmt = $conn->prepare("INSERT INTO pharmacy_staff (pharmacy_id, user_id, created_by) VALUES (?, ?, ?)");
            $stmt->bind_param("iii", $pharmacy_id, $new_user_id, $user_id);
            $stmt->execute();
            $stmt->close();
        }
        
        $conn->commit();
        
        // Store password to show to admin
        $_SESSION['new_staff_credentials'] = [
            'name' => $full_name,
            'email' => $email,
            'password' => $password
        ];
        
        $success = "Staff account created successfully! Please note the credentials.";
    } catch (Exception $e) {
        $conn->rollback();
        $error = $e->getMessage();
    }
}

// Update Staff Status
if (isset($_GET['action']) && isset($_GET['staff_id'])) {
    $staff_id = (int)$_GET['staff_id'];
    $action = $_GET['action'];
    
    if ($action === 'activate') {
        $stmt = $conn->prepare("UPDATE pharmacy_staff SET status = 'Active' WHERE id = ? AND pharmacy_id = ?");
        $stmt->bind_param("ii", $staff_id, $pharmacy_id);
        $stmt->execute();
        $stmt->close();
        $success = "Staff activated successfully!";
    } elseif ($action === 'deactivate') {
        $stmt = $conn->prepare("UPDATE pharmacy_staff SET status = 'Inactive' WHERE id = ? AND pharmacy_id = ?");
        $stmt->bind_param("ii", $staff_id, $pharmacy_id);
        $stmt->execute();
        $stmt->close();
        $success = "Staff deactivated successfully!";
    }
}

// Fetch staff members and admins
$staff_stmt = $conn->prepare("
    SELECT 'Admin' as role, pa.id, pa.pharmacy_id, pa.user_id, NULL as created_by, pa.assigned_at as created_at, 'Active' as status, u.full_name, u.email, u.phone, NULL as created_by_name
    FROM pharmacy_admins pa
    JOIN users u ON pa.user_id = u.id
    WHERE pa.pharmacy_id = ?
    UNION ALL
    SELECT 'Staff' as role, ps.id, ps.pharmacy_id, ps.user_id, ps.created_by, ps.created_at, ps.status, u.full_name, u.email, u.phone, creator.full_name as created_by_name
    FROM pharmacy_staff ps
    JOIN users u ON ps.user_id = u.id
    LEFT JOIN users creator ON ps.created_by = creator.id
    WHERE ps.pharmacy_id = ?
    ORDER BY created_at DESC
");
$staff_stmt->bind_param("ii", $pharmacy_id, $pharmacy_id);
$staff_stmt->execute();
$staff_list = $staff_stmt->get_result();

include_once('includes/header.php');
?>

<style>
/* Staff Page Specific Styles */
.staff-page {
    padding: 35px;
}

/* Page Header Responsive */
.staff-page .page-header {
    margin-bottom: 30px;
}

.staff-page .page-header h1 {
    font-size: 32px;
    color: #2c3e50;
    margin: 0 0 5px 0;
}

/* Credentials Box */
.credentials-box {
    background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
    color: white;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 4px 15px rgba(39, 174, 96, 0.3);
}

.credentials-box h3 {
    margin: 0 0 15px 0;
    font-size: 18px;
}

.credentials-box p {
    margin: 8px 0;
    font-size: 14px;
}

.credentials-box code {
    background: rgba(255,255,255,0.2);
    padding: 4px 12px;
    border-radius: 4px;
    font-size: 16px;
    letter-spacing: 1px;
}

.warning-text {
    background: rgba(255,255,255,0.1);
    padding: 10px;
    border-radius: 6px;
    margin: 15px 0 !important;
    font-size: 13px !important;
}

/* Status Badge */
.status-badge {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    display: inline-block;
}

.status-badge.status-active {
    background: #d4edda;
    color: #155724;
}

.status-badge.status-inactive {
    background: #f8d7da;
    color: #721c24;
}

/* Action Buttons */
.btn-action {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 8px 14px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 500;
    text-decoration: none;
    transition: all 0.3s ease;
    cursor: pointer;
    border: none;
}

.btn-activate {
    background: #d4edda;
    color: #155724;
}

.btn-activate:hover {
    background: #c3e6cb;
}

.btn-deactivate {
    background: #f8d7da;
    color: #721c24;
}

.btn-deactivate:hover {
    background: #f5c6cb;
}

/* Modal Styles */
.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.6);
    z-index: 9999;
    align-items: center;
    justify-content: center;
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.modal-content {
    background: white;
    border-radius: 16px;
    width: 100%;
    max-width: 450px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
    animation: slideUp 0.3s ease;
    overflow: hidden;
}

@keyframes slideUp {
    from { transform: translateY(30px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}

.modal-header {
    background: linear-gradient(135deg, var(--pharmacy-primary), var(--pharmacy-secondary));
    color: white;
    padding: 20px 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-header h3 {
    margin: 0;
    font-size: 18px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.close-btn {
    font-size: 28px;
    cursor: pointer;
    opacity: 0.8;
    transition: opacity 0.3s;
    line-height: 1;
}

.close-btn:hover {
    opacity: 1;
}

.modal-body {
    padding: 25px;
}

.modal-body .form-group {
    margin-bottom: 20px;
}

.modal-body .form-group label {
    display: block;
    font-weight: 600;
    color: #2d3436;
    margin-bottom: 8px;
    font-size: 14px;
}

.modal-body .form-group input {
    width: 100%;
    box-sizing: border-box;
    padding: 14px 16px;
    border: 2px solid #e0e0e0;
    border-radius: 10px;
    font-size: 15px;
    transition: all 0.3s ease;
}

.modal-body .form-group input:focus {
    outline: none;
    border-color: var(--pharmacy-primary);
    box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
}

.info-box {
    background: #f8f9fa;
    border-left: 4px solid var(--pharmacy-primary);
    padding: 15px;
    border-radius: 0 8px 8px 0;
    margin-bottom: 20px;
}

.info-box i {
    color: var(--pharmacy-primary);
    margin-right: 8px;
}

.info-box p {
    margin: 0;
    font-size: 13px;
    color: #636e72;
    display: inline;
}

.modal-actions {
    display: flex;
    gap: 12px;
    justify-content: flex-end;
    margin-top: 25px;
}

.btn-cancel {
    background: #f1f2f6;
    color: #636e72;
    padding: 12px 24px;
    border: none;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-cancel:hover {
    background: #dfe4ea;
}

.modal-actions .btn-primary {
    background: linear-gradient(135deg, var(--pharmacy-primary), var(--pharmacy-secondary));
    color: white;
    padding: 12px 24px;
    border: none;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
}

.modal-actions .btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
}

/* Success & Error Messages */
.success-msg {
    background: #d4edda;
    color: #155724;
    padding: 14px 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    border: 1px solid #c3e6cb;
}

.error-msg {
    background: #f8d7da;
    color: #721c24;
    padding: 14px 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    border: 1px solid #f5c6cb;
}

@media (max-width: 992px) {
    .staff-page {
        padding: 15px 10px;
    }

    .staff-page .page-header {
        margin-bottom: 20px;
        padding: 0 5px;
    }

    .staff-page .page-header h1 {
        font-size: 24px;
    }

    /* Table to Card Layout */
    .simple-table thead {
        display: none;
    }

    .simple-table, .simple-table tbody, .simple-table tr, .simple-table td {
        display: block;
        width: 100%;
    }

    .simple-table tbody tr {
        margin-bottom: 20px;
        background: #fff;
        border: 1px solid #f0f2f5;
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.03);
        overflow: hidden;
    }

    .simple-table td {
        display: block;
        text-align: left;
        padding: 12px 15px;
        position: relative;
        border-bottom: 1px solid #f8f9fa;
        word-break: break-word;
    }

    .simple-table td::before {
        content: attr(data-label);
        display: block;
        font-weight: 700;
        color: #94a3b8;
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 4px;
    }

    .simple-table td:last-child {
        border-bottom: none;
        background: #f8fafc;
        text-align: center;
        padding: 15px;
    }

    .simple-table td:last-child::before {
        display: none;
    }
}

@media (max-width: 576px) {
    .modal-content {
        margin: 15px;
        max-width: calc(100% - 30px);
    }
    
    .modal-actions {
        flex-direction: column;
    }
    
    .modal-actions .btn-primary,
    .btn-cancel {
        width: 100%;
        justify-content: center;
    }

    .credentials-box {
        padding: 20px;
    }
}
</style>


<div class="staff-page"> <!-- Refactor start -->
    <!-- Page Header -->
    <div class="page-header">
        <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:15px;">
             <div>
                <h1>👥 Staff Management</h1>
                <p><?= htmlspecialchars($pharmacy_admin['name']) ?> - Manage your team</p>
            </div>
            <button class="btn btn-primary" onclick="openCreateStaffModal()">
                ➕ Create Staff Account
            </button>
        </div>
    </div>

    <?php if($success): ?>
        <div class="success-msg">✅ <?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if($error): ?>
        <div class="error-msg">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if(isset($_SESSION['new_staff_credentials'])): ?>
        <div class="credentials-box">
            <h3>🔐 New Staff Credentials</h3>
            <p><strong>Name:</strong> <?= htmlspecialchars($_SESSION['new_staff_credentials']['name']) ?></p>
            <p><strong>Email:</strong> <?= htmlspecialchars($_SESSION['new_staff_credentials']['email']) ?></p>
            <p><strong>Password:</strong> <code><?= htmlspecialchars($_SESSION['new_staff_credentials']['password']) ?></code></p>
            <p class="warning-text">⚠️ Please save these credentials. The password will not be shown again!</p>
            <button onclick="copyCredentials()" class="btn btn-secondary" style="background: rgba(255,255,255,0.2); color: white;">
                📋 Copy Credentials
            </button>
        </div>
        <?php unset($_SESSION['new_staff_credentials']); ?>
    <?php endif; ?>

    <!-- Staff Table -->
    <div class="dashboard-card">
        <div class="card-header">
            <h3>👥 Staff List</h3>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="simple-table">
                    <thead>
                        <tr>
                            <th>👤 Staff Name</th>
                            <th>📧 Email</th>
                            <th>📱 Phone</th>
                            <th>👨‍💼 Created By</th>
                            <th>📅 Created Date</th>
                            <th>👨‍💼 Role</th>
                            <th>✅ Status</th>
                            <th>⚙️ Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($staff_list && $staff_list->num_rows > 0): ?>
                            <?php while($staff = $staff_list->fetch_assoc()): ?>
                            <tr>
                                <td data-label="Staff Name"><strong><?= htmlspecialchars($staff['full_name']) ?></strong></td>
                                <td data-label="Email"><?= htmlspecialchars($staff['email']) ?></td>
                                <td data-label="Phone"><?= htmlspecialchars($staff['phone']) ?></td>
                                <td data-label="Created By"><?= htmlspecialchars($staff['created_by_name']) ?></td>
                                <td data-label="Created Date"><?= date('d M Y', strtotime($staff['created_at'])) ?></td>
                                <td data-label="Role">
                                    <span class="status-badge" style="background: <?= $staff['role'] === 'Admin' ? '#e1f5fe' : '#f3e5f5' ?>; color: <?= $staff['role'] === 'Admin' ? '#0288d1' : '#7b1fa2' ?>;">
                                        <?= $staff['role'] ?>
                                    </span>
                                </td>
                                <td data-label="Status">
                                    <span class="status-badge status-<?= strtolower($staff['status']) ?>">
                                        <?= $staff['status'] ?>
                                    </span>
                                </td>
                                <td data-label="Actions">
                                    <?php if($staff['role'] === 'Staff'): ?>
                                        <?php if($staff['status'] === 'Active'): ?>
                                            <a href="?action=deactivate&staff_id=<?= $staff['id'] ?>" class="btn-action btn-deactivate" onclick="return confirm('Deactivate this staff member?')">
                                                ⏸️ Deactivate
                                            </a>
                                        <?php else: ?>
                                            <a href="?action=activate&staff_id=<?= $staff['id'] ?>" class="btn-action btn-activate">
                                                ✅ Activate
                                            </a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted">Admin Account</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 50px; color: #718096;">
                                    👥 No staff members yet. Create your first staff account!
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Create Staff Modal -->
<div id="createStaffModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>👤 Create Staff Account</h3>
            <span class="close-btn" onclick="closeCreateStaffModal()">&times;</span>
        </div>
        <div class="modal-body">
            <form method="POST">
                <input type="hidden" name="create_staff" value="1">
                
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="full_name" required placeholder="Enter staff full name">
                </div>

                <div class="form-group">
                    <label>Account Role *</label>
                    <select name="role" required class="form-control" style="width: 100%; padding: 14px 16px; border: 2px solid #e0e0e0; border-radius: 10px; font-size: 15px;">
                        <option value="Staff">Pharmacy Staff</option>
                        <option value="Admin">Pharmacy Admin</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Email Address *</label>
                    <input type="email" name="email" required placeholder="staff@example.com">
                </div>

                <div class="form-group">
                    <label>Phone Number *</label>
                    <input type="tel" name="phone" required placeholder="01XXXXXXXXX">
                </div>

                <div class="info-box">
                    <i class="fas fa-info-circle"></i>
                    <p>A random secure password will be automatically generated and displayed after account creation.</p>
                </div>

                <div class="modal-actions">
                    <button type="button" onclick="closeCreateStaffModal()" class="btn btn-cancel">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Modal Functions
function openCreateStaffModal() {
    const modal = document.getElementById('createStaffModal');
    if (modal) {
        modal.style.display = 'flex';
        // Small delay to ensure display:flex is applied before adding active class for transition
        setTimeout(() => {
            modal.classList.add('active');
        }, 10);
    }
}

function closeCreateStaffModal() {
    const modal = document.getElementById('createStaffModal');
    if (modal) {
        modal.classList.remove('active');
        // Wait for transition to finish before hiding
        setTimeout(() => {
            modal.style.display = 'none';
        }, 300);
    }
}

function copyCredentials() {
    const credBox = document.querySelector('.credentials-box');
    if (credBox) {
        const credText = credBox.innerText.replace('📋 Copy Credentials', '').trim();
        navigator.clipboard.writeText(credText).then(() => {
            alert('Credentials copied to clipboard!');
        });
    }
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('createStaffModal');
    if (event.target == modal) {
        closeCreateStaffModal();
    }
}
</script>

<?php include_once('includes/footer.php'); ?>
