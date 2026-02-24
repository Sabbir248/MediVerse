<?php
include_once('../includes/db_config.php');
include_once('includes/header.php');
include_once('../includes/ActivityLog.php');
include_once('../includes/SoftDeleteManager.php');

// Security Check for Hospital Admins
if (!in_array($_SESSION['admin_user_role'], ['SuperHospitalAdmin', 'SubHospitalAdmin']) || !isset($_SESSION['admin_branch_id'])) {
    echo "<p class='admin-content'>Permission Denied.</p>";
    include_once('includes/footer.php');
    exit();
}

$branch_id = $_SESSION['admin_current_branch_id'] ?? ($_SESSION['admin_branch_id'] ?? 0);
$error = '';
$success = '';
$activityLog = new ActivityLog($conn);
$softDelete = new SoftDeleteManager($conn, $activityLog);

// --- Handle ADD NEW BED Form ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_bed'])) {
    $bed_number = $_POST['bed_number'];
    $bed_type = $_POST['bed_type'];
    $cost_per_day = $_POST['cost_per_day'];

    try {
        $stmt = $conn->prepare("INSERT INTO beds (branch_id, bed_number, bed_type, cost_per_day) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("issd", $branch_id, $bed_number, $bed_type, $cost_per_day);
        if ($stmt->execute()) {
            $success = "নতুন বেড ({$bed_number}) সফলভাবে যোগ করা হয়েছে।";
        }
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1062) {
            $error = "এই বেড নম্বরটি ({$bed_number}) ইতিমধ্যে এই শাখায় বিদ্যমান।";
        } else {
            $error = "একটি ত্রুটি ঘটেছে: " . $e->getMessage();
        }
    }
}

// --- Handle UPDATE BED Form ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_bed'])) {
    $bed_id_to_update = (int)$_POST['bed_id'];
    $new_cost = $_POST['cost_per_day'];
    $new_status = $_POST['status'];

    $stmt = $conn->prepare("SELECT status FROM beds WHERE id = ? AND branch_id = ?");
    $stmt->bind_param("ii", $bed_id_to_update, $branch_id);
    $stmt->execute();
    $current_bed_status_q = $stmt->get_result();
    if ($current_bed_status_q && $current_bed_status_q->num_rows > 0) {
        $current_bed_status = $current_bed_status_q->fetch_assoc()['status'];

        if ($current_bed_status === 'Occupied' && $new_status === 'Available') {
            $stmt_release = $conn->prepare("UPDATE bookings SET release_date = NOW() WHERE reference_id = ? AND booking_type = 'bed' AND status = 'Confirmed' ORDER BY created_at DESC LIMIT 1");
            $stmt_release->bind_param("i", $bed_id_to_update);
            $stmt_release->execute();
            $stmt_release->close();
        }
    }
    $stmt->close();

    $stmt = $conn->prepare("UPDATE beds SET cost_per_day = ?, status = ? WHERE id = ? AND branch_id = ?");
    $stmt->bind_param("dsii", $new_cost, $new_status, $bed_id_to_update, $branch_id);
    if($stmt->execute()){
        $success = 'বেডের তথ্য সফলভাবে আপডেট হয়েছে!';
    } else {
        $error = 'আপডেট করা যায়নি।';
    }
}

// --- Handle SOFT DELETE BED ---
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['bed_id'])) {
    $bed_id = (int)$_GET['bed_id'];
    // Verify bed belongs to this branch
    $verify = $conn->prepare("SELECT id, bed_number FROM beds WHERE id = ? AND branch_id = ? AND deleted_at IS NULL");
    $verify->bind_param("ii", $bed_id, $branch_id);
    $verify->execute();
    $bed_row = $verify->get_result()->fetch_assoc();
    $verify->close();
    
    if ($bed_row) {
        if ($softDelete->softDelete('beds', $bed_id)) {
            $success = "বেড #{$bed_row['bed_number']} সফলভাবে মুছে ফেলা হয়েছে। প্রয়োজনে পুনরুদ্ধার করতে পারবেন।";
        } else {
            $error = "বেড মুছে ফেলা যায়নি।";
        }
    } else {
        $error = "বেড খুঁজে পাওয়া যায়নি।";
    }
}

