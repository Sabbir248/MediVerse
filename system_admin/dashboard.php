<?php 
// Error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

include_once('includes/header.php');

// --- Fetch Platform-Wide Statistics ---
$total_patients_stmt = $conn->prepare("SELECT COUNT(id) AS count FROM vw_active_users WHERE role = 'Patient'");
$total_patients_stmt->execute();
$total_patients = $total_patients_stmt->get_result()->fetch_assoc()['count'];

$total_doctors_stmt = $conn->prepare("SELECT COUNT(id) AS count FROM vw_active_users WHERE role = 'Doctor'");
$total_doctors_stmt->execute();
$total_doctors = $total_doctors_stmt->get_result()->fetch_assoc()['count'];

$total_hospitals_stmt = $conn->prepare("SELECT COUNT(id) AS count FROM hospitals WHERE deleted_at IS NULL");
$total_hospitals_stmt->execute();
$total_hospitals = $total_hospitals_stmt->get_result()->fetch_assoc()['count'];

// Additional stats - doctors pending from doctors table (is_verified column)
$pending_doctors_stmt = $conn->prepare("SELECT COUNT(id) AS count FROM doctors WHERE is_verified = 'Pending' AND deleted_at IS NULL");
$pending_doctors_stmt->execute();
$pending_doctors = $pending_doctors_stmt->get_result()->fetch_assoc()['count'];

// Lab technicians pending - check lab_technicians table (status column)
$pending_technicians_stmt = $conn->prepare("SELECT COUNT(id) AS count FROM lab_technicians WHERE status = 'Pending' AND deleted_at IS NULL");
$pending_technicians_stmt->execute();
$pending_technicians = $pending_technicians_stmt->get_result()->fetch_assoc()['count'];

// Pending branches
$pending_branches_stmt = $conn->prepare("SELECT COUNT(id) AS count FROM hospital_branches WHERE status = 'Pending' AND deleted_at IS NULL");
$pending_branches_stmt->execute();
$pending_branches = $pending_branches_stmt->get_result()->fetch_assoc()['count'];

// Pending drivers
$pending_drivers_stmt = $conn->prepare("SELECT COUNT(id) AS count FROM ambulance_drivers WHERE status = 'Pending'");
$pending_drivers_stmt->execute();
$pending_drivers = $pending_drivers_stmt->get_result()->fetch_assoc()['count'];

// Total ambulances
$total_ambulances_stmt = $conn->prepare("SELECT COUNT(id) AS count FROM ambulances WHERE deleted_at IS NULL");
$total_ambulances_stmt->execute();
$total_ambulances = $total_ambulances_stmt->get_result()->fetch_assoc()['count'];

// Total Lab Technicians
$total_technicians_stmt = $conn->prepare("SELECT COUNT(id) AS count FROM vw_active_users WHERE role = 'Technician'");
$total_technicians_stmt->execute();
$total_technicians = $total_technicians_stmt->get_result()->fetch_assoc()['count'];

$total_users_stmt = $conn->prepare("SELECT COUNT(id) AS count FROM vw_active_users");
$total_users_stmt->execute();
$total_users = $total_users_stmt->get_result()->fetch_assoc()['count'];

// Recent registrations
$recent_users_stmt = $conn->prepare("SELECT id, full_name, role, created_at FROM vw_active_users ORDER BY created_at DESC LIMIT 5");
$recent_users_stmt->execute();
$recent_users = $recent_users_stmt->get_result();

// Role distribution for chart
$role_dist_stmt = $conn->prepare("
    SELECT role, COUNT(*) as count 
    FROM users 
    WHERE role IN ('Patient', 'Doctor', 'Technician')
    GROUP BY role
");
$role_dist_stmt->execute();
$role_distribution = $role_dist_stmt->get_result();

?>

<style>
/* System Admin Dashboard Improvements */
.system-admin-dashboard {
    padding: 0;
}

.dashboard-header {
    margin-bottom: 30px;
}

.dashboard-header h1 {
    font-size: 28px;
    color: var(--admin-secondary);
    margin: 0 0 8px 0;
}

.dashboard-header p {
    color: #666;
    margin: 0;
}

.admin-body-container {
    margin: 0;
}

/* Stats Cards */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin-bottom: 30px;
}

@media (max-width: 480px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
}

