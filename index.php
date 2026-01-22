<?php
include_once('includes/db_config.php');
include_once('includes/header.php');

// --- Fetch Top Rated Doctors (This query is correct) ---
$top_doctors_sql = "
    SELECT u.full_name, s.name_bn AS specialization, d.id AS doctor_id, AVG(r.rating) AS avg_rating
    FROM doctors d
    JOIN users u ON d.user_id = u.id
    JOIN specializations s ON d.specialization_id = s.id
    LEFT JOIN ratings r ON d.id = r.rateable_id AND r.rateable_type = 'Doctor'
    WHERE d.is_verified = 'Verified'
    GROUP BY d.id
    ORDER BY avg_rating DESC
    LIMIT 3
";
$top_doctors = $conn->query($top_doctors_sql);

// --- FINAL & CORRECTED QUERY for Top Rated Hospitals ---
$top_hospitals_sql = "
    SELECT
        h.id,
        h.name,
        h.hospital_type,
        AVG(r.rating) AS avg_rating
    FROM hospitals h
    -- We join with ratings table
    LEFT JOIN ratings r ON h.id = r.rateable_id AND r.rateable_type = 'Hospital'
    -- The filtering logic is now inside the WHERE clause
    WHERE
        h.status = 'Active'
    GROUP BY h.id
    ORDER BY avg_rating DESC
    LIMIT 3
";
$top_hospitals = $conn->query($top_hospitals_sql);

// Failsafe for debugging
if (!$top_hospitals) {
    die("Hospital Query Error: " . $conn->error);
}
?>


<main>
    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <h1>Intelligent Healthcare for a Better Bangladesh</h1>
            <p>আপনার স্বাস্থ্য, আমাদের অগ্রাধিকার - দেশের সকল স্বাস্থ্যসেবা এখন এক প্ল্যাটফর্মে।</p>
            <form action="search.php" method="GET" class="search-bar-wrapper">
                <div class="search-bar">
                    <input type="text" name="query" id="hero-search-input" placeholder="হাসপাতাল, ডাক্তার বা সেবা খুঁজুন..." autocomplete="off">
                    <button type="submit" class="btn">অনুসন্ধান</button>
                </div>
                <div id="search-suggestions" class="suggestions-box"></div>
            </form>
        </div>
    </section>
    
    <!-- Core Services Section with Lab Test Card -->
    <section class="speciality-section" style="padding-bottom: 0;">
        <div class="container">
            <h2 class="section-title">আমাদের প্রধান সেবাসমূহ</h2>
            <div class="speciality-grid" style="grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));">
                <div class="speciality-item"><a href="hospitals.php" class="service-link"><img src="image/hospital.png" alt="Find Hospital"><p>হাসপাতাল খুঁজুন</p></a></div>
                <div class="speciality-item"><a href="doctors.php" class="service-link"><img src="image/doctor.png" alt="Book Doctor"><p>ডাক্তারের অ্যাপয়েন্টমেন্ট</p></a></div>
                <div class="speciality-item"><a href="bed_status.php" class="service-link"><img src="image/bed.png" alt="Live Bed Status"><p>লাইভ বেড স্ট্যাটাস</p></a></div>
                
                
                <div class="speciality-item">
                    <a href="lab_tests.php" class="service-link">
                        <img src="image/lab.png" alt="Lab Test">
                        <p>ল্যাব টেস্ট</p>
                    </a>
                </div>

                <div class="speciality-item"><a href="ambulances.php" class="service-link"><img src="image/ambulance.png" alt="Ambulance"><p>অ্যাম্বুলেন্স সেবা</p></a></div>
                <div class="speciality-item"><a href="find_donors.php" class="service-link"><img src="image/blood.png" alt="Blood Bank"><p>ব্লাড ব্যাংক</p></a></div>
                <div class="speciality-item" id="open-chatbot-from-service"><a href="#" class="service-link"><img src="image/MeddiBuddy.jpg" alt="Symptom Checker"><p>লক্ষণ পরীক্ষক</p></a></div>
            </div>
        </div>
    </section>

    <!-- Top Rated Doctors Section -->
    <section class="featured-section">
        <div class="container">
            <h2 class="section-title">প্ল্যাটফর্মের সেরা ডাক্তারগণ</h2>
            <div class="doctor-grid">
                <?php if($top_doctors && $top_doctors->num_rows > 0): ?>
                    <?php while($doctor = $top_doctors->fetch_assoc()): ?>
                        <div class="doctor-card">
                            <div class="doctor-photo"><img src="https://i.ibb.co/L1b1sDS/default-doctor-avatar.png" alt="<?= htmlspecialchars($doctor['full_name']) ?>"></div>
                            <div class="doctor-info">
                                <div class="doctor-rating">⭐ <?= $doctor['avg_rating'] ? number_format($doctor['avg_rating'], 1) : 'N/A' ?></div>
                                <h3 class="doctor-name"><?= htmlspecialchars($doctor['full_name']) ?></h3>
                                <p class="doctor-spec"><?= htmlspecialchars($doctor['specialization']) ?></p>
                            </div>
                            <div class="doctor-card-footer"><a href="doctor_profile.php?id=<?= $doctor['doctor_id'] ?>" class="btn-profile">প্রোফাইল দেখুন</a></div>
                        </div>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>
    
    <!-- Top Rated Hospitals Section -->
     <section class="featured-section" style="background-color: var(--white-color);">
        <div class="container">
            <h2 class="section-title">প্ল্যাটফর্মের সেরা হাসপাতালসমূহ</h2>
            <div class="hospital-grid">
                <?php if($top_hospitals && $top_hospitals->num_rows > 0): ?>
                    <?php while($hospital = $top_hospitals->fetch_assoc()): ?>
                        <div class="hospital-card">
                            <div class="hospital-card-header">
                                <span class="hospital-type <?= strtolower($hospital['hospital_type']) ?>"><?= $hospital['hospital_type'] === 'Government' ? 'সরকারি' : 'বেসরকারি' ?></span>
                                <div class="hospital-rating">⭐ <?= $hospital['avg_rating'] ? number_format($hospital['avg_rating'], 1) : 'N/A' ?></div>
                            </div>
                            <div class="hospital-card-body" style="text-align:center;">
                                <h3><?= htmlspecialchars($hospital['name']) ?></h3>
                            </div>
                            <div class="hospital-card-footer"><a href="hospital_profile.php?id=<?= $hospital['id'] ?>" class="btn-details">বিস্তারিত</a></div>
                        </div>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>
</main>

<?php
include_once('includes/footer.php');
?>
