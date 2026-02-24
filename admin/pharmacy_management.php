<?php
session_start();
include_once('../includes/db_config.php');

// Security Check - Only SuperHospitalAdmin
if (!isset($_SESSION['admin_user_id']) || $_SESSION['admin_user_role'] !== 'SuperHospitalAdmin') {
    header("Location: index.php?error=auth");
    exit();
}

$success = '';
$error = '';

// Get Hospital ID from current session branch (must be done first)
$branch_id = $_SESSION['admin_current_branch_id'] ?? ($_SESSION['admin_branch_id'] ?? 0);
$hospital_id = 0;
$hospital_name = "";

if ($branch_id) {
    $stmt = $conn->prepare("SELECT hospital_id FROM hospital_branches WHERE id = ?");
    $stmt->bind_param("i", $branch_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $hospital_id = $row['hospital_id'];
        // Get hospital name
        $stmt2 = $conn->prepare("SELECT name FROM hospitals WHERE id = ?");
        $stmt2->bind_param("i", $hospital_id);
        $stmt2->execute();
        $hospital_name = $stmt2->get_result()->fetch_assoc()['name'];
        $stmt2->close();
    }
    $stmt->close();
}

// Handle Pharmacy Creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_pharmacy'])) {
    $pharmacy_type = 'Hospital';
    $name = trim($_POST['name']);
    $create_branch_id = ($pharmacy_type === 'Hospital') ? (int)$_POST['branch_id'] : NULL;
    $license_number = trim($_POST['license_number']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    
    $admin_name = trim($_POST['admin_name']);
    $admin_email = trim($_POST['admin_email']);
    $email = $admin_email; // Use admin email as pharmacy email
    $admin_phone = trim($_POST['admin_phone']);
    
    $conn->begin_transaction();
    try {
        if ($pharmacy_type === 'Hospital' && $create_branch_id) {
            $check = $conn->prepare("SELECT id FROM pharmacies WHERE branch_id = ?");
            $check->bind_param("i", $create_branch_id);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                throw new Exception("This hospital branch already has a pharmacy!");
            }
            $check->close();
        }

        $check_user = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check_user->bind_param("s", $admin_email);
        $check_user->execute();
        if ($check_user->get_result()->num_rows > 0) {
            throw new Exception("A user with this admin email already exists!");
        }
        $check_user->close();
        
        $admin_password = bin2hex(random_bytes(4));
        $hashed_password = password_hash($admin_password, PASSWORD_DEFAULT);
        $role = 'PharmacyAdmin';
        
        $stmt_user = $conn->prepare("INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, ?)");
        $stmt_user->bind_param("sssss", $admin_name, $admin_email, $admin_phone, $hashed_password, $role);
        $stmt_user->execute();
        $admin_user_id = $conn->insert_id;
        $stmt_user->close();

        $status = ($pharmacy_type === 'Hospital') ? 'Active' : 'Pending';
        $stmt = $conn->prepare("INSERT INTO pharmacies (pharmacy_type, name, branch_id, license_number, phone, email, address, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssisssss", $pharmacy_type, $name, $create_branch_id, $license_number, $phone, $email, $address, $status);
        $stmt->execute();
        $pharmacy_id = $conn->insert_id;
        $stmt->close();
        
        $stmt = $conn->prepare("INSERT INTO pharmacy_admins (pharmacy_id, user_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $pharmacy_id, $admin_user_id);
        $stmt->execute();
        $stmt->close();
        
        $conn->commit();
        
        $_SESSION['new_pharmacy_creds'] = [
            'name' => $admin_name,
            'email' => $admin_email,
            'password' => $admin_password,
            'pharmacy' => $name
        ];
        
        $success = "Pharmacy created successfully! Admin account generated.";
    } catch (Exception $e) {
        $conn->rollback();
        $error = $e->getMessage();
    }
}

// Handle Pharmacy Status Update
if (isset($_GET['action']) && isset($_GET['id'])) {
    $pharmacy_id = (int)$_GET['id'];
    $action = $_GET['action'];
    
    if ($action === 'activate') {
        $stmt = $conn->prepare("UPDATE pharmacies SET status = 'Active' WHERE id = ?");
        $stmt->bind_param("i", $pharmacy_id);
        $stmt->execute();
        $stmt->close();
        $success = "Pharmacy activated successfully!";
    } elseif ($action === 'suspend') {
        $stmt = $conn->prepare("UPDATE pharmacies SET status = 'Suspended' WHERE id = ?");
        $stmt->bind_param("i", $pharmacy_id);
        $stmt->execute();
        $stmt->close();
        $success = "Pharmacy suspended successfully!";
    } elseif ($action === 'delete') {
        $stmt = $conn->prepare("DELETE FROM pharmacies WHERE id = ?");
        $stmt->bind_param("i", $pharmacy_id);
        $stmt->execute();
        $stmt->close();
        $success = "Pharmacy deleted successfully!";
    }
}

// Fetch all pharmacies (only for Super Hospital Admin's hospital)
if ($hospital_id) {
    $pharmacies_stmt = $conn->prepare("
        SELECT p.id, p.name, p.pharmacy_type, p.license_number, p.phone, p.email, p.address, p.status, p.created_at,
               hb.branch_name, 
               u.full_name as admin_name,
               u.email as admin_email,
               u.phone as admin_phone
        FROM pharmacies p
        LEFT JOIN hospital_branches hb ON p.branch_id = hb.id
        LEFT JOIN pharmacy_admins pa ON p.id = pa.pharmacy_id
        LEFT JOIN users u ON pa.user_id = u.id
        WHERE hb.hospital_id = ?
        ORDER BY p.created_at DESC
    ");
    $pharmacies_stmt->bind_param("i", $hospital_id);
    $pharmacies_stmt->execute();
    $pharmacies = $pharmacies_stmt->get_result();
    
    // Get statistics in one query (instead of 3 separate)
    $stats_stmt = $conn->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN p.status = 'Active' THEN 1 ELSE 0 END) as active_count,
            SUM(CASE WHEN p.status = 'Suspended' THEN 1 ELSE 0 END) as suspended_count
        FROM pharmacies p
        LEFT JOIN hospital_branches hb ON p.branch_id = hb.id
        WHERE hb.hospital_id = ?
    ");
    $stats_stmt->bind_param("i", $hospital_id);
    $stats_stmt->execute();
    $pharmacy_stats = $stats_stmt->get_result()->fetch_assoc();
    $total_pharmacies = $pharmacy_stats['total'];
    $active_pharmacies = $pharmacy_stats['active_count'];
    $suspended_pharmacies = $pharmacy_stats['suspended_count'];
    $stats_stmt->close();
} else {
    $pharmacies = false;
    $total_pharmacies = 0;
    $active_pharmacies = 0;
    $suspended_pharmacies = 0;
}

