<?php
/**
 * Soft Delete Migration Setup Script
 * Executes the soft delete migration SQL and verifies successful completion
 */

// Include database configuration
require_once __DIR__ . '/includes/db_config.php';

echo "\n========================================\n";
echo "Soft Delete Migration Setup\n";
echo "========================================\n\n";

try {
    // Connect to database
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error . "\n");
    }
    
    echo "✓ Database connection successful\n\n";
    
    // Read migration file
    $migrationFile = __DIR__ . '/database/soft_delete_migration.sql';
    
    if (!file_exists($migrationFile)) {
        die("✗ Migration file not found: {$migrationFile}\n");
    }
    
    $migrations = file_get_contents($migrationFile);
    
    // Split by statements - split on semicolon followed by optional whitespace
    $statements = array_filter(array_map('trim', preg_split('/;/', $migrations)));
    $statements = array_filter($statements, function($stmt) {
        return !empty(trim($stmt)) && !preg_match('/^\s*(--|\#)/', trim($stmt));
    });
    
    $successCount = 0;
    $errorCount = 0;
    
    echo "Executing migration statements...\n";
    echo "-----------------------------------\n";
    
    foreach ($statements as $statement) {
        if (empty(trim($statement))) {
            continue;
        }
        
        // Skip comment lines
        $trimmed = trim($statement);
        if (preg_match('/^\s*(--|#)/', $trimmed)) {
            continue;
        }
        
        // Extract operation info for display
        if (preg_match('/ALTER\s+TABLE\s+`?(\w+)`?/i', $statement, $matches)) {
            echo "Altering table: {$matches[1]}... ";
        } elseif (preg_match('/CREATE\s+VIEW\s+`?(\w+)`?/i', $statement, $matches)) {
            echo "Creating view: {$matches[1]}... ";
        } elseif (preg_match('/INSERT\s+INTO\s+`?(\w+)`?/i', $statement, $matches)) {
            echo "Inserting into: {$matches[1]}... ";
        } else {
            echo "Executing: ";
        }
        
        // Execute statement - add semicolon if missing
        $execStatement = $statement;
        if (!preg_match('/;\s*$/', $execStatement)) {
            $execStatement .= ";";
        }
        
        // Execute statement
        if ($conn->query($execStatement)) {
            echo "✓\n";
            $successCount++;
        } else {
            echo "✗ Error: " . $conn->error . "\n";
            error_log("SQL Error: " . $conn->error . "\nStatement: " . substr($statement, 0, 100));
            $errorCount++;
        }
    }
    
    echo "\n-----------------------------------\n";
    echo "Migration Results:\n";
    echo "  Successful operations: $successCount\n";
    echo "  Failed operations: $errorCount\n";
    
    // Verify soft delete columns were added
    echo "\nVerifying soft delete columns...\n";
    echo "-----------------------------------\n";
    
    $tablesToVerify = [
        'users', 'doctors', 'lab_technicians', 'appointments', 'ambulance_bookings',
        'bed_bookings', 'lab_appointments', 'prescriptions', 'medical_records',
        'doctor_schedules', 'lab_schedules', 'hospital_branches', 'hospitals',
        'ambulances', 'beds', 'doctor_documents', 'technician_documents',
        'notifications', 'ratings', 'medicine_sales', 'pharmacy_stock',
        'leave_requests', 'staff_details'
    ];
    
    $verifiedCount = 0;
    
    foreach ($tablesToVerify as $table) {
        $result = $conn->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
                               WHERE TABLE_NAME = '$table' AND TABLE_SCHEMA = '" . DB_NAME . "' 
                               AND COLUMN_NAME IN ('deleted_at', 'deleted_by')");
        
        if ($result && $result->num_rows === 2) {
            echo "✓ $table has soft delete columns\n";
            $verifiedCount++;
        } else {
            echo "✗ $table missing soft delete columns\n";
        }
    }
    
    echo "\nTables verified: $verifiedCount/" . count($tablesToVerify) . "\n";
    
    // Verify views were created
    echo "\nVerifying convenience views...\n";
    echo "-----------------------------------\n";
    
    $viewsToVerify = [
        'vw_active_users',
        'vw_active_appointments',
        'vw_active_doctors',
        'vw_active_ambulance_bookings',
        'vw_active_bed_bookings',
        'vw_deleted_records'
    ];
    
    $viewCount = 0;
    
    foreach ($viewsToVerify as $view) {
        $result = $conn->query("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.VIEWS 
                               WHERE TABLE_SCHEMA = '" . DB_NAME . "' 
                               AND TABLE_NAME = '$view'");
        
        if ($result && $result->num_rows > 0) {
            echo "✓ View created: $view\n";
            $viewCount++;
        } else {
            echo "✗ View not found: $view\n";
        }
    }
    
    echo "\nViews verified: $viewCount/" . count($viewsToVerify) . "\n";
    
    // Verify activity log categories were updated
    echo "\nVerifying Activity Log system update...\n";
    echo "-----------------------------------\n";
    
    $result = $conn->query("SELECT COUNT(*) as count FROM activity_log_categories WHERE category = 'SOFT_DELETE'");
    $row = $result->fetch_assoc();
    
    if ($row['count'] > 0) {
        echo "✓ SOFT_DELETE category added to activity_log_categories\n";
    } else {
        echo "⚠ SOFT_DELETE category not found in activity_log_categories\n";
    }
    
    $result = $conn->query("SELECT COUNT(*) as count FROM activity_log_actions 
                           WHERE action_name IN ('RECORD_SOFT_DELETED', 'RECORD_RESTORED')");
    $row = $result->fetch_assoc();
    
    if ($row['count'] > 0) {
        echo "✓ Soft delete actions added to activity_log_actions\n";
    } else {
        echo "⚠ Soft delete actions not found in activity_log_actions\n";
    }
    
    echo "\n========================================\n";
    echo "✓ Soft Delete system migration completed!\n";
    echo "========================================\n\n";
    
    echo "NEXT STEPS:\n";
    echo "1. Review the SoftDeleteManager class in includes/SoftDeleteManager.php\n";
    echo "2. Integrate soft delete calls into delete operations\n";
    echo "3. Update delete endpoints to use softDelete() instead of DELETE queries\n";
    echo "4. Test soft deletion and restoration functionality\n\n";
    
    $conn->close();
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
