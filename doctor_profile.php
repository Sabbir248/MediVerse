<?php
// Define a constant for the base path to make includes reliable
define('BASE_PATH', __DIR__ . '/');

// Include necessary files using the absolute base path
include_once(BASE_PATH . 'includes/db_config.php');
include_once(BASE_PATH . 'includes/header.php');

// Check if doctor ID is provided and is a numeric value
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "<p class='container'>Invalid Doctor ID provided.</p>";
    include_once(BASE_PATH . 'includes/footer.php');
    exit();
}
$doctor_id = (int)$_GET['id'];

// --- Query 1: Fetch Doctor's main profile information ---
$sql_doctor_profile = "
    SELECT 
        u.full_name,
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

// --- Query 2: Fetch Doctor's all schedules ---
$sql_doctor_schedules = "
    SELECT
        ds.id AS schedule_id,
        ds.day_of_week,
        TIME_FORMAT(ds.start_time, '%h:%i %p') AS start_time_formatted,
        TIME_FORMAT(ds.end_time, '%h:%i %p') AS end_time_formatted,
        ds.consultation_fee,
        h.name AS hospital_name,
        hb.branch_name,
        hb.address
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

// --- NEW: Query 3: Fetch Reviews for this Doctor ---
$sql_reviews = "
    SELECT r.rating, r.comment, u.full_name AS reviewer_name, r.created_at
    FROM ratings r
    JOIN users u ON r.user_id = u.id
    WHERE r.rateable_id = ? AND r.rateable_type = 'Doctor' AND r.comment IS NOT NULL AND r.comment != ''
    ORDER BY r.created_at DESC
    LIMIT 10
";
$stmt_reviews = $conn->prepare($sql_reviews);
$stmt_reviews->bind_param("i", $doctor_id);
$stmt_reviews->execute();
$reviews_result = $stmt_reviews->get_result();
?>

<main>
    <div class="profile-container">
        <!-- Doctor Profile Header -->
        <section class="profile-header">
            <div class="profile-photo-lg"><img src="https://i.ibb.co/L1b1sDS/default-doctor-avatar.png" alt="<?= htmlspecialchars($doctor['full_name']) ?>"></div>
            <div class="profile-summary">
                <h1 class="profile-name"><?= htmlspecialchars($doctor['full_name']) ?></h1>
                <h2 class="profile-specialization"><?= htmlspecialchars($doctor['specialization_bn']) ?></h2>
                <p class="profile-qualifications"><?= htmlspecialchars($doctor['qualifications']) ?></p>
                <div class="profile-rating-lg">⭐ <?= $doctor['avg_rating'] ? number_format($doctor['avg_rating'], 1) : 'N/A' ?><span>(<?= $doctor['total_reviews'] ?> টি রিভিউ)</span></div>
            </div>
        </section>

        <!-- Doctor's Schedule / Chamber List -->
        <section class="schedule-section">
            <h2 class="section-title-sub">চেম্বার এবং সময়সূচী</h2>
            <div class="schedule-list">
                <?php if ($schedules_result && $schedules_result->num_rows > 0): ?>
                    <?php while ($schedule = $schedules_result->fetch_assoc()): ?>
                        <div class="schedule-card">
                            <div class="schedule-info">
                                <h3 class="schedule-hospital"><?= htmlspecialchars($schedule['hospital_name']) ?></h3>
                                <p class="schedule-branch"><?= htmlspecialchars($schedule['branch_name']) ?></p>
                                <p class="schedule-address">📍 <?= htmlspecialchars($schedule['address']) ?></p>
                                <div class="schedule-time-fee">
                                    <span class="schedule-day"><?= htmlspecialchars($schedule['day_of_week']) ?></span>
                                    <span class="schedule-time">⏰ <?= $schedule['start_time_formatted'] ?> - <?= $schedule['end_time_formatted'] ?></span>
                                    <span class="schedule-fee">ফি: ৳<?= htmlspecialchars($schedule['consultation_fee']) ?></span>
                                </div>
                            </div>
                            <div class="schedule-action"><a href="book_appointment.php?schedule_id=<?= $schedule['schedule_id'] ?>" class="btn btn-book-appointment">অ্যাপয়েন্টমেন্ট নিন</a></div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-results" style="text-align: center; padding: 20px;"><p>এই ডাক্তারের কোনো চেম্বারের তথ্য পাওয়া যায়নি।</p></div>
                <?php endif; ?>
            </div>
        </section>

        <!-- UPDATED: Rating & Review Section -->
        <section class="review-section">
            <h2 class="section-title-sub">রিভিউ এবং রেটিং</h2>
            
            <!-- Display existing reviews -->
            <div class="review-list">
                <?php if ($reviews_result && $reviews_result->num_rows > 0): ?>
                    <?php while ($review = $reviews_result->fetch_assoc()): ?>
                        <div class="review-card">
                            <div class="review-header">
                                <span class="reviewer-name"><?= htmlspecialchars($review['reviewer_name']) ?></span>
                                <span class="review-rating">
                                    <?php for($i = 1; $i <= 5; $i++): ?><span class="star <?= $i <= $review['rating'] ? 'filled' : '' ?>">★</span><?php endfor; ?>
                                </span>
                            </div>
                            <p class="review-comment">"<?= htmlspecialchars($review['comment']) ?>"</p>
                            <small class="review-date"><?= date("d F, Y", strtotime($review['created_at'])) ?></small>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="text-align:center;">এই ডাক্তারের জন্য এখনও কোনো রিভিউ জমা পড়েনি।</p>
                <?php endif; ?>
            </div>

            <!-- Form to submit a new review -->
            <div class="form-container review-form-container">
                <h4>আপনার মতামত দিন</h4>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <form id="review-form">
                        <input type="hidden" name="rateable_id" value="<?= $doctor_id ?>">
                        <input type="hidden" name="rateable_type" value="Doctor">
                        <div class="rating-input">
                            <label>আপনার রেটিং:</label>
                            <div class="stars">
                               <span data-value="5">☆</span><span data-value="4">☆</span><span data-value="3">☆</span><span data-value="2">☆</span><span data-value="1">☆</span>
                            </div>
                             <input type="hidden" name="rating" id="rating-value" required>
                        </div>
                        <div class="form-group">
                            <label for="comment">আপনার মন্তব্য:</label>
                            <textarea name="comment" rows="3" placeholder="ডাক্তার সম্পর্কে আপনার অভিজ্ঞতা লিখুন..."></textarea>
                        </div>
                        <button type="submit" class="btn">মতামত জমা দিন</button>
                        <div id="review-message" style="margin-top: 15px;"></div>
                    </form>
                <?php else: ?>
                    <p>রিভিউ দেওয়ার জন্য অনুগ্রহ করে <a href="login.php">লগ-ইন করুন</a>।</p>
                <?php endif; ?>
            </div>
        </section>
        
    </div> <!-- Closes profile-container -->
