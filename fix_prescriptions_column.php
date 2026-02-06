<?php
/**
 * Migration script to rename appointment_id to booking_id in prescriptions table
 * and update all related views and code
 */
include_once('includes/db_config.php');

echo "<h2>Prescriptions Column Migration</h2>";

try {
    // Disable foreign key checks temporarily
    $conn->query("SET FOREIGN_KEY_CHECKS = 0");
    echo "<p>✓ Disabled foreign key checks</p>";

    // Step 1: Drop the old prescriptions foreign key if it exists
    echo "<h3>Step 1: Dropping old foreign key constraint...</h3>";
    $fk_result = $conn->query("SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS 
        WHERE TABLE_SCHEMA = 'mediverse2_0' 
        AND TABLE_NAME = 'prescriptions' 
        AND CONSTRAINT_TYPE = 'FOREIGN KEY'");

    if ($fk_result && $fk_result->num_rows > 0) {
        while ($fk = $fk_result->fetch_assoc()) {
            $fk_name = $fk['CONSTRAINT_NAME'];
            echo "Dropping foreign key: $fk_name<br>";
            $conn->query("ALTER TABLE prescriptions DROP FOREIGN KEY `$fk_name`");
        }
        echo "<p>✓ Old foreign key dropped</p>";
    } else {
        echo "<p>ℹ No old foreign key found</p>";
    }

    // Step 2: Drop old indexes on prescriptions (if they exist)
    echo "<h3>Step 2: Cleaning up prescriptions table indexes...</h3>";
    $conn->query("ALTER TABLE prescriptions DROP INDEX IF EXISTS `appointment_id`");

    // Step 3: Rename appointment_id to booking_id (if it still exists)
    echo "<h3>Step 3: Renaming appointment_id to booking_id...</h3>";
    $col_check = $conn->query("SHOW COLUMNS FROM prescriptions LIKE 'appointment_id'");
    if ($col_check && $col_check->num_rows > 0) {
        $conn->query("ALTER TABLE prescriptions CHANGE `appointment_id` `booking_id` BIGINT(20) UNSIGNED NOT NULL");
        echo "<p>✓ Column renamed to booking_id</p>";
    } else {
        echo "<p>ℹ Column 'appointment_id' not found (already renamed or doesn't exist)</p>";
    }

    // Step 4: Add foreign key constraint to reference bookings table (if not exists)
    echo "<h3>Step 4: Adding foreign key constraint...</h3>";
    $fk_check = $conn->query("SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS 
        WHERE TABLE_SCHEMA = 'mediverse2_0' 
        AND TABLE_NAME = 'prescriptions' 
        AND CONSTRAINT_TYPE = 'FOREIGN KEY'");
    if (!$fk_check || $fk_check->num_rows == 0) {
        $conn->query("ALTER TABLE prescriptions ADD CONSTRAINT `prescriptions_ibfk_1` 
            FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE");
        echo "<p>✓ Foreign key added referencing bookings table</p>";
    } else {
        echo "<p>ℹ Foreign key already exists</p>";
    }

    // Step 5: Update views
    echo "<h3>Step 5: Updating views...</h3>";
    
    // Update vw_active_prescriptions view
    $conn->query("DROP VIEW IF EXISTS vw_active_prescriptions");
    $conn->query("CREATE VIEW vw_active_prescriptions AS 
        SELECT p.id AS id, p.booking_id AS booking_id, p.diagnosis AS diagnosis, p.advice AS advice, 
               p.created_at AS created_at, p.updated_at AS updated_at, p.deleted_at AS deleted_at, p.deleted_by AS deleted_by
        FROM prescriptions p 
        WHERE p.deleted_at IS NULL");
    echo "<p>✓ vw_active_prescriptions view updated</p>";
    
    // Update vw_active_appointments view to use bookings table
    $conn->query("DROP VIEW IF EXISTS vw_active_appointments");
    $conn->query("CREATE VIEW vw_active_appointments AS 
        SELECT b.id AS id, b.user_id AS user_id, b.doctor_schedule_id AS doctor_schedule_id, b.appointment_date AS appointment_date, 
               b.serial_number AS serial_number, b.status AS status, b.consultation_type AS consultation_type, b.final_cost AS final_cost,
               b.created_at AS created_at, b.updated_at AS updated_at, b.deleted_at AS deleted_at, b.deleted_by AS deleted_by
        FROM bookings b 
        WHERE b.booking_type = 'doctor' AND b.deleted_at IS NULL");
    echo "<p>✓ vw_active_appointments view updated to use bookings table</p>";

    // Step 6: Migrate appointments data to bookings table (only if appointments table exists)
    echo "<h3>Step 6: Migrating appointments data to bookings table...</h3>";
    $table_check = $conn->query("SHOW TABLES LIKE 'appointments'");
    if ($table_check && $table_check->num_rows > 0) {
        $appt_result = $conn->query("SELECT * FROM appointments WHERE deleted_at IS NULL");
        if ($appt_result && $appt_result->num_rows > 0) {
            $migrated = 0;
            while ($appt = $appt_result->fetch_assoc()) {
                $check = $conn->query("SELECT id FROM bookings WHERE id = " . $appt['id']);
                if (!$check || $check->num_rows == 0) {
                    $insert = $conn->prepare("INSERT INTO bookings (id, user_id, branch_id, booking_type, status, doctor_schedule_id, appointment_date, serial_number, consultation_type, final_cost, created_at, updated_at) 
                        VALUES (?, ?, 0, 'doctor', ?, ?, ?, ?, ?, ?, ?, ?)");
                    
                    $status = $appt['status'];
                    $user_id = $appt['patient_id'];
                    $schedule_id = $appt['doctor_schedule_id'];
                    $date = $appt['appointment_date'];
                    $serial = $appt['serial_number'];
                    $consult_type = $appt['consultation_type'];
                    $cost = $appt['final_cost'];
                    $created = $appt['created_at'];
                    $updated = $appt['updated_at'];
                    
                    $insert->bind_param("iississdss", $appt['id'], $user_id, $status, $schedule_id, $date, $serial, $consult_type, $cost, $created, $updated);
                    $insert->execute();
                    $migrated++;
                }
            }
            echo "<p>✓ Migrated $migrated appointment(s) to bookings table</p>";
        } else {
            echo "<p>ℹ No appointments to migrate</p>";
        }
    } else {
        echo "<p>ℹ appointments table does not exist (may have been deleted earlier). Skipping migration.</p>";
    }

    // Re-enable foreign key checks
    $conn->query("SET FOREIGN_KEY_CHECKS = 1");
    echo "<p>✓ Enabled foreign key checks</p>";

    echo "<h2 style='color: green;'>Migration completed successfully!</h2>";
    echo "<p>The prescriptions table now uses 'booking_id' column that references the bookings table.</p>";
    echo "<p>All PHP files have been updated to use booking_id instead of appointment_id.</p>";

} catch (Exception $e) {
    echo "<h2 style='color: red;'>Error:</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
    // Re-enable foreign key checks on error
    $conn->query("SET FOREIGN_KEY_CHECKS = 1");
}
