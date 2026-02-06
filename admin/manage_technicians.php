<?php
include_once('includes/header.php');

// Security check: Only SuperHospitalAdmins can access
if ($_SESSION['admin_user_role'] !== 'SuperHospitalAdmin') {
    echo "<p class='admin-content'>Permission Denied.</p>"; include_once('includes/footer.php'); exit();
}

$branch_id_for_hospital = $_SESSION['admin_current_branch_id'] ?? ($_SESSION['admin_branch_id'] ?? 0);
$hospital_id_stmt = $conn->prepare("SELECT hospital_id FROM hospital_branches WHERE id = ?");
$hospital_id_stmt->bind_param("i", $branch_id_for_hospital);
$hospital_id_stmt->execute();
$hospital_id = $hospital_id_stmt->get_result()->fetch_assoc()['hospital_id'];
$hospital_id_stmt->close();
$error = ''; $success = '';

// --- Handle Actions: Add, Resign ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_technician_to_hospital'])) {
    $technician_id = (int)$_POST['technician_id'];
    $joining_date = $_POST['joining_date'];
    $branch_id = (int)$_POST['branch_id'];

    try {
        $active_check_stmt = $conn->prepare("SELECT id FROM branch_technician_assoc WHERE technician_id = ? AND status = 'Active'");
        $active_check_stmt->bind_param("i", $technician_id);
        $active_check_stmt->execute();
        $active_check = $active_check_stmt->get_result();
        if ($active_check->num_rows > 0) {
            throw new Exception("এই টেকনিশিয়ান ইতিমধ্যে অন্য কোনো শাখায় সক্রিয় আছেন।");
        }
        $stmt = $conn->prepare("INSERT INTO branch_technician_assoc (branch_id, technician_id, joining_date, status, requested_by_user_id) VALUES (?, ?, ?, 'Active', ?)");
        $stmt->bind_param("iisi", $branch_id, $technician_id, $joining_date, $_SESSION['admin_user_id']);
        if ($stmt->execute()) { $success = "নতুন টেকনিশিয়ানকে সফলভাবে হাসপাতালে যোগ করা হয়েছে।"; }
    } catch (Exception $e) { $error = $e->getMessage(); }
}
elseif (isset($_GET['action']) && $_GET['action'] === 'resign' && isset($_GET['assoc_id'])) {
    $assoc_id = (int)$_GET['assoc_id'];
    $stmt = $conn->prepare("UPDATE branch_technician_assoc SET leaving_date = CURDATE(), status = 'Inactive' WHERE id = ? AND branch_id IN (SELECT id FROM hospital_branches WHERE hospital_id = ?)");
    $stmt->bind_param("ii", $assoc_id, $hospital_id);
    $stmt->execute();
    header("Location: manage_technicians.php?success=" . urlencode("টেকনিশিয়ানের পদত্যাগ রেকর্ড করা হয়েছে।"));
    exit();
}
elseif (isset($_GET['action']) && $_GET['action'] === 'reactivate' && isset($_GET['assoc_id'])) {
    $assoc_id = (int)$_GET['assoc_id'];
    $stmt = $conn->prepare("UPDATE branch_technician_assoc SET leaving_date = NULL, status = 'Active' WHERE id = ? AND branch_id IN (SELECT id FROM hospital_branches WHERE hospital_id = ?)");
    $stmt->bind_param("ii", $assoc_id, $hospital_id);
    $stmt->execute();
    header("Location: manage_technicians.php?success=" . urlencode("টেকনিশিয়ানকে পুনরায় সক্রিয় করা হয়েছে।"));
    exit();
}

// --- Fetch Data for the page ---
$technicians_to_add_stmt = $conn->prepare("SELECT t.id, u.full_name FROM vw_verified_lab_technicians t LEFT JOIN users u ON t.user_id = u.id WHERE t.id NOT IN (SELECT technician_id FROM branch_technician_assoc WHERE status = 'Active')");
$technicians_to_add_stmt->execute();
$technicians_to_add = $technicians_to_add_stmt->get_result();

$branches_stmt = $conn->prepare("SELECT id, branch_name FROM hospital_branches WHERE hospital_id = ? AND status = 'Active'");
$branches_stmt->bind_param("i", $hospital_id);
$branches_stmt->execute();
$branches = $branches_stmt->get_result();

$hospital_technicians_stmt = $conn->prepare("SELECT bta.id, u.full_name, t.qualifications, bta.joining_date, bta.leaving_date, bta.status, hb.branch_name FROM branch_technician_assoc bta JOIN lab_technicians t ON bta.technician_id = t.id JOIN users u ON t.user_id = u.id JOIN hospital_branches hb ON bta.branch_id = hb.id WHERE hb.hospital_id = ? ORDER BY bta.status, u.full_name");
$hospital_technicians_stmt->bind_param("i", $hospital_id);
$hospital_technicians_stmt->execute();
$hospital_technicians = $hospital_technicians_stmt->get_result();

