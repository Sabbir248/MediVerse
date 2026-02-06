<?php 
include_once('includes/header.php');
$doctor_id = $_SESSION['doctor_id'];

// --- Fetch ALL schedules for THIS specific doctor ---
$sql_schedules = "
    SELECT 
        ds.id,
        ds.day_of_week,
        TIME_FORMAT(ds.start_time, '%h:%i %p') AS start_time,
        TIME_FORMAT(ds.end_time, '%h:%i %p') AS end_time,
        ds.consultation_fee,
        h.name as hospital_name,
        hb.branch_name,
        hb.id as branch_id
    FROM doctor_schedules ds
    JOIN hospital_branches hb ON ds.branch_id = hb.id
    JOIN hospitals h ON hb.hospital_id = h.id
    WHERE ds.doctor_id = ? AND ds.deleted_at IS NULL
    ORDER BY FIELD(ds.day_of_week, 'Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'), ds.start_time
";
$stmt = $conn->prepare($sql_schedules);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$schedules = $stmt->get_result();

// Group schedules by day
$schedules_by_day = [];
while ($sch = $schedules->fetch_assoc()) {
    $schedules_by_day[$sch['day_of_week']][] = $sch;
}

// Days in Bengali
$days_bangla = [
    'Saturday' => 'শনিবার',
    'Sunday' => 'রবিবার',
    'Monday' => 'সোমবার',
    'Tuesday' => 'মঙ্গলবার',
    'Wednesday' => 'বুধবার',
    'Thursday' => 'বৃহস্পতিবার',
    'Friday' => 'শুক্রবার'
];