// Get branches of THIS hospital that don't have a pharmacy
if (!$hospital_id) {
    $branches = false;
} else {
    $stmt = $conn->prepare("
        SELECT hb.id, hb.branch_name, hb.address
        FROM hospital_branches hb
        WHERE hb.hospital_id = ? 
        AND hb.status = 'Active'
        AND hb.id NOT IN (SELECT branch_id FROM pharmacies WHERE branch_id IS NOT NULL)
        ORDER BY hb.branch_name
    ");
    $stmt->bind_param("i", $hospital_id);
    $stmt->execute();
    $branches = $stmt->get_result();
}

include_once('includes/header.php');
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
            <div class="pharmacy-dashboard">
            <!-- Hero Header -->
            <div class="pharmacy-hero">
                <div class="hero-content">
                    <div class="hero-icon">
                        <i class="fas fa-pills"></i>
                    </div>
                    <div class="hero-text">
                        <h1>Pharmacy Management</h1>
                        <p>Manage all pharmacy branches for <span class="highlight"><?= htmlspecialchars($hospital_name ?: 'Your Hospital') ?></span></p>
                    </div>
                </div>
                <div class="hero-actions">
                    <button class="btn-add-pharmacy" onclick="toggleCreateForm()">
                        <i class="fas fa-plus-circle"></i>
                        <span>Add Pharmacy</span>
                    </button>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-container">
                <div class="stat-card">
                    <div class="stat-bg-icon">
                        <i class="fas fa-store"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-value"><?= $total_pharmacies ?></div>
                        <div class="stat-label">Total Pharmacies</div>
                    </div>
                    <div class="stat-card-border"></div>
                </div>
                <div class="stat-card active">
                    <div class="stat-bg-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-value"><?= $active_pharmacies ?></div>
                        <div class="stat-label">Active Pharmacies</div>
                    </div>
                    <div class="stat-card-border"></div>
                </div>
                <div class="stat-card suspended">
                    <div class="stat-bg-icon">
                        <i class="fas fa-pause-circle"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-value"><?= $suspended_pharmacies ?></div>
                        <div class="stat-label">Suspended</div>
                    </div>
                    <div class="stat-card-border"></div>
                </div>
            </div>

            <!-- Alert Messages -->
            <?php if($success): ?>
                <div class="alert alert-success">
                    <div class="alert-icon"><i class="fas fa-check-circle"></i></div>
                    <div class="alert-text"><?= htmlspecialchars($success) ?></div>
                    <button class="alert-close" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
                </div>
            <?php endif; ?>
            <?php if($error): ?>
                <div class="alert alert-error">
                    <div class="alert-icon"><i class="fas fa-exclamation-circle"></i></div>
                    <div class="alert-text"><?= htmlspecialchars($error) ?></div>
                    <button class="alert-close" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
                </div>
            <?php endif; ?>

            <!-- Create Pharmacy Form -->
            <div class="create-pharmacy-section" id="createPharmacySection" style="display: none;">
                <div class="form-container">
                    <div class="form-header">
                        <div class="form-header-content">
                            <div class="form-icon">
                                <i class="fas fa-plus-circle"></i>
                            </div>
                            <div class="form-title">
                                <h2>Create New Pharmacy</h2>
                                <p>Add a new pharmacy branch to your hospital</p>
                            </div>
                        </div>
                        <button class="btn-close-form" onclick="toggleCreateForm()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="form-body">
                        <form method="POST">
                            <input type="hidden" name="create_pharmacy" value="1">
                            
                            <div class="form-group-section">
                                <div class="section-header">
                                    <i class="fas fa-store"></i>
                                    <h3>Pharmacy Information</h3>
                                </div>
                                <div class="form-grid">
                                    <div class="form-group">
                                        <label>Pharmacy Type</label>
                                        <div class="type-badge-wrapper">
                                            <span class="type-badge">Hospital Pharmacy</span>
                                        </div>
                                        <input type="hidden" name="pharmacy_type" value="Hospital">
                                    </div>
                                    <div class="form-group">
                                        <label>Hospital Branch *</label>
                                        <select name="branch_id" id="branch_id" required class="form-control" onchange="updatePharmacyAddress(this)">
                                            <option value="">Select Branch</option>
                                            <?php if($branches): $branches->data_seek(0); while($b = $branches->fetch_assoc()): ?>
                                                <option value="<?= $b['id'] ?>" data-address="<?= htmlspecialchars($b['address']) ?>"><?= htmlspecialchars($b['branch_name']) ?></option>
                                            <?php endwhile; endif; ?>
                                        </select>
                                    </div>
                                    <div class="form-group full-width">
                                        <label>Pharmacy Name *</label>
                                        <input type="text" name="name" required placeholder="Enter pharmacy name" class="form-control">
                                    </div>
                                    <div class="form-group">
                                        <label>License Number *</label>
                                        <input type="text" name="license_number" required placeholder="License No." class="form-control">
                                    </div>
                                    <div class="form-group">
                                        <label>Phone Number *</label>
                                        <input type="tel" name="phone" required placeholder="Business Phone" class="form-control">
                                    </div>
                                    <div class="form-group full-width">
                                        <label>Full Address *</label>
                                        <input type="text" name="address" id="pharmacy_address" required placeholder="Enter full address" class="form-control">
                                    </div>
                                </div>
                            </div>

                            <div class="form-group-section">
                                <div class="section-header">
                                    <i class="fas fa-user-shield"></i>
                                    <h3>Admin Account</h3>
                                </div>
                                <div class="form-grid">
                                    <div class="form-group full-width">
                                        <label>Admin Full Name *</label>
                                        <input type="text" name="admin_name" required placeholder="Enter admin name" class="form-control">
                                    </div>
                                    <div class="form-group">
                                        <label>Admin Email *</label>
                                        <input type="email" name="admin_email" required placeholder="admin@example.com" class="form-control">
                                    </div>
                                    <div class="form-group">
                                        <label>Admin Phone *</label>
                                        <input type="tel" name="admin_phone" required placeholder="Private Phone" class="form-control">
                                    </div>
                                </div>
                                <div class="form-hint">
                                    <i class="fas fa-info-circle"></i>
                                    A new admin account will be created with temporary credentials.
                                </div>
                            </div>

                            <div class="form-actions">
                                <button type="button" class="btn-cancel" onclick="toggleCreateForm()">
                                    <i class="fas fa-times"></i> Cancel
                                </button>
                                <button type="submit" class="btn-submit">
                                    <i class="fas fa-check-circle"></i> Create Pharmacy
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Pharmacies Table -->
            <div class="table-container">
                <div class="table-header">
                    <div class="table-title">
                        <i class="fas fa-list"></i>
                        <h2>All Pharmacies</h2>
                    </div>
                    <div class="table-actions">
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" placeholder="Search pharmacies..." id="pharmacySearch" onkeyup="searchPharmacies()">
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="pharmacy-table">
                        <thead>
                            <tr>
                                <th class="th-logo">Logo</th>
                                <th class="th-pharmacy">Pharmacy Details</th>
                                <th class="th-branch">Branch</th>
                                <th class="th-admin">Admin</th>
                                <th class="th-license">License</th>
                                <th class="th-contact">Contact</th>
                                <th class="th-status">Status</th>
                                <th class="th-actions">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="pharmacyTableBody">
                            <?php if($pharmacies && $pharmacies->num_rows > 0): ?>
                                <?php while($pharmacy = $pharmacies->fetch_assoc()): ?>
                                    <tr>
                                        <td data-label="Logo">
                                            <div class="logo-container">
                                                <div class="pharmacy-logo">
                                                    <i class="fas fa-pills"></i>
                                                </div>
                                            </div>
                                        </td>
                                        <td data-label="Pharmacy">
                                            <div class="pharmacy-details">
                                                <span class="pharmacy-name"><?= htmlspecialchars($pharmacy['name']) ?></span>
                                                <span class="pharmacy-email"><?= htmlspecialchars($pharmacy['email']) ?></span>
                                                <span class="pharmacy-address"><?= htmlspecialchars($pharmacy['address']) ?></span>
                                            </div>
                                        </td>
                                        <td data-label="Branch">
                                            <div class="branch-details">
                                                <span class="branch-name"><?= htmlspecialchars($pharmacy['branch_name'] ?? 'Main Branch') ?></span>
                                            </div>
                                        </td>
                                        <td data-label="Admin">
                                            <div class="admin-details">
                                                <span class="admin-name"><?= htmlspecialchars($pharmacy['admin_name'] ?? 'Not Assigned') ?></span>
                                                <span class="admin-email"><?= htmlspecialchars($pharmacy['admin_email'] ?? 'N/A') ?></span>
                                            </div>
                                        </td>
                                        <td data-label="License">
                                            <span class="license-tag"><?= htmlspecialchars($pharmacy['license_number']) ?></span>
                                        </td>
                                        <td data-label="Contact">
                                            <div class="contact-details">
                                                <span class="contact-phone">
                                                    <i class="fas fa-phone"></i>
                                                    <?= htmlspecialchars($pharmacy['phone']) ?>
                                                </span>
                                            </div>
                                        </td>
                                        <td data-label="Status">
                                            <span class="status-pill status-<?= strtolower($pharmacy['status']) ?>">
                                                <?= htmlspecialchars($pharmacy['status']) ?>
                                            </span>
                                        </td>
                                        <td data-label="Actions">
                                            <div class="action-group">
                                                <?php if($pharmacy['status'] == 'Active'): ?>
                                                    <a href="?action=suspend&id=<?= $pharmacy['id'] ?>" class="btn-action suspend" title="Suspend">
                                                        <i class="fas fa-pause"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <a href="?action=activate&id=<?= $pharmacy['id'] ?>" class="btn-action activate" title="Activate">
                                                        <i class="fas fa-check"></i>
                                                    </a>
                                                <?php endif; ?>
                                                <a href="?action=delete&id=<?= $pharmacy['id'] ?>" class="btn-action delete" title="Delete" onclick="return confirm('Are you sure you want to delete this pharmacy?');">
                                                    <i class="fas fa-trash-alt"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="empty-row">
                                        <div class="empty-state">
                                            <div class="empty-icon">
                                                <i class="fas fa-store"></i>
                                            </div>
                                            <h3>No Pharmacies Found</h3>
                                            <p>Get started by creating your first pharmacy</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Credentials Modal -->
<?php if(isset($_SESSION['new_pharmacy_creds'])): ?>
<div class="modal-overlay" id="credsModal">
    <div class="modal-wrapper">
        <div class="modal-card">
            <div class="modal-header success">
                <div class="modal-icon-box">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="modal-title">
                    <h3>Pharmacy Created!</h3>
                    <p>Admin credentials generated successfully</p>
                </div>
                <button class="modal-close" onclick="closeModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div class="credentials-card">
                    <div class="credentials-header">
                        <span class="pharmacy-label"><?= htmlspecialchars($_SESSION['new_pharmacy_creds']['pharmacy']) ?></span>
                    </div>
                    <div class="credentials-list">
                        <div class="credential-row">
                            <span class="credential-label">Admin Name</span>
                            <span class="credential-value"><?= htmlspecialchars($_SESSION['new_pharmacy_creds']['name']) ?></span>
                        </div>
                        <div class="credential-row">
                            <span class="credential-label">Email Address</span>
                            <span class="credential-value"><?= htmlspecialchars($_SESSION['new_pharmacy_creds']['email']) ?></span>
                        </div>
                        <div class="credential-row highlight">
                            <span class="credential-label">Temporary Password</span>
                            <code class="credential-value password"><?= htmlspecialchars($_SESSION['new_pharmacy_creds']['password']) ?></code>
                        </div>
                    </div>
                    <div class="credentials-footer">
                        <i class="fas fa-exclamation-triangle"></i>
                        <span>Please copy the password. It will not be shown again.</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn-copy" onclick="copyCredentials()">
                    <i class="fas fa-copy"></i> Copy Password
                </button>
                <button class="btn-done" onclick="closeModal()">Done</button>
            </div>
        </div>
    </div>
</div>
<?php unset($_SESSION['new_pharmacy_creds']); ?>
<?php endif; ?>

<style>
/* ==========================================
   Pharmacy Management - Modern & Responsive Styles
   ========================================== */
*, *::before, *::after {
    box-sizing: border-box;
}

/* --- Fix flexbox overflow in admin layout --- */
.admin-content {
    min-width: 0;
    overflow-x: hidden;
}

/* --- Override global admin_style.css conflicts --- */
.pharmacy-dashboard .form-container,
.pharmacy-dashboard .table-container {
    padding: 0 !important;
    margin-top: 0 !important;
    border-radius: 20px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
}
.pharmacy-dashboard .stat-card {
    text-align: left !important;
    padding: 25px 30px !important;
    border-radius: 16px !important;
}
.pharmacy-dashboard .form-group {
    margin-bottom: 0 !important;
}
.pharmacy-dashboard .form-group label {
    display: block;
    font-size: 14px;
    font-weight: 600;
    color: #2d3436;
    margin-bottom: 10px;
}
.pharmacy-dashboard .form-group input,
.pharmacy-dashboard .form-group select {
    padding: 14px 18px;
    border: 2px solid #e0e0e0;
    border-radius: 12px;
    font-size: 15px;
    background: #fafafa;
    width: 100%;
}
.pharmacy-dashboard .form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 25px;
}
.pharmacy-dashboard .table-responsive {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

.pharmacy-dashboard {
    width: 100%;
    max-width: 100%;
    margin: 0 auto;
    padding: 0;
    overflow-x: hidden;
}

/* Hero Section */
.pharmacy-hero {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 20px;
    padding: 35px 40px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    box-shadow: 0 10px 40px rgba(102, 126, 234, 0.3);
    position: relative;
    overflow: hidden;
}

.pharmacy-hero::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -20%;
    width: 400px;
    height: 400px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 50%;
}

