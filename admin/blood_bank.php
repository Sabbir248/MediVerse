<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include_once('../includes/db_config.php');
include_once('../includes/csrf.php');
include_once('../includes/ActivityLog.php');

// Additional check for branch_id
if (!isset($_SESSION['admin_branch_id']) && !isset($_SESSION['admin_current_branch_id'])) {
    header("Location: index.php?error=no_branch");
    exit();
}

$branch_id = $_SESSION['admin_current_branch_id'] ?? ($_SESSION['admin_branch_id'] ?? 0);
$admin_user_id = $_SESSION['admin_user_id'];

// Blood groups
$blood_groups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

// Handle POST requests (PRG Pattern)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $error = '';
    $success = '';

    // Handle stock update
    if (isset($_POST['update_stock'])) {
        $blood_group = $_POST['blood_group'];
        $units = (int)$_POST['units'];
        $action = $_POST['action']; // add or subtract
        
        if (!in_array($blood_group, $blood_groups)) {
            $error = "Invalid blood group.";
        } elseif ($units <= 0) {
            $error = "Units must be greater than 0.";
        } else {
            // Check if record exists
            $check = $conn->prepare("SELECT id, units_available FROM blood_bank_stock WHERE branch_id = ? AND blood_group = ?");
            $check->bind_param("is", $branch_id, $blood_group);
            $check->execute();
            $existing = $check->get_result()->fetch_assoc();
            $check->close();
            
            if ($existing) {
                $new_units = $action === 'add' 
                    ? $existing['units_available'] + $units 
                    : max(0, $existing['units_available'] - $units);
                    
                $stmt = $conn->prepare("UPDATE blood_bank_stock SET units_available = ?, last_updated_by = ?, updated_at = NOW() WHERE id = ?");
                $stmt->bind_param("iii", $new_units, $admin_user_id, $existing['id']);
            } else {
                $new_units = $action === 'add' ? $units : 0;
                $stmt = $conn->prepare("INSERT INTO blood_bank_stock (branch_id, blood_group, units_available, last_updated_by) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("isii", $branch_id, $blood_group, $new_units, $admin_user_id);
            }
            
            if ($stmt->execute()) {
                $success = "Blood stock updated successfully! $blood_group: $new_units units";
                // Log activity
                if (class_exists('ActivityLog')) {
                    $activityLog = new ActivityLog($conn, $admin_user_id);
                    $activityLog->log('BLOOD_BANK', 'STOCK_UPDATED', "Blood stock $action: $blood_group by $units units", 'blood_bank_stock', $existing['id'] ?? $conn->insert_id, 'Success', [
                        'blood_group' => $blood_group,
                        'action' => $action,
                        'units' => $units,
                        'new_total' => $new_units
                    ]);
                }
            } else {
                $error = "Failed to update stock.";
            }
            if(isset($stmt)) $stmt->close();
        }
    }
    
    // Handle donation recording
    elseif (isset($_POST['record_donation'])) {
        $donor_user_id = (int)$_POST['donor_user_id'];
        $blood_group = $_POST['blood_group'];
        $units = (int)$_POST['units'];
        $donation_date = $_POST['donation_date'];
        $notes = trim($_POST['notes']);
        
        $conn->begin_transaction();
        try {
            // Insert donation record
            $stmt = $conn->prepare("INSERT INTO blood_donations (donor_user_id, branch_id, blood_group, units, donation_date, next_eligible_date, notes, recorded_by) VALUES (?, ?, ?, ?, ?, DATE_ADD(?, INTERVAL 90 DAY), ?, ?)");
            $stmt->bind_param("iisissis", $donor_user_id, $branch_id, $blood_group, $units, $donation_date, $donation_date, $notes, $admin_user_id);
            $stmt->execute();
            $donation_id = $conn->insert_id;
            $stmt->close();
            
            // Update user's last donation date
            $update_user = $conn->prepare("UPDATE users SET last_donation_date = ? WHERE id = ?");
            $update_user->bind_param("si", $donation_date, $donor_user_id);
            $update_user->execute();
            $update_user->close();
            
            // Update blood stock
            $check_stock = $conn->prepare("SELECT id, units_available FROM blood_bank_stock WHERE branch_id = ? AND blood_group = ?");
            $check_stock->bind_param("is", $branch_id, $blood_group);
            $check_stock->execute();
            $stock = $check_stock->get_result()->fetch_assoc();
            $check_stock->close();
            
            if ($stock) {
                $new_units = $stock['units_available'] + $units;
                $update_stock = $conn->prepare("UPDATE blood_bank_stock SET units_available = ?, last_updated_by = ?, updated_at = NOW() WHERE id = ?");
                $update_stock->bind_param("iii", $new_units, $admin_user_id, $stock['id']);
                $update_stock->execute();
            } else {
                $insert_stock = $conn->prepare("INSERT INTO blood_bank_stock (branch_id, blood_group, units_available, last_updated_by) VALUES (?, ?, ?, ?)");
                $insert_stock->bind_param("isii", $branch_id, $blood_group, $units, $admin_user_id);
                $insert_stock->execute();
            }
            
            $conn->commit();
            $success = "Donation recorded successfully! $units units of $blood_group added to stock.";
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Failed to record donation: " . $e->getMessage();
        }
    }
    
    // Handle hotline update
    elseif (isset($_POST['update_hotline'])) {
        if (!csrf_verify()) {
            $error = "অবৈধ অনুরোধ। অনুগ্রহ করে আবার চেষ্টা করুন। (Invalid CSRF token)";
        } else {
            $hotline = trim($_POST['hotline']);
            $stmt = $conn->prepare("UPDATE hospital_branches SET hotline = ?, updated_at = NOW() WHERE id = ?");
            $stmt->bind_param("si", $hotline, $branch_id);
            if ($stmt->execute()) {
                $success = "হটলাইন সফলভাবে আপডেট করা হয়েছে।";
            } else {
                $error = "হটলাইন আপডেট করতে ব্যর্থ হয়েছে।";
            }
            $stmt->close();
        }
    }

    if ($success) $_SESSION['blood_bank_success'] = $success;
    if ($error) $_SESSION['blood_bank_error'] = $error;
    
    header("Location: blood_bank.php");
    exit();
}

