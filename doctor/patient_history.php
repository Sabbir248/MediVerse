<?php
include_once('includes/header.php');

// Check if patient ID is provided and valid
$patient_id = null;
$patient_name = null;
$patient_phone = null;
$patient_email = null;
$error_message = null;

if (isset($_GET['id']) && !empty($_GET['id'])) {
    if (!is_numeric($_GET['id'])) {
        $error_message = "Invalid Patient ID format.";
    } else {
        $patient_id = (int)$_GET['id'];
        
        // --- Fetch Patient's Details ---
        $patient_stmt = $conn->prepare("SELECT id, full_name, phone, email, profile_image FROM users WHERE id = ?");
        $patient_stmt->bind_param("i", $patient_id);
        $patient_stmt->execute();
        $patient_result = $patient_stmt->get_result();
        if ($patient_result->num_rows === 0) {
            $error_message = "রোগী পাওয়া যায়নি। অনুগ্রহ করে রোগীর আইডি যাচাই করুন।";
        } else {
            $patient_row = $patient_result->fetch_assoc();
            $patient_name = $patient_row['full_name'];
            $patient_phone = $patient_row['phone'];
            $patient_email = $patient_row['email'];
            $patient_profile_image = $patient_row['profile_image'];
        }
        $patient_stmt->close();
    }
} else {
    // First page load - don't show error, just show search form
    $error_message = null;
}

// Handle patient search form submission
$search_patient_id = isset($_POST['search_patient_id']) ? trim($_POST['search_patient_id']) : (isset($_GET['search_patient_id']) ? trim($_GET['search_patient_id']) : '');

// If search was submitted, redirect to the patient history page
if (isset($_POST['search_patient_id']) && !empty($search_patient_id) && is_numeric($search_patient_id)) {
    header("Location: patient_history.php?id=" . (int)$search_patient_id);
    exit();
}