.pharmacy-hero::after {
    content: '';
    position: absolute;
    bottom: -30%;
    left: 10%;
    width: 200px;
    height: 200px;
    background: rgba(255, 255, 255, 0.05);
    border-radius: 50%;
}

.hero-content {
    display: flex;
    align-items: center;
    gap: 25px;
    position: relative;
    z-index: 1;
}

.hero-icon {
    width: 80px;
    height: 80px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 36px;
    color: white;
    backdrop-filter: blur(10px);
}

.hero-text h1 {
    margin: 0 0 8px 0;
    font-size: 32px;
    color: white;
    font-weight: 700;
}

.hero-text p {
    margin: 0;
    color: rgba(255, 255, 255, 0.85);
    font-size: 15px;
}

.hero-text .highlight {
    color: #ffd700;
    font-weight: 600;
}

.hero-actions {
    position: relative;
    z-index: 1;
}

.btn-add-pharmacy {
    background: white;
    color: #667eea;
    border: none;
    padding: 16px 32px;
    border-radius: 12px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 12px;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
}

.btn-add-pharmacy:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
}

.btn-add-pharmacy i {
    font-size: 18px;
}

/* Statistics Cards */
.stats-container {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 25px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    border-radius: 16px;
    padding: 25px 30px;
    display: flex;
    align-items: center;
    gap: 20px;
    position: relative;
    overflow: hidden;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
    transition: all 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
}

