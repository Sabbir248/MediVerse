<?php
include_once('includes/header.php');

if ($_SESSION['technician_status'] !== 'Verified') {
    echo "<div class='admin-main-content'><section class='admin-content'><div class='notice-box'><h3>আপনার প্রোফাইল ভেরিফাই করা হয়নি।</h3><p>সিস্টেম অ্যাডমিনের অ্যাপ্রুভালের জন্য অপেক্ষা করুন।</p></div></section></div>";
    include_once('includes/footer.php'); 
    exit();
}

$technician_id = $_SESSION['technician_id'];
$user_id = $_SESSION['admin_user_id'];
$success = ''; 
$error = '';

// Handle Join Request Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_to_join'])) {
    $branch_id = (int)$_POST['branch_id'];
    try {
        // Global check: Is this technician already active or pending in ANY hospital branch?
        $global_check_stmt = $conn->prepare("SELECT ba.status, hb.branch_name, h.name as hospital_name 
                                            FROM branch_technician_assoc ba
                                            JOIN hospital_branches hb ON ba.branch_id = hb.id
                                            JOIN hospitals h ON hb.hospital_id = h.id
                                            WHERE ba.technician_id = ? AND ba.status IN ('Active', 'Pending')
                                            LIMIT 1");
        $global_check_stmt->bind_param("i", $technician_id);
        $global_check_stmt->execute();
        $global_q = $global_check_stmt->get_result();
        
        if ($global_row = $global_q->fetch_assoc()) {
            if ($global_row['status'] === 'Active') {
                throw new Exception("আপনি ইতিমধ্যে " . htmlspecialchars($global_row['hospital_name'] . " (" . $global_row['branch_name'] . ")") . " এর সাথে যুক্ত আছেন।");
            } else {
                throw new Exception("আপনার একটি আবেদন ইতিমধ্যে " . htmlspecialchars($global_row['hospital_name'] . " (" . $global_row['branch_name'] . ")") . " এ পেন্ডিং অবস্থায় আছে।");
            }
        }
        
        // Joining date will be set upon approval. We use CURDATE() as a placeholder.
        $stmt = $conn->prepare("INSERT INTO branch_technician_assoc (branch_id, technician_id, joining_date, status, requested_by_user_id) VALUES (?, ?, CURDATE(), 'Pending', ?)");
        $stmt->bind_param("iii", $branch_id, $technician_id, $user_id);
        if ($stmt->execute()) {
            $success = "আপনার আবেদনটি সফলভাবে জমা হয়েছে। সংশ্লিষ্ট হাসপাতাল কর্তৃপক্ষের অ্যাপ্রুভালের জন্য অপেক্ষা করুন।";
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Fetch data for filters
$divisions_stmt = $conn->prepare("SELECT id, name FROM divisions ORDER BY name");
$divisions_stmt->execute();
$divisions = $divisions_stmt->get_result();
$districts = []; 
$upazilas = []; 
$branches = [];
$selected_division = $_GET['division_id'] ?? '';
$selected_district = $_GET['district_id'] ?? '';
$selected_upazila = $_GET['upazila_id'] ?? '';

if ($selected_division) { 
    $districts_stmt = $conn->prepare("SELECT id, name FROM districts WHERE division_id = ? ORDER BY name");
    $districts_stmt->bind_param("i", $selected_division); 
    $districts_stmt->execute(); 
    $districts = $districts_stmt->get_result(); 
}

if ($selected_district) {
    $upazilas_stmt = $conn->prepare("SELECT id, name FROM upazilas WHERE district_id = ? ORDER BY name");
    $upazilas_stmt->bind_param("i", $selected_district);
    $upazilas_stmt->execute();
    $upazilas = $upazilas_stmt->get_result();
}

if ($selected_upazila) {
    $branches_stmt = $conn->prepare("SELECT h.name, hb.id, hb.branch_name FROM hospital_branches hb JOIN hospitals h ON hb.hospital_id = h.id WHERE hb.upazila_id = ? AND hb.status = 'Active' AND h.status = 'Active'");
    $branches_stmt->bind_param("i", $selected_upazila);
    $branches_stmt->execute();
    $branches = $branches_stmt->get_result();
}
?>

<style>
    .join-hospital-page { padding: 0; }
    .page-header {
        background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        border-radius: 16px;
        padding: 35px;
        margin-bottom: 30px;
        color: white;
        box-shadow: 0 10px 30px rgba(240, 147, 251, 0.3);
    }
    .page-header h1 { font-size: 28px; margin: 0 0 10px 0; display: flex; align-items: center; gap: 15px; }
    .page-header p { margin: 0; opacity: 0.95; font-size: 16px; }
    
    .alert-card { border-radius: 12px; padding: 20px 25px; margin-bottom: 30px; display: flex; align-items: center; gap: 15px; }
    .alert-card.success { background: #e8f5e9; border: 1px solid #2e7d32; color: #1b5e20; }
    .alert-card.error { background: #ffebee; border: 1px solid #c62828; color: #b71c1c; }

    .content-card { background: white; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); margin-bottom: 30px; overflow: hidden; }
    .card-header { padding: 25px 30px; background: #f8f9fa; border-bottom: 1px solid #eee; }
    .card-body { padding: 30px; }
    
    .filter-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; }
    .filter-group select { width: 100%; padding: 14px; border: 2px solid #e0e0e0; border-radius: 10px; background: white; }
    
    .branches-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px; }
    .branch-card {
        background: #f8f9fa; border-radius: 12px; padding: 20px; display: flex; align-items: center; gap: 15px;
        border-left: 4px solid #f5576c; transition: all 0.3s ease;
    }
    .branch-card:hover { transform: translateX(5px); background: #eee; }
    .branch-icon {
        width: 50px; height: 50px; background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        border-radius: 10px; display: flex; align-items: center; justify-content: center; color: white; font-size: 20px; flex-shrink: 0;
    }
    .apply-btn {
        padding: 10px 20px; background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        color: white; border: none; border-radius: 8px; font-weight: 600; cursor: pointer;
    }

    @media (max-width: 768px) {
        .page-header { padding: 25px; text-align: center; }
        .page-header h1 { justify-content: center; flex-direction: column; }
        .filter-grid { grid-template-columns: 1fr; }
        .branches-grid { grid-template-columns: 1fr; }
        .branch-card { flex-direction: column; text-align: center; }
        .apply-btn { width: 100%; }
        .card-body { padding: 15px; }
    }
</style>

<div class="join-hospital-page">
    <div class="join-hospital-content-wrapper">
        
        <!-- Page Header -->
        <div class="page-header">
            <h1><i class="fas fa-hospital"></i> হাসপাতালে যোগদান</h1>
            <p>আপনার পছন্দের এলাকা অনুযায়ী হাসপাতাল খুঁজে আবেদন করুন।</p>
        </div>
        
        <!-- Alerts -->
        <?php if($error): ?>
            <div class="alert-card error">
                <i class="fas fa-exclamation-circle"></i>
                <p><?= htmlspecialchars($error) ?></p>
            </div>
        <?php endif; ?>
        
        <?php if($success): ?>
            <div class="alert-card success">
                <i class="fas fa-check-circle"></i>
                <p><?= htmlspecialchars($success) ?></p>
            </div>
        <?php endif; ?>
        
        <!-- Location Filter -->
        <div class="content-card">
            <div class="card-header">
                <h3><i class="fas fa-map-marker-alt"></i> এলাকা নির্বাচন করুন</h3>
            </div>
            <div class="card-body">
                <div class="location-filter">
                    <form id="filter-form" method="GET" action="join_hospital.php" class="filter-form">
                        <div class="filter-grid">
                            <div class="filter-group">
                                <label>বিভাগ</label>
                                <select name="division_id" onchange="this.form.submit()">
                                    <option value="">-- নির্বাচন করুন --</option>
                                    <?php while($div = $divisions->fetch_assoc()): ?>
                                        <option value="<?= $div['id'] ?>" <?= $selected_division == $div['id'] ? 'selected' : '' ?>><?= htmlspecialchars($div['name']) ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="filter-group">
                                <label>জেলা</label>
                                <select name="district_id" onchange="this.form.submit()" <?= !$selected_division ? 'disabled' : '' ?>>
                                    <option value="">-- নির্বাচন করুন --</option>
                                    <?php if($districts){ while($dist = $districts->fetch_assoc()): ?>
                                        <option value="<?= $dist['id'] ?>" <?= $selected_district == $dist['id'] ? 'selected' : '' ?>><?= htmlspecialchars($dist['name']) ?></option>
                                    <?php endwhile; } ?>
                                </select>
                            </div>
                            <div class="filter-group">
                                <label>উপজেলা</label>
                                <select name="upazila_id" onchange="this.form.submit()" <?= !$selected_district ? 'disabled' : '' ?>>
                                    <option value="">-- নির্বাচন করুন --</option>
                                    <?php if($upazilas){ while($up = $upazilas->fetch_assoc()): ?>
                                        <option value="<?= $up['id'] ?>" <?= $selected_upazila == $up['id'] ? 'selected' : '' ?>><?= htmlspecialchars($up['name']) ?></option>
                                    <?php endwhile; } ?>
                                </select>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Branches List -->
        <?php if($selected_upazila && $branches && $branches->num_rows > 0): ?>
            <div class="content-card">
                <div class="card-header">
                    <h3><i class="fas fa-building"></i> <?= htmlspecialchars($upazilas->fetch_assoc()['name'] ?? '') ?> উপজেমূলক যন্ত্রাংশহাসপাতালের শাখাসমূহ</h3>
                </div>
                <div class="card-body">
                    <div class="branches-grid">
                        <?php 
                        $branches->data_seek(0);
                        while($br = $branches->fetch_assoc()): 
                        ?>
                            <div class="branch-card">
                                <div class="branch-icon">
                                    <i class="fas fa-hospital-alt"></i>
                                </div>
                                <div class="branch-info">
                                    <h4><?= htmlspecialchars($br['name']) ?></h4>
                                    <p><?= htmlspecialchars($br['branch_name']) ?></p>
                                </div>
                                <form action="join_hospital.php" method="POST">
                                    <input type="hidden" name="branch_id" value="<?= $br['id'] ?>">
                                    <button type="submit" name="apply_to_join" class="apply-btn">
                                        <i class="fas fa-paper-plane"></i> আবেদন
                                    </button>
                                </form>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
        <?php elseif($selected_upazila): ?>
            <div class="content-card">
                <div class="card-header">
                    <h3><i class="fas fa-search"></i> ফলাফল</h3>
                </div>
                <div class="card-body">
                    <div class="empty-state">
                        <i class="fas fa-search"></i>
                        <h4>কোনো হাসপাতাল পাওয়া যায়নি</h4>
                        <p>এই উপজেলায় কোনো অনুমোদিত হাসপাতাল পাওয়া যায়নি। অন্য কোনো এলাকা বাছাই করুন।</p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </section>
    </div><!-- .join-hospital-content-wrapper -->
</div><!-- .join-hospital-page -->

<?php include_once('includes/footer.php'); ?>
