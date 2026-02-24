<?php
define('BASE_PATH', __DIR__ . '/');
include_once(BASE_PATH . 'includes/db_config.php');
include_once(BASE_PATH . 'includes/header.php');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "<p class='container'>Invalid Doctor ID provided.</p>";
    include_once(BASE_PATH . 'includes/footer.php');
    exit();
}
$doctor_id = (int)$_GET['id'];

// Fetch Doctor's profile information
$sql_doctor_profile = "
    SELECT 
        u.full_name, u.profile_image,
        d.qualifications,
        s.name_bn AS specialization_bn,
        s.name_en AS specialization_en,
        AVG(r.rating) AS avg_rating,
        COUNT(r.id) AS total_reviews
    FROM doctors d
    JOIN users u ON d.user_id = u.id
    JOIN specializations s ON d.specialization_id = s.id
    LEFT JOIN ratings r ON d.id = r.rateable_id AND r.rateable_type = 'Doctor'
    WHERE d.id = ? AND d.is_verified = 1
    GROUP BY d.id
";
$stmt_profile = $conn->prepare($sql_doctor_profile);
$stmt_profile->bind_param("i", $doctor_id);
$stmt_profile->execute();
$result_profile = $stmt_profile->get_result();
$doctor = $result_profile->fetch_assoc();

if (!$doctor) {
    echo "<p class='container'>Doctor not found or is not verified.</p>";
    include_once(BASE_PATH . 'includes/footer.php');
    exit();
}

// Fetch Doctor's all schedules with simple query
$sql_doctor_schedules = "
    SELECT
        ds.id AS schedule_id,
        ds.day_of_week,
        ds.start_time,
        ds.end_time,
        ds.consultation_fee,
        hb.branch_name,
        hb.address,
        hb.hotline,
        h.name AS hospital_name
    FROM doctor_schedules ds
    JOIN hospital_branches hb ON ds.branch_id = hb.id
    JOIN hospitals h ON hb.hospital_id = h.id
    WHERE ds.doctor_id = ?
    ORDER BY FIELD(ds.day_of_week, 'Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'), ds.start_time
";
$stmt_schedules = $conn->prepare($sql_doctor_schedules);
$stmt_schedules->bind_param("i", $doctor_id);
$stmt_schedules->execute();
$schedules_result = $stmt_schedules->get_result();

// Store schedules in array
$schedules = [];
while($schedule = $schedules_result->fetch_assoc()) {
    $schedule['start_time_formatted'] = date('h:i A', strtotime($schedule['start_time']));
    $schedule['end_time_formatted'] = date('h:i A', strtotime($schedule['end_time']));
    $schedules[] = $schedule;
}
$total_schedules = count($schedules);

// Fetch Reviews
$sql_reviews = "
    SELECT r.rating, r.comment, u.full_name AS reviewer_name, r.created_at
    FROM vw_active_ratings r
    LEFT JOIN users u ON r.user_id = u.id
    WHERE r.rateable_id = ? AND r.rateable_type = 'Doctor' AND r.comment IS NOT NULL AND r.comment != ''
    ORDER BY r.created_at DESC
    LIMIT 10
";
$stmt_reviews = $conn->prepare($sql_reviews);
$stmt_reviews->bind_param("i", $doctor_id);
$stmt_reviews->execute();
$reviews_result = $stmt_reviews->get_result();

// Store reviews in array
$reviews = [];
while($review = $reviews_result->fetch_assoc()) {
    $reviews[] = $review;
}
$total_reviews_count = count($reviews);
?>

<style>
/* Doctor Profile Styles */
.doctor-profile-page {
    background: linear-gradient(135deg, #f0f4f8 0%, #e8ecf1 100%);
    min-height: 100vh;
    padding: 40px 20px;
}

.doctor-header-card {
    background: #fff;
    border-radius: 24px;
    padding: 40px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
    margin-bottom: 40px;
    position: relative;
    overflow: hidden;
}

.doctor-header-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 6px;
    background: linear-gradient(90deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
}

.doctor-header-content {
    display: flex;
    gap: 40px;
    align-items: flex-start;
}

.doctor-avatar-large {
    width: 160px;
    height: 160px;
    border-radius: 50%;
    overflow: hidden;
    border: 5px solid #fff;
    flex-shrink: 0;
    box-shadow: 0 8px 30px rgba(102, 126, 234, 0.25);
    position: relative;
}

.doctor-avatar-large::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 40%;
    background: linear-gradient(to top, rgba(102, 126, 234, 0.3), transparent);
}

.doctor-avatar-large img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.doctor-header-info {
    flex: 1;
}

.doctor-name {
    font-size: 32px;
    font-weight: 700;
    color: #1a1a2e;
    margin: 0 0 8px 0;
    letter-spacing: -0.5px;
}