// Fetch data for display
// Fetch current stock
$stock_data = [];
$stock_stmt = $conn->prepare("SELECT blood_group, units_available, updated_at FROM blood_bank_stock WHERE branch_id = ?");
$stock_stmt->bind_param("i", $branch_id);
$stock_stmt->execute();
$result = $stock_stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $stock_data[$row['blood_group']] = $row;
}
$stock_stmt->close();

// Fetch recent donations
$donations = [];
$don_stmt = $conn->prepare("
    SELECT bd.*, u.full_name as donor_name, u.phone as donor_phone 
    FROM blood_donations bd 
    JOIN users u ON bd.donor_user_id = u.id 
    WHERE bd.branch_id = ? 
    ORDER BY bd.donation_date DESC 
    LIMIT 20
");
$don_stmt->bind_param("i", $branch_id);
$don_stmt->execute();
$donations = $don_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$don_stmt->close();

$branch_stmt = $conn->prepare("SELECT hb.branch_name, hb.hotline, h.name as hospital_name, hb.upazila_id FROM hospital_branches hb JOIN hospitals h ON hb.hospital_id = h.id WHERE hb.id = ?");
$branch_stmt->bind_param("i", $branch_id);
$branch_stmt->execute();
$branch_info = $branch_stmt->get_result()->fetch_assoc();
$branch_stmt->close();

// Blood Bank management page for admin
include_once('includes/header.php');
?>

<style>
/* Blood Bank Modern Styles */
:root {
    --blood-red: #e74c3c;
    --blood-red-dark: #c0392b;
    --blood-red-light: #ffebee;
    --success-green: #27ae60;
    --warning-orange: #f39c12;
    --critical-red: #e74c3c;
    --text-dark: #2c3e50;
    --text-muted: #7f8c8d;
    --bg-light: #f8f9fa;
    --shadow-sm: 0 2px 10px rgba(0,0,0,0.08);
    --shadow-md: 0 4px 20px rgba(0,0,0,0.12);
    --shadow-lg: 0 8px 30px rgba(0,0,0,0.15);
}

.blood-bank-container {
    max-width: 1400px;
    margin: 0 auto;
}

/* Branch Header */
.branch-header {
    background: linear-gradient(135deg, var(--blood-red) 0%, var(--blood-red-dark) 100%);
    color: white;
    padding: 30px 35px;
    border-radius: 16px;
    margin-bottom: 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: var(--shadow-md);
    position: relative;
    overflow: hidden;
}

.branch-header::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -10%;
    width: 300px;
    height: 300px;
    background: rgba(255,255,255,0.1);
    border-radius: 50%;
}

