<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include_once('../includes/db_config.php');

if (!in_array($_SESSION['admin_user_role'] ?? '', ['SuperHospitalAdmin', 'SubHospitalAdmin', 'SystemAdmin'])) {
    echo "<p class='admin-content'>Permission Denied.</p>";
    include_once('includes/footer.php');
    exit();
}
$branch_id = $_SESSION['admin_current_branch_id'] ?? ($_SESSION['admin_branch_id'] ?? 0);

// Fetch all bed booking history (Confirmed, Released, Rejected)
$history_stmt = $conn->prepare(
    "SELECT b.*, bd.bed_number, u.full_name as user_name, u.phone as user_phone
     FROM bookings b
     LEFT JOIN beds bd ON b.reference_id = bd.id
     LEFT JOIN users u ON b.user_id = u.id
     WHERE b.branch_id = ? AND b.booking_type = 'bed' AND b.status IN ('Confirmed', 'Released', 'Rejected')
     ORDER BY b.created_at DESC"
);
$history_stmt->bind_param("i", $branch_id);
$history_stmt->execute();
$history = $history_stmt->get_result();
$history_stmt->close();

// Get statistics
$total_bookings = $history->num_rows;
$history->data_seek(0);
$confirmed_count = 0;
$released_count = 0;
$rejected_count = 0;
$total_revenue = 0;

while ($row = $history->fetch_assoc()) {
    if ($row['status'] === 'Confirmed') $confirmed_count++;
    elseif ($row['status'] === 'Released') {
        $released_count++;
        $total_revenue += (float)($row['final_cost'] ?? 0);
    }
    elseif ($row['status'] === 'Rejected') $rejected_count++;
}
$history->data_seek(0);

include_once('includes/header.php');
?>

<style>
/* Booking History Page Styles */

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
.history-stat-icon.confirmed { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); }
.history-stat-icon.released { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
.history-stat-icon.rejected { background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%); }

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

.patient-phone {
    font-size: 13px;
    color: #7f8c8d;
    display: flex;
    align-items: center;
    gap: 6px;
}

/* Bed Info */
.bed-info-cell {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.bed-number {
    font-weight: 600;
    color: #2c3e50;
}

.bed-type-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 12px;
    border-radius: 15px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
}

