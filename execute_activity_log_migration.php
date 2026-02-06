<?php
require_once 'includes/db_config.php';

echo "=== ACTIVITY LOG CONSOLIDATION MIGRATION ===\n\n";

$migration_steps = [
    "ADD COLUMN `action_name` VARCHAR(100) NOT NULL DEFAULT ''" => "Adding action_name column",
    "ADD COLUMN `action_description` TEXT NULL" => "Adding action_description column",
    "ADD COLUMN `action_severity_level` ENUM('INFO','WARNING','CRITICAL') DEFAULT 'INFO'" => "Adding action_severity_level column",
    "ADD COLUMN `category_name` VARCHAR(50) NOT NULL DEFAULT ''" => "Adding category_name column",
    "ADD COLUMN `category_description` TEXT NULL" => "Adding category_description column"
];

echo "Step 1: Adding new columns to activity_logs\n";
echo str_repeat("-", 50) . "\n";

foreach ($migration_steps as $sql_part => $description) {
    echo "  → $description...";
    $full_sql = "ALTER TABLE `activity_logs` $sql_part";
    if (@mysqli_query($conn, $full_sql)) {
        echo " ✓\n";
    } else {
        if (strpos(mysqli_error($conn), "Duplicate column") !== false) {
            echo " (already exists)\n";
        } else {
            echo " ✗ Error: " . mysqli_error($conn) . "\n";
        }
    }
}

echo "\nStep 2: Migrating data from lookup tables\n";
echo str_repeat("-", 50) . "\n";

$migrate_sql = "UPDATE `activity_logs` al
JOIN `activity_log_actions` ala ON al.action_id = ala.id
JOIN `activity_log_categories` alc ON ala.category_id = alc.id
SET 
    al.action_name = ala.action_name,
    al.action_description = ala.action_description,
    al.action_severity_level = ala.severity_level,
    al.category_name = alc.category_name,
    al.category_description = alc.category_description
WHERE al.action_id IS NOT NULL AND ala.deleted_at IS NULL AND alc.deleted_at IS NULL";

echo "  → Migrating action and category data...";
if (mysqli_query($conn, $migrate_sql)) {
    $rows_affected = mysqli_affected_rows($conn);
    echo " ✓ ($rows_affected rows updated)\n";
} else {
    echo " ✗ Error: " . mysqli_error($conn) . "\n";
}

echo "\nStep 3: Adding indexes\n";
echo str_repeat("-", 50) . "\n";

$indexes = [
    "ADD INDEX `idx_action_name` (`action_name`)" => "action_name",
    "ADD INDEX `idx_category_name` (`category_name`)" => "category_name",
    "ADD INDEX `idx_severity_level` (`action_severity_level`)" => "action_severity_level"
];

foreach ($indexes as $sql_part => $index_name) {
    echo "  → Creating index on $index_name...";
    $full_sql = "ALTER TABLE `activity_logs` $sql_part";
    if (@mysqli_query($conn, $full_sql)) {
        echo " ✓\n";
    } else {
        if (strpos(mysqli_error($conn), "Duplicate key") !== false) {
            echo " (already exists)\n";
        } else {
            echo " ✗ Error: " . mysqli_error($conn) . "\n";
        }
    }
}

echo "\nStep 4: Verifying migration\n";
echo str_repeat("-", 50) . "\n";

$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM activity_logs WHERE action_name IS NOT NULL AND action_name != '' AND category_name IS NOT NULL AND category_name != ''");
$row = mysqli_fetch_assoc($result);
echo "  ✓ Records with migrated data: " . $row['count'] . "\n";

$result = mysqli_query($conn, "DESCRIBE activity_logs");
echo "\n✓ Updated activity_logs table structure:\n";
while ($row = mysqli_fetch_assoc($result)) {
    if (in_array($row['Field'], ['action_name', 'action_description', 'action_severity_level', 'category_name', 'category_description'])) {
        echo "  - " . $row['Field'] . " (" . $row['Type'] . ")\n";
    }
}

echo "\n=== MIGRATION COMPLETE ===\n";
mysqli_close($conn);
?>
