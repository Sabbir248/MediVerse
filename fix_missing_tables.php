<?php
// Connect to database
$host = '127.0.0.1';
$db = 'mediverse2_0';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    
    // List of tables to check and create
    $tables = [
        'bed_bookings' => "
            CREATE TABLE `bed_bookings` (
                `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
                `patient_id` int(10) UNSIGNED NOT NULL,
                `branch_id` int(10) UNSIGNED NOT NULL,
                `bed_type` enum('Cabin','ICU','CCU','Ward') NOT NULL,
                `bed_id` int(10) UNSIGNED DEFAULT NULL,
                `patient_name` varchar(255) NOT NULL,
                `patient_phone` varchar(20) NOT NULL,
                `notes` text DEFAULT NULL,
                `status` enum('Pending','Confirmed','Rejected') NOT NULL DEFAULT 'Pending',
                `release_date` datetime DEFAULT NULL,
                `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
                `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                `deleted_at` timestamp NULL DEFAULT NULL,
                `deleted_by` int(10) UNSIGNED DEFAULT NULL,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        'doctor_schedules' => "
            CREATE TABLE `doctor_schedules` (
                `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
                `doctor_id` int(10) UNSIGNED NOT NULL,
                `branch_id` int(10) UNSIGNED NOT NULL,
                `day_of_week` tinyint(3) UNSIGNED NOT NULL,
                `start_time` time NOT NULL,
                `end_time` time NOT NULL,
                `max_patients` int(11) NOT NULL DEFAULT 10,
                `consultation_fee` decimal(10,2) NOT NULL,
                `is_active` tinyint(1) NOT NULL DEFAULT 1,
                `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
                `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                `deleted_at` timestamp NULL DEFAULT NULL,
                `deleted_by` int(10) UNSIGNED DEFAULT NULL,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        'doctor_documents' => "
            CREATE TABLE `doctor_documents` (
                `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
                `doctor_user_id` int(10) UNSIGNED NOT NULL,
                `document_name` varchar(255) NOT NULL,
                `file_path` varchar(255) NOT NULL,
                `document_type` enum('Degree','Certificate','License','Other') DEFAULT 'Other',
                `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
                `deleted_at` timestamp NULL DEFAULT NULL,
                `deleted_by` int(10) UNSIGNED DEFAULT NULL,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        'lab_bookings' => "
            CREATE TABLE `lab_bookings` (
                `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
                `patient_id` int(10) UNSIGNED NOT NULL,
                `branch_id` int(10) UNSIGNED NOT NULL,
                `test_id` int(10) UNSIGNED NOT NULL,
                `technician_id` int(10) UNSIGNED DEFAULT NULL,
                `appointment_date` datetime NOT NULL,
                `status` enum('Pending','Sample Collected','In Progress','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
                `report_path` varchar(255) DEFAULT NULL,
                `cost` decimal(10,2) NOT NULL,
                `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
                `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                `deleted_at` timestamp NULL DEFAULT NULL,
                `deleted_by` int(10) UNSIGNED DEFAULT NULL,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        'specializations' => "
            CREATE TABLE `specializations` (
                `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
                `name_en` varchar(100) NOT NULL,
                `name_bn` varchar(100) DEFAULT NULL,
                `description` text DEFAULT NULL,
                `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
                `deleted_at` timestamp NULL DEFAULT NULL,
                `deleted_by` int(10) UNSIGNED DEFAULT NULL,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        "
    ];
    
    foreach ($tables as $table_name => $create_sql) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table_name'");
        $exists = $stmt->fetch();
        
        if (!$exists) {
            echo "Creating table: $table_name... ";
            $pdo->exec($create_sql);
            echo "OK\n";
        } else {
            echo "Table $table_name already exists\n";
        }
    }
    
    // Insert sample data for specializations if empty
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM specializations");
    $count = $stmt->fetch();
    
    if ($count['cnt'] == 0) {
        echo "Inserting specializations...\n";
        $pdo->exec("
            INSERT IGNORE INTO `specializations` (`id`, `name_en`, `name_bn`) VALUES
            (1, 'General Medicine', 'সাধারণ মেডিসিন'),
            (2, 'Cardiology', 'কার্ডিওলজি'),
            (3, 'Neurology', 'নিউরোলজি'),
            (4, 'Pediatrics', 'পেডিয়াট্রিক্স'),
            (5, 'Gynecology', 'গাইনোকোলজি'),
            (6, 'Dermatology', 'ডার্মাটোলজি'),
            (7, 'Orthopedics', 'অর্থোপেডিক্স'),
            (8, 'Ophthalmology', 'অফথালমোলজি'),
            (9, 'ENT', 'ইএনটি'),
            (10, 'Psychiatry', 'সাইকিয়াট্রি')
        ");
    }
    
    echo "\nDone!\n";
    
} catch (PDOException $e) {
    echo 'Error: ' . $e->getMessage() . PHP_EOL;
}
