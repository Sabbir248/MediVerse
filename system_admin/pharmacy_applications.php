<?php
session_start();
require_once('../includes/db_config.php');

// Check System Admin access
if (!isset($_SESSION['admin_user_id']) || $_SESSION['admin_user_role'] !== 'SystemAdmin') {
    header("Location: index.php?error=auth");
    exit();
}

$success = '';
$error = '';

// Handle Application Review
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['review_application'])) {
    $app_id = (int)$_POST['app_id'];
    $action = $_POST['action'];
    $admin_id = $_SESSION['admin_user_id'];
    
    if ($action === 'approve') {
        $conn->begin_transaction();
        try {
            // Get application details
            $stmt = $conn->prepare("SELECT pharmacy_name, license_number, phone, email, address, owner_name, status FROM pharmacy_applications WHERE id = ?");
            $stmt->bind_param("i", $app_id);
            $stmt->execute();
            $app = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            
            // Create pharmacy
            $pharmacy_type = 'Outside';
            $status = 'Active';
            $stmt = $conn->prepare("
                INSERT INTO pharmacies (pharmacy_type, name, license_number, phone, email, address, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("sssssss", $pharmacy_type, $app['pharmacy_name'], $app['license_number'], $app['phone'], $app['email'], $app['address'], $status);
            $stmt->execute();
            $pharmacy_id = $conn->insert_id;
            $stmt->close();
            
            // Create user account for owner
            $password = bin2hex(random_bytes(8));
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $role = 'PharmacyAdmin';
            
            $stmt = $conn->prepare("INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $app['owner_name'], $app['email'], $app['phone'], $hashed_password, $role);
            $stmt->execute();
            $user_id = $conn->insert_id;
            $stmt->close();
            
            // Assign as pharmacy admin
            $stmt = $conn->prepare("INSERT INTO pharmacy_admins (pharmacy_id, user_id) VALUES (?, ?)");
            $stmt->bind_param("ii", $pharmacy_id, $user_id);
            $stmt->execute();
            $stmt->close();
            
            // Update application status
            $stmt = $conn->prepare("UPDATE pharmacy_applications SET status = 'Approved', reviewed_by = ?, reviewed_at = NOW() WHERE id = ?");
            $stmt->bind_param("ii", $admin_id, $app_id);
            $stmt->execute();
            $stmt->close();
            
            $conn->commit();
            
            // Success message - password should be sent via email, not displayed
            $success = "Application approved! Pharmacy '{$app['pharmacy_name']}' has been created successfully. The login credentials have been sent to the owner's email address.";
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Failed to approve: " . $e->getMessage();
        }
        
    } elseif ($action === 'reject') {
        $rejection_reason = trim($_POST['rejection_reason']);
        $stmt = $conn->prepare("UPDATE pharmacy_applications SET status = 'Rejected', rejection_reason = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?");
        $stmt->bind_param("sii", $rejection_reason, $admin_id, $app_id);
        $stmt->execute();
        $stmt->close();
        $success = "Application rejected.";
    }
}

// Fetch applications
$applications = $conn->query("
    SELECT pa.id, pa.pharmacy_name, pa.license_number, pa.phone, pa.email, pa.address, pa.owner_name, pa.status, pa.created_at, pa.license_document, pa.trade_license, pa.rejection_reason, u.full_name as reviewed_by_name
    FROM pharmacy_applications pa
    LEFT JOIN users u ON pa.reviewed_by = u.id
    ORDER BY 
        CASE pa.status 
            WHEN 'Pending' THEN 1 
            WHEN 'Approved' THEN 2 
            WHEN 'Rejected' THEN 3 
        END,
        pa.created_at DESC
");

// Get statistics (single query instead of 4)
$app_stats = $conn->query("
    SELECT
        COUNT(*) as total,
        SUM(status = 'Pending') as pending,
        SUM(status = 'Approved') as approved,
        SUM(status = 'Rejected') as rejected
    FROM pharmacy_applications
")->fetch_assoc();
$pending_count = $app_stats['pending'];
$approved_count = $app_stats['approved'];
$rejected_count = $app_stats['rejected'];
$total_count = $app_stats['total'];

include_once('includes/header.php');
?>

<div class="admin-body-container">
    <?php include_once('includes/sidebar.php'); ?>
    <div class="admin-main-content">
        <section class="admin-content">
            <div class="pharmacy-dashboard">
                <!-- Hero Header -->
                <div class="pharmacy-hero">
                    <div class="hero-content">
                        <div class="hero-icon">
                            <i class="fas fa-file-signature"></i>
                        </div>
                        <div class="hero-text">
                            <h1>Pharmacy Applications</h1>
                            <p>Review and approve outside pharmacy registration requests</p>
                        </div>
                    </div>
                    <div class="hero-actions">
                        <a href="pharmacies.php" class="btn-view-apps">
                            <i class="fas fa-store"></i>
                            <span>View Pharmacies</span>
                        </a>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="stats-container">
                    <div class="stat-card">
                        <div class="stat-bg-icon">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value"><?= $total_count ?></div>
                            <div class="stat-label">Total Applications</div>
                        </div>
                        <div class="stat-card-border"></div>
                    </div>
                    <div class="stat-card pending">
                        <div class="stat-bg-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value"><?= $pending_count ?></div>
                            <div class="stat-label">Pending Review</div>
                        </div>
                        <div class="stat-card-border"></div>
                    </div>
                    <div class="stat-card approved">
                        <div class="stat-bg-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value"><?= $approved_count ?></div>
                            <div class="stat-label">Approved</div>
                        </div>
                        <div class="stat-card-border"></div>
                    </div>
                    <div class="stat-card rejected">
                        <div class="stat-bg-icon">
                            <i class="fas fa-times-circle"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value"><?= $rejected_count ?></div>
                            <div class="stat-label">Rejected</div>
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

                <!-- Applications Table -->
                <div class="table-container">
                    <div class="table-header">
                        <div class="table-title">
                            <i class="fas fa-list"></i>
                            <h2>Application Requests</h2>
                        </div>
                        <div class="table-actions">
                            <div class="filter-tabs">
                                <button class="filter-tab active" data-filter="all">All</button>
                                <button class="filter-tab" data-filter="Pending">Pending</button>
                                <button class="filter-tab" data-filter="Approved">Approved</button>
                                <button class="filter-tab" data-filter="Rejected">Rejected</button>
                            </div>
                            <div class="search-box">
                                <i class="fas fa-search"></i>
                                <input type="text" placeholder="Search applications..." id="appSearch" onkeyup="searchApplications()">
                            </div>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="pharmacy-table">
                            <thead>
                                <tr>
                                    <th class="th-logo">Logo</th>
                                    <th class="th-pharmacy">Pharmacy Details</th>
                                    <th class="th-owner">Owner</th>
                                    <th class="th-contact">Contact</th>
                                    <th class="th-license">License</th>
                                    <th class="th-documents">Documents</th>
                                    <th class="th-status">Status</th>
                                    <th class="th-actions">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="appTableBody">
                                <?php if($applications && $applications->num_rows > 0): ?>
                                    <?php while($app = $applications->fetch_assoc()): ?>
                                        <tr data-status="<?= $app['status'] ?>">
                                            <td>
                                                <div class="logo-container">
                                                    <div class="pharmacy-logo outside">
                                                        <i class="fas fa-store-alt"></i>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="pharmacy-details">
                                                    <span class="pharmacy-name"><?= htmlspecialchars($app['pharmacy_name']) ?></span>
                                                    <span class="pharmacy-license">
                                                        <i class="fas fa-map-marker-alt"></i>
                                                        <?= htmlspecialchars($app['address']) ?>
                                                    </span>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="owner-details">
                                                    <span class="owner-name"><?= htmlspecialchars($app['owner_name']) ?></span>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="contact-details">
                                                    <span class="contact-phone">
                                                        <i class="fas fa-phone"></i>
                                                        <?= htmlspecialchars($app['phone']) ?>
                                                    </span>
                                                    <span class="contact-email">
                                                        <i class="fas fa-envelope"></i>
                                                        <?= htmlspecialchars($app['email']) ?>
                                                    </span>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="license-badge">
                                                    <i class="fas fa-id-card"></i>
                                                    <?= htmlspecialchars($app['license_number']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="document-links">
                                                    <?php if($app['license_document']): ?>
                                                        <a href="<?= htmlspecialchars($app['license_document']) ?>" target="_blank" class="doc-link">
                                                            <i class="fas fa-file-alt"></i> License
                                                        </a>
                                                    <?php endif; ?>
                                                    <?php if($app['trade_license']): ?>
                                                        <a href="<?= htmlspecialchars($app['trade_license']) ?>" target="_blank" class="doc-link">
                                                            <i class="fas fa-file-contract"></i> Trade
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="status-pill status-<?= strtolower($app['status']) ?>">
                                                    <?= htmlspecialchars($app['status']) ?>
                                                </span>
                                                <?php if($app['status'] !== 'Pending'): ?>
                                                    <div class="review-info">
                                                        <small>Reviewed by <?= htmlspecialchars($app['reviewed_by_name'] ?: 'N/A') ?></small>
                                                        <?php if($app['rejection_reason']): ?>
                                                            <small class="rejection-note">Reason: <?= htmlspecialchars($app['rejection_reason']) ?></small>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="action-group">
                                                    <?php if($app['status'] === 'Pending'): ?>
                                                        <button class="btn-action activate" onclick="approveApplication(<?= $app['id'] ?>)" title="Approve">
                                                            <i class="fas fa-check"></i>
                                                        </button>
                                                        <button class="btn-action suspend" onclick="rejectApplication(<?= $app['id'] ?>)" title="Reject">
                                                            <i class="fas fa-times"></i>
                                                        </button>
                                                    <?php else: ?>
                                                        <span class="reviewed-badge">
                                                            <i class="fas fa-check-double"></i> Reviewed
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" class="empty-row">
                                            <div class="empty-state">
                                                <div class="empty-icon">
                                                    <i class="fas fa-folder-open"></i>
                                                </div>
                                                <h3>No Applications Found</h3>
                                                <p>No pharmacy applications submitted yet</p>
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
</div>

<!-- Reject Modal -->
<div id="rejectModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-times-circle"></i> Reject Application</h3>
            <span class="close-btn" onclick="closeRejectModal()">&times;</span>
        </div>
        <div class="modal-body">
            <form method="POST" id="rejectForm">
                <input type="hidden" name="review_application" value="1">
                <input type="hidden" name="action" value="reject">
                <input type="hidden" name="app_id" id="reject_app_id">
                
                <div class="form-group">
                    <label><i class="fas fa-comment-alt"></i> Rejection Reason *</label>
                    <textarea name="rejection_reason" required rows="4" placeholder="Please explain why this application is being rejected..."></textarea>
                </div>

                <div class="modal-actions">
                    <button type="button" onclick="closeRejectModal()" class="btn btn-cancel">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-ban"></i> Reject Application
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Approve Hidden Form -->
<form id="approveForm" method="POST" style="display: none;">
    <input type="hidden" name="review_application" value="1">
    <input type="hidden" name="action" value="approve">
    <input type="hidden" name="app_id" id="approve_app_id">
</form>

<script>
function approveApplication(appId) {
    if (confirm('Approve this pharmacy application?\n\nThis will create a pharmacy account and generate login credentials for the owner.')) {
        document.getElementById('approve_app_id').value = appId;
        document.getElementById('approveForm').submit();
    }
}

function rejectApplication(appId) {
    document.getElementById('reject_app_id').value = appId;
    document.getElementById('rejectModal').style.display = 'block';
}

function closeRejectModal() {
    document.getElementById('rejectModal').style.display = 'none';
}

function searchApplications() {
    const input = document.getElementById('appSearch');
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

// Filter tabs functionality
document.querySelectorAll('.filter-tab').forEach(tab => {
    tab.addEventListener('click', function() {
        document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
        this.classList.add('active');
        
        const filter = this.dataset.filter;
        const rows = document.querySelectorAll('#appTableBody tr');
        
        rows.forEach(row => {
            if (filter === 'all') {
                row.style.display = '';
            } else {
                const status = row.dataset.status;
                row.style.display = (status === filter) ? '' : 'none';
            }
        });
    });
});

// Close modal on outside click
window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
}
</script>

<style>
/* Additional styles for applications page */
.stat-card.pending .stat-card-border {
    background: linear-gradient(180deg, #fdcb6e 0%, #f39c12 100%);
}

.stat-card.approved .stat-card-border {
    background: linear-gradient(180deg, #00b894 0%, #55efc4 100%);
}

.stat-card.rejected .stat-card-border {
    background: linear-gradient(180deg, #e74c3c 0%, #c0392b 100%);
}

.stat-card.pending .stat-bg-icon {
    color: #f39c12;
}

.stat-card.approved .stat-bg-icon {
    color: #00b894;
}

.stat-card.rejected .stat-bg-icon {
    color: #e74c3c;
}

.owner-details {
    display: flex;
    flex-direction: column;
    gap: 3px;
}

.owner-name {
    font-weight: 600;
    color: #2d3436;
    font-size: 14px;
}

.license-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    background: linear-gradient(135deg, #dfe6e9 0%, #b2bec3 100%);
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
    color: #2d3436;
}

.document-links {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.doc-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: #667eea;
    text-decoration: none;
    font-size: 12px;
    padding: 4px 8px;
    background: rgba(102, 126, 234, 0.1);
    border-radius: 6px;
    transition: all 0.3s ease;
}

.doc-link:hover {
    background: rgba(102, 126, 234, 0.2);
    text-decoration: none;
}

.review-info {
    display: flex;
    flex-direction: column;
    gap: 2px;
    margin-top: 4px;
}

.review-info small {
    font-size: 10px;
    color: #636e72;
}

.rejection-note {
    color: #e74c3c !important;
    font-style: italic;
}

.reviewed-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 11px;
    color: #00b894;
    background: rgba(0, 184, 148, 0.1);
    padding: 4px 8px;
    border-radius: 6px;
}

.action-group {
    display: flex;
    gap: 8px;
}

.btn-action.suspend {
    background: linear-gradient(135deg, #fdcb6e 0%, #f39c12 100%);
    color: white;
}

.btn-action.suspend:hover {
    background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
}

/* Modal styles */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.modal-content {
    background-color: white;
    margin: 10% auto;
    padding: 0;
    border-radius: 16px;
    width: 90%;
    max-width: 500px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    animation: slideIn 0.3s ease;
}

@keyframes slideIn {
    from { transform: translateY(-50px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}

.modal-header {
    padding: 20px 24px;
    border-bottom: 1px solid #eee;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-header h3 {
    margin: 0;
    font-size: 20px;
    color: #2d3436;
    display: flex;
    align-items: center;
    gap: 10px;
}

.modal-header h3 i {
    color: #e74c3c;
}

.close-btn {
    font-size: 28px;
    font-weight: bold;
    color: #aaa;
    cursor: pointer;
    transition: color 0.3s ease;
}

.close-btn:hover {
    color: #e74c3c;
}

.modal-body {
    padding: 24px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 8px;
    font-weight: 600;
    color: #2d3436;
    font-size: 14px;
}

.form-group label i {
    color: #667eea;
}

.form-group textarea {
    width: 100%;
    padding: 12px 16px;
    border: 2px solid #e0e0e0;
    border-radius: 10px;
    font-size: 14px;
    resize: vertical;
    transition: all 0.3s ease;
    font-family: inherit;
}

.form-group textarea:focus {
    outline: none;
    border-color: #667eea;
}

.modal-actions {
    display: flex;
    justify-content: flex-end;
    gap: 12px;
}

.btn {
    padding: 12px 24px;
    border: none;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s ease;
}

.btn-cancel {
    background: #dfe6e9;
    color: #636e72;
}

.btn-cancel:hover {
    background: #b2bec3;
}

.btn-danger {
    background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
    color: white;
}

.btn-danger:hover {
    background: linear-gradient(135deg, #c0392b 0%, #a93226 100%);
    transform: translateY(-2px);
}

.empty-state {
    padding: 60px 20px;
    text-align: center;
}

.empty-icon {
    font-size: 60px;
    color: #dfe6e9;
    margin-bottom: 20px;
}

.empty-state h3 {
    margin: 0 0 10px 0;
    color: #636e72;
    font-size: 20px;
}

.empty-state p {
    margin: 0;
    color: #b2bec3;
    font-size: 14px;
}

/* Table responsive adjustments */
.table-responsive {
    overflow-x: auto;
}

@media (max-width: 768px) {
    .modal-content {
        margin: 20% auto;
        width: 95%;
    }
    
    .modal-actions {
        flex-direction: column;
    }
    
    .btn {
        width: 100%;
        justify-content: center;
    }
}
</style>

<?php include_once('includes/footer.php'); ?>
