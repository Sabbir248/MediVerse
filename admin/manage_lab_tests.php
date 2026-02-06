<?php
include_once('includes/header.php');

if ($_SESSION['admin_user_role'] !== 'SuperHospitalAdmin') { exit("Permission Denied."); }
$branch_id_input = $_SESSION['admin_current_branch_id'] ?? ($_SESSION['admin_branch_id'] ?? 0);
$stmt = $conn->prepare("SELECT hospital_id FROM hospital_branches WHERE id = ?");
$stmt->bind_param("i", $branch_id_input);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$hospital_id = $row['hospital_id'];
$stmt->close();
$error = ''; $success = '';

// --- Handle Add/Update Test Price for a Branch ---
if (isset($_POST['add_test'])) {
    $branch_id = (int)$_POST['branch_id'];
    $test_id = (int)$_POST['test_id'];
    $price = $_POST['price'];

    try {
        $stmt = $conn->prepare("INSERT INTO branch_lab_tests (branch_id, test_id, price) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE price = VALUES(price)");
        $stmt->bind_param("iid", $branch_id, $test_id, $price);
        if ($stmt->execute()) { $success = "টেস্টের মূল্য সফলভাবে সেট/আপডেট করা হয়েছে।"; }
    } catch (Exception $e) { $error = "একটি ত্রুটি ঘটেছে: " . $e->getMessage(); }
}

// --- Handle Toggle Availability ---
if (isset($_GET['toggle_test']) && isset($_GET['id'])) {
    $assoc_id = (int)$_GET['id'];
    $status = (int)$_GET['toggle_test'];
    $stmt = $conn->prepare("UPDATE branch_lab_tests SET is_available = ? WHERE id = ?");
    $stmt->bind_param("ii", $status, $assoc_id);
    $stmt->execute();
    $stmt->close();
    header("Location: manage_lab_tests.php"); exit();
}

// --- Fetch data for the page ---
$branches_stmt = $conn->prepare("SELECT id, branch_name FROM hospital_branches WHERE hospital_id = ? AND status = 'Active'");
$branches_stmt->bind_param("i", $hospital_id);
$branches_stmt->execute();
$branches = $branches_stmt->get_result();
$branches_stmt->close();
$stmt = $conn->prepare("SELECT id, test_name FROM vw_active_lab_tests ORDER BY test_name");
$stmt->execute();
$all_tests = $stmt->get_result();
$stmt_branch = $conn->prepare(
    "SELECT blt.*, lt.test_name, hb.branch_name 
     FROM branch_lab_tests blt
     JOIN lab_tests lt ON blt.test_id = lt.id
     JOIN hospital_branches hb ON blt.branch_id = hb.id
     WHERE hb.hospital_id = ?
     ORDER BY hb.branch_name, lt.test_name"
);
$stmt_branch->bind_param("i", $hospital_id);
$stmt_branch->execute();
$branch_tests = $stmt_branch->get_result();
$stmt_branch->close();

// Statistics
$total_tests = $branch_tests->num_rows;
$branch_tests->data_seek(0);
$active_tests = 0;
$inactive_tests = 0;
while ($bt = $branch_tests->fetch_assoc()) {
    if ($bt['is_available']) $active_tests++;
    else $inactive_tests++;
}
$branch_tests->data_seek(0);
?>

<style>
/* Lab Tests Page Styles */
.test-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.test-stat-card {
    background: linear-gradient(135deg, #fff 0%, #f8f9fa 100%);
    border-radius: 12px;
    padding: 25px;
    display: flex;
    align-items: center;
    gap: 20px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
    border: 1px solid #eee;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.test-stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
}

.test-stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
}

.test-stat-icon.total { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
.test-stat-icon.active { background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); }
.test-stat-icon.inactive { background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); }

.test-stat-info h3 {
    margin: 0;
    font-size: 28px;
    font-weight: 700;
    color: #2c3e50;
}

.test-stat-info p {
    margin: 5px 0 0;
    color: #7f8c8d;
    font-size: 14px;
}

/* Form Card */
.test-form-card {
    background: #fff;
    border-radius: 16px;
    padding: 30px;
    margin-bottom: 30px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid #eee;
}

.test-form-card .card-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 2px solid #f0f0f0;
}

.test-form-card .card-header-icon {
    width: 45px;
    height: 45px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}