// Statistics
$total_techs = $hospital_technicians->num_rows;
$hospital_technicians->data_seek(0);
$active_techs = 0;
$inactive_techs = 0;
while ($tech = $hospital_technicians->fetch_assoc()) {
    if ($tech['status'] === 'Active') $active_techs++;
    else $inactive_techs++;
}
$hospital_technicians->data_seek(0);
?>

<style>
/* Technicians Page Styles */
.tech-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.tech-stat-card {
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

.tech-stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
}

.tech-stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
}

.tech-stat-icon.total { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
.tech-stat-icon.active { background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); }
.tech-stat-icon.inactive { background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); }

.tech-stat-info h3 {
    margin: 0;
    font-size: 28px;
    font-weight: 700;
    color: #2c3e50;
}

.tech-stat-info p {
    margin: 5px 0 0;
    color: #7f8c8d;
    font-size: 14px;
}

/* Form Card */
.tech-form-card {
    background: #fff;
    border-radius: 16px;
    padding: 30px;
    margin-bottom: 30px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid #eee;
}

.tech-form-card .card-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 2px solid #f0f0f0;
}

.tech-form-card .card-header-icon {
    width: 45px;
    height: 45px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}

.tech-form-card .card-header h3 {
    margin: 0;
    font-size: 20px;
    color: #2c3e50;
}

.tech-form-card .card-header span {
    font-size: 13px;
    color: #95a5a6;
    display: block;
    margin-top: 3px;
}

.tech-form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
    margin-bottom: 20px;
}

.tech-form-group {
    display: flex;
    flex-direction: column;
}

.tech-form-group label {
    font-weight: 600;
    color: #34495e;
    margin-bottom: 8px;
    font-size: 14px;
}

.tech-form-group input,
.tech-form-group select {
    padding: 14px 16px;
    border: 2px solid #e0e0e0;
    border-radius: 10px;
    font-size: 15px;
    transition: all 0.3s ease;
    background: #fafafa;
}

.tech-form-group input:focus,
.tech-form-group select:focus {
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
.tech-table-card {
    background: #fff;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid #eee;
}

.tech-table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 25px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
}

