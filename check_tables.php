<?php
require_once 'includes/db_config.php';

$tables = ['doctors', 'hospitals', 'beds', 'ambulances', 'prescriptions', 'medical_records', 'lab_tests', 'lab_technicians', 'ratings', 'hospital_branches'];

foreach ($tables as $table) {
    echo "\n=== $table ===\n";
    $result = mysqli_query($conn, "DESCRIBE $table");
    while ($row = mysqli_fetch_assoc($result)) {
        echo $row['Field'] . " (" . $row['Type'] . ")\n";
    }
}

mysqli_close($conn);
?>
