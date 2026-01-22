<?php
include_once('includes/db_config.php');
include_once('includes/header.php');

// --- Fetch data for filters ---
$districts = $conn->query("SELECT * FROM districts ORDER BY name ASC");

// --- FINAL & CORRECTED SQL: Fetches EACH Active Branch as a separate entry ---
$sql = "
    SELECT 
        h.id AS hospital_id,
        h.name AS hospital_name,
        h.hospital_type,
        hb.id AS branch_id,
        hb.branch_name,
        hb.address,
        hb.hotline,
        d.name AS district_name,
        -- Subqueries to get rating info per hospital, not per branch
        (SELECT AVG(rating) FROM ratings WHERE rateable_id = h.id AND rateable_type = 'Hospital') AS avg_rating,
        (SELECT COUNT(id) FROM ratings WHERE rateable_id = h.id AND rateable_type = 'Hospital') AS total_reviews
    FROM hospital_branches hb
    JOIN hospitals h ON hb.hospital_id = h.id
    LEFT JOIN upazilas u ON hb.upazila_id = u.id
    LEFT JOIN districts d ON u.district_id = d.id
";

// Base conditions: Hospital and its Branch must be active
$where_clauses = ["h.status = 'Active'", "hb.status = 'Active'"];

// Add user filters conditionally
if (!empty($_GET['district_id'])) {
    $district_id = (int)$_GET['district_id'];
    $where_clauses[] = "d.id = $district_id";
}
if (!empty($_GET['hospital_type'])) {
    $hospital_type = $conn->real_escape_string($_GET['hospital_type']);
    $where_clauses[] = "h.hospital_type = '$hospital_type'";
}
if (!empty($_GET['search'])) {
    $search_term = $conn->real_escape_string($_GET['search']);
    // Search in both hospital name and branch name
    $where_clauses[] = "(h.name LIKE '%$search_term%' OR hb.branch_name LIKE '%$search_term%')";
}

// Append all WHERE conditions
$sql .= " WHERE " . implode(' AND ', $where_clauses);

$sql .= " ORDER BY h.name ASC, hb.branch_name ASC";
$branches_result = $conn->query($sql);

if (!$branches_result) {
    die("SQL Error: " . $conn->error);
}
?>

<head>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .select2-container { width: 100% !important; }
        .select2-container--default .select2-selection--single { height: 45px !important; border: 1px solid #dcdfe6 !important; border-radius: 8px !important; padding: 8px 12px; }
        .select2-container--default .select2-selection--single .select2-selection__arrow { height: 43px !important; }
    </style>
</head>
<main>
    <section class="page-header"><div class="container"><h1>হাসপাতাল ও শাখাসমূহ</h1><p>আপনার এলাকা এবং প্রয়োজন অনুযায়ী সেরা ও অনুমোদিত শাখাটি বেছে নিন।</p></div></section>
    
    <section class="filter-section">
        <div class="container">
            <form action="hospitals.php" method="GET" class="filter-form">
                <div class="filter-item"><input type="text" name="search" placeholder="হাসপাতাল বা শাখার নাম" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>"></div>
                <div class="filter-item">
                    <select name="district_id" id="district_select"><option value=""></option><?php if($districts) { $districts->data_seek(0); while($dist = $districts->fetch_assoc()): ?><option value="<?= $dist['id'] ?>" <?= (($_GET['district_id'] ?? '') == $dist['id']) ? 'selected' : '' ?>><?= htmlspecialchars($dist['name']) ?></option><?php endwhile; } ?></select>
                </div>
                <div class="filter-item">
                    <select name="hospital_type" id="hospital_type_select"><option value=""></option><option value="Government" <?= (($_GET['hospital_type'] ?? '') == 'Government') ? 'selected' : '' ?>>সরকারি</option><option value="Private" <?= (($_GET['hospital_type'] ?? '') == 'Private') ? 'selected' : '' ?>>বেসরকারি</option></select>
                </div>
                <div class="filter-item"><button type="submit" class="btn btn-filter">🔍 ফিল্টার</button></div>
            </form>
        </div>
    </section>

    <section class="hospitals-list-section">
        <div class="container">
            <div class="hospital-grid">
                <?php if ($branches_result && $branches_result->num_rows > 0): ?>
                    <?php while ($branch = $branches_result->fetch_assoc()): ?>
                        <div class="hospital-card">
                            <div class="hospital-card-header">
                                <span class="hospital-type <?= strtolower($branch['hospital_type']) ?>"><?= $branch['hospital_type'] === 'Government' ? 'সরকারি' : 'বেসরকারি' ?></span>
                                <div class="hospital-rating">⭐ <?= $branch['avg_rating'] ? number_format($branch['avg_rating'], 1) : 'N/A' ?> <span class="review-count">(<?= $branch['total_reviews'] ?>)</span></div>
                            </div>
                            <div class="hospital-card-body">
                                <h3><?= htmlspecialchars($branch['hospital_name']) ?></h3>
                                <p class="branch-name"><?= htmlspecialchars($branch['branch_name']) ?></p>
                                <p class="address">📍 <?= htmlspecialchars($branch['address']) ?>, <?= htmlspecialchars($branch['district_name'] ?? '') ?></p>
                            </div>
                            <div class="hospital-card-footer">
                                <a href="tel:<?= htmlspecialchars($branch['hotline'] ?? '') ?>" class="hotline-btn">📞 <?= htmlspecialchars($branch['hotline'] ?? 'N/A') ?></a>
                                <!-- The link now correctly goes to the hospital's main profile -->
                                <a href="hospital_profile.php?id=<?= $branch['hospital_id'] ?>" class="btn-details">বিস্তারিত</a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-results"><p>আপনার ফিল্টার অনুযায়ী কোনো অনুমোদিত হাসপাতাল খুঁজে পাওয়া যায়নি।</p></div>
                <?php endif; ?>
            </div>
        </div>
    </section>
</main>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        $('#district_select').select2({ placeholder: "জেলা নির্বাচন করুন", allowClear: true });
        $('#hospital_type_select').select2({ placeholder: "হাসপাতালের ধরন", allowClear: true, minimumResultsForSearch: Infinity });
    });
</script>
<?php $conn->close(); include_once('includes/footer.php'); ?>
