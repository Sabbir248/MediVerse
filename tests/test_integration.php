<?php
/**
 * Integration Tests for User Flows
 * MediVerse Project
 * 
 * Tests complete user flows like registration, login, booking, etc.
 */

require_once __DIR__ . '/../includes/db_config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/Model.php';
require_once __DIR__ . '/../includes/logger.php';

echo "MediVerse Integration Tests\n";
echo "============================\n\n";

$passed = 0;
$failed = 0;
$createdUsers = [];
$createdAppointments = [];

// Test helper
function test($name, $callback) {
    global $passed, $failed;
    try {
        $result = $callback();
        if ($result === true || $result === null) {
            echo "✓ {$name}\n";
            $passed++;
        } else {
            echo "✗ {$name}: {$result}\n";
            $failed++;
        }
    } catch (Exception $e) {
        echo "✗ {$name}: {$e->getMessage()}\n";
        $failed++;
    }
}

$db = Database::getInstance();

echo "User Registration Flow\n";
echo "----------------------\n";

// Test 1: User Registration
test('User registration creates new user', function() use ($db, &$createdUsers) {
    $email = 'integration_' . time() . '@example.com';
    
    // Validate input
    $v = new Validator();
    $v->required('name', 'Test User', 'নাম');
    $v->email('email', $email);
    $v->password('password', 'SecurePass123');
    $v->phone('phone', '01712345678');
    
    if ($v->fails()) {
        return 'Validation failed: ' . $v->getFirstError();
    }
    
    // Create user
    $userId = $db->table('users')->insert([
        'name' => 'Test User',
        'email' => $email,
        'password' => password_hash('SecurePass123', PASSWORD_DEFAULT),
        'phone' => '01712345678',
        'role' => 'patient',
        'status' => 'active',
        'created_at' => date('Y-m-d H:i:s')
    ]);
    
    if (!$userId) {
        return 'Failed to create user';
    }
    
    $createdUsers[] = $userId;
    
    // Verify user was created
    $user = $db->table('users')->find($userId);
    if (!$user) {
        return 'User not found after creation';
    }
    
    if ($user['email'] !== $email) {
        return 'Email mismatch';
    }
    
    return true;
});

// Test 2: Login with valid credentials
test('Login with valid credentials', function() use ($db, &$createdUsers) {
    if (empty($createdUsers)) {
        return 'No test user available';
    }
    
    $userId = $createdUsers[0];
    $user = $db->table('users')->find($userId);
    
    if (!$user) {
        return 'User not found';
    }
    
    // Verify password
    if (!password_verify('SecurePass123', $user['password'])) {
        return 'Password verification failed';
    }
    
    return true;
});

// Test 3: Login with invalid password
test('Login rejects invalid password', function() use ($db, &$createdUsers) {
    if (empty($createdUsers)) {
        return 'No test user available';
    }
    
    $userId = $createdUsers[0];
    $user = $db->table('users')->find($userId);
    
    if (!$user) {
        return 'User not found';
    }
    
    if (password_verify('WrongPassword', $user['password'])) {
        return 'Should reject wrong password';
    }
    
    return true;
});

echo "\nDoctor Search Flow\n";
echo "------------------\n";

// Test 4: Search for doctors
test('Search doctors returns results', function() use ($db) {
    $doctors = $db->table('doctors')
        ->select('doctors.*', 'users.name as doctor_name')
        ->join('users', 'doctors.user_id', '=', 'users.id')
        ->where('doctors.status', 'active')
        ->limit(10)
        ->get();
    
    // This test passes if query executes without error
    // Results may vary based on existing data
    return is_array($doctors) ? true : 'Expected array result';
});

// Test 5: Filter by specialization
test('Filter doctors by specialization', function() use ($db) {
    $specialization = 'Cardiology';
    
    $doctors = $db->table('doctors')
        ->where('specialization', $specialization)
        ->where('status', 'active')
        ->get();
    
    return is_array($doctors) ? true : 'Expected array result';
});

echo "\nAppointment Booking Flow\n";
echo "------------------------\n";

// Test 6: Create appointment
test('Create appointment', function() use ($db, &$createdUsers, &$createdAppointments) {
    if (empty($createdUsers)) {
        return 'No test user available';
    }
    
    $userId = $createdUsers[0];
    
    // Get first available doctor
    $doctor = $db->table('doctors')
        ->where('status', 'active')
        ->first();
    
    if (!$doctor) {
        return 'No doctor available for test';
    }
    
    $appointmentId = $db->table('appointments')->insert([
        'patient_id' => $userId,
        'doctor_id' => $doctor['id'],
        'hospital_id' => 1, // Default hospital
        'appointment_date' => date('Y-m-d', strtotime('+1 day')),
        'time_slot' => '10:00 AM',
        'status' => 'pending',
        'notes' => 'Integration test appointment',
        'created_at' => date('Y-m-d H:i:s')
    ]);
    
    if (!$appointmentId) {
        return 'Failed to create appointment';
    }
    
    $createdAppointments[] = $appointmentId;
    
    // Verify appointment
    $appointment = $db->table('appointments')->find($appointmentId);
    if (!$appointment) {
        return 'Appointment not found after creation';
    }
    
    return true;
});