.bed-type-badge.icu { background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%); color: #fff; }
.bed-type-badge.ccu { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: #fff; }
.bed-type-badge.cabin { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: #fff; }
.bed-type-badge.ward { background: linear-gradient(135deg, #a18cd1 0%, #fbc2eb 100%); color: #fff; }
.bed-type-badge.vip { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: #fff; }
.bed-type-badge.general { background: #e8f5e9; color: #2e7d32; }

/* Date Info */
.date-info-box {
    display: flex;
    flex-direction: column;
    gap: 6px;
    font-size: 13px;
}

.date-row {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #5a6c7d;
}

.date-row .label {
    color: #95a5a6;
    font-weight: 500;
    min-width: 45px;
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

.status-badge.confirmed {
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    color: #155724;
}

.status-badge.released {
    background: linear-gradient(135deg, #d1ecf1 0%, #bee5eb 100%);
    color: #0c5460;
}

.status-badge.rejected {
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

/* Cost Info */
.cost-info {
    font-weight: 700;
    font-size: 16px;
    color: #27ae60;
    display: flex;
    align-items: center;
    gap: 5px;
}

.cost-info.na {
    color: #95a5a6;
    font-weight: 500;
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
    
    .history-table-header {
        flex-direction: column;
        gap: 15px;
        text-align: center;
    }
}
</style>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        
        <!-- Page Header -->
        <div class="page-header" style="margin-bottom: 30px;">
            <h1 style="font-size: 28px; margin: 0 0 8px 0; color: #2c3e50;">
                <span style="margin-right: 10px;">📜</span>বুকিং ইতিহাস
            </h1>
            <p style="margin: 0; color: #7f8c8d;">সকল বেড বুকিং-এর সম্পূর্ণ ইতিহাস দেখুন</p>
        </div>

        <!-- Statistics Cards -->
        <div class="history-stats-grid">
            <div class="history-stat-card">
                <div class="history-stat-icon total">📋</div>
                <div class="history-stat-info">
                    <h3><?= $total_bookings ?></h3>
                    <p>মোট বুকিং</p>
                </div>
            </div>
            <div class="history-stat-card">
                <div class="history-stat-icon confirmed">✓</div>
                <div class="history-stat-info">
                    <h3><?= $confirmed_count ?></h3>
                    <p>ভর্তি আছে</p>
                </div>
            </div>
            <div class="history-stat-card">
                <div class="history-stat-icon released">🏥</div>
                <div class="history-stat-info">
                    <h3><?= $released_count ?></h3>
                    <p>রিলিজ হয়েছে</p>
                </div>
            </div>
            <div class="history-stat-card">
                <div class="history-stat-icon rejected">✕</div>
                <div class="history-stat-info">
                    <h3><?= $rejected_count ?></h3>
                    <p>বাতিল</p>
                </div>
            </div>
        </div>

        <!-- History Table -->
        <div class="history-table-card">
            <div class="history-table-header">
                <h3>📜 সকল বুকিং ইতিহাস</h3>
                <span class="booking-count"><?= $total_bookings ?> টি</span>
            </div>
            <div class="history-table-wrapper">
                <?php if($history && $history->num_rows > 0): ?>
                    <table class="history-data-table">
                        <thead>
                            <tr>
                                <th>রোগীর তথ্য</th>
                                <th>বেড</th>
                                <th>তারিখ</th>
                                <th>স্ট্যাটাস</th>
                                <th>বিল</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = $history->fetch_assoc()): 
                                $patient_name = $row['user_name'] ?: $row['patient_name'];
                                $patient_phone = $row['user_phone'] ?: $row['patient_phone'];
                                $bed_type = strtolower($row['bed_type'] ?? 'general');
                                if (!in_array($bed_type, ['icu', 'ccu', 'cabin', 'ward', 'vip'])) {
                                    $bed_type = 'general';
                                }
                            ?>
                                <tr>
                                    <td>
                                        <div class="patient-info-box">
                                            <span class="patient-name">👤 <?= htmlspecialchars($patient_name ?? 'N/A') ?></span>
                                            <span class="patient-phone">📞 <?= htmlspecialchars($patient_phone ?? 'N/A') ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="bed-info-cell">
                                            <?php if($row['bed_number']): ?>
                                                <span class="bed-number">🛏️ <?= htmlspecialchars($row['bed_number']) ?></span>
                                            <?php endif; ?>
                                            <span class="bed-type-badge <?= $bed_type ?>"><?= htmlspecialchars($row['bed_type'] ?? 'N/A') ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="date-info-box">
                                            <div class="date-row">
                                                <span class="label">বুকিং:</span>
                                                <span><?= date("d M, Y", strtotime($row['created_at'])) ?></span>
                                            </div>
                                            <?php if($row['admission_date']): ?>
                                                <div class="date-row">
                                                    <span class="label">ভর্তি:</span>
                                                    <span><?= date("d M, Y", strtotime($row['admission_date'])) ?></span>
                                                </div>
                                            <?php endif; ?>
                                            <?php if($row['release_date']): ?>
                                                <div class="date-row">
                                                    <span class="label">রিলিজ:</span>
                                                    <span><?= date("d M, Y", strtotime($row['release_date'])) ?></span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php
                                        $status_bn = [
                                            'Confirmed' => 'ভর্তি আছে',
                                            'Released' => 'রিলিজ হয়েছে',
                                            'Rejected' => 'বাতিল'
                                        ];
                                        $status_class = strtolower($row['status'] ?? '');
                                        ?>
                                        <span class="status-badge <?= $status_class ?>">
                                            <?= $status_bn[$row['status']] ?? $row['status'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if($row['final_cost']): ?>
                                            <span class="cost-info">💰 ৳<?= number_format($row['final_cost'], 2) ?></span>
                                        <?php else: ?>
                                            <span class="cost-info na">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">📋</div>
                        <h3>কোনো বুকিং ইতিহাস নেই</h3>
                        <p>এই শাখায় এখনো কোনো বুকিং হয়নি।</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </section>
</div>

<?php include_once('includes/footer.php'); ?>
