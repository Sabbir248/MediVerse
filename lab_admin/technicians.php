<?php
session_start();
require_once '../includes/db_config.php';

// Check if user is hospital or lab admin
$user_id = null;
$role = null;
$branch_id = null;

if (isset($_SESSION['admin_user_id']) && in_array($_SESSION['admin_user_role'], ['HospitalAdmin', 'LabAdmin'])) {
    $user_id = $_SESSION['admin_user_id'];
    $role = $_SESSION['admin_user_role'];
    $branch_id = $_SESSION['admin_branch_id'] ?? null;
} elseif (isset($_SESSION['user_id']) && in_array($_SESSION['role'], ['HospitalAdmin', 'LabAdmin'])) {
    $user_id = $_SESSION['user_id'];
    $role = $_SESSION['role'];
} else {
    header("Location: ../admin/index.php"); 
    exit();
}

// Get hospital/branch info
if ($role === 'HospitalAdmin') {
    $stmt = $conn->prepare("SELECT hospital_id FROM hospital_admins WHERE user_id = ? AND is_active = 1");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $hospital_id = $stmt->get_result()->fetch_assoc()['hospital_id'] ?? null;
    
    if (!$hospital_id) {
        die("Hospital not found.");
    }
    
    $branches_stmt = $conn->prepare("SELECT id, branch_name FROM hospital_branches WHERE hospital_id = ? AND status = 'Active' AND deleted_at IS NULL");
    $branches_stmt->bind_param("i", $hospital_id);
    $branches_stmt->execute();
    $branches = $branches_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $branch_id = $_GET['branch_id'] ?? ($branches[0]['id'] ?? null);
} else {
    if (!$branch_id) {
        $stmt = $conn->prepare("SELECT branch_id FROM lab_admins WHERE user_id = ? AND is_active = 1");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $branch_id = $stmt->get_result()->fetch_assoc()['branch_id'] ?? null;
    }
    $branches = [];
}

if (!$branch_id) {
    die("Branch not found. Please contact administrator.");
}

$success = $error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'assign_specialization') {
        $technician_id = (int)$_POST['technician_id'];
        $category_id = (int)$_POST['category_id'];
        
        $stmt = $conn->prepare("SELECT id FROM technician_specializations WHERE technician_id = ? AND category_id = ?");
        $stmt->bind_param("ii", $technician_id, $category_id);
        $stmt->execute();
        
        if ($stmt->get_result()->num_rows > 0) {
            $error = "এই বিশেষীকরণ ইতিমধ্যে অ্যাসাইন করা আছে!";
        } else {
            $stmt = $conn->prepare("INSERT INTO technician_specializations (technician_id, category_id, created_at) VALUES (?, ?, NOW())");
            $stmt->bind_param("ii", $technician_id, $category_id);
            if ($stmt->execute()) {
                $success = "বিশেষীকরণ অ্যাসাইন করা হয়েছে!";
            } else {
                $error = "অ্যাসাইন করতে ব্যর্থ হয়েছে!";
            }
        }
    } elseif ($action === 'remove_specialization') {
        $spec_id = (int)$_POST['spec_id'];
        $stmt = $conn->prepare("DELETE FROM technician_specializations WHERE id = ?");
        $stmt->bind_param("i", $spec_id);
        if ($stmt->execute()) {
            $success = "বিশেষীকরণ মুছে ফেলা হয়েছে!";
        }
    }
}

// Get lab test categories
$categories = $conn->query("SELECT id, category_name FROM lab_test_categories ORDER BY category_name")->fetch_all(MYSQLI_ASSOC);

