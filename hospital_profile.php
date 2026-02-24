<?php
define('BASE_PATH', __DIR__ . '/');
include_once(BASE_PATH . 'includes/db_config.php');
include_once(BASE_PATH . 'includes/header.php');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) { 
    echo "<p class='container'>Invalid Hospital ID provided.</p>"; 
    include_once(BASE_PATH . 'includes/footer.php'); 
    exit();
}
$id = (int)$_GET['id'];

// Check if id is a branch_id or hospital_id
$stmt_check = $conn->prepare("SELECT id, hospital_id FROM hospital_branches WHERE id = ? AND status = 'Active'");
$stmt_check->bind_param("i", $id);
$stmt_check->execute();
$check_result = $stmt_check->get_result();
if ($check_result->num_rows > 0) {
    $branch_row = $check_result->fetch_assoc();
    $branch_id = $branch_row['id'];
    $hospital_id = $branch_row['hospital_id'];
} else {
    $hospital_id = $id;
    $stmt_main = $conn->prepare("SELECT id FROM hospital_branches WHERE hospital_id = ? AND is_main_branch = 1 AND status = 'Active' LIMIT 1");
    $stmt_main->bind_param("i", $hospital_id);
    $stmt_main->execute();
    $main_result = $stmt_main->get_result();
    if ($main_result->num_rows > 0) {
        $main_row = $main_result->fetch_assoc();
        $branch_id = $main_row['id'];
    } else {
        echo "<p class='container'>Hospital not found or is not active.</p>"; include_once(BASE_PATH . 'includes/footer.php'); exit();
    }
    $stmt_main->close();
}
$stmt_check->close();

// --- SQL to fetch hospital details ---
$sql_hospital = "SELECT v.hospital_name AS name, v.hospital_type, v.branch_id, v.address, v.hotline, v.avg_rating FROM v_hospital_details v WHERE v.branch_id = ?";
$stmt_hosp = $conn->prepare($sql_hospital); $stmt_hosp->bind_param("i", $branch_id); $stmt_hosp->execute();
$hospital = $stmt_hosp->get_result()->fetch_assoc();
if (!$hospital) { echo "<p class='container'>Hospital not found or is not active.</p>"; include_once(BASE_PATH . 'includes/footer.php'); exit(); }

// --- SQL to fetch doctors ---
// --- SQL to fetch doctors ---
$sql_doctors = "
    SELECT d.id, u.full_name, s.name_bn AS specialization, d.qualifications, u.profile_image,
    AVG(r.rating) AS avg_rating,
    COUNT(r.id) AS total_reviews
    FROM doctors d
    JOIN users u ON d.user_id = u.id
    JOIN specializations s ON d.specialization_id = s.id
    JOIN doctor_schedules ds ON d.id = ds.doctor_id
    JOIN hospital_branches hb ON ds.branch_id = hb.id
    LEFT JOIN ratings r ON d.id = r.rateable_id AND r.rateable_type = 'Doctor'
    WHERE hb.id = ? AND d.is_verified = 'Verified' AND hb.status = 'Active'
    GROUP BY d.id
    LIMIT 12
";
$stmt_docs = $conn->prepare($sql_doctors); $stmt_docs->bind_param("i", $branch_id); $stmt_docs->execute();
$doctors_result = $stmt_docs->get_result();

// --- SQL to fetch specializations ---
$sql_specs = "SELECT DISTINCT s.id, s.name_bn FROM specializations s JOIN doctors d ON s.id = d.specialization_id JOIN doctor_schedules ds ON d.id = ds.doctor_id JOIN hospital_branches hb ON ds.branch_id = hb.id WHERE hb.id = ? AND d.is_verified = 'Verified' AND hb.status = 'Active' ORDER BY s.name_bn ASC";
$stmt_specs = $conn->prepare($sql_specs); $stmt_specs->bind_param("i", $branch_id); $stmt_specs->execute();
$specializations = $stmt_specs->get_result();

// --- SQL to fetch reviews ---
$sql_reviews = "SELECT r.rating, r.comment, u.full_name AS reviewer_name, r.created_at FROM vw_active_ratings r LEFT JOIN users u ON r.user_id = u.id WHERE r.rateable_id = ? AND r.rateable_type = 'Branch' AND r.comment IS NOT NULL AND r.comment != '' ORDER BY r.created_at DESC LIMIT 10";
$stmt_reviews = $conn->prepare($sql_reviews); $stmt_reviews->bind_param("i", $hospital['branch_id']); $stmt_reviews->execute();
$reviews_result = $stmt_reviews->get_result();

