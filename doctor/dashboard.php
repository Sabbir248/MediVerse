<?php 
include_once('includes/header.php');
$doctor_id = $_SESSION['doctor_id'];

// --- Handle Accept/Reject of Hospital Join Requests ---
if(isset($_GET['action']) && isset($_GET['assoc_id'])){
    $assoc_id = (int)$_GET['assoc_id'];
    $action = strtolower($_GET['action']);
    
    if($action === 'accept'){
        $stmt = $conn->prepare("UPDATE hospital_doctor_assoc SET status = 'Active' WHERE id = ? AND doctor_id = ?");
        $stmt->bind_param("ii", $assoc_id, $doctor_id);
        $stmt->execute();
        $stmt->close();

        // Send notification to the admin who invited this doctor
        $admin_stmt = $conn->prepare("SELECT invited_by_admin_id, h.name as hospital_name FROM hospital_doctor_assoc hda JOIN hospitals h ON hda.hospital_id = h.id WHERE hda.id = ?");
        $admin_stmt->bind_param("i", $assoc_id);
        $admin_stmt->execute();
        $admin_result = $admin_stmt->get_result();
        if($admin_result && $admin_result->num_rows > 0) {
            $admin_data = $admin_result->fetch_assoc();
            $invited_by_admin_id = $admin_data['invited_by_admin_id'];
            $hospital_name = $admin_data['hospital_name'];

            // Get doctor's name
            $doctor_name_stmt = $conn->prepare("SELECT u.full_name FROM vw_active_doctors d LEFT JOIN users u ON d.user_id = u.id WHERE d.id = ?");
            $doctor_name_stmt->bind_param("i", $doctor_id);
            $doctor_name_stmt->execute();
            $doctor_name = $doctor_name_stmt->get_result()->fetch_assoc()['full_name'];

            $message = "ডাক্তার {$doctor_name} আপনার {$hospital_name} হাসপাতালে যোগদানের আবেদনটি গ্রহণ করেছেন।";
            $notify_stmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
            $notify_stmt->bind_param("is", $invited_by_admin_id, $message);
            $notify_stmt->execute();
        }

        header("Location: dashboard.php");
        exit;
    }
    elseif($action === 'reject'){
        $stmt = $conn->prepare("UPDATE hospital_doctor_assoc SET status = 'Rejected' WHERE id = ? AND doctor_id = ?");
        $stmt->bind_param("ii", $assoc_id, $doctor_id);
        $stmt->execute();
        $stmt->close();
        header("Location: dashboard.php");
        exit;
    }
}

// Check verification status
$status_q = $conn->prepare("SELECT is_verified FROM doctors WHERE id = ?");
$status_q->bind_param("i", $doctor_id);
$status_q->execute();
$verification_status = $status_q->get_result()->fetch_assoc()['is_verified'];

