<?php
session_start();
require_once '../includes/db_config.php';

// Check if user is logged in as driver
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'AmbulanceDriver') {
    http_response_code(403);
    die("অননুমোদিত অ্যাক্সেস!");
}

$user_id = $_SESSION['user_id'];
$doc_type = $_GET['type'] ?? '';

// Validate document type
if (!in_array($doc_type, ['license', 'vehicle'])) {
    http_response_code(400);
    die("অবৈধ ডকুমেন্ট টাইপ!");
}

// Get driver's own documents only
$stmt = $conn->prepare("
    SELECT license_document, vehicle_document 
    FROM ambulance_drivers 
    WHERE user_id = ? AND deleted_at IS NULL
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$driver = $stmt->get_result()->fetch_assoc();

if (!$driver) {
    http_response_code(404);
    die("ড্রাইভার পাওয়া যায়নি!");
}

// Get the correct document path
$doc_path = '';
if ($doc_type === 'license') {
    $doc_path = $driver['license_document'];
} elseif ($doc_type === 'vehicle') {
    $doc_path = $driver['vehicle_document'];
}

if (empty($doc_path)) {
    http_response_code(404);
    die("ডকুমেন্ট পাওয়া যায়নি!");
}

// Build full path
if (strpos($doc_path, 'uploads/') !== 0) {
    $doc_path = 'uploads/driver_docs/' . $doc_path;
}

$full_path = '../' . $doc_path;

// Check if file exists
if (!file_exists($full_path)) {
    http_response_code(404);
    die("ফাইল পাওয়া যায়নি!");
}

// Get file info
$file_info = pathinfo($full_path);
$extension = strtolower($file_info['extension']);

// Set content type based on file extension
$content_types = [
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'gif' => 'image/gif',
    'webp' => 'image/webp',
    'pdf' => 'application/pdf'
];

$content_type = $content_types[$extension] ?? 'application/octet-stream';

// Output the file
header('Content-Type: ' . $content_type);
header('Content-Length: ' . filesize($full_path));
header('Cache-Control: private, max-age=3600');

// For images, display inline. For PDF, can be viewed in browser
header('Content-Disposition: inline; filename="' . $file_info['basename'] . '"');

readfile($full_path);
exit;