// Get technicians with their specializations
$tech_stmt = $conn->prepare("
    SELECT t.id, t.status, u.full_name, u.phone,
           GROUP_CONCAT(DISTINCT ltc.category_name SEPARATOR ', ') as specializations
    FROM lab_technicians t
    JOIN users u ON t.user_id = u.id
    JOIN branch_technician_assoc bta ON t.id = bta.technician_id
    LEFT JOIN technician_specializations ts ON t.id = ts.technician_id
    LEFT JOIN lab_test_categories ltc ON ts.category_id = ltc.id
    WHERE bta.branch_id = ? AND t.status = 'Verified' AND bta.status = 'Active'
    GROUP BY t.id
    ORDER BY u.full_name
");
$tech_stmt->bind_param("i", $branch_id);
$tech_stmt->execute();
$technicians = $tech_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>টেকনিশিয়ান ম্যানেজমেন্ট - MediVerse</title>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../admin/admin_style.css">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #1a5f4a 0%, #2d8a6e 100%);
            --pink-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --purple-gradient: linear-gradient(135deg, #a18cd1 0%, #fbc2eb 100%);
        }
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Noto Sans Bengali', sans-serif; }
        
        .technicians-page { padding: 0; }
        
        .page-header {
            background: var(--purple-gradient);
            border-radius: 16px;
            padding: 35px;
            margin-bottom: 30px;
            color: white;
            box-shadow: 0 10px 30px rgba(161, 140, 209, 0.3);
        }
        
        .page-header h1 {
            font-size: 28px;
            margin: 0 0 10px 0;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .page-header p { margin: 0; opacity: 0.95; font-size: 16px; }
        
        /* Branch Selector */
        .branch-select {
            margin-bottom: 25px;
        }
        
        .branch-select select {
            padding: 12px 18px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 14px;
            background: white;
            min-width: 200px;
        }
        
        /* Alerts */
        .alert-card {
            border-radius: 12px;
            padding: 18px 25px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .alert-card.success {
            background: linear-gradient(135deg, #d4fc79 0%, #96e6a1 100%);
            border: 1px solid #27ae60;
        }
        
        .alert-card.error {
            background: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%);
            border: 1px solid #e74c3c;
        }
        
        .alert-card i { font-size: 22px; flex-shrink: 0; }
        .alert-card.success i { color: #27ae60; }
        .alert-card.error i { color: #e74c3c; }
        .alert-card p { margin: 0; color: #2c3e50; font-size: 14px; }
        
        /* Stats Row */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
            display: flex;
            align-items: center;
            gap: 20px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
        }
        
        .stat-card.blue::before { background: linear-gradient(180deg, #1976d2, #42a5f5); }
        .stat-card.green::before { background: linear-gradient(180deg, #388e3c, #66bb6a); }
        .stat-card.purple::before { background: linear-gradient(180deg, #9c27b0, #ba68c8); }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.12);
        }
        
        .stat-icon {
            width: 70px;
            height: 70px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            position: relative;
            z-index: 1;
        }
        
        .stat-card.blue .stat-icon { background: linear-gradient(135deg, #e3f2fd, #bbdefb); color: #1976d2; }
        .stat-card.green .stat-icon { background: linear-gradient(135deg, #e8f5e9, #c8e6c9); color: #388e3c; }
        .stat-card.purple .stat-icon { background: linear-gradient(135deg, #f3e5f5, #e1bee7); color: #9c27b0; }
        
        .stat-info { position: relative; z-index: 1; }
        .stat-info h3 { font-size: 32px; color: #2c3e50; margin-bottom: 5px; font-weight: 700; }
        .stat-info p { color: #7f8c8d; font-size: 13px; font-weight: 500; }
        
        /* Content Grid */
        .content-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 25px; }
        
        /* Content Card */
        .content-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
            margin-bottom: 30px;
            overflow: hidden;
        }
        
        .card-header {
            padding: 25px 30px;
            background: linear-gradient(135deg, #f8f9fa, #fff);
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-header h3 {
            margin: 0;
            font-size: 20px;
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .card-header h3 i { color: #9c27b0; }
        .card-header span { color: #999; font-size: 14px; }
        
        .card-body { padding: 0; }
        
        /* Technician Cards Grid */
        .tech-list {
            padding: 25px 30px;
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 20px;
        }
        
        .tech-card {
            background: #fafafa;
            border-radius: 12px;
            padding: 25px;
            border: 1px solid #eee;
            transition: all 0.3s ease;
        }
        
        .tech-card:hover {
            background: #fff;
            border-color: #9c27b0;
            box-shadow: 0 8px 30px rgba(156, 39, 176, 0.15);
        }
        
        .tech-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
        }
        
        .tech-info { display: flex; gap: 15px; align-items: center; }
        
        .tech-avatar {
            width: 56px;
            height: 56px;
            border-radius: 14px;
            background: linear-gradient(135deg, #a18cd1 0%, #fbc2eb 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            font-weight: 700;
        }
        
        .tech-details h4 {
            font-size: 17px;
            color: #2c3e50;
            margin-bottom: 6px;
        }
        
        .tech-details p {
            font-size: 13px;
            color: #7f8c8d;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .tech-details p i { color: #9c27b0; }
        
        .tech-status {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            background: #e8f5e9;
            color: #2e7d32;
        }
        
        .spec-title {
            font-size: 13px;
            color: #7f8c8d;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .spec-title i { color: #9c27b0; }
        
        .spec-tags { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 20px; }
        
        .spec-tag {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            background: #f3e5f5;
            color: #7b1fa2;
            border-radius: 20px;
            font-size: 13px;
        }
        
        .no-spec { color: #999; font-size: 14px; font-style: italic; }
        
        /* Add Specialization Form */
        .add-spec-form {
            display: flex;
            gap: 12px;
            padding-top: 18px;
            border-top: 1px solid #eee;
        }
        
        .add-spec-form select {
            flex: 1;
            padding: 12px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 14px;
            background: white;
        }
        
        .btn {
            padding: 12px 20px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #a18cd1 0%, #fbc2eb 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(156, 39, 176, 0.3);
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 30px;
            color: #7f8c8d;
        }
        
        .empty-state i {
            font-size: 60px;
            color: #ddd;
            margin-bottom: 20px;
        }
        
        .empty-state h4 {
            margin: 0 0 10px 0;
            color: #2c3e50;
            font-size: 18px;
        }
        
        .empty-state p { margin: 0; }
        
        /* Info Section */
        .info-card {
            background: linear-gradient(135deg, #f8f9fa, #fff);
            border-radius: 12px;
            padding: 30px;
            border: 1px solid #eee;
        }
        
        .info-card h4 {
            font-size: 18px;
            color: #2c3e50;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .info-card h4 i { color: #9c27b0; }
        
        .info-card p {
            color: #7f8c8d;
            font-size: 14px;
            line-height: 1.8;
        }
        
        @media (max-width: 1200px) {
            .content-grid { grid-template-columns: 1fr; }
            .stats-row { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 768px) {
            .stats-row { grid-template-columns: 1fr; }
            .tech-list { grid-template-columns: 1fr; }
            .add-spec-form { flex-direction: column; }
        }
    </style>
</head>
<body>
    <?php include_once('includes/header.php'); ?>
    
    <div class="admin-body-container">
        <?php include_once('includes/sidebar.php'); ?>
        
        <main class="admin-main-content">
            <div class="admin-content">
                <div class="technicians-page">
                    <!-- Page Header -->
                    <div class="page-header">
                        <h1><i class="fas fa-users-cog"></i> টেকনিশিয়ান ম্যানেজমেন্ট</h1>
                        <p>আপনার ল্যাবের টেকনিশিয়ানদের বিশেষীকরণ পরিচালনা করুন</p>
                    </div>
                    
                    <!-- Alerts -->
                    <?php if ($success): ?>
                        <div class="alert-card success">
                            <i class="fas fa-check-circle"></i>
                            <p><?= $success ?></p>
                        </div>
                    <?php endif; ?>
                    <?php if ($error): ?>
                        <div class="alert-card error">
                            <i class="fas fa-exclamation-circle"></i>
                            <p><?= $error ?></p>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Branch Selector -->
                    <?php if (!empty($branches)): ?>
                    <div class="branch-select">
                        <form method="GET">
                            <select name="branch_id" onchange="this.form.submit()">
                                <?php foreach ($branches as $b): ?>
                                    <option value="<?= $b['id'] ?>" <?= $b['id'] == $branch_id ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($b['branch_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Stats -->
                    <div class="stats-row">
                        <div class="stat-card blue">
                            <div class="stat-icon"><i class="fas fa-users"></i></div>
                            <div class="stat-info">
                                <h3><?= count($technicians) ?></h3>
                                <p>মোট টেকনিশিয়ান</p>
                            </div>
                        </div>
                        <div class="stat-card green">
                            <div class="stat-icon"><i class="fas fa-user-check"></i></div>
                            <div class="stat-info">
                                <h3><?= count($technicians) ?></h3>
                                <p>ভেরিফাইড</p>
                            </div>
                        </div>
                        <div class="stat-card purple">
                            <div class="stat-icon"><i class="fas fa-flask"></i></div>
                            <div class="stat-info">
                                <h3><?= count($categories) ?></h3>
                                <p>বিশেষীকরণ</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="content-grid">
                        <!-- Technicians -->
                        <div class="content-card">
                            <div class="card-header">
                                <h3><i class="fas fa-users"></i> টেকনিশিয়ান তালিকা</h3>
                                <span><?= count($technicians) ?> জন</span>
                            </div>
                            <div class="card-body">
                                <?php if (empty($technicians)): ?>
                                    <div class="empty-state">
                                        <i class="fas fa-user-slash"></i>
                                        <h4>কোনো টেকনিশিয়ান নেই</h4>
                                        <p>এই শাখায় কোনো ভেরিফাইড টেকনিশিয়ান নেই</p>
                                    </div>
                                <?php else: ?>
                                    <div class="tech-list">
                                        <?php foreach ($technicians as $tech): ?>
                                            <div class="tech-card">
                                                <div class="tech-header">
                                                    <div class="tech-info">
                                                        <div class="tech-avatar">
                                                            <?= mb_substr(htmlspecialchars($tech['full_name']), 0, 1, 'UTF-8') ?>
                                                        </div>
                                                        <div class="tech-details">
                                                            <h4><?= htmlspecialchars($tech['full_name']) ?></h4>
                                                            <p><i class="fas fa-phone"></i> <?= htmlspecialchars($tech['phone']) ?></p>
                                                        </div>
                                                    </div>
                                                    <span class="tech-status"><?= $tech['status'] ?></span>
                                                </div>
                                                
                                                <div class="spec-title">
                                                    <i class="fas fa-tags"></i> বিশেষীকরণ
                                                </div>
                                                
                                                <?php if (!empty($tech['specializations'])): ?>
                                                    <div class="spec-tags">
                                                        <?php foreach (explode(',', $tech['specializations']) as $spec): ?>
                                                            <span class="spec-tag"><?= htmlspecialchars(trim($spec)) ?></span>
                                                        <?php endforeach; ?>
                                                    </div>
                                                <?php else: ?>
                                                    <p class="no-spec">কোনো বিশেষীকরণ নেই</p>
                                                <?php endif; ?>
                                                
                                                <form method="POST" class="add-spec-form">
                                                    <input type="hidden" name="action" value="assign_specialization">
                                                    <input type="hidden" name="technician_id" value="<?= $tech['id'] ?>">
                                                    <select name="category_id" required>
                                                        <option value="">বিশেষীকরণ যোগ করুন</option>
                                                        <?php foreach ($categories as $cat): ?>
                                                            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['category_name']) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <button type="submit" class="btn btn-primary">
                                                        <i class="fas fa-plus"></i> যোগ
                                                    </button>
                                                </form>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Info Card -->
                        <div class="content-card">
                            <div class="card-header">
                                <h3><i class="fas fa-info-circle"></i> তথ্য</h3>
                            </div>
                            <div class="card-body">
                                <div class="info-card">
                                    <h4><i class="fas fa-lightbulb"></i> টেকনিশিয়ান ম্যানেজমেন্ট</h4>
                                    <p>এই পৃষ্ঠায় আপনার ল্যাবের সমস্ত টেকনিশিয়ান দেখতে পারবেন এবং তাদের বিভিন্ন বিশেষীকরণ অ্যাসাইন করতে পারবেন। প্রতিটি টেকনিশিয়ানের জন্য সংশ্লিষ্ট বিভাগের টেস্টের জন্য বিশেষীকরণ যোগ করুন যাতে তারা সঠিক কাজ পেতে পারে।</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
