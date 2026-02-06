<?php
/**
 * Simple Test Runner for MediVerse
 * Run with: php tests/run_tests.php
 */

require_once __DIR__ . '/../includes/db_config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/Model.php';

echo "MediVerse Test Suite\n";
echo "====================\n\n";

$passed = 0;
$failed = 0;
$tests = [];

// Test helper
function test($name, $callback) {
    global $passed, $failed, $tests;
    try {
        $result = $callback();
        if ($result === true || $result === null) {
            echo "✓ {$name}\n";
            $passed++;
            $tests[$name] = 'PASS';
        } else {
            echo "✗ {$name}: {$result}\n";
            $failed++;
            $tests[$name] = 'FAIL: ' . $result;
        }
    } catch (Exception $e) {
        echo "✗ {$name}: {$e->getMessage()}\n";
        $failed++;
        $tests[$name] = 'ERROR: ' . $e->getMessage();
    }
}

function assert_equals($expected, $actual, $msg = '') {
    if ($expected !== $actual) {
        throw new Exception($msg ?: "Expected {$expected} but got {$actual}");
    }
    return true;
}

function assert_true($value, $msg = '') {
    if ($value !== true) {
        throw new Exception($msg ?: "Expected true but got " . var_export($value, true));
    }
    return true;
}

function assert_false($value, $msg = '') {
    if ($value !== false) {
        throw new Exception($msg ?: "Expected false but got " . var_export($value, true));
    }
    return true;
}

function assert_not_null($value, $msg = '') {
    if ($value === null) {
        throw new Exception($msg ?: "Expected not null");
    }
    return true;
}

function assert_count($expected, $array, $msg = '') {
    if (count($array) !== $expected) {
        throw new Exception($msg ?: "Expected {$expected} items but got " . count($array));
    }
    return true;
}

function assert_greater_than($expected, $value, $msg = '') {
    if ($value <= $expected) {
        throw new Exception($msg ?: "Expected {$value} to be greater than {$expected}");
    }
    return true;
}

// Initialize
$db = Database::getInstance();
$startTime = microtime(true);
$testUserId = null;

echo "Database Tests\n";
echo "--------------\n";

// Test 1: Connection
test('Database connection established', function() use ($db) {
    assert_not_null($db, 'Database should not be null');
    return true;
});

// Test 2: Insert
$tempEmail = 'test_' . time() . '@example.com';
test('Insert user returns ID', function() use ($db, $tempEmail, &$testUserId) {
    $testUserId = $db->table('users')->insert([
        'name' => 'Test User',
        'email' => $tempEmail,
        'password' => password_hash('test123', PASSWORD_DEFAULT),
        'role' => 'patient',
        'status' => 'active',
        'created_at' => date('Y-m-d H:i:s')
    ]);
    assert_greater_than(0, $testUserId, 'Should return positive ID');
    return true;
});

// Test 3: Find
test('Find user by ID', function() use ($db, $testUserId) {
    $user = $db->table('users')->find($testUserId);
    assert_not_null($user, 'User should be found');
    assert_equals($testUserId, $user['id'], 'ID should match');
    return true;
});

// Test 4: Where
test('Where clause returns results', function() use ($db, $testUserId) {
    $users = $db->table('users')->where('id', $testUserId)->get();
    assert_count(1, $users, 'Should find exactly one user');
    return true;
});

// Test 5: First
test('First returns single record', function() use ($db, $testUserId) {
    $user = $db->table('users')->where('id', $testUserId)->first();
    assert_not_null($user, 'Should return user');
    assert_equals($testUserId, $user['id'], 'ID should match');
    return true;
});

// Test 6: Exists
test('Exists returns true for existing record', function() use ($db, $testUserId) {
    $exists = $db->table('users')->where('id', $testUserId)->exists();
    assert_true($exists, 'Should exist');
    return true;
});

test('Exists returns false for non-existing record', function() use ($db) {
    $exists = $db->table('users')->where('id', 999999999)->exists();
    assert_false($exists, 'Should not exist');
    return true;
});

// Test 7: Count
test('Count returns number of records', function() use ($db) {
    $count = $db->table('users')->count();
    assert_greater_than(0, $count, 'Count should be greater than 0');
    return true;
});

// Test 8: Update
test('Update modifies record', function() use ($db, $testUserId) {
    $newName = 'Updated ' . time();
    $affected = $db->table('users')
        ->where('id', $testUserId)
        ->update(['name' => $newName]);
    assert_equals(1, $affected, 'Should affect 1 row');
    
    $user = $db->table('users')->find($testUserId);
    assert_equals($newName, $user['name'], 'Name should be updated');
    return true;
});

// Test 9: Order By
test('Order by works correctly', function() use ($db) {
    $users = $db->table('users')
        ->orderBy('id', 'DESC')
        ->limit(5)
        ->get();
    assert_greater_than(0, count($users), 'Should return users');
    return true;
});

// Test 10: Paginate
test('Pagination returns correct structure', function() use ($db) {
    $pagination = $db->table('users')->paginate(10, 1);
    assert_true(isset($pagination['data']), 'Should have data key');
    assert_true(isset($pagination['total']), 'Should have total key');
    assert_true(isset($pagination['current_page']), 'Should have current_page key');
    return true;
});

// Cleanup
test('Delete removes record', function() use ($db, $testUserId) {
    $deleted = $db->table('users')->where('id', $testUserId)->delete();
    assert_equals(1, $deleted, 'Should delete 1 row');
    
    $exists = $db->table('users')->where('id', $testUserId)->exists();
    assert_false($exists, 'User should not exist after delete');
    return true;
});

echo "\n";
echo "Validation Tests\n";
echo "----------------\n";
test('Email validation - valid email', function() {
    include_once __DIR__ . '/../includes/validation.php';
    $v = new Validator();
    $v->email('email', 'test@example.com');
    return $v->fails() ? 'Valid email rejected' : true;
});

test('Email validation - invalid email', function() {
    include_once __DIR__ . '/../includes/validation.php';
    $v = new Validator();
    $v->email('email', 'invalid-email');
    return $v->passes() ? 'Invalid email accepted' : true;
});

test('Required validation', function() {
    include_once __DIR__ . '/../includes/validation.php';
    $v = new Validator();
    $v->required('name', '', 'Name');
    return $v->fails() ? 'Empty required field rejected' : true;
});

test('Password strength validation', function() {
    include_once __DIR__ . '/../includes/validation.php';
    $v = new Validator();
    $v->password('password', '123');
    return $v->fails() ? 'Weak password rejected' : true;
});

// Summary
$totalTime = round(microtime(true) - $startTime, 2);
$total = $passed + $failed;

echo "\n";
echo "====================\n";
echo "Results: {$passed}/{$total} tests passed in {$totalTime}s\n";

if ($failed > 0) {
    echo "\nFailed tests:\n";
    foreach ($tests as $name => $status) {
        if (strpos($status, 'FAIL') === 0 || strpos($status, 'ERROR') === 0) {
            echo "  - {$name}: {$status}\n";
        }
    }
    exit(1);
}

echo "All tests passed! ✓\n";
exit(0);