// Statistics
$total_doctors = $doctors_result->num_rows;
$total_reviews_count = $reviews_result->num_rows;

// --- SQL to fetch branch availability ---
$sql_availability = "SELECT day_of_week, is_open, opening_time, closing_time, is_24_hours FROM branch_availability WHERE branch_id = ? ORDER BY FIELD(day_of_week, 'Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday')";
$stmt_av = $conn->prepare($sql_availability);
$stmt_av->bind_param("i", $branch_id);
$stmt_av->execute();
$availability_result = $stmt_av->get_result();
$availability = [];
while ($row = $availability_result->fetch_assoc()) {
    $availability[$row['day_of_week']] = $row;
}

// Logic to check if open now
$is_open_now = false;
$current_day = date('l');
$current_time = date('H:i:s');

if (isset($availability[$current_day])) {
    $today_av = $availability[$current_day];
    if ($today_av['is_24_hours']) {
        $is_open_now = true;
    } elseif ($today_av['is_open']) {
        if ($current_time >= $today_av['opening_time'] && $current_time <= $today_av['closing_time']) {
            $is_open_now = true;
        }
    }
}

// --- SQL to fetch branch services ---
$sql_services = "SELECT hs.service_name, hs.service_name_bn, hs.icon, bs.is_24x7, bs.notes 
                 FROM branch_services bs 
                 JOIN hospital_services hs ON bs.service_id = hs.id 
                 WHERE bs.branch_id = ?";
$stmt_services = $conn->prepare($sql_services);
$stmt_services->bind_param("i", $branch_id);
$stmt_services->execute();
$services_result = $stmt_services->get_result();
$branch_services = $services_result->fetch_all(MYSQLI_ASSOC);
?>


<style>
/* Hospital Profile Styles */
.hospital-profile {
    background: linear-gradient(135deg, #f5f7fa 0%, #e4e8ec 100%);
    min-height: 100vh;
    padding: 40px 20px;
}

.hospital-header-card {
    background: #fff;
    border-radius: 20px;
    padding: 40px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
    margin-bottom: 40px;
    position: relative;
    overflow: hidden;
}

.hospital-header-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 8px;
    background: linear-gradient(90deg, #10b981, #3b82f6);
}

.status-badge-live {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 16px;
    border-radius: 50px;
    font-size: 14px;
    font-weight: 700;
    margin-bottom: 20px;
}

.status-badge-live.open {
    background: #ecfdf5;
    color: #10b981;
    border: 1px solid #10b981;
}

.status-badge-live.closed {
    background: #fef2f2;
    color: #ef4444;
    border: 1px solid #ef4444;
}

.pulse-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: currentColor;
    animation: pulse-live 2s infinite;
}

@keyframes pulse-live {
    0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
    70% { transform: scale(1); box-shadow: 0 0 0 10px rgba(16, 185, 129, 0); }
    100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
}

.schedule-card {
    background: #fff;
    border-radius: 16px;
    padding: 25px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
    margin-top: 30px;
}

.services-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 15px;
    margin-top: 20px;
}

.service-item {
    background: #fff;
    padding: 15px;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    display: flex;
    align-items: center;
    gap: 12px;
    transition: all 0.3s ease;
}

.service-item:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
    border-color: #10b981;
}

.service-icon {
    font-size: 20px;
    color: #10b981;
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f0fdf4;
    border-radius: 10px;
}

.service-info h4 {
    margin: 0;
    font-size: 15px;
    color: #334155;
    font-weight: 600;
}

.service-badge {
    font-size: 10px;
    padding: 2px 6px;
    border-radius: 4px;
    background: #3b82f6;
    color: #fff;
    margin-left: 5px;
    vertical-align: middle;
}

.schedule-grid {
    display: grid;
    gap: 12px;
}

.schedule-row {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px solid #f1f5f9;
}

.schedule-row:last-child { border-bottom: none; }