.test-form-card .card-header h3 {
    margin: 0;
    font-size: 20px;
    color: #2c3e50;
}

.test-form-card .card-header span {
    font-size: 13px;
    color: #95a5a6;
    display: block;
    margin-top: 3px;
}

.test-form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
    margin-bottom: 20px;
}

.test-form-group {
    display: flex;
    flex-direction: column;
}

.test-form-group label {
    font-weight: 600;
    color: #34495e;
    margin-bottom: 8px;
    font-size: 14px;
}

.test-form-group input,
.test-form-group select {
    padding: 14px 16px;
    border: 2px solid #e0e0e0;
    border-radius: 10px;
    font-size: 15px;
    transition: all 0.3s ease;
    background: #fafafa;
}

.test-form-group input:focus,
.test-form-group select:focus {
    outline: none;
    border-color: #667eea;
    background: #fff;
    box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
}

.submit-btn {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
    border: none;
    padding: 14px 28px;
    border-radius: 10px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 10px;
}

.submit-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
}

/* Table Card */
.test-table-card {
    background: #fff;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid #eee;
}

.test-table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 25px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
}

.test-table-header h3 {
    margin: 0;
    font-size: 18px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.test-table-header .test-count {
    background: rgba(255, 255, 255, 0.2);
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 14px;
}

.test-table-wrapper {
    overflow-x: auto;
}

.test-data-table {
    width: 100%;
    border-collapse: collapse;
}

.test-data-table thead {
    background: #f8f9fa;
}

.test-data-table th {
    padding: 16px 20px;
    text-align: left;
    font-weight: 600;
    color: #5a6c7d;
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 2px solid #e9ecef;
}

.test-data-table td {
    padding: 16px 20px;
    border-bottom: 1px solid #f0f0f0;
    vertical-align: middle;
}

.test-data-table tbody tr {
    transition: background 0.3s ease;
}

.test-data-table tbody tr:hover {
    background: #f8f9fa;
}

.test-info {
    font-weight: 600;
    color: #2c3e50;
    font-size: 15px;
}

.branch-name {
    color: #7f8c8d;
    font-size: 14px;
}

.price-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 8px 14px;
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    border-radius: 20px;
    font-weight: 700;
    color: #155724;
}

.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 14px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.status-badge.active {
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    color: #155724;
}

.status-badge.inactive {
    background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
    color: #721c24;
}

.status-badge::before {
    content: '';
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: currentColor;
}

.action-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 10px 18px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.3s ease;
}

.action-btn.off {
    background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
    color: #fff;
}

.action-btn.on {
    background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
    color: #fff;
}

.action-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
}

/* Alerts */
.alert {
    padding: 16px 20px;
    border-radius: 10px;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    gap: 12px;
    animation: slideIn 0.3s ease;
}

@keyframes slideIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

.alert-success {
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    color: #155724;
    border: 1px solid #b1dfbb;
}

