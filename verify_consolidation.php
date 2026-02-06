<?php
/**
 * Activity Log Consolidation - Deployment Verification Script
 * Run this to verify all consolidation changes are in place
 * 
 * Usage: php verify_consolidation.php
 */

if (php_sapi_name() !== 'cli') {
    die('This script must be run from the command line.');
}

include_once('includes/db_config.php');

$status = "VERIFICATION RESULTS\n";
$status .= str_repeat("=", 70) . "\n\n";

$errors = [];
$warnings = [];
$passed = [];

// 1. Check database columns
$status .= "1. DATABASE COLUMN CHECK\n";
$status .= str_repeat("-", 70) . "\n";

$columns_to_check = [
    'action_name',
    'action_description',
    'action_severity_level',
    'category_name',
    'category_description'
];

$result = $conn->query("DESCRIBE activity_logs");
$db_columns = [];
while ($row = $result->fetch_assoc()) {
    $db_columns[] = $row['Field'];
}

foreach ($columns_to_check as $col) {
    if (in_array($col, $db_columns)) {
        $passed[] = "✓ Column '$col' exists in activity_logs";
        $status .= "✓ Column '$col' exists\n";
    } else {
        $errors[] = "✗ Column '$col' missing from activity_logs";
        $status .= "✗ Column '$col' NOT FOUND\n";
    }
}

// 2. Check indexes
$status .= "\n2. INDEX CHECK\n";
$status .= str_repeat("-", 70) . "\n";

$indexes_to_check = [
    'idx_action_name',
    'idx_category_name',
    'idx_severity_level'
];

$result = $conn->query("SHOW INDEXES FROM activity_logs");
$db_indexes = [];
while ($row = $result->fetch_assoc()) {
    $db_indexes[] = $row['Key_name'];
}

foreach ($indexes_to_check as $idx) {
    if (in_array($idx, $db_indexes)) {
        $passed[] = "✓ Index '$idx' exists";
        $status .= "✓ Index '$idx' exists\n";
    } else {
        $errors[] = "✗ Index '$idx' missing";
        $status .= "✗ Index '$idx' NOT FOUND\n";
    }
}

// 3. Check ActivityLog.php methods
$status .= "\n3. PHP CODE METHODS CHECK\n";
$status .= str_repeat("-", 70) . "\n";

$activity_log_file = 'includes/ActivityLog.php';
if (file_exists($activity_log_file)) {
    $content = file_get_contents($activity_log_file);
    
    $methods_to_check = [
        'getActionDetails',
        'getActivityLogs',
        'getSecurityLogs',
        'getUserActivitySummary',
        'getActivityStats'
    ];
    
    foreach ($methods_to_check as $method) {
        if (strpos($content, "function $method") !== false) {
            $passed[] = "✓ Method '$method' exists in ActivityLog.php";
            $status .= "✓ Method '$method' exists\n";
        } else {
            $errors[] = "✗ Method '$method' not found in ActivityLog.php";
            $status .= "✗ Method '$method' NOT FOUND\n";
        }
    }
    
    // Check for JOIN removals
    if (preg_match_all('/LEFT JOIN activity_log_actions/i', $content, $matches)) {
        $count = count($matches[0]);
        if ($count <= 1) {
            $passed[] = "✓ Most activity_log_actions JOINs removed (remaining: $count)";
            $status .= "✓ activity_log_actions JOINs mostly removed\n";
        } else {
            $warnings[] = "⚠ Multiple activity_log_actions JOINs still present ($count)";
            $status .= "⚠ Multiple activity_log_actions JOINs still present\n";
        }
    }
    
    if (preg_match_all('/LEFT JOIN activity_log_categories/i', $content, $matches)) {
        $count = count($matches[0]);
        if ($count == 0) {
            $passed[] = "✓ All activity_log_categories JOINs removed";
            $status .= "✓ activity_log_categories JOINs removed\n";
        } else {
            $errors[] = "✗ activity_log_categories JOINs still present ($count)";
            $status .= "✗ activity_log_categories JOINs still present\n";
        }
    }
} else {
    $errors[] = "✗ ActivityLog.php file not found";
    $status .= "✗ ActivityLog.php NOT FOUND\n";
}

// 4. Check admin/activity_logs.php
$status .= "\n4. ADMIN PAGE CHECK\n";
$status .= str_repeat("-", 70) . "\n";

$admin_file = 'admin/activity_logs.php';
if (file_exists($admin_file)) {
    $content = file_get_contents($admin_file);
    
    if (strpos($content, "SELECT DISTINCT category_name") !== false && 
        strpos($content, "FROM activity_logs") !== false) {
        $passed[] = "✓ admin/activity_logs.php uses simplified category query";
        $status .= "✓ Category query simplified\n";
    } else {
        $warnings[] = "⚠ admin/activity_logs.php may still use complex query";
        $status .= "⚠ Category query may need verification\n";
    }
} else {
    $warnings[] = "⚠ admin/activity_logs.php not accessible";
    $status .= "⚠ Admin file not accessible\n";
}

