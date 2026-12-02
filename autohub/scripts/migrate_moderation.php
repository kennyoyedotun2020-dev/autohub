<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("Not found.\n");
}

require_once __DIR__ . '/../includes/config.php';

$columns = [];
$result = $conn->query('SHOW COLUMNS FROM cars');
while ($column = $result->fetch_assoc()) {
    $columns[$column['Field']] = $column;
}

if (!isset($columns['status'])) {
    fwrite(STDERR, "The cars table has no status column; migration stopped.\n");
    exit(1);
}

$status_type = strtolower($columns['status']['Type']);
if (strpos($status_type, "'reserved'") === false) {
    $conn->query("ALTER TABLE cars MODIFY status ENUM('Available', 'Sold', 'Reserved') NOT NULL DEFAULT 'Available'");
    fwrite(STDOUT, "Added Reserved to car statuses.\n");
} else {
    fwrite(STDOUT, "Car statuses already support Reserved.\n");
}

if (!isset($columns['moderation_status'])) {
    $conn->query(
        "ALTER TABLE cars
         ADD moderation_status ENUM('Pending', 'Approved', 'Rejected')
         NOT NULL DEFAULT 'Approved'"
    );
    fwrite(STDOUT, "Added moderation status; existing listings remain approved.\n");
} else {
    fwrite(STDOUT, "Moderation status already exists.\n");
}
