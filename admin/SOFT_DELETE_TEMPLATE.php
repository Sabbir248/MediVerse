<?php
/**
 * Soft Delete Integration Template for Admin Pages
 * MediVerse Project
 * 
 * Copy and adapt this template to add soft delete to any admin page
 */

// This is a reference template - not meant to be executed directly

/**
 * Example: Implementing Soft Delete in admin/doctors.php
 */

// 1. Include required files at the top of admin page
include __DIR__ . '/../includes/database.php';
include __DIR__ . '/../includes/SoftDeleteManager.php';
include __DIR__ . '/../includes/SoftDeleteHelper.php';
include __DIR__ . '/../includes/ActivityLog.php';

// 2. Initialize managers (after session check)
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
$activityLog = new ActivityLog($conn);
$softDelete = new SoftDeleteManager($conn, $activityLog, $_SESSION['admin_user_id'] ?? $_SESSION['user_id']);

// 3. Handle soft delete action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $doctorId = (int)$_POST['doctor_id'];
    $reason = $_POST['deletion_reason'] ?? 'Deleted by admin';
    
    if ($softDelete->softDelete('doctors', $doctorId, $reason)) {
        $_SESSION['success_message'] = 'Doctor record has been soft deleted successfully';
        header('Location: doctors.php');
        exit;
    } else {
        $_SESSION['error_message'] = 'Failed to delete doctor record';
    }
}

// 4. Handle restore action
if (isset($_GET['action']) && $_GET['action'] === 'restore' && isset($_GET['id'])) {
    $doctorId = (int)$_GET['id'];
    
    if ($softDelete->restore('doctors', $doctorId)) {
        $_SESSION['success_message'] = 'Doctor record has been restored';
        header('Location: doctors.php');
        exit;
    }
}

// 5. Handle bulk operations
if (isset($_POST['bulk_action']) && isset($_POST['selected_ids'])) {
    $selectedIds = array_map('intval', $_POST['selected_ids']);
    
    if ($_POST['bulk_action'] === 'delete') {
        $count = $softDelete->bulkSoftDelete('doctors', $selectedIds, 'Bulk deletion from admin');
        $_SESSION['success_message'] = "$count doctor records have been deleted";
    } elseif ($_POST['bulk_action'] === 'restore') {
        $count = SoftDeleteHelper::bulkRestore($conn, 'doctors', $selectedIds);
        $_SESSION['success_message'] = "$count doctor records have been restored";
    }
    
    header('Location: doctors.php');
    exit;
}

// 6. Query for active doctors (soft delete automatically excluded)
$sql = "SELECT d.*, u.full_name, s.name_en as specialization, 
               u.deleted_at as user_deleted,
               d.deleted_at as doctor_deleted,
               deleted_user.full_name as deleted_by_name
        FROM doctors d
        JOIN users u ON d.user_id = u.id
        JOIN specializations s ON d.specialization_id = s.id
        LEFT JOIN users deleted_user ON d.deleted_by = deleted_user.id
        WHERE d.deleted_at IS NULL  -- Exclude soft deleted
        AND u.deleted_at IS NULL     -- Exclude deleted users
        ORDER BY d.created_at DESC";

// 7. Get deleted records for archive view
$deletedSql = "SELECT d.*, u.full_name, s.name_en as specialization,
                      deleted_user.full_name as deleted_by_name,
                      d.deleted_at
               FROM doctors d
               JOIN users u ON d.user_id = u.id
               JOIN specializations s ON d.specialization_id = s.id
               LEFT JOIN users deleted_user ON d.deleted_by = deleted_user.id
               WHERE d.deleted_at IS NOT NULL
               ORDER BY d.deleted_at DESC
               LIMIT 50";

// 8. Get statistics
$stats = SoftDeleteHelper::getStats($conn, 'doctors');

?>

