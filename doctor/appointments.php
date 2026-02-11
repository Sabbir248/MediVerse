<?php 
include_once('includes/header.php');
$doctor_id = $_SESSION['doctor_id'];

// --- Handle "See Patient" Action (Start Access) ---
if (isset($_POST['start_consultation']) && isset($_POST['appointment_id'])) {
    $appt_id = (int)$_POST['appointment_id'];
    
    // Verify appointment belongs to doctor
    $check_stmt = $conn->prepare("
        SELECT a.id 
        FROM bookings a 
        JOIN doctor_schedules ds ON a.doctor_schedule_id = ds.id 
        WHERE a.id = ? AND ds.doctor_id = ?
    ");
    $check_stmt->bind_param("ii", $appt_id, $doctor_id);
    $check_stmt->execute();
    if ($check_stmt->get_result()->num_rows > 0) {
        // Update status to InProgress
        $update_stmt = $conn->prepare("UPDATE bookings SET status = 'InProgress' WHERE id = ?");
        $update_stmt->bind_param("i", $appt_id);
        $update_stmt->execute();
        
        // Redirect to prescription page
        header("Location: create_prescription.php?appointment_id=" . $appt_id);
        exit();
    }
}

// --- Fetch Appointments with Hospital Info ---
// Grouped by Hospital
$sql_appointments = "
    SELECT 
        a.id AS appointment_id, a.appointment_date, a.serial_number, a.status, 
        ds.start_time, ds.end_time,
        p.id AS patient_id, p.full_name AS patient_name, p.profile_image, p.phone as patient_phone,
        hb.id as branch_id, hb.branch_name, 
        h.id as hospital_id, h.name as hospital_name
    FROM bookings a
    JOIN users p ON a.user_id = p.id
    JOIN doctor_schedules ds ON a.doctor_schedule_id = ds.id
    JOIN hospital_branches hb ON ds.branch_id = hb.id
    JOIN hospitals h ON hb.hospital_id = h.id
    WHERE ds.doctor_id = ? 
    AND a.status IN ('Scheduled', 'InProgress', 'Completed', 'Cancelled')
    ORDER BY h.name, hb.branch_name, a.appointment_date DESC, a.serial_number ASC
";
$stmt = $conn->prepare($sql_appointments);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();

$hospitals = [];
$all_appointments = [];

while ($row = $result->fetch_assoc()) {
    $h_id = $row['hospital_id'];
    // Group by Hospital
    if (!isset($hospitals[$h_id])) {
        $hospitals[$h_id] = [
            'name' => $row['hospital_name'],
            'appointments' => []
        ];
    }
    
    // Check if prescription exists for completed
    $row['has_prescription'] = false;
    if ($row['status'] === 'Completed') {
        $p_check = $conn->query("SELECT id FROM prescriptions WHERE booking_id = " . $row['appointment_id']);
        if ($p_check && $p_check->num_rows > 0) {
            $row['has_prescription'] = true;
            $row['prescription_id'] = $p_check->fetch_assoc()['id'];
        }
    }
    
    $hospitals[$h_id]['appointments'][] = $row;
    $all_appointments[] = $row;
}
?>

<section class="appointments-page">
    
    <!-- Page Header -->
    <div class="page-header">
        <div class="header-content">
            <h1><i class="fas fa-user-md"></i> অ্যাপয়েন্টমেন্ট প্যানেল</h1>
            <p>হাসপাতাল ভিত্তিক রোগীর তালিকা এবং কনসালটেশন ম্যানেজমেন্ট</p>
        </div>
    </div>

    <!-- Stats -->
    <div class="stats-row">
        <div class="stat-box">
            <div class="stat-icon scheduled"><i class="fas fa-clock"></i></div>
            <div class="stat-info">
                <h3><?= count(array_filter($all_appointments, fn($a) => $a['status'] == 'Scheduled')) ?></h3>
                <p>অপেক্ষমাণ</p>
            </div>
        </div>
        <div class="stat-box">
            <div class="stat-icon progress"><i class="fas fa-user-check"></i></div>
            <div class="stat-info">
                <h3><?= count(array_filter($all_appointments, fn($a) => $a['status'] == 'InProgress')) ?></h3>
                <p>চলমান</p>
            </div>
        </div>
        <div class="stat-box">
            <div class="stat-icon completed"><i class="fas fa-check-circle"></i></div>
            <div class="stat-info">
                <h3><?= count(array_filter($all_appointments, fn($a) => $a['status'] == 'Completed')) ?></h3>
                <p>সম্পন্ন</p>
            </div>
        </div>
    </div>

    <?php if (empty($hospitals)): ?>
        <div class="empty-state">
            <i class="fas fa-calendar-times"></i>
            <h3>কোনো অ্যাপয়েন্টমেন্ট পাওয়া যায়নি</h3>
        </div>
    <?php else: ?>
        
        <!-- Hospital Tabs -->
        <div class="hospital-tabs">
            <?php $first = true; foreach ($hospitals as $h_id => $hospital): ?>
                <button class="hospital-tab-btn <?= $first ? 'active' : '' ?>" onclick="openHospitalTab(event, 'hospital-<?= $h_id ?>')">
                    <i class="fas fa-hospital"></i> <?= htmlspecialchars($hospital['name']) ?>
                    <span class="badge"><?= count($hospital['appointments']) ?></span>
                </button>
            <?php $first = false; endforeach; ?>
        </div>

        <!-- Hospital Content -->
        <?php $first = true; foreach ($hospitals as $h_id => $hospital): ?>
            <div id="hospital-<?= $h_id ?>" class="hospital-content <?= $first ? 'active' : '' ?>">
                
                <!-- Appointment List -->
                <div class="appointment-list">
                    <?php 
                    // Organize by Date
                    $dates = [];
                    foreach ($hospital['appointments'] as $app) {
                        $dates[$app['appointment_date']][] = $app;
                    }
                    ?>
                    
                    <?php foreach ($dates as $date => $appointments): ?>
                        <div class="date-group">
                            <h3 class="date-header"><i class="fas fa-calendar-day"></i> <?= date('d M, Y', strtotime($date)) ?></h3>
                            
                            <div class="appointments-grid">
                            <?php 
                            // Check Serial Logic for this date & hospital
                            // We need to know the lowest Pending Serial for specific schedule slots to enforce order
                            // For simplicity in this view, we find the lowest pending serial number for this date per doctor schedule branch
                            
                            $min_pending_serials = [];
                            foreach ($appointments as $a) {
                                if ($a['status'] == 'Scheduled' || $a['status'] == 'InProgress') {
                                    $key = $a['branch_id'] . '_' . $a['start_time']; // Group by slot
                                    if (!isset($min_pending_serials[$key]) || $a['serial_number'] < $min_pending_serials[$key]) {
                                        $min_pending_serials[$key] = $a['serial_number'];
                                    }
                                }
                            }
                            ?>

                            <?php foreach ($appointments as $app): ?>
                                <?php 
                                    $is_scheduled = $app['status'] == 'Scheduled';
                                    $is_progress = $app['status'] == 'InProgress';
                                    $is_completed = $app['status'] == 'Completed';
                                    
                                    // Time Restriction Check
                                    // Assuming timezone is correctly set in PHP init, otherwise use GMT offset
                                    $current_time = time();
                                    $start_time_ts = strtotime($date . ' ' . $app['start_time']);
                                    $is_time_valid = $current_time >= $start_time_ts;
                                    
                                    // Serial Enforcement Check
                                    $slot_key = $app['branch_id'] . '_' . $app['start_time'];
                                    $min_serial = $min_pending_serials[$slot_key] ?? 9999;
                                    // Allow clicking if it IS the min serial (meaning it's the next one)
                                    $is_serial_valid = ($app['serial_number'] <= $min_serial);
                                    
                                    $can_start = $is_time_valid && $is_serial_valid;
                                ?>
                                
                                <div class="appointment-card st-<?= strtolower($app['status']) ?>">
                                    <div class="card-left">
                                        <div class="serial-box">
                                            <span class="label">Serial</span>
                                            <span class="number"><?= $app['serial_number'] ?></span>
                                        </div>
                                        <div class="patient-details">
                                            <h4><?= htmlspecialchars($app['patient_name']) ?></h4>
                                            <p><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($app['branch_name']) ?></p>
                                            <p><i class="fas fa-clock"></i> <?= date('h:i A', strtotime($app['start_time'])) ?></p>
                                        </div>
                                    </div>
                                    
                                    <div class="card-right">
                                        <span class="status-badge <?= strtolower($app['status']) ?>"><?= $app['status'] ?></span>
                                        
                                        <div class="action-buttons">
                                            <?php if ($is_scheduled): ?>
                                                <?php if ($can_start): ?>
                                                    <form method="POST" style="display:inline;">
                                                        <input type="hidden" name="appointment_id" value="<?= $app['appointment_id'] ?>">
                                                        <input type="hidden" name="start_consultation" value="1">
                                                        <button type="submit" class="btn btn-start"><i class="fas fa-user-md"></i> See Patient</button>
                                                    </form>
                                                <?php else: ?>
                                                    <?php
                                                    $title = "";
                                                    if (!$is_time_valid) $title .= "Consultation time has not started yet. ";
                                                    if (!$is_serial_valid) $title .= "Previous serials must be completed first.";
                                                    ?>
                                                    <button type="button" class="btn btn-disabled" disabled title="<?= $title ?>">
                                                        <i class="fas fa-lock"></i> See Patient
                                                    </button>
                                                <?php endif; ?>
                                            
                                            <?php elseif ($is_progress): ?>
                                                <a href="create_prescription.php?appointment_id=<?= $app['appointment_id'] ?>" class="btn btn-resume">
                                                    <i class="fas fa-notes-medical"></i> Continue
                                                </a>
                                            
                                            <?php elseif ($is_completed && $app['has_prescription']): ?>
                                                <a href="view_prescription.php?id=<?= $app['prescription_id'] ?>" target="_blank" class="btn btn-view">
                                                    <i class="fas fa-file-alt"></i> Prescription
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php $first = false; endforeach; ?>
    <?php endif; ?>

</section>

<script>
function openHospitalTab(evt, hospitalId) {
    // Hide all contents
    var i, tabcontent, tablinks;
    tabcontent = document.getElementsByClassName("hospital-content");
    for (i = 0; i < tabcontent.length; i++) {
        tabcontent[i].classList.remove('active');
    }
    
    // Remove active class from all buttons
    tablinks = document.getElementsByClassName("hospital-tab-btn");
    for (i = 0; i < tablinks.length; i++) {
        tablinks[i].classList.remove('active');
    }
    
    // Show current tab and add active class to button
    document.getElementById(hospitalId).classList.add('active');
    evt.currentTarget.classList.add('active');
}
</script>

<style>
/* Appointments Page Styles matched with Admin Theme */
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

/* Stats Row */
.stats-row {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-bottom: 30px;
}
.stat-box {
    background: white;
    padding: 20px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    gap: 15px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.05);
}
.stat-icon {
    width: 50px;
    height: 50px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}