// 5. Check setup_activity_logs.php
$status .= "\n5. SETUP SCRIPT CHECK\n";
$status .= str_repeat("-", 70) . "\n";

$setup_file = 'setup_activity_logs.php';
if (file_exists($setup_file)) {
    $content = file_get_contents($setup_file);
    
    $new_cols = [
        'action_name',
        'action_description',
        'action_severity_level',
        'category_name',
        'category_description'
    ];
    
    $found_cols = 0;
    foreach ($new_cols as $col) {
        if (strpos($content, "`$col`") !== false) {
            $found_cols++;
        }
    }
    
    if ($found_cols == 5) {
        $passed[] = "✓ setup_activity_logs.php includes all new columns";
        $status .= "✓ All new columns in schema\n";
    } else {
        $warnings[] = "⚠ setup_activity_logs.php may be missing columns ($found_cols/5)";
        $status .= "⚠ Only $found_cols/5 columns found in schema\n";
    }
} else {
    $warnings[] = "⚠ setup_activity_logs.php not found";
    $status .= "⚠ Setup script not found\n";
}

// 6. Check data migration
$status .= "\n6. DATA MIGRATION CHECK\n";
$status .= str_repeat("-", 70) . "\n";

$result = $conn->query("SELECT COUNT(*) as total, 
                        SUM(CASE WHEN action_name != '' THEN 1 ELSE 0 END) as consolidated
                        FROM activity_logs");
if ($result) {
    $row = $result->fetch_assoc();
    $total = $row['total'] ?? 0;
    $consolidated = $row['consolidated'] ?? 0;
    
    $status .= "Total logs: $total\n";
    $status .= "Consolidated: $consolidated\n";
    
    if ($consolidated > 0) {
        $passed[] = "✓ Data migration in progress ($consolidated/$total rows)";
        $status .= "✓ Some rows migrated to new columns\n";
    } else if ($total == 0) {
        $passed[] = "✓ No existing logs (fresh installation)";
        $status .= "✓ Fresh installation - no migration needed\n";
    } else {
        $warnings[] = "⚠ No consolidated data found - migration may be needed";
        $status .= "⚠ No consolidated data\n";
    }
} else {
    $warnings[] = "⚠ Could not check data migration";
}

// 7. Syntax validation
$status .= "\n7. PHP SYNTAX CHECK\n";
$status .= str_repeat("-", 70) . "\n";

$files_to_check = [
    'includes/ActivityLog.php',
    'admin/activity_logs.php',
    'setup_activity_logs.php'
];

foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        $output = shell_exec("php -l \"$file\" 2>&1");
        if (strpos($output, 'No syntax errors') !== false) {
            $passed[] = "✓ $file - Syntax OK";
            $status .= "✓ $file - Syntax OK\n";
        } else {
            $errors[] = "✗ $file - Syntax error";
            $status .= "✗ $file - SYNTAX ERROR\n";
        }
    }
}

// Summary
$status .= "\n" . str_repeat("=", 70) . "\n";
$status .= "SUMMARY\n";
$status .= str_repeat("=", 70) . "\n";
$status .= "Passed: " . count($passed) . "\n";
$status .= "Warnings: " . count($warnings) . "\n";
$status .= "Errors: " . count($errors) . "\n\n";

if ($errors) {
    $status .= "ERRORS:\n";
    foreach ($errors as $error) {
        $status .= "  $error\n";
    }
    $status .= "\n";
}

if ($warnings) {
    $status .= "WARNINGS:\n";
    foreach ($warnings as $warning) {
        $status .= "  $warning\n";
    }
    $status .= "\n";
}

$status .= "PASSED CHECKS:\n";
foreach ($passed as $pass) {
    $status .= "  $pass\n";
}

// Overall status
$status .= "\n" . str_repeat("=", 70) . "\n";
if (empty($errors)) {
    $status .= "STATUS: ✅ READY FOR DEPLOYMENT\n";
} elseif (count($errors) <= 2) {
    $status .= "STATUS: ⚠ NEEDS REVIEW\n";
} else {
    $status .= "STATUS: ❌ NEEDS FIXES\n";
}
$status .= str_repeat("=", 70) . "\n";

echo $status;

// Save report
$report_file = 'CONSOLIDATION_VERIFICATION_REPORT.txt';
file_put_contents($report_file, $status);
echo "\nReport saved to: $report_file\n";

exit(empty($errors) ? 0 : 1);
?>
