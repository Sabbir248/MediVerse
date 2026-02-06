<?php
require_once 'includes/db_config.php';

$files_to_check = [
    'system_admin/doctor_verification.php',
    'admin/manage_doctors.php',
    'search.php',
    'live_search.php',
    'system_admin/hospitals.php',
    'system_admin/branch_requests.php',
    'admin/beds.php',
    'admin/bed_requests.php',
    'admin/ambulances.php',
    'admin/ambulance_requests.php',
    'lab_tests.php',
    'admin/manage_lab_tests.php',
    'system_admin/technician_verification.php',
    'admin/manage_technicians.php',
    'dashboard.php',
    'records.php',
    'uploads/medical_records.php',
    'doctor/dashboard.php',
    'doctor/appointments.php',
    'doctor/patient_history.php',
    'view_prescription.php',
    'hospital_profile.php',
    'doctor_profile.php'
];

echo "PHP Syntax Validation Report\n";
echo "============================\n\n";

$errors_found = 0;
$success_count = 0;

foreach ($files_to_check as $file) {
    $full_path = __DIR__ . '/' . $file;
    if (file_exists($full_path)) {
        $output = [];
        $return_var = 0;
        exec("C:\\xampp\\php\\php.exe -l \"$full_path\" 2>&1", $output, $return_var);
        
        if (strpos(implode('', $output), 'No syntax errors detected') !== false) {
            echo "✓ $file\n";
            $success_count++;
        } else {
            echo "✗ $file\n";
            foreach ($output as $line) {
                echo "  $line\n";
            }
            $errors_found++;
        }
    } else {
        echo "? $file (not found)\n";
    }
}

echo "\n============================\n";
echo "✓ Passed: $success_count\n";
echo "✗ Failed: $errors_found\n";

mysqli_close($conn);
?>