// If there's an error or no patient ID, show search form
if ($error_message || $patient_id === null) {
    
    // Only show error message if there's an actual error
    $show_error = !empty($error_message);
    $recent_patients = [];
    $doctor_id = $_SESSION['doctor_id'];
    $recent_stmt = $conn->prepare("
        SELECT DISTINCT u.id, u.full_name, u.phone, MAX(b.appointment_date) as last_visit
        FROM bookings b
        JOIN doctor_schedules ds ON b.doctor_schedule_id = ds.id
        JOIN users u ON b.user_id = u.id
        WHERE ds.doctor_id = ?
        GROUP BY u.id
        ORDER BY last_visit DESC
        LIMIT 20
    ");
    $recent_stmt->bind_param("i", $doctor_id);
    $recent_stmt->execute();
    $recent_patients = $recent_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $recent_stmt->close();
?>

    <section class="patient-history-page">
        
        <!-- Page Header -->
        <div class="page-header">
            <div class="header-content">
                <h1><i class="fas fa-history"></i> রোগীর মেডিকেল হিস্ট্রি</h1>
                <p>রোগীর আইডি দিয়ে তাদের সম্পূর্ণ মেডিকেল ইতিহাস দেখুন।</p>
            </div>
        </div>

        <!-- Search Section -->
        <div class="search-card">
            <div class="search-header">
                <h3><i class="fas fa-search"></i> রোগী খুঁজুন</h3>
            </div>
            <form action="patient_history.php" method="GET" class="search-form">
                <div class="search-input-group">
                    <i class="fas fa-id-card"></i>
                    <input type="text" name="id" placeholder="রোগীর আইডি লিখুন" value="<?= htmlspecialchars($search_patient_id) ?>" required>
                </div>
                <button type="submit" class="btn-search">
                    <i class="fas fa-search"></i> খুঁজুন
                </button>
            </form>
            <?php if($error_message): ?>
                <div class="error-alert">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= htmlspecialchars($error_message) ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Recent Patients -->
        <div class="recent-patients-card">
            <div class="card-header">
                <h3><i class="fas fa-users"></i> আপনার সাম্প্রতিক রোগী (<?= count($recent_patients) ?>)</h3>
            </div>
            <div class="card-body">
                <?php if (empty($recent_patients)): ?>
                    <div class="empty-state">
                        <i class="fas fa-user-injured"></i>
                        <p>কোনো রোগী পাওয়া যায়নি।</p>
                    </div>
                <?php else: ?>
                    <div class="patients-grid">
                        <?php foreach ($recent_patients as $patient): ?>
                            <div class="patient-item">
                                <div class="patient-avatar">
                                    <span class="initial"><?= mb_substr($patient['full_name'], 0, 1) ?></span>
                                </div>
                                <div class="patient-info">
                                    <h4><?= htmlspecialchars($patient['full_name']) ?></h4>
                                    <p><i class="fas fa-phone"></i> <?= htmlspecialchars($patient['phone'] ?? 'N/A') ?></p>
                                    <span class="last-visit"><i class="fas fa-calendar-check"></i> শেষ ভিজিট: <?= date('d M, Y', strtotime($patient['last_visit'])) ?></span>
                                </div>
                                <a href="patient_history.php?id=<?= $patient['id'] ?>" class="btn-view-history">
                                    <i class="fas fa-eye"></i> হিস্ট্রি দেখুন
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

<style>
    .patient-history-page {
        padding: 0;
    }
    
    .page-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 16px;
        padding: 30px;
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
    
    .search-card {
        background: white;
        border-radius: 16px;
        margin-bottom: 30px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        overflow: hidden;
    }
    
    .search-header {
        padding: 20px 25px;
        background: #f8f9fa;
        border-bottom: 1px solid #eee;
    }
    
    .search-header h3 {
        margin: 0;
        font-size: 18px;
        color: #2c3e50;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .search-header h3 i {
        color: #667eea;
    }
    
    .search-form {
        padding: 25px;
        display: flex;
        gap: 15px;
        align-items: center;
    }
    
    .search-input-group {
        flex: 1;
        position: relative;
        display: flex;
        align-items: center;
    }
    
    .search-input-group i {
        position: absolute;
        left: 20px;
        color: #7f8c8d;
        font-size: 16px;
    }
    
    .search-input-group input {
        width: 100%;
        padding: 15px 15px 15px 50px;
        border: 2px solid #e0e0e0;
        border-radius: 12px;
        font-size: 16px;
        transition: all 0.3s ease;
    }
    
    .search-input-group input:focus {
        border-color: #667eea;
        outline: none;
    }
    
    .btn-search {
        padding: 15px 30px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border: none;
        border-radius: 12px;
        font-size: 16px;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .btn-search:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
    }
    
    .error-alert {
        margin: 0 25px 25px;
        padding: 15px 20px;
        background: #ffebee;
        color: #c62828;
        border-radius: 10px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .recent-patients-card {
        background: white;
        border-radius: 16px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        overflow: hidden;
    }
    
    .recent-patients-card .card-header {
        padding: 20px 25px;
        background: #f8f9fa;
        border-bottom: 1px solid #eee;
    }
    
    .recent-patients-card .card-header h3 {
        margin: 0;
        font-size: 18px;
        color: #2c3e50;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .recent-patients-card .card-header h3 i {
        color: #667eea;
    }
    
    .recent-patients-card .card-body {
        padding: 20px;
    }
    
    .patients-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 20px;
    }
    
    .patient-item {
        background: #f8f9fa;
        border-radius: 12px;
        padding: 20px;
        display: flex;
        align-items: center;
        gap: 15px;
        transition: all 0.3s ease;
    }
    
    .patient-item:hover {
        background: #f0f2f5;
        transform: translateY(-3px);
    }
    
    .patient-avatar {
        width: 50px;
        height: 50px;
        border-radius: 12px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    
    .patient-avatar .initial {
        color: white;
        font-size: 20px;
        font-weight: 600;
    }
    
    .patient-info {
        flex: 1;
        min-width: 0;
    }
    
    .patient-info h4 {
        margin: 0;
        color: #2c3e50;
        font-size: 16px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    
    .patient-info p {
        margin: 5px 0 0 0;
        font-size: 13px;
        color: #7f8c8d;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    .patient-info p i {
        color: #667eea;
        font-size: 12px;
    }
    
    .last-visit {
        font-size: 12px;
        color: #27ae60;
        display: flex;
        align-items: center;
        gap: 5px;
        margin-top: 5px;
    }
    
    .btn-view-history {
        padding: 10px 15px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        text-decoration: none;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 500;
        white-space: nowrap;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    
    .btn-view-history:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
    }
    
    .empty-state {
        text-align: center;
        padding: 40px;
        color: #7f8c8d;
    }
    
    .empty-state i {
        font-size: 48px;
        color: #ddd;
        margin-bottom: 15px;
    }
    
    @media (max-width: 768px) {
        .page-header {
            padding: 20px;
            text-align: center;
        }

        .patient-profile {
            flex-direction: column;
            gap: 15px;
        }

        .profile-meta {
            justify-content: center;
            gap: 10px;
        }

        .profile-meta span {
            width: 100%;
            justify-content: center;
        }

        .header-actions {
            width: 100%;
        }

        .btn-back {
            width: 100%;
            justify-content: center;
        }

        .search-form {
            flex-direction: column;
        }
        
        .search-input-group {
            width: 100%;
        }
        
        .btn-search {
            width: 100%;
            justify-content: center;
        }
        
        .patients-grid {
            grid-template-columns: 1fr;
        }
        
        .patient-item {
            flex-direction: column;
            text-align: center;
            gap: 15px;
        }
        
        .btn-view-history {
            width: 100%;
            justify-content: center;
        }
    }
</style>

<?php 
include_once('includes/footer.php'); 
exit();
} // End of error/no-patient check

// --- Fetch ALL Appointments and check for associated Prescriptions ---
$sql_appointments = "
    SELECT
        a.id as booking_id,
        a.appointment_date,
        a.serial_number,
        p.id AS prescription_id,
        COALESCE(u.full_name, 'Unknown Doctor') AS doctor_name,
        COALESCE(s.name_bn, 'N/A') AS specialization,
        h.name as hospital_name,
        ds.start_time
    FROM
        bookings a
    LEFT JOIN
        prescriptions p ON a.id = p.booking_id
    LEFT JOIN
        doctor_schedules ds ON a.doctor_schedule_id = ds.id
    LEFT JOIN
        doctors d ON ds.doctor_id = d.id
    LEFT JOIN
        users u ON d.user_id = u.id
    LEFT JOIN
        specializations s ON d.specialization_id = s.id
    LEFT JOIN
        hospital_branches hb ON ds.branch_id = hb.id
    LEFT JOIN
        hospitals h ON hb.hospital_id = h.id
    WHERE
        a.booking_type = 'doctor' AND a.user_id = ?
    ORDER BY
        a.appointment_date DESC
";
$stmt_app = $conn->prepare($sql_appointments);
$stmt_app->bind_param("i", $patient_id);
$stmt_app->execute();
$appointments_with_prescriptions = $stmt_app->get_result();


// --- Fetch medical records for this patient ---
$records_stmt = $conn->prepare("SELECT record_type, title, file_path, record_date FROM medical_records WHERE user_id = ? AND deleted_at IS NULL ORDER BY record_date DESC");
$records_stmt->bind_param("i", $patient_id);
$records_stmt->execute();
$records = $records_stmt->get_result();
$records_stmt->close();
// --- Fetch Total Stats ---
$total_appointments = 0;
$total_prescriptions = 0;
$total_records = 0;

$count_stmt = $conn->prepare("SELECT COUNT(*) as count FROM bookings WHERE booking_type = 'doctor' AND user_id = ?");
$count_stmt->bind_param("i", $patient_id);
$count_stmt->execute();
$total_appointments = $count_stmt->get_result()->fetch_assoc()['count'];
$count_stmt->close();

$pres_count_stmt = $conn->prepare("SELECT COUNT(*) as count FROM prescriptions p JOIN bookings a ON p.booking_id = a.id WHERE a.user_id = ?");
$pres_count_stmt->bind_param("i", $patient_id);
$pres_count_stmt->execute();
$total_prescriptions = $pres_count_stmt->get_result()->fetch_assoc()['count'];
$pres_count_stmt->close();
?>

    <section class="patient-history-page">
        
        <!-- Page Header with Patient Info -->
        <div class="page-header patient-header">
            <div class="patient-profile">
                <div class="profile-avatar">
                    <?php if (!empty($patient_profile_image) && file_exists('../' . $patient_profile_image)): ?>
                        <img src="../<?= htmlspecialchars($patient_profile_image) ?>" alt="Profile" class="profile-img">
                    <?php else: ?>
                        <span class="initial"><?= mb_substr($patient_name, 0, 1) ?></span>
                    <?php endif; ?>
                </div>
                <div class="profile-info">
                    <h1><i class="fas fa-user-injured"></i> <?= htmlspecialchars($patient_name) ?></h1>
                    <p>মেডিকেল হিস্ট্রি</p>
                    <div class="profile-meta">
                        <span><i class="fas fa-id-card"></i> #<?= $patient_id ?></span>
                        <?php if($patient_phone): ?>
                            <span><i class="fas fa-phone"></i> <?= htmlspecialchars($patient_phone) ?></span>
                        <?php endif; ?>
                        <?php if($patient_email): ?>
                            <span><i class="fas fa-envelope"></i> <?= htmlspecialchars($patient_email) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="header-actions">
                <a href="patient_history.php" class="btn-back">
                    <i class="fas fa-arrow-left"></i> অন্য রোগী খুঁজুন
                </a>
            </div>
        </div>

        <!-- Stats -->
        <div class="stats-row">
            <div class="stat-box">
                <div class="stat-icon appointments">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stat-details">
                    <span class="stat-number"><?= $total_appointments ?></span>
                    <span class="stat-label">মোট অ্যাপয়েন্টমেন্ট</span>
                </div>
            </div>
            <div class="stat-box">
                <div class="stat-icon prescriptions">
                    <i class="fas fa-file-medical-alt"></i>
                </div>
                <div class="stat-details">
                    <span class="stat-number"><?= $total_prescriptions ?></span>
                    <span class="stat-label">প্রেসক্রিপশন</span>
                </div>
            </div>
            <div class="stat-box">
                <div class="stat-icon records">
                    <i class="fas fa-file-medical"></i>
                </div>
                <div class="stat-details">
                    <span class="stat-number"><?= $records->num_rows ?></span>
                    <span class="stat-label">মেডিকেল রেকর্ড</span>
                </div>
            </div>
        </div>

        <!-- Appointments & Prescriptions -->
        <div class="content-card">
            <div class="card-header">
                <h3><i class="fas fa-history"></i> অ্যাপয়েন্টমেন্টের ইতিহাস এবং প্রেসক্রিপশন</h3>
            </div>
            <div class="card-body">
                <?php if($appointments_with_prescriptions && $appointments_with_prescriptions->num_rows > 0): ?>
                    <div class="timeline">
                        <?php while($item = $appointments_with_prescriptions->fetch_assoc()): ?>
                            <div class="timeline-item">
                                <div class="timeline-content">
                                    <div class="timeline-date-inline">
                                        <span class="day"><?= date('d', strtotime($item['appointment_date'])) ?></span>
                                        <span class="month"><?= date('M', strtotime($item['appointment_date'])) ?></span>
                                        <span class="year"><?= date('Y', strtotime($item['appointment_date'])) ?></span>
                                    </div>
                                    <div class="timeline-header">
                                        <div class="doctor-info">
                                            <h4><?= htmlspecialchars($item['doctor_name']) ?></h4>
                                            <span class="specialization"><?= htmlspecialchars($item['specialization']) ?></span>
                                        </div>
                                        <div class="appointment-meta">
                                            <span class="hospital"><i class="fas fa-hospital"></i> <?= htmlspecialchars($item['hospital_name']) ?></span>
                                            <span class="serial">#<?= $item['serial_number'] ?></span>
                                        </div>
                                    </div>
                                    <div class="timeline-footer">
                                        <?php if (!empty($item['prescription_id'])): ?>
                                            <a href="view_prescription.php?id=<?= $item['prescription_id'] ?>" target="_blank" class="btn-prescription">
                                                <i class="fas fa-file-medical-alt"></i> প্রেসক্রিপশন দেখুন
                                            </a>
                                        <?php else: ?>
                                            <span class="no-prescription">
                                                <i class="fas fa-times-circle"></i> প্রেসক্রিপশন নেই
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-calendar-times"></i>
                        <h3>কোনো অ্যাপয়েন্টমেন্ট নেই</h3>
                        <p>এই রোগীর কোনো অ্যাপয়েন্টমেন্টের ইতিহাস পাওয়া যায়নি।</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Medical Records -->
        <div class="content-card">
            <div class="card-header">
                <h3><i class="fas fa-folder-medical"></i> রোগীর আপলোডকৃত রেকর্ডস</h3>
            </div>
            <div class="card-body">
                <?php if($records && $records->num_rows > 0): ?>
                    <div class="records-grid">
                        <?php while($rec = $records->fetch_assoc()): ?>
                            <div class="record-item">
                                <div class="record-icon">
                                    <i class="fas fa-file-alt"></i>
                                </div>
                                <div class="record-info">
                                    <h4><?= htmlspecialchars($rec['record_type']) ?></h4>
                                    <p><i class="fas fa-calendar"></i> <?= date('d M, Y', strtotime($rec['record_date'])) ?></p>
                                </div>
                                <a href="../<?= htmlspecialchars($rec['file_path']) ?>" target="_blank" class="btn-record">
                                    <i class="fas fa-download"></i> ডাউনলোড/দেখুন
                                </a>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-folder-open"></i>
                        <h3>কোনো রেকর্ড নেই</h3>
                        <p>রোগী কোনো রেকর্ড আপলোড করেননি।</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

<style>
    .admin-content.patient-history-page {
        padding: 20px 30px 20px 30px !important;
    }
    
    .page-header.patient-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #667eea 100%);
        background-size: 200% 200%;
        border-radius: 20px;
        padding: 40px;
        margin-bottom: 30px;
        color: white;
        box-shadow: 0 15px 40px rgba(102, 126, 234, 0.3);
        animation: gradientShift 5s ease infinite;
    }
    
    @keyframes gradientShift {
        0%, 100% { background-position: 0% 50%; }
        50% { background-position: 100% 50%; }
    }
    
    .patient-profile {
        display: flex;
        align-items: center;
        gap: 20px;
    }
    
    .profile-avatar {
        width: 80px;
        height: 80px;
        border-radius: 20px;
        background: rgba(255, 255, 255, 0.2);
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }
    
    .profile-avatar .profile-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .profile-avatar .initial {
        color: white;
        font-size: 32px;
        font-weight: 700;
    }
    
    .profile-info h1 {
        font-size: 28px;
        margin: 0 0 5px 0;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .profile-info > p {
        margin: 0 0 10px 0;
        opacity: 0.9;
    }
    
    .profile-meta {
        display: flex;
        gap: 30px;
        flex-wrap: wrap;
    }
    
    .profile-meta span {
        font-size: 14px;
        display: flex;
        align-items: center;
        gap: 10px;
        background: rgba(255, 255, 255, 0.15);
        padding: 10px 20px;
        border-radius: 25px;
    }
    
    .header-actions {
        margin-top: 20px;
    }
    
    .btn-back {
        padding: 12px 25px;
        background: rgba(255, 255, 255, 0.2);
        color: white;
        text-decoration: none;
        border-radius: 10px;
        font-weight: 500;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        border: 1px solid rgba(255, 255, 255, 0.2);
    }
    
    .btn-back:hover {
        background: rgba(255, 255, 255, 0.3);
    }
    
    .stats-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    
    .stat-box {
        background: white;
        border-radius: 16px;
        padding: 25px;
        display: flex;
        align-items: center;
        gap: 20px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
    }
    
    .stat-icon {
        width: 60px;
        height: 60px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
    }
    
    .stat-icon.appointments {
        background: #e3f2fd;
        color: #1976d2;
    }
    
    .stat-icon.prescriptions {
        background: #e8f5e9;
        color: #388e3c;
    }
    
    .stat-icon.records {
        background: #fff3e0;
        color: #f57c00;
    }
    
    .stat-details {
        display: flex;
        flex-direction: column;
    }
    
    .stat-number {
        font-size: 32px;
        font-weight: 700;
        color: #2c3e50;
    }
    
    .stat-label {
        font-size: 14px;
        color: #7f8c8d;
    }
    
    .content-card {
        background: white;
        border-radius: 16px;
        margin-bottom: 30px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        overflow: hidden;
    }
    
    .content-card .card-header {
        padding: 20px 25px;
        background: #f8f9fa;
        border-bottom: 1px solid #eee;
    }
    
    .content-card .card-header h3 {
        margin: 0;
        font-size: 18px;
        color: #2c3e50;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .content-card .card-header h3 i {
        color: #27ae60;
    }
    
    .content-card .card-body {
        padding: 25px;
    }
    
    /* Timeline */
    .timeline {
        position: relative;
        padding-left: 30px;
    }
    
    .timeline::before {
        content: '';
        position: absolute;
        left: 8px;
        top: 0;
        bottom: 0;
        width: 3px;
        background: linear-gradient(180deg, #667eea, #764ba2);
    }
    
    .timeline-item {
        position: relative;
        padding-bottom: 25px;
        padding-left: 25px;
    }
    
    .timeline-item:last-child {
        padding-bottom: 0;
    }
    
    .timeline-item::before {
        content: '';
        position: absolute;
        left: -21px;
        top: 5px;
        width: 14px;
        height: 14px;
        border-radius: 50%;
        background: white;
        border: 4px solid #667eea;
        z-index: 1;
    }
    
    .timeline-date-inline {
        display: inline-flex;
        align-items: baseline;
        gap: 8px;
        background: linear-gradient(135deg, #667eea, #764ba2);
        padding: 10px 18px;
        border-radius: 10px;
        color: white;
        margin-bottom: 15px;
        box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
    }
    
    .timeline-date-inline .day {
        font-size: 22px;
        font-weight: 700;
        line-height: 1;
    }
    
    .timeline-date-inline .month {
        font-size: 14px;
        text-transform: uppercase;
        opacity: 0.9;
    }
    
    .timeline-date-inline .year {
        font-size: 12px;
        opacity: 0.8;
    }
    
    .timeline-content {
        background: #f8f9fa;
        border-radius: 12px;
        padding: 20px;
        margin-left: 20px;
    }
    
    .timeline-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 15px;
        flex-wrap: wrap;
        gap: 10px;
    }
    
    .doctor-info h4 {
        margin: 0;
        color: #2c3e50;
        font-size: 16px;
    }
    
    .specialization {
        font-size: 13px;
        color: #7f8c8d;
    }
    
    .appointment-meta {
        display: flex;
        align-items: center;
        gap: 15px;
    }
    
    .hospital {
        font-size: 13px;
        color: #7f8c8d;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    .hospital i {
        color: #27ae60;
    }
    
    .serial {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
        padding: 8px 16px;
        border-radius: 25px;
        font-size: 13px;
        font-weight: 600;
        box-shadow: 0 3px 10px rgba(102, 126, 234, 0.3);
    }
    
    .timeline-footer {
        border-top: 1px solid #e0e0e0;
        padding-top: 15px;
    }
    
    .btn-prescription {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 12px 24px;
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
        text-decoration: none;
        border-radius: 10px;
        font-size: 14px;
        font-weight: 500;
        transition: all 0.3s ease;
        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
    }
    
    .btn-prescription:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
    }
    
    .no-prescription {
        color: #7f8c8d;
        font-size: 14px;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .no-prescription i {
        color: #e74c3c;
    }
    
    /* Records Grid */
    .records-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 20px;
    }
    
    .record-item {
        background: #f8f9fa;
        border-radius: 12px;
        padding: 20px;
        display: flex;
        align-items: center;
        gap: 15px;
        transition: all 0.3s ease;
    }
    
    .record-item:hover {
        background: #f0f2f5;
        transform: translateY(-3px);
    }
    
    .record-icon {
        width: 50px;
        height: 50px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 20px;
        flex-shrink: 0;
    }
    
    .record-info {
        flex: 1;
        min-width: 0;
    }
    
    .record-info h4 {
        margin: 0;
        color: #2c3e50;
        font-size: 15px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    
    .record-info p {
        margin: 5px 0 0 0;
        font-size: 12px;
        color: #7f8c8d;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    .record-info p i {
        color: #667eea;
    }
    
    .btn-record {
        padding: 10px 15px;
        background: #f8f9fa;
        color: #667eea;
        text-decoration: none;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 500;
        white-space: nowrap;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    
    .btn-record:hover {
        background: #667eea;
        color: white;
    }
    
    .empty-state {
        text-align: center;
        padding: 40px;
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
    
    @media (max-width: 1200px) {
        .timeline-date {
            position: static;
            text-align: left;
            margin-bottom: 15px;
            display: inline-flex;
            gap: 10px;
            align-items: baseline;
            width: auto;
            background: none;
            padding: 0;
            box-shadow: none;
        }
        
        .timeline-date .day {
            color: #27ae60;
            font-size: 28px;
        }
        
        .timeline-date .month,
        .timeline-date .year {
            color: #7f8c8d;
        }
        
        .timeline::before {
            left: 12px;
        }
        
        .timeline-item::before {
            left: -32px;
        }
        
        .timeline-content {
            margin-left: 15px;
        }
    }
    
    @media (max-width: 992px) {
        .page-header.patient-header {
            padding: 30px;
        }
        
        .patient-profile {
            flex-direction: column;
            text-align: center;
        }
        
        .profile-meta {
            justify-content: center;
        }
        
        .header-actions {
            width: 100%;
        }
        
        .btn-back {
            width: 100%;
            justify-content: center;
        }
        
        .stats-row {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    
    @media (max-width: 768px) {
        .page-header.patient-header {
            padding: 25px;
            border-radius: 16px;
        }
        
        .profile-avatar {
            width: 70px;
            height: 70px;
        }
        
        .profile-avatar .initial {
            font-size: 28px;
        }
        
        .profile-info h1 {
            font-size: 22px;
        }
        
        .profile-info > p {
            font-size: 14px;
        }
        
        .profile-meta {
            flex-direction: column;
            gap: 10px;
        }
        
        .profile-meta span {
            justify-content: center;
            font-size: 13px;
        }
        
        .stats-row {
            grid-template-columns: 1fr;
        }
        
        .stat-box {
            padding: 20px;
        }
        
        .stat-icon {
            width: 55px;
            height: 55px;
            font-size: 22px;
        }
        
        .stat-number {
            font-size: 28px;
        }
        
        .content-card .card-body {
            padding: 20px;
        }
        
        .timeline {
            padding-left: 25px;
        }
        
        .timeline::before {
            display: none;
        }
        
        .timeline-item::before {
            display: none;
        }
        
        .timeline-content {
            margin-left: 0;
            padding: 18px;
        }
        
        .timeline-header {
            flex-direction: column;
            gap: 12px;
        }
        
        .appointment-meta {
            width: 100%;
        }
        
        .records-grid {
            grid-template-columns: 1fr;
        }
        
        .record-item {
            padding: 18px;
        }
    }
    
    @media (max-width: 480px) {
        .page-header.patient-header {
            padding: 20px;
        }
        
        .profile-info h1 {
            font-size: 20px;
            flex-direction: column;
            gap: 5px;
        }
        
        .btn-back {
            padding: 12px 20px;
            font-size: 14px;
        }
        
        .stat-box {
            flex-direction: column;
            text-align: center;
            gap: 12px;
        }
        
        .content-card .card-header h3 {
            font-size: 16px;
        }
    }
</style>

<?php 
if($stmt_app) $stmt_app->close();
// $records_stmt is already closed above
$conn->close(); 
include_once('includes/footer.php'); 
?>