.doctor-specialty {
    font-size: 18px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    font-weight: 600;
    margin: 0 0 15px 0;
}

.doctor-qualifications {
    font-size: 15px;
    color: #4a5568;
    margin-bottom: 20px;
    line-height: 1.7;
    padding: 12px 16px;
    background: #f7fafc;
    border-radius: 10px;
    border-left: 4px solid #667eea;
}

.doctor-meta {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.doctor-meta-item {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 10px 18px;
    background: #fff;
    border-radius: 12px;
    font-size: 14px;
    color: #4a5568;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    border: 1px solid #e2e8f0;
}

.doctor-meta-item strong {
    color: #1a1a2e;
}

.doctor-rating-badge {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 14px 28px;
    background: linear-gradient(135deg, #ffd700 0%, #ffb347 100%);
    border-radius: 50px;
    font-size: 20px;
    font-weight: 700;
    color: #5d4e37;
    box-shadow: 0 4px 15px rgba(255, 215, 0, 0.3);
}

.doctor-rating-badge span {
    font-size: 14px;
    font-weight: 500;
    color: #6b5a3e;
    padding-left: 10px;
    border-left: 1px solid rgba(0, 0, 0, 0.1);
}

/* Section Styles */
.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    flex-wrap: wrap;
    gap: 15px;
}

.section-header h2 {
    font-size: 26px;
    color: #1a1a2e;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 12px;
    font-weight: 700;
}

.section-header h2::before {
    content: '';
    width: 6px;
    height: 28px;
    background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
    border-radius: 3px;
}

/* Schedule Cards */
.schedules-grid {
    
    margin-bottom: 50px;
}

.schedule-card {
    background: #fff;
    border-radius: 20px;
    padding: 0;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
    transition: all 0.35s ease;
    position: relative;
    overflow: hidden;
}

.schedule-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 20px 50px rgba(102, 126, 234, 0.15);
}

.schedule-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 6px;
    background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
}

.schedule-hospital-badge {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
    padding: 20px 25px;
    margin: 0;
}

.schedule-hospital-badge h3 {
    font-size: 18px;
    font-weight: 700;
    margin: 0 0 6px 0;
    color: #fff;
}

.schedule-hospital-badge p {
    font-size: 13px;
    margin: 0;
    opacity: 0.9;
    display: flex;
    align-items: center;
    gap: 6px;
}

.schedule-hospital-badge .schedule-address {
    font-size: 14px;
    opacity: 0.85;
    margin-top: 8px;
}

.schedule-details {
    padding: 25px;
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
}

.schedule-detail-item {
    text-align: center;
    padding: 15px;
    background: #f8fafc;
    border-radius: 12px;
}

.schedule-detail-label {
    font-size: 11px;
    color: #718096;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 6px;
    display: block;
}

.schedule-detail-value {
    font-size: 15px;
    font-weight: 700;
    color: #1a1a2e;
}

.schedule-day-badge {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
    padding: 8px 16px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 600;
    display: inline-block;
}

.schedule-fee {
    color: #27ae60;
    font-size: 18px;
}

.schedule-hotline {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 15px 25px;
    background: #f8fafc;
    border-top: 1px solid #edf2f7;
}

.schedule-hotline-icon {
    width: 36px;
    height: 36px;
    background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 16px;
}

.schedule-hotline-text {
    flex: 1;
}

.schedule-hotline-text span {
    font-size: 12px;
    color: #718096;
    display: block;
}

.schedule-hotline-text strong {
    font-size: 14px;
    color: #1a1a2e;
}

.schedule-action {
    padding: 0 25px 25px;
}

.btn-book {
    display: block;
    width: 100%;
    padding: 16px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
    text-align: center;
    border-radius: 12px;
    text-decoration: none;
    font-weight: 700;
    font-size: 15px;
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
    letter-spacing: 0.5px;
}

.btn-book:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
}

/* Reviews Section */
.reviews-section {
    background: #fff;
    border-radius: 24px;
    padding: 40px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.06);
}

.review-form-card {
    background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
    border-radius: 16px;
    padding: 30px;
    margin-bottom: 30px;
    border: 1px solid #e2e8f0;
}

.review-form-card h4 {
    margin: 0 0 25px 0;
    color: #1a1a2e;
    font-size: 20px;
}

.review-form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 20px;
}

.review-form-group {
    display: flex;
    flex-direction: column;
}

.review-form-group label {
    font-weight: 600;
    color: #4a5568;
    margin-bottom: 10px;
    font-size: 14px;
}

.review-form-group input,
.review-form-group textarea {
    padding: 14px 18px;
    border: 2px solid #e2e8f0;
    border-radius: 12px;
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
    gap: 8px;
    flex-direction: row-reverse;
    justify-content: flex-end;
}

