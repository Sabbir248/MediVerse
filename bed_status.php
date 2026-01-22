<?php
include_once('includes/db_config.php');
include_once('includes/header.php');

// --- Fetch data for filters ---
$districts = $conn->query("SELECT * FROM districts ORDER BY name ASC");

// --- Using the View `v_live_bed_status` for faster and cleaner queries ---
$sql = "SELECT * FROM v_live_bed_status";

// --- Apply filters on the View based on user selection ---
$where_clauses = [];
if (!empty($_GET['district_id'])) {
    $district_id = (int)$_GET['district_id'];
    $where_clauses[] = "district_id = $district_id";
}
if (!empty($_GET['hospital_type'])) {
    $hospital_type = $conn->real_escape_string($_GET['hospital_type']);
    $where_clauses[] = "hospital_type = '$hospital_type'";
}
if (!empty($_GET['bed_type'])) {
    $bed_type = $conn->real_escape_string($_GET['bed_type']);
    $where_clauses[] = "bed_type = '$bed_type'";
}

if (!empty($where_clauses)) {
    $sql .= " WHERE " . implode(' AND ', $where_clauses);
}

// Order the final results
$sql .= " ORDER BY hospital_name ASC, FIELD(bed_type, 'ICU', 'CCU', 'Cabin', 'Ward')";
$beds_result = $conn->query($sql);

// Failsafe for debugging
if (!$beds_result) {
    die("SQL Error: " . $conn->error);
}
?>

<head>
    <!-- Add Select2 CSS for filter dropdowns -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .select2-container { width: 100% !important; }
        .select2-container--default .select2-selection--single { height: 45px !important; border: 1px solid #dcdfe6 !important; border-radius: 8px !important; padding: 8px 12px; }
        .select2-container--default .select2-selection--single .select2-selection__arrow { height: 43px !important; }
    </style>
</head>

<main>
    <section class="page-header">
        <div class="container">
            <h1>লাইভ বেড স্ট্যাটাস</h1>
            <p>আপনার প্রয়োজন অনুযায়ী জেলাভিত্তিক হাসপাতালে খালি বেডের তথ্য রিয়েল-টাইমে দেখুন।</p>
        </div>
    </section>

    <!-- Filter Section -->
    <section class="filter-section">
        <div class="container">
            <form action="bed_status.php" method="GET" class="filter-form" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
                <div class="filter-item">
                    <select name="district_id" id="district_select">
                        <option value=""></option>
                        <?php if($districts && $districts->num_rows > 0) { $districts->data_seek(0); while($dist = $districts->fetch_assoc()): ?>
                            <option value="<?= $dist['id'] ?>" <?= (($_GET['district_id'] ?? '') == $dist['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($dist['name']) ?>
                            </option>
                        <?php endwhile; } ?>
                    </select>
                </div>
                <div class="filter-item">
                    <select name="hospital_type" id="hospital_type_select">
                        <option value=""></option>
                        <option value="Government" <?= (($_GET['hospital_type'] ?? '') == 'Government') ? 'selected' : '' ?>>সরকারি</option>
                        <option value="Private" <?= (($_GET['hospital_type'] ?? '') == 'Private') ? 'selected' : '' ?>>বেসরকারি</option>
                    </select>
                </div>
                <div class="filter-item">
                    <select name="bed_type" id="bed_type_select">
                        <option value=""></option>
                        <option value="ICU" <?= (($_GET['bed_type'] ?? '') == 'ICU') ? 'selected' : '' ?>>ICU</option>
                        <option value="CCU" <?= (($_GET['bed_type'] ?? '') == 'CCU') ? 'selected' : '' ?>>CCU</option>
                        <option value="Cabin" <?= (($_GET['bed_type'] ?? '') == 'Cabin') ? 'selected' : '' ?>>Cabin</option>
                        <option value="Ward" <?= (($_GET['bed_type'] ?? '') == 'Ward') ? 'selected' : '' ?>>Ward</option>
                    </select>
                </div>
                <div class="filter-item">
                    <button type="submit" class="btn btn-filter">🔍 খুঁজুন</button>
                </div>
            </form>
        </div>
    </section>

    <!-- Bed Status Card-based List -->
    <div class="bed-status-list-container">
        <?php if($beds_result && $beds_result->num_rows > 0): ?>
            <?php while($bed = $beds_result->fetch_assoc()): ?>
                <div class="bed-status-card">
                    <div class="hospital-info">
                        <h3 class="hospital-name"><?= htmlspecialchars($bed['hospital_name']) ?></h3>
                        <p class="branch-name"><?= htmlspecialchars($bed['branch_name']) ?></p>
                    </div>
                    <div class="bed-info">
                        <span class="bed-type-badge type-<?= strtolower($bed['bed_type']) ?>"><?= htmlspecialchars($bed['bed_type']) ?></span>
                    </div>
                    <div class="availability-info">
                        <span class="available-count"><?= htmlspecialchars($bed['available_beds']) ?></span>
                        <p>টি বেড খালি</p>
                    </div>
                     <div class="availability-info">
                        <span class="available-count" style="font-size: 22px; color: var(--secondary-color);">৳<?= $bed['avg_cost_per_day'] > 0 ? number_format($bed['avg_cost_per_day'], 0) : 'N/A' ?></span>
                        <p>গড় ভাড়া (দৈনিক)</p>
                    </div>
                    <div class="action-info">
                        <a href="book_bed.php?branch_id=<?= $bed['branch_id'] ?>&bed_type=<?= $bed['bed_type'] ?>" class="btn btn-apply">আবেদন করুন</a>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="no-results" style="padding: 40px; text-align:center; background: white; border-radius: 12px;">
                <p>আপনার ফিল্টার অনুযায়ী কোনো খালি বেড পাওয়া যায়নি।</p>
            </div>
        <?php endif; ?>
    </div>
</main>

<!-- JavaScript Libraries and initialization -->
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        $('#district_select').select2({ placeholder: "জেলা নির্বাচন করুন", allowClear: true });
        $('#hospital_type_select').select2({ placeholder: "হাসপাতালের ধরন", allowClear: true, minimumResultsForSearch: Infinity });
        $('#bed_type_select').select2({ placeholder: "বেডের ধরন", allowClear: true, minimumResultsForSearch: Infinity });
    });
</script>

<?php
if($districts) { $districts->data_seek(0); }
$conn->close();
include_once('includes/footer.php');
?>
