<?php
// Execute comprehensive views creation script
require_once 'includes/db_config.php';

$sql = file_get_contents('database/comprehensive_views.sql');

// Remove SQL comments and split by semicolon
$statements = array_filter(array_map(function($statement) {
    // Remove comments
    $statement = preg_replace('/--.*$/m', '', $statement);
    $statement = preg_replace('/\/\*[\s\S]*?\*\//m', '', $statement);
    return trim($statement);
}, explode(';', $sql)));

$success_count = 0;
$error_count = 0;
$errors = [];

foreach ($statements as $statement) {
    if (!empty($statement)) {
        if (mysqli_multi_query($conn, $statement . ";")) {
            // Consume all results
            do {
                if ($result = mysqli_store_result($conn)) {
                    mysqli_free_result($result);
                }
            } while (mysqli_next_result($conn));
            $success_count++;
        } else {
            $error_count++;
            $errors[] = "Error: " . mysqli_error($conn) . "\nStatement: " . substr($statement, 0, 100);
        }
    }
}

echo "✓ Comprehensive Views Created Successfully\n";
echo "=========================================\n";
echo "Success: $success_count statements executed\n";
if ($error_count > 0) {
    echo "Errors: $error_count\n";
    foreach ($errors as $error) {
        echo "  - $error\n";
    }
}

// List all views created
echo "\nViews Created:\n";
echo "-----------\n";
$result = mysqli_query($conn, "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = 'mediverse2_0' AND TABLE_TYPE = 'VIEW' ORDER BY TABLE_NAME");
while ($row = mysqli_fetch_assoc($result)) {
    echo "✓ " . $row['TABLE_NAME'] . "\n";
}

mysqli_close($conn);
?>