.branch-header::after {
    content: '';
    position: absolute;
    bottom: -30%;
    left: 10%;
    width: 200px;
    height: 200px;
    background: rgba(255,255,255,0.05);
    border-radius: 50%;
}

.branch-header h2 {
    margin: 0;
    font-size: 26px;
    display: flex;
    align-items: center;
    gap: 12px;
    position: relative;
    z-index: 1;
}

.branch-header p {
    margin: 8px 0 0 0;
    opacity: 0.9;
    font-size: 15px;
    position: relative;
    z-index: 1;
}

.total-units {
    text-align: center;
    background: rgba(255,255,255,0.15);
    padding: 20px 35px;
    border-radius: 12px;
    backdrop-filter: blur(10px);
    position: relative;
    z-index: 1;
}

.total-units .count {
    font-size: 42px;
    font-weight: 700;
    line-height: 1;
}

.total-units .label {
    font-size: 13px;
    opacity: 0.9;
    margin-top: 5px;
}

/* Section Cards */
.section-card {
    background: #fff;
    border-radius: 16px;
    padding: 30px;
    margin-bottom: 25px;
    box-shadow: var(--shadow-sm);
    border: 1px solid rgba(0,0,0,0.05);
    transition: box-shadow 0.3s ease;
}

.section-card:hover {
    box-shadow: var(--shadow-md);
}

.section-card h3 {
    margin: 0 0 25px 0;
    display: flex;
    align-items: center;
    gap: 12px;
    color: var(--text-dark);
    font-size: 20px;
    font-weight: 600;
    padding-bottom: 15px;
    border-bottom: 2px solid var(--blood-red-light);
}

.section-card h3 i {
    color: var(--blood-red);
    font-size: 22px;
}

/* Stock Grid */
.stock-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
    gap: 20px;
}

.blood-card {
    background: #fff;
    border-radius: 16px;
    padding: 25px 20px;
    text-align: center;
    box-shadow: var(--shadow-sm);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    border: 1px solid rgba(0,0,0,0.06);
    position: relative;
    overflow: hidden;
}

.blood-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: var(--blood-red);
    transform: scaleX(0);
    transition: transform 0.3s ease;
}

.blood-card:hover {
    transform: translateY(-8px);
    box-shadow: var(--shadow-lg);
}

.blood-card:hover::before {
    transform: scaleX(1);
}

.blood-group {
    font-size: 32px;
    font-weight: 700;
    color: var(--blood-red);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    margin-bottom: 15px;
}

.blood-group i {
    font-size: 28px;
}

.blood-units {
    font-size: 42px;
    font-weight: 700;
    color: var(--text-dark);
    margin: 10px 0;
    line-height: 1;
}

.blood-units small {
    display: block;
    font-size: 14px;
    color: var(--text-muted);
    font-weight: 400;
    margin-top: 5px;
}

.blood-card .last-updated {
    font-size: 12px;
    color: var(--text-muted);
    margin-top: 10px;
    padding-top: 10px;
    border-top: 1px solid #eee;
}

