<?php
session_start();
require_once('includes/db_config.php');

$pharmacy_id = (int)($_GET['id'] ?? 0);

// Fetch pharmacy details
$stmt = $conn->prepare("
    SELECT 
        p.*,
        hb.branch_name,
        d.name as district,
        h.name as hospital_name
    FROM pharmacies p
    LEFT JOIN hospital_branches hb ON p.branch_id = hb.id
    LEFT JOIN hospitals h ON hb.hospital_id = h.id
    LEFT JOIN upazilas u ON hb.upazila_id = u.id
    LEFT JOIN districts d ON u.district_id = d.id
    WHERE p.id = ? AND p.status = 'Active'
");
$stmt->bind_param("i", $pharmacy_id);
$stmt->execute();
$pharmacy = $stmt->get_result()->fetch_assoc();

if (!$pharmacy) {
    die("Pharmacy not found or inactive.");
}

// Fetch available medicines
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';

$where_clauses = ["ps.pharmacy_id = ? AND ps.quantity > 0"];
$params = [$pharmacy_id];
$types = "i";

if (!empty($search)) {
    $where_clauses[] = "(m.name LIKE ? OR m.generic_name LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

if (!empty($category)) {
    $where_clauses[] = "m.category = ?";
    $params[] = $category;
    $types .= "s";
}

$where_sql = implode(' AND ', $where_clauses);

$sql = "
    SELECT 
        m.*,
        ps.quantity,
        ps.price_per_piece,
        ps.expiry_date
    FROM pharmacy_stock ps
    JOIN medicines m ON ps.medicine_id = m.id
    WHERE $where_sql
    ORDER BY m.name
";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$medicines = $stmt->get_result();

// Get categories
$categories = $conn->query("
    SELECT DISTINCT m.category 
    FROM pharmacy_stock ps
    JOIN medicines m ON ps.medicine_id = m.id
    WHERE ps.pharmacy_id = $pharmacy_id AND ps.quantity > 0
    ORDER BY m.category
");

include_once('includes/header.php');
?>

<style>
/* Pharmacy Visit Page Styles */
.pharmacy-visit-page {
    background: linear-gradient(135deg, #e8f5e9 0%, #f1f8e9 100%);
    min-height: 100vh;
    padding: 40px 20px;
}

.pharmacy-visit-container {
    max-width: 1100px;
    margin: 0 auto;
}

/* Back Link */
.back-link {
    margin-bottom: 25px;
}

.back-link a {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: #27ae60;
    text-decoration: none;
    font-weight: 600;
    padding: 10px 18px;
    background: #fff;
    border-radius: 10px;
    transition: all 0.3s ease;
}

.back-link a:hover {
    background: #27ae60;
    color: #fff;
}

/* Pharmacy Header Card */
.pharmacy-header-card {
    background: #fff;
    border-radius: 24px;
    padding: 35px;
    margin-bottom: 30px;
    box-shadow: 0 10px 40px rgba(39, 174, 96, 0.12);
    position: relative;
    overflow: hidden;
}

.pharmacy-header-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 6px;
    background: linear-gradient(90deg, #27ae60, #2ecc71, #58d68d);
}

.pharmacy-header-main {
    display: flex;
    align-items: flex-start;
    gap: 25px;
    margin-bottom: 25px;
}

.pharmacy-icon-large {
    width: 80px;
    height: 80px;
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 36px;
    flex-shrink: 0;
}

.pharmacy-icon-large.hospital {
    background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
}

.pharmacy-icon-large.outside {
    background: linear-gradient(135deg, #fce4ec 0%, #f8bbd9 100%);
}

.pharmacy-header-info {
    flex: 1;
}

.pharmacy-badge-large {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 14px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 12px;
}

.pharmacy-badge-large.hospital {
    background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
    color: #1565c0;
}

.pharmacy-badge-large.outside {
    background: linear-gradient(135deg, #fce4ec 0%, #f8bbd9 100%);
    color: #c62828;
}

.pharmacy-header-info h1 {
    font-size: 26px;
    font-weight: 800;
    color: #1a1a2e;
    margin: 0 0 8px 0;
}

.pharmacy-subtitle {
    font-size: 15px;
    color: #5a6c7d;
    margin: 0 0 5px 0;
}

.pharmacy-location {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
    color: #5a6c7d;
}

.pharmacy-location i {
    color: #27ae60;
}

.pharmacy-contact-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    padding-top: 25px;
    border-top: 1px solid #f0f0f0;
}

.contact-card {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 15px;
    background: #f8fafc;
    border-radius: 12px;
}

.contact-card-icon {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
}

.contact-card-icon.phone {
    background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
}

.contact-card-icon.email {
    background: linear-gradient(135deg, #fce4ec 0%, #f8bbd9 100%);
}

.contact-card-content {
    flex: 1;
}

.contact-card-label {
    font-size: 11px;
    color: #718096;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 3px;
}

.contact-card-value {
    font-size: 14px;
    font-weight: 700;
    color: #1a1a2e;
}

/* Delivery Button */
.btn-delivery-large {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    padding: 16px 28px;
    background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
    color: #fff;
    text-decoration: none;
    border-radius: 14px;
    font-size: 15px;
    font-weight: 700;
    transition: all 0.3s ease;
    margin-top: 20px;
}

.btn-delivery-large:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 30px rgba(231, 76, 60, 0.35);
    color: #fff;
}

/* Search Section */
.medicine-search-section {
    background: #fff;
    border-radius: 20px;
    padding: 28px;
    margin-bottom: 30px;
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.06);
}

.medicine-search-section h2 {
    font-size: 20px;
    font-weight: 700;
    color: #1a1a2e;
    margin: 0 0 20px 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.medicine-filter-form {
    display: grid;
    grid-template-columns: 2fr 1fr auto;
    gap: 15px;
    align-items: center;
}

.search-input-group {
    position: relative;
}

.search-input-group i {
    position: absolute;
    left: 18px;
    top: 50%;
    transform: translateY(-50%);
    color: #27ae60;
    font-size: 16px;
}

.search-input-group input {
    width: 100%;
    padding: 16px 18px 16px 50px;
    border: 2px solid #e2e8f0;
    border-radius: 12px;
    font-size: 15px;
    font-weight: 600;
    transition: all 0.3s ease;
}

.search-input-group input:focus {
    outline: none;
    border-color: #27ae60;
    box-shadow: 0 0 0 4px rgba(39, 174, 96, 0.1);
}

.medicine-filter-form select {
    padding: 16px 18px;
    border: 2px solid #e2e8f0;
    border-radius: 12px;
    font-size: 15px;
    font-weight: 600;
    background: #fff;
    cursor: pointer;
    transition: all 0.3s ease;
}

.medicine-filter-form select:focus {
    outline: none;
    border-color: #27ae60;
}

.btn-filter {
    padding: 16px 28px;
    background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
    color: #fff;
    border: none;
    border-radius: 12px;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-filter:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(39, 174, 96, 0.35);
}

/* Medicine List */
.medicine-list {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.medicine-item {
    background: #fff;
    border-radius: 18px;
    padding: 25px;
    display: flex;
    align-items: center;
    gap: 20px;
    box-shadow: 0 6px 25px rgba(0, 0, 0, 0.06);
    transition: all 0.3s ease;
}

.medicine-item:hover {
    transform: translateX(5px);
    box-shadow: 0 10px 35px rgba(39, 174, 96, 0.12);
}

.medicine-icon {
    width: 60px;
    height: 60px;
    border-radius: 14px;
    background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 26px;
    flex-shrink: 0;
}

.medicine-details {
    flex: 1;
}

.medicine-details h3 {
    font-size: 18px;
    font-weight: 700;
    color: #1a1a2e;
    margin: 0 0 5px 0;
}

.generic-name {
    font-size: 14px;
    color: #718096;
    margin: 0 0 10px 0;
}

.medicine-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.category-badge {
    padding: 5px 10px;
    background: #e3f2fd;
    color: #1565c0;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
}

.strength, .manufacturer {
    padding: 5px 10px;
    background: #f8fafc;
    color: #5a6c7d;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 600;
}

.medicine-pricing {
    text-align: right;
    min-width: 120px;
}

.price {
    font-size: 24px;
    font-weight: 800;
    color: #27ae60;
}

.per-unit {
    font-size: 12px;
    color: #718096;
    margin-bottom: 8px;
}

.stock-info {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%);
    color: #2e7d32;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
}

.stock-info i {
    color: #27ae60;
}

/* No Medicines */
.no-medicines {
    text-align: center;
    padding: 80px 40px;
    background: #fff;
    border-radius: 20px;
}

.no-medicines i {
    font-size: 64px;
    color: #cbd5e0;
    margin-bottom: 20px;
}

.no-medicines h3 {
    font-size: 24px;
    font-weight: 700;
    color: #1a1a2e;
    margin: 0 0 10px 0;
}

.no-medicines p {
    color: #718096;
    margin: 0;
}

/* Responsive */
@media (max-width: 768px) {
    .pharmacy-visit-page {
        padding: 25px 15px;
    }
    
    .pharmacy-header-main {
        flex-direction: column;
        align-items: center;
        text-align: center;
    }
    
    .medicine-filter-form {
        grid-template-columns: 1fr;
    }
    
    .medicine-item {
        flex-direction: column;
        text-align: center;
    }
    
    .medicine-pricing {
        text-align: center;
    }
    
    .medicine-meta {
        justify-content: center;
    }
}
</style>

<div class="pharmacy-visit-page">
    <div class="pharmacy-visit-container">
        <!-- Back Link -->
        <div class="back-link">
            <a href="pharmacies.php">← Back to Pharmacies</a>
        </div>

        <!-- Pharmacy Header Card -->
        <div class="pharmacy-header-card">
            <div class="pharmacy-header-main">
                <div class="pharmacy-icon-large <?= strtolower($pharmacy['pharmacy_type']) ?>">
                    <?= $pharmacy['pharmacy_type'] === 'Hospital' ? '🏥' : '💊' ?>
                </div>
                <div class="pharmacy-header-info">
                    <div class="pharmacy-badge-large <?= strtolower($pharmacy['pharmacy_type']) ?>">
                        <?= $pharmacy['pharmacy_type'] === 'Hospital' ? '🏥 Hospital Pharmacy' : '💊 Outside Pharmacy' ?>
                    </div>
                    <h1><?= htmlspecialchars($pharmacy['name']) ?></h1>
                    
                    <?php if($pharmacy['pharmacy_type'] === 'Hospital'): ?>
                        <p class="pharmacy-subtitle">
                            <?= htmlspecialchars($pharmacy['hospital_name']) ?> - <?= htmlspecialchars($pharmacy['branch_name']) ?>
                        </p>
                        <p class="pharmacy-location">
                            <i class="fas fa-map-marker-alt"></i>
                            <?= htmlspecialchars($pharmacy['district']) ?>
                        </p>
                    <?php else: ?>
                        <p class="pharmacy-location">
                            <i class="fas fa-map-marker-alt"></i>
                            <?= htmlspecialchars($pharmacy['address']) ?>
                        </p>
                    <?php endif; ?>

                    <?php if($pharmacy['pharmacy_type'] === 'Outside'): ?>
                        <a href="pharmacy_delivery.php?pharmacy_id=<?= $pharmacy_id ?>" class="btn-delivery-large">
                            🚚 Order Home Delivery
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="pharmacy-contact-grid">
                <div class="contact-card">
                    <div class="contact-card-icon phone">📞</div>
                    <div class="contact-card-content">
                        <div class="contact-card-label">Phone</div>
                        <div class="contact-card-value"><?= htmlspecialchars($pharmacy['phone']) ?></div>
                    </div>
                </div>
                <div class="contact-card">
                    <div class="contact-card-icon email">✉️</div>
                    <div class="contact-card-content">
                        <div class="contact-card-label">Email</div>
                        <div class="contact-card-value"><?= htmlspecialchars($pharmacy['email']) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Search & Filter -->
        <div class="medicine-search-section">
            <h2>💊 Available Medicines</h2>
            <form method="GET" class="medicine-filter-form">
                <input type="hidden" name="id" value="<?= $pharmacy_id ?>">
                
                <div class="search-input-group">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" placeholder="Search by medicine name or generic name..." value="<?= htmlspecialchars($search) ?>">
                </div>

                <select name="category">
                    <option value="">All Categories</option>
                    <?php if($categories): while($cat = $categories->fetch_assoc()): ?>
                        <option value="<?= htmlspecialchars($cat['category']) ?>" <?= $category === $cat['category'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['category']) ?>
                        </option>
                    <?php endwhile; endif; ?>
                </select>

                <button type="submit" class="btn-filter">🔍 Filter</button>
            </form>
        </div>

        <!-- Medicine List -->
        <div class="medicine-list">
            <?php if($medicines && $medicines->num_rows > 0): ?>
                <?php while($med = $medicines->fetch_assoc()): ?>
                <div class="medicine-item">
                    <div class="medicine-icon">💊</div>
                    <div class="medicine-details">
                        <h3><?= htmlspecialchars($med['name']) ?></h3>
                        <p class="generic-name"><?= htmlspecialchars($med['generic_name']) ?></p>
                        <div class="medicine-meta">
                            <span class="category-badge"><?= htmlspecialchars($med['category']) ?></span>
                            <span class="strength"><?= htmlspecialchars($med['strength']) ?></span>
                            <span class="manufacturer"><?= htmlspecialchars($med['manufacturer']) ?></span>
                        </div>
                    </div>
                    <div class="medicine-pricing">
                        <div class="price">৳<?= number_format($med['price_per_piece'], 2) ?></div>
                        <div class="per-unit">per <?= $med['unit_type'] ?></div>
                        <div class="stock-info">
                            <i class="fas fa-check-circle"></i> In Stock (<?= $med['quantity'] ?>)
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-medicines">
                    <i class="fas fa-box-open"></i>
                    <h3>No medicines found</h3>
                    <p>Try adjusting your search or filters</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
$stmt->close();
$conn->close();
include_once('includes/footer.php');
?>