.schedule-day { font-weight: 600; color: #475569; }
.schedule-time { color: #64748b; }
.schedule-row.today { background: #f8fafc; border-radius: 8px; padding: 10px; margin: 0 -10px; }
.schedule-row.today .schedule-day { color: #3b82f6; }

    background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
}

.hospital-type-badge {
    display: inline-flex;
    align-items: center;
    padding: 8px 16px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 15px;
}

.hospital-type-badge.government {
    background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
    color: #fff;
}

.hospital-type-badge.private {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
}

.hospital-title {
    font-size: 32px;
    font-weight: 700;
    color: #2c3e50;
    margin: 0 0 15px 0;
}

.hospital-address {
    font-size: 16px;
    color: #7f8c8d;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.hospital-meta {
    display: flex;
    gap: 30px;
    flex-wrap: wrap;
}

.hospital-meta-item {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 10px 20px;
    background: #f8f9fa;
    border-radius: 10px;
    font-weight: 600;
    color: #2c3e50;
}

.hospital-meta-item.rating {
    background: linear-gradient(135deg, #fff3cd 0%, #ffeeba 100%);
    color: #856404;
}

/* Section Titles */
.section-header {
    text-align: center;
    margin-bottom: 40px;
}

.section-header h2 {
    font-size: 28px;
    color: #2c3e50;
    margin: 0 0 10px 0;
}

.section-header p {
    color: #7f8c8d;
    margin: 0;
}

/* Doctors Grid */
.doctors-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 25px;
    margin-bottom: 50px;
}

.doctor-card {
    background: #fff;
    border-radius: 16px;
    padding: 25px;
    text-align: center;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
    transition: all 0.3s ease;
    text-decoration: none;
    color: inherit;
    display: block;
}

.doctor-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
}

.doctor-avatar {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    margin: 0 auto 20px;
    overflow: hidden;
    border: 4px solid #667eea;
}

.doctor-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.doctor-name {
    font-size: 18px;
    font-weight: 700;
    color: #2c3e50;
    margin: 0 0 8px 0;
}

.doctor-specialty {
    font-size: 14px;
    color: #667eea;
    font-weight: 600;
    margin-bottom: 10px;
}

.doctor-rating {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    color: #f39c12;
    font-weight: 600;
}

.doctor-rating span {
    color: #7f8c8d;
    font-weight: normal;
    font-size: 13px;
}

/* Specializations */
.spec-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    justify-content: center;
    margin-bottom: 40px;
}

.spec-tag {
    padding: 8px 16px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 500;
}

/* Reviews Section */
.reviews-section {
    background: #fff;
    border-radius: 20px;
    padding: 40px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
}

.reviews-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    flex-wrap: wrap;
    gap: 20px;
}

.reviews-header h2 {
    font-size: 24px;
    color: #2c3e50;
    margin: 0;
}

.review-form-card {
    background: #f8f9fa;
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 30px;
}

.review-form-card h4 {
    margin: 0 0 20px 0;
    color: #2c3e50;
}

.review-form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 15px;
}

.review-form-group {
    display: flex;
    flex-direction: column;
}

.review-form-group label {
    font-weight: 600;
    color: #34495e;
    margin-bottom: 8px;
    font-size: 14px;
}

.review-form-group input,
.review-form-group textarea {
    padding: 12px 16px;
    border: 2px solid #e0e0e0;
    border-radius: 10px;
    font-size: 15px;
    transition: all 0.3s ease;
    background: #fff;
}

.review-form-group input:focus,
.review-form-group textarea:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
}

.star-rating {
    display: flex;
    gap: 5px;
    flex-direction: row-reverse;
    justify-content: flex-end;
}

.star-rating input {
    display: none;
}

.star-rating label {
    font-size: 28px;
    color: #e0e0e0;
    cursor: pointer;
    transition: all 0.2s ease;
}

.star-rating label:hover,
.star-rating label:hover ~ label,
.star-rating input:checked ~ label {
    color: #f39c12;
}

.submit-btn {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
    border: none;
    padding: 14px 28px;
    border-radius: 10px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
}

.submit-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
}

.reviews-list {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.review-item {
    display: flex;
    gap: 20px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 12px;
    transition: all 0.3s ease;
}

.review-item:hover {
    background: #f0f2f5;
}

.reviewer-avatar {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    font-weight: 700;
    flex-shrink: 0;
}

.review-content {
    flex: 1;
}

.review-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 8px;
    flex-wrap: wrap;
    gap: 10px;
}

.reviewer-name {
    font-weight: 700;
    color: #2c3e50;
}

.review-date {
    font-size: 13px;
    color: #95a5a6;
}

.review-stars {
    color: #f39c12;
    font-size: 14px;
    margin-bottom: 10px;
}

