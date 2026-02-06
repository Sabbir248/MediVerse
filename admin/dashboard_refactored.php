<?php 
/**
 * Admin Dashboard - Refactored Version
 * MediVerse Project
 * 
 * This file demonstrates standardized query patterns.
 * Original: admin/dashboard.php
 */

include_once('../includes/header.php');
include_once('../includes/database.php');
include_once('../includes/Model.php');
include_once('../includes/cache.php');
include_once('../includes/logger.php');

$role = $_SESSION['admin_user_role'];
$branch_id = $_SESSION['admin_current_branch_id'] ?? ($_SESSION['admin_branch_id'] ?? null);
$user_id = $_SESSION['admin_user_id'];

// Initialize database
$db = Database::getInstance();

// Initialize models
$bedModel = model('Bed');
$doctorModel = model('Doctor');

// Initialize stats array
$stats = [
    'total_beds' => 0,
    'total_doctors' => 0,
    'total_requests' => 0
];

if ($role === 'SuperHospitalAdmin' || $role === 'SubHospitalAdmin') {
    if ($branch_id) {
        // OPTIMIZATION 1: Get hospital_id in a single query
        $hospital_id = $db->table('hospital_branches')
            ->select('hospital_id')
            ->where('id', $branch_id)
            ->first()['hospital_id'] ?? 0;
        
        if ($hospital_id) {
            // OPTIMIZATION 2: Cache hospital stats for 5 minutes
            $cacheKey = 'hospital_' . $hospital_id . '_stats';
            $stats = cache_remember($cacheKey, function() use ($db, $branch_id, $hospital_id) {
                // OPTIMIZATION 3: Combine multiple COUNT queries into single query
                $sql = "SELECT 
                    (SELECT COUNT(id) FROM beds WHERE branch_id = ?) as total_beds,
                    (SELECT COUNT(DISTINCT doctor_id) FROM hospital_doctor_assoc WHERE hospital_id = ? AND status = 'Active') as total_doctors,
                    (SELECT COUNT(id) FROM bed_bookings WHERE branch_id = ? AND status = 'Pending' AND booking_type = 'bed') as total_requests";
                
                $stmt = $db->getConnection()->prepare($sql);
                $stmt->bind_param("iii", $branch_id, $hospital_id, $branch_id);
                $stmt->execute();
                $result = $stmt->get_result()->fetch_assoc();
                
                return [
                    'total_beds' => (int)$result['total_beds'],
                    'total_doctors' => (int)$result['total_doctors'],
                    'total_requests' => (int)$result['total_requests']
                ];
            }, 300); // Cache for 5 minutes
            
            // Also demonstrate using Model layer
            // $stats['total_beds'] = $bedModel->count('branch_id', $branch_id);
            // $stats['total_doctors'] = $doctorModel->count('hospital_id', $hospital_id);
        }
    }
}
?>

<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>ড্যাশবোর্ড</h1>
        <p>আপনার শাখার গুরুত্বপূর্ণ তথ্যের ওভারভিউ।</p>
        
        <?php if (!$branch_id && in_array($role, ['SuperHospitalAdmin', 'SubHospitalAdmin'])): ?>
            <div class="error-msg">
                আপনাকে এখনও কোনো শাখার দায়িত্বে নিয়োগ দেওয়া হয়নি। অনুগ্রহ করে সিস্টেম অ্যাডমিনের সাথে যোগাযোগ করুন।
            </div>
        <?php else: ?>
            <div class="stats-grid">
                <div class="stat-card">
                    <h4>মোট বেড (আপনার শাখায়)</h4>
                    <p><?= $stats['total_beds'] ?></p>
                </div>
                <div class="stat-card">
                    <h4>মোট ডাক্তার (আপনার হাসপাতালে)</h4>
                    <p><?= $stats['total_doctors'] ?></p>
                </div>
                <div class="stat-card">
                    <h4>পেন্ডিং বেড রিকুয়েস্ট</h4>
                    <p><?= $stats['total_requests'] ?></p>
                </div>
            </div>

            <div class="table-container">
                <h3>সাম্প্রতিক কার্যক্রম</h3>
                <p>ভবিষ্যতে এখানে সাম্প্রতিক অ্যাপয়েন্টমেন্ট, নতুন স্টাফ বা অন্যান্য কার্যক্রমের একটি সংক্ষিপ্ত তালিকা দেখানো যেতে পারে।</p>
                
                <?php
                // Example: Using Model layer for recent activities
                $recentAppointments = cache_remember('recent_appointments_' . $branch_id, function() use ($db, $branch_id) {
                    return $db->table('bookings')
                        ->where('branch_id', $branch_id)
                        ->where('booking_type', 'bed')
                        ->orderBy('created_at', 'DESC')
                        ->limit(5)
                        ->get();
                }, 60); // Cache for 1 minute
                
                if (!empty($recentAppointments)):
                ?>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>তারিখ</th>
                            <th>ধরন</th>
                            <th>স্ট্যাটাস</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentAppointments as $booking): ?>
                        <tr>
                            <td><?= format_date($booking['created_at']) ?></td>
                            <td><?= e($booking['type'] ?? 'Bed Booking') ?></td>
                            <td>
                                <span class="status-badge status-<?= strtolower($booking['status']) ?>">
                                    <?= e($booking['status']) ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php 
// Cleanup is handled by the database class destructor
include_once('includes/footer.php'); 
?>

<style>
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}
.stat-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 25px;
    border-radius: 12px;
    text-align: center;
}
.stat-card h4 {
    margin: 0 0 10px;
    font-size: 14px;
    opacity: 0.9;
}
.stat-card p {
    margin: 0;
    font-size: 36px;
    font-weight: bold;
}
.admin-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}
.admin-table th, .admin-table td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #eee;
}
.admin-table th {
    background: #f8f9fa;
    font-weight: 600;
}
.status-badge {
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}
.status-pending {
    background: #fff3cd;
    color: #856404;
}
.status-approved {
    background: #d4edda;
    color: #155724;
}
.status-rejected {
    background: #f8d7da;
    color: #721c24;
}
</style>
