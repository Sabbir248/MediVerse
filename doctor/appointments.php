<?php 
include_once('includes/header.php');
$doctor_id = $_SESSION['doctor_id'];

// --- Fetch Hospital Branches where this doctor has a schedule ---
$branches_stmt = $conn->prepare(
    "SELECT DISTINCT hb.id, hb.branch_name, h.name as hospital_name
     FROM hospital_branches hb
     JOIN hospitals h ON h.id = hb.hospital_id
     JOIN doctor_schedules ds ON hb.id = ds.branch_id
     WHERE ds.doctor_id = ? AND hb.status = 'Active' AND h.status = 'Active'
     ORDER BY hb.branch_name"
);
$branches_stmt->bind_param("i", $doctor_id);
$branches_stmt->execute();
$branches_result = $branches_stmt->get_result();
$branches_stmt->close();

// --- Get filter values from user ---
$filter_branch_id = isset($_GET['branch_id']) ? (int)$_GET['branch_id'] : '';
$filter_date = isset($_GET['appointment_date']) ? $_GET['appointment_date'] : '';
$search_patient_id = isset($_GET['search_patient_id']) ? trim($_GET['search_patient_id']) : '';
$search_serial = isset($_GET['search_serial']) ? trim($_GET['search_serial']) : '';

// --- Build SQL Query based on filters ---
$sql_appointments = "
    SELECT 
        a.id AS appointment_id, a.appointment_date, a.serial_number, a.status, ds.start_time,
        p.id AS patient_id, p.full_name AS patient_name, p.profile_image, p.phone as patient_phone,
        hb.branch_name, h.name as hospital_name
    FROM bookings a
    JOIN users p ON a.user_id = p.id
    JOIN doctor_schedules ds ON a.doctor_schedule_id = ds.id
    JOIN hospital_branches hb ON ds.branch_id = hb.id
    JOIN hospitals h ON hb.hospital_id = h.id
    WHERE ds.doctor_id = ?
";
$params = [$doctor_id];
$types = "i";

if (!empty($filter_branch_id)) {
    $sql_appointments .= " AND hb.id = ?";
    $params[] = $filter_branch_id;
    $types .= "i";
}
if (!empty($filter_date)) {
    $sql_appointments .= " AND a.appointment_date = ?";
    $params[] = $filter_date;
    $types .= "s";
}
if (!empty($search_patient_id)) {
    $sql_appointments .= " AND p.id = ?";
    $params[] = $search_patient_id;
    $types .= "i";
}
if (!empty($search_serial)) {
    $sql_appointments .= " AND a.serial_number = ?";
    $params[] = $search_serial;
    $types .= "s";
}

$sql_appointments .= " ORDER BY a.appointment_date DESC, ds.start_time DESC";

$stmt_appointments = $conn->prepare($sql_appointments);
$stmt_appointments->bind_param($types, ...$params);
$stmt_appointments->execute();
$appointments_result = $stmt_appointments->get_result();