// Day order for sorting
$day_order = ['Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
?>

<style>
    .schedules-page {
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
    
    .page-header h1 {
        font-size: 28px;
        margin: 0 0 10px 0;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    
    .page-header p {
        margin: 0;
        opacity: 0.9;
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
    
    .stat-icon.hospitals {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
    }
    
    .stat-icon.days {
        background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
        color: white;
    }
    
    .stat-icon.shifts {
        background: linear-gradient(135deg, #f57c00 0%, #ffb74d 100%);
        color: white;
    }
    
    .stat-details h3 {
        font-size: 32px;
        margin: 0;
        color: #2c3e50;
        font-weight: 700;
    }
    
    .stat-details p {
        margin: 5px 0 0 0;
        color: #7f8c8d;
        font-size: 14px;
    }
    
    .schedules-card {
        background: white;
        border-radius: 16px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        overflow: hidden;
    }
    
    .card-header {
        padding: 25px 30px;
        background: linear-gradient(135deg, #f8f9fa, #fff);
        border-bottom: 1px solid #eee;
    }
    
    .card-header h3 {
        margin: 0;
        font-size: 20px;
        color: #2c3e50;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    
    .card-header h3 i {
        color: #667eea;
    }
    
    .card-body {
        padding: 20px 30px 30px;
    }
    
    .day-section {
        margin-bottom: 30px;
    }
    
    .day-section:last-child {
        margin-bottom: 0;
    }
    
    .day-header {
        display: flex;
        align-items: center;
        gap: 15px;
        margin-bottom: 15px;
        padding-bottom: 12px;
        border-bottom: 2px solid #667eea;
    }
    
    .day-badge {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 8px 20px;
        border-radius: 25px;
        font-weight: 600;
        font-size: 15px;
    }
    
    .day-count {
        color: #7f8c8d;
        font-size: 14px;
    }
    
    .schedule-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 20px;
    }
    
    .schedule-item {
        background: #f8f9fa;
        border-radius: 12px;
        padding: 20px;
        border-left: 4px solid #667eea;
        transition: all 0.3s ease;
    }
    
    .schedule-item:hover {
        background: #f0f2f5;
        transform: translateX(5px);
    }
    
    .schedule-hospital {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 15px;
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
        font-size: 16px;
    }
    
    .hospital-info p {
        margin: 3px 0 0 0;
        font-size: 13px;
        color: #7f8c8d;
    }
    
    .schedule-details {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
    }
    
    .detail-item {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 14px;
        color: #2c3e50;
    }
    
    .detail-item i {
        width: 20px;
        color: #667eea;
        text-align: center;
    }
    
    .detail-item.fee {
        grid-column: span 2;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 10px 15px;
        border-radius: 8px;
        justify-content: center;
        font-weight: 600;
    }
    
    .detail-item.fee i {
        color: rgba(255, 255, 255, 0.8);
    }
    
    .empty-state {
        text-align: center;
        padding: 60px 30px;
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
    
    @media (max-width: 768px) {
        .page-header {
            padding: 25px;
            text-align: center;
        }
        
        .page-header h1 {
            font-size: 24px;
            justify-content: center;
        }
        
        .stats-row {
            grid-template-columns: 1fr;
        }
        
        .stat-box {
            padding: 20px;
        }
        
        .day-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 10px;
        }

        .schedule-grid {
            grid-template-columns: 1fr;
        }
        
        .schedule-details {
            grid-template-columns: 1fr;
        }
        
        .detail-item.fee {
            grid-column: span 1;
        }
    }

    @media (max-width: 480px) {
        .schedule-hospital {
            flex-direction: column;
            align-items: flex-start;
        }
    }
</style>

    <section class="schedules-page">
        
        <!-- Page Header -->
        <div class="page-header">
            <h1><i class="fas fa-clock"></i> আমার শিডিউল</h1>
            <p>এখানে বিভিন্ন হাসপাতালে আপনার সকল চেম্বারের সময়সূচী দেখানো হচ্ছে।</p>
        </div>
        
        <!-- Stats -->
        <?php if(!empty($schedules_by_day)): ?>
        <div class="stats-row">
            <div class="stat-box">
                <div class="stat-icon hospitals">
                    <i class="fas fa-hospital"></i>
                </div>
                <div class="stat-details">
                    <?php 
                    $unique_hospitals = [];
                    foreach($schedules_by_day as $day_schedules) {
                        foreach($day_schedules as $sch) {
                            $unique_hospitals[$sch['hospital_name']] = true;
                        }
                    }
                    ?>
                    <h3><?= count($unique_hospitals) ?></h3>
                    <p>হাসপাতাল</p>
                </div>
            </div>
            <div class="stat-box">
                <div class="stat-icon days">
                    <i class="fas fa-calendar-week"></i>
                </div>
                <div class="stat-details">
                    <h3><?= count($schedules_by_day) ?></h3>
                    <p>বারে চেম্বার</p>
                </div>
            </div>
            <div class="stat-box">
                <div class="stat-icon shifts">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-details">
                    <?php 
                    $total_shifts = 0;
                    foreach($schedules_by_day as $day_schedules) {
                        $total_shifts += count($day_schedules);
                    }
                    ?>
                    <h3><?= $total_shifts ?></h3>
                    <p>মোট শিফট</p>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Schedules Card -->
        <div class="schedules-card">
            <div class="card-header">
                <h3><i class="fas fa-list"></i> সাপ্তাহিক শিডিউল</h3>
            </div>
            <div class="card-body">
                <?php if(!empty($schedules_by_day)): ?>
                    <?php foreach($day_order as $day): ?>
                        <?php if(isset($schedules_by_day[$day])): ?>
                            <div class="day-section">
                                <div class="day-header">
                                    <span class="day-badge"><?= $days_bangla[$day] ?></span>
                                    <span class="day-count">(<?= count($schedules_by_day[$day]) ?>টি শিফট)</span>
                                </div>
                                <div class="schedule-grid">
                                    <?php foreach($schedules_by_day[$day] as $sch): ?>
                                        <div class="schedule-item">
                                            <div class="schedule-hospital">
                                                <div class="hospital-icon">
                                                    <i class="fas fa-hospital-alt"></i>
                                                </div>
                                                <div class="hospital-info">
                                                    <h4><?= htmlspecialchars($sch['hospital_name']) ?></h4>
                                                    <p><?= htmlspecialchars($sch['branch_name']) ?></p>
                                                </div>
                                            </div>
                                            <div class="schedule-details">
                                                <div class="detail-item">
                                                    <i class="fas fa-clock"></i>
                                                    <span><?= htmlspecialchars($sch['start_time']) ?> - <?= htmlspecialchars($sch['end_time']) ?></span>
                                                </div>
                                                <div class="detail-item">
                                                    <i class="fas fa-calendar"></i>
                                                    <span><?= $day ?></span>
                                                </div>
                                                <div class="detail-item fee">
                                                    <i class="fas fa-money-bill-wave"></i>
                                                    <span>ফি: ৳<?= number_format($sch['consultation_fee'], 2) ?></span>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-calendar-times"></i>
                        <h3>কোনো শিডিউল নেই</h3>
                        <p>আপনার কোনো শিডিউল এখনো যোগ করা হয়নি। অনুগ্রহ করে আপনার হাসপাতাল অ্যাডমিনের সাথে যোগাযোগ করুন।</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

<?php 
$stmt->close();
$conn->close();
include_once('includes/footer.php'); 
?>