// --- Handle RESTORE BED ---
if (isset($_GET['action']) && $_GET['action'] === 'restore' && isset($_GET['bed_id'])) {
    $bed_id = (int)$_GET['bed_id'];
    if ($softDelete->restore('beds', $bed_id)) {
        $success = "বেড সফলভাবে পুনরুদ্ধার করা হয়েছে!";
    } else {
        $error = "পুনরুদ্ধার করা যায়নি।";
    }
}

// --- Fetch all beds for the admin's branch ---
$stmt = $conn->prepare("SELECT id, bed_number, bed_type, cost_per_day, status, branch_id FROM vw_active_beds WHERE branch_id = ? ORDER BY bed_type, bed_number ASC");
$stmt->bind_param("i", $branch_id);
$stmt->execute();
$beds_result = $stmt->get_result();
$stmt->close();

// Get bed statistics
$total_beds = 0;
$available_beds = 0;
$occupied_beds = 0;
$maintenance_beds = 0;
if ($beds_result) {
    $total_beds = $beds_result->num_rows;
    $beds_result->data_seek(0);
    while ($row = $beds_result->fetch_assoc()) {
        if ($row['status'] === 'Available') $available_beds++;
        elseif ($row['status'] === 'Occupied') $occupied_beds++;
        elseif ($row['status'] === 'Maintenance') $maintenance_beds++;
    }
    $beds_result->data_seek(0);
}