.stat-icon.scheduled { background: #e3f2fd; color: #1565c0; }
.stat-icon.progress { background: #fff3e0; color: #ef6c00; }
.stat-icon.completed { background: #e8f5e9; color: #2e7d32; }
.stat-info h3 { margin: 0; font-size: 24px; color: #333; }
.stat-info p { margin: 0; font-size: 13px; color: #777; }

/* Empty State */
.empty-state {
    text-align: center;
    padding: 50px;
    background: white;
    border-radius: 16px;
    color: #999;
}
.empty-state i { font-size: 40px; margin-bottom: 15px; }

/* Hospital Tabs */
.hospital-tabs {
    display: flex;
    gap: 10px;
    margin-bottom: 25px;
    overflow-x: auto;
    padding-bottom: 5px;
    border-bottom: 2px solid #e0e0e0;
}
.hospital-tab-btn {
    padding: 12px 20px;
    background: #f8f9fa;
    border: none;
    border-radius: 8px 8px 0 0;
    cursor: pointer;
    font-size: 15px;
    font-weight: 600;
    color: #555;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 8px;
    white-space: nowrap;
}
.hospital-tab-btn:hover { background: #e9ecef; }
.hospital-tab-btn.active {
    background: #667eea;
    color: white;
    transform: translateY(2px); 
}
.hospital-tab-btn .badge {
    background: rgba(0,0,0,0.1);
    color: inherit;
    padding: 2px 6px;
    border-radius: 10px;
    font-size: 12px;
}
.hospital-tab-btn.active .badge {
    background: rgba(255,255,255,0.2);
}

/* Hospital Content */
.hospital-content {
    display: none;
    animation: fadeIn 0.4s;
}
.hospital-content.active {
    display: block;
}

/* Date Group */
.date-group {
    margin-bottom: 30px;
}
.date-header {
    font-size: 16px;
    color: #667eea;
    margin-bottom: 15px;
    border-bottom: 1px dashed #ccc;
    padding-bottom: 5px;
    display: inline-block;
}

/* Appointment Card */
.appointments-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
    gap: 20px;
}
.appointment-card {
    background: white;
    border-radius: 12px;
    padding: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
    border-left: 5px solid #ccc;
    transition: transform 0.2s;
}
.appointment-card:hover {
    transform: translateY(-3px);
}

/* Status Styles */
.appointment-card.st-scheduled { border-left-color: #3498db; }
.appointment-card.st-inprogress { border-left-color: #f39c12; background: #fffdf5; }
.appointment-card.st-completed { border-left-color: #27ae60; opacity: 0.8; }
.appointment-card.st-cancelled { border-left-color: #e74c3c; opacity: 0.6; }

.card-left {
    display: flex;
    align-items: center;
    gap: 15px;
}
.serial-box {
    background: #f0f2f5;
    padding: 10px;
    border-radius: 8px;
    text-align: center;
    min-width: 60px;
}
.serial-box .label { display: block; font-size: 10px; color: #7f8c8d; text-transform: uppercase; }
.serial-box .number { display: block; font-size: 24px; font-weight: 700; color: #2c3e50; line-height: 1; }

.patient-details h4 { margin: 0 0 5px 0; font-size: 16px; color: #333; }
.patient-details p { margin: 0; font-size: 13px; color: #666; display: flex; align-items: center; gap: 5px; }

.card-right {
    text-align: right;
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 10px;
}

.status-badge {
    padding: 4px 10px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
}
.status-badge.scheduled { background: #e3f2fd; color: #1565c0; }
.status-badge.inprogress { background: #fff3e0; color: #ef6c00; }
.status-badge.completed { background: #e8f5e9; color: #2e7d32; }
.status-badge.cancelled { background: #ffebee; color: #c62828; }

.btn {
    padding: 8px 16px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    border: none;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: background 0.2s;
}
.btn-start { background: #3498db; color: white; }
.btn-start:hover { background: #2980b9; }

.btn-resume { background: #f39c12; color: white; animation: pulse 2s infinite; }
.btn-resume:hover { background: #e67e22; }

.btn-view { background: #e0e0e0; color: #333; }
.btn-view:hover { background: #ccc; }

.btn-disabled { background: #f5f5f5; color: #aaa; cursor: not-allowed; }

@keyframes pulse {
    0% { box-shadow: 0 0 0 0 rgba(243, 156, 18, 0.4); }
    70% { box-shadow: 0 0 0 10px rgba(243, 156, 18, 0); }
    100% { box-shadow: 0 0 0 0 rgba(243, 156, 18, 0); }
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

@media (max-width: 768px) {
    .stats-row { grid-template-columns: 1fr; }
    .appointments-grid { grid-template-columns: 1fr; }
    .appointment-card { flex-direction: column; align-items: flex-start; gap: 15px; }
    .card-right { width: 100%; flex-direction: row; justify-content: space-between; align-items: center; }
}
</style>

<?php include_once('includes/footer.php'); ?>
