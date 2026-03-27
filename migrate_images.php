<?php
require_once __DIR__ . '/includes/bootstrap.php';

function column_exists(mysqli $conn, $tableName, $columnName) {
    $tableName = $conn->real_escape_string($tableName);
    $columnName = $conn->real_escape_string($columnName);
    $result = $conn->query("SHOW COLUMNS FROM `{$tableName}` LIKE '{$columnName}'");

    return $result && $result->num_rows > 0;
}

function save_blob_image_to_disk($carId, $imageData, $preferredMime = null) {
    $mimeType = $preferredMime;

    if (!$mimeType) {
        $imageInfo = @getimagesizefromstring($imageData);
        $mimeType = $imageInfo['mime'] ?? null;
    }

    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    $extension = $extensions[$mimeType] ?? 'jpg';

    ensure_car_uploads_directory();

    $filename = 'car-' . (int) $carId . '-migrated.' . $extension;
    $relativePath = car_uploads_relative_dir() . '/' . $filename;
    $targetPath = images_root_path() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);

    file_put_contents($targetPath, $imageData);

    return $relativePath;
}

try {
    $conn = getDBConnection();
    ensure_car_uploads_directory();

    $hasImageTypeColumn = column_exists($conn, 'cars', 'image_type');
    $columns = $hasImageTypeColumn ? 'id, image, image_type' : 'id, image';

    $result = $conn->query("SELECT {$columns} FROM cars ORDER BY id ASC");
    $migratedRows = [];

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $currentValue = $row['image'] ?? null;
            $newValue = null;

            if ($currentValue !== null && $currentValue !== '') {
                $existingPath = find_car_image_relative_path($currentValue);

                if ($existingPath !== null) {
                    $newValue = $existingPath;
                } elseif (@getimagesizefromstring($currentValue) !== false) {
                    $newValue = save_blob_image_to_disk($row['id'], $currentValue, $row['image_type'] ?? null);
                } else {
                    $normalized = normalize_car_image_reference($currentValue);
                    $newValue = $normalized ?: null;
                }
            }

            $migratedRows[] = [
                'id' => (int) $row['id'],
                'image' => $newValue,
            ];
        }

        $result->free();
    }

    $conn->query('ALTER TABLE cars MODIFY image VARCHAR(255) NULL');

    if ($hasImageTypeColumn) {
        $conn->query('ALTER TABLE cars DROP COLUMN image_type');
    }

    $updateStmt = $conn->prepare('UPDATE cars SET image = ? WHERE id = ?');
    foreach ($migratedRows as $row) {
        $updateStmt->bind_param('si', $row['image'], $row['id']);
        $updateStmt->execute();
    }
    $updateStmt->close();

    echo '<h1>Image Migration Complete!</h1>';
    echo '<p>The project now stores car image filenames/relative paths in the database and keeps actual files on disk in <code>images/</code>.</p>';
    echo '<p>Uploaded or migrated images are stored in <code>images/uploads/cars/</code>.</p>';
    echo '<p><a href="' . base_url('index.php') . '">Go to homepage</a></p>';
    echo '<p><a href="' . base_url('admin/cars.php') . '">Go to admin cars</a></p>';
} catch (Exception $e) {
    echo '<h1>Migration Error</h1>';
    echo '<p>Error: ' . e($e->getMessage()) . '</p>';
}