// Test 7: Update appointment status
test('Update appointment status', function() use ($db, &$createdAppointments) {
    if (empty($createdAppointments)) {
        return 'No test appointment available';
    }
    
    $appointmentId = $createdAppointments[0];
    
    $affected = $db->table('appointments')
        ->where('id', $appointmentId)
        ->update(['status' => 'confirmed']);
    
    if ($affected !== 1) {
        return 'Failed to update appointment status';
    }
    
    $appointment = $db->table('appointments')->find($appointmentId);
    if ($appointment['status'] !== 'confirmed') {
        return 'Status not updated';
    }
    
    return true;
});

echo "\nHospital & Bed Flow\n";
echo "-------------------\n";

// Test 8: Check bed availability
test('Check bed availability', function() use ($db) {
    $beds = $db->table('beds')
        ->where('status', 'available')
        ->limit(10)
        ->get();
    
    return is_array($beds) ? true : 'Expected array result';
});

// Test 9: Book bed
test('Book available bed', function() use ($db, &$createdUsers) {
    if (empty($createdUsers)) {
        return 'No test user available';
    }
    
    $userId = $createdUsers[0];
    
    // Get available bed
    $bed = $db->table('beds')
        ->where('status', 'available')
        ->first();
    
    if (!$bed) {
        return 'No available bed for test';
    }
    
    $bookingId = $db->table('bed_bookings')->insert([
        'user_id' => $userId,
        'bed_id' => $bed['id'],
        'hospital_id' => $bed['hospital_id'],
        'branch_id' => $bed['branch_id'] ?? 1,
        'booking_date' => date('Y-m-d'),
        'check_in_date' => date('Y-m-d'),
        'status' => 'Pending',
        'created_at' => date('Y-m-d H:i:s')
    ]);
    
    if (!$bookingId) {
        return 'Failed to book bed';
    }
    
    // Update bed status
    $db->table('beds')
        ->where('id', $bed['id'])
        ->update(['status' => 'booked']);
    
    return true;
});

echo "\nAmbulance Booking Flow\n";
echo "----------------------\n";

// Test 10: Check ambulance availability
test('Check ambulance availability', function() use ($db) {
    $ambulances = $db->table('ambulances')
        ->where('status', 'available')
        ->get();
    
    return is_array($ambulances) ? true : 'Expected array result';
});

echo "\nLab Test Flow\n";
echo "-------------\n";

// Test 11: Get available lab tests
test('Get lab tests by category', function() use ($db) {
    $tests = $db->table('lab_tests')
        ->where('status', 'active')
        ->get();
    
    return is_array($tests) ? true : 'Expected array result';
});

echo "\nBlood Donor Flow\n";
echo "----------------\n";

// Test 12: Search blood donors
test('Search blood donors by blood group', function() use ($db) {
    $donors = $db->table('blood_donors')
        ->where('blood_group', 'A+')
        ->where('available', 1)
        ->get();
    
    return is_array($donors) ? true : 'Expected array result';
});

echo "\nCSRF Protection Flow\n";
echo "--------------------\n";

// Test 13: CSRF token generation
test('CSRF token generation', function() {
    $token = csrf_token();
    return !empty($token) ? true : 'Token generation failed';
});

// Test 14: CSRF token verification
test('CSRF token verification', function() {
    $token = csrf_token();
    $verified = csrf_verify($token);
    return $verified ? true : 'Token verification failed';
});

echo "\nModel Layer Flow\n";
echo "----------------\n";

// Test 15: Model factory
test('Model factory creates model instances', function() {
    $userModel = model('User');
    $doctorModel = model('Doctor');
    
    return ($userModel && $doctorModel) ? true : 'Model factory failed';
});

// Test 16: Model CRUD operations
test('Model CRUD operations', function() use ($db) {
    $userModel = model('User');
    
    // Create via model
    $email = 'model_test_' . time() . '@example.com';
    $userId = $userModel->create([
        'name' => 'Model Test User',
        'email' => $email,
        'created_at' => date('Y-m-d H:i:s')
    ]);
    
    if (!$userId) {
        return 'Model create failed';
    }
    
    // Read via model
    $user = $userModel->find($userId);
    if (!$user || $user['email'] !== $email) {
        return 'Model read failed';
    }
    
    // Update via model
    $updated = $userModel->update($userId, ['name' => 'Updated Name']);
    if (!$updated) {
        return 'Model update failed';
    }
    
    // Delete via model
    $deleted = $userModel->delete($userId);
    if (!$deleted) {
        return 'Model delete failed';
    }
    
    return true;
});

// Cleanup: Remove test data
echo "\nCleanup\n";
echo "-------\n";

test('Clean up test appointments', function() use ($db, &$createdAppointments) {
    foreach ($createdAppointments as $id) {
        $db->table('appointments')->where('id', $id)->delete();
    }
    $createdAppointments = [];
    return true;
});

test('Clean up test users', function() use ($db, &$createdUsers) {
    foreach ($createdUsers as $id) {
        $db->table('users')->where('id', $id)->delete();
    }
    $createdUsers = [];
    return true;
});

// Summary
$total = $passed + $failed;
echo "\n";
echo "============================\n";
echo "Results: {$passed}/{$total} integration tests passed\n";

if ($failed > 0) {
    echo "\n{$failed} test(s) failed.\n";
    exit(1);
}

echo "All integration tests passed! ✓\n";
exit(0);