.stat-card {
    background: var(--admin-white);
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
    display: flex;
    align-items: center;
    gap: 20px;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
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

.stat-icon.patients { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
.stat-icon.doctors { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
.stat-icon.hospitals { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
.stat-icon.appointments { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); }
.stat-icon.pending-doctors { background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); }
.stat-icon.pending-techs { background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%); }
.stat-icon.pending-branches { background: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%); }
.stat-icon.pending-drivers { background: linear-gradient(135deg, #ffecd2 0%, #fcb69f 100%); }
.stat-icon.total-users { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
.stat-icon.ambulances { background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%); }
.stat-icon.technicians { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }

.stat-info h3 {
    margin: 0;
    font-size: 32px;
    font-weight: 700;
    color: var(--admin-secondary);
}

.stat-info h4 {
    margin: 0 0 5px 0;
    font-size: 14px;
    color: #666;
    font-weight: 500;
}

/* Charts Section */
.charts-section {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.chart-card {
    background: var(--admin-white);
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
}

.chart-card h3 {
    margin: 0 0 20px 0;
    color: var(--admin-secondary);
    font-size: 18px;
}

.chart-container {
    position: relative;
    height: 250px;
}

/* Quick Actions */
.quick-actions {
    background: var(--admin-white);
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
    margin-bottom: 30px;
}

.quick-actions h3 {
    margin: 0 0 20px 0;
    color: var(--admin-secondary);
    font-size: 18px;
}

.actions-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 15px;
}

.action-btn {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 20px 15px;
    background: linear-gradient(135deg, #f5f7fa 0%, #e4e8eb 100%);
    border: none;
    border-radius: 10px;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
    color: var(--admin-secondary);
}

.action-btn:hover {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    transform: translateY(-3px);
}

.action-btn i {
    font-size: 28px;
    margin-bottom: 10px;
}

.action-btn span {
    font-size: 14px;
    font-weight: 600;
}

/* Recent Activity */
.recent-activity {
    background: var(--admin-white);
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
}

.recent-activity h3 {
    margin: 0 0 20px 0;
    color: var(--admin-secondary);
    font-size: 18px;
}

.activity-list {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.activity-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 10px;
    transition: background 0.3s ease;
}

.activity-item:hover {
    background: #e9ecef;
}

.activity-avatar {
    width: 45px;
    height: 45px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    color: white;
    font-size: 18px;
}

.activity-avatar.patient { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
.activity-avatar.doctor { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
.activity-avatar.technician { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
.activity-avatar.admin { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); }
.activity-avatar.lab-technician { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }

.activity-info {
    flex-grow: 1;
}

.activity-info strong {
    color: var(--admin-secondary);
    display: block;
}

.activity-info span {
    font-size: 13px;
    color: #666;
}

.activity-time {
    font-size: 12px;
    color: #999;
}

/* Responsive Design */
@media (max-width: 992px) {
    .charts-section {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .admin-content {
        padding: 15px;
    }

    .dashboard-header h1 {
        font-size: 24px;
    }

    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 15px;
    }

    .stat-card {
        padding: 20px;
        flex-direction: column;
        text-align: center;
    }

    .stat-icon {
        width: 50px;
        height: 50px;
        font-size: 24px;
    }

    .stat-info h3 {
        font-size: 28px;
    }

    .stat-info h4 {
        font-size: 13px;
    }

    .charts-section {
        grid-template-columns: 1fr;
    }

    .chart-container {
        height: 200px;
    }

    .actions-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 480px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }

    .actions-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .activity-item {
        flex-direction: column;
        text-align: center;
    }
}
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    
    <section class="admin-content">
        <div class="dashboard-header">
            <h1>সিস্টেম ওভারভিউ</h1>
            <p>সম্পূর্ণ MediVerse প্ল্যাটফর্মের রিয়েল-টাইম পরিসংখ্যান।</p>
        </div>
        
        <!-- Platform Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon patients">👥</div>
                <div class="stat-info">
                    <h3><?= number_format($total_patients) ?></h3>
                    <h4>মোট রোগী</h4>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon doctors">🩺</div>
                <div class="stat-info">
                    <h3><?= number_format($total_doctors) ?></h3>
                    <h4>মোট ডাক্তার</h4>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon technicians">🔬</div>
                <div class="stat-info">
                    <h3><?= number_format($total_technicians) ?></h3>
                    <h4>মোট টেকনিশিয়ান</h4>
                </div>
            </div>
             <div class="stat-card">
                <div class="stat-icon ambulances">🚐</div>
                <div class="stat-info">
                    <h3><?= number_format($total_ambulances) ?></h3>
                    <h4>মোট অ্যাম্বুলেন্স</h4>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon hospitals">🏥</div>
                <div class="stat-info">
                    <h3><?= number_format($total_hospitals) ?></h3>
                    <h4>মোট হাসপাতাল</h4>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon pending-doctors">⏳</div>
                <div class="stat-info">
                    <h3><?= number_format($pending_doctors) ?></h3>
                    <h4>পেন্ডিং ডাক্তার</h4>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon pending-techs">🔬</div>
                <div class="stat-info">
                    <h3><?= number_format($pending_technicians) ?></h3>
                    <h4>পেন্ডিং টেকনিশিয়ান</h4>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon pending-branches">🏢</div>
                <div class="stat-info">
                    <h3><?= number_format($pending_branches) ?></h3>
                    <h4>পেন্ডিং শাখা</h4>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon pending-drivers">🚑</div>
                <div class="stat-info">
                    <h3><?= number_format($pending_drivers) ?></h3>
                    <h4>পেন্ডিং ড্রাইভার</h4>
                </div>
            </div>
           
            <div class="stat-card">
                <div class="stat-icon total-users">👤</div>
                <div class="stat-info">
                    <h3><?= number_format($total_users) ?></h3>
                    <h4>মোট ব্যবহারকারী</h4>
                </div>
            </div>
        </div>

        <!-- Charts Section -->
        <div class="charts-section">
            <div class="chart-card">
                <h3>ব্যবহারকারী বন্টন</h3>
                <div class="chart-container">
                    <canvas id="usersChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <h3>⚡ দ্রুত কার্যক্রম</h3>
            <div class="actions-grid">
                <a href="doctor_verification.php" class="action-btn">
                    <span>🩺</span>
                    <span>ডাক্তার ভেরিফাই</span>
                </a>
                <a href="technician_verification.php" class="action-btn">
                    <span>🔬</span>
                    <span>টেকনিশিয়ান ভেরিফাই</span>
                </a>
                <a href="driver_verification.php" class="action-btn">
                    <span>🚑</span>
                    <span>ড্রাইভার ভেরিফাই</span>
                </a>
                <a href="branch_requests.php" class="action-btn">
                    <span>🏢</span>
                    <span>শাখার আবেদন</span>
                </a>
                <a href="hospitals.php" class="action-btn">
                    <span>🏥</span>
                    <span>হাসপাতাল</span>
                </a>
                <a href="users.php" class="action-btn">
                    <span>👥</span>
                    <span>ব্যবহারকারী</span>
                </a>
                <a href="../admin/profile.php" class="action-btn">
                    <span>⚙️</span>
                    <span>সেটিংস</span>
                </a>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="recent-activity">
            <h3>📋 সাম্প্রতিক নিবন্ধন</h3>
            <div class="activity-list">
                <?php while($user = $recent_users->fetch_assoc()): ?>
                <div class="activity-item">
                    <div class="activity-avatar <?= strtolower(str_replace('_', '-', $user['role'])) ?>">
                        <?= mb_substr($user['full_name'], 0, 1) ?>
                    </div>
                    <div class="activity-info">
                        <strong><?= htmlspecialchars($user['full_name']) ?></strong>
                        <span>
                            <?php 
                            $role_labels = [
                                'Patient' => 'রোগী',
                                'Doctor' => 'ডাক্তার',
                                'Lab_Technician' => 'ল্যাব টেকনিশিয়ান',
                                'SystemAdmin' => 'সিস্টেম অ্যাডমিন',
                                'HospitalAdmin' => 'হাসপাতাল অ্যাডমিন'
                            ];
                            echo $role_labels[$user['role']] ?? $user['role'];
                            ?>
                             নিবন্ধিত হয়েছেন
                        </span>
                    </div>
                    <div class="activity-time">
                        <?= time_ago($user['created_at']) ?>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </section>
</div>

<script>

// Users Distribution Chart
const usersCtx = document.getElementById('usersChart').getContext('2d');
new Chart(usersCtx, {
    type: 'doughnut',
    data: {
        labels: ['রোগী', 'ডাক্তার', 'টেকনিশিয়ান'],
        datasets: [{
            data: [<?php 
                $role_distribution->data_seek(0);
                $data = [];
                while($row = $role_distribution->fetch_assoc()) {
                    $data[$row['role']] = $row['count'];
                }
                echo ($data['Patient'] ?? 0) . ', ' . ($data['Doctor'] ?? 0) . ', ' . ($data['Technician'] ?? 0);
            ?>],
            backgroundColor: [
                '#667eea',
                '#f5576c',
                '#4facfe'
            ],
            borderWidth: 0,
            hoverOffset: 10
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    padding: 20,
                    usePointStyle: true
                }
            }
        },
        cutout: '60%'
    }
});
</script>
    </section>
</div>

<?php 
$conn->close();
include_once('includes/footer.php'); 
?>