.alert-error {
    background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.alert-icon {
    font-size: 20px;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: #95a5a6;
}

.empty-state-icon {
    font-size: 60px;
    margin-bottom: 20px;
    opacity: 0.5;
}

.empty-state h3 {
    margin: 0 0 10px;
    color: #7f8c8d;
}

.empty-state p {
    margin: 0;
    font-size: 14px;
}

/* Responsive */
@media (max-width: 768px) {
    .test-stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .test-form-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        
        <!-- Page Header -->
        <div class="page-header" style="margin-bottom: 30px;">
            <h1 style="font-size: 28px; margin: 0 0 8px 0; color: #2c3e50;">
                <span style="margin-right: 10px;">🔬</span>ল্যাব টেস্ট ম্যানেজমেন্ট
            </h1>
            <p style="margin: 0; color: #7f8c8d;">শাখার জন্য ল্যাব টেস্ট, মূল্য এবং প্রাপ্যতা নির্ধারণ করুন</p>
        </div>

        <!-- Alerts -->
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
        <div class="test-stats-grid">
            <div class="test-stat-card">
                <div class="test-stat-icon total">🔬</div>
                <div class="test-stat-info">
                    <h3><?= $total_tests ?></h3>
                    <p>মোট টেস্ট</p>
                </div>
            </div>
            <div class="test-stat-card">
                <div class="test-stat-icon active">✓</div>
                <div class="test-stat-info">
                    <h3><?= $active_tests ?></h3>
                    <p>সক্রিয়</p>
                </div>
            </div>
            <div class="test-stat-card">
                <div class="test-stat-icon inactive">✕</div>
                <div class="test-stat-info">
                    <h3><?= $inactive_tests ?></h3>
                    <p>নিষ্ক্রিয়</p>
                </div>
            </div>
        </div>

        <!-- Add/Update Test Form -->
        <div class="test-form-card">
            <div class="card-header">
                <div class="card-header-icon">➕</div>
                <div>
                    <h3>টেস্ট যোগ/আপডেট করুন</h3>
                    <span>শাখার জন্য টেস্ট মূল্য সেট করুন</span>
                </div>
            </div>
            <form action="manage_lab_tests.php" method="POST" class="data-form">
                <div class="test-form-grid">
                    <div class="test-form-group">
                        <label>শাখা নির্বাচন করুন</label>
                        <select name="branch_id" required>
                            <option value="">-- শাখা --</option>
                            <?php if($branches) { $branches->data_seek(0); while($br = $branches->fetch_assoc()): ?>
                                <option value="<?= $br['id'] ?>"><?= htmlspecialchars($br['branch_name']) ?></option>
                            <?php endwhile; } ?>
                        </select>
                    </div>
                    <div class="test-form-group">
                        <label>টেস্ট নির্বাচন করুন</label>
                        <input type="text" list="test_list" id="test_input" placeholder="-- টেস্ট --" required>
                        <datalist id="test_list">
                            <?php if($all_tests) { $all_tests->data_seek(0); while($test = $all_tests->fetch_assoc()): ?>
                                <option value="<?= htmlspecialchars($test['test_name']) ?>" data-id="<?= $test['id'] ?>"></option>
                            <?php endwhile; } ?>
                        </datalist>
                        <input type="hidden" name="test_id" id="test_id_hidden">
                    </div>
                    <div class="test-form-group">
                        <label>মূল্য (৳)</label>
                        <input type="number" name="price" min="0" placeholder="টাকার পরিমাণ" required>
                    </div>
                </div>
                <button type="submit" name="add_test" class="submit-btn">
                    ➕ সেভ করুন
                </button>
            </form>
        </div>

        <!-- Tests Table -->
        <div class="test-table-card">
            <div class="test-table-header">
                <h3>📋 টেস্ট তালিকা</h3>
                <span class="test-count"><?= $total_tests ?> টি</span>
            </div>
            <div class="test-table-wrapper">
                <?php if($branch_tests && $branch_tests->num_rows > 0): ?>
                    <table class="test-data-table">
                        <thead>
                            <tr>
                                <th>শাখা</th>
                                <th>টেস্টের নাম</th>
                                <th>মূল্য</th>
                                <th>স্ট্যাটাস</th>
                                <th>অ্যাকশন</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($bt = $branch_tests->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <span class="branch-name">🏢 <?= htmlspecialchars($bt['branch_name']) ?></span>
                                    </td>
                                    <td>
                                        <span class="test-info">🔬 <?= htmlspecialchars($bt['test_name']) ?></span>
                                    </td>
                                    <td>
                                        <span class="price-badge">💰 ৳<?= number_format($bt['price'], 0) ?></span>
                                    </td>
                                    <td>
                                        <span class="status-badge <?= $bt['is_available'] ? 'active' : 'inactive' ?>">
                                            <?= $bt['is_available'] ? 'সক্রিয়' : 'নিষ্ক্রিয়' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($bt['is_available']): ?>
                                            <a href="?id=<?= $bt['id'] ?>&toggle_test=0" class="action-btn off">✕ নিষ্ক্রিয়</a>
                                        <?php else: ?>
                                            <a href="?id=<?= $bt['id'] ?>&toggle_test=1" class="action-btn on">✓ সক্রিয়</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">🔬</div>
                        <h3>কোনো টেস্ট নেই</h3>
                        <p>এই হাসপাতালের জন্য কোনো টেস্ট যোগ করা হয়নি।</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </section>
</div>

<script>
document.getElementById('test_input').addEventListener('input', function() {
    const selectedOption = document.querySelector('#test_list option[value="' + this.value + '"]');
    if (selectedOption) {
        document.getElementById('test_id_hidden').value = selectedOption.getAttribute('data-id');
    }
});
</script>

<?php include_once('includes/footer.php'); ?>