// Separate appointments into 'Scheduled', 'Completed', and 'Cancelled'
$scheduled_appointments = [];
$completed_appointments = [];
$cancelled_appointments = [];
while ($app = $appointments_result->fetch_assoc()) {
    if ($app['status'] === 'Scheduled') {
        $scheduled_appointments[] = $app;
    } elseif ($app['status'] === 'Completed') {
        // For completed, also check if a prescription exists
        $prescription_stmt = $conn->prepare("SELECT id FROM vw_active_prescriptions WHERE booking_id = ?");
        $prescription_stmt->bind_param("i", $app['appointment_id']);
        $prescription_stmt->execute();
        $app['has_prescription'] = $prescription_stmt->get_result()->num_rows > 0;
        $prescription_stmt->close();
        $completed_appointments[] = $app;
    } elseif ($app['status'] === 'Cancelled') {
        $cancelled_appointments[] = $app;
    }
}
?>

    <section class="appointments-page">
        
        <!-- Page Header -->
        <div class="page-header">
            <div class="header-content">
                <h1><i class="fas fa-calendar-check"></i> অ্যাপয়েন্টমেন্ট ম্যানেজমেন্ট</h1>
                <p>হাসপাতাল এবং তারিখ অনুযায়ী আপনার অ্যাপয়েন্টমেন্টের তালিকা দেখুন।</p>
            </div>
            <div class="header-stats">
                <div class="header-stat">
                    <span class="stat-number"><?= count($scheduled_appointments) ?></span>
                    <span class="stat-label">আসন্ন</span>
                </div>
                <div class="header-stat">
                    <span class="stat-number"><?= count($completed_appointments) ?></span>
                    <span class="stat-label">সম্পন্ন</span>
                </div>
                <div class="header-stat">
                    <span class="stat-number"><?= count($cancelled_appointments) ?></span>
                    <span class="stat-label">বাতিল</span>
                </div>
            </div>
        </div>
        
        <!-- Filter Section -->
        <div class="filter-card">
            <div class="filter-header">
                <h3><i class="fas fa-filter"></i> ফিল্টার অপশন</h3>
            </div>
            <form action="appointments.php" method="GET" class="filter-form">
                <div class="filter-grid">
                    <div class="filter-group">
                        <label><i class="fas fa-hospital"></i> শাখা</label>
                        <select name="branch_id">
                            <option value="">সকল শাখা</option>
                            <?php if($branches_result) { 
                                $branches_result->data_seek(0);
                                while($b = $branches_result->fetch_assoc()): ?>
                                <option value="<?= $b['id'] ?>" <?= ($filter_branch_id == $b['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($b['hospital_name']) ?> - <?= htmlspecialchars($b['branch_name']) ?>
                                </option>
                            <?php endwhile; } ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label><i class="fas fa-calendar"></i> তারিখ</label>
                        <input type="date" name="appointment_date" value="<?= htmlspecialchars($filter_date) ?>">
                    </div>
                    <div class="filter-group">
                        <label><i class="fas fa-id-card"></i> রোগীর আইডি</label>
                        <input type="text" name="search_patient_id" placeholder="রোগীর আইডি" value="<?= htmlspecialchars($search_patient_id) ?>">
                    </div>
                    <div class="filter-group">
                        <label><i class="fas fa-hashtag"></i> সিরিয়াল</label>
                        <input type="text" name="search_serial" placeholder="সিরিয়াল নম্বর" value="<?= htmlspecialchars($search_serial) ?>">
                    </div>
                    <div class="filter-actions">
                        <button type="submit" class="btn-filter">
                            <i class="fas fa-search"></i> খুঁজুন
                        </button>
                        <a href="appointments.php" class="btn-reset">
                            <i class="fas fa-redo"></i> রিসেট
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Tabs -->
        <div class="tabs-container">
            <div class="tabs">
                <button class="tab-btn active" data-tab="scheduled">
                    <i class="fas fa-clock"></i> আসন্ন অ্যাপয়েন্টমেন্ট <span class="tab-count"><?= count($scheduled_appointments) ?></span>
                </button>
                <button class="tab-btn" data-tab="completed">
                    <i class="fas fa-check-circle"></i> সম্পন্ন হওয়া <span class="tab-count"><?= count($completed_appointments) ?></span>
                </button>
                <button class="tab-btn" data-tab="cancelled">
                    <i class="fas fa-times-circle"></i> বাতিল হওয়া <span class="tab-count"><?= count($cancelled_appointments) ?></span>
                </button>
            </div>
            
            <!-- Scheduled Appointments Tab -->
            <div class="tab-content active" id="scheduled">
                <div class="appointments-grid">
                    <?php if(!empty($scheduled_appointments)): ?>
                        <?php foreach($scheduled_appointments as $app): ?>
                            <div class="appointment-card">
                                <div class="card-header">
                                    <div class="patient-info">
                                        <div class="patient-avatar">
                                            <?php if (!empty($app['profile_image']) && file_exists('../' . $app['profile_image'])): ?>
                                                <img src="../<?= htmlspecialchars($app['profile_image']) ?>" alt="Photo">
                                            <?php else: ?>
                                                <span class="initial"><?= mb_substr($app['patient_name'], 0, 1) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="patient-details">
                                            <h4><?= htmlspecialchars($app['patient_name']) ?></h4>
                                            <p><i class="fas fa-phone"></i> <?= htmlspecialchars($app['patient_phone'] ?? 'N/A') ?></p>
                                        </div>
                                    </div>
                                    <span class="status-badge status-scheduled"><?= $app['status'] ?></span>
                                </div>
                                <div class="card-body">
                                    <div class="appointment-details">
                                        <div class="detail-item">
                                            <i class="fas fa-hospital"></i>
                                            <span><?= htmlspecialchars($app['hospital_name']) ?></span>
                                        </div>
                                        <div class="detail-item">
                                            <i class="fas fa-map-marker-alt"></i>
                                            <span><?= htmlspecialchars($app['branch_name']) ?></span>
                                        </div>
                                        <div class="detail-item">
                                            <i class="fas fa-calendar-alt"></i>
                                            <span><?= date("d M, Y", strtotime($app['appointment_date'])) ?></span>
                                        </div>
                                        <div class="detail-item">
                                            <i class="fas fa-clock"></i>
                                            <span><?= date('h:i A', strtotime($app['start_time'])) ?></span>
                                        </div>
                                        <div class="detail-item serial">
                                            <i class="fas fa-hashtag"></i>
                                            <span class="serial-number">#<?= $app['serial_number'] ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer">
                                    <a href="patient_history.php?id=<?= $app['patient_id'] ?>" class="btn-card" target="_blank">
                                        <i class="fas fa-history"></i> ইতিহাস
                                    </a>
                                    <a href="update_appointment_status.php?id=<?= $app['appointment_id'] ?>&status=Completed" class="btn-card btn-complete" onclick="return confirm('সম্পন্ন হিসেবে চিহ্নিত করতে চান?')">
                                        <i class="fas fa-check"></i> সম্পন্ন
                                    </a>
                                    <a href="update_appointment_status.php?id=<?= $app['appointment_id'] ?>&status=Cancelled" class="btn-card btn-cancel" onclick="return confirm('বাতিল করতে চান?')">
                                        <i class="fas fa-times"></i> বাতিল
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-calendar-times"></i>
                            <h3>কোনো আসন্ন অ্যাপয়েন্টমেন্ট নেই</h3>
                            <p>ফিল্টার অনুযায়ী কোনো আসন্ন অ্যাপয়েন্টমেন্ট পাওয়া যায়নি।</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Completed Appointments Tab -->
            <div class="tab-content" id="completed">
                <div class="appointments-grid">
                    <?php if(!empty($completed_appointments)): ?>
                        <?php foreach($completed_appointments as $app): ?>
                            <div class="appointment-card completed-card">
                                <div class="card-header">
                                    <div class="patient-info">
                                        <div class="patient-avatar">
                                            <?php if (!empty($app['profile_image']) && file_exists('../' . $app['profile_image'])): ?>
                                                <img src="../<?= htmlspecialchars($app['profile_image']) ?>" alt="Photo">
                                            <?php else: ?>
                                                <span class="initial"><?= mb_substr($app['patient_name'], 0, 1) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="patient-details">
                                            <h4><?= htmlspecialchars($app['patient_name']) ?></h4>
                                            <p><i class="fas fa-phone"></i> <?= htmlspecialchars($app['patient_phone'] ?? 'N/A') ?></p>
                                        </div>
                                    </div>
                                    <span class="status-badge status-completed"><?= $app['status'] ?></span>
                                </div>
                                <div class="card-body">
                                    <div class="appointment-details">
                                        <div class="detail-item">
                                            <i class="fas fa-hospital"></i>
                                            <span><?= htmlspecialchars($app['hospital_name']) ?></span>
                                        </div>
                                        <div class="detail-item">
                                            <i class="fas fa-map-marker-alt"></i>
                                            <span><?= htmlspecialchars($app['branch_name']) ?></span>
                                        </div>
                                        <div class="detail-item">
                                            <i class="fas fa-calendar-alt"></i>
                                            <span><?= date("d M, Y", strtotime($app['appointment_date'])) ?></span>
                                        </div>
                                        <div class="detail-item">
                                            <i class="fas fa-hashtag"></i>
                                            <span>#<?= $app['serial_number'] ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer">
                                    <a href="patient_history.php?id=<?= $app['patient_id'] ?>" class="btn-card" target="_blank">
                                        <i class="fas fa-history"></i> ইতিহাস
                                    </a>
                                    <?php if ($app['has_prescription']): ?>
                                        <?php 
                                        $stmt_prescription_id = $conn->prepare("SELECT id FROM vw_active_prescriptions WHERE booking_id = ?");
                                        $stmt_prescription_id->bind_param("i", $app['appointment_id']);
                                        $stmt_prescription_id->execute();
                                        $prescription_id = $stmt_prescription_id->get_result()->fetch_assoc()['id'];
                                        $stmt_prescription_id->close();
                                        ?>
                                        <a href="../view_prescription.php?id=<?= $prescription_id ?>" target="_blank" class="btn-card btn-view">
                                            <i class="fas fa-file-medical"></i> প্রেসক্রিপশন দেখুন
                                        </a>
                                    <?php else: ?>
                                        <a href="create_prescription.php?appointment_id=<?= $app['appointment_id'] ?>" class="btn-card btn-prescribe">
                                            <i class="fas fa-file-medical-alt"></i> প্রেসক্রিপশন তৈরি করুন
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-check-circle"></i>
                            <h3>কোনো সম্পন্ন অ্যাপয়েন্টমেন্ট নেই</h3>
                            <p>ফিল্টার অনুযায়ী কোনো সম্পন্ন হওয়া অ্যাপয়েন্টমেন্ট পাওয়া যায়নি।</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Cancelled Appointments Tab -->
            <div class="tab-content" id="cancelled">
                <div class="appointments-grid">
                    <?php if(!empty($cancelled_appointments)): ?>
                        <?php foreach($cancelled_appointments as $app): ?>
                            <div class="appointment-card cancelled-card">
                                <div class="card-header">
                                    <div class="patient-info">
                                        <div class="patient-avatar">
                                            <?php if (!empty($app['profile_image']) && file_exists('../' . $app['profile_image'])): ?>
                                                <img src="../<?= htmlspecialchars($app['profile_image']) ?>" alt="Photo">
                                            <?php else: ?>
                                                <span class="initial"><?= mb_substr($app['patient_name'], 0, 1) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="patient-details">
                                            <h4><?= htmlspecialchars($app['patient_name']) ?></h4>
                                            <p><i class="fas fa-phone"></i> <?= htmlspecialchars($app['patient_phone'] ?? 'N/A') ?></p>
                                        </div>
                                    </div>
                                    <span class="status-badge status-cancelled"><?= $app['status'] ?></span>
                                </div>
                                <div class="card-body">
                                    <div class="appointment-details">
                                        <div class="detail-item">
                                            <i class="fas fa-hospital"></i>
                                            <span><?= htmlspecialchars($app['hospital_name']) ?></span>
                                        </div>
                                        <div class="detail-item">
                                            <i class="fas fa-map-marker-alt"></i>
                                            <span><?= htmlspecialchars($app['branch_name']) ?></span>
                                        </div>
                                        <div class="detail-item">
                                            <i class="fas fa-calendar-alt"></i>
                                            <span><?= date("d M, Y", strtotime($app['appointment_date'])) ?></span>
                                        </div>
                                        <div class="detail-item">
                                            <i class="fas fa-hashtag"></i>
                                            <span>#<?= $app['serial_number'] ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer">
                                    <a href="patient_history.php?id=<?= $app['patient_id'] ?>" class="btn-card" target="_blank">
                                        <i class="fas fa-history"></i> ইতিহাস
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-check-circle"></i>
                            <h3>কোনো বাতিল অ্যাপয়েন্টমেন্ট নেই</h3>
                            <p>ফিল্টার অনুযায়ী কোনো বাতিল হওয়া অ্যাপয়েন্টমেন্ট পাওয়া যায়নি।</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</div>

<style>
    /* Appointments Page Styles */
    .appointments-page {
        padding: 0;
    }
    
    /* Page Header */
    .page-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 16px;
        padding: 30px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        color: white;
        box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
    }
    
    .header-content h1 {
        font-size: 28px;
        margin: 0 0 10px 0;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    
    .header-content p {
        margin: 0;
        opacity: 0.9;
    }
    
    .header-stats {
        display: flex;
        gap: 30px;
    }
    
    .header-stat {
        text-align: center;
        background: rgba(255, 255, 255, 0.2);
        padding: 15px 25px;
        border-radius: 12px;
        backdrop-filter: blur(10px);
    }
    
    .stat-number {
        display: block;
        font-size: 32px;
        font-weight: 700;
    }
    
    .stat-label {
        font-size: 14px;
        opacity: 0.9;
    }
    
    /* Filter Card */
    .filter-card {
        background: white;
        border-radius: 16px;
        margin-bottom: 30px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        overflow: hidden;
    }
    
    .filter-header {
        padding: 20px 25px;
        background: #f8f9fa;
        border-bottom: 1px solid #eee;
    }
    
    .filter-header h3 {
        margin: 0;
        font-size: 18px;
        color: #2c3e50;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .filter-header h3 i {
        color: #667eea;
    }
    
    .filter-form {
        padding: 25px;
    }
    
    .filter-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        align-items: end;
    }
    
    .filter-group {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    
    .filter-group label {
        font-size: 14px;
        color: #7f8c8d;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .filter-group label i {
        color: #667eea;
    }
    
    .filter-group select,
    .filter-group input {
        padding: 12px 15px;
        border: 2px solid #e0e0e0;
        border-radius: 10px;
        font-size: 14px;
        transition: all 0.3s ease;
    }
    
    .filter-group select:focus,
    .filter-group input:focus {
        border-color: #667eea;
        outline: none;
    }
    
    .filter-actions {
        display: flex;
        gap: 10px;
    }
    
    .btn-filter {
        padding: 12px 25px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border: none;
        border-radius: 10px;
        font-size: 14px;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .btn-filter:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
    }
    
    .btn-reset {
        padding: 12px 25px;
        background: #f8f9fa;
        color: #7f8c8d;
        text-decoration: none;
        border-radius: 10px;
        font-size: 14px;
        font-weight: 500;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .btn-reset:hover {
        background: #e0e0e0;
    }
    
    /* Tabs */
    .tabs-container {
        background: white;
        border-radius: 16px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        overflow: hidden;
    }
    
    .tabs {
        display: flex;
        background: #f8f9fa;
        border-bottom: 1px solid #eee;
    }
    
    .tab-btn {
        flex: 1;
        padding: 18px 20px;
        background: none;
        border: none;
        font-size: 15px;
        font-weight: 500;
        color: #7f8c8d;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        border-bottom: 3px solid transparent;
    }
    
    .tab-btn:hover {
        color: #667eea;
        background: rgba(102, 126, 234, 0.05);
    }
    
    .tab-btn.active {
        color: #667eea;
        background: white;
        border-bottom-color: #667eea;
    }
    
    .tab-count {
        background: #667eea;
        color: white;
        padding: 2px 10px;
        border-radius: 20px;
        font-size: 12px;
    }
    
    .tab-btn.active .tab-count {
        background: #764ba2;
    }
    
    .tab-content {
        display: none;
        padding: 30px;
    }
    
    .tab-content.active {
        display: block;
    }
    
    /* Appointments Grid */
    .appointments-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
        gap: 25px;
    }
    
    /* Appointment Card */
    .appointment-card {
        background: #f8f9fa;
        border-radius: 16px;
        overflow: hidden;
        transition: all 0.3s ease;
        border: 2px solid transparent;
    }
    
    .appointment-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    }
    
    .completed-card {
        border-color: #27ae60;
    }
    
    .cancelled-card {
        border-color: #e74c3c;
    }
    
    .appointment-card .card-header {
        padding: 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 1px solid #eee;
        background: white;
    }
    
    .patient-info {
        display: flex;
        align-items: center;
        gap: 15px;
    }
    
    .patient-avatar {
        width: 50px;
        height: 50px;
        border-radius: 12px;
        overflow: hidden;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .patient-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .patient-avatar .initial {
        color: white;
        font-size: 20px;
        font-weight: 600;
    }
    
    .patient-details h4 {
        margin: 0;
        color: #2c3e50;
        font-size: 16px;
    }
    
    .patient-details p {
        margin: 5px 0 0 0;
        font-size: 13px;
        color: #7f8c8d;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    .patient-details p i {
        color: #667eea;
        font-size: 12px;
    }
    
    .status-badge {
        padding: 6px 14px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }
    
    .status-scheduled {
        background: #e3f2fd;
        color: #1976d2;
    }
    
    .status-completed {
        background: #e8f5e9;
        color: #388e3c;
    }
    
    .status-cancelled {
        background: #ffebee;
        color: #c62828;
    }
    
    .appointment-card .card-body {
        padding: 20px;
    }
    
    .appointment-details {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
    }
    
    .detail-item {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 14px;
        color: #7f8c8d;
    }
    
    .detail-item i {
        width: 20px;
        color: #667eea;
        text-align: center;
    }
    
    .detail-item.serial {
        grid-column: span 2;
    }
    
    .serial-number {
        font-weight: 600;
        color: #667eea !important;
        font-size: 18px !important;
    }
    
    .appointment-card .card-footer {
        padding: 15px 20px;
        background: white;
        border-top: 1px solid #eee;
        display: flex;
        gap: 10px;
    }
    
    .btn-card {
        flex: 1;
        padding: 10px 15px;
        background: #f8f9fa;
        color: #2c3e50;
        text-decoration: none;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 500;
        text-align: center;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }
    
    .btn-card:hover {
        background: #e0e0e0;
    }
    
    .btn-card.btn-complete {
        background: #e8f5e9;
        color: #388e3c;
    }
    
    .btn-card.btn-complete:hover {
        background: #388e3c;
        color: white;
    }
    
    .btn-card.btn-cancel {
        background: #ffebee;
        color: #c62828;
    }
    
    .btn-card.btn-cancel:hover {
        background: #c62828;
        color: white;
    }
    
    .btn-card.btn-view {
        background: #e3f2fd;
        color: #1976d2;
    }
    
    .btn-card.btn-view:hover {
        background: #1976d2;
        color: white;
    }
    
    .btn-card.btn-prescribe {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
    }
    
    .btn-card.btn-prescribe:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
    }
    
    /* Empty State */
    .empty-state {
        grid-column: 1 / -1;
        text-align: center;
        padding: 60px 20px;
        color: #7f8c8d;
    }
    
    .empty-state i {
        font-size: 64px;
        color: #ddd;
        margin-bottom: 20px;
    }
    
    .empty-state h3 {
        margin: 0 0 10px 0;
        color: #2c3e50;
    }
    
    .empty-state p {
        margin: 0;
    }
    
    /* Responsive */
    @media (max-width: 992px) {
        .page-header {
            flex-direction: column;
            gap: 20px;
            text-align: center;
        }
        
        .header-stats {
            width: 100%;
            justify-content: center;
        }
        
        .header-stat {
            padding: 12px 20px;
        }
        
        .stat-number {
            font-size: 24px;
        }
    }
    
    @media (max-width: 768px) {
        .tabs {
            flex-direction: column;
        }
        
        .tab-btn {
            border-bottom: none;
            border-left: 3px solid transparent;
            width: 100%;
            justify-content: space-between;
        }
        
        .tab-btn.active {
            border-bottom: none;
            border-left-color: #667eea;
        }
        
        .appointments-grid {
            grid-template-columns: 1fr;
        }
        
        .filter-actions {
            flex-direction: column;
        }
        
        .btn-filter,
        .btn-reset {
            width: 100%;
            justify-content: center;
        }

        .appointment-card .card-footer {
            flex-direction: column;
        }

        .btn-card {
            width: 100%;
        }

        .header-stats {
            flex-direction: column;
            gap: 10px;
        }

        .header-stat {
            width: 100%;
        }
    }

    @media (max-width: 480px) {
        .appointment-details {
            grid-template-columns: 1fr;
        }

        .detail-item.serial {
            grid-column: 1;
        }
        
        .page-header {
            padding: 20px;
        }
        
        .header-content h1 {
            font-size: 20px;
        }
    }
</style>

<script>
    // Tab switching functionality
    document.addEventListener('DOMContentLoaded', function() {
        const tabBtns = document.querySelectorAll('.tab-btn');
        const tabContents = document.querySelectorAll('.tab-content');
        
        tabBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const tabId = this.dataset.tab;
                
                // Remove active class from all buttons and contents
                tabBtns.forEach(b => b.classList.remove('active'));
                tabContents.forEach(c => c.classList.remove('active'));
                
                // Add active class to clicked button and corresponding content
                this.classList.add('active');
                document.getElementById(tabId).classList.add('active');
            });
        });
    });
</script>

<?php include_once('includes/footer.php'); ?>
