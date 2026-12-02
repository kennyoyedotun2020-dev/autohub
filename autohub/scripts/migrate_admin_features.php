<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("Not found.\n");
}

require_once __DIR__ . '/../includes/config.php';

function get_columns(mysqli $conn, string $table): array
{
    $result = $conn->query("SHOW COLUMNS FROM `$table`");
    $columns = [];
    while ($column = $result->fetch_assoc()) {
        $columns[$column['Field']] = true;
    }

    return $columns;
}

$user_columns = get_columns($conn, 'users');
if (!isset($user_columns['is_blocked'])) {
    $conn->query('ALTER TABLE users ADD is_blocked TINYINT(1) NOT NULL DEFAULT 0');
    fwrite(STDOUT, "Added user blocking status.\n");
}
$conn->query("ALTER TABLE users MODIFY role ENUM('buyer', 'seller', 'admin') NOT NULL DEFAULT 'buyer'");

$car_columns = get_columns($conn, 'cars');
if (!isset($car_columns['featured'])) {
    $conn->query('ALTER TABLE cars ADD featured TINYINT(1) NOT NULL DEFAULT 0');
    fwrite(STDOUT, "Added featured listing flag.\n");
}
if (!isset($car_columns['created_at'])) {
    $conn->query('ALTER TABLE cars ADD created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');
    fwrite(STDOUT, "Added listing creation timestamp.\n");
}

$conn->query(
    "CREATE TABLE IF NOT EXISTS login_activity (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        user_id INT NULL,
        email VARCHAR(100) NOT NULL,
        outcome ENUM('success', 'failure', 'blocked') NOT NULL,
        attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_login_activity_attempted_at (attempted_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);
$conn->query(
    "CREATE TABLE IF NOT EXISTS listing_reports (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        car_id INT NOT NULL,
        reason VARCHAR(1000) NOT NULL,
        reporter_email VARCHAR(100) NULL,
        status ENUM('New', 'Reviewed') NOT NULL DEFAULT 'New',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_listing_reports_status_created (status, created_at),
        CONSTRAINT fk_listing_reports_car FOREIGN KEY (car_id)
            REFERENCES cars(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

fwrite(STDOUT, "Admin feature tables are ready.\n");