/* Stock Status Variations */
.blood-card.good-stock {
    background: linear-gradient(135deg, #fff 0%, #f0fff4 100%);
}

.blood-card.good-stock::before {
    background: var(--success-green);
}

.blood-card.good-stock .blood-group {
    color: var(--success-green);
}

.blood-card.low-stock {
    background: linear-gradient(135deg, #fff 0%, #fffbeb 100%);
}

.blood-card.low-stock::before {
    background: var(--warning-orange);
}

.blood-card.low-stock .blood-group {
    color: var(--warning-orange);
}

.blood-card.critical-stock {
    background: linear-gradient(135deg, #fff 0%, #fff5f5 100%);
    animation: pulse 2s ease-in-out infinite;
}

.blood-card.critical-stock::before {
    background: var(--critical-red);
}

.blood-card.critical-stock .blood-group {
    color: var(--critical-red);
}

@keyframes pulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.02); }
}

/* Form Styles */
.form-row {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.form-row .form-group {
    flex: 1;
    min-width: 180px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
    color: var(--text-dark);
    font-size: 14px;
}

.form-group label i {
    color: var(--blood-red);
    margin-right: 5px;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 14px 16px;
    border: 2px solid #e9ecef;
    border-radius: 10px;
    font-size: 15px;
    transition: all 0.3s ease;
    background: #fafafa;
}

.form-group input:focus,
.form-group select:focus {
    outline: none;
    border-color: var(--blood-red);
    background: #fff;
    box-shadow: 0 0 0 4px rgba(231, 76, 60, 0.1);
}

.form-group input::placeholder {
    color: #adb5bd;
}

/* Buttons */
.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 14px 28px;
    border-radius: 10px;
    font-size: 15px;
    font-weight: 600;
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-update, .btn-donate {
    background: linear-gradient(135deg, var(--blood-red) 0%, var(--blood-red-dark) 100%);
    color: white;
    box-shadow: 0 4px 15px rgba(231, 76, 60, 0.3);
}

.btn-update:hover, .btn-donate:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(231, 76, 60, 0.4);
}

.btn-donate {
    background: linear-gradient(135deg, var(--success-green) 0%, #219a52 100%);
    color: white;
    box-shadow: 0 4px 15px rgba(39, 174, 96, 0.3);
}

/* Donor Search */
#donor_search {
    background: #fafafa;
    border: 2px solid #e9ecef;
    border-radius: 10px;
    padding: 14px 16px;
    font-size: 15px;
    width: 100%;
    transition: all 0.3s ease;
}

#donor_search:focus {
    outline: none;
    border-color: var(--blood-red);
    background: #fff;
    box-shadow: 0 0 0 4px rgba(231, 76, 60, 0.1);
}

#donor_selected {
    background: linear-gradient(135deg, #f0fff4 0%, #e8f5e9 100%);
    padding: 10px 15px;
    border-radius: 8px;
    margin-top: 10px;
    font-weight: 500;
}

/* Donations Table */
.donations-table {
    width: 100%;
    border-collapse: collapse;
}

.donations-table th,
.donations-table td {
    padding: 16px;
    text-align: left;
    border-bottom: 1px solid #f0f0f0;
}

