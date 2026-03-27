<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('HTTP/1.1 400 Bad Request');
    exit('Invalid image ID');
}

$carId = (int) $_GET['id'];
$conn = getDBConnection();
$stmt = $conn->prepare('SELECT image FROM cars WHERE id = ?');
$stmt->bind_param('i', $carId);
$stmt->execute();
$result = $stmt->get_result();

$storedImage = null;
if ($result && $result->num_rows === 1) {
    $row = $result->fetch_assoc();
    $storedImage = $row['image'] ?? null;
}

$stmt->close();
$conn->close();

// $imagePath = car_image_file_path($storedImage);
$imagePath = $storedImage;

if (!is_file($imagePath)) {
    header('HTTP/1.1 404 Not Found');
    exit('Image not found');
}

$mimeType = mime_content_type($imagePath) ?: 'application/octet-stream';

header('Content-Type: ' . $mimeType);
header('Content-Length: ' . filesize($imagePath));
header('Cache-Control: public, max-age=86400');
readfile($imagePath);
