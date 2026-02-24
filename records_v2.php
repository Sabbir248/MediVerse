<?php
session_start();
include_once('includes/db_config.php');
include_once('includes/header.php');

// Add Font Awesome for icons
if (!isset($fa_included)) {
    echo '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">';
}

// Check login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Get user info
$stmt = $conn->prepare("SELECT full_name, phone, email FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Tab selection
$tab = $_GET['tab'] ?? 'appointments';

// Appointments - Using bookings table with booking_type = 'doctor'
$stmt = $conn->prepare("
    SELECT b.*, u.full_name as doctor_name, s.name_bn as specialization,
           hb.branch_name, h.name as hospital_name
    FROM bookings b
    LEFT JOIN doctor_schedules ds ON b.doctor_schedule_id = ds.id
    LEFT JOIN doctors d ON ds.doctor_id = d.id
    LEFT JOIN users u ON d.user_id = u.id
    LEFT JOIN specializations s ON d.specialization_id = s.id
    LEFT JOIN hospital_branches hb ON b.branch_id = hb.id
    LEFT JOIN hospitals h ON hb.hospital_id = h.id
    WHERE b.user_id = ? AND b.booking_type = 'doctor' AND b.deleted_at IS NULL
    ORDER BY b.appointment_date DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$appointments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Prescriptions - Using prescriptions table with bookings join
$stmt = $conn->prepare("
    SELECT p.*, u.full_name as doctor_name, s.name_bn as specialization
    FROM prescriptions p
    JOIN bookings b ON p.booking_id = b.id
    LEFT JOIN doctor_schedules ds ON b.doctor_schedule_id = ds.id
    LEFT JOIN doctors d ON ds.doctor_id = d.id
    LEFT JOIN users u ON d.user_id = u.id
    LEFT JOIN specializations s ON d.specialization_id = s.id
    WHERE b.user_id = ? AND p.deleted_at IS NULL AND b.deleted_at IS NULL
    ORDER BY p.created_at DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$prescriptions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Lab Tests - Using bookings table with booking_type = 'lab_test'
$stmt = $conn->prepare("
    SELECT b.*, lt.test_name as test_name, lt.price, hb.branch_name, h.name as hospital_name
    FROM bookings b
    JOIN lab_tests lt ON b.reference_id = lt.id
    LEFT JOIN hospital_branches hb ON b.branch_id = hb.id
    LEFT JOIN hospitals h ON hb.hospital_id = h.id
    WHERE b.user_id = ? AND b.booking_type = 'lab_test' AND b.deleted_at IS NULL
    ORDER BY b.appointment_date DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$lab_tests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Bed Bookings - Using bookings table with booking_type = 'bed'
$stmt = $conn->prepare("
    SELECT b.*, hb.branch_name, h.name as hospital_name, beds.bed_number
    FROM bookings b
    LEFT JOIN hospital_branches hb ON b.branch_id = hb.id
    LEFT JOIN hospitals h ON hb.hospital_id = h.id
    LEFT JOIN beds ON b.bed_id = beds.id
    WHERE b.user_id = ? AND b.booking_type = 'bed' AND b.deleted_at IS NULL
    ORDER BY b.admission_date DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$bed_bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Ambulance Bookings - Using bookings table with booking_type = 'ambulance'
$stmt = $conn->prepare("
    SELECT b.*, hb.branch_name, h.name as hospital_name
    FROM bookings b
    LEFT JOIN hospital_branches hb ON b.branch_id = hb.id
    LEFT JOIN hospitals h ON hb.hospital_id = h.id
    WHERE b.user_id = ? AND b.booking_type = 'ambulance' AND b.deleted_at IS NULL
    ORDER BY b.created_at DESC
");
//$user_name = $_SESSION['user_full_name'] ?? 'User';
$stmt->bind_param("i", $user_id);
$stmt->execute();
$ambulance_bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Calculate statistics
$total_appointments = count($appointments);
$completed_appointments = count(array_filter($appointments, fn($a) => $a['status'] === 'Completed'));
$total_prescriptions = count($prescriptions);
$total_tests = count($lab_tests);
?>

<main>
    <section class="page-header" style="background: linear-gradient(135deg, #1a5f4a 0%, #0d3d2e 100%); padding: 50px 0; color: white; position: relative; overflow: hidden;">
        <div style="position: absolute; top: -50%; right: -10%; width: 300px; height: 300px; background: rgba(255,255,255,0.05); border-radius: 50%;"></div>
        <div style="position: absolute; bottom: -30%; left: -5%; width: 200px; height: 200px; background: rgba(255,255,255,0.03); border-radius: 50%;"></div>
        <div class="container" style="max-width: 1200px; margin: 0 auto; padding: 0 20px; position: relative; z-index: 1;">
            <h1 style="font-size: 32px; margin-bottom: 10px; display: flex; align-items: center; justify-content: center; gap: 15px; "><span style="font-size: 40px;">📋</span> আপনার মেডিকেল রেকর্ড</h1>
            <p style="opacity: 0.9; font-size: 16px;">আপনার সমস্ত চিকিৎসা সংক্রান্ত তথ্য এক জায়গায়</p>
        </div>
    </section>

    <div class="container" style="max-width: 1200px; margin: 0 auto; padding: 30px 20px;">
        
        <!-- Statistics -->
        <div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 20px; margin-bottom: 30px;">
            <div class="stat-card" style="background: white; padding: 25px; border-radius: 15px; text-align: center; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
                <div style="width: 60px; height: 60px; background: linear-gradient(135deg, #1a5f4a 0%, #27ae60 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                    <i class="fas fa-calendar-check" style="font-size: 24px; color: white;"></i>
                </div>
                <div style="font-size: 36px; font-weight: bold; color: #1a5f4a;"><?= $total_appointments ?></div>
                <div style="color: #666; margin-top: 5px;">মোট অ্যাপয়েন্টমেন্ট</div>
            </div>
            <div class="stat-card" style="background: white; padding: 25px; border-radius: 15px; text-align: center; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
                <div style="width: 60px; height: 60px; background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                    <i class="fas fa-check-circle" style="font-size: 24px; color: white;"></i>
                </div>
                <div style="font-size: 36px; font-weight: bold; color: #27ae60;"><?= $completed_appointments ?></div>
                <div style="color: #666; margin-top: 5px;">সম্পন্ন</div>
            </div>
            <div class="stat-card" style="background: white; padding: 25px; border-radius: 15px; text-align: center; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
                <div style="width: 60px; height: 60px; background: linear-gradient(135deg, #8e44ad 0%, #9b59b6 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                    <i class="fas fa-prescription-bottle" style="font-size: 24px; color: white;"></i>
                </div>
                <div style="font-size: 36px; font-weight: bold; color: #8e44ad;"><?= $total_prescriptions ?></div>
                <div style="color: #666; margin-top: 5px;">প্রেসক্রিপশন</div>
            </div>
            <div class="stat-card" style="background: white; padding: 25px; border-radius: 15px; text-align: center; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
                <div style="width: 60px; height: 60px; background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                    <i class="fas fa-flask" style="font-size: 24px; color: white;"></i>
                </div>
                <div style="font-size: 36px; font-weight: bold; color: #e67e22;"><?= $total_tests ?></div>
                <div style="color: #666; margin-top: 5px;">ল্যাব টেস্ট</div>
            </div>
        </div>
        
        <!-- Tabs -->
        <div class="tabs" style="background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.08);">
            <div class="tab-nav" style="display: flex; border-bottom: 2px solid #f0f0f0; overflow-x: auto; background: linear-gradient(to right, #fafbfc, #ffffff);">
                <a href="?tab=appointments" class="tab-link <?= $tab === 'appointments' ? 'active' : '' ?>" 
                   style="padding: 18px 28px; text-decoration: none; color: <?= $tab === 'appointments' ? '#1a5f4a' : '#7a8b8a' ?>; border-bottom: 3px solid <?= $tab === 'appointments' ? '#1a5f4a' : 'transparent' ?>; white-space: nowrap; font-weight: 500; display: flex; align-items: center; gap: 8px; transition: all 0.3s ease;">
                    <i class="fas fa-calendar-check"></i> অ্যাপয়েন্টমেন্ট
                </a>
                <a href="?tab=prescriptions" class="tab-link <?= $tab === 'prescriptions' ? 'active' : '' ?>"
                   style="padding: 18px 28px; text-decoration: none; color: <?= $tab === 'prescriptions' ? '#1a5f4a' : '#7a8b8a' ?>; border-bottom: 3px solid <?= $tab === 'prescriptions' ? '#1a5f4a' : 'transparent' ?>; white-space: nowrap; font-weight: 500; display: flex; align-items: center; gap: 8px; transition: all 0.3s ease;">
                    <i class="fas fa-prescription-bottle"></i> প্রেসক্রিপশন
                </a>
                <a href="?tab=lab_tests" class="tab-link <?= $tab === 'lab_tests' ? 'active' : '' ?>"
                   style="padding: 18px 28px; text-decoration: none; color: <?= $tab === 'lab_tests' ? '#1a5f4a' : '#7a8b8a' ?>; border-bottom: 3px solid <?= $tab === 'lab_tests' ? '#1a5f4a' : 'transparent' ?>; white-space: nowrap; font-weight: 500; display: flex; align-items: center; gap: 8px; transition: all 0.3s ease;">
                    <i class="fas fa-flask"></i> ল্যাব টেস্ট
                </a>
                <a href="?tab=beds" class="tab-link <?= $tab === 'beds' ? 'active' : '' ?>"
                   style="padding: 18px 28px; text-decoration: none; color: <?= $tab === 'beds' ? '#1a5f4a' : '#7a8b8a' ?>; border-bottom: 3px solid <?= $tab === 'beds' ? '#1a5f4a' : 'transparent' ?>; white-space: nowrap; font-weight: 500; display: flex; align-items: center; gap: 8px; transition: all 0.3s ease;">
                    <i class="fas fa-bed"></i> বেড বুকিং
                </a>
                <a href="?tab=ambulance" class="tab-link <?= $tab === 'ambulance' ? 'active' : '' ?>"
                   style="padding: 18px 28px; text-decoration: none; color: <?= $tab === 'ambulance' ? '#1a5f4a' : '#7a8b8a' ?>; border-bottom: 3px solid <?= $tab === 'ambulance' ? '#1a5f4a' : 'transparent' ?>; white-space: nowrap; font-weight: 500; display: flex; align-items: center; gap: 8px; transition: all 0.3s ease;">
                    <i class="fas fa-ambulance"></i> অ্যাম্বুলেন্স
                </a>
            </div>
            
            <div class="tab-content" style="padding: 25px;">
                
                <?php if ($tab === 'appointments'): ?>
                <!-- Appointments Tab -->
                <?php if (empty($appointments)): ?>
                    <div style="text-align: center; padding: 50px;">
                        <i class="fas fa-calendar-alt" style="font-size: 60px; color: #ddd; margin-bottom: 20px; display: block;"></i>
                        <p style="color: #888;">কোনো অ্যাপয়েন্টমেন্ট নেই</p>
                        <a href="doctors.php" style="display: inline-block; margin-top: 15px; padding: 12px 25px; background: #1a5f4a; color: white; border-radius: 8px; text-decoration: none;">ডাক্তার খুঁজুন</a>
                    </div>
                <?php else: ?>
                    <div class="records-list">
                        <?php foreach ($appointments as $apt): ?>
                            <?php
                            $status_colors = [
                                'Pending' => '#f39c12',
                                'Confirmed' => '#3498db',
                                'Scheduled' => '#3498db',
                                'Completed' => '#27ae60',
                                'Cancelled' => '#e74c3c'
                            ];
                            $status_color = $status_colors[$apt['status']] ?? '#666';
                            ?>
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 12px; margin-bottom: 15px; border-left: 4px solid <?= $status_color ?>;">
                                <div style="display: flex; justify-content: space-between; flex-wrap: wrap; gap: 15px;">
                                    <div>
                                        <h4 style="color: #333; margin-bottom: 5px;">ডাঃ <?= htmlspecialchars($apt['doctor_name']) ?></h4>
                                        <p style="color: #666; font-size: 14px;"><?= htmlspecialchars($apt['specialization']) ?></p>
                                        <p style="color: #888; font-size: 13px; margin-top: 5px;">
                                            📍 <?= htmlspecialchars($apt['hospital_name'] ?? '') ?> - <?= htmlspecialchars($apt['branch_name'] ?? '') ?>
                                        </p>
                                    </div>
                                    <div style="text-align: right;">
                                        <div style="font-weight: bold; color: #333;">
                                            <?= $apt['appointment_date'] ? date('d M, Y', strtotime($apt['appointment_date'])) : 'N/A' ?>
                                        </div>
                                        <div style="color: #666; font-size: 14px;">
                                            Serial: <?= htmlspecialchars($apt['serial_number'] ?? 'N/A') ?>
                                        </div>
                                        <span style="display: inline-block; margin-top: 8px; padding: 4px 12px; background: <?= $status_color ?>20; color: <?= $status_color ?>; border-radius: 15px; font-size: 12px;">
                                            <?= $apt['status'] ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php endif; ?>
                
                <?php if ($tab === 'prescriptions'): ?>
                <!-- Prescriptions Tab -->
                <?php if (empty($prescriptions)): ?>
                    <div style="text-align: center; padding: 50px;">
                        <i class="fas fa-prescription-bottle-alt" style="font-size: 60px; color: #ddd; margin-bottom: 20px; display: block;"></i>
                        <p style="color: #888;">কোনো প্রেসক্রিপশন নেই</p>
                    </div>
                <?php else: ?>
                    <div class="records-list">
                        <?php foreach ($prescriptions as $presc): ?>
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 12px; margin-bottom: 15px;">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 15px;">
                                    <div>
                                        <h4 style="color: #333; margin-bottom: 5px;">প্রেসক্রিপশন #<?= $presc['id'] ?></h4>
                                        <p style="color: #666; font-size: 14px;">ডাঃ <?= htmlspecialchars($presc['doctor_name']) ?> (<?= htmlspecialchars($presc['specialization']) ?>)</p>
                                        <?php if ($presc['diagnosis']): ?>
                                            <p style="color: #888; font-size: 13px; margin-top: 8px;">
                                                <strong>রোগ নির্ণয়:</strong> <?= htmlspecialchars($presc['diagnosis']) ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                    <div style="text-align: right;">
                                        <div style="color: #888; font-size: 14px;">
                                            <?= date('d M, Y', strtotime($presc['created_at'])) ?>
                                        </div>
                                        <a href="view_prescription.php?id=<?= $presc['id'] ?>" 
                                           style="display: inline-block; margin-top: 10px; padding: 8px 16px; background: #8e44ad; color: white; border-radius: 8px; text-decoration: none; font-size: 13px;">
                                            <i class="fas fa-eye"></i> দেখুন
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php endif; ?>
                
                <?php if ($tab === 'lab_tests'): ?>
                <!-- Lab Tests Tab -->
                <?php if (empty($lab_tests)): ?>
                    <div style="text-align: center; padding: 50px;">
                        <i class="fas fa-vial" style="font-size: 60px; color: #ddd; margin-bottom: 20px; display: block;"></i>
                        <p style="color: #888;">কোনো ল্যাব টেস্ট নেই</p>
                        <a href="lab_tests.php" style="display: inline-block; margin-top: 15px; padding: 12px 25px; background: #1a5f4a; color: white; border-radius: 8px; text-decoration: none;">টেস্ট বুক করুন</a>
                    </div>
                <?php else: ?>
                    <div class="records-list">
                        <?php foreach ($lab_tests as $test): ?>
                            <?php
                            $test_status_colors = [
                                'Pending' => '#f39c12',
                                'In Progress' => '#3498db',
                                'Report_Ready' => '#27ae60',
                                'Completed' => '#27ae60',
                                'Cancelled' => '#e74c3c'
                            ];
                            $test_color = $test_status_colors[$test['status']] ?? '#666';
                            ?>
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 12px; margin-bottom: 15px; border-left: 4px solid <?= $test_color ?>;">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 15px;">
                                    <div>
                                        <h4 style="color: #333; margin-bottom: 5px;"><?= htmlspecialchars($test['test_name']) ?></h4>
                                        <p style="color: #666; font-size: 14px;">
                                            📍 <?= htmlspecialchars($test['hospital_name'] ?? 'N/A') ?> - <?= htmlspecialchars($test['branch_name'] ?? '') ?>
                                        </p>
                                        <p style="color: #27ae60; font-weight: bold; margin-top: 5px;">৳<?= number_format($test['price']) ?></p>
                                    </div>
                                    <div style="text-align: right;">
                                        <div style="font-weight: bold; color: #333;">
                                            <?= $test['appointment_date'] ? date('d M, Y', strtotime($test['appointment_date'])) : 'N/A' ?>
                                        </div>
                                        <span style="display: inline-block; margin-top: 8px; padding: 4px 12px; background: <?= $test_color ?>20; color: <?= $test_color ?>; border-radius: 15px; font-size: 12px;">
                                            <?= $test['status'] ?>
                                        </span>
                                        <?php if ($test['status'] === 'Report_Ready' && $test['report_file_path']): ?>
                                            <a href="<?= htmlspecialchars($test['report_file_path']) ?>" target="_blank"
                                               style="display: block; margin-top: 10px; padding: 8px 16px; background: #27ae60; color: white; border-radius: 8px; text-decoration: none; font-size: 13px;">
                                                <i class="fas fa-download"></i> রেজাল্ট ডাউনলোড
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php endif; ?>
                
                <?php if ($tab === 'beds'): ?>
                <!-- Bed Bookings Tab -->
                <?php if (empty($bed_bookings)): ?>
                    <div style="text-align: center; padding: 50px;">
                        <i class="fas fa-bed" style="font-size: 60px; color: #ddd; margin-bottom: 20px; display: block;"></i>
                        <p style="color: #888;">কোনো বেড বুকিং নেই</p>
                    </div>
                <?php else: ?>
                    <div class="records-list">
                        <?php foreach ($bed_bookings as $bed): ?>
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 12px; margin-bottom: 15px;">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 15px;">
                                    <div>
                                        <h4 style="color: #333; margin-bottom: 5px;">বেড #<?= htmlspecialchars($bed['bed_number'] ?? 'N/A') ?></h4>
                                        <p style="color: #666; font-size: 14px;"><?= htmlspecialchars($bed['bed_type'] ?? 'N/A') ?></p>
                                        <?php if ($bed['final_cost']): ?>
                                            <p style="color: #27ae60; font-weight: bold; margin-top: 5px;">মোট বিল: ৳<?= number_format($bed['final_cost']) ?></p>
                                        <?php endif; ?>
                                        <p style="color: #888; font-size: 13px; margin-top: 5px;">
                                            📍 <?= htmlspecialchars($bed['hospital_name'] ?? '') ?> - <?= htmlspecialchars($bed['branch_name'] ?? '') ?>
                                        </p>
                                    </div>
                                    <div style="text-align: right;">
                                        <div style="color: #333; font-size: 14px;">
                                            <strong>ভর্তি:</strong> <?= date('d M, Y', strtotime($bed['admission_date'])) ?>
                                        </div>
                                        <?php if ($bed['release_date']): ?>
                                            <div style="color: #666; font-size: 14px;">
                                                <strong>ছাড়পত্র:</strong> <?= date('d M, Y', strtotime($bed['release_date'])) ?>
                                            </div>
                                        <?php endif; ?>
                                        <span style="display: inline-block; margin-top: 8px; padding: 4px 12px; background: <?= $bed['status'] === 'Active' ? '#3498db' : '#27ae60' ?>20; color: <?= $bed['status'] === 'Active' ? '#3498db' : '#27ae60' ?>; border-radius: 15px; font-size: 12px;">
                                            <?= $bed['status'] === 'Active' ? 'ভর্তি আছেন' : 'ছাড়পত্র পেয়েছেন' ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php endif; ?>
                
                <?php if ($tab === 'ambulance'): ?>
                <!-- Ambulance Bookings Tab -->
                <?php if (empty($ambulance_bookings)): ?>
                    <div style="text-align: center; padding: 50px;">
                        <i class="fas fa-ambulance" style="font-size: 60px; color: #ddd; margin-bottom: 20px; display: block;"></i>
                        <p style="color: #888;">কোনো অ্যাম্বুলেন্স বুকিং নেই</p>
                        <a href="book_ambulance_v2.php" style="display: inline-block; margin-top: 15px; padding: 12px 25px; background: #e74c3c; color: white; border-radius: 8px; text-decoration: none;">অ্যাম্বুলেন্স বুক করুন</a>
                    </div>
                <?php else: ?>
                    <div class="records-list">
                        <?php foreach ($ambulance_bookings as $amb): ?>
                            <?php
                            $amb_status_colors = [
                                'Pending' => '#f39c12',
                                'Accepted' => '#3498db',
                                'Picked Up' => '#9b59b6',
                                'Completed' => '#27ae60',
                                'Cancelled' => '#e74c3c'
                            ];
                            $amb_color = $amb_status_colors[$amb['status']] ?? '#666';
                            ?>
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 12px; margin-bottom: 15px; border-left: 4px solid <?= $amb_color ?>;">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 15px;">
                                    <div>
                                        <h4 style="color: #333; margin-bottom: 5px;">
                                            <?= htmlspecialchars($amb['ambulance_type'] ?? 'অ্যাম্বুলেন্স') ?>
                                            <?php if ($amb['vehicle_number']): ?>
                                                <span style="color: #666; font-weight: normal;">(<?= htmlspecialchars($amb['vehicle_number']) ?>)</span>
                                            <?php endif; ?>
                                        </h4>
                                        <p style="color: #666; font-size: 14px;">
                                            📍 <?= htmlspecialchars($amb['pickup_location'] ?? 'N/A') ?>
                                        </p>
                                        <p style="color: #888; font-size: 13px;">
                                            ➡️ <?= htmlspecialchars($amb['destination'] ?? 'N/A') ?>
                                        </p>
                                        <?php if ($amb['driver_name']): ?>
                                            <p style="color: #1a5f4a; font-size: 13px; margin-top: 5px;">
                                                🚗 ড্রাইভার: <?= htmlspecialchars($amb['driver_name']) ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                    <div style="text-align: right;">
                                        <div style="color: #333; font-size: 14px;">
                                            <?= date('d M, Y - h:i A', strtotime($amb['created_at'])) ?>
                                        </div>
                                        <?php if ($amb['estimated_fare']): ?>
                                            <div style="color: #27ae60; font-weight: bold; margin-top: 5px;">
                                                ৳<?= number_format($amb['estimated_fare']) ?>
                                            </div>
                                        <?php endif; ?>
                                        <span style="display: inline-block; margin-top: 8px; padding: 4px 12px; background: <?= $amb_color ?>20; color: <?= $amb_color ?>; border-radius: 15px; font-size: 12px;">
                                            <?= $amb['status'] ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php endif; ?>
                
            </div>
        </div>
    </div>
</main>

<style>
    .tab-link:hover {
        color: #1a5f4a !important;
        background: linear-gradient(to bottom, #f0f5f3, transparent);
    }
    .tab-link.active {
        font-weight: 600;
        color: #1a5f4a !important;
    }
    .tab-link {
        position: relative;
    }
    .tab-link::after {
        content: '';
        position: absolute;
        bottom: -2px;
        left: 0;
        width: 0;
        height: 3px;
        background: #1a5f4a;
        transition: width 0.3s ease;
    }
    .tab-link:hover::after {
        width: 100%;
    }
    .tab-link.active::after {
        width: 100%;
    }
    .records-list > div {
        transition: all 0.3s ease;
    }
    .records-list > div:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.1) !important;
    }
    .stat-card {
        transition: all 0.3s ease;
    }
    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 30px rgba(26, 95, 74, 0.15) !important;
    }
    .tab-nav {
        background: linear-gradient(to right, #fafbfc, #fff);
    }
    .tab-link {
        transition: all 0.3s ease;
    }
    @media (max-width: 768px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr) !important;
        }
    }
    @media (max-width: 480px) {
        .stats-grid {
            grid-template-columns: 1fr !important;
        }
    }
</style>

<?php include_once('includes/footer.php'); ?>
