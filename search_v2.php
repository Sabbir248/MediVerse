<?php
include_once('includes/db_config.php');
include_once('includes/header.php');

$search_term = isset($_GET['query']) ? trim($_GET['query']) : '';
$filter_type = $_GET['type'] ?? 'all';
$filter_specialization = $_GET['specialization'] ?? '';
$filter_district = $_GET['district'] ?? '';

// Get filter options
$specializations = $conn->query("SELECT id, name_bn FROM specializations ORDER BY name_bn")->fetch_all(MYSQLI_ASSOC);
$districts = $conn->query("SELECT id, name FROM districts ORDER BY name")->fetch_all(MYSQLI_ASSOC);
?>

<main>
    <section class="page-header" style="background: linear-gradient(135deg, #1a5f4a 0%, #0d3d2e 100%); padding: 40px 0; color: white;">
        <div class="container" style="max-width: 1200px; margin: 0 auto; padding: 0 20px;">
            <h1 style="font-size: 32px; margin-bottom: 10px;">🔍 উন্নত সার্চ</h1>
            <p style="opacity: 0.9;">ডাক্তার, হাসপাতাল, ল্যাব টেস্ট, ঔষধ এবং রক্তদাতা খুঁজুন</p>
        </div>
    </section>

    <div class="search-container" style="max-width: 1200px; margin: 0 auto; padding: 20px;">
        
        <!-- Advanced Search Form -->
        <form method="GET" class="search-form" style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); margin-bottom: 30px;">
            <div style="display: flex; gap: 15px; flex-wrap: wrap; align-items: flex-end;">
                <div style="flex: 2; min-width: 250px;">
                    <label style="display: block; margin-bottom: 8px; color: #333; font-weight: 500;">অনুসন্ধান</label>
                    <input type="text" name="query" value="<?= htmlspecialchars($search_term) ?>" 
                           placeholder="ডাক্তার, হাসপাতাল, টেস্ট বা ঔষধের নাম লিখুন..."
                           style="width: 100%; padding: 12px 15px; border: 2px solid #eee; border-radius: 10px; font-size: 16px;">
                </div>
                
                <div style="min-width: 150px;">
                    <label style="display: block; margin-bottom: 8px; color: #333; font-weight: 500;">ধরন</label>
                    <select name="type" style="width: 100%; padding: 12px; border: 2px solid #eee; border-radius: 10px;">
                        <option value="all" <?= $filter_type === 'all' ? 'selected' : '' ?>>সব</option>
                        <option value="doctor" <?= $filter_type === 'doctor' ? 'selected' : '' ?>>ডাক্তার</option>
                        <option value="hospital" <?= $filter_type === 'hospital' ? 'selected' : '' ?>>হাসপাতাল</option>
                        <option value="lab_test" <?= $filter_type === 'lab_test' ? 'selected' : '' ?>>ল্যাব টেস্ট</option>
                        <option value="medicine" <?= $filter_type === 'medicine' ? 'selected' : '' ?>>ঔষধ</option>
                        <option value="blood_donor" <?= $filter_type === 'blood_donor' ? 'selected' : '' ?>>রক্তদাতা</option>
                    </select>
                </div>
                
                <div style="min-width: 150px;">
                    <label style="display: block; margin-bottom: 8px; color: #333; font-weight: 500;">বিশেষত্ব</label>
                    <select name="specialization" style="width: 100%; padding: 12px; border: 2px solid #eee; border-radius: 10px;">
                        <option value="">সব বিশেষত্ব</option>
                        <?php foreach ($specializations as $spec): ?>
                            <option value="<?= $spec['id'] ?>" <?= $filter_specialization == $spec['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($spec['name_bn']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div style="min-width: 150px;">
                    <label style="display: block; margin-bottom: 8px; color: #333; font-weight: 500;">জেলা</label>
                    <select name="district" style="width: 100%; padding: 12px; border: 2px solid #eee; border-radius: 10px;">
                        <option value="">সব জেলা</option>
                        <?php foreach ($districts as $dist): ?>
                            <option value="<?= $dist['id'] ?>" <?= $filter_district == $dist['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($dist['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button type="submit" style="padding: 12px 30px; background: #1a5f4a; color: white; border: none; border-radius: 10px; cursor: pointer; font-size: 16px; font-weight: 500;">
                    <i class="fas fa-search"></i> খুঁজুন
                </button>
            </div>
        </form>
        
        <?php if (!empty($search_term) || $filter_type !== 'all'): ?>
            <p style="margin-bottom: 20px; color: #666;">
                "<?= htmlspecialchars($search_term) ?>" এর জন্য ফলাফল
            </p>
            
            <div class="results-grid" style="display: grid; gap: 25px;">
                
                <?php if ($filter_type === 'all' || $filter_type === 'doctor'): ?>
                <!-- Doctors -->
                <?php
                $like_term = "%{$search_term}%";
                $sql = "
                    SELECT d.id, u.full_name, s.name_bn as specialization, h.name as hospital_name,
                           AVG(r.rating) as avg_rating, d.consultation_fee
                    FROM doctors d
                    JOIN users u ON d.user_id = u.id
                    JOIN specializations s ON d.specialization_id = s.id
                    LEFT JOIN doctor_schedules ds ON d.id = ds.doctor_id
                    LEFT JOIN hospital_branches hb ON ds.branch_id = hb.id
                    LEFT JOIN hospitals h ON hb.hospital_id = h.id
                    LEFT JOIN ratings r ON d.id = r.rateable_id AND r.rateable_type = 'Doctor'
                    WHERE d.is_verified = 1 AND d.deleted_at IS NULL
                ";
                $params = [];
                $types = '';
                
                if (!empty($search_term)) {
                    $sql .= " AND (u.full_name LIKE ? OR s.name_bn LIKE ? OR s.name_en LIKE ?)";
                    $params[] = $like_term;
                    $params[] = $like_term;
                    $params[] = $like_term;
                    $types .= 'sss';
                }
                if ($filter_specialization) {
                    $sql .= " AND d.specialization_id = ?";
                    $params[] = $filter_specialization;
                    $types .= 'i';
                }
                
                $sql .= " GROUP BY d.id ORDER BY avg_rating DESC LIMIT 10";
                
                $stmt = $conn->prepare($sql);
                if (!empty($params)) {
                    $stmt->bind_param($types, ...$params);
                }
                $stmt->execute();
                $doctors = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                ?>
                
                <?php if (!empty($doctors)): ?>
                <div class="result-section" style="background: white; border-radius: 15px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
                    <h3 style="color: #1a5f4a; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-user-md"></i> ডাক্তার (<?= count($doctors) ?>)
                    </h3>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 15px;">
                        <?php foreach ($doctors as $doc): ?>
                            <a href="doctor_profile.php?id=<?= $doc['id'] ?>" 
                               style="display: block; padding: 15px; border: 1px solid #eee; border-radius: 10px; text-decoration: none; transition: all 0.3s;">
                                <div style="display: flex; gap: 15px; align-items: center;">
                                    <div style="width: 50px; height: 50px; background: #e8f5e9; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #1a5f4a; font-size: 20px;">
                                        <i class="fas fa-user-md"></i>
                                    </div>
                                    <div style="flex: 1;">
                                        <strong style="color: #333; display: block; margin-bottom: 3px;"><?= htmlspecialchars($doc['full_name']) ?></strong>
                                        <small style="color: #666;"><?= htmlspecialchars($doc['specialization']) ?></small>
                                        <div style="margin-top: 5px;">
                                            <?php if ($doc['avg_rating']): ?>
                                                <span style="color: #f39c12;">⭐ <?= number_format($doc['avg_rating'], 1) ?></span>
                                            <?php endif; ?>
                                            <?php if ($doc['consultation_fee']): ?>
                                                <span style="color: #27ae60; margin-left: 10px;">৳<?= $doc['consultation_fee'] ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                <?php endif; ?>
                
                <?php if ($filter_type === 'all' || $filter_type === 'hospital'): ?>
                <!-- Hospitals -->
                <?php
                $sql = "
                    SELECT h.id, h.name, hb.id as branch_id, hb.branch_name, hb.address, hb.hotline,
                           d.name as district_name,
                           (SELECT COUNT(*) FROM branch_availability ba 
                            WHERE ba.branch_id = hb.id 
                            AND ba.day_of_week = DAYNAME(CURRENT_DATE) 
                            AND (ba.is_24_hours = 1 OR (ba.is_open = 1 AND CURRENT_TIME BETWEEN ba.opening_time AND ba.closing_time))
                           ) AS is_currently_open
                    FROM hospitals h
                    JOIN hospital_branches hb ON h.id = hb.hospital_id
                    LEFT JOIN upazilas up ON hb.upazila_id = up.id
                    LEFT JOIN districts d ON up.district_id = d.id
                    WHERE h.status = 'Active' AND hb.status = 'Active' 
                        AND h.deleted_at IS NULL AND hb.deleted_at IS NULL
                ";
                $params = [];
                $types = '';
                
                if (!empty($search_term)) {
                    $sql .= " AND (h.name LIKE ? OR hb.branch_name LIKE ? OR hb.address LIKE ?)";
                    $params[] = $like_term;
                    $params[] = $like_term;
                    $params[] = $like_term;
                    $types .= 'sss';
                }
                if ($filter_district) {
                    $sql .= " AND d.id = ?";
                    $params[] = $filter_district;
                    $types .= 'i';
                }
                
                $sql .= " LIMIT 10";
                
                $stmt = $conn->prepare($sql);
                if (!empty($params)) {
                    $stmt->bind_param($types, ...$params);
                }
                $stmt->execute();
                $hospitals = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                ?>
                
                <?php if (!empty($hospitals)): ?>
                <div class="result-section" style="background: white; border-radius: 15px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
                    <h3 style="color: #1a5f4a; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-hospital"></i> হাসপাতাল (<?= count($hospitals) ?>)
                    </h3>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 15px;">
                        <?php foreach ($hospitals as $hosp): ?>
                            <a href="hospital_profile.php?id=<?= $hosp['id'] ?>" 
                               style="display: block; padding: 15px; border: 1px solid #eee; border-radius: 10px; text-decoration: none;">
                                <div style="display: flex; gap: 15px; align-items: center;">
                                    <div style="width: 50px; height: 50px; background: #e3f2fd; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #1565c0; font-size: 20px;">
                                        <i class="fas fa-hospital"></i>
                                    </div>
                                    <div style="flex: 1;">
                                        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                                            <strong style="color: #333; display: block; margin-bottom: 3px;"><?= htmlspecialchars($hosp['name']) ?></strong>
                                            <?php if ($hosp['is_currently_open']): ?>
                                                <span style="font-size: 10px; padding: 2px 6px; background: #e8f5e9; color: #2e7d32; border-radius: 4px; font-weight: bold;">Open</span>
                                            <?php else: ?>
                                                <span style="font-size: 10px; padding: 2px 6px; background: #ffebee; color: #c62828; border-radius: 4px; font-weight: bold;">Closed</span>
                                            <?php endif; ?>
                                        </div>
                                        <small style="color: #666;"><?= htmlspecialchars($hosp['branch_name']) ?></small>
                                        <div style="margin-top: 5px; font-size: 12px; color: #888;">
                                            📍 <?= htmlspecialchars($hosp['district_name'] ?? '') ?>
                                            <?php if ($hosp['hotline']): ?>
                                                | 📞 <?= htmlspecialchars($hosp['hotline']) ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                <?php endif; ?>
                
                <?php if ($filter_type === 'all' || $filter_type === 'lab_test'): ?>
                <!-- Lab Tests -->
                <?php
                $sql = "
                    SELECT lt.id, lt.name, lt.price, lt.description, h.name as hospital_name
                    FROM lab_tests lt
                    LEFT JOIN hospital_branches hb ON lt.branch_id = hb.id
                    LEFT JOIN hospitals h ON hb.hospital_id = h.id
                    WHERE lt.is_available = 1
                ";
                $params = [];
                $types = '';
                
                if (!empty($search_term)) {
                    $sql .= " AND (lt.name LIKE ? OR lt.description LIKE ?)";
                    $params[] = $like_term;
                    $params[] = $like_term;
                    $types .= 'ss';
                }
                
                $sql .= " ORDER BY lt.price ASC LIMIT 10";
                
                $stmt = $conn->prepare($sql);
                if (!empty($params)) {
                    $stmt->bind_param($types, ...$params);
                }
                $stmt->execute();
                $tests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                ?>
                
                <?php if (!empty($tests)): ?>
                <div class="result-section" style="background: white; border-radius: 15px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
                    <h3 style="color: #1a5f4a; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-flask"></i> ল্যাব টেস্ট (<?= count($tests) ?>)
                    </h3>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 15px;">
                        <?php foreach ($tests as $test): ?>
                            <a href="book_lab_test.php?test_id=<?= $test['id'] ?>" 
                               style="display: block; padding: 15px; border: 1px solid #eee; border-radius: 10px; text-decoration: none;">
                                <div>
                                    <strong style="color: #333; display: block; margin-bottom: 5px;"><?= htmlspecialchars($test['name']) ?></strong>
                                    <small style="color: #666;"><?= htmlspecialchars($test['hospital_name'] ?? 'Multiple Locations') ?></small>
                                    <div style="margin-top: 10px; font-size: 18px; font-weight: bold; color: #27ae60;">
                                        ৳<?= number_format($test['price']) ?>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                <?php endif; ?>
                
                <?php if ($filter_type === 'all' || $filter_type === 'medicine'): ?>
                <!-- Medicines -->
                <?php
                if (!empty($search_term)) {
                    $stmt = $conn->prepare("
                        SELECT id, medicine_name, generic_name, manufacturer, dosage_form
                        FROM medicines
                        WHERE medicine_name LIKE ? OR generic_name LIKE ?
                        LIMIT 10
                    ");
                    $stmt->bind_param("ss", $like_term, $like_term);
                    $stmt->execute();
                    $medicines = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                } else {
                    $medicines = [];
                }
                ?>
                
                <?php if (!empty($medicines)): ?>
                <div class="result-section" style="background: white; border-radius: 15px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
                    <h3 style="color: #1a5f4a; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-pills"></i> ঔষধ (<?= count($medicines) ?>)
                    </h3>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 15px;">
                        <?php foreach ($medicines as $med): ?>
                            <div style="padding: 15px; border: 1px solid #eee; border-radius: 10px;">
                                <strong style="color: #333; display: block; margin-bottom: 5px;"><?= htmlspecialchars($med['medicine_name']) ?></strong>
                                <small style="color: #666;">জেনেরিক: <?= htmlspecialchars($med['generic_name'] ?? 'N/A') ?></small>
                                <div style="margin-top: 5px; font-size: 12px; color: #888;">
                                    <?= htmlspecialchars($med['manufacturer'] ?? '') ?> | <?= htmlspecialchars($med['dosage_form'] ?? '') ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                <?php endif; ?>
                
                <?php if ($filter_type === 'blood_donor'): ?>
                <!-- Blood Donors -->
                <?php
                $blood_groups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
                $found_group = null;
                foreach ($blood_groups as $group) {
                    if (stripos($search_term, $group) !== false) {
                        $found_group = $group;
                        break;
                    }
                }
                
                $donors = [];
                if ($found_group) {
                    $stmt = $conn->prepare("
                        SELECT u.full_name, u.phone, u.blood_group, d.name as district_name
                        FROM users u
                        LEFT JOIN upazilas up ON u.upazila_id = up.id
                        LEFT JOIN districts d ON up.district_id = d.id
                        WHERE u.blood_group = ? AND u.is_donor = 1 AND u.donor_availability = 'Available' AND u.is_active = 1
                        LIMIT 20
                    ");
                    $stmt->bind_param("s", $found_group);
                    $stmt->execute();
                    $donors = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                }
                ?>
                
                <?php if (!empty($donors)): ?>
                <div class="result-section" style="background: white; border-radius: 15px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
                    <h3 style="color: #e74c3c; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-tint"></i> <?= $found_group ?> রক্তদাতা (<?= count($donors) ?>)
                    </h3>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 15px;">
                        <?php foreach ($donors as $donor): ?>
                            <div style="padding: 15px; border: 1px solid #eee; border-radius: 10px; background: #fff5f5;">
                                <div style="display: flex; gap: 15px; align-items: center;">
                                    <div style="width: 45px; height: 45px; background: #e74c3c; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">
                                        <?= $donor['blood_group'] ?>
                                    </div>
                                    <div>
                                        <strong style="color: #333; display: block;"><?= htmlspecialchars($donor['full_name']) ?></strong>
                                        <small style="color: #666;">📍 <?= htmlspecialchars($donor['district_name'] ?? 'N/A') ?></small>
                                        <div style="margin-top: 5px;">
                                            <a href="tel:<?= $donor['phone'] ?>" style="color: #27ae60; text-decoration: none; font-weight: 500;">
                                                📞 <?= htmlspecialchars($donor['phone']) ?>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php elseif ($filter_type === 'blood_donor'): ?>
                <div class="result-section" style="background: white; border-radius: 15px; padding: 40px; text-align: center; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
                    <i class="fas fa-tint" style="font-size: 48px; color: #ddd; margin-bottom: 15px; display: block;"></i>
                    <p style="color: #666;">রক্তের গ্রুপ উল্লেখ করুন। যেমন: A+, B-, O+ ইত্যাদি।</p>
                </div>
                <?php endif; ?>
                <?php endif; ?>
                
            </div>
        <?php else: ?>
            <!-- Quick Search Categories -->
            <div class="quick-search" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                <a href="?type=doctor" style="background: linear-gradient(135deg, #e8f5e9, #c8e6c9); padding: 30px; border-radius: 15px; text-decoration: none; text-align: center;">
                    <i class="fas fa-user-md" style="font-size: 40px; color: #1a5f4a; margin-bottom: 15px; display: block;"></i>
                    <strong style="color: #333;">ডাক্তার খুঁজুন</strong>
                </a>
                <a href="?type=hospital" style="background: linear-gradient(135deg, #e3f2fd, #bbdefb); padding: 30px; border-radius: 15px; text-decoration: none; text-align: center;">
                    <i class="fas fa-hospital" style="font-size: 40px; color: #1565c0; margin-bottom: 15px; display: block;"></i>
                    <strong style="color: #333;">হাসপাতাল খুঁজুন</strong>
                </a>
                <a href="?type=lab_test" style="background: linear-gradient(135deg, #f3e5f5, #e1bee7); padding: 30px; border-radius: 15px; text-decoration: none; text-align: center;">
                    <i class="fas fa-flask" style="font-size: 40px; color: #8e44ad; margin-bottom: 15px; display: block;"></i>
                    <strong style="color: #333;">ল্যাব টেস্ট</strong>
                </a>
                <a href="?type=medicine&query=napa" style="background: linear-gradient(135deg, #fff8e1, #ffecb3); padding: 30px; border-radius: 15px; text-decoration: none; text-align: center;">
                    <i class="fas fa-pills" style="font-size: 40px; color: #f39c12; margin-bottom: 15px; display: block;"></i>
                    <strong style="color: #333;">ঔষধ খুঁজুন</strong>
                </a>
                <a href="?type=blood_donor&query=O+" style="background: linear-gradient(135deg, #ffebee, #ffcdd2); padding: 30px; border-radius: 15px; text-decoration: none; text-align: center;">
                    <i class="fas fa-tint" style="font-size: 40px; color: #e74c3c; margin-bottom: 15px; display: block;"></i>
                    <strong style="color: #333;">রক্তদাতা খুঁজুন</strong>
                </a>
                <a href="book_ambulance_v2.php" style="background: linear-gradient(135deg, #fce4ec, #f8bbd0); padding: 30px; border-radius: 15px; text-decoration: none; text-align: center;">
                    <i class="fas fa-ambulance" style="font-size: 40px; color: #c0392b; margin-bottom: 15px; display: block;"></i>
                    <strong style="color: #333;">অ্যাম্বুলেন্স</strong>
                </a>
            </div>
        <?php endif; ?>
    </div>
</main>

<style>
    .result-section a:hover {
        border-color: #1a5f4a !important;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        transform: translateY(-2px);
    }
    .quick-search a:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    }
    @media (max-width: 768px) {
        .search-form > div {
            flex-direction: column;
        }
        .search-form > div > div {
            min-width: 100% !important;
        }
    }
</style>

<?php include_once('includes/footer.php'); ?>
