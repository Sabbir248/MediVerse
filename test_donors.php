<?php
// Debug test script for donor search
error_reporting(E_ALL);
ini_set('display_errors', 1);

include_once('includes/db_config.php');

echo "<h2>Donor Search Debug</h2>";

// 1. Check total donors in DB (with different availability conditions)
echo "<h3>1. Checking total donors with different conditions:</h3>";

$queries = [
    "All users with is_donor=1" => "SELECT COUNT(*) as total FROM users WHERE is_donor = 1",
    "Donors with availability='Available'" => "SELECT COUNT(*) as total FROM users WHERE is_donor = 1 AND donor_availability = 'Available'",
    "Donors with empty availability" => "SELECT COUNT(*) as total FROM users WHERE is_donor = 1 AND donor_availability = ''",
    "Donors with availability='Available' OR empty" => "SELECT COUNT(*) as total FROM users WHERE is_donor = 1 AND (donor_availability = 'Available' OR donor_availability = '')",
    "Active donors with is_active=1" => "SELECT COUNT(*) as total FROM users WHERE is_donor = 1 AND is_active = 1 AND deleted_at IS NULL",
];

echo "<ul>";
foreach ($queries as $desc => $sql) {
    $result = $conn->query($sql);
    $data = $result->fetch_assoc();
    echo "<li><strong>$desc:</strong> " . $data['total'] . "</li>";
}
echo "</ul>";

// 2. List all donors with their details
echo "<h3>2. All donors in database:</h3>";
$sql = "SELECT id, full_name, blood_group, is_donor, donor_availability, division_id, district_id, is_active, deleted_at 
        FROM users WHERE is_donor = 1";
$result = $conn->query($sql);

echo "<table border='1' cellpadding='5'>";
echo "<tr><th>ID</th><th>Name</th><th>Blood</th><th>is_donor</th><th>availability</th><th>division_id</th><th>district_id</th><th>is_active</th><th>deleted_at</th></tr>";
while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row['id'] . "</td>";
    echo "<td>" . htmlspecialchars($row['full_name']) . "</td>";
    echo "<td>" . $row['blood_group'] . "</td>";
    echo "<td>" . $row['is_donor'] . "</td>";
    echo "<td>'" . $row['donor_availability'] . "'</td>";
    echo "<td>" . ($row['division_id'] ?? 'NULL') . "</td>";
    echo "<td>" . ($row['district_id'] ?? 'NULL') . "</td>";
    echo "<td>" . $row['is_active'] . "</td>";
    echo "<td>" . ($row['deleted_at'] ?? 'NULL') . "</td>";
    echo "</tr>";
}
echo "</table>";

// 3. Show divisions and districts mapping
echo "<h3>3. Divisions available:</h3>";
$result = $conn->query("SELECT * FROM divisions ORDER BY id");
echo "<ul>";
while ($row = $result->fetch_assoc()) {
    echo "<li>ID: " . $row['id'] . " - " . $row['name'] . "</li>";
}
echo "</ul>";

// 4. Test the exact query we're using (simulating B+, division 5, district 2)
echo "<h3>4. Testing query with B+, Barisal division (id=5), Barishal district (id=2):</h3>";

$blood_group = 'B+';
$division_id = 5; // Barisal
$district_id = 2; // Barishal

$sql = "SELECT u.full_name, u.phone, u.blood_group, 
        COALESCE(d.name, 'Unknown') as district_name, 
        u.last_donation_date,
        u.division_id as user_division_id,
        u.district_id as user_district_id,
        d.division_id as district_division_id
        FROM users u
        LEFT JOIN districts d ON u.district_id = d.id
        WHERE u.is_donor = 1
          AND (u.donor_availability = 'Available' OR u.donor_availability = '')
          AND u.is_active = 1
          AND u.deleted_at IS NULL
          AND u.blood_group = ?
          AND u.district_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("si", $blood_group, $district_id);
$stmt->execute();
$result = $stmt->get_result();

echo "<p>Query returned: " . $result->num_rows . " results</p>";

if ($result->num_rows > 0) {
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Name</th><th>Phone</th><th>Blood</th><th>District</th><th>User Div ID</th><th>User Dist ID</th><th>District's Div ID</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['full_name']) . "</td>";
        echo "<td>" . $row['phone'] . "</td>";
        echo "<td>" . $row['blood_group'] . "</td>";
        echo "<td>" . $row['district_name'] . "</td>";
        echo "<td>" . ($row['user_division_id'] ?? 'NULL') . "</td>";
        echo "<td>" . ($row['user_district_id'] ?? 'NULL') . "</td>";
        echo "<td>" . ($row['district_division_id'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// 5. Test with just blood group filter
echo "<h3>5. Testing query with just B+ blood group (no location filter):</h3>";

$sql = "SELECT u.full_name, u.phone, u.blood_group, u.donor_availability, u.division_id, u.district_id
        FROM users u
        WHERE u.is_donor = 1
          AND (u.donor_availability = 'Available' OR u.donor_availability = '')
          AND u.is_active = 1
          AND u.deleted_at IS NULL
          AND u.blood_group = 'B+'";

$result = $conn->query($sql);
echo "<p>Query returned: " . $result->num_rows . " results</p>";

if ($result->num_rows > 0) {
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Name</th><th>Phone</th><th>Blood</th><th>Availability</th><th>Division ID</th><th>District ID</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['full_name']) . "</td>";
        echo "<td>" . $row['phone'] . "</td>";
        echo "<td>" . $row['blood_group'] . "</td>";
        echo "<td>'" . $row['donor_availability'] . "'</td>";
        echo "<td>" . ($row['division_id'] ?? 'NULL') . "</td>";
        echo "<td>" . ($row['district_id'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

$conn->close();
?>
