<?php
include_once('includes/header.php');
include_once('../includes/Migration.php');

if ($_SESSION['admin_user_role'] !== 'SuperHospitalAdmin') {
    echo "<p class='admin-content'>You do not have permission to access this page.</p>"; 
    include_once('includes/footer.php'); 
    exit();
}

$migration = new Migration();
$message = '';
$error = '';

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['migrate'])) {
        try {
            $result = $migration->migrate();
            if ($result['success']) {
                $message = "Migration successful! " . $result['migrated'] . " migrations applied.";
            } else {
                $error = "Migration failed. Check errors below.";
            }
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    } elseif (isset($_POST['rollback'])) {
        try {
            $result = $migration->rollback();
            if ($result['success']) {
                $message = "Rollback successful! " . $result['rolled_back'] . " migrations rolled back.";
            } else {
                $error = "Rollback failed. Check errors below.";
            }
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Get Status
$status = $migration->status();
$pending_migrations = $migration->getPendingMigrations();
$applied_migrations = $migration->getAppliedMigrations();
?>

<div class="admin-content">
    <div class="page-header">
        <h1>Database Migrations</h1>
        <div class="page-actions">
            <span class="status-badge <?= $status['pending'] > 0 ? 'warning' : 'success' ?>">
                <?= $status['pending'] ?> Pending
            </span>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="admin-grid-container" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
        
        <!-- Status Card -->
        <div class="admin-card">
            <div class="card-header">
                <h3>Migration Status</h3>
            </div>
            <div class="card-body">
                <div class="stat-row">
                    <span>Total Migrations:</span>
                    <strong><?= $status['total_migrations'] ?></strong>
                </div>
                <div class="stat-row">
                    <span>Applied:</span>
                    <strong><?= $status['applied'] ?></strong>
                </div>
                <div class="stat-row">
                    <span>Pending:</span>
                    <strong><?= $status['pending'] ?></strong>
                </div>
                
                <div class="action-buttons" style="margin-top: 20px; display: flex; gap: 10px;">
                    <form method="POST">
                        <button type="submit" name="migrate" class="btn btn-primary" <?= $status['pending'] == 0 ? 'disabled' : '' ?>>
                            Run Pending Migrations
                        </button>
                    </form>
                    
                    <form method="POST" onsubmit="return confirm('Are you sure you want to rollback the last batch?');">
                        <button type="submit" name="rollback" class="btn btn-danger" <?= $status['applied'] == 0 ? 'disabled' : '' ?>>
                            Rollback Last Batch
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Pending List -->
        <div class="admin-card">
            <div class="card-header">
                <h3>Pending Migrations</h3>
            </div>
            <div class="card-body">
                <?php if (empty($pending_migrations)): ?>
                    <p class="text-muted">No pending migrations.</p>
                <?php else: ?>
                    <ul class="migration-list">
                        <?php foreach ($pending_migrations as $m): ?>
                            <li>📄 <?= htmlspecialchars($m['name']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <!-- Applied List -->
    <div class="admin-card" style="margin-top: 20px;">
        <div class="card-header">
            <h3>Applied Migrations History</h3>
        </div>
        <div class="card-body">
            <?php if (empty($applied_migrations)): ?>
                <p class="text-muted">No migrations applied yet.</p>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Migration Name</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_reverse($applied_migrations) as $m): ?>
                            <tr>
                                <td><?= htmlspecialchars($m) ?></td>
                                <td><span class="badge success">Applied</span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.stat-row {
    display: flex;
    justify_content: space-between;
    padding: 10px 0;
    border-bottom: 1px solid #eee;
}
.migration-list {
    list-style: none;
    padding: 0;
}
.migration-list li {
    padding: 8px 0;
    border-bottom: 1px solid #f0f0f0;
}
.badge.success {
    background: #2ecc71;
    color: white;
    padding: 2px 8px;
    border-radius: 4px;
    font-size: 0.8em;
}
</style>

<?php include_once('includes/footer.php'); ?>
