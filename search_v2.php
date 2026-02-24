<?php
include_once('includes/db_config.php');
include_once('includes/header.php');

$search_term = isset($_GET['query']) ? trim($_GET['query']) : '';
$like_term = "%{$search_term}%";
$filter_type = $_GET['type'] ?? 'all';
$filter_specialization = $_GET['specialization'] ?? '';
$filter_district = $_GET['district'] ?? '';

// Get filter options
$specializations = $conn->query("SELECT id, name_bn FROM specializations ORDER BY name_bn")->fetch_all(MYSQLI_ASSOC);
$districts = $conn->query("SELECT id, name FROM districts ORDER BY name")->fetch_all(MYSQLI_ASSOC);
?>

<main>
    <section class="page-header" style="background: linear-gradient(135deg, #1a5f4a 0%, #0d3d2e 100%); padding: 50px 0; color: white; position: relative; overflow: hidden;">
        <div style="position: absolute; top: -50%; right: -10%; width: 300px; height: 300px; background: rgba(255,255,255,0.05); border-radius: 50%;"></div>
        <div style="position: absolute; bottom: -30%; left: -5%; width: 200px; height: 200px; background: rgba(255,255,255,0.03); border-radius: 50%;"></div>
        <div class="container" style="max-width: 1200px; margin: 0 auto; padding: 0 20px; position: relative; z-index: 1;">
            <h1 style="font-size: 38px; margin-bottom: 10px; display: flex; justify-content: center; align-items: center; gap: 15px;">
                <span style="background: rgba(255,255,255,0.2); padding: 10px 15px; border-radius: 12px;">🔍</span>
                উন্নত সার্চ
            </h1>
            <p style="opacity: 0.9; font-size: 18px;">ডাক্তার, হাসপাতাল, ল্যাব টেস্ট, ঔষধ এবং রক্তদাতা খুঁজুন</p>
        </div>
    </section>

    <div class="search-container" style="max-width: 1200px; margin: -30px auto 30px; padding: 20px; position: relative; z-index: 10;">
        
        <!-- Advanced Search Form -->
        <form method="GET" class="search-form" style="background: white; padding: 30px; border-radius: 20px; box-shadow: 0 10px 40px rgba(0,0,0,0.12); margin-bottom: 30px;">
            <div style="display: flex; gap: 15px; flex-wrap: wrap; align-items: flex-end;">
                <div style="flex: 2; min-width: 250px;">
                    <label style="display: block; margin-bottom: 8px; color: #1a5f4a; font-weight: 600;"><i class="fas fa-search" style="margin-right: 5px;"></i> অনুসন্ধান</label>
                    <input type="text" name="query" value="<?= htmlspecialchars($search_term) ?>" 
                           placeholder="ডাক্তার, হাসপাতাল, টেস্ট বা ঔষধের নাম লিখুন..."
                           style="width: 100%; padding: 14px 18px; border: 2px solid #e0e0e0; border-radius: 12px; font-size: 16px; transition: all 0.3s; background: #fafafa;">
                </div>
                
                <div style="min-width: 150px;">
                    <label style="display: block; margin-bottom: 8px; color: #1a5f4a; font-weight: 600;"><i class="fas fa-filter" style="margin-right: 5px;"></i> ধরন</label>
                    <select name="type" style="width: 100%; padding: 14px; border: 2px solid #e0e0e0; border-radius: 12px; background: #fafafa; font-size: 15px;">
                        <option value="all" <?= $filter_type === 'all' ? 'selected' : '' ?>>📋 সব</option>
                        <option value="doctor" <?= $filter_type === 'doctor' ? 'selected' : '' ?>>👨‍⚕️ ডাক্তার</option>
                        <option value="hospital" <?= $filter_type === 'hospital' ? 'selected' : '' ?>>🏥 হাসপাতাল</option>
                        <option value="lab_test" <?= $filter_type === 'lab_test' ? 'selected' : '' ?>>🧪 ল্যাব টেস্ট</option>
                        <option value="medicine" <?= $filter_type === 'medicine' ? 'selected' : '' ?>>💊 ঔষধ</option>
                        <option value="blood_donor" <?= $filter_type === 'blood_donor' ? 'selected' : '' ?>>🩸 রক্তদাতা</option>
                    </select>
                </div>
                
                <div style="min-width: 150px;">
                    <label style="display: block; margin-bottom: 8px; color: #1a5f4a; font-weight: 600;"><i class="fas fa-stethoscope" style="margin-right: 5px;"></i> বিশেষত্ব</label>
                    <select name="specialization" style="width: 100%; padding: 14px; border: 2px solid #e0e0e0; border-radius: 12px; background: #fafafa; font-size: 15px;">
                        <option value="">সব বিশেষত্ব</option>
                        <?php foreach ($specializations as $spec): ?>
                            <option value="<?= $spec['id'] ?>" <?= $filter_specialization == $spec['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($spec['name_bn']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div style="min-width: 150px;">
                    <label style="display: block; margin-bottom: 8px; color: #1a5f4a; font-weight: 600;"><i class="fas fa-map-marker-alt" style="margin-right: 5px;"></i> জেলা</label>
                    <select name="district" style="width: 100%; padding: 14px; border: 2px solid #e0e0e0; border-radius: 12px; background: #fafafa; font-size: 15px;">
                        <option value="">সব জেলা</option>
                        <?php foreach ($districts as $dist): ?>
                            <option value="<?= $dist['id'] ?>" <?= $filter_district == $dist['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($dist['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button type="submit" style="padding: 14px 35px; background: linear-gradient(135deg, #1a5f4a, #0d3d2e); color: white; border: none; border-radius: 12px; cursor: pointer; font-size: 16px; font-weight: 600; transition: all 0.3s; box-shadow: 0 4px 15px rgba(26, 95, 74, 0.3);">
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
                $sql = "
                    SELECT d.id, u.full_name, u.profile_image, s.name_bn as specialization, h.name as hospital_name,
                           AVG(r.rating) as avg_rating, MIN(ds.consultation_fee) as consultation_fee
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
                <div class="result-section" style="background: white; border-radius: 20px; padding: 30px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); margin-bottom: 25px;">
                    <h3 style="color: #1a5f4a; margin-bottom: 25px; display: flex; align-items: center; gap: 12px; font-size: 22px; border-bottom: 2px solid #e8f5e9; padding-bottom: 15px;">
                        <span style="background: linear-gradient(135deg, #1a5f4a, #27ae60); color: white; padding: 8px 12px; border-radius: 10px;"><i class="fas fa-user-md"></i></span> 
                        ডাক্তার (<?= count($doctors) ?>)
                    </h3>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px;">
                        <?php foreach ($doctors as $doc): ?>
                            <?php
                            // Check for profile image in multiple locations
                            $profileImg = $doc['profile_image'] ?? '';
                            $imgSrc = '';
                            if ($profileImg) {
                                if (file_exists($profileImg)) {
                                    $imgSrc = $profileImg;
                                } elseif (file_exists('uploads/users/' . $profileImg)) {
                                    $imgSrc = 'uploads/users/' . $profileImg;
                                } elseif (file_exists('uploads/profile_pics/' . $profileImg)) {
                                    $imgSrc = 'uploads/profile_pics/' . $profileImg;
                                }
                            }
                            ?>
                            <a href="doctor_profile.php?id=<?= $doc['id'] ?>" 
                               style="display: block; padding: 20px; border: 1px solid #e8e8e8; border-radius: 15px; text-decoration: none; transition: all 0.3s ease; background: #fff;">
                                <div style="display: flex; gap: 18px; align-items: center;">
                                    <?php if ($imgSrc): ?>
                                    <img src="<?= $imgSrc ?>" alt="<?= htmlspecialchars($doc['full_name']) ?>" 
                                         style="width: 70px; height: 70px; border-radius: 50%; object-fit: cover; border: 3px solid #1a5f4a; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                                    <?php else: ?>
                                    <div style="width: 70px; height: 70px; background: linear-gradient(135deg, #e8f5e9, #c8e6c9); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #1a5f4a; font-size: 28px; flex-shrink: 0; border: 3px solid #1a5f4a;">
                                        <i class="fas fa-user-md"></i>
                                    </div>
                                    <?php endif; ?>
                                    <div style="flex: 1;">
                                        <strong style="color: #1a5f4a; display: block; margin-bottom: 5px; font-size: 17px;"><?= htmlspecialchars($doc['full_name']) ?></strong>
                                        <small style="color: #666; display: block; margin-bottom: 8px;"><i class="fas fa-stethoscope" style="margin-right: 5px; color: #1a5f4a;"></i><?= htmlspecialchars($doc['specialization']) ?></small>
                                        <div style="display: flex; align-items: center; gap: 15px;">
                                            <?php if ($doc['avg_rating']): ?>
                                                <span style="color: #f39c12; background: #fff8e1; padding: 4px 10px; border-radius: 20px; font-size: 14px;">⭐ <?= number_format($doc['avg_rating'], 1) ?></span>
                                            <?php endif; ?>
                                            <?php if ($doc['consultation_fee']): ?>
                                                <span style="color: #27ae60; background: #e8f5e9; padding: 4px 10px; border-radius: 20px; font-size: 14px; font-weight: 600;">৳<?= $doc['consultation_fee'] ?></span>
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
                <div class="result-section" style="background: white; border-radius: 20px; padding: 30px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); margin-bottom: 25px;">
                    <h3 style="color: #1565c0; margin-bottom: 25px; display: flex; align-items: center; gap: 12px; font-size: 22px; border-bottom: 2px solid #e3f2fd; padding-bottom: 15px;">
                        <span style="background: linear-gradient(135deg, #1565c0, #42a5f5); color: white; padding: 8px 12px; border-radius: 10px;"><i class="fas fa-hospital"></i></span> 
                        হাসপাতাল (<?= count($hospitals) ?>)
                    </h3>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px;">
                        <?php foreach ($hospitals as $hosp): ?>
                            <a href="hospital_profile.php?id=<?= $hosp['id'] ?>" 
                               style="display: block; padding: 20px; border: 1px solid #e8e8e8; border-radius: 15px; text-decoration: none; transition: all 0.3s ease; background: #fff;">
                                <div style="display: flex; gap: 18px; align-items: center;">
                                    <div style="width: 65px; height: 65px; background: linear-gradient(135deg, #e3f2fd, #bbdefb); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #1565c0; font-size: 24px; flex-shrink: 0;">
                                        <i class="fas fa-hospital"></i>
                                    </div>
                                    <div style="flex: 1;">
                                        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                                            <strong style="color: #1565c0; display: block; margin-bottom: 5px; font-size: 17px;"><?= htmlspecialchars($hosp['name']) ?></strong>
                                            <?php if ($hosp['is_currently_open']): ?>
                                                <span style="font-size: 11px; padding: 4px 10px; background: linear-gradient(135deg, #e8f5e9, #c8e6c9); color: #2e7d32; border-radius: 20px; font-weight: bold;">✓ Open</span>
                                            <?php else: ?>
                                                <span style="font-size: 11px; padding: 4px 10px; background: linear-gradient(135deg, #ffebee, #ffcdd2); color: #c62828; border-radius: 20px; font-weight: bold;">✕ Closed</span>
                                            <?php endif; ?>
                                        </div>
                                        <small style="color: #666; display: block; margin-bottom: 8px;"><?= htmlspecialchars($hosp['branch_name']) ?></small>
                                        <div style="margin-top: 8px; font-size: 13px; color: #888; display: flex; gap: 10px;">
                                            <span style="background: #f5f5f5; padding: 3px 10px; border-radius: 15px;">📍 <?= htmlspecialchars($hosp['district_name'] ?? '') ?></span>
                                            <?php if ($hosp['hotline']): ?>
                                                <span style="background: #f5f5f5; padding: 3px 10px; border-radius: 15px;">📞 <?= htmlspecialchars($hosp['hotline']) ?></span>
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
                    SELECT lt.id, lt.test_name as name, blt.price, h.name as hospital_name
                    FROM lab_tests lt
                    JOIN branch_lab_tests blt ON lt.id = blt.test_id
                    LEFT JOIN hospital_branches hb ON blt.branch_id = hb.id
                    LEFT JOIN hospitals h ON hb.hospital_id = h.id
                    WHERE lt.deleted_at IS NULL AND blt.is_available = 1
                ";
                $params = [];
                $types = '';
                
                if (!empty($search_term)) {
                    $sql .= " AND (lt.test_name LIKE ? OR lt.test_code LIKE ?)";
                    $params[] = $like_term;
                    $params[] = $like_term;
                    $types .= 'ss';
                }
                
                $sql .= " ORDER BY blt.price ASC LIMIT 10";
                
                $stmt = $conn->prepare($sql);
                if (!empty($params)) {
                    $stmt->bind_param($types, ...$params);
                }
                $stmt->execute();
                $tests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                ?>
                
                <?php if (!empty($tests)): ?>
                <div class="result-section" style="background: white; border-radius: 20px; padding: 30px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); margin-bottom: 25px;">
                    <h3 style="color: #8e44ad; margin-bottom: 25px; display: flex; align-items: center; gap: 12px; font-size: 22px; border-bottom: 2px solid #f3e5f5; padding-bottom: 15px;">
                        <span style="background: linear-gradient(135deg, #8e44ad, #ab47bc); color: white; padding: 8px 12px; border-radius: 10px;"><i class="fas fa-flask"></i></span> 
                        ল্যাব টেস্ট (<?= count($tests) ?>)
                    </h3>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 20px;">
                        <?php foreach ($tests as $test): ?>
                            <a href="book_lab_test.php?test_id=<?= $test['id'] ?>" 
                               style="display: block; padding: 20px; border: 1px solid #e8e8e8; border-radius: 15px; text-decoration: none; transition: all 0.3s ease; background: #fff;">
                                <div>
                                    <strong style="color: #333; display: block; margin-bottom: 8px; font-size: 16px;"><?= htmlspecialchars($test['name']) ?></strong>
                                    <small style="color: #666; display: block; margin-bottom: 12px;">🏥 <?= htmlspecialchars($test['hospital_name'] ?? 'Multiple Locations') ?></small>
                                    <div style="margin-top: 12px; font-size: 22px; font-weight: bold; color: #27ae60; background: #e8f5e9; padding: 8px 15px; border-radius: 10px; display: inline-block;">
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
                        SELECT id, name, generic_name, manufacturer
                        FROM medicines
                        WHERE name LIKE ? OR generic_name LIKE ?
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
                <div class="result-section" style="background: white; border-radius: 20px; padding: 30px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); margin-bottom: 25px;">
                    <h3 style="color: #f39c12; margin-bottom: 25px; display: flex; align-items: center; gap: 12px; font-size: 22px; border-bottom: 2px solid #fff8e1; padding-bottom: 15px;">
                        <span style="background: linear-gradient(135deg, #f39c12, #f1c40f); color: white; padding: 8px 12px; border-radius: 10px;"><i class="fas fa-pills"></i></span> 
                        ঔষধ (<?= count($medicines) ?>)
                    </h3>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 20px;">
                        <?php foreach ($medicines as $med): ?>
                            <div style="padding: 20px; border: 1px solid #e8e8e8; border-radius: 15px; background: #fff; transition: all 0.3s ease;">
                                <strong style="color: #333; display: block; margin-bottom: 8px; font-size: 16px;"><?= htmlspecialchars($med['name']) ?></strong>
                                <small style="color: #666; display: block; margin-bottom: 8px;">💊 জেনেরিক: <?= htmlspecialchars($med['generic_name'] ?? 'N/A') ?></small>
                                <div style="margin-top: 8px; font-size: 13px; color: #888; background: #f5f5f5; padding: 6px 12px; border-radius: 8px; display: inline-block;">
                                    <?= htmlspecialchars($med['manufacturer'] ?? '') ?>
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
                        LEFT JOIN districts d ON u.district_id = d.id
                        WHERE u.blood_group = ? AND u.is_donor = 1 AND u.donor_availability = 'Available' AND u.is_active = 1
                        LIMIT 20
                    ");
                    $stmt->bind_param("s", $found_group);
                    $stmt->execute();
                    $donors = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                }
                ?>
                
                <?php if (!empty($donors)): ?>
                <div class="result-section" style="background: white; border-radius: 20px; padding: 30px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); margin-bottom: 25px;">
                    <h3 style="color: #e74c3c; margin-bottom: 25px; display: flex; align-items: center; gap: 12px; font-size: 22px; border-bottom: 2px solid #ffebee; padding-bottom: 15px;">
                        <span style="background: linear-gradient(135deg, #e74c3c, #ec7063); color: white; padding: 8px 12px; border-radius: 10px;"><i class="fas fa-tint"></i></span> 
                        <?= $found_group ?> রক্তদাতা (<?= count($donors) ?>)
                    </h3>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 20px;">
                        <?php foreach ($donors as $donor): ?>
                            <div style="padding: 20px; border: 1px solid #e8e8e8; border-radius: 15px; background: linear-gradient(135deg, #fff5f5, #fff); transition: all 0.3s ease;">
                                <div style="display: flex; gap: 18px; align-items: center;">
                                    <div style="width: 55px; height: 55px; background: linear-gradient(135deg, #e74c3c, #c0392b); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; font-size: 18px; flex-shrink: 0;">
                                        <?= $donor['blood_group'] ?>
                                    </div>
                                    <div>
                                        <strong style="color: #333; display: block; font-size: 16px; margin-bottom: 5px;"><?= htmlspecialchars($donor['full_name']) ?></strong>
                                        <small style="color: #666; display: block; margin-bottom: 8px;">📍 <?= htmlspecialchars($donor['district_name'] ?? 'N/A') ?></small>
                                        <div style="margin-top: 8px;">
                                            <a href="tel:<?= $donor['phone'] ?>" style="color: #27ae60; text-decoration: none; font-weight: 600; background: #e8f5e9; padding: 6px 12px; border-radius: 20px; display: inline-block;">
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
                <div class="result-section" style="background: white; border-radius: 20px; padding: 50px; text-align: center; box-shadow: 0 4px 20px rgba(0,0,0,0.06);">
                    <i class="fas fa-tint" style="font-size: 60px; color: #e74c3c; margin-bottom: 20px; display: block; opacity: 0.5;"></i>
                    <p style="color: #666; font-size: 18px;">রক্তের গ্রুপ উল্লেখ করুন। যেমন: A+, B-, O+ ইত্যাদি।</p>
                </div>
                <?php endif; ?>
                <?php endif; ?>
                
            </div>
        <?php else: ?>
            <!-- Quick Search Categories -->
            <div style="background: white; border-radius: 20px; padding: 30px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); margin-bottom: 30px;">
                <h3 style="color: #1a5f4a; margin-bottom: 25px; text-align: center; font-size: 24px;">
                    <i class="fas fa-compass" style="margin-right: 10px;"></i> দ্রুত অনুসন্ধান করুন
                </h3>
                <div class="quick-search" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 20px;">
                    <a href="?type=doctor" style="background: linear-gradient(135deg, #e8f5e9, #c8e6c9); padding: 25px; border-radius: 15px; text-decoration: none; text-align: center; transition: all 0.3s ease;">
                        <div style="width: 60px; height: 60px; background: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                            <i class="fas fa-user-md" style="font-size: 28px; color: #1a5f4a;"></i>
                        </div>
                        <strong style="color: #1a5f4a; font-size: 16px;">ডাক্তার খুঁজুন</strong>
                    </a>
                    <a href="?type=hospital" style="background: linear-gradient(135deg, #e3f2fd, #bbdefb); padding: 25px; border-radius: 15px; text-decoration: none; text-align: center; transition: all 0.3s ease;">
                        <div style="width: 60px; height: 60px; background: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                            <i class="fas fa-hospital" style="font-size: 28px; color: #1565c0;"></i>
                        </div>
                        <strong style="color: #1565c0; font-size: 16px;">হাসপাতাল খুঁজুন</strong>
                    </a>
                    <a href="?type=lab_test" style="background: linear-gradient(135deg, #f3e5f5, #e1bee7); padding: 25px; border-radius: 15px; text-decoration: none; text-align: center; transition: all 0.3s ease;">
                        <div style="width: 60px; height: 60px; background: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                            <i class="fas fa-flask" style="font-size: 28px; color: #8e44ad;"></i>
                        </div>
                        <strong style="color: #8e44ad; font-size: 16px;">ল্যাব টেস্ট</strong>
                    </a>
                    <a href="?type=medicine&query=napa" style="background: linear-gradient(135deg, #fff8e1, #ffecb3); padding: 25px; border-radius: 15px; text-decoration: none; text-align: center; transition: all 0.3s ease;">
                        <div style="width: 60px; height: 60px; background: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                            <i class="fas fa-pills" style="font-size: 28px; color: #f39c12;"></i>
                        </div>
                        <strong style="color: #f39c12; font-size: 16px;">ঔষধ খুঁজুন</strong>
                    </a>
                    <a href="?type=blood_donor&query=O+" style="background: linear-gradient(135deg, #ffebee, #ffcdd2); padding: 25px; border-radius: 15px; text-decoration: none; text-align: center; transition: all 0.3s ease;">
                        <div style="width: 60px; height: 60px; background: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                            <i class="fas fa-tint" style="font-size: 28px; color: #e74c3c;"></i>
                        </div>
                        <strong style="color: #e74c3c; font-size: 16px;">রক্তদাতা খুঁজুন</strong>
                    </a>
                    <a href="book_ambulance_v2.php" style="background: linear-gradient(135deg, #fce4ec, #f8bbd0); padding: 25px; border-radius: 15px; text-decoration: none; text-align: center; transition: all 0.3s ease;">
                        <div style="width: 60px; height: 60px; background: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                            <i class="fas fa-ambulance" style="font-size: 28px; color: #c0392b;"></i>
                        </div>
                        <strong style="color: #c0392b; font-size: 16px;">অ্যাম্বুলেন্স</strong>
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<style>
    .result-section a:hover {
        border-color: #1a5f4a !important;
        box-shadow: 0 8px 25px rgba(26, 95, 74, 0.2) !important;
        transform: translateY(-4px);
    }
    .quick-search a:hover {
        transform: translateY(-8px);
        box-shadow: 0 12px 30px rgba(0,0,0,0.2);
    }
    .quick-search a:hover div {
        transform: scale(1.1);
    }
    .search-form input:focus, .search-form select:focus {
        border-color: #1a5f4a !important;
        box-shadow: 0 0 0 3px rgba(26, 95, 74, 0.1);
        outline: none;
    }
    .search-form button:hover {
        transform: scale(1.02);
        box-shadow: 0 6px 20px rgba(26, 95, 74, 0.4) !important;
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
