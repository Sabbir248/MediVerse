<?php
include_once('includes/header.php');
include_once('../includes/db_config.php');

// Security Check & Role-based Logic
if (!in_array($_SESSION['admin_user_role'], ['SuperHospitalAdmin', 'SubHospitalAdmin'])) {
    echo "<p class='admin-content'>Permission Denied.</p>"; 
    include_once('includes/footer.php'); 
    exit();
}

$role = $_SESSION['admin_user_role'];
$branch_id = $_SESSION['admin_current_branch_id'] ?? ($_SESSION['admin_branch_id'] ?? 0);

// Find the hospital ID for the logged-in admin
$stmt = $conn->prepare("SELECT hospital_id FROM hospital_branches WHERE id = ?");
$stmt->bind_param("i", $branch_id);
$stmt->execute();
$hospital_id_q = $stmt->get_result();
$hospital_id = $hospital_id_q->fetch_assoc()['hospital_id'];
$stmt->close();

// Build SQL Query Dynamically
$sql = "
    SELECT ab.id, u.full_name as patient_name, ab.status, ab.updated_at, hb.branch_name
    FROM bookings ab
    JOIN hospital_branches hb ON ab.branch_id = hb.id
    LEFT JOIN users u ON ab.user_id = u.id
    WHERE ab.booking_type = 'ambulance'
";

$where_clauses = ["ab.status IN ('Completed', 'Cancelled')"];
$params = [];
$types = "";

// Both SuperHospitalAdmin and SubHospitalAdmin now see only their currently selected branch
$where_clauses[] = "ab.branch_id = ?";
$params[] = $branch_id;
$types .= "i";

$sql .= " AND " . implode(' AND ', $where_clauses) . " ORDER BY ab.updated_at DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$history = $stmt->get_result();
$stmt->close();

// Get statistics
$completed_count = 0;
$cancelled_count = 0;
$history->data_seek(0);
while ($item = $history->fetch_assoc()) {
    if ($item['status'] === 'Completed') $completed_count++;
    elseif ($item['status'] === 'Cancelled') $cancelled_count++;
}
$total_count = $completed_count + $cancelled_count;
$history->data_seek(0);
?>

<style>
/* Ambulance History Page Styles */

/* Statistics Cards */
.history-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.history-stat-card {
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

.history-stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
}

.history-stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
}

.history-stat-icon.total { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
.history-stat-icon.completed { background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); }
.history-stat-icon.cancelled { background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); }

.history-stat-info h3 {
    margin: 0;
    font-size: 28px;
    font-weight: 700;
    color: #2c3e50;
}

.history-stat-info p {
    margin: 5px 0 0;
    color: #7f8c8d;
    font-size: 14px;
}

/* History Table Card */
.history-table-card {
    background: #fff;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid #eee;
}

.history-table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 25px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
}

.history-table-header h3 {
    margin: 0;
    font-size: 18px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.history-table-header .booking-count {
    background: rgba(255, 255, 255, 0.2);
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 14px;
}

.history-table-wrapper {
    overflow-x: auto;
}

.history-data-table {
    width: 100%;
    border-collapse: collapse;
}

.history-data-table thead {
    background: #f8f9fa;
}

.history-data-table th {
    padding: 16px 20px;
    text-align: left;
    font-weight: 600;
    color: #5a6c7d;
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 2px solid #e9ecef;
}

.history-data-table td {
    padding: 16px 20px;
    border-bottom: 1px solid #f0f0f0;
    vertical-align: middle;
}

.history-data-table tbody tr {
    transition: background 0.3s ease;
}

.history-data-table tbody tr:hover {
    background: #f8f9fa;
}

/* Patient Info */
.patient-info-box {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.patient-name {
    font-weight: 600;
    color: #2c3e50;
    font-size: 15px;
}

.patient-time {
    font-size: 13px;
    color: #7f8c8d;
    display: flex;
    align-items: center;
    gap: 6px;
}

/* Status Badge */
.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 14px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.status-badge.completed {
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    color: #155724;
}

.status-badge.cancelled {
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

/* View Details Button */
.btn-view {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 10px 18px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
    border: none;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.3s ease;
}

.btn-view:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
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
    .history-stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}
</style>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        
        <!-- Page Header -->
        <div class="page-header" style="margin-bottom: 30px;">
            <h1 style="font-size: 28px; margin: 0 0 8px 0; color: #2c3e50;">
                <span style="margin-right: 10px;">📋</span>অ্যাম্বুলেন্স ইতিহাস
            </h1>
            <p style="margin: 0; color: #7f8c8d;">সম্পন্ন এবং বাতিল হওয়া অ্যাম্বুলেন্স বুকিং-এর ইতিহাস</p>
        </div>

        <!-- Statistics Cards -->
        <div class="history-stats-grid">
            <div class="history-stat-card">
                <div class="history-stat-icon total">🚑</div>
                <div class="history-stat-info">
                    <h3><?= $total_count ?></h3>
                    <p>মোট ইতিহাস</p>
                </div>
            </div>
            <div class="history-stat-card">
                <div class="history-stat-icon completed">✓</div>
                <div class="history-stat-info">
                    <h3><?= $completed_count ?></h3>
                    <p>সম্পন্ন</p>
                </div>
            </div>
            <div class="history-stat-card">
                <div class="history-stat-icon cancelled">✕</div>
                <div class="history-stat-info">
                    <h3><?= $cancelled_count ?></h3>
                    <p>বাতিল</p>
                </div>
            </div>
        </div>

        <!-- History Table -->
        <div class="history-table-card">
            <div class="history-table-header">
                <h3>📋 বুকিং ইতিহাস</h3>
                <span class="booking-count"><?= $total_count ?> টি</span>
            </div>
            <div class="history-table-wrapper">
                <?php if($history && $history->num_rows > 0): ?>
                    <table class="history-data-table">
                        <thead>
                            <tr>
                                <th>রোগীর নাম</th>
                                <th>স্ট্যাটাস</th>
                                <th>তারিখ</th>
                                <th>অ্যাকশন</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($item = $history->fetch_assoc()): 
                                $status_bn = [
                                    'Completed' => 'সম্পন্ন',
                                    'Cancelled' => 'বাতিল'
                                ];
                                $status_class = strtolower($item['status']);
                            ?>
                                <tr>
                                    <td>
                                        <div class="patient-info-box">
                                            <span class="patient-name">👤 <?= htmlspecialchars($item['patient_name']) ?></span>
                                            <span class="patient-time"><?= htmlspecialchars($item['branch_name']) ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="status-badge <?= $status_class ?>">
                                            <?= $status_bn[$item['status']] ?? $item['status'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="patient-time">🕐 <?= date("d M, Y, h:i A", strtotime($item['updated_at'])) ?></span>
                                    </td>
                                    <td>
                                        <a href="view_ambulance_booking.php?id=<?= $item['id'] ?>" class="btn-view">
                                            👁️ বিস্তারিত
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">📋</div>
                        <h3>কোনো ইতিহাস নেই</h3>
                        <p>এই শাখার জন্য কোনো অ্যাম্বুলেন্স বুকিং ইতিহাস পাওয়া যায়নি।</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </section>
</div>

<?php 
$conn->close();
include_once('includes/footer.php'); 
?>