.review-comment {
    color: #5a6c7d;
    line-height: 1.6;
    margin: 0;
}

/* Alert Messages */
.alert {
    padding: 16px 20px;
    border-radius: 10px;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    gap: 12px;
}

.alert-success {
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    color: #155724;
    border: 1px solid #b1dfbb;
}

.alert-error {
    background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
    color: #721c24;
    border: 1px solid #f5c6cb;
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
}

.empty-state h3 {
    margin: 0 0 10px;
    color: #7f8c8d;
}

/* Login Prompt */
.login-prompt {
    background: linear-gradient(135deg, #fff3cd 0%, #ffeeba 100%);
    border: 1px solid #ffc107;
    border-radius: 12px;
    padding: 20px;
    text-align: center;
    color: #856404;
}

.login-prompt a {
    color: #667eea;
    font-weight: 600;
    text-decoration: none;
}

.login-prompt a:hover {
    text-decoration: underline;
}

/* Responsive */
@media (max-width: 768px) {
    .hospital-title {
        font-size: 24px;
    }
    
    .hospital-meta {
        flex-direction: column;
        gap: 10px;
    }
    
    .review-form-row {
        grid-template-columns: 1fr;
    }
    
    .doctors-grid {
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    }
}
</style>

<div class="hospital-profile">
    <div class="container">
        <!-- Hospital Header -->
        <div class="hospital-header-card">
            <?php if ($is_open_now): ?>
                <div class="status-badge-live open">
                    <span class="pulse-dot"></span>
                    সবকিছু খোলা আছে
                </div>
            <?php else: ?>
                <div class="status-badge-live closed">
                    বন্ধ আছে
                </div>
            <?php endif; ?>

            <span class="hospital-type-badge <?= strtolower($hospital['hospital_type']) ?>">
                <?= $hospital['hospital_type'] === 'Government' ? '🏥 সরকারি' : '🏥 বেসরকারি' ?>
            </span>
            <h1 class="hospital-title"><?= htmlspecialchars($hospital['name']) ?></h1>
            <p class="hospital-address">📍 <?= htmlspecialchars($hospital['address'] ?? 'N/A') ?></p>
            <div class="hospital-meta" style="margin-bottom: 30px;">
                <div class="hospital-meta-item rating">
                    ⭐ <?= $hospital['avg_rating'] ? number_format($hospital['avg_rating'], 1) : 'N/A' ?> (<?= $total_reviews_count ?> রিভিউ)
                </div>
                <div class="hospital-meta-item">
                    📞 <?= htmlspecialchars($hospital['hotline'] ?? 'N/A') ?>
                </div>
                <div class="hospital-meta-item">
                    👨‍⚕️ <?= $total_doctors ?> জন ডাক্তার
                </div>
            </div>

            <!-- Ambulance Booking Button -->
            <div style="margin-top: 20px;">
                <a href="book_ambulance_v2.php?branch_id=<?= $branch_id ?>" 
                   style="display: inline-flex; align-items: center; gap: 10px; padding: 14px 28px; 
                          background: linear-gradient(135deg, #e74c3c, #c0392b); color: white; 
                          border-radius: 12px; text-decoration: none; font-weight: 700; font-size: 16px;
                          box-shadow: 0 8px 25px rgba(231, 76, 60, 0.3); transition: all 0.3s ease;"
                   onmouseover="this.style.transform='translateY(-3px)'; this.style.boxShadow='0 12px 35px rgba(231, 76, 60, 0.4)'"
                   onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 8px 25px rgba(231, 76, 60, 0.3)'">
                    🚑 অ্যাম্বুলেন্স বুক করুন
                </a>
            </div>

            <!-- Operating Hours -->
            <div class="schedule-card">
                <h3 style="margin: 0 0 15px 0; font-size: 18px; color: #2c3e50;">🕒 সেবার সময়সূচী</h3>
                <div class="schedule-grid">
                    <?php 
                    $days = ['Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
                    $bn_days = ['শনিবার', 'রবিবার', 'সোমবার', 'মঙ্গলবার', 'বুধবার', 'বৃহস্পতিবার', 'শুক্রবার'];
                    foreach ($days as $index => $day): 
                        $day_av = $availability[$day] ?? null;
                        $is_today = ($day === date('l'));
                    ?>
                        <div class="schedule-row <?= $is_today ? 'today' : '' ?>">
                            <span class="schedule-day"><?= $bn_days[$index] ?></span>
                            <span class="schedule-time">
                                <?php 
                                if (!$day_av) echo 'বন্ধ';
                                elseif ($day_av['is_24_hours']) echo '২৪ ঘণ্টা খোলা';
                                elseif (!$day_av['is_open']) echo 'বন্ধ';
                                else echo date("g:i A", strtotime($day_av['opening_time'])) . ' - ' . date("g:i A", strtotime($day_av['closing_time']));
                                ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Services List -->
            <?php if (!empty($branch_services)): ?>
            <div class="services-card" style="margin-top: 30px; background: #fff; border-radius: 20px; padding: 30px; box-shadow: 0 5px 25px rgba(0,0,0,0.05);">
                <h3 style="margin: 0 0 20px 0; font-size: 20px; color: #2c3e50; border-bottom: 2px solid #f1f5f9; padding-bottom: 10px;">🛠️ আমাদের সেবাসমূহ</h3>
                <div class="services-grid">
                    <?php foreach ($branch_services as $service): ?>
                        <div class="service-item">
                            <div class="service-icon">
                                <i class="fas <?= htmlspecialchars($service['icon'] ?? 'fa-check-circle') ?>"></i>
                            </div>
                            <div class="service-info">
                                <h4>
                                    <?= htmlspecialchars($service['service_name_bn'] ?? $service['service_name']) ?>
                                    <?php if ($service['is_24x7']): ?>
                                        <span class="service-badge">২৪/৭</span>
                                    <?php endif; ?>
                                </h4>
                                <?php if ($service['notes']): ?>
                                    <small style="color: #64748b; font-size: 11px;"><?= htmlspecialchars($service['notes']) ?></small>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Specializations -->
        <?php if($specializations && $specializations->num_rows > 0): ?>
        <div class="section-header">
            <h2>বিশেষজ্ঞতা</h2>
        </div>
        <div class="spec-tags">
            <?php while($spec = $specializations->fetch_assoc()): ?>
                <span class="spec-tag"><?= htmlspecialchars($spec['name_bn']) ?></span>
            <?php endwhile; ?>
        </div>
        <?php endif; ?>

        <!-- Doctors Grid -->
        <div class="section-header">
            <h2>এই হাসপাতালের বিশেষজ্ঞ ডাক্তারগণ</h2>
            <p><?= $total_doctors ?> জন ডাক্তার এই হাসপাতালে সেবা প্রদান করেন</p>
        </div>
        
        <?php if($doctors_result && $doctors_result->num_rows > 0): ?>
            <div class="doctors-grid">
                <?php while($doc = $doctors_result->fetch_assoc()): ?>
                    <a href="doctor_profile.php?id=<?= $doc['id'] ?>" class="doctor-card">
                        <div class="doctor-avatar">
                            <?php 
                            $profile_path = $doc['profile_image'] ?? '';
                            // Check multiple possible locations for the profile image
                            $found = false;
                            if (!empty($profile_path)) {
                                if (file_exists($profile_path)) {
                                    $found = true;
                                } else if (file_exists('uploads/users/' . $profile_path)) {
                                    $profile_path = 'uploads/users/' . $profile_path;
                                    $found = true;
                                } else if (file_exists('uploads/profile_pics/' . $profile_path)) {
                                    $profile_path = 'uploads/profile_pics/' . $profile_path;
                                    $found = true;
                                }
                            }
                            if ($found): ?>
                                <img src="<?= htmlspecialchars($profile_path) ?>" alt="<?= htmlspecialchars($doc['full_name']) ?>">
                            <?php else: ?>
                                <img src="https://i.ibb.co/L1b1sDS/default-doctor-avatar.png" alt="<?= htmlspecialchars($doc['full_name']) ?>">
                            <?php endif; ?>
                        </div>
                        <h3 class="doctor-name"><?= htmlspecialchars($doc['full_name']) ?></h3>
                        <p class="doctor-specialty"><?= htmlspecialchars($doc['specialization']) ?></p>
                        <div class="doctor-rating">
                            ⭐ <?= $doc['avg_rating'] ? number_format($doc['avg_rating'], 1) : 'N/A' ?>
                            <span>(<?= $doc['total_reviews'] ?> রিভিউ)</span>
                        </div>
                    </a>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">👨‍⚕️</div>
                <h3>কোনো ডাক্তার পাওয়া যায়নি</h3>
                <p>এই হাসপাতালে এখনো কোনো ডাক্তার নিবন্ধিত নেই।</p>
            </div>
        <?php endif; ?>

        <!-- Reviews Section -->
        <div class="reviews-section">
            <div class="reviews-header">
                <h2>📝 হাসপাতাল সম্পর্কে রিভিউ</h2>
            </div>

            <!-- Review Form -->
            <div class="review-form-card">
                <h4>আপনার অভিজ্ঞতা শেয়ার করুন</h4>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <form id="review-form">
                        <input type="hidden" name="rateable_id" value="<?= $hospital['branch_id'] ?>">
                        <input type="hidden" name="rateable_type" value="Branch">
                        
                        <div class="review-form-row">
                            <div class="review-form-group">
                                <label>আপনার রেটিং</label>
                                <div class="star-rating">
                                    <input type="radio" id="star5" name="rating" value="5"><label for="star5" title="5 stars">★</label>
                                    <input type="radio" id="star4" name="rating" value="4"><label for="star4" title="4 stars">★</label>
                                    <input type="radio" id="star3" name="rating" value="3"><label for="star3" title="3 stars">★</label>
                                    <input type="radio" id="star2" name="rating" value="2"><label for="star2" title="2 stars">★</label>
                                    <input type="radio" id="star1" name="rating" value="1"><label for="star1" title="1 star">★</label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="review-form-group" style="margin-bottom: 20px;">
                            <label for="comment">আপনার মন্তব্য</label>
                            <textarea name="comment" rows="3" placeholder="হাসপাতাল সম্পর্কে আপনার অভিজ্ঞতা লিখুন..." required></textarea>
                        </div>
                        
                        <button type="submit" class="submit-btn">📤 মতামত জমা দিন</button>
                        <div id="review-message" style="margin-top: 15px;"></div>
                    </form>
                <?php else: ?>
                    <div class="login-prompt">
                        <p>রিভিউ দেওয়ার জন্য অনুগ্রহ করে <a href="login.php">লগ-ইন করুন</a> অথবা <a href="register.php">রেজিস্ট্রেশন করুন</a>।</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Reviews List -->
            <?php if($reviews_result && $reviews_result->num_rows > 0): ?>
                <div class="reviews-list">
                    <?php while($review = $reviews_result->fetch_assoc()): ?>
                        <div class="review-item">
                            <div class="reviewer-avatar"><?= mb_substr($review['reviewer_name'] ?? 'অ', 0, 1) ?></div>
                            <div class="review-content">
                                <div class="review-top">
                                    <span class="reviewer-name"><?= htmlspecialchars($review['reviewer_name'] ?? 'বেনামে') ?></span>
                                    <span class="review-date"><?= date("d F, Y", strtotime($review['created_at'])) ?></span>
                                </div>
                                <div class="review-stars">
                                    <?php for($i=1; $i<=5; $i++): ?>
                                        <span style="color: <?= $i <= $review['rating'] ? '#f39c12' : '#e0e0e0' ?>">★</span>
                                    <?php endfor; ?>
                                </div>
                                <p class="review-comment">"<?= htmlspecialchars($review['comment']) ?>"</p>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">💬</div>
                    <h3>কোনো রিভিউ নেই</h3>
                    <p>এই হাসপাতাল সম্পর্কে এখনো কোনো রিভিউ জমা পড়েনি।</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const reviewForm = document.getElementById('review-form');
    if (reviewForm) {
        reviewForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const messageDiv = document.getElementById('review-message');
            
            if (!formData.get('rating')) {
                messageDiv.innerHTML = '<div class="alert alert-error">⚠️ অনুগ্রহ করে একটি স্টার রেটিং দিন।</div>';
                return;
            }

            fetch('submit_rating.php', { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        messageDiv.innerHTML = '<div class="alert alert-success">✅ ' + data.success + '</div>';
                        this.reset();
                    } else {
                        messageDiv.innerHTML = '<div class="alert alert-error">⚠️ ' + (data.error || 'একটি ত্রুটি ঘটেছে।') + '</div>';
                    }
                }).catch(() => {
                    messageDiv.innerHTML = '<div class="alert alert-error">⚠️ সংযোগ ত্রুটি। আবার চেষ্টা করুন।</div>';
                });
        });
    }
});
</script>

<?php
$stmt_hosp->close();
$stmt_docs->close();
$stmt_specs->close();
$stmt_reviews->close();
include_once(BASE_PATH . 'includes/footer.php');
?>
