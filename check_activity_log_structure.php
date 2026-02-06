<?php
require_once 'includes/db_config.php';

echo "=== CURRENT ACTIVITY LOG STRUCTURE ===\n\n";

$tables = ['activity_logs', 'activity_log_actions', 'activity_log_categories'];

foreach ($tables as $table) {
    echo "TABLE: $table\n";
    echo str_repeat("-", 50) . "\n";
    
    $result = mysqli_query($conn, "DESCRIBE $table");
    if (!$result) {
        echo "Table does not exist\n\n";
        continue;
    }
    
    while ($row = mysqli_fetch_assoc($result)) {
        echo sprintf("%-20s %-20s %s\n", 
            $row['Field'], 
            $row['Type'], 
            $row['Null'] === 'YES' ? 'NULL' : 'NOT NULL'
        );
    }
    echo "\n";
}

// Check for lookup table values
echo "\n=== CURRENT VALUES ===\n\n";

echo "Activity Log Actions:\n";
$result = mysqli_query($conn, "SELECT * FROM activity_log_actions");
while ($row = mysqli_fetch_assoc($result)) {
    echo "  - " . $row['action'] . "\n";
}

echo "\nActivity Log Categories:\n";
$result = mysqli_query($conn, "SELECT * FROM activity_log_categories");
while ($row = mysqli_fetch_assoc($result)) {
    echo "  - " . $row['category'] . "\n";
}

// Check current queries using these tables
echo "\n\n=== QUERY USAGE ===\n";
echo "Searching for queries that use these lookup tables...\n";

mysqli_close($conn);
?>