.tech-table-header h3 {
    margin: 0;
    font-size: 18px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.tech-table-header .tech-count {
    background: rgba(255, 255, 255, 0.2);
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 14px;
}

.tech-table-wrapper {
    overflow-x: auto;
}

.tech-data-table {
    width: 100%;
    border-collapse: collapse;
}

.tech-data-table thead {
    background: #f8f9fa;
}

.tech-data-table th {
    padding: 16px 20px;
    text-align: left;
    font-weight: 600;
    color: #5a6c7d;
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 2px solid #e9ecef;
}

.tech-data-table td {
    padding: 16px 20px;
    border-bottom: 1px solid #f0f0f0;
    vertical-align: middle;
}

.tech-data-table tbody tr {
    transition: background 0.3s ease;
}

.tech-data-table tbody tr:hover {
    background: #f8f9fa;
}

.tech-info {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.tech-name {
    font-weight: 600;
    color: #2c3e50;
    font-size: 15px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.tech-qual {
    font-size: 13px;
    color: #7f8c8d;
}

.branch-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
    border-radius: 20px;
    font-size: 13px;
    color: #1565c0;
    font-weight: 500;
}

.date-info {
    font-size: 14px;
    color: #5a6c7d;
    display: flex;
    align-items: center;
    gap: 6px;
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

.action-btn.resign {
    background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
    color: #fff;
}

.action-btn.reactivate {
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
    .tech-stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .tech-form-grid {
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
                <span style="margin-right: 10px;">👨‍🔬</span>টেকনিশিয়ান ম্যানেজমেন্ট
            </h1>
            <p style="margin: 0; color: #7f8c8d;">হাসপাতালে টেকনিশিয়ান যোগ করুন এবং কার্যকাল পরিচালনা করুন</p>
        </div>

        <!-- Alerts -->
        <?php if($error): ?>
            <div class="alert alert-error">
                <span class="alert-icon">⚠️</span>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>
        <?php if($success || !empty($_GET['success'])): ?>
            <div class="alert alert-success">
                <span class="alert-icon">✅</span>
                <span><?= htmlspecialchars($success ?: urldecode($_GET['success'])) ?></span>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="tech-stats-grid">
            <div class="tech-stat-card">
                <div class="tech-stat-icon total">👨‍🔬</div>
                <div class="tech-stat-info">
                    <h3><?= $total_techs ?></h3>
                    <p>মোট টেকনিশিয়ান</p>
                </div>
            </div>
            <div class="tech-stat-card">
                <div class="tech-stat-icon active">✓</div>
                <div class="tech-stat-info">
                    <h3><?= $active_techs ?></h3>
                    <p>সক্রিয়</p>
                </div>
            </div>
            <div class="tech-stat-card">
                <div class="tech-stat-icon inactive">✕</div>
                <div class="tech-stat-info">
                    <h3><?= $inactive_techs ?></h3>
                    <p>নিষ্ক্রিয়</p>
                </div>
            </div>
        </div>

        <!-- Add Technician Form -->
        <div class="tech-form-card">
            <div class="card-header">
                <div class="card-header-icon">➕</div>
                <div>
                    <h3>টেকনিশিয়ান যোগ করুন</h3>
                    <span>নতুন টেকনিশিয়ান হাসপাতালে যোগ করুন</span>
                </div>
            </div>
            <form action="manage_technicians.php" method="POST" class="data-form">
                <div class="tech-form-grid">
                    <div class="tech-form-group">
                        <label>টেকনিশিয়ান নির্বাচন করুন</label>
                        <select name="technician_id" required>
                            <option value="">-- টেকনিশিয়ান --</option>
                            <?php if($technicians_to_add) { while($tech = $technicians_to_add->fetch_assoc()): ?>
                                <option value="<?= $tech['id'] ?>"><?= htmlspecialchars($tech['full_name']) ?></option>
                            <?php endwhile; } ?>
                        </select>
                    </div>
                    <div class="tech-form-group">
                        <label>শাখা নির্বাচন করুন</label>
                        <select name="branch_id" required>
                            <option value="">-- শাখা --</option>
                            <?php if($branches) { $branches->data_seek(0); while($br = $branches->fetch_assoc()): ?>
                                <option value="<?= $br['id'] ?>"><?= htmlspecialchars($br['branch_name']) ?></option>
                            <?php endwhile; } ?>
                        </select>
                    </div>
                    <div class="tech-form-group">
                        <label>যোগদানের তারিখ</label>
                        <input type="date" name="joining_date" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
                <button type="submit" name="add_technician_to_hospital" class="submit-btn">
                    ➕ যোগ করুন
                </button>
            </form>
        </div>

        <!-- Technicians Table -->
        <div class="tech-table-card">
            <div class="tech-table-header">
                <h3>📋 টেকনিশিয়ান তালিকা</h3>
                <span class="tech-count"><?= $total_techs ?> জন</span>
            </div>
            <div class="tech-table-wrapper">
                <?php if($hospital_technicians && $hospital_technicians->num_rows > 0): ?>
                    <table class="tech-data-table">
                        <thead>
                            <tr>
                                <th>টেকনিশিয়ান</th>
                                <th>শাখা</th>
                                <th>যোগদান</th>
                                <th>স্ট্যাটাস</th>
                                <th>পদত্যাগ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($tech = $hospital_technicians->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <div class="tech-info">
                                            <span class="tech-name">👨‍🔬 <?= htmlspecialchars($tech['full_name']) ?></span>
                                            <span class="tech-qual"><?= htmlspecialchars($tech['qualifications']) ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="branch-badge">🏢 <?= htmlspecialchars($tech['branch_name']) ?></span>
                                    </td>
                                    <td>
                                        <span class="date-info">📅 <?= date("d M, Y", strtotime($tech['joining_date'])) ?></span>
                                    </td>
                                    <td>
                                        <span class="status-badge <?= strtolower($tech['status']) ?>">
                                            <?= $tech['status'] === 'Active' ? 'সক্রিয়' : 'নিষ্ক্রিয়' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($tech['status'] === 'Active'): ?>
                                            <a href="manage_technicians.php?assoc_id=<?= $tech['id'] ?>&action=resign" class="action-btn resign" onclick="return confirm('আপনি কি নিশ্চিত যে এই টেকনিশিয়ান পদত্যাগ করেছেন?')">
                                                পদত্যাগ
                                            </a>
                                        <?php elseif ($tech['status'] === 'Inactive'): ?>
                                            <a href="manage_technicians.php?assoc_id=<?= $tech['id'] ?>&action=reactivate" class="action-btn reactivate" onclick="return confirm('আপনি কি নিশ্চিত যে এই টেকনিশিয়ানকে পুনরায় সক্রিয় করতে চান?')">
                                                পুনরায় সক্রিয়
                                            </a>
                                        <?php elseif ($tech['leaving_date']): ?>
                                            <span class="date-info">📅 <?= date("d M, Y", strtotime($tech['leaving_date'])) ?></span>
                                        <?php else: ?>
                                            <span style="color: #95a5a6;">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">👨‍🔬</div>
                        <h3>কোনো টেকনিশিয়ান নেই</h3>
                        <p>এই হাসপাতালে কোনো টেকনিশিয়ান নিযুক্ত নেই।</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </section>
</div>

<?php include_once('includes/footer.php'); ?>