<!-- HTML Template: Display active doctors -->
<div class="doctors-container">
    <div class="header">
        <h1>Manage Doctors</h1>
        <div class="stats">
            <span>Total: <?= $stats['total']; ?></span>
            <span>Active: <?= $stats['active']; ?></span>
            <span>Deleted: <?= $stats['deleted']; ?></span>
        </div>
    </div>

    <!-- Bulk Actions Form -->
    <form method="POST" action="" class="bulk-actions">
        <div class="controls">
            <select name="bulk_action" required>
                <option value="">-- Select Action --</option>
                <option value="delete">Soft Delete Selected</option>
            </select>
            <button type="submit" class="btn btn-danger">Apply</button>
        </div>

        <!-- Doctors Table -->
        <table class="table" id="doctorsTable">
            <thead>
                <tr>
                    <th><input type="checkbox" id="selectAll"></th>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Specialization</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($doctor = $result->fetch_assoc()): ?>
                <tr>
                    <td><input type="checkbox" name="selected_ids[]" value="<?= $doctor['id']; ?>"></td>
                    <td><?= $doctor['id']; ?></td>
                    <td><?= htmlspecialchars($doctor['full_name']); ?></td>
                    <td><?= htmlspecialchars($doctor['user_email']); ?></td>
                    <td><?= htmlspecialchars($doctor['specialization']); ?></td>
                    <td>
                        <span class="badge badge-<?= $doctor['is_verified'] == 'Verified' ? 'success' : 'warning'; ?>">
                            <?= $doctor['is_verified']; ?>
                        </span>
                    </td>
                    <td>
                        <button type="button" class="btn btn-sm btn-info" 
                                onclick="editDoctor(<?= $doctor['id']; ?>)">Edit</button>
                        <button type="button" class="btn btn-sm btn-danger" 
                                onclick="deleteDoctor(<?= $doctor['id']; ?>)">Delete</button>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </form>
</div>

<!-- Delete Modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content">
        <h3>Delete Doctor</h3>
        <form method="POST" action="">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="doctor_id" id="deleteDoctorId">
            
            <div class="form-group">
                <label for="deletion_reason">Reason for Deletion:</label>
                <textarea name="deletion_reason" id="deletion_reason" required 
                         placeholder="e.g., Doctor left practice, Retirement, etc."></textarea>
            </div>
            
            <div class="modal-actions">
                <button type="submit" class="btn btn-danger">Soft Delete</button>
                <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- Archive/Deleted Records Tab -->
<div class="deleted-records-section">
    <h2>Deleted Doctors (<span class="deleted-count"><?= $stats['deleted']; ?></span>)</h2>
    
    <table class="table table-deleted">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Deleted At</th>
                <th>Deleted By</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $deletedResult = $conn->query($deletedSql);
            while ($deleted = $deletedResult->fetch_assoc()): 
            ?>
            <tr class="deleted-row">
                <td><?= $deleted['id']; ?></td>
                <td><?= htmlspecialchars($deleted['full_name']); ?></td>
                <td><?= date('M d, Y H:i', strtotime($deleted['deleted_at'])); ?></td>
                <td><?= htmlspecialchars($deleted['deleted_by_name'] ?? 'Unknown'); ?></td>
                <td>
                    <a href="?action=restore&id=<?= $deleted['id']; ?>" 
                       class="btn btn-sm btn-success"
                       onclick="return confirm('Restore this doctor record?');">Restore</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- JavaScript Functions -->
<script>
function deleteDoctor(doctorId) {
    document.getElementById('deleteDoctorId').value = doctorId;
    document.getElementById('deleteModal').style.display = 'block';
}

function closeDeleteModal() {
    document.getElementById('deleteModal').style.display = 'none';
    document.getElementById('deletion_reason').value = '';
}

// Select All Checkbox
document.getElementById('selectAll').addEventListener('change', function() {
    const checkboxes = document.querySelectorAll('input[name="selected_ids[]"]');
    checkboxes.forEach(cb => cb.checked = this.checked);
});
</script>

<!-- CSS Styling -->
<style>
.deleted-row {
    background-color: #f5f5f5;
    opacity: 0.8;
}

.deleted-records-section {
    margin-top: 40px;
    padding: 20px;
    background-color: #fff3cd;
    border: 1px solid #ffc107;
    border-radius: 4px;
}

.stats {
    display: flex;
    gap: 20px;
    font-size: 14px;
    color: #666;
}

.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.4);
}

.modal-content {
    background-color: #fefefe;
    margin: 10% auto;
    padding: 30px;
    border: 1px solid #888;
    width: 500px;
    border-radius: 4px;
}

.modal-actions {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
    margin-top: 20px;
}

textarea[name="deletion_reason"] {
    width: 100%;
    min-height: 100px;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 4px;
}
</style>

<?php

/**
 * Quick Integration Checklist for Any Admin Page:
 * 
 * 1. ✅ Include required files
 * 2. ✅ Initialize SoftDeleteManager
 * 3. ✅ Handle POST actions (delete, restore, bulk)
 * 4. ✅ Add WHERE clause for soft delete filtering
 * 5. ✅ Display deleted records separately
 * 6. ✅ Show statistics
 * 7. ✅ Provide restore functionality
 * 8. ✅ Add deletion reason modal
 * 9. ✅ Test thoroughly
 * 10. ✅ Update activity logs
 */

?>
