<?php 
include_once('includes/header.php');
include_once('../includes/validation.php');
include_once('../includes/helpers.php');
include_once('../includes/cache.php');

// Initialize data with better error handling
$role = $_SESSION['admin_user_role'] ?? null;
$branch_id = $_SESSION['admin_current_branch_id'] ?? ($_SESSION['admin_branch_id'] ?? null);
$user_id = $_SESSION['admin_user_id'] ?? null;
$user_name = $_SESSION['admin_user_name'] ?? 'Admin';

$stats = [
    'total_beds' => 0,
    'available_beds' => 0,
    'total_doctors' => 0,
    'total_appointments' => 0,
    'pending_requests' => 0,
    'completed_today' => 0
];

$recent_activities = [];
$quick_actions = [];

if ($role && in_array($role, ['SuperHospitalAdmin', 'SubHospitalAdmin'])) {
    if ($branch_id) {
        // Cache dashboard stats for 5 minutes to reduce DB load
        $cache_key = "admin_dashboard_stats_{$branch_id}";
        $cached_data = cache_remember($cache_key, function() use ($conn, $branch_id) {
            $_stats = [
                'total_beds' => 0, 'available_beds' => 0, 'total_doctors' => 0,
                'total_appointments' => 0, 'pending_requests' => 0, 'completed_today' => 0,
                'confirmed_today' => 0, 'cancelled_today' => 0, 'pending_today' => 0
            ];
            $_recent_activities = [];
            $_bed_labels = [];
            $_bed_requests = array_fill(0, 7, 0);
            $_bed_confirmed = array_fill(0, 7, 0);

        // Get hospital_id for this branch
        $stmt = $conn->prepare("SELECT hospital_id FROM hospital_branches WHERE id = ?");
        $stmt->bind_param("i", $branch_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $hospital_id = $row['hospital_id'] ?? 0;
        $stmt->close();
        
        if ($hospital_id) {
            // Get total beds
            $stmt = $conn->prepare("SELECT COUNT(id) as total, SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) as available FROM beds WHERE branch_id = ?");
            $stmt->bind_param("i", $branch_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $bedData = $result->fetch_assoc();
            $_stats['total_beds'] = $bedData['total'] ?? 0;
            $_stats['available_beds'] = $bedData['available'] ?? 0;
            $stmt->close();
            
            // Get total doctors
            $stmt = $conn->prepare("SELECT COUNT(DISTINCT doctor_id) as count FROM hospital_doctor_assoc WHERE hospital_id = ? AND status = 'Active'");
            $stmt->bind_param("i", $hospital_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $_stats['total_doctors'] = $result->fetch_assoc()['count'] ?? 0;
            $stmt->close();
            
            // Get pending bed requests
            $stmt = $conn->prepare("SELECT COUNT(id) as count FROM bookings WHERE branch_id = ? AND booking_type = 'bed' AND status = 'Pending' AND deleted_at IS NULL");
            $stmt->bind_param("i", $branch_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $_stats['pending_requests'] = $result->fetch_assoc()['count'] ?? 0;
            $stmt->close();
            
            // Get appointment stats for today (Optimized single query)
            $stmt = $conn->prepare("
                SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN status = 'Confirmed' THEN 1 ELSE 0 END) as confirmed,
                    SUM(CASE WHEN status = 'Cancelled' THEN 1 ELSE 0 END) as cancelled,
                    SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending
                FROM bookings 
                WHERE branch_id = ? AND booking_type = 'doctor' AND DATE(appointment_date) = ? AND deleted_at IS NULL
            ");
            $today = date('Y-m-d');
            $stmt->bind_param("is", $branch_id, $today);
            $stmt->execute();
            $appt_stats = $stmt->get_result()->fetch_assoc();
            $_stats['total_appointments'] = $appt_stats['total'] ?? 0;
            $_stats['completed_today'] = $appt_stats['completed'] ?? 0;
            $_stats['confirmed_today'] = $appt_stats['confirmed'] ?? 0;
            $_stats['cancelled_today'] = $appt_stats['cancelled'] ?? 0;
            $_stats['pending_today'] = $appt_stats['pending'] ?? 0;
            $stmt->close();

            // Get 7-day Bed Stats (Optimized single query)
            for ($i = 6; $i >= 0; $i--) {
                $date = date('Y-m-d', strtotime("-$i days"));
                $_bed_labels[] = date('d M', strtotime($date));
            }

            $start_date = date('Y-m-d', strtotime("-6 days"));
            $stmt = $conn->prepare("
                SELECT 
                    DATE(created_at) as stat_date,
                    COUNT(*) as total_requests,
                    SUM(CASE WHEN status = 'Confirmed' THEN 1 ELSE 0 END) as confirmed
                FROM bookings 
                WHERE branch_id = ? AND booking_type = 'bed' AND DATE(created_at) >= ? AND deleted_at IS NULL
                GROUP BY DATE(created_at)
                ORDER BY stat_date ASC
            ");
            $stmt->bind_param("is", $branch_id, $start_date);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $raw_data = [];
            while ($row = $result->fetch_assoc()) {
                $raw_data[$row['stat_date']] = $row;
            }
            $stmt->close();

            // Map results back to the 7-day array
            for ($i = 6; $i >= 0; $i--) {
                $date = date('Y-m-d', strtotime("-$i days"));
                $index = 6 - $i;
                if (isset($raw_data[$date])) {
                    $_bed_requests[$index] = (int)$raw_data[$date]['total_requests'];
                    $_bed_confirmed[$index] = (int)$raw_data[$date]['confirmed'];
                }
            }
            
            // Get recent activities - fix column names based on actual table structure
            $stmt = $conn->prepare("
                (SELECT 'appointment' as type, id, user_id as patient_id, status, appointment_date as date, created_at 
                 FROM bookings 
                 WHERE branch_id = ? AND booking_type = 'doctor' AND deleted_at IS NULL ORDER BY created_at DESC LIMIT 5)
                UNION ALL
                (SELECT 'bed_booking' as type, id, user_id as patient_id, status, created_at as date, created_at 
                 FROM bookings WHERE branch_id = ? AND booking_type = 'bed' AND deleted_at IS NULL ORDER BY created_at DESC LIMIT 5)
                ORDER BY created_at DESC LIMIT 10
            ");
            $stmt->bind_param("ii", $branch_id, $branch_id);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $_recent_activities[] = $row;
            }
            $stmt->close();
        }

            return [
                'stats' => $_stats,
                'recent_activities' => $_recent_activities,
                'bed_labels' => $_bed_labels,
                'bed_requests' => $_bed_requests,
                'bed_confirmed' => $_bed_confirmed
            ];
        }, 300); // 5 minute cache

        // Unpack cached data
        $stats = array_merge($stats, $cached_data['stats']);
        $recent_activities = $cached_data['recent_activities'];
        $bed_labels = $cached_data['bed_labels'] ?? [];
        $bed_requests = $cached_data['bed_requests'] ?? array_fill(0, 7, 0);
        $bed_confirmed = $cached_data['bed_confirmed'] ?? array_fill(0, 7, 0);
    }
    
    // Quick actions based on role
    $quick_actions = [
        ['icon' => '🛏️', 'title' => 'নতুন বেড বুকিং', 'link' => 'bed_requests.php?action=new', 'color' => '#3498db'],
        ['icon' => '👨‍⚕️', 'title' => 'ডাক্তার যোগ করুন', 'link' => 'manage_doctors.php?action=add', 'color' => '#2ecc71'],
        ['icon' => '🚑', 'title' => 'অ্যাম্বুলেন্স অনুরোধ', 'link' => 'ambulance_requests.php', 'color' => '#e74c3c'],
        ['icon' => '📅', 'title' => 'ডাক্তার শিডিউল ম্যানেজমেন্ট', 'link' => 'schedules.php', 'color' => '#9b59b6'],
        ['icon' => '🏥', 'title' => 'শাখা পরিচালনা', 'link' => 'branches.php', 'color' => '#f39c12'],
        ['icon' => '📊', 'title' => 'রিপোর্ট', 'link' => 'booking_history.php', 'color' => '#1abc9c'],
    ];
}
?>

<!-- Chart.js for analytics -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
/* Dashboard specific styles */
.dashboard-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    flex-wrap: wrap;
    gap: 15px;
}

.dashboard-header h1 {
    margin: 0;
    color: var(--admin-secondary);
    font-size: 28px;
}

.dashboard-header .welcome-text {
    color: #666;
    font-size: 14px;
}

.dashboard-header .welcome-text strong {
    color: var(--admin-primary);
}

/* Stats Grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
    display: flex;
    align-items: center;
    gap: 20px;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.12);
}

.stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
}

.stat-icon.beds { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
.stat-icon.available { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); }
.stat-icon.doctors { background: linear-gradient(135deg, #fc4a1a 0%, #f7b733 100%); }
.stat-icon.appointments { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
.stat-icon.pending { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
.stat-icon.completed { background: linear-gradient(135deg, #5ee7df 0%, #b490ca 100%); }

.stat-info h3 {
    margin: 0;
    font-size: 28px;
    font-weight: 700;
    color: var(--admin-secondary);
}

.stat-info p {
    margin: 5px 0 0 0;
    color: #888;
    font-size: 14px;
}

/* Quick Actions */
.quick-actions-section {
    margin-bottom: 30px;
}

.section-title {
    font-size: 18px;
    font-weight: 600;
    color: var(--admin-secondary);
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.quick-actions-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 15px;
}

.quick-action-btn {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 20px 15px;
    background: white;
    border-radius: 12px;
    text-decoration: none;
    color: var(--admin-secondary);
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
    transition: all 0.3s ease;
}

.quick-action-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.15);
}

.quick-action-btn .icon {
    width: 50px;
    height: 50px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    margin-bottom: 10px;
    color: white;
}

.quick-action-btn span {
    font-size: 13px;
    font-weight: 600;
    text-align: center;
}

/* Charts Section */
.charts-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.chart-card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
}

.chart-card h3 {
    margin: 0 0 20px 0;
    color: var(--admin-secondary);
    font-size: 16px;
}

/* Recent Activity */
.activity-section {
    margin-bottom: 30px;
}

.activity-list {
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
    overflow: hidden;
}

.activity-item {
    display: flex;
    align-items: center;
    padding: 15px 20px;
    border-bottom: 1px solid #f0f0f0;
    transition: background 0.2s ease;
}

.activity-item:last-child {
    border-bottom: none;
}

.activity-item:hover {
    background: #f8f9fa;
}

.activity-icon {
    width: 45px;
    height: 45px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    margin-right: 15px;
}

.activity-icon.appointment { background: #e3f2fd; }
.activity-icon.bed_booking { background: #fff3e0; }

.activity-content {
    flex-grow: 1;
}

.activity-content h4 {
    margin: 0 0 5px 0;
    font-size: 14px;
    color: var(--admin-secondary);
}

.activity-content p {
    margin: 0;
    font-size: 12px;
    color: #888;
}

.activity-status {
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.status-pending { background: #fff3cd; color: #856404; }
.status-confirmed, .status-Scheduled { background: #d4edda; color: #155724; }
.status-completed { background: #cce5ff; color: #004085; }
.status-cancelled { background: #f8d7da; color: #721c24; }

/* Responsive */
@media (max-width: 768px) {
    .charts-grid {
        grid-template-columns: 1fr;
    }
    
    .stat-card {
        padding: 20px;
    }
    
    .stat-info h3 {
        font-size: 24px;
    }
}

/* No branch assigned state */
.no-branch-message {
    text-align: center;
    padding: 60px 20px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
}

.no-branch-message .icon {
    font-size: 64px;
    margin-bottom: 20px;
}

.no-branch-message h2 {
    color: var(--admin-secondary);
    margin-bottom: 10px;
}

.no-branch-message p {
    color: #888;
    max-width: 400px;
    margin: 0 auto;
}

/* Empty state */
.empty-state {
    text-align: center;
    padding: 40px 20px;
    color: #888;
}

.empty-state .icon {
    font-size: 48px;
    margin-bottom: 15px;
    opacity: 0.5;
}
</style>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        
        <?php if (!$branch_id && in_array($role, ['SuperHospitalAdmin', 'SubHospitalAdmin'])): ?>
            <div class="no-branch-message">
                <div class="icon">🏥</div>
                <h2>শাখা বরাদ্দ করা হয়নি</h2>
                <p>আপনাকে এখনও কোনো হাসপাতালের শাখার দায়িত্বে নিয়োগ দেওয়া হয়নি। অনুগ্রহ করে সিস্টেম অ্যাডমিনের সাথে যোগাযোগ করুন।</p>
            </div>
        <?php else: ?>
            
            <!-- Header -->
            <div class="dashboard-header">
                <div>
                    <h1>📊 ড্যাশবোর্ড</h1>
                    <p class="welcome-text">স্বাগতম, <strong><?= e($user_name) ?></strong>! আপনার শাখার গুরুত্বপূর্ণ তথ্যের ওভারভিউ।</p>
                </div>
                <div>
                    <span style="color: #888; font-size: 14px;">
                        📅 <?= format_datetime(date('Y-m-d H:i:s'), 'd M, Y h:i A') ?>
                    </span>
                </div>
            </div>
            
            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon beds">🛏️</div>
                    <div class="stat-info">
                        <h3><?= $stats['total_beds'] ?></h3>
                        <p>মোট বেড</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon available">✓</div>
                    <div class="stat-info">
                        <h3><?= $stats['available_beds'] ?></h3>
                        <p>খালি বেড</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon doctors">👨‍⚕️</div>
                    <div class="stat-info">
                        <h3><?= $stats['total_doctors'] ?></h3>
                        <p>মোট ডাক্তার</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon appointments">📅</div>
                    <div class="stat-info">
                        <h3><?= $stats['total_appointments'] ?></h3>
                        <p>আজকের অ্যাপয়েন্টমেন্ট</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon pending">⏳</div>
                    <div class="stat-info">
                        <h3><?= $stats['pending_requests'] ?></h3>
                        <p>পেন্ডিং রিকুয়েস্ট</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon completed">✓</div>
                    <div class="stat-info">
                        <h3><?= $stats['completed_today'] ?></h3>
                        <p>আজ সম্পন্ন</p>
                    </div>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <?php if (!empty($quick_actions)): ?>
            <div class="quick-actions-section">
                <h2 class="section-title">⚡ দ্রুত কার্যক্রম</h2>
                <div class="quick-actions-grid">
                    <?php foreach ($quick_actions as $action): ?>
                    <a href="<?= e($action['link']) ?>" class="quick-action-btn">
                        <div class="icon" style="background: <?= e($action['color']) ?>;">
                            <?= e($action['icon']) ?>
                        </div>
                        <span><?= e($action['title']) ?></span>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Charts Section -->
            <div class="charts-grid">
                <div class="chart-card">
                    <h3>📊 বেড রিকুয়েস্ট স্ট্যাটাস (শেষ ৭ দিন)</h3>
                    <canvas id="bedChart" height="250"></canvas>
                </div>
                <div class="chart-card">
                    <h3>📈 আজকের অ্যাপয়েন্টমেন্ট স্ট্যাটাস</h3>
                    <canvas id="appointmentChart" height="250"></canvas>
                </div>
            </div>
            
            <!-- Recent Activity -->
            <div class="activity-section">
                <h2 class="section-title">📋 সাম্প্রতিক কার্যক্রম</h2>
                <?php if (!empty($recent_activities)): ?>
                <div class="activity-list">
                    <?php foreach ($recent_activities as $activity): ?>
                    <div class="activity-item">
                        <div class="activity-icon <?= e($activity['type']) ?>">
                            <?= $activity['type'] === 'appointment' ? '📅' : '🛏️' ?>
                        </div>
                        <div class="activity-content">
                            <h4>
                                <?= $activity['type'] === 'appointment' ? 'অ্যাপয়েন্টমেন্ট' : 'বেড বুকিং' ?>
                                #<?= e($activity['id']) ?>
                            </h4>
                            <p>
                                <?= format_datetime($activity['date'], 'd M, h:i A') ?>
                            </p>
                        </div>
                        <span class="activity-status status-<?= strtolower(e($activity['status'])) ?>">
                            <?= e($activity['status']) ?>
                        </span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="activity-list">
                    <div class="empty-state">
                        <div class="icon">📋</div>
                        <p>কোনো সাম্প্রতিক কার্যক্রম নেই</p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
        <?php endif; ?>
    </section>
</div>

<!-- Initialize Charts -->
<script>
// Bed Usage Chart (Last 7 days)
const bedCtx = document.getElementById('bedChart').getContext('2d');
new Chart(bedCtx, {
    type: 'line',
    data: {
        labels: <?= json_encode($bed_labels) ?>,
        datasets: [{
            label: 'কনফার্মড বেড',
            data: <?= json_encode($bed_confirmed) ?>,
            borderColor: '#667eea',
            backgroundColor: 'rgba(102, 126, 234, 0.1)',
            fill: true,
            tension: 0.4
        }, {
            label: 'মোট বেড রিকুয়েস্ট',
            data: <?= json_encode($bed_requests) ?>,
            borderColor: '#764ba2',
            backgroundColor: 'rgba(118, 75, 162, 0.1)',
            fill: true,
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'top',
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    precision: 0
                }
            }
        }
    }
});

// Appointment Status Chart
const appointmentCtx = document.getElementById('appointmentChart').getContext('2d');
new Chart(appointmentCtx, {
    type: 'doughnut',
    data: {
        labels: ['সম্পন্ন', 'পেন্ডিং', 'নিশ্চিত', 'বাতিল'],
        datasets: [{
            data: [
                <?= $stats['completed_today'] ?>, 
                <?= $stats['pending_today'] ?>, 
                <?= $stats['confirmed_today'] ?>, 
                <?= $stats['cancelled_today'] ?>
            ],
            backgroundColor: [
                '#27ae60', // Completed - Green
                '#f39c12', // Pending - Orange
                '#3498db', // Confirmed - Blue
                '#e74c3c'  // Cancelled - Red
            ]
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'right'
            }
        }
    }
});
</script>

<?php 
$conn->close();
include_once('includes/footer.php'); 
?>
