#!/usr/bin/env php
<?php
/**
 * Find and Fix All Invalid Views
 */

if (php_sapi_name() !== 'cli') {
    die('This script must be run from the command line.');
}

include_once('includes/db_config.php');

echo "\n" . str_repeat("=", 80) . "\n";
echo "CHECKING FOR INVALID VIEWS\n";
echo str_repeat("=", 80) . "\n\n";

// Get all views
$result = $conn->query("
SELECT TABLE_NAME 
FROM information_schema.TABLES 
WHERE TABLE_SCHEMA = 'mediverse' AND TABLE_TYPE = 'VIEW'
");

$views = [];
while ($row = $result->fetch_assoc()) {
    $views[] = $row['TABLE_NAME'];
}

echo "Found " . count($views) . " views:\n";
foreach ($views as $view) {
    echo "  • $view\n";
}

echo "\n[TESTING VIEWS]\n";

$invalid_views = [];
foreach ($views as $view) {
    $test = $conn->query("SELECT COUNT(*) FROM `$view` LIMIT 1");
    if (!$test) {
        echo "  ✗ $view - INVALID\n";
        $invalid_views[] = $view;
    } else {
        echo "  ✓ $view - OK\n";
    }
}

echo "\n" . str_repeat("=", 80) . "\n";

if (empty($invalid_views)) {
    echo "✅ ALL VIEWS ARE VALID\n";
} else {
    echo "⚠️  INVALID VIEWS FOUND: " . count($invalid_views) . "\n";
    foreach ($invalid_views as $view) {
        echo "  • $view\n";
    }
}

echo str_repeat("=", 80) . "\n\n";

$conn->close();
?>