.stat-bg-icon {
    position: absolute;
    right: -10px;
    bottom: -10px;
    font-size: 80px;
    opacity: 0.1;
    color: #667eea;
}

.stat-card.active .stat-bg-icon {
    color: #00b894;
}

.stat-card.suspended .stat-bg-icon {
    color: #fdcb6e;
}

.stat-content {
    flex: 1;
}

.stat-value {
    font-size: 42px;
    font-weight: 800;
    color: #2d3436;
    line-height: 1;
    margin-bottom: 8px;
}

.stat-label {
    font-size: 14px;
    color: #636e72;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.stat-card-border {
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
}

.stat-card.active .stat-card-border {
    background: linear-gradient(180deg, #00b894 0%, #55efc4 100%);
}

.stat-card.suspended .stat-card-border {
    background: linear-gradient(180deg, #fdcb6e 0%, #f39c12 100%);
}

/* Alert Messages */
.alert {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 16px 20px;
    border-radius: 12px;
    margin-bottom: 25px;
    animation: slideDown 0.4s ease;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.alert-success {
    background: linear-gradient(135deg, #d4efdf 0%, #a9dfbf 100%);
    border: 1px solid #27ae60;
}

.alert-error {
    background: linear-gradient(135deg, #fadbd8 0%, #f5b7b1 100%);
    border: 1px solid #e74c3c;
}

.alert-icon {
    font-size: 24px;
}

.alert-success .alert-icon {
    color: #27ae60;
}

.alert-error .alert-icon {
    color: #e74c3c;
}

.alert-text {
    flex: 1;
    font-weight: 500;
    color: #2d3436;
}

.alert-close {
    background: none;
    border: none;
    font-size: 20px;
    cursor: pointer;
    opacity: 0.6;
    transition: opacity 0.2s;
    color: inherit;
}

.alert-close:hover {
    opacity: 1;
}

/* Create Form */
.create-pharmacy-section {
    margin-bottom: 30px;
    animation: fadeIn 0.4s ease;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

.form-container {
    background: white;
    border-radius: 20px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
    overflow: hidden;
}

.form-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 25px 35px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.form-header-content {
    display: flex;
    align-items: center;
    gap: 20px;
}

.form-icon {
    width: 56px;
    height: 56px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 26px;
    color: white;
}

.form-title h2 {
    margin: 0 0 5px 0;
    color: white;
    font-size: 22px;
}

.form-title p {
    margin: 0;
    color: rgba(255, 255, 255, 0.8);
    font-size: 14px;
}

.btn-close-form {
    width: 44px;
    height: 44px;
    background: rgba(255, 255, 255, 0.2);
    border: none;
    border-radius: 12px;
    color: white;
    font-size: 20px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-close-form:hover {
    background: rgba(255, 255, 255, 0.3);
    transform: rotate(90deg);
}

.form-body {
    padding: 35px;
}

.form-group-section {
    margin-bottom: 35px;
    padding-bottom: 35px;
    border-bottom: 1px solid #eee;
}

.form-group-section:last-child {
    margin-bottom: 0;
    padding-bottom: 0;
    border-bottom: none;
}

.section-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 25px;
}

.section-header i {
    font-size: 20px;
    color: #667eea;
}

.section-header h3 {
    margin: 0;
    font-size: 18px;
    color: #2d3436;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 25px;
}

.form-group.full-width {
    grid-column: span 2;
}

.form-group {
    display: flex;
    flex-direction: column;
}

.form-group label {
    font-size: 14px;
    font-weight: 600;
    color: #2d3436;
    margin-bottom: 10px;
}

.form-control {
    padding: 14px 18px;
    border: 2px solid #e0e0e0;
    border-radius: 12px;
    font-size: 15px;
    transition: all 0.3s ease;
    background: #fafafa;
}

.form-control:focus {
    outline: none;
    border-color: #667eea;
    background: white;
    box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
}

.type-badge-wrapper {
    display: flex;
    align-items: center;
}

.type-badge {
    display: inline-flex;
    align-items: center;
    padding: 12px 20px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-radius: 12px;
    font-size: 15px;
    font-weight: 600;
}

.form-hint {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-top: 20px;
    padding: 14px 18px;
    background: linear-gradient(135deg, #e8f4fd 0%, #d4e8f7 100%);
    border-radius: 12px;
    color: #2980b9;
    font-size: 14px;
}

.form-hint i {
    font-size: 18px;
}

.form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 15px;
    padding-top: 30px;
    border-top: 1px solid #eee;
}

.btn-cancel,
.btn-submit {
    padding: 14px 28px;
    border-radius: 12px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 10px;
    transition: all 0.3s ease;
    border: none;
}

.btn-cancel {
    background: #f0f0f0;
    color: #636e72;
}

.btn-cancel:hover {
    background: #e0e0e0;
}

.btn-submit {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
}

.btn-submit:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
}

/* Table Container */
.table-container {
    background: white;
    border-radius: 20px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
    overflow: hidden;
}

.table-header {
    padding: 25px 30px;
    border-bottom: 1px solid #eee;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
}

.table-title {
    display: flex;
    align-items: center;
    gap: 15px;
}

.table-title i {
    font-size: 24px;
    color: #667eea;
}

.table-title h2 {
    margin: 0;
    font-size: 22px;
    color: #2d3436;
}

.search-box {
    position: relative;
}

.search-box i {
    position: absolute;
    left: 16px;
    top: 50%;
    transform: translateY(-50%);
    color: #aaa;
}

.search-box input {
    padding: 12px 18px 12px 44px;
    border: 2px solid #e0e0e0;
    border-radius: 12px;
    font-size: 14px;
    width: 250px;
    max-width: 100%;
    transition: all 0.3s ease;
    background: #fafafa;
}

.search-box input:focus {
    outline: none;
    border-color: #667eea;
    background: white;
    width: 250px;
    box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
}

.table-responsive {
    overflow-x: auto;
}

.pharmacy-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
}

/* Column widths */
.pharmacy-table .th-logo { width: 65px; }
.pharmacy-table .th-pharmacy { width: 20%; }
.pharmacy-table .th-branch { width: 14%; }
.pharmacy-table .th-admin { width: 16%; }
.pharmacy-table .th-license { width: 12%; }
.pharmacy-table .th-contact { width: 12%; }
.pharmacy-table .th-status { width: 10%; }
.pharmacy-table .th-actions { width: 14%; }

.pharmacy-table th {
    padding: 14px 12px;
    text-align: left;
    font-size: 12px;
    font-weight: 700;
    color: #636e72;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    background: linear-gradient(180deg, #f8f9fa 0%, #f1f3f5 100%);
    border-bottom: 2px solid #e0e0e0;
    white-space: nowrap;
    overflow: hidden;
}

.pharmacy-table th i {
    margin-right: 6px;
    color: #667eea;
}

.pharmacy-table td {
    padding: 14px 12px;
    border-bottom: 1px solid #f0f0f0;
    vertical-align: middle;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Allow overflow for actions column */
.pharmacy-table td:last-child {
    overflow: visible;
}

.pharmacy-table tbody tr {
    transition: all 0.3s ease;
}

.pharmacy-table tbody tr:hover {
    background: linear-gradient(135deg, #f8f9fa 0%, #f1f3f5 100%);
}

/* Logo */
.logo-container {
    display: flex;
    align-items: center;
}

.pharmacy-logo {
    width: 52px;
    height: 52px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 22px;
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
}

/* Details */
.pharmacy-details,
.branch-details,
.admin-details {
    display: flex;
    flex-direction: column;
    gap: 3px;
    min-width: 0;
}

.pharmacy-name,
.branch-name,
.admin-name {
    font-weight: 600;
    color: #2d3436;
    font-size: 14px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.pharmacy-email,
.branch-name,
.admin-email {
    font-size: 12px;
    color: #636e72;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.pharmacy-address {
    font-size: 11px;
    color: #999;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* License Tag */
.license-tag {
    display: inline-block;
    padding: 6px 12px;
    background: #f0f0f0;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
    color: #555;
    font-family: 'Courier New', monospace;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 100%;
}

/* Contact */
.contact-details {
    font-size: 14px;
    color: #636e72;
}

.contact-phone {
    display: flex;
    align-items: center;
    gap: 8px;
}

.contact-phone i {
    color: #667eea;
    font-size: 14px;
}

/* Status Pill */
.status-pill {
    display: inline-flex;
    align-items: center;
    padding: 10px 20px;
    border-radius: 50px;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.status-active {
    background: linear-gradient(135deg, #d4efdf 0%, #a9dfbf 100%);
    color: #1e8449;
}

.status-suspended {
    background: linear-gradient(135deg, #fdebd0 0%, #f9e79f 100%);
    color: #b7950b;
}

.status-pending {
    background: linear-gradient(135deg, #ebdef0 0%, #d7bde2 100%);
    color: #7d3c98;
}

/* Actions */
.action-group {
    display: flex;
    gap: 10px;
}

.btn-action {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    text-decoration: none;
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
}

.btn-action.suspend {
    background: linear-gradient(135deg, #fdebd0 0%, #f9e79f 100%);
    color: #b7950b;
}

.btn-action.suspend:hover {
    background: linear-gradient(135deg, #fdcb6e 0%, #f39c12 100%);
    color: white;
}

.btn-action.activate {
    background: linear-gradient(135deg, #d4efdf 0%, #a9dfbf 100%);
    color: #1e8449;
}

.btn-action.activate:hover {
    background: linear-gradient(135deg, #00b894 0%, #55efc4 100%);
    color: white;
}

.btn-action.delete {
    background: linear-gradient(135deg, #fadbd8 0%, #f5b7b1 100%);
    color: #c0392b;
}

.btn-action.delete:hover {
    background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
    color: white;
}

/* Empty State */
.empty-row td {
    padding: 60px 20px !important;
}

.empty-state {
    text-align: center;
    padding: 40px;
}

.empty-icon {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 20px;
    font-size: 36px;
    color: #dee2e6;
}

.empty-state h3 {
    margin: 0 0 10px 0;
    font-size: 20px;
    color: #2d3436;
}

.empty-state p {
    margin: 0;
    color: #636e72;
}

/* Modal Styles */
.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.6);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
    padding: 20px;
    animation: fadeIn 0.3s ease;
}

.modal-wrapper {
    width: 100%;
    max-width: 480px;
    animation: slideUp 0.3s ease;
}

@keyframes slideUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.modal-card {
    background: white;
    border-radius: 24px;
    overflow: hidden;
    box-shadow: 0 25px 80px rgba(0, 0, 0, 0.35);
}

.modal-header {
    padding: 30px 35px;
    display: flex;
    align-items: center;
    gap: 20px;
    position: relative;
}

.modal-header.success {
    background: linear-gradient(135deg, #00b894 0%, #55efc4 100%);
}

.modal-icon-box {
    width: 60px;
    height: 60px;
    background: rgba(255, 255, 255, 0.25);
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 30px;
    color: white;
}

.modal-title {
    flex: 1;
}

.modal-title h3 {
    margin: 0 0 5px 0;
    font-size: 22px;
    color: white;
}

.modal-title p {
    margin: 0;
    color: rgba(255, 255, 255, 0.9);
    font-size: 14px;
}

.modal-close {
    position: absolute;
    right: 20px;
    top: 20px;
    width: 40px;
    height: 40px;
    background: rgba(255, 255, 255, 0.2);
    border: none;
    border-radius: 10px;
    color: white;
    font-size: 18px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.modal-close:hover {
    background: rgba(255, 255, 255, 0.3);
    transform: rotate(90deg);
}

.modal-body {
    padding: 30px 35px;
}

.credentials-card {
    background: #f8f9fa;
    border-radius: 16px;
    overflow: hidden;
}

.credentials-header {
    padding: 18px 25px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}

.pharmacy-label {
    color: white;
    font-weight: 700;
    font-size: 16px;
}

.credentials-list {
    padding: 10px 0;
}

.credential-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 25px;
    border-bottom: 1px solid #e0e0e0;
}

.credential-row:last-child {
    border-bottom: none;
}

.credential-label {
    font-size: 14px;
    color: #636e72;
}

.credential-value {
    font-weight: 600;
    color: #2d3436;
}

.credential-row.highlight {
    background: white;
    margin: 0;
    padding: 20px 25px;
    border-top: 2px dashed #667eea;
}

.credential-value.password {
    font-family: 'Courier New', monospace;
    font-size: 22px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    padding: 8px 16px;
    background: #f0f0f0;
    border-radius: 10px;
    color: #667eea;
    -webkit-text-fill-color: #667eea;
}

.credentials-footer {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 15px 25px;
    background: #fff9e6;
    color: #b7950b;
    font-size: 13px;
}

.credentials-footer i {
    font-size: 18px;
}

.modal-footer {
    padding: 25px 35px;
    display: flex;
    gap: 15px;
    border-top: 1px solid #eee;
}

.btn-copy,
.btn-done {
    flex: 1;
    padding: 14px 24px;
    border-radius: 12px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    transition: all 0.3s ease;
    border: none;
}

.btn-copy {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
}

.btn-copy:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
}

.btn-done {
    background: #f0f0f0;
    color: #636e72;
}

.btn-done:hover {
    background: #e0e0e0;
}

/* ==========================================
   Responsive Styles
   ========================================== */

/* --- Large laptops / wide screens --- */
@media (max-width: 1400px) {
    .pharmacy-hero {
        padding: 28px 30px;
        border-radius: 16px;
    }
    .hero-icon {
        width: 65px;
        height: 65px;
        font-size: 30px;
    }
    .hero-text h1 {
        font-size: 28px;
    }
    .btn-add-pharmacy {
        padding: 14px 26px;
        font-size: 15px;
    }
    .stats-container {
        gap: 18px;
    }
    .stat-card {
        padding: 20px 22px;
    }
    .stat-value {
        font-size: 36px;
    }
    .stat-bg-icon {
        font-size: 65px;
    }
    .pharmacy-table th,
    .pharmacy-table td {
        padding: 16px 14px;
    }
    .pharmacy-logo {
        width: 44px;
        height: 44px;
        font-size: 18px;
        border-radius: 12px;
    }
    .pharmacy-name,
    .branch-name,
    .admin-name {
        font-size: 14px;
    }
    .pharmacy-email,
    .admin-email,
    .pharmacy-address {
        font-size: 12px;
    }
    .search-box input {
        width: 240px;
    }
    .search-box input:focus {
        width: 260px;
    }
    .form-body {
        padding: 28px;
    }
}

/* --- Standard laptops (1024-1200px) --- */
@media (max-width: 1200px) {
    .admin-content {
        padding: 20px;
    }
    .pharmacy-hero {
        padding: 24px 22px;
        gap: 15px;
        border-radius: 14px;
        margin-bottom: 20px;
    }
    .hero-content {
        gap: 18px;
    }
    .hero-icon {
        width: 56px;
        height: 56px;
        font-size: 26px;
        border-radius: 14px;
    }
    .hero-text h1 {
        font-size: 24px;
        margin-bottom: 4px;
    }
    .hero-text p {
        font-size: 13px;
    }
    .btn-add-pharmacy {
        padding: 12px 22px;
        font-size: 14px;
        border-radius: 10px;
        gap: 10px;
    }
    .stats-container {
        gap: 14px;
        margin-bottom: 20px;
    }
    .stat-card {
        padding: 16px 18px;
        border-radius: 12px;
    }
    .stat-value {
        font-size: 30px;
    }
    .stat-label {
        font-size: 12px;
    }
    .stat-bg-icon {
        font-size: 55px;
    }
    /* Table: reduce padding, hide less important columns */
    .table-container {
        border-radius: 14px;
    }
    .table-header {
        padding: 18px 20px;
    }
    .table-title h2 {
        font-size: 18px;
    }
    .pharmacy-table th,
    .pharmacy-table td {
        padding: 14px 10px;
        font-size: 13px;
    }
    /* Hide Logo and License columns on standard laptops */
    .pharmacy-table th.th-logo,
    .pharmacy-table td[data-label="Logo"] {
        display: none;
    }
    .pharmacy-table th.th-license,
    .pharmacy-table td[data-label="License"] {
        display: none;
    }
    .pharmacy-logo {
        width: 40px;
        height: 40px;
        font-size: 16px;
    }
    .pharmacy-name,
    .branch-name,
    .admin-name {
        font-size: 13px;
    }
    .pharmacy-email,
    .admin-email {
        font-size: 11px;
    }
    .pharmacy-address {
        font-size: 11px;
    }
    .status-pill {
        padding: 7px 14px;
        font-size: 11px;
    }
    .license-tag {
        padding: 6px 12px;
        font-size: 12px;
    }
    .btn-action {
        width: 34px;
        height: 34px;
        font-size: 14px;
        border-radius: 8px;
    }
    .action-group {
        gap: 6px;
    }
    .contact-phone {
        font-size: 12px;
    }
    .search-box input {
        width: 220px;
        padding: 12px 16px 12px 42px;
        font-size: 14px;
    }
    .search-box input:focus {
        width: 240px;
    }
    /* Form */
    .form-header {
        padding: 20px 28px;
    }
    .form-body {
        padding: 25px;
    }
    .form-container {
        border-radius: 14px;
    }
}

/* --- Tablets --- */
@media (max-width: 992px) {
    .pharmacy-hero {
        flex-direction: column;
        text-align: center;
        gap: 20px;
        padding: 28px 24px;
    }
    .hero-content {
        flex-direction: column;
    }
    .hero-text h1 {
        font-size: 26px;
    }
    .hero-text p {
        font-size: 14px;
    }
    .btn-add-pharmacy {
        width: 100%;
        justify-content: center;
    }
    .stats-container {
        grid-template-columns: repeat(3, 1fr);
        gap: 15px;
    }
    .stat-value {
        font-size: 30px;
    }
    .stat-label {
        font-size: 12px;
    }
    .form-grid {
        grid-template-columns: 1fr;
    }
    .form-group.full-width {
        grid-column: span 1;
    }
    .table-header {
        flex-direction: column;
        align-items: stretch;
    }
    .search-box {
        width: 100%;
    }
    .search-box input {
        width: 100%;
    }
    .search-box input:focus {
        width: 100%;
    }
}

/* --- Mobile: Card-based table layout --- */
@media (max-width: 768px) {
    .admin-content {
        padding: 12px;
    }
    .pharmacy-dashboard {
        padding: 0;
    }
    .pharmacy-hero {
        padding: 22px 18px;
        border-radius: 14px;
        margin-bottom: 20px;
    }
    .hero-icon {
        width: 56px;
        height: 56px;
        font-size: 24px;
        border-radius: 14px;
    }
    .hero-text h1 {
        font-size: 22px;
        margin-bottom: 4px;
    }
    .hero-text p {
        font-size: 13px;
    }
    .btn-add-pharmacy {
        padding: 12px 20px;
        font-size: 15px;
        border-radius: 10px;
    }

    /* Stats: 1 column on mobile */
    .stats-container {
        grid-template-columns: 1fr;
        gap: 12px;
        margin-bottom: 20px;
    }
    .stat-card {
        padding: 18px 20px;
        border-radius: 12px;
    }
    .stat-value {
        font-size: 28px;
        margin-bottom: 4px;
    }
    .stat-bg-icon {
        font-size: 60px;
    }

    /* Form */
    .form-container {
        border-radius: 14px;
    }
    .form-header {
        padding: 20px;
        flex-direction: column;
        gap: 15px;
        text-align: center;
    }
    .form-header-content {
        flex-direction: column;
        gap: 12px;
    }
    .form-icon {
        width: 48px;
        height: 48px;
        font-size: 22px;
        border-radius: 12px;
    }
    .form-title h2 {
        font-size: 18px;
    }
    .form-title p {
        font-size: 13px;
    }
    .btn-close-form {
        width: 38px;
        height: 38px;
        font-size: 16px;
    }
    .form-body {
        padding: 20px 16px;
    }
    .form-group-section {
        margin-bottom: 25px;
        padding-bottom: 25px;
    }
    .section-header {
        margin-bottom: 18px;
    }
    .section-header h3 {
        font-size: 16px;
    }
    .form-control {
        padding: 12px 14px;
        font-size: 14px;
        border-radius: 10px;
    }
    .form-actions {
        flex-direction: column;
        gap: 10px;
        padding-top: 20px;
    }
    .btn-cancel,
    .btn-submit {
        width: 100%;
        justify-content: center;
        padding: 13px 20px;
        font-size: 14px;
        border-radius: 10px;
    }

    /* Table header */
    .table-container {
        border-radius: 14px;
    }
    .table-header {
        padding: 18px 16px;
        gap: 12px;
    }
    .table-title i {
        font-size: 20px;
    }
    .table-title h2 {
        font-size: 17px;
    }
    .search-box input {
        padding: 12px 16px 12px 42px;
        font-size: 14px;
        border-radius: 10px;
    }

    /* === Convert table to cards === */
    .pharmacy-table thead {
        display: none;
    }
    .pharmacy-table,
    .pharmacy-table tbody,
    .pharmacy-table tr,
    .pharmacy-table td {
        display: block;
        width: 100%;
    }
    .pharmacy-table tbody tr {
        background: #fff;
        border-radius: 12px;
        margin-bottom: 12px;
        padding: 16px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.06);
        border: 1px solid #f0f0f0;
        position: relative;
    }
    .pharmacy-table tbody tr:hover {
        background: #fafbff;
    }

    .pharmacy-table td {
        padding: 6px 0;
        border-bottom: none;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    .pharmacy-table td::before {
        content: attr(data-label);
        font-weight: 600;
        font-size: 12px;
        color: #636e72;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        min-width: 90px;
        flex-shrink: 0;
    }

    /* Logo cell - hide label, center */
    .pharmacy-table td[data-label="Logo"] {
        justify-content: center;
        padding-bottom: 10px;
        margin-bottom: 8px;
        border-bottom: 1px solid #f0f0f0;
    }
    .pharmacy-table td[data-label="Logo"]::before {
        display: none;
    }

    /* Details cells - right-align values */
    .pharmacy-details,
    .branch-details,
    .admin-details,
    .contact-details {
        text-align: right;
    }

    /* Status cell */
    .pharmacy-table td[data-label="Status"] {
        justify-content: space-between;
    }
    
    /* Actions cell */
    .pharmacy-table td[data-label="Actions"] {
        justify-content: center;
        padding-top: 12px;
        margin-top: 8px;
        border-top: 1px solid #f0f0f0;
    }
    .pharmacy-table td[data-label="Actions"]::before {
        display: none;
    }
    .action-group {
        flex-direction: row;
        gap: 10px;
        justify-content: center;
        width: 100%;
    }
    .btn-action {
        width: 42px;
        height: 42px;
        font-size: 16px;
        border-radius: 10px;
    }

    .pharmacy-logo {
        width: 48px;
        height: 48px;
        font-size: 20px;
    }
    .pharmacy-name {
        font-size: 15px;
    }
    .license-tag {
        font-size: 12px;
        padding: 6px 12px;
    }

    /* Empty state */
    .empty-row td {
        padding: 40px 20px !important;
    }
    .empty-row td::before {
        display: none;
    }
    .empty-state {
        padding: 20px;
    }

    /* Alert */
    .alert {
        padding: 14px 16px;
        border-radius: 10px;
        margin-bottom: 16px;
        font-size: 14px;
    }

    /* Modal */
    .modal-overlay {
        padding: 16px;
    }
    .modal-card {
        border-radius: 18px;
    }
    .modal-header {
        padding: 22px 20px;
        flex-direction: column;
        text-align: center;
        gap: 12px;
    }
    .modal-icon-box {
        width: 50px;
        height: 50px;
        font-size: 24px;
        border-radius: 12px;
    }
    .modal-title h3 {
        font-size: 18px;
    }
    .modal-title p {
        font-size: 13px;
    }
    .modal-close {
        right: 12px;
        top: 12px;
        width: 34px;
        height: 34px;
        font-size: 14px;
    }
    .modal-body {
        padding: 20px 16px;
    }
    .credentials-card {
        border-radius: 12px;
    }
    .credentials-header {
        padding: 14px 18px;
    }
    .pharmacy-label {
        font-size: 14px;
    }
    .credential-row {
        flex-direction: column;
        align-items: flex-start;
        gap: 4px;
        padding: 12px 18px;
    }
    .credential-row.highlight {
        padding: 16px 18px;
    }
    .credential-value.password {
        font-size: 18px;
    }
    .credentials-footer {
        padding: 12px 18px;
        font-size: 12px;
    }
    .modal-footer {
        padding: 18px 16px;
        flex-direction: column;
        gap: 10px;
    }
    .btn-copy,
    .btn-done {
        padding: 12px 20px;
        font-size: 14px;
        border-radius: 10px;
    }
}

/* --- Small phones --- */
@media (max-width: 480px) {
    .admin-content {
        padding: 8px;
    }
    .pharmacy-hero {
        padding: 18px 14px;
        border-radius: 12px;
        margin-bottom: 14px;
    }
    .hero-icon {
        width: 48px;
        height: 48px;
        font-size: 20px;
        border-radius: 12px;
    }
    .hero-text h1 {
        font-size: 19px;
    }
    .hero-text p {
        font-size: 12px;
    }
    .btn-add-pharmacy {
        padding: 11px 16px;
        font-size: 14px;
        gap: 8px;
    }
    .stats-container {
        gap: 10px;
        margin-bottom: 14px;
    }
    .stat-card {
        padding: 14px 16px;
        border-radius: 10px;
        gap: 14px;
    }
    .stat-value {
        font-size: 24px;
    }
    .stat-label {
        font-size: 11px;
    }
    .stat-bg-icon {
        font-size: 50px;
    }

    .pharmacy-table tbody tr {
        padding: 14px 12px;
        margin-bottom: 10px;
        border-radius: 10px;
    }
    .pharmacy-table td {
        font-size: 13px;
        flex-direction: column;
        align-items: flex-start;
        gap: 4px;
    }
    .pharmacy-table td::before {
        font-size: 11px;
    }
    .pharmacy-details,
    .branch-details,
    .admin-details,
    .contact-details {
        text-align: left;
    }
    .pharmacy-table td[data-label="Logo"] {
        align-items: center;
    }
    .pharmacy-table td[data-label="Actions"] {
        align-items: center;
    }

    .table-header {
        padding: 14px 12px;
    }
    .table-title h2 {
        font-size: 15px;
    }
    .search-box input {
        padding: 10px 14px 10px 38px;
        font-size: 13px;
    }

    .form-body {
        padding: 16px 12px;
    }
    .form-header {
        padding: 16px 12px;
    }
    .form-control {
        padding: 10px 12px;
        font-size: 13px;
    }
    .section-header h3 {
        font-size: 15px;
    }
    .type-badge {
        padding: 10px 16px;
        font-size: 13px;
    }
    .form-hint {
        padding: 12px 14px;
        font-size: 13px;
    }

    .modal-overlay {
        padding: 10px;
    }
    .modal-card {
        border-radius: 14px;
    }
    .modal-header {
        padding: 18px 14px;
    }
    .modal-body {
        padding: 16px 12px;
    }
    .modal-footer {
        padding: 14px 12px;
    }
}
</style>

<script>
function toggleCreateForm() {
    const section = document.getElementById('createPharmacySection');
    if (section.style.display === 'none' || section.style.display === '') {
        section.style.display = 'block';
        section.scrollIntoView({ behavior: 'smooth', block: 'start' });
    } else {
        section.style.display = 'none';
    }
}

function updatePharmacyAddress(select) {
    const selectedOption = select.options[select.selectedIndex];
    const address = selectedOption.getAttribute('data-address');
    const addressInput = document.getElementById('pharmacy_address');
    if (address && addressInput) {
        addressInput.value = address;
    }
}

function searchPharmacies() {
    const input = document.getElementById('pharmacySearch');
    const filter = input.value.toLowerCase();
    const table = document.querySelector('.pharmacy-table');
    const rows = table.getElementsByTagName('tr');
    
    for (let i = 1; i < rows.length; i++) {
        const row = rows[i];
        const text = row.textContent.toLowerCase();
        if (text.indexOf(filter) > -1) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    }
}

function closeModal() {
    const modal = document.getElementById('credsModal');
    if (modal) {
        modal.style.opacity = '0';
        setTimeout(() => {
            modal.style.display = 'none';
        }, 300);
    }
}

function copyCredentials() {
    const password = '<?= htmlspecialchars($_SESSION['new_pharmacy_creds']['password'] ?? '') ?>';
    navigator.clipboard.writeText(password).then(() => {
        alert('Password copied to clipboard!');
    }).catch(() => {
        prompt('Copy this password:', password);
    });
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('credsModal');
    if (event.target === modal) {
        closeModal();
    }
}

// Show modal animation on page load if credentials exist
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('credsModal');
    if (modal) {
        modal.style.display = 'flex';
        setTimeout(() => {
            modal.style.opacity = '1';
        }, 10);
    }
});
</script>

<?php include_once('includes/footer.php'); ?>
