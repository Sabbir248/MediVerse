<?php
include_once 'includes/db_config.php';

try {
    // 1. Fix vw_active_users (Standardizing roles)
    $sql_vw_active_users = "
        CREATE OR REPLACE VIEW `vw_active_users` AS
        SELECT 
            u.id, u.full_name, u.email, u.phone, u.password_hash, u.role, u.is_active, 
            u.created_at, u.updated_at, u.deleted_at,
            (CASE 
                WHEN u.role = 'Patient' THEN 'Patient' 
                WHEN u.role = 'Doctor' THEN 'Doctor' 
                WHEN u.role = 'Technician' THEN 'Technician' 
                WHEN u.role = 'SystemAdmin' THEN 'Admin' 
                WHEN u.role = 'SuperHospitalAdmin' THEN 'Admin' 
                WHEN u.role = 'SubHospitalAdmin' THEN 'Admin' 
                ELSE 'Other' 
            END) AS `display_role`
        FROM users u
        WHERE u.deleted_at IS NULL
    ";
    $conn->query($sql_vw_active_users);
    echo "Fixed vw_active_users\n";

    // 2. Fix vw_active_appointments (Joining users to get patient_name/phone - 3NF)
    $sql_vw_active_appointments = "
        CREATE OR REPLACE VIEW `vw_active_appointments` AS
        SELECT 
            b.id, b.user_id, b.branch_id, b.booking_type, b.reference_id, b.status, 
            b.created_at, b.updated_at, b.ambulance_id, b.pickup_location, b.destination, 
            b.bed_id, b.bed_type, b.admission_date, b.release_date, b.notes, b.prescription_file, 
            b.rejection_reason, b.doctor_schedule_id, b.appointment_date, b.serial_number, 
            b.consultation_type, b.final_cost, b.report_file_path,
            u.full_name AS patient_name, u.phone AS patient_phone,
            b.description, b.additional_data, b.deleted_at, b.deleted_by
        FROM bookings b
        LEFT JOIN users u ON b.user_id = u.id
        WHERE b.deleted_at IS NULL AND b.booking_type = 'doctor'
    ";
    $conn->query($sql_vw_active_appointments);
    echo "Fixed vw_active_appointments\n";

    // 3. Fix vw_ambulance_bookings (3NF)
    $sql_vw_ambulance_bookings = "
        CREATE OR REPLACE VIEW `vw_ambulance_bookings` AS
        SELECT 
            b.id, b.user_id AS patient_id, b.branch_id, b.booking_type, b.reference_id, b.status, 
            b.ambulance_id, b.pickup_location, b.destination, 
            u.full_name AS patient_name, u.phone AS patient_phone,
            b.created_at, b.updated_at, b.deleted_at, b.deleted_by
        FROM bookings b
        LEFT JOIN users u ON b.user_id = u.id
        WHERE b.booking_type = 'ambulance' AND b.deleted_at IS NULL
    ";
    $conn->query($sql_vw_ambulance_bookings);
    echo "Fixed vw_ambulance_bookings\n";

    // 4. Fix vw_bed_bookings (3NF)
    $sql_vw_bed_bookings = "
        CREATE OR REPLACE VIEW `vw_bed_bookings` AS
        SELECT 
            b.id, b.user_id AS patient_id, b.branch_id, b.booking_type, b.reference_id, b.status, 
            b.bed_id, b.bed_type, b.notes, b.release_date, 
            u.full_name AS patient_name, u.phone AS patient_phone,
            b.created_at, b.updated_at, b.deleted_at, b.deleted_by
        FROM bookings b
        LEFT JOIN users u ON b.user_id = u.id
        WHERE b.booking_type = 'bed' AND b.deleted_at IS NULL
    ";
    $conn->query($sql_vw_bed_bookings);
    echo "Fixed vw_bed_bookings\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
