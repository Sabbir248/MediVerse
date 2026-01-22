<?php
define('BASE_PATH', __DIR__ . '/');
include_once(BASE_PATH . 'includes/db_config.php');
include_once(BASE_PATH . 'includes/header.php');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) { /* ... */ }
$hospital_id = (int)$_GET['id'];

// --- SQL to fetch hospital details ---
$sql_hospital = "SELECT h.name, h.hospital_type, (SELECT address FROM hospital_branches WHERE hospital_id = h.id AND status = 'Active' ORDER BY is_main_branch DESC, id ASC LIMIT 1) as address, (SELECT hotline FROM hospital_branches WHERE hospital_id = h.id AND status = 'Active' ORDER BY is_main_branch DESC, id ASC LIMIT 1) as hotline, AVG(r.rating) as avg_rating FROM hospitals h LEFT JOIN ratings r ON h.id = r.rateable_id AND r.rateable_type = 'Hospital' WHERE h.id = ? AND h.status = 'Active' GROUP BY h.id";
$stmt_hosp = $conn->prepare($sql_hospital); $stmt_hosp->bind_param("i", $hospital_id); $stmt_hosp->execute();
$hospital = $stmt_hosp->get_result()->fetch_assoc();
if (!$hospital) { echo "<p class='container'>Hospital not found or is not active.</p>"; include_once(BASE_PATH . 'includes/footer.php'); exit(); }

// --- SQL to fetch specializations ---
$sql_specs = "SELECT DISTINCT s.id, s.name_bn FROM specializations s JOIN doctors d ON s.id = d.specialization_id JOIN doctor_schedules ds ON d.id = ds.doctor_id JOIN hospital_branches hb ON ds.branch_id = hb.id WHERE hb.hospital_id = ? AND d.is_verified = 'Verified' AND hb.status = 'Active' ORDER BY s.name_bn ASC";
$stmt_specs = $conn->prepare($sql_specs); $stmt_specs->bind_param("i", $hospital_id); $stmt_specs->execute();
$specializations = $stmt_specs->get_result();