.star-rating input {
    display: none;
}

.star-rating label {
    font-size: 32px;
    color: #e2e8f0;
    cursor: pointer;
    transition: all 0.2s ease;
}

.star-rating label:hover,
.star-rating label:hover ~ label,
.star-rating input:checked ~ label {
    color: #ffd700;
    transform: scale(1.1);
}

.submit-btn {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
    border: none;
    padding: 16px 32px;
    border-radius: 12px;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s ease;
    letter-spacing: 0.5px;
}

.submit-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
}

.reviews-list {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.review-item {
    display: flex;
    gap: 20px;
    padding: 25px;
    background: #f8fafc;
    border-radius: 16px;
    transition: all 0.3s ease;
    border: 1px solid #e2e8f0;
}

.review-item:hover {
    background: #f1f5f9;
}

.reviewer-avatar {
    width: 55px;
    height: 55px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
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
    margin-bottom: 10px;
    flex-wrap: wrap;
    gap: 10px;
}

.reviewer-name {
    font-weight: 700;
    color: #1a1a2e;
    font-size: 16px;
}

.review-date {
    font-size: 13px;
    color: #a0aec0;
    padding: 4px 12px;
    background: #fff;
    border-radius: 20px;
}

.review-stars {
    color: #ffd700;
    font-size: 16px;
    margin-bottom: 12px;
    letter-spacing: 2px;
}

.review-comment {
    color: #4a5568;
    line-height: 1.7;
    margin: 0;
    padding: 15px;
    background: #fff;
    border-radius: 10px;
    border-left: 3px solid #667eea;
}

/* Alert Messages */
.alert {
    padding: 16px 20px;
    border-radius: 12px;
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
    color: #a0aec0;
}

.empty-state-icon {
    font-size: 64px;
    margin-bottom: 20px;
    opacity: 0.6;
}

.empty-state h3 {
    margin: 0 0 10px;
    color: #718096;
    font-size: 20px;
}

.empty-state p {
    margin: 0;
    font-size: 15px;
}

/* Login Prompt */
.login-prompt {
    background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
    border: 1px solid #fbbf24;
    border-radius: 16px;
    padding: 25px;
    text-align: center;
    color: #92400e;
    margin-bottom: 30px;
}

/* Responsive */
@media (max-width: 768px) {
    .doctor-header-content {
        flex-direction: column;
        align-items: center;
        text-align: center;
    }
    
    .doctor-name {
        font-size: 26px;
    }
    
    .doctor-meta {
        justify-content: center;
    }
    
    .schedules-grid {
        grid-template-columns: 1fr;
    }
    
    .review-form-row {
        grid-template-columns: 1fr;
    }
    
    .schedule-details {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="doctor-profile-page">
    <div class="container">
        <!-- Doctor Header -->
        <div class="doctor-header-card">
            <div class="doctor-header-content">
                <div class="doctor-avatar-large">
                    <?php 
                    $profile_path = $doctor['profile_image'] ?? '';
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
                        <img src="<?= htmlspecialchars($profile_path) ?>" alt="<?= htmlspecialchars($doctor['full_name']) ?>">
                    <?php else: ?>
                        <img src="https://i.ibb.co/L1b1sDS/default-doctor-avatar.png" alt="<?= htmlspecialchars($doctor['full_name']) ?>">
                    <?php endif; ?>
                </div>
                <div class="doctor-header-info">
                    <h1 class="doctor-name"><?= htmlspecialchars($doctor['full_name']) ?></h1>
                    <p class="doctor-specialty"><?= htmlspecialchars($doctor['specialization_bn']) ?></p>
                    <p class="doctor-qualifications"><?= htmlspecialchars($doctor['qualifications']) ?></p>
                    
                    <div class="doctor-meta">
                        <div class="doctor-meta-item">
                            <span>📝</span><strong><?= $total_reviews_count ?></strong> রিভিউ
                        </div>
                        <div class="doctor-meta-item">
                            <span>🏥</span><strong><?= $total_schedules ?></strong> চেম্বার
                        </div>
                    </div>
                    
                    <div class="doctor-rating-badge">
                        ⭐ <?= $doctor['avg_rating'] ? number_format($doctor['avg_rating'], 1) : 'N/A' ?>
                        <span><?= $total_reviews_count ?> রিভিউ</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Schedules Section -->
        <div class="section-header">
            <h2>🏥 চেম্বার এবং সময়সূচী</h2>
        </div>
        
        <?php if(!empty($schedules)): ?>
            <div class="schedules-grid">
                <?php foreach($schedules as $schedule): ?>
                    <div class="schedule-card">
                        <div class="schedule-hospital-badge">
                            <h3><?= htmlspecialchars($schedule['hospital_name'] ?? 'Hospital') ?></h3>
                            <p><?= htmlspecialchars($schedule['branch_name'] ?? 'Branch') ?></p>
                            <p class="schedule-address">📍 <?= htmlspecialchars($schedule['address'] ?? 'Address not available') ?></p>
                        </div>
                        
                        <div class="schedule-details">
                            <div class="schedule-detail-item">
                                <span class="schedule-detail-label">বার</span>
                                <span class="schedule-detail-value">
                                    <span class="schedule-day-badge"><?= htmlspecialchars($schedule['day_of_week']) ?></span>
                                </span>
                            </div>
                            <div class="schedule-detail-item">
                                <span class="schedule-detail-label">সময়</span>
                                <span class="schedule-detail-value"><?= htmlspecialchars($schedule['start_time_formatted']) ?> - <?= htmlspecialchars($schedule['end_time_formatted']) ?></span>
                            </div>
                            <div class="schedule-detail-item">
                                <span class="schedule-detail-label">ফি</span>
                                <span class="schedule-detail-value schedule-fee">৳<?= htmlspecialchars($schedule['consultation_fee']) ?></span>
                            </div>
                        </div>
                        
                        <div class="schedule-hotline">
                            <div class="schedule-hotline-icon">📞</div>
                            <div class="schedule-hotline-text">
                                <span>হটলাইন</span>
                                <strong><?= htmlspecialchars($schedule['hotline'] ?? 'N/A') ?></strong>
                            </div>
                        </div>
                        
                        <div class="schedule-action">
                            <a href="book_appointment.php?schedule_id=<?= $schedule['schedule_id'] ?>" class="btn-book">📅 অ্যাপয়েন্টমেন্ট বুক করুন</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state" style="margin-bottom: 50px;">
                <div class="empty-state-icon">🏥</div>
                <h3>কোনো চেম্বার নেই</h3>
                <p>এই ডাক্তারের কোনো চেম্বারের তথ্য পাওয়া যায়নি।</p>
            </div>
        <?php endif; ?>

        <!-- Reviews Section -->
        <div class="reviews-section">
            <div class="section-header">
                <h2>📝 রিভিউ এবং রেটিং</h2>
                <span><?= $total_reviews_count ?>টি রিভিউ</span>
            </div>

            <!-- Review Form -->
            <div class="review-form-card">
                <h4>💬 আপনার অভিজ্ঞতা শেয়ার করুন</h4>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <form id="review-form">
                        <input type="hidden" name="rateable_id" value="<?= $doctor_id ?>">
                        <input type="hidden" name="rateable_type" value="Doctor">
                        
                        <div class="review-form-row">
                            <div class="review-form-group">
                                <label>আপনার রেটিং</label>
                                <div class="star-rating">
                                    <input type="radio" id="star5" name="rating" value="5"><label for="star5">★</label>
                                    <input type="radio" id="star4" name="rating" value="4"><label for="star4">★</label>
                                    <input type="radio" id="star3" name="rating" value="3"><label for="star3">★</label>
                                    <input type="radio" id="star2" name="rating" value="2"><label for="star2">★</label>
                                    <input type="radio" id="star1" name="rating" value="1"><label for="star1">★</label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="review-form-group" style="margin-bottom: 20px;">
                            <label for="comment">আপনার মন্তব্য</label>
                            <textarea name="comment" rows="3" placeholder="ডাক্তার সম্পর্কে আপনার অভিজ্ঞতা লিখুন..." required></textarea>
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
            <?php if(!empty($reviews)): ?>
                <div class="reviews-list">
                    <?php foreach($reviews as $review): ?>
                        <div class="review-item">
                            <div class="reviewer-avatar"><?= mb_substr($review['reviewer_name'] ?? 'অ', 0, 1) ?></div>
                            <div class="review-content">
                                <div class="review-top">
                                    <span class="reviewer-name"><?= htmlspecialchars($review['reviewer_name'] ?? 'বেনামে') ?></span>
                                    <span class="review-date"><?= date("d F, Y", strtotime($review['created_at'])) ?></span>
                                </div>
                                <div class="review-stars">
                                    <?php for($i=1; $i<=5; $i++): ?>
                                        <?= $i <= $review['rating'] ? '★' : '☆' ?>
                                    <?php endfor; ?>
                                </div>
                                <p class="review-comment">"<?= htmlspecialchars($review['comment']) ?>"</p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">💬</div>
                    <h3>কোনো রিভিউ নেই</h3>
                    <p>এই ডাক্তার সম্পর্কে এখনো কোনো রিভিউ জমা পড়েনি।</p>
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
$stmt_profile->close();
$stmt_schedules->close();
$stmt_reviews->close();
include_once(BASE_PATH . 'includes/footer.php');
?>