// Get soft-deleted beds for this branch
$deleted_beds_stmt = $conn->prepare("SELECT b.*, u.full_name as deleted_by_name FROM beds b LEFT JOIN users u ON b.deleted_by = u.id WHERE b.branch_id = ? AND b.deleted_at IS NOT NULL ORDER BY b.deleted_at DESC");
$deleted_beds_stmt->bind_param("i", $branch_id);
$deleted_beds_stmt->execute();
$deleted_beds = $deleted_beds_stmt->get_result();
$deleted_beds_count = $deleted_beds->num_rows;
$deleted_beds_stmt->close();
?>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        
        <!-- Page Header -->
        <div class="page-header">
            <h1><span>🛏️</span>বেড ম্যানেজমেন্ট</h1>
            <p>আপনার শাখার বেড পরিচালনা করুন এবং সকল তথ্য আপডেট করুন</p>
        </div>

        <!-- Success/Error Messages -->
        <?php if($error): ?>
            <div class="alert alert-error">
                <span class="alert-icon">⚠️</span>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>
        <?php if($success): ?>
            <div class="alert alert-success">
                <span class="alert-icon">✅</span>
                <span><?= htmlspecialchars($success) ?></span>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="bed-stats-grid">
            <div class="bed-stat-card">
                <div class="bed-stat-icon total">🛏️</div>
                <div class="bed-stat-info">
                    <h3><?= $total_beds ?></h3>
                    <p>মোট বেড</p>
                </div>
            </div>
            <div class="bed-stat-card">
                <div class="bed-stat-icon available">✓</div>
                <div class="bed-stat-info">
                    <h3><?= $available_beds ?></h3>
                    <p>ফাঁকা বেড</p>
                </div>
            </div>
            <div class="bed-stat-card">
                <div class="bed-stat-icon occupied">⛔</div>
                <div class="bed-stat-info">
                    <h3><?= $occupied_beds ?></h3>
                    <p>দখলিত বেড</p>
                </div>
            </div>
            <div class="bed-stat-card">
                <div class="bed-stat-icon maintenance">🔧</div>
                <div class="bed-stat-info">
                    <h3><?= $maintenance_beds ?></h3>
                    <p>রক্ষণাবেক্ষণ</p>
                </div>
            </div>
        </div>

        <!-- Add New Bed Form -->
        <div class="bed-form-card">
            <div class="card-header">
                <div class="card-header-icon">➕</div>
                <div>
                    <h3>নতুন বেড যোগ করুন</h3>
                    <span>নতুন বেডের তথ্য দিন</span>
                </div>
            </div>
            <form method="POST" class="form-grid">
                <div class="bed-form-group">
                    <label for="bed_number">বেড নম্বর</label>
                    <input type="text" id="bed_number" name="bed_number" placeholder="যেমন: 101, A-1" required>
                </div>
                <div class="bed-form-group">
                    <label for="bed_type">বেড টাইপ</label>
                    <select id="bed_type" name="bed_type" required>
                        <option value="">টাইপ নির্বাচন করুন</option>
                        <option value="ICU">ICU</option>
                        <option value="CCU">CCU</option>
                        <option value="Cabin">Cabin</option>
                        <option value="General Ward">General Ward</option>
                        <option value="VIP Cabin">VIP Cabin</option>
                    </select>
                </div>
                <div class="bed-form-group">
                    <label for="cost_per_day">প্রতি দিনের খরচ (৳)</label>
                    <input type="number" id="cost_per_day" name="cost_per_day" placeholder="500" min="0" step="0.01" required>
                </div>
                <div class="bed-form-group">
                    <button type="submit" name="add_bed" class="add-btn">
                        <span>➕</span> বেড যোগ করুন
                    </button>
                </div>
            </form>
        </div>

        <!-- Beds List Table -->
        <div class="bed-table-card">
            <div class="bed-table-header">
                <div class="bed-table-title">
                    <h3>📋 সমস্ত বেডের তালিকা</h3>
                    <span class="bed-count"><?= $total_beds ?>টি বেড</span>
                </div>
            </div>
            <div class="bed-table-wrapper">
                <?php if ($beds_result && $beds_result->num_rows > 0): ?>
                    <table class="bed-data-table">
                        <thead>
                            <tr>
                                <th>বেড নম্বর</th>
                                <th>টাইপ</th>
                                <th>খরচ/দিন</th>
                                <th>স্ট্যাটাস</th>
                                <th>অ্যাকশন</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($bed = $beds_result->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <span class="bed-number-badge">
                                        <span class="bed-icon">🛏️</span>
                                        <?= htmlspecialchars($bed['bed_number']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="bed-type-badge <?= strtolower(str_replace(' ', '-', $bed['bed_type'])) ?>">
                                        <?= htmlspecialchars($bed['bed_type']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="cost-badge">৳<?= number_format($bed['cost_per_day'], 2) ?></span>
                                </td>
                                <td>
                                    <?php 
                                    $status_class = '';
                                    $status_text = '';
                                    if ($bed['status'] === 'Available') {
                                        $status_class = 'status-available';
                                        $status_text = 'ফাঁকা';
                                    } elseif ($bed['status'] === 'Occupied') {
                                        $status_class = 'status-occupied';
                                        $status_text = 'দখলিত';
                                    } else {
                                        $status_class = 'status-maintenance';
                                        $status_text = 'রক্ষণাবেক্ষণ';
                                    }
                                    ?>
                                    <span class="status-badge <?= $status_class ?>">
                                        <?= $status_text ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="POST" class="update-form">
                                        <input type="hidden" name="bed_id" value="<?= $bed['id'] ?>">
                                        <div class="update-controls">
                                            <div class="cost-input-wrapper">
                                                <span class="currency">৳</span>
                                                <input type="number" name="cost_per_day" value="<?= $bed['cost_per_day'] ?>" step="0.01" min="0" class="cost-input-field" placeholder="খরচ">
                                            </div>
                                            <select name="status" class="status-select-field">
                                                <option value="Available" <?= $bed['status'] === 'Available' ? 'selected' : '' ?>>ফাঁকা</option>
                                                <option value="Occupied" <?= $bed['status'] === 'Occupied' ? 'selected' : '' ?>>দখলিত</option>
                                                <option value="Maintenance" <?= $bed['status'] === 'Maintenance' ? 'selected' : '' ?>>রক্ষণাবেক্ষণ</option>
                                            </select>
                                            <button type="submit" name="update_bed" class="update-btn">
                                                আপডেট
                                            </button>
                                            <a href="beds.php?action=delete&bed_id=<?= $bed['id'] ?>" class="delete-btn" onclick="return confirm('আপনি কি নিশ্চিত? বেডটি মুছে ফেলা হবে, তবে পরে পুনরুদ্ধার করা যাবে।')">
                                                🗑️
                                            </a>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">🛏️</div>
                        <p>এখনো কোনো বেড যোগ করা হয়নি</p>
                        <span class="empty-hint">উপরের ফর্ম ব্যবহার করে নতুন বেড যোগ করুন</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Deleted Beds Section -->
        <?php if ($deleted_beds_count > 0): ?>
        <div class="bed-table-card" style="margin-top: 24px; border-left: 4px solid #f44336;">
            <div class="bed-table-header">
                <div class="bed-table-title">
                    <h3>🗑️ মুছে ফেলা বেড</h3>
                    <span class="bed-count" style="background: linear-gradient(135deg, #eb3349 0%, #f45c43 100%);"><?= $deleted_beds_count ?>টি</span>
                </div>
            </div>
            <div class="bed-table-wrapper">
                <table class="bed-data-table">
                    <thead>
                        <tr>
                            <th>বেড নম্বর</th>
                            <th>টাইপ</th>
                            <th>মুছেছেন</th>
                            <th>মুছার তারিখ</th>
                            <th>অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($del_bed = $deleted_beds->fetch_assoc()): ?>
                        <tr style="opacity: 0.7;">
                            <td><span class="bed-number-badge">🛏️ <?= htmlspecialchars($del_bed['bed_number']) ?></span></td>
                            <td><span class="bed-type-badge <?= strtolower(str_replace(' ', '-', $del_bed['bed_type'])) ?>"><?= htmlspecialchars($del_bed['bed_type']) ?></span></td>
                            <td><?= htmlspecialchars($del_bed['deleted_by_name'] ?? 'N/A') ?></td>
                            <td><?= date('d M, Y H:i', strtotime($del_bed['deleted_at'])) ?></td>
                            <td>
                                <a href="beds.php?action=restore&bed_id=<?= $del_bed['id'] ?>" class="restore-btn" onclick="return confirm('এই বেডটি পুনরুদ্ধার করতে চান?')">
                                    ♻️ পুনরুদ্ধার
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

    </section>
</div>

<style>
/* Statistics Cards */
.bed-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 24px;
}

.bed-stat-card {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 16px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    border: 1px solid #f0f0f0;
    transition: transform 0.2s, box-shadow 0.2s;
}

.bed-stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.bed-stat-icon {
    width: 56px;
    height: 56px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
}

.bed-stat-icon.total { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
.bed-stat-icon.available { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); }
.bed-stat-icon.occupied { background: linear-gradient(135deg, #eb3349 0%, #f45c43 100%); }
.bed-stat-icon.maintenance { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }

.bed-stat-info h3 {
    font-size: 28px;
    font-weight: 700;
    color: #1a1a2e;
    margin: 0;
    line-height: 1;
}

.bed-stat-info p {
    font-size: 13px;
    color: #666;
    margin: 4px 0 0 0;
}

/* Form Card */
.bed-form-card {
    background: #fff;
    border-radius: 12px;
    padding: 24px;
    margin-bottom: 24px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    border: 1px solid #f0f0f0;
}

.card-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 20px;
    padding-bottom: 16px;
    border-bottom: 1px solid #f0f0f0;
}

.card-header-icon {
    width: 44px;
    height: 44px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}

.card-header h3 {
    font-size: 16px;
    font-weight: 600;
    color: #1a1a2e;
    margin: 0;
}

.card-header span {
    font-size: 13px;
    color: #888;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
    align-items: end;
}

.bed-form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.bed-form-group label {
    font-size: 13px;
    font-weight: 500;
    color: #444;
}

.bed-form-group input,
.bed-form-group select {
    padding: 12px 16px;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    font-size: 14px;
    transition: border-color 0.2s, box-shadow 0.2s;
}

.bed-form-group input:focus,
.bed-form-group select:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.add-btn {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
    border: none;
    padding: 12px 24px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: transform 0.2s, box-shadow 0.2s;
}

.add-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
}

/* Table Card */
.bed-table-card {
    background: #fff;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    border: 1px solid #f0f0f0;
}

.bed-table-header {
    padding: 20px 24px;
    border-bottom: 1px solid #f0f0f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.bed-table-title {
    display: flex;
    align-items: center;
    gap: 12px;
}

.bed-table-title h3 {
    font-size: 16px;
    font-weight: 600;
    color: #1a1a2e;
    margin: 0;
}

.bed-count {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.bed-table-wrapper {
    overflow-x: auto;
}

.bed-data-table {
    width: 100%;
    border-collapse: collapse;
}

.bed-data-table th,
.bed-data-table td {
    padding: 16px 24px;
    text-align: left;
}

.bed-data-table th {
    background: #f8f9fa;
    font-size: 12px;
    font-weight: 600;
    color: #666;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 1px solid #e0e0e0;
}

.bed-data-table td {
    border-bottom: 1px solid #f0f0f0;
    vertical-align: middle;
}

.bed-data-table tr:last-child td {
    border-bottom: none;
}

.bed-data-table tr:hover {
    background: #f8f9fa;
}

/* Badges */
.bed-number-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-weight: 600;
    color: #1a1a2e;
}

.bed-icon {
    font-size: 16px;
}

.bed-type-badge {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
}

.bed-type-badge.icu { background: #fff3e0; color: #e65100; }
.bed-type-badge.ccu { background: #e3f2fd; color: #1565c0; }
.bed-type-badge.cabin { background: #e8f5e9; color: #2e7d32; }
.bed-type-badge.general-ward { background: #f3e5f5; color: #7b1fa2; }
.bed-type-badge.vip-cabin { background: #fce4ec; color: #c2185b; }

.cost-badge {
    font-weight: 600;
    color: #2e7d32;
}

.status-badge {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.status-available {
    background: #e8f5e9;
    color: #2e7d32;
}

.status-occupied {
    background: #ffebee;
    color: #c62828;
}

.status-maintenance {
    background: #fff3e0;
    color: #e65100;
}

/* Update Form */
.update-form {
    display: flex;
    gap: 8px;
}

.update-controls {
    display: flex;
    gap: 8px;
    align-items: center;
}

.cost-input-wrapper {
    position: relative;
    display: flex;
    align-items: center;
}

.currency {
    position: absolute;
    left: 10px;
    color: #888;
    font-size: 13px;
}

.cost-input-field {
    padding: 8px 10px 8px 28px;
    border: 1px solid #e0e0e0;
    border-radius: 6px;
    font-size: 13px;
    width: 80px;
}

.status-select-field {
    padding: 8px 12px;
    border: 1px solid #e0e0e0;
    border-radius: 6px;
    font-size: 13px;
    background: #fff;
}

.update-btn {
    background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
    color: #fff;
    border: none;
    padding: 8px 16px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: transform 0.2s, box-shadow 0.2s;
}

.update-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(17, 153, 142, 0.4);
}

.delete-btn {
    background: linear-gradient(135deg, #eb3349 0%, #f45c43 100%);
    color: #fff;
    border: none;
    padding: 8px 12px;
    border-radius: 6px;
    font-size: 14px;
    cursor: pointer;
    text-decoration: none;
    transition: transform 0.2s, box-shadow 0.2s;
}
.delete-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(235, 51, 73, 0.4);
}

.restore-btn {
    background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
    color: #fff;
    border: none;
    padding: 8px 16px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    transition: transform 0.2s, box-shadow 0.2s;
}
.restore-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(17, 153, 142, 0.4);
}

/* Empty State */
.empty-state {
    padding: 60px 20px;
    text-align: center;
}

.empty-icon {
    font-size: 48px;
    margin-bottom: 16px;
}

.empty-state p {
    font-size: 16px;
    color: #666;
    margin: 0 0 8px 0;
}

.empty-hint {
    font-size: 13px;
    color: #999;
}

/* Alerts */
.alert {
    padding: 16px 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 14px;
}

.alert-icon {
    font-size: 18px;
}

.alert-error {
    background: #ffebee;
    color: #c62828;
    border: 1px solid #ffcdd2;
}

.alert-success {
    background: #e8f5e9;
    color: #2e7d32;
    border: 1px solid #c8e6c9;
}

/* Responsive */
@media (max-width: 768px) {
    .form-grid {
        grid-template-columns: 1fr;
    }
    
    .update-controls {
        flex-direction: column;
        align-items: stretch;
    }
    
    .cost-input-field,
    .status-select-field {
        width: 100%;
    }
    
    .bed-data-table th,
    .bed-data-table td {
        padding: 12px 16px;
    }
}
</style>

<?php include_once('includes/footer.php'); ?>