// --- SQL to fetch reviews ---
$sql_reviews = "SELECT r.rating, r.comment, u.full_name AS reviewer_name, r.created_at FROM ratings r JOIN users u ON r.user_id = u.id WHERE r.rateable_id = ? AND r.rateable_type = 'Hospital' AND r.comment IS NOT NULL AND r.comment != '' ORDER BY r.created_at DESC LIMIT 10";
$stmt_reviews = $conn->prepare($sql_reviews); $stmt_reviews->bind_param("i", $hospital_id); $stmt_reviews->execute();
$reviews_result = $stmt_reviews->get_result();
?>
<main>
    <section class="hospital-profile-header">
        <div class="container">
            <span class="hospital-type <?= strtolower($hospital['hospital_type']) ?>"><?= $hospital['hospital_type'] === 'Government' ? 'সরকারি' : 'বেসরকারি' ?></span>
            <h1><?= htmlspecialchars($hospital['name']) ?></h1>
            <p class="address">📍 <?= htmlspecialchars($hospital['address'] ?? 'N/A') ?></p>
            <div class="header-meta">
                <span class="rating">⭐ <?= $hospital['avg_rating'] ? number_format($hospital['avg_rating'], 1) : 'N/A' ?></span>
                <span class="hotline">📞 <?= htmlspecialchars($hospital['hotline'] ?? 'N/A') ?></span>
            </div>
        </div>
    </section>

    <div class="container" style="margin-top: 40px;">
        <h2 class="section-title-sub" style="text-align:center; margin-bottom: 40px;">এই হাসপাতালের বিশেষজ্ঞ ডাক্তারগণ</h2>
        <!-- ... Doctor list section remains the same ... -->
        
        <!-- Rating & Review Section for the Hospital -->
        <section class="review-section">
            <h2 class="section-title-sub">হাসপাতাল সম্পর্কে রিভিউ</h2>
            <div class="review-list">
                <?php if ($reviews_result && $reviews_result->num_rows > 0): while ($review = $reviews_result->fetch_assoc()): ?>
                    <div class="review-card">
                        <div class="reviewer-avatar"><?= mb_substr($review['reviewer_name'], 0, 1) ?></div>
                        <div class="review-content">
                            <div class="review-header"><span class="reviewer-name"><?= htmlspecialchars($review['reviewer_name']) ?></span><span class="review-date"><?= date("d F, Y", strtotime($review['created_at'])) ?></span></div>
                            <div class="review-rating"><?php for($i=1; $i<=5; $i++):?><span class="star <?= $i<=$review['rating']?'filled':''?>">★</span><?php endfor; ?></div>
                            <p class="review-comment">"<?= htmlspecialchars($review['comment']) ?>"</p>
                        </div>
                    </div>
                <?php endwhile; else: ?>
                    <p style="text-align:center;">এই হাসপাতালের জন্য এখনও কোনো রিভিউ জমা পড়েনি।</p>
                <?php endif; ?>
            </div>
            <div class="form-container review-form-container">
                <h4>আপনার মতামত দিন</h4>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <form id="review-form">
                        <input type="hidden" name="rateable_id" value="<?= $hospital_id ?>"><input type="hidden" name="rateable_type" value="Hospital">
                        <div class="rating-input"><label>আপনার রেটিং:</label><div class="stars"><span data-value="5">☆</span><span data-value="4">☆</span><span data-value="3">☆</span><span data-value="2">☆</span><span data-value="1">☆</span></div><input type="hidden" name="rating" id="rating-value" required></div>
                        <div class="form-group"><label for="comment">আপনার মন্তব্য:</label><textarea name="comment" rows="3" placeholder="হাসপাতাল সম্পর্কে আপনার অভিজ্ঞতা লিখুন..."></textarea></div>
                        <button type="submit" class="btn">মতামত জমা দিন</button>
                        <div id="review-message" style="margin-top: 15px;"></div>
                    </form>
                <?php else: ?>
                    <p>রিভিউ দেওয়ার জন্য অনুগ্রহ করে <a href="login.php">লগ-ইন করুন</a>।</p>
                <?php endif; ?>
            </div>
        </section>
    </div>
</main>

<!-- ======================================================== -->
<!--      FINAL & CORRECTED JavaScript for this page        -->
<!-- ======================================================== -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const reviewForm = document.getElementById('review-form');
    if (reviewForm) {
        const starsContainer = reviewForm.querySelector('.stars');
        const stars = Array.from(starsContainer.querySelectorAll('span'));
        const ratingValueInput = reviewForm.querySelector('#rating-value');
        
        function updateStars(value) {
            stars.forEach(star => {
                star.style.color = (parseInt(star.dataset.value) <= value) ? '#fbc02d' : '#e0e0e0';
            });
        }
        
        starsContainer.addEventListener('mouseover', e => { if (e.target.tagName === 'SPAN') updateStars(e.target.dataset.value); });
        starsContainer.addEventListener('mouseout', () => updateStars(ratingValueInput.value || 0));
        starsContainer.addEventListener('click', e => { if (e.target.tagName === 'SPAN') { ratingValueInput.value = e.target.dataset.value; updateStars(e.target.dataset.value); }});
        
        reviewForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const messageDiv = document.getElementById('review-message');
            if (!formData.get('rating')) {
                messageDiv.innerHTML = `<p class='error-msg'>অনুগ্রহ করে একটি স্টার রেটিং দিন।</p>`;
                return;
            }

            fetch('submit_rating.php', { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        messageDiv.innerHTML = `<p class='success-msg'>${data.success}</p>`;
                        this.reset();
                        updateStars(0);
                    } else {
                         messageDiv.innerHTML = `<p class='error-msg'>${data.error || 'An unexpected error occurred.'}</p>`;
                    }
                }).catch(() => {
                    messageDiv.innerHTML = `<p class='error-msg'>A connection error occurred. Please try again.</p>`;
                });
        });
    }
});
</script>

<?php
$stmt_hosp->close();
$stmt_specs->close();
$stmt_reviews->close();
$conn->close();
include_once(BASE_PATH . 'includes/footer.php');
?>