// --- Display content based on verification status ---
if ($verification_status !== 'Verified'): ?>
    <div class="doctor-pending-container">
        <div class="pending-verification-card">
            <div class="pending-icon">
                <?php if ($verification_status === 'Pending'): ?>
                    <i class="fas fa-clock"></i>
                <?php else: ?>
                    <i class="fas fa-times-circle"></i>
                <?php endif; ?>
            </div>
            <h2><?php if ($verification_status === 'Pending'): ?>আপনার প্রোফাইল পর্যালোচনার অধীনে আছে<?php else: ?>আপনার আবেদনটি বাতিল করা হয়েছে<?php endif; ?></h2>
            <p><?php if ($verification_status === 'Pending'): ?>অ্যাপ্রুভ হওয়ার পর আপনি ড্যাশবোর্ডের সকল ফিচার ব্যবহার করতে পারবেন।<?php else: ?>বিস্তারিত জানতে সাপোর্টে যোগাযোগ করুন।<?php endif; ?></p>
            <a href="logout.php" class="btn-logout-page"><i class="fas fa-sign-out-alt"></i> লগ-আউট</a>
        </div>
    </div>
    <style>
        .doctor-pending-container {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: calc(100vh - 200px);
        }
        .pending-verification-card {
            background: white;
            padding: 60px 40px;
            border-radius: 20px;
            text-align: center;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            max-width: 500px;
        }
        .pending-icon {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 30px;
        }
        .pending-icon i {
            font-size: 48px;
            color: white;
        }
        .pending-verification-card h2 {
            color: #2c3e50;
            margin-bottom: 15px;
            font-size: 24px;
        }
        .pending-verification-card p {
            color: #7f8c8d;
            font-size: 16px;
            margin-bottom: 30px;
        }
        .btn-logout-page {
            display: inline-block;
            padding: 12px 30px;
            background: #e74c3c;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        .btn-logout-page:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }
    </style>
<?php else: // If Doctor is Verified, show the full dashboard
    // --- Fetch data for the verified doctor's dashboard ---
    
    // 1. Fetch pending hospital invitations
    $invitations_stmt = $conn->prepare("SELECT hda.id, h.name as hospital_name, hda.joining_date FROM hospital_doctor_assoc hda JOIN hospitals h ON hda.hospital_id = h.id WHERE hda.doctor_id = ? AND hda.status = 'Pending'");
    $invitations_stmt->bind_param("i", $doctor_id);
    $invitations_stmt->execute();
    $invitations = $invitations_stmt->get_result();
    
    // 2. Fetch stats
    $total_scheduled_stmt = $conn->prepare("SELECT COUNT(a.id) as count FROM bookings a JOIN doctor_schedules ds ON a.doctor_schedule_id = ds.id WHERE ds.doctor_id = ? AND a.status = 'Scheduled' AND a.appointment_date >= CURDATE()");
    $total_scheduled_stmt->bind_param("i", $doctor_id);
    $total_scheduled_stmt->execute();
    $total_scheduled = $total_scheduled_stmt->get_result()->fetch_assoc()['count'];
    $total_scheduled_stmt->close();
    
    $total_completed_today_stmt = $conn->prepare("SELECT COUNT(a.id) as count FROM bookings a JOIN doctor_schedules ds ON a.doctor_schedule_id = ds.id WHERE ds.doctor_id = ? AND a.status = 'Completed' AND DATE(a.updated_at) = CURDATE()");
    $total_completed_today_stmt->bind_param("i", $doctor_id);
    $total_completed_today_stmt->execute();
    $total_completed_today = $total_completed_today_stmt->get_result()->fetch_assoc()['count'];
    $total_completed_today_stmt->close();
    
    // 3. Fetch total patients
    $total_patients_stmt = $conn->prepare("SELECT COUNT(DISTINCT user_id) as count FROM bookings a JOIN doctor_schedules ds ON a.doctor_schedule_id = ds.id WHERE ds.doctor_id = ? AND a.status = 'Completed'");
    $total_patients_stmt->bind_param("i", $doctor_id);
    $total_patients_stmt->execute();
    $total_patients = $total_patients_stmt->get_result()->fetch_assoc()['count'];
    $total_patients_stmt->close();
    
    // 4. Fetch today's appointments
    $today_appointments_stmt = $conn->prepare("
        SELECT a.id, a.appointment_date, a.serial_number, ds.start_time, u.full_name as patient_name, a.status, u.phone as patient_phone
        FROM bookings a 
        JOIN doctor_schedules ds ON a.doctor_schedule_id = ds.id 
        LEFT JOIN users u ON a.user_id = u.id 
        WHERE ds.doctor_id = ? AND DATE(a.appointment_date) = CURDATE() AND a.status != 'Cancelled'
        ORDER BY ds.start_time ASC
        LIMIT 5
    ");
    $today_appointments_stmt->bind_param("i", $doctor_id);
    $today_appointments_stmt->execute();
    $today_appointments = $today_appointments_stmt->get_result();
    
    // 5. Fetch active hospitals
    $hospitals_stmt = $conn->prepare("
        SELECT h.name as hospital_name, hda.joining_date, hda.status
        FROM hospital_doctor_assoc hda 
        JOIN hospitals h ON hda.hospital_id = h.id 
        WHERE hda.doctor_id = ? AND hda.status = 'Active'
    ");
    $hospitals_stmt->bind_param("i", $doctor_id);
    $hospitals_stmt->execute();
    $active_hospitals = $hospitals_stmt->get_result();
    ?>
    
    <section class="doctor-dashboard">
            
            <!-- Welcome Section -->
            <div class="welcome-section">
                <div class="welcome-content">
                    <h1><i class="fas fa-user-md"></i> ডাক্তার ড্যাশবোর্ড</h1>
                    <p>স্বাগতম, <?= htmlspecialchars($_SESSION['admin_user_full_name']) ?>! আপনার আজকের কার্যক্রম এখানে দেখুন।</p>
                </div>
                <div class="welcome-date">
                    <div class="date-box">
                        <span class="day"><?= date('d') ?></span>
                        <span class="month"><?= date('M') ?></span>
                    </div>
                    <div class="weekday"><?= date('l') ?></div>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card stat-appointments">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $total_scheduled ?></h3>
                        <p>আসন্ন অ্যাপয়েন্টমেন্ট</p>
                    </div>
                    <div class="stat-bg-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                </div>
                
                <div class="stat-card stat-completed">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $total_completed_today ?></h3>
                        <p>আজ সম্পন্ন হয়েছে</p>
                    </div>
                    <div class="stat-bg-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
                
                <div class="stat-card stat-patients">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $total_patients ?></h3>
                        <p>মোট রোগী</p>
                    </div>
                    <div class="stat-bg-icon">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
                
                <div class="stat-card stat-hospitals">
                    <div class="stat-icon">
                        <i class="fas fa-hospital"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $active_hospitals->num_rows ?></h3>
                        <p>সক্রিয় হাসপাতাল</p>
                    </div>
                    <div class="stat-bg-icon">
                        <i class="fas fa-hospital"></i>
                    </div>
                </div>
            </div>

            <!-- Main Content Grid -->
            <div class="dashboard-grid">
                <!-- Today's Appointments -->
                <div class="dashboard-card appointments-card">
                    <div class="card-header">
                        <h3><i class="fas fa-calendar-alt"></i> আজকের অ্যাপয়েন্টমেন্ট</h3>
                        <a href="appointments.php" class="view-all">সব দেখুন <i class="fas fa-arrow-right"></i></a>
                    </div>
                    <div class="card-body">
                        <?php if($today_appointments && $today_appointments->num_rows > 0): ?>
                            <div class="appointment-list">
                                <?php while($apt = $today_appointments->fetch_assoc()): ?>
                                    <div class="appointment-item">
                                        <div class="apt-time">
                                            <span class="time"><?= date('h:i A', strtotime($apt['start_time'])) ?></span>
                                            <span class="date"><?= date('d M', strtotime($apt['appointment_date'])) ?></span>
                                            <span class="serial">#<?= $apt['serial_number'] ?></span>
                                        </div>
                                        <div class="apt-info">
                                            <h4><?= htmlspecialchars($apt['patient_name']) ?></h4>
                                            <p><i class="fas fa-phone"></i> <?= htmlspecialchars($apt['patient_phone'] ?? 'N/A') ?></p>
                                        </div>
                                        <div class="apt-status">
                                            <span class="status-badge status-<?= strtolower($apt['status']) ?>"><?= $apt['status'] ?></span>
                                        </div>
                                        <div class="apt-actions">
                                            <a href="update_appointment_status.php?id=<?= $apt['id'] ?>&status=Completed" class="btn-apt btn-complete" title="Complete"><i class="fas fa-check"></i></a>
                                            <a href="update_appointment_status.php?id=<?= $apt['id'] ?>&status=Cancelled" class="btn-apt btn-cancel" title="Cancel"><i class="fas fa-times"></i></a>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-calendar-times"></i>
                                <p>আজ কোনো অ্যাপয়েন্টমেন্ট নেই</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="dashboard-card quick-actions-card">
                    <div class="card-header">
                        <h3><i class="fas fa-bolt"></i> দ্রুত কার্যক্রম</h3>
                    </div>
                    <div class="card-body">
                        <div class="quick-actions-grid">
                            <a href="schedules.php" class="quick-action">
                                <div class="action-icon">
                                    <i class="fas fa-clock"></i>
                                </div>
                                <span>শিডিউল যোগ করুন</span>
                            </a>
                            <a href="appointments.php" class="quick-action">
                                <div class="action-icon">
                                    <i class="fas fa-calendar-check"></i>
                                </div>
                                <span>অ্যাপয়েন্টমেন্ট</span>
                            </a>
                            <a href="patient_history.php" class="quick-action">
                                <div class="action-icon">
                                    <i class="fas fa-history"></i>
                                </div>
                                <span>রোগীর ইতিহাস</span>
                            </a>
                            <a href="../admin/profile.php" class="quick-action">
                                <div class="action-icon">
                                    <i class="fas fa-user-cog"></i>
                                </div>
                                <span>প্রোফাইল সেটিংস</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Hospital Invitations -->
                <div class="dashboard-card invitations-card">
                    <div class="card-header">
                        <h3><i class="fas fa-envelope-open-text"></i> হাসপাতালে যোগদানের আবেদন</h3>
                        <?php if($invitations && $invitations->num_rows > 0): ?>
                            <span class="badge-count"><?= $invitations->num_rows ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <?php if($invitations && $invitations->num_rows > 0): ?>
                            <div class="invitation-list">
                                <?php 
                                $invitations->data_seek(0); // Reset pointer
                                while($inv = $invitations->fetch_assoc()): 
                                ?>
                                    <div class="invitation-item">
                                        <div class="inv-hospital">
                                            <div class="hospital-icon">
                                                <i class="fas fa-hospital"></i>
                                            </div>
                                            <div class="hospital-info">
                                                <h4><?= htmlspecialchars($inv['hospital_name']) ?></h4>
                                                <p><i class="fas fa-calendar"></i> সম্ভাব্য যোগদান: <?= date("d M, Y", strtotime($inv['joining_date'])) ?></p>
                                            </div>
                                        </div>
                                        <div class="inv-actions">
                                            <a href="dashboard.php?assoc_id=<?= $inv['id'] ?>&action=accept" class="btn-inv btn-accept"><i class="fas fa-check"></i> গ্রহণ</a>
                                            <a href="dashboard.php?assoc_id=<?= $inv['id'] ?>&action=reject" class="btn-inv btn-reject"><i class="fas fa-times"></i> বাতিল</a>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-check-circle"></i>
                                <p>নতুন কোনো যোদ্ধানের আবেদন নেই</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Active Hospitals -->
                <div class="dashboard-card hospitals-card">
                    <div class="card-header">
                        <h3><i class="fas fa-building"></i> আমার হাসপাতাল</h3>
                    </div>
                    <div class="card-body">
                        <?php if($active_hospitals && $active_hospitals->num_rows > 0): ?>
                            <div class="hospital-list">
                                <?php 
                                $active_hospitals->data_seek(0);
                                while($hosp = $active_hospitals->fetch_assoc()): 
                                ?>
                                    <div class="hospital-item">
                                        <div class="hospital-icon active">
                                            <i class="fas fa-hospital-alt"></i>
                                        </div>
                                        <div class="hospital-details">
                                            <h4><?= htmlspecialchars($hosp['hospital_name']) ?></h4>
                                            <span class="active-badge"><i class="fas fa-check-circle"></i> সক্রিয়</span>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-exclamation-triangle"></i>
                                <p>কোনো হাসপাতালে যোগদান করেননি</p>
                                <a href="#" class="btn-join-hospital">হাসপাতাল খুঁজুন</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
    
    <style>
        /* Doctor Dashboard Specific Styles */
        .doctor-dashboard {
            padding: 0;
        }
        
        /* Welcome Section */
        .welcome-section {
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
        
        .welcome-content h1 {
            font-size: 28px;
            margin: 0 0 10px 0;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .welcome-content p {
            margin: 0;
            opacity: 0.9;
            font-size: 16px;
        }
        
        .welcome-date {
            text-align: center;
        }
        
        .date-box {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            padding: 15px 25px;
            backdrop-filter: blur(10px);
        }
        
        .date-box .day {
            display: block;
            font-size: 36px;
            font-weight: 700;
        }
        
        .date-box .month {
            font-size: 14px;
            text-transform: uppercase;
        }
        
        .weekday {
            margin-top: 10px;
            font-size: 14px;
            opacity: 0.9;
        }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            display: flex;
            align-items: center;
            gap: 20px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            z-index: 1;
        }
        
        .stat-appointments .stat-icon {
            background: #e3f2fd;
            color: #1976d2;
        }
        
        .stat-completed .stat-icon {
            background: #e8f5e9;
            color: #388e3c;
        }
        
        .stat-patients .stat-icon {
            background: #fff3e0;
            color: #f57c00;
        }
        
        .stat-hospitals .stat-icon {
            background: #f3e5f5;
            color: #7b1fa2;
        }
        
        .stat-info h3 {
            font-size: 32px;
            margin: 0;
            color: #2c3e50;
            font-weight: 700;
        }
        
        .stat-info p {
            margin: 5px 0 0 0;
            color: #7f8c8d;
            font-size: 14px;
        }
        
        .stat-bg-icon {
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 80px;
            opacity: 0.08;
        }
        
        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
        }
        
        @media (max-width: 1200px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
        }
        
        /* Dashboard Card */
        .dashboard-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }
        
        .card-header {
            padding: 20px 25px;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-header h3 {
            margin: 0;
            font-size: 18px;
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .card-header h3 i {
            color: #667eea;
        }
        
        .view-all {
            color: #667eea;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: color 0.3s ease;
        }
        
        .view-all:hover {
            color: #764ba2;
        }
        
        .badge-count {
            background: #e74c3c;
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .card-body {
            padding: 20px 25px;
        }
        
        /* Appointment List */
        .appointment-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .appointment-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 12px;
            transition: all 0.3s ease;
        }
        
        .appointment-item:hover {
            background: #f0f2f5;
            transform: translateX(5px);
        }
        
        .apt-time {
            min-width: 70px;
            text-align: center;
        }
        
        .apt-time .time {
            display: block;
            font-weight: 600;
            color: #2c3e50;
        }
        
        .apt-time .date {
            font-size: 12px;
            color: #7f8c8d;
        }
        
        .apt-info {
            flex: 1;
        }
        
        .apt-info h4 {
            margin: 0;
            color: #2c3e50;
            font-size: 16px;
        }
        
        .apt-info p {
            margin: 5px 0 0 0;
            font-size: 13px;
            color: #7f8c8d;
        }
        
        .apt-info p i {
            margin-right: 5px;
            color: #667eea;
        }
        
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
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
        
        .apt-actions {
            display: flex;
            gap: 8px;
        }
        
        .btn-apt {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .btn-apt.btn-complete {
            background: #e8f5e9;
            color: #388e3c;
        }
        
        .btn-apt.btn-complete:hover {
            background: #388e3c;
            color: white;
        }
        
        .btn-apt.btn-cancel {
            background: #ffebee;
            color: #c62828;
        }
        
        .btn-apt.btn-cancel:hover {
            background: #c62828;
            color: white;
        }
        
        /* Quick Actions */
        .quick-actions-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }
        
        .quick-action {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 12px;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .quick-action:hover {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            transform: translateY(-3px);
        }
        
        .quick-action:hover .action-icon,
        .quick-action:hover span {
            color: white;
        }
        
        .action-icon {
            width: 50px;
            height: 50px;
            background: white;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            color: #667eea;
            margin-bottom: 10px;
            box-shadow: 0 4px 10px rgba(102, 126, 234, 0.2);
            transition: all 0.3s ease;
        }
        
        .quick-action span {
            font-size: 14px;
            color: #2c3e50;
            font-weight: 500;
            text-align: center;
            transition: color 0.3s ease;
        }
        
        /* Invitation List */
        .invitation-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .invitation-item {
            padding: 15px;
            background: #f8f9fa;
            border-radius: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
        }
        
        .inv-hospital {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .hospital-icon {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 18px;
        }
        
        .hospital-info h4 {
            margin: 0;
            color: #2c3e50;
            font-size: 15px;
        }
        
        .hospital-info p {
            margin: 5px 0 0 0;
            font-size: 12px;
            color: #7f8c8d;
        }
        
        .hospital-info p i {
            color: #667eea;
            margin-right: 5px;
        }
        
        .inv-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-inv {
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .btn-inv.btn-accept {
            background: #e8f5e9;
            color: #388e3c;
        }
        
        .btn-inv.btn-accept:hover {
            background: #388e3c;
            color: white;
        }
        
        .btn-inv.btn-reject {
            background: #ffebee;
            color: #c62828;
        }
        
        .btn-inv.btn-reject:hover {
            background: #c62828;
            color: white;
        }
        
        /* Hospital List */
        .hospital-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        
        .hospital-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 12px 15px;
            background: #f8f9fa;
            border-radius: 10px;
        }
        
        .hospital-icon.active {
            background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
        }
        
        .hospital-details h4 {
            margin: 0;
            color: #2c3e50;
            font-size: 15px;
        }
        
        .active-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 12px;
            color: #27ae60;
            margin-top: 3px;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #7f8c8d;
        }
        
        .empty-state i {
            font-size: 48px;
            color: #ddd;
            margin-bottom: 15px;
        }
        
        .empty-state p {
            margin: 0;
        }
        
        .btn-join-hospital {
            display: inline-block;
            margin-top: 15px;
            padding: 10px 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 14px;
            transition: transform 0.3s ease;
        }
        
        .btn-join-hospital:hover {
            transform: translateY(-2px);
        }
        
        /* Responsive */
        @media (max-width: 992px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .welcome-section {
                flex-direction: column;
                text-align: center;
                gap: 20px;
                padding: 20px;
            }
            
            .welcome-content h1 {
                justify-content: center;
                font-size: 24px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .quick-actions-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .appointment-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }

            .apt-time {
                display: flex;
                gap: 15px;
                align-items: center;
                width: 100%;
                border-bottom: 1px solid #eee;
                padding-bottom: 8px;
            }

            .apt-actions {
                width: 100%;
                justify-content: flex-end;
                border-top: 1px solid #eee;
                padding-top: 8px;
            }
            
            .invitation-item {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .inv-actions {
                width: 100%;
                margin-top: 10px;
            }
            
            .btn-inv {
                flex: 1;
                text-align: center;
            }
        }

        @media (max-width: 480px) {
            .quick-actions-grid {
                grid-template-columns: 1fr;
            }
            
            .header-stats {
                flex-direction: column;
                gap: 15px;
                width: 100%;
            }

            .header-stat {
                width: 100%;
            }
        }
    </style>
<?php 
endif;
$conn->close();
include_once('includes/footer.php'); 
?>