</main>


<!-- JavaScript for Star Rating and AJAX form submission -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const reviewForm = document.getElementById('review-form');
    if (reviewForm) {
        const starsContainer = document.querySelector('.stars');
        const stars = Array.from(starsContainer.querySelectorAll('span'));
        const ratingValueInput = document.getElementById('rating-value');
        
        // --- FINAL & CORRECTED Star Rating Logic ---

        // Function to visually update stars based on a given value
        function updateStars(value) {
            stars.forEach(star => {
                // The stars are visually 1 to 5, from left to right.
                // We color the star if its data-value is less than or equal to the target value.
                if (parseInt(star.dataset.value) <= value) {
                    star.style.color = '#fbc02d'; // Final selected color
                } else {
                    star.style.color = '#e0e0e0'; // Default gray color
                }
            });
        }

        // When the mouse moves over the star container
        starsContainer.addEventListener('mouseover', function(e) {
            if (e.target.tagName === 'SPAN') {
                const hoverValue = e.target.dataset.value;
                // Temporarily update the visual state on hover
                updateStars(hoverValue);
            }
        });

        // When the mouse leaves the star container, revert to the actual selected rating
        starsContainer.addEventListener('mouseout', function() {
            const selectedValue = ratingValueInput.value || 0;
            updateStars(selectedValue);
        });

        // When a star is clicked, permanently set the rating
        starsContainer.addEventListener('click', function(e) {
            if (e.target.tagName === 'SPAN') {
                const value = e.target.dataset.value;
                ratingValueInput.value = value;
                // Set the final visual state based on the click
                updateStars(value);
            }
        });
        
        // --- AJAX Form Submission Logic (Unchanged) ---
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
                        ratingValueInput.value = ''; // Clear hidden input
                        updateStars(0); // Reset stars to default gray color
                    } else {
                         messageDiv.innerHTML = `<p class='error-msg'>${data.error || 'An unexpected error occurred.'}</p>`;
                    }
                })
                .catch(() => {
                    messageDiv.innerHTML = `<p class='error-msg'>A connection error occurred. Please try again.</p>`;
                });
        });
    }
});
</script>
<?php
$stmt_profile->close();
$stmt_schedules->close();
$stmt_reviews->close();
$conn->close();
include_once(BASE_PATH . 'includes/footer.php');
?>
