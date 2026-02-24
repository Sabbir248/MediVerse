<?php
/**
 * Activity Logs Viewer
 * Admin Dashboard - System-wide Activity Monitoring
 */

include_once('../includes/db_config.php');
include_once('includes/header.php');
include_once('../includes/ActivityLog.php');

// Security Check: Only SystemAdmin and SuperHospitalAdmin can access
if (!isset($_SESSION['admin_user_role']) || !in_array($_SESSION['admin_user_role'], ['SystemAdmin', 'SuperHospitalAdmin'])) {
    echo "<div class='admin-main-content'><div class='permission-denied'><i class='fas fa-exclamation-triangle'></i><h3>Permission Denied</h3><p>You don't have permission to access this page.</p></div></div>";
    include_once('includes/footer.php');
    exit();
}

$activityLog = new ActivityLog($conn);

// Get filter parameters
$filter_user = $_GET['filter_user'] ?? '';
$filter_category = $_GET['filter_category'] ?? '';
$filter_action = $_GET['filter_action'] ?? '';
$filter_severity = $_GET['filter_severity'] ?? '';
$filter_start_date = $_GET['filter_start_date'] ?? '';
$filter_end_date = $_GET['filter_end_date'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 50;
$offset = ($page - 1) * $limit;

// Build filters array
$filters = [];
if (!empty($filter_user)) $filters['user_id'] = (int)$filter_user;
if (!empty($filter_category)) $filters['category'] = $filter_category;
if (!empty($filter_action)) $filters['action'] = $filter_action;
if (!empty($filter_severity)) $filters['severity'] = $filter_severity;
if (!empty($filter_start_date)) $filters['start_date'] = $filter_start_date;
if (!empty($filter_end_date)) $filters['end_date'] = $filter_end_date;

// Get logs and count
$logs = $activityLog->getActivityLogs($filters, $limit, $offset);
$total_logs = $activityLog->getActivityLogsCount($filters);
$total_pages = ceil($total_logs / $limit);

// Get unique categories
$categories_stmt = $conn->prepare("SELECT DISTINCT alc.category_name FROM activity_logs al JOIN activity_log_actions ala ON al.action_id = ala.id JOIN activity_log_categories alc ON ala.category_id = alc.id WHERE al.deleted_at IS NULL ORDER BY alc.category_name");
$categories_stmt->execute();
$categories_result = $categories_stmt->get_result();

// Get users for dropdown
$users_stmt = $conn->prepare("SELECT id, full_name, email FROM vw_active_users ORDER BY full_name ASC LIMIT 100");
$users_stmt->execute();
$users_result = $users_stmt->get_result();

// Get severity counts
$severity_counts = [];
$severity_stmt = $conn->prepare("SELECT ala.severity_level as severity_level, COUNT(*) as count FROM activity_logs al JOIN activity_log_actions ala ON al.action_id = ala.id WHERE al.deleted_at IS NULL GROUP BY ala.severity_level");
$severity_stmt->execute();
$severity_result = $severity_stmt->get_result();
while ($row = $severity_result->fetch_assoc()) {
    $severity_counts[$row['severity_level']] = $row['count'];
}
$severity_stmt->close();

?>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <!-- Header Section -->
        <div class="page-header">
            <div class="header-content">
                <div class="header-icon">
                    <i class="fas fa-clipboard-list"></i>
                </div>
                <div class="header-text">
                    <h1>Activity Logs</h1>
                    <p>Monitor system-wide activities and audit trails</p>
                </div>
            </div>
            <div class="header-actions">
                <a href="activity_logs.php" class="btn btn-outline">
                    <i class="fas fa-sync-alt"></i> Refresh
                </a>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-row">
            <div class="stat-card primary">
                <div class="stat-icon">
                    <i class="fas fa-list"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-number"><?= number_format($total_logs) ?></span>
                    <span class="stat-label">Total Logs</span>
                </div>
            </div>
            <div class="stat-card success">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-number"><?= number_format($severity_counts['INFO'] ?? 0) ?></span>
                    <span class="stat-label">Info Events</span>
                </div>
            </div>
            <div class="stat-card warning">
                <div class="stat-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-number"><?= number_format($severity_counts['WARNING'] ?? 0) ?></span>
                    <span class="stat-label">Warnings</span>
                </div>
            </div>
            <div class="stat-card danger">
                <div class="stat-icon">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-number"><?= number_format($severity_counts['CRITICAL'] ?? 0) ?></span>
                    <span class="stat-label">Critical</span>
                </div>
            </div>
        </div>

        <!-- Filter Panel -->
        <div class="filter-card">
            <div class="filter-header">
                <h3><i class="fas fa-filter"></i> Filter Logs</h3>
                <a href="activity_logs.php" class="btn btn-sm btn-outline">Clear All</a>
            </div>
            <form action="activity_logs.php" method="GET" class="filter-form">
                <div class="filter-grid">
                    <div class="filter-group">
                        <label><i class="fas fa-user"></i> User</label>
                        <select name="filter_user" class="form-select">
                            <option value="">All Users</option>
                            <?php while ($user = $users_result->fetch_assoc()): ?>
                                <option value="<?= $user['id'] ?>" <?= $filter_user == $user['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($user['full_name']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label><i class="fas fa-tag"></i> Category</label>
                        <select name="filter_category" class="form-select">
                            <option value="">All Categories</option>
                            <?php while ($cat = $categories_result->fetch_assoc()): ?>
                                <option value="<?= $cat['category_name'] ?>" <?= $filter_category == $cat['category_name'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['category_name']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label><i class="fas fa-exclamation-circle"></i> Severity</label>
                        <select name="filter_severity" class="form-select">
                            <option value="">All Severities</option>
                            <option value="INFO" <?= $filter_severity == 'INFO' ? 'selected' : '' ?>>Info</option>
                            <option value="WARNING" <?= $filter_severity == 'WARNING' ? 'selected' : '' ?>>Warning</option>
                            <option value="CRITICAL" <?= $filter_severity == 'CRITICAL' ? 'selected' : '' ?>>Critical</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label><i class="fas fa-calendar-alt"></i> Start Date</label>
                        <input type="date" name="filter_start_date" class="form-input" value="<?= $filter_start_date ?>">
                    </div>
                    <div class="filter-group">
                        <label><i class="fas fa-calendar-alt"></i> End Date</label>
                        <input type="date" name="filter_end_date" class="form-input" value="<?= $filter_end_date ?>">
                    </div>
                    <div class="filter-group filter-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Apply
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Activity Logs Table -->
        <div class="table-card">
            <div class="table-header">
                <h3><i class="fas fa-history"></i> Activity Records</h3>
                <span class="record-count"><?= number_format($total_logs) ?> records</span>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th><i class="fas fa-hashtag"></i> ID</th>
                            <th><i class="fas fa-clock"></i> Time</th>
                            <th><i class="fas fa-user"></i> User</th>
                            <th><i class="fas fa-tag"></i> Category</th>
                            <th><i class="fas fa-bolt"></i> Severity</th>
                            <th><i class="fas fa-align-left"></i> Description</th>
                            <th><i class="fas fa-globe"></i> IP</th>
                            <th><i class="fas fa-flag"></i> Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($logs) > 0): ?>
                            <?php foreach ($logs as $log): ?>
                                <tr class="log-row">
                                    <td data-label="ID">#<?= $log['id'] ?></td>
                                    <td data-label="Time">
                                        <div class="time-cell">
                                            <span class="date"><?= date('M d, Y', strtotime($log['created_at'])) ?></span>
                                            <span class="time"><?= date('h:i:s A', strtotime($log['created_at'])) ?></span>
                                        </div>
                                    </td>
                                    <td data-label="User">
                                        <div class="user-cell">
                                            <?php if ($log['user_id']): ?>
                                                <div class="user-avatar"><?= strtoupper(substr($log['full_name'] ?? 'U', 0, 1)) ?></div>
                                                <div class="user-info">
                                                    <span class="user-name"><?= htmlspecialchars($log['full_name'] ?? 'Unknown') ?></span>
                                                    <span class="user-role"><?= htmlspecialchars($log['role'] ?? 'N/A') ?></span>
                                                </div>
                                            <?php else: ?>
                                                <div class="user-avatar system"><i class="fas fa-cog"></i></div>
                                                <div class="user-info">
                                                    <span class="user-name">System</span>
                                                    <span class="user-role">Automated</span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td data-label="Category">
                                        <span class="category-badge"><?= htmlspecialchars($log['category_name'] ?? 'N/A') ?></span>
                                    </td>
                                    <td data-label="Severity">
                                        <?php $severity = $log['severity_level'] ?? 'INFO'; $severity_class = strtolower($severity); ?>
                                        <span class="severity-badge <?= $severity_class ?>">
                                            <i class="fas fa-<?= $severity_class === 'critical' ? 'times' : ($severity_class === 'warning' ? 'exclamation' : 'info') ?>"></i>
                                            <?= $severity ?>
                                        </span>
                                    </td>
                                    <td data-label="Description">
                                        <div class="description-cell">
                                            <?= htmlspecialchars(substr($log['description'] ?? 'N/A', 0, 80)) ?>
                                            <?php if (strlen($log['description'] ?? '') > 80): ?>...<?php endif; ?>
                                        </div>
                                    </td>
                                    <td data-label="IP"><?= htmlspecialchars($log['ip_address'] ?? 'N/A') ?></td>
                                    <td data-label="Status">
                                        <?php $status = $log['status'] ?? 'SUCCESS'; $status_class = strtolower($status); ?>
                                        <span class="status-badge <?= $status_class ?>"><?= $status ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr class="empty-row">
                                <td colspan="8">
                                    <div class="empty-state">
                                        <i class="fas fa-inbox"></i>
                                        <h3>No Activity Logs Found</h3>
                                        <p>Try adjusting your filters.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="pagination-container">
                <span class="pagination-info">Page <?= $page ?> of <?= $total_pages ?></span>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="activity_logs.php?page=1" class="page-btn"><i class="fas fa-angle-double-left"></i></a>
                        <a href="activity_logs.php?page=<?= $page - 1 ?>" class="page-btn"><i class="fas fa-chevron-left"></i></a>
                    <?php endif; ?>
                    
                    <?php $start_page = max(1, $page - 2); $end_page = min($total_pages, $page + 2); ?>
                    <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                        <a href="activity_logs.php?page=<?= $i ?>" class="page-btn <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>

                    <?php if ($page < $total_pages): ?>
                        <a href="activity_logs.php?page=<?= $page + 1 ?>" class="page-btn"><i class="fas fa-chevron-right"></i></a>
                        <a href="activity_logs.php?page=<?= $total_pages ?>" class="page-btn"><i class="fas fa-angle-double-right"></i></a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

    </section>
</div>

<?php
$categories_stmt->close();
$users_stmt->close();
include_once('includes/footer.php');
?>

<style>
/* Activity Logs Styles */
.admin-content {
    padding: 20px;
}

/* Page Header */
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 20px;
    padding: 20px;
    background: white;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

.header-content {
    display: flex;
    align-items: center;
    gap: 15px;
}

.header-icon {
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, #667eea, #764ba2);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 22px;
}

.header-text h1 {
    margin: 0;
    font-size: 24px;
    color: #1a1a2e;
}

.header-text p {
    margin: 3px 0 0;
    color: #6c757d;
    font-size: 13px;
}

/* Buttons */
.btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 10px 16px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    border: none;
    text-decoration: none;
    transition: all 0.2s;
}

.btn-primary {
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: white;
}

.btn-outline {
    background: white;
    color: #495057;
    border: 2px solid #e9ecef;
}

.btn-outline:hover {
    border-color: #667eea;
    color: #667eea;
}

.btn-sm {
    padding: 6px 12px;
    font-size: 12px;
}

/* Stats Row */
.stats-row {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
    margin-bottom: 20px;
}

.stat-card {
    background: white;
    border-radius: 10px;
    padding: 18px;
    display: flex;
    align-items: center;
    gap: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

.stat-icon {
    width: 45px;
    height: 45px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    color: white;
}

.stat-card.primary .stat-icon { background: linear-gradient(135deg, #667eea, #764ba2); }
.stat-card.success .stat-icon { background: linear-gradient(135deg, #11998e, #38ef7d); }
.stat-card.warning .stat-icon { background: linear-gradient(135deg, #f093fb, #f5576c); }
.stat-card.danger .stat-icon { background: linear-gradient(135deg, #eb3349, #f45c43); }

.stat-info {
    display: flex;
    flex-direction: column;
}

.stat-number {
    font-size: 24px;
    font-weight: 700;
    color: #1a1a2e;
}

.stat-label {
    font-size: 12px;
    color: #6c757d;
}

/* Filter Card */
.filter-card {
    background: white;
    border-radius: 10px;
    margin-bottom: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    overflow: hidden;
}

.filter-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 18px;
    background: #f8f9fa;
    border-bottom: 1px solid #e9ecef;
}

.filter-header h3 {
    margin: 0;
    font-size: 15px;
    color: #1a1a2e;
}

.filter-header h3 i {
    color: #667eea;
    margin-right: 8px;
}

.filter-form {
    padding: 15px;
}

.filter-grid {
    display: grid;
    grid-template-columns: repeat(6, 1fr);
    gap: 12px;
    align-items: end;
}

.filter-group {
    display: flex;
    flex-direction: column;
}

.filter-group label {
    font-size: 11px;
    font-weight: 600;
    color: #6c757d;
    margin-bottom: 5px;
    text-transform: uppercase;
}

.filter-group label i {
    color: #667eea;
    margin-right: 4px;
}

.form-input, .form-select {
    padding: 8px 12px;
    border: 2px solid #e9ecef;
    border-radius: 6px;
    font-size: 13px;
    transition: border-color 0.2s;
}

.form-input:focus, .form-select:focus {
    outline: none;
    border-color: #667eea;
}

/* Table Card */
.table-card {
    background: white;
    border-radius: 10px;
    margin-bottom: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    overflow: hidden;
}

.table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 18px;
    background: #f8f9fa;
    border-bottom: 1px solid #e9ecef;
}

.table-header h3 {
    margin: 0;
    font-size: 15px;
    color: #1a1a2e;
}

.table-header h3 i {
    color: #667eea;
    margin-right: 8px;
}

.record-count {
    font-size: 12px;
    color: #6c757d;
    background: #e9ecef;
    padding: 4px 10px;
    border-radius: 15px;
}

.table-responsive {
    overflow-x: auto;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
}

.data-table thead {
    background: #f8f9fa;
}

.data-table th {
    padding: 12px 14px;
    text-align: left;
    font-size: 11px;
    font-weight: 600;
    color: #6c757d;
    text-transform: uppercase;
    border-bottom: 2px solid #e9ecef;
    white-space: nowrap;
}

.data-table th i {
    color: #667eea;
    margin-right: 5px;
}

.data-table td {
    padding: 12px 14px;
    border-bottom: 1px solid #f1f3f5;
    font-size: 13px;
    color: #495057;
}

.data-table tbody tr:hover {
    background: #f8f9ff;
}

/* User Cell */
.user-cell {
    display: flex;
    align-items: center;
    gap: 10px;
}

.user-avatar {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 13px;
    flex-shrink: 0;
}

.user-avatar.system {
    background: linear-gradient(135deg, #11998e, #38ef7d);
}

.user-info {
    display: flex;
    flex-direction: column;
}

.user-name {
    font-weight: 600;
    color: #1a1a2e;
    font-size: 13px;
}

.user-role {
    font-size: 11px;
    color: #6c757d;
    text-transform: uppercase;
}

/* Time Cell */
.time-cell {
    display: flex;
    flex-direction: column;
}

.time-cell .date {
    font-weight: 600;
    color: #1a1a2e;
    font-size: 12px;
}

.time-cell .time {
    font-size: 11px;
    color: #6c757d;
}

/* Badges */
.category-badge {
    display: inline-block;
    padding: 4px 10px;
    background: #e8f4fd;
    color: #1971c2;
    border-radius: 15px;
    font-size: 11px;
    font-weight: 600;
}

.severity-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 4px 10px;
    border-radius: 15px;
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
}

.severity-badge.info { background: #d3f9d8; color: #2b8a3e; }
.severity-badge.warning { background: #fff3bf; color: #e67700; }
.severity-badge.critical { background: #ffe3e3; color: #c92a2a; }

.status-badge {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 15px;
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
}

.status-badge.success { background: #d3f9d8; color: #2b8a3e; }
.status-badge.failed { background: #ffe3e3; color: #c92a2a; }

.description-cell {
    max-width: 180px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 50px 20px;
}

.empty-state i {
    font-size: 40px;
    color: #dee2e6;
    margin-bottom: 12px;
}

.empty-state h3 {
    margin: 0 0 6px;
    color: #495057;
    font-size: 16px;
}

.empty-state p {
    margin: 0;
    color: #6c757d;
    font-size: 13px;
}

/* Pagination */
.pagination-container {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    padding: 15px 18px;
    background: white;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

.pagination-info {
    font-size: 13px;
    color: #6c757d;
}

.pagination {
    display: flex;
    gap: 5px;
}

.page-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    border-radius: 6px;
    text-decoration: none;
    color: #495057;
    font-weight: 500;
    font-size: 13px;
    border: 1px solid #e9ecef;
    background: white;
    transition: all 0.2s;
}

.page-btn:hover {
    background: #f8f9fa;
    border-color: #667eea;
    color: #667eea;
}

.page-btn.active {
    background: #667eea;
    border-color: #667eea;
    color: white;
}

.page-btn i {
    font-size: 11px;
}

/* Responsive */
@media (max-width: 1200px) {
    .stats-row { grid-template-columns: repeat(2, 1fr); }
    .filter-grid { grid-template-columns: repeat(3, 1fr); }
}

@media (max-width: 992px) {
    .admin-content { padding: 15px !important; }
    .filter-grid { grid-template-columns: repeat(2, 1fr); }
    .data-table th, .data-table td { padding: 10px 12px; }
    .header-text h1 { font-size: 22px; }
}

@media (max-width: 768px) {
    .page-header {
        display: flex !important;
        flex-direction: column !important;
        text-align: center;
        padding: 15px !important;
    }
    .header-content { 
        flex-direction: column; 
        width: 100%;
    }
    .header-actions { 
        width: 100%; 
        justify-content: center; 
        margin-top: 10px;
        display: flex;
    }
    .stats-row { 
        grid-template-columns: 1fr; 
        gap: 10px;
    }
    .filter-grid { 
        grid-template-columns: 1fr; 
    }
    
    /* Table Responsive Design */
    .table-responsive {
        overflow-x: visible;
    }
    .data-table { 
        width: 100%;
        display: block;
    }
    .data-table thead { 
        display: none !important; 
    }
    .data-table tbody {
        display: block;
        width: 100%;
    }
    .data-table tbody tr {
        display: block !important;
        margin-bottom: 15px;
        border: 1px solid #e9ecef;
        border-radius: 8px;
        padding: 0 !important;
        background: white;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        overflow: hidden;
    }
    .data-table tbody tr:hover {
        background: white !important;
    }
    .data-table td {
        display: block !important;
        position: relative;
        padding: 15px 15px 15px 150px !important;
        border: none !important;
        border-bottom: 1px solid #e9ecef !important;
        text-align: left;
        min-height: 50px;
        box-sizing: border-box;
    }
    .data-table td:last-child { 
        border-bottom: none !important;
    }
    .data-table td::before {
        content: attr(data-label);
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        width: 130px;
        font-weight: 700;
        color: #495057;
        font-size: 12px;
        text-transform: uppercase;
        background: #f8f9fa;
        padding: 15px 12px;
        display: flex;
        align-items: center;
        border-right: 2px solid #e9ecef;
        box-sizing: border-box;
    }
    
    .user-cell {
        display: flex !important;
        flex-direction: row !important;
        justify-content: flex-start !important;
        align-items: center;
        width: 100%;
        gap: 10px;
    }
    .user-info { 
        display: flex;
        flex-direction: column;
        align-items: flex-start !important;
        text-align: left;
    }
    
    .time-cell { 
        display: flex;
        flex-direction: column; 
        align-items: flex-start;
        gap: 3px;
    }
    
    .description-cell {
        max-width: 100%;
        text-align: left;
        word-break: break-word;
        white-space: normal;
    }
    
    .filter-header { 
        flex-direction: column; 
        gap: 10px; 
        text-align: center; 
    }
    .filter-actions { 
        margin-top: 0;
        width: 100%; 
    }
    .filter-actions .btn {
        width: 100%;
        justify-content: center;
    }
    
    .pagination-container {
        flex-direction: column !important;
        text-align: center;
        gap: 12px !important;
    }
    .pagination { 
        flex-wrap: wrap; 
        justify-content: center; 
    }
    
    .table-header { 
        flex-direction: column; 
        gap: 10px; 
        text-align: center; 
    }
}

@media (max-width: 480px) {
    .admin-content { 
        padding: 10px !important; 
    }
    .page-header { 
        margin-bottom: 12px !important; 
        padding: 12px !important; 
    }
    .stats-row { 
        margin-bottom: 12px !important; 
        gap: 8px;
    }
    .filter-card { 
        margin-bottom: 12px !important; 
    }
    .filter-form {
        padding: 12px;
    }
    .table-card { 
        margin-bottom: 15px !important; 
    }
    .pagination-container { 
        margin-top: 10px; 
        padding: 12px; 
    }
    .table-header { 
        padding: 10px 12px !important; 
    }
    .table-header h3 { 
        font-size: 13px; 
    }
    .record-count { 
        font-size: 10px; 
        padding: 3px 8px;
    }
    .data-table tbody tr { 
        margin-bottom: 10px !important;
    }
    .data-table td {
        display: block !important;
        position: relative;
        padding: 12px 12px 12px 120px !important;
        font-size: 12px;
        min-height: 45px;
        box-sizing: border-box;
    }
    .data-table td::before { 
        width: 105px;
        font-size: 10px;
        padding: 12px 10px;
    }
    .description-cell { 
        font-size: 11px;
    }
    .category-badge, .severity-badge, .status-badge { 
        font-size: 9px; 
        padding: 3px 6px; 
    }
    .user-avatar { 
        width: 28px !important; 
        height: 28px !important; 
        font-size: 11px; 
    }
    .user-name { 
        font-size: 12px; 
    }
    .user-role { 
        font-size: 10px; 
    }
    .time-cell .date { 
        font-size: 11px; 
    }
    .time-cell .time { 
        font-size: 10px; 
    }
    .stat-card {
        padding: 14px !important;
        flex-direction: row !important;
        text-align: left;
        gap: 10px;
    }
    .stat-icon { 
        width: 42px; 
        height: 42px; 
        font-size: 18px; 
    }
    .stat-number { 
        font-size: 22px; 
    }
    .stat-label { 
        font-size: 11px; 
    }
    .btn { 
        padding: 8px 14px; 
        font-size: 12px; 
    }
    .header-icon { 
        width: 40px; 
        height: 40px; 
        font-size: 18px; 
    }
    .header-text h1 { 
        font-size: 18px; 
    }
    .header-text p { 
        font-size: 11px; 
    }
    .page-btn { 
        width: 32px; 
        height: 32px; 
        font-size: 12px; 
    }
    .form-input, .form-select { 
        font-size: 12px; 
        padding: 8px 10px; 
    }
    .empty-state { 
        padding: 30px 15px; 
    }
    .empty-state i { 
        font-size: 32px; 
    }
    .empty-state h3 { 
        font-size: 14px; 
    }
    .empty-state p {
        font-size: 12px;
    }
}

@media (max-width: 360px) {
    .admin-content { 
        padding: 8px !important; 
    }
    .page-header {
        padding: 10px !important;
    }
    .header-icon { 
        width: 36px; 
        height: 36px; 
        font-size: 16px; 
    }
    .header-text h1 { 
        font-size: 16px; 
    }
    .header-text p {
        font-size: 10px;
    }
    .btn { 
        padding: 7px 12px; 
        font-size: 11px; 
    }
    .stat-card {
        padding: 10px !important;
        gap: 8px;
    }
    .stat-icon {
        width: 36px;
        height: 36px;
        font-size: 16px;
    }
    .stat-number { 
        font-size: 18px; 
    }
    .stat-label {
        font-size: 10px;
    }
    .page-btn { 
        width: 30px; 
        height: 30px; 
        font-size: 11px; 
    }
    .data-table tbody tr {
        margin-bottom: 8px !important;
    }
    .data-table td {
        display: block !important;
        position: relative;
        padding: 10px 10px 10px 100px !important;
        font-size: 11px;
        min-height: 42px;
        box-sizing: border-box;
    }
    .data-table td::before {
        width: 88px;
        font-size: 9px;
        padding: 10px 8px;
    }
    .user-avatar {
        width: 24px !important;
        height: 24px !important;
        font-size: 10px;
    }
    .user-name {
        font-size: 11px;
    }
    .user-role {
        font-size: 9px;
    }
    .description-cell {
        font-size: 10px;
    }
    .category-badge, .severity-badge, .status-badge {
        font-size: 8px;
        padding: 2px 5px;
    }
    .filter-form {
        padding: 10px;
    }
    .filter-group label {
        font-size: 10px;
        margin-bottom: 4px;
    }
}
</style>