.donations-table th {
    background: linear-gradient(135deg, #fafafa 0%, #f5f5f5 100%);
    font-weight: 600;
    color: var(--text-dark);
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.donations-table tr {
    transition: background 0.2s ease;
}

.donations-table tbody tr:hover {
    background: var(--blood-red-light);
}

.blood-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #f8d7da;
    color: #721c24;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    font-weight: 700;
    font-size: 14px;
    border: 2px solid #f5c6cb;
    box-shadow: 0 2px 5px rgba(0,0,0,0.05);
}

/* Status & Urgency Badges */
.badge {
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
    display: inline-block;
    text-transform: capitalize;
}

.badge-pending { background: #fff3cd; color: #856404; border: 1px solid #ffeeba; }
.badge-approved { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
.badge-fulfilled { background: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
.badge-rejected { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }

.urgency-critical { background: #ff4d4d; color: #fff; box-shadow: 0 2px 8px rgba(255, 77, 77, 0.3); }
.urgency-urgent { background: #ffa502; color: #fff; box-shadow: 0 2px 8px rgba(255, 165, 2, 0.3); }
.urgency-normal { background: #70a1ff; color: #fff; box-shadow: 0 2px 8px rgba(112, 161, 255, 0.3); }

/* Action Form Styling */
.action-form {
    background: #ffffff;
    padding: 10px;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    display: flex;
    flex-direction: column;
    gap: 8px;
    min-width: 220px;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
    transition: all 0.3s ease;
}

.action-form:focus-within {
    border-color: var(--blood-red);
    box-shadow: 0 10px 15px -3px rgba(231, 76, 60, 0.1), 0 4px 6px -2px rgba(231, 76, 60, 0.05);
}

.action-input-group {
    display: flex;
    gap: 6px;
    align-items: center;
}

.action-form select {
    flex: 1;
    padding: 8px 12px !important;
    font-size: 13px !important;
    height: 38px !important;
    border: 1px solid #cbd5e1 !important;
    border-radius: 8px !important;
    background-color: #f8fafc !important;
    color: #1e293b !important;
    cursor: pointer;
    transition: border-color 0.2s;
}

.action-form select:focus {
    border-color: var(--blood-red) !important;
    outline: none;
}

.action-form textarea {
    padding: 10px 12px;
    font-size: 12px;
    line-height: 1.4;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    resize: vertical;
    width: 100%;
    min-height: 45px;
    background-color: #f8fafc;
    color: #334155;
    transition: all 0.2s;
}

.action-form textarea:focus {
    background-color: #ffffff;
    border-color: var(--blood-red);
    outline: none;
}

.btn-sm-ok {
    height: 38px;
    padding: 0 16px;
    font-size: 12px;
    border-radius: 8px;
    background: #1e293b;
    color: #ffffff;
    font-weight: 700;
    letter-spacing: 0.5px;
    border: none;
    cursor: pointer;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    display: flex;
    align-items: center;
    justify-content: center;
}

.btn-sm-ok:hover {
    background: #0f172a;
    transform: scale(1.02);
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
}

.btn-sm-ok:active {
    transform: scale(0.98);
}

/* Alerts */
.alert {
    padding: 16px 20px;
    border-radius: 12px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 12px;
    font-weight: 500;
}

.alert-success {
    background: linear-gradient(135deg, #f0fff4 0%, #e8f5e9 100%);
    color: var(--success-green);
    border: 1px solid #a8e6cf;
}

.alert-danger {
    background: linear-gradient(135deg, #fff5f5 0%, #fce4ec 100%);
    color: var(--critical-red);
    border: 1px solid #f8bbd9;
}

/* Stats Summary */
.stats-summary {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-item {
    background: linear-gradient(135deg, #fff 0%, #f8f9fa 100%);
    border-radius: 12px;
    padding: 20px;
    text-align: center;
    border: 1px solid rgba(0,0,0,0.05);
}

.stat-item .stat-value {
    font-size: 32px;
    font-weight: 700;
    color: var(--blood-red);
}

.stat-item .stat-label {
    font-size: 13px;
    color: var(--text-muted);
    margin-top: 5px;
}

/* Responsive */
@media (max-width: 992px) {
    .branch-header {
        flex-direction: column;
        text-align: center;
        gap: 20px;
    }
    
    .total-units {
        width: 100%;
    }
}

@media (max-width: 768px) {
    .stock-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .form-row {
        flex-direction: column;
    }
    
    .section-card {
        padding: 20px;
    }
    
    .blood-units {
        font-size: 32px;
    }
    
    .total-units .count {
        font-size: 32px;
    }
}

@media (max-width: 480px) {
    .stock-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <div class="page-header" style="margin-bottom: 30px;">
            <h1 style="font-size: 28px; margin: 0 0 8px 0; color: #2c3e50;">
                <span style="margin-right: 10px;">🩸</span>ব্লাড ব্যাংক
            </h1>
            <p style="margin: 0; color: #7f8c8d;">রক্তের স্টক এবং দান পরিচালনা করুন</p>
        </div>
            <?php 
            $total_units = array_sum(array_column($stock_data, 'units_available'));
            $critical_count = count(array_filter($stock_data, function($s) { return ($s['units_available'] ?? 0) == 0; }));
            $low_count = count(array_filter($stock_data, function($s) { return ($s['units_available'] ?? 0) > 0 && ($s['units_available'] ?? 0) <= 5; }));
            $good_count = count(array_filter($stock_data, function($s) { return ($s['units_available'] ?? 0) > 5; }));
            ?>
            
            <!-- Branch Header -->
            <div class="branch-header">
                <div>
                    <h2><i class="fas fa-hospital"></i> <?= htmlspecialchars($branch_info['branch_name']) ?></h2>
                    <p><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($branch_info['hospital_name']) ?></p>
                </div>
                <div class="total-units">
                    <div class="count"><i class="fas fa-droplet"></i> <?= $total_units ?></div>
                    <div class="label">মোট রক্তের ইউনিট</div>
                </div>
            </div>
            
            <!-- Stats Summary -->
            <div class="stats-summary">
                <div class="stat-item">
                    <div class="stat-value" style="color: var(--critical-red);"><?= $critical_count ?></div>
                    <div class="stat-label"><i class="fas fa-exclamation-triangle"></i> সংকটজনক</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value" style="color: var(--warning-orange);"><?= $low_count ?></div>
                    <div class="stat-label"><i class="fas fa-exclamation-circle"></i> কম স্টক</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value" style="color: var(--success-green);"><?= $good_count ?></div>
                    <div class="stat-label"><i class="fas fa-check-circle"></i> পর্যাপ্ত</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value"><i class="fas fa-users"></i> <?= count($donations) ?></div>
                    <div class="stat-label">সাম্প্রতিক দান</div>
                </div>
            </div>
            
            <!-- Alerts -->
            <?php 
            $success = $_SESSION['blood_bank_success'] ?? '';
            $error = $_SESSION['blood_bank_error'] ?? '';
            unset($_SESSION['blood_bank_success'], $_SESSION['blood_bank_error']);
            ?>
            <?php if($success): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $success ?></div><?php endif; ?>
            <?php if($error): ?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div><?php endif; ?>
            
            <!-- Current Stock Display -->
            <div class="section-card">
                <h3><i class="fas fa-warehouse"></i> বর্তমান রক্তের স্টক</h3>
                <div class="stock-grid">
                    <?php foreach ($blood_groups as $bg): 
                        $units = $stock_data[$bg]['units_available'] ?? 0;
                        $card_class = '';
                        if ($units == 0) $card_class = 'critical-stock';
                        elseif ($units <= 5) $card_class = 'low-stock';
                        elseif ($units >= 10) $card_class = 'good-stock';
                    ?>
                    <div class="blood-card <?= $card_class ?>">
                        <div class="blood-group"><i class="fas fa-tint"></i> <?= $bg ?></div>
                        <div class="blood-units"><?= $units ?><small>ইউনিট</small></div>
                        <?php if(isset($stock_data[$bg])): ?>
                        <div class="last-updated"><i class="far fa-clock"></i> <?= date('d M, Y', strtotime($stock_data[$bg]['updated_at'])) ?></div>
                        <?php else: ?>
                        <div class="last-updated"><i class="fas fa-minus"></i> কোন স্টক নেই</div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Stock Update & Hotline Row -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 25px;">
                <!-- Update Stock Form -->
                <div class="section-card">
                    <h3><i class="fas fa-edit"></i> স্টক আপডেট করুন</h3>
                    <form method="POST">
                        <?= csrf_field() ?>
                        <div class="form-row">
                            <div class="form-group">
                                <label><i class="fas fa-tint"></i> ব্লাড গ্রুপ</label>
                                <select name="blood_group" required>
                                    <option value="">-- সিলেক্ট করুন --</option>
                                    <?php foreach ($blood_groups as $bg): ?>
                                    <option value="<?= $bg ?>"><?= $bg ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-sort-numeric-up"></i> ইউনিট সংখ্যা</label>
                                <input type="number" name="units" min="1" required placeholder="ইউনিট সংখ্যা">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label><i class="fas fa-plus-minus"></i> অ্যাকশন</label>
                                <select name="action" required>
                                    <option value="add">যোগ করুন (+)</option>
                                    <option value="subtract">বাদ দিন (-)</option>
                                </select>
                            </div>
                            <div class="form-group" style="display: flex; align-items: flex-end;">
                                <button type="submit" name="update_stock" class="btn btn-update">
                                    <i class="fas fa-sync"></i> আপডেট করুন
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            <!-- Record Donation Form -->
            <div class="section-card">
                <h3><i class="fas fa-headset"></i> ব্লাড ব্যাংক যোগাযোগ সেটিংস</h3>
                <form action="blood_bank.php" method="POST">
                    <?= csrf_field() ?>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-phone-alt"></i> জরুরি হটলাইন নাম্বার (একাধিক হলে কমা ',' দিয়ে লিখুন)</label>
                            <input type="text" name="hotline" value="<?= htmlspecialchars($branch_info['hotline'] ?? '') ?>" placeholder="উদাহরণ: 017xxxxxxxx, 018xxxxxxxx" required>
                        </div>
                        <div class="form-group" style="align-self: flex-end;">
                            <button type="submit" name="update_hotline" class="btn btn-update">
                                <i class="fas fa-save"></i> হটলাইন আপডেট করুন
                            </button>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Record Donation Form -->
            <div class="section-card">
                <h3><i class="fas fa-hand-holding-heart"></i> রক্তদান রেকর্ড করুন</h3>
                <form method="POST">
                    <?= csrf_field() ?>
                    <div class="form-row">
                        <div class="form-group" style="flex: 2;">
                            <label><i class="fas fa-search"></i> দাতার নাম/ফোন দিয়ে খুঁজুন</label>
                            <input type="text" id="donor_search" placeholder="নাম বা ফোন নম্বর লিখুন...">
                            <input type="hidden" name="donor_user_id" id="donor_user_id" required>
                            <div id="donor_selected" style="margin-top: 8px; display: none;">
                                <i class="fas fa-check-circle" style="color: var(--success-green);"></i> <span id="selected_donor_name" style="font-weight: 500;"></span>
                            </div>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-tint"></i> ব্লাড গ্রুপ</label>
                            <select name="blood_group" id="donation_blood_group" required>
                                <option value="">-- সিলেক্ট করুন --</option>
                                <?php foreach ($blood_groups as $bg): ?>
                                <option value="<?= $bg ?>"><?= $bg ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-sort-numeric-up"></i> ইউনিট সংখ্যা</label>
                            <input type="number" name="units" value="1" min="1" max="3" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-calendar-alt"></i> দানের তারিখ</label>
                            <input type="date" name="donation_date" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="form-group" style="flex: 2;">
                            <label><i class="fas fa-sticky-note"></i> নোট (ঐচ্ছিক)</label>
                            <input type="text" name="notes" placeholder="কোন মন্তব্য থাকলে লিখুন...">
                        </div>
                    </div>
                    <button type="submit" name="record_donation" class="btn btn-donate">
                        <i class="fas fa-plus-circle"></i> রক্তদান রেকর্ড করুন
                    </button>
                </form>
            </div>
            
            <!-- Recent Donations -->
            <div class="section-card">
                <h3><i class="fas fa-history"></i> সাম্প্রতিক রক্তদান</h3>
                <?php if (!empty($donations)): ?>
                <div style="overflow-x: auto;">
                    <table class="donations-table">
                        <thead>
                            <tr>
                                <th><i class="fas fa-calendar"></i> তারিখ</th>
                                <th><i class="fas fa-user"></i> দাতার নাম</th>
                                <th><i class="fas fa-phone"></i> ফোন</th>
                                <th><i class="fas fa-tint"></i> ব্লাড গ্রুপ</th>
                                <th><i class="fas fa-layer-group"></i> ইউনিট</th>
                                <th><i class="fas fa-comment"></i> নোট</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($donations as $donation): ?>
                            <tr>
                                <td><?= date('d M Y', strtotime($donation['donation_date'])) ?></td>
                                <td><strong><?= htmlspecialchars($donation['donor_name']) ?></strong></td>
                                <td><?= htmlspecialchars($donation['donor_phone']) ?></td>
                                <td><span class="blood-badge"><i class="fas fa-tint"></i> <?= $donation['blood_group'] ?></span></td>
                                <td><strong><?= $donation['units'] ?></strong></td>
                                <td><?= htmlspecialchars($donation['notes'] ?: '-') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div style="text-align: center; padding: 40px; color: var(--text-muted);">
                    <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 15px; opacity: 0.5;"></i>
                    <p>কোন সাম্প্রতিক রক্তদান নেই</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>

<script>
// Donor search autocomplete
document.addEventListener('DOMContentLoaded', function() {
    const donorSearch = document.getElementById('donor_search');
    const donorUserId = document.getElementById('donor_user_id');
    const donorSelected = document.getElementById('donor_selected');
    const selectedDonorName = document.getElementById('selected_donor_name');
    const bloodGroupSelect = document.getElementById('donation_blood_group');
    
    let searchTimeout;
    let autocompleteContainer;
    
    donorSearch.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        const query = this.value.trim();
        
        if (query.length < 2) {
            hideAutocomplete();
            return;
        }
        
        searchTimeout = setTimeout(() => {
            fetch('../ajax_handler.php?action=search_donors&query=' + encodeURIComponent(query))
                .then(response => response.json())
                .then(data => {
                    showAutocomplete(data);
                })
                .catch(err => console.error('Search error:', err));
        }, 300);
    });
    
    function showAutocomplete(results) {
        hideAutocomplete();
        
        if (results.length === 0) return;
        
        autocompleteContainer = document.createElement('div');
        autocompleteContainer.className = 'autocomplete-results';
        autocompleteContainer.style.cssText = 'position: absolute; background: white; border: 1px solid #ddd; border-radius: 4px; max-height: 200px; overflow-y: auto; width: 100%; z-index: 1000; box-shadow: 0 4px 15px rgba(0,0,0,0.15);';
        
        results.forEach(user => {
            const item = document.createElement('div');
            item.style.cssText = 'padding: 10px 15px; cursor: pointer; border-bottom: 1px solid #eee;';
            item.innerHTML = `<strong>${user.full_name}</strong> <span style="color: #e74c3c;">(${user.blood_group || 'N/A'})</span><br><small style="color: #666;">${user.phone}</small>`;
            item.addEventListener('click', function() {
                donorUserId.value = user.id;
                donorSearch.value = user.full_name;
                selectedDonorName.textContent = user.full_name + ' (' + user.phone + ')';
                donorSelected.style.display = 'block';
                
                if (user.blood_group) {
                    bloodGroupSelect.value = user.blood_group;
                }
                
                hideAutocomplete();
            });
            item.addEventListener('mouseenter', function() { this.style.background = '#f0f0f0'; });
            item.addEventListener('mouseleave', function() { this.style.background = 'white'; });
            autocompleteContainer.appendChild(item);
        });
        
        donorSearch.parentElement.style.position = 'relative';
        donorSearch.parentElement.appendChild(autocompleteContainer);
    }
    
    function hideAutocomplete() {
        if (autocompleteContainer) {
            autocompleteContainer.remove();
            autocompleteContainer = null;
        }
    }
    
    document.addEventListener('click', function(e) {
        if (!donorSearch.contains(e.target) && (!autocompleteContainer || !autocompleteContainer.contains(e.target))) {
            hideAutocomplete();
        }
    });
});
</script>

<?php include_once('includes/footer.php'); ?>
