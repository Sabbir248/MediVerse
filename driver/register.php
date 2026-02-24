<?php
session_start();
require_once '../includes/db_config.php';

$error = '';
$success = '';

// Fetch districts for the dropdown
$districts_stmt = $conn->prepare("SELECT id, name FROM districts ORDER BY name ASC");
$districts_stmt->execute();
$districts = $districts_stmt->get_result();
$districts_stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // User info
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $district_id = (int)$_POST['district_id'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Driver info
    $driving_license = trim($_POST['driving_license']);
    $ambulance_number = strtoupper(trim($_POST['ambulance_number']));
    $ambulance_type = $_POST['ambulance_type'];
    
    // Validation
    if (empty($full_name) || empty($email) || empty($phone) || empty($password) || empty($driving_license) || empty($ambulance_number)) {
        $error = "সকল প্রয়োজনীয় তথ্য পূরণ করুন।";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "সঠিক ইমেইল দিন।";
    } elseif (strlen($password) < 6) {
        $error = "পাসওয়ার্ড কমপক্ষে ৬ অক্ষর হতে হবে।";
    } elseif ($password !== $confirm_password) {
        $error = "পাসওয়ার্ড মিলছে না।";
    } else {
        $conn->begin_transaction();
        try {
            // Create user account
            $password_hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $conn->prepare("INSERT INTO users (full_name, email, phone, district_id, password_hash, role) VALUES (?, ?, ?, ?, ?, 'AmbulanceDriver')");
            $stmt->bind_param("sssis", $full_name, $email, $phone, $district_id, $password_hash);
            $stmt->execute();
            $user_id = $stmt->insert_id;
            $stmt->close();
            
            // Upload directory
            $upload_dir = '../uploads/driver_docs/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // Handle license document upload
            $license_document = null;
            if (isset($_FILES['license_document']) && $_FILES['license_document']['error'] === UPLOAD_ERR_OK) {
                $ext = pathinfo($_FILES['license_document']['name'], PATHINFO_EXTENSION);
                $filename = 'license_' . $user_id . '_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['license_document']['tmp_name'], $upload_dir . $filename)) {
                    $license_document = 'uploads/driver_docs/' . $filename;
                }
            }
            
            // Handle vehicle document upload
            $vehicle_document = null;
            if (isset($_FILES['vehicle_document']) && $_FILES['vehicle_document']['error'] === UPLOAD_ERR_OK) {
                $ext = pathinfo($_FILES['vehicle_document']['name'], PATHINFO_EXTENSION);
                $filename = 'vehicle_' . $user_id . '_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['vehicle_document']['tmp_name'], $upload_dir . $filename)) {
                    $vehicle_document = 'uploads/driver_docs/' . $filename;
                }
            }
            
            // Create driver profile
            $driver_stmt = $conn->prepare("
                INSERT INTO ambulance_drivers (user_id, driver_type, driving_license_number, license_document, 
                    ambulance_number, ambulance_type, vehicle_document, status)
                VALUES (?, 'Independent', ?, ?, ?, ?, ?, 'Pending')
            ");
            $driver_stmt->bind_param("isssss", $user_id, $driving_license, $license_document, $ambulance_number, $ambulance_type, $vehicle_document);
            $driver_stmt->execute();
            $driver_stmt->close();
            
            $conn->commit();
            $success = "রেজিস্ট্রেশন সফল! আপনার অ্যাকাউন্ট অনুমোদনের জন্য অপেক্ষা করুন।";
            
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            if (strpos($e->getMessage(), 'email') !== false) {
                $error = "এই ইমেইল ইতিমধ্যে ব্যবহৃত হয়েছে।";
            } elseif (strpos($e->getMessage(), 'phone') !== false) {
                $error = "এই ফোন নম্বর ইতিমধ্যে ব্যবহৃত হয়েছে।";
            } elseif (strpos($e->getMessage(), 'license') !== false) {
                $error = "এই লাইসেন্স নম্বর ইতিমধ্যে রেজিস্টার করা আছে।";
            } else {
                $error = "রেজিস্ট্রেশন ব্যর্থ: " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ড্রাইভার রেজিস্ট্রেশন - MediVerse</title>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Noto Sans Bengali', sans-serif; }
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            padding: 30px 20px;
        }
        .register-container {
            background: white;
            max-width: 700px;
            margin: 0 auto;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        .register-header {
            background: linear-gradient(135deg, #c0392b, #96281b);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .register-header .icon {
            width: 80px;
            height: 80px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 36px;
        }
        .register-header h1 { font-size: 26px; margin-bottom: 5px; }
        .register-header p { opacity: 0.9; font-size: 14px; }
        
        .register-body { padding: 30px; }
        
        .section-title {
            color: #e74c3c;
            font-size: 18px;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e74c3c;
        }
        .section-title i { margin-right: 8px; }
        
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px; }
        @media (max-width: 600px) { .form-row { grid-template-columns: 1fr; } }
        
        .form-group { margin-bottom: 15px; }
        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-weight: 500;
            color: #2c3e50;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 12px 14px;
            border: 2px solid #eee;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s;
        }
        .form-group input:focus, .form-group select:focus {
            border-color: #e74c3c;
            outline: none;
        }
        .form-group small { color: #888; font-size: 12px; margin-top: 4px; display: block; }
        
        .btn-register {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 20px;
            transition: all 0.3s;
        }
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(231,76,60,0.4);
        }
        
        .error-msg {
            background: #fdf0ed;
            color: #e74c3c;
            padding: 14px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
        }
        .success-msg {
            background: #e8f8f5;
            color: #27ae60;
            padding: 14px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .login-link, .back-link {
            text-align: center;
            margin-top: 15px;
            color: #666;
        }
        .login-link a, .back-link a { color: #e74c3c; text-decoration: none; font-weight: 500; }
        .back-link a { color: #888; font-size: 14px; }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-header">
            <div class="icon"><i class="fas fa-ambulance"></i></div>
            <h1>ড্রাইভার রেজিস্ট্রেশন</h1>
            <p>অ্যাম্বুলেন্স ড্রাইভার হিসেবে যোগ দিন</p>
        </div>
        
        <div class="register-body">
            <?php if ($error): ?>
                <div class="error-msg"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success-msg"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?></div>
                <div class="login-link">
                    <a href="login.php"><i class="fas fa-sign-in-alt"></i> এখন লগইন করুন</a>
                </div>
            <?php else: ?>
            
            <form method="POST" enctype="multipart/form-data">
                <!-- Personal Info Section -->
                <h3 class="section-title"><i class="fas fa-user"></i> ব্যক্তিগত তথ্য</h3>
                
                <div class="form-group">
                    <label><i class="fas fa-user"></i> পুরো নাম *</label>
                    <input type="text" name="full_name" required value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> ইমেইল *</label>
                        <input type="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> ফোন নম্বর *</label>
                        <input type="tel" name="phone" placeholder="01XXXXXXXXX" required value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-map-marker-alt"></i> জেলা *</label>
                    <select name="district_id" required>
                        <option value="">-- জেলা নির্বাচন করুন --</option>
                        <?php while($dist = $districts->fetch_assoc()): ?>
                            <option value="<?= $dist['id'] ?>" <?= (isset($_POST['district_id']) && $_POST['district_id'] == $dist['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($dist['name']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> পাসওয়ার্ড *</label>
                        <input type="password" name="password" required minlength="6">
                        <small>কমপক্ষে ৬ অক্ষর</small>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> পাসওয়ার্ড নিশ্চিত করুন *</label>
                        <input type="password" name="confirm_password" required>
                    </div>
                </div>
                
                <!-- Driver Info Section -->
                <h3 class="section-title" style="margin-top: 25px;"><i class="fas fa-id-card"></i> ড্রাইভার তথ্য</h3>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-id-card"></i> ড্রাইভিং লাইসেন্স নম্বর *</label>
                        <input type="text" name="driving_license" required value="<?= htmlspecialchars($_POST['driving_license'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-file-alt"></i> লাইসেন্স ডকুমেন্ট</label>
                        <input type="file" name="license_document" accept=".jpg,.jpeg,.png,.pdf">
                        <small>JPG, PNG বা PDF</small>
                    </div>
                </div>
                
                <!-- Vehicle Info Section -->
                <h3 class="section-title" style="margin-top: 25px;"><i class="fas fa-ambulance"></i> গাড়ির তথ্য</h3>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-car"></i> অ্যাম্বুলেন্স নম্বর *</label>
                        <input type="text" name="ambulance_number" placeholder="ঢাকা মেট্রো-ক-১২-৩৪৫৬" required value="<?= htmlspecialchars($_POST['ambulance_number'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-ambulance"></i> অ্যাম্বুলেন্স টাইপ *</label>
                        <select name="ambulance_type" required>
                            <option value="Basic" <?= (isset($_POST['ambulance_type']) && $_POST['ambulance_type'] == 'Basic') ? 'selected' : '' ?>>বেসিক</option>
                            <option value="Advanced" <?= (isset($_POST['ambulance_type']) && $_POST['ambulance_type'] == 'Advanced') ? 'selected' : '' ?>>অ্যাডভান্সড</option>
                            <option value="ICU" <?= (isset($_POST['ambulance_type']) && $_POST['ambulance_type'] == 'ICU') ? 'selected' : '' ?>>ICU</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-file-alt"></i> গাড়ির ডকুমেন্ট (রেজিস্ট্রেশন/ফিটনেস)</label>
                    <input type="file" name="vehicle_document" accept=".jpg,.jpeg,.png,.pdf">
                    <small>JPG, PNG বা PDF</small>
                </div>
                
                <button type="submit" class="btn-register">
                    <i class="fas fa-user-plus"></i> রেজিস্টার করুন
                </button>
            </form>
            
            <div class="login-link">
                ইতিমধ্যে অ্যাকাউন্ট আছে? <a href="login.php">লগইন করুন</a>
            </div>
            
            <?php endif; ?>
            
            <div class="back-link">
                <a href="../index.php"><i class="fas fa-arrow-left"></i> হোম পেজে ফিরে যান</a>
            </div>
        </div>
    </div>
</body>
</html>
