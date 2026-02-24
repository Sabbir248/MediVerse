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

// Handle Status Actions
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

// Fetch all pharmacies (Hospital + Outside)
$pharmacies = $conn->query("
    SELECT p.id, p.name, p.pharmacy_type, p.license_number, p.phone, p.email, p.address, p.status, p.created_at,
           hb.branch_name, 
           h.name as hospital_name,
           u.full_name as admin_name,
           u.email as admin_email,
           u.phone as admin_phone
    FROM pharmacies p
    LEFT JOIN hospital_branches hb ON p.branch_id = hb.id
    LEFT JOIN hospitals h ON hb.hospital_id = h.id
    LEFT JOIN pharmacy_admins pa ON p.id = pa.pharmacy_id
    LEFT JOIN users u ON pa.user_id = u.id
    ORDER BY p.created_at DESC
");

// Get statistics (single query instead of 5)
$pharmacy_stats = $conn->query("
    SELECT
        COUNT(*) as total,
        SUM(pharmacy_type = 'Hospital') as hospital,
        SUM(pharmacy_type = 'Outside') as outside,
        SUM(status = 'Active') as active,
        SUM(status = 'Suspended') as suspended
    FROM pharmacies
")->fetch_assoc();
$total_pharmacies = $pharmacy_stats['total'];
$hospital_pharmacies = $pharmacy_stats['hospital'];
$outside_pharmacies = $pharmacy_stats['outside'];
$active_pharmacies = $pharmacy_stats['active'];
$suspended_pharmacies = $pharmacy_stats['suspended'];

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
                            <i class="fas fa-pills"></i>
                        </div>
                        <div class="hero-text">
                            <h1>Pharmacy Directory</h1>
                            <p>Manage all hospital and partner pharmacies across the platform</p>
                        </div>
                    </div>
                    <div class="hero-actions">
                        <a href="pharmacy_applications.php" class="btn-view-apps">
                            <i class="fas fa-file-alt"></i>
                            <span>View Applications</span>
                        </a>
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
                    <div class="stat-card hospital">
                        <div class="stat-bg-icon">
                            <i class="fas fa-hospital"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value"><?= $hospital_pharmacies ?></div>
                            <div class="stat-label">Hospital Pharmacies</div>
                        </div>
                        <div class="stat-card-border"></div>
                    </div>
                    <div class="stat-card outside">
                        <div class="stat-bg-icon">
                            <i class="fas fa-store-alt"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value"><?= $outside_pharmacies ?></div>
                            <div class="stat-label">Partner Pharmacies</div>
                        </div>
                        <div class="stat-card-border"></div>
                    </div>
                    <div class="stat-card active">
                        <div class="stat-bg-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value"><?= $active_pharmacies ?></div>
                            <div class="stat-label">Active</div>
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

                <!-- Pharmacies Table -->
                <div class="table-container">
                    <div class="table-header">
                        <div class="table-title">
                            <i class="fas fa-list"></i>
                            <h2>All Pharmacies</h2>
                        </div>
                        <div class="table-actions">
                            <div class="filter-tabs">
                                <button class="filter-tab active" data-filter="all">All</button>
                                <button class="filter-tab" data-filter="Hospital">Hospital</button>
                                <button class="filter-tab" data-filter="Outside">Partner</button>
                            </div>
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
                                    <th class="th-type">Type</th>
                                    <th class="th-location">Location</th>
                                    <th class="th-admin">Admin</th>
                                    <th class="th-contact">Contact</th>
                                    <th class="th-status">Status</th>
                                    <th class="th-actions">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="pharmacyTableBody">
                                <?php if($pharmacies && $pharmacies->num_rows > 0): ?>
                                    <?php while($p = $pharmacies->fetch_assoc()): ?>
                                        <tr data-type="<?= $p['pharmacy_type'] ?>">
                                            <td>
                                                <div class="logo-container">
                                                    <div class="pharmacy-logo <?= strtolower($p['pharmacy_type']) ?>">
                                                        <i class="fas <?= $p['pharmacy_type'] === 'Hospital' ? 'fa-hospital' : 'fa-store-alt' ?>"></i>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="pharmacy-details">
                                                    <span class="pharmacy-name"><?= htmlspecialchars($p['name']) ?></span>
                                                    <span class="pharmacy-license">
                                                        <i class="fas fa-id-card"></i>
                                                        <?= htmlspecialchars($p['license_number']) ?>
                                                    </span>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="type-pill type-<?= strtolower($p['pharmacy_type']) ?>">
                                                    <?= $p['pharmacy_type'] === 'Hospital' ? '<i class="fas fa-hospital"></i>' : '<i class="fas fa-store-alt"></i>' ?>
                                                    <?= htmlspecialchars($p['pharmacy_type']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="location-details">
                                                    <?php if($p['pharmacy_type'] === 'Hospital'): ?>
                                                        <span class="location-hospital"><?= htmlspecialchars($p['hospital_name'] ?: 'N/A') ?></span>
                                                        <span class="location-branch">
                                                            <i class="fas fa-code-branch"></i>
                                                            <?= htmlspecialchars($p['branch_name'] ?: 'Main Branch') ?>
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="location-address"><?= htmlspecialchars($p['address']) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="admin-details">
                                                    <span class="admin-name"><?= htmlspecialchars($p['admin_name'] ?: 'Not Assigned') ?></span>
                                                    <span class="admin-email"><?= htmlspecialchars($p['admin_email'] ?: 'N/A') ?></span>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="contact-details">
                                                    <span class="contact-phone">
                                                        <i class="fas fa-phone"></i>
                                                        <?= htmlspecialchars($p['phone']) ?>
                                                    </span>
                                                    <span class="contact-email">
                                                        <i class="fas fa-envelope"></i>
                                                        <?= htmlspecialchars($p['email']) ?>
                                                    </span>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="status-pill status-<?= strtolower($p['status']) ?>">
                                                    <?= htmlspecialchars($p['status']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="action-group">
                                                    <?php if($p['status'] === 'Active'): ?>
                                                        <a href="?action=suspend&id=<?= $p['id'] ?>" class="btn-action suspend" title="Suspend" onclick="return confirm('Suspend this pharmacy?')">
                                                            <i class="fas fa-ban"></i>
                                                        </a>
                                                    <?php else: ?>
                                                        <a href="?action=activate&id=<?= $p['id'] ?>" class="btn-action activate" title="Activate">
                                                            <i class="fas fa-check"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                    <a href="?action=delete&id=<?= $p['id'] ?>" class="btn-action delete" title="Delete" onclick="return confirm('Delete this pharmacy?')">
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
                                                    <i class="fas fa-store-slash"></i>
                                                </div>
                                                <h3>No Pharmacies Found</h3>
                                                <p>No pharmacies registered on the platform yet</p>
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

<script>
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

// Filter tabs functionality
document.querySelectorAll('.filter-tab').forEach(tab => {
    tab.addEventListener('click', function() {
        document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
        this.classList.add('active');
        
        const filter = this.dataset.filter;
        const rows = document.querySelectorAll('#pharmacyTableBody tr');
        
        rows.forEach(row => {
            if (filter === 'all') {
                row.style.display = '';
            } else {
                const type = row.dataset.type;
                row.style.display = (type === filter) ? '' : 'none';
            }
        });
    });
});
</script>

<?php include_once('includes/footer.php'); ?>
