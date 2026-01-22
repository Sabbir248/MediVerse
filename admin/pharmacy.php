<?php
include_once('../includes/db_config.php');
include_once('includes/header.php');

// UPDATED Security Check
if (!in_array($_SESSION['admin_user_role'], ['SuperHospitalAdmin', 'SubHospitalAdmin']) || !isset($_SESSION['admin_branch_id'])) {
    echo "<p class='admin-content'>Permission Denied.</p>"; include_once('includes/footer.php'); exit();
}

$branch_id = $_SESSION['admin_branch_id'];
$error = ''; $success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_stock'])) {
    $brand_name = $_POST['brand_name']; $generic_name = $_POST['generic_name']; $batch_number = $_POST['batch_number'];
    $quantity = (int)$_POST['quantity']; $sale_price = $_POST['sale_price']; $expiry_date = $_POST['expiry_date'];
    $conn->begin_transaction();
    try {
        $stmt_med = $conn->prepare("SELECT id FROM medicines WHERE brand_name = ? AND generic_name = ?");
        $stmt_med->bind_param("ss", $brand_name, $generic_name); $stmt_med->execute(); $med_result = $stmt_med->get_result();
        if ($med_row = $med_result->fetch_assoc()) { $medicine_id = $med_row['id']; } 
        else {
            $stmt_insert_med = $conn->prepare("INSERT INTO medicines (brand_name, generic_name) VALUES (?, ?)");
            $stmt_insert_med->bind_param("ss", $brand_name, $generic_name); $stmt_insert_med->execute();
            $medicine_id = $stmt_insert_med->insert_id;
        }
        $stmt_stock = $conn->prepare("INSERT INTO pharmacy_stock (branch_id, medicine_id, batch_number, quantity, sale_price, expiry_date) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity), sale_price = VALUES(sale_price), expiry_date = VALUES(expiry_date)");
        $stmt_stock->bind_param("iisids", $branch_id, $medicine_id, $batch_number, $quantity, $sale_price, $expiry_date);
        $stmt_stock->execute();
        $conn->commit();
        $success = "ফার্মেসি স্টক সফলভাবে আপডেট করা হয়েছে।";
    } catch (mysqli_sql_exception $e) { $conn->rollback(); $error = "একটি ত্রুটি ঘটেছে: " . $e->getMessage(); }
}

$sql_stock = "SELECT m.brand_name, m.generic_name, ps.batch_number, ps.quantity, ps.sale_price, ps.expiry_date FROM pharmacy_stock ps JOIN medicines m ON ps.medicine_id = m.id WHERE ps.branch_id = ? ORDER BY m.brand_name, ps.expiry_date ASC";
$stmt_stock_list = $conn->prepare($sql_stock);
$stmt_stock_list->bind_param("i", $branch_id);
$stmt_stock_list->execute();
$stock_list = $stmt_stock_list->get_result();
?>
<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <h1>ফার্মেসি স্টক ম্যানেজমেন্ট</h1>
        <p>আপনার শাখার ফার্মেসিতে নতুন ঔষধের স্টক যোগ করুন এবং বর্তমান স্টক পর্যবেক্ষণ করুন।</p>
        <div class="form-container">
            <h3>নতুন স্টক যোগ করুন</h3>
            <?php if($error): ?><p class="error-msg"><?= $error ?></p><?php endif; ?>
            <?php if($success): ?><p class="success-msg"><?= $success ?></p><?php endif; ?>
            <form action="pharmacy.php" method="POST" class="data-form">
                <div class="form-row"><div class="form-group"><label>ব্র্যান্ডের নাম</label><input type="text" name="brand_name" required></div><div class="form-group"><label>জেনেরিক নাম</label><input type="text" name="generic_name"></div></div>
                <div class="form-row"><div class="form-group"><label>ব্যাচ নম্বর</label><input type="text" name="batch_number" required></div><div class="form-group"><label>পরিমাণ</label><input type="number" name="quantity" min="1" required></div></div>
                <div class="form-row"><div class="form-group"><label>বিক্রয় মূল্য (৳)</label><input type="number" name="sale_price" min="0" step="0.01" required></div><div class="form-group"><label>মেয়াদ উত্তীর্ণের তারিখ</label><input type="date" name="expiry_date" required></div></div>
                <button type="submit" name="add_stock" class="btn">স্টক যোগ করুন</button>
            </form>
        </div>
        <div class="table-container">
             <h3>আপনার শাখার বর্তমান স্টক</h3>
             <table class="data-table">
                <thead><tr><th>ব্র্যান্ড (জেনেরিক)</th><th>ব্যাচ নম্বর</th><th>পরিমাণ</th><th>বিক্রয় মূল্য (৳)</th><th>মেয়াদ</th></tr></thead>
                <tbody>
                    <?php if($stock_list && $stock_list->num_rows > 0): ?>
                        <?php while($stock = $stock_list->fetch_assoc()): $is_expired = new DateTime($stock['expiry_date']) < new DateTime(); ?>
                        <tr class="<?= $is_expired ? 'expired-row' : '' ?>"><td data-label="ঔষধ"><?= htmlspecialchars($stock['brand_name']) ?> <small>(<?= htmlspecialchars($stock['generic_name']) ?>)</small></td><td data-label="ব্যাচ"><?= htmlspecialchars($stock['batch_number']) ?></td><td data-label="পরিমাণ"><?= htmlspecialchars($stock['quantity']) ?></td><td data-label="মূল্য"><?= htmlspecialchars($stock['sale_price']) ?></td><td data-label="মেয়াদ" class="<?= $is_expired ? 'expired-text' : '' ?>"><?= date("M, Y", strtotime($stock['expiry_date'])) ?><?php if($is_expired) echo " (Expired)"; ?></td></tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5">এই শাখার ফার্মেসিতে কোনো ঔষধের স্টক পাওয়া যায়নি।</td></tr>
                    <?php endif; ?>
                </tbody>
             </table>
        </div>
    </section>
</div>
<?php include_once('includes/footer.php'); ?>
