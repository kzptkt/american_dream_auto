<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (!custom_requests_enabled()) {
    header('HTTP/1.1 404 Not Found');
    exit('Reference image not found');
}

if (!isset($_GET['id'])) {
    header('HTTP/1.1 400 Bad Request');
    exit('Invalid request ID');
}

// Extract request ID from ref_{id} format
$id = $_GET['id'];
if (strpos($id, 'ref_') === 0) {
    $requestId = (int)substr($id, 4);
} else {
    $requestId = (int)$id;
}

if (!$requestId) {
    header('HTTP/1.1 400 Bad Request');
    exit('Invalid request ID');
}

$conn = getDBConnection();
$stmt = $conn->prepare("SELECT reference_images, reference_images_type FROM custom_car_requests WHERE request_id = ?");
$stmt->bind_param("i", $requestId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('HTTP/1.1 404 Not Found');
    exit('Request not found');
}

$row = $result->fetch_assoc();
$imageData = $row['reference_images'];
$imageType = $row['reference_images_type'];

if (empty($imageData)) {
    header('HTTP/1.1 404 Not Found');
    exit('Reference image not found');
}

// Set appropriate headers
header('Content-Type: ' . $imageType);
header('Content-Length: ' . strlen($imageData));
header('Cache-Control: public, max-age=31536000'); // Cache for 1 year

// Output the image data
echo $imageData;

$stmt->close();
$conn->close();
?>
