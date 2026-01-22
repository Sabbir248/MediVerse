<?php
include_once('includes/db_config.php');
include_once('includes/header.php');

$search_term = isset($_GET['query']) ? trim($_GET['query']) : '';
?>

<main>
    <section class="page-header">
        <div class="container">
            <h1>সার্চ রেজাল্ট</h1>
            <p>"<?= htmlspecialchars($search_term) ?>" এর জন্য ফলাফল নিচে দেখানো হলো।</p>
        </div>
    </section>

    <div class="search-results-container">
        <?php if (!empty($search_term)): ?>
            <?php
            $like_term = "%{$search_term}%";

           
            $sql_doctors = "
                SELECT d.id, u.full_name, s.name_bn as specialization
                FROM doctors d
                JOIN users u ON d.user_id = u.id
                JOIN specializations s ON d.specialization_id = s.id
                WHERE d.is_verified = 1 AND LOWER(u.full_name) LIKE LOWER(?)
                LIMIT 5
            ";
            $stmt_doc = $conn->prepare($sql_doctors);
            $stmt_doc->bind_param("s", $like_term);
            $stmt_doc->execute();
            $doctors = $stmt_doc->get_result();

            
            $sql_hospitals = "
                SELECT h.id, h.name, hb.address
                FROM hospitals h
                LEFT JOIN hospital_branches hb ON h.id = hb.hospital_id AND hb.is_main_branch = 1
                WHERE LOWER(h.name) LIKE LOWER(?)
                GROUP BY h.id
                LIMIT 5
            ";
            $stmt_hosp = $conn->prepare($sql_hospitals);
            $stmt_hosp->bind_param("s", $like_term);
            $stmt_hosp->execute();
            $hospitals = $stmt_hosp->get_result();
            ?>

           
            <div class="results-section">
                <h3>ডাক্তার</h3>
                <div class="results-list">
                    <?php if($doctors->num_rows > 0): ?>
                        <?php while($doc = $doctors->fetch_assoc()): ?>
                            <a href="doctor_profile.php?id=<?= $doc['id'] ?>" class="result-item">
                                <strong><?= htmlspecialchars($doc['full_name']) ?></strong>
                                <small><?= htmlspecialchars($doc['specialization']) ?></small>
                            </a>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="no-result-found">এই নামে কোনো ভেরিফাইড ডাক্তার খুঁজে পাওয়া যায়নি।</p>
                    <?php endif; ?>
                </div>
            </div>

            
            <div class="results-section">
                <h3>হাসপাতাল</h3>
                <div class="results-list">
                    <?php if($hospitals->num_rows > 0): ?>
                        <?php while($hosp = $hospitals->fetch_assoc()): ?>
                            <a href="hospital_profile.php?id=<?= $hosp['id'] ?>" class="result-item">
                                <strong><?= htmlspecialchars($hosp['name']) ?></strong>
                                <small><?= htmlspecialchars($hosp['address'] ?? 'Address not available') ?></small>
                            </a>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="no-result-found">এই নামে কোনো হাসপাতাল খুঁজে পাওয়া যায়নি।</p>
                    <?php endif; ?>
                </div>
            </div>

        <?php else: ?>
            <p style="text-align:center;">অনুগ্রহ করে কিছু একটা লিখে সার্চ করুন।</p>
        <?php endif; ?>
    </div>
</main>

<?php
$conn->close();
include_once('includes/footer.php');
?>
