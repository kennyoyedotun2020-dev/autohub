<?php
require_once __DIR__ . '/../includes/security.php';
$current_user_id = require_login('../login.php');
require_once __DIR__ . '/../includes/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

verify_csrf_token();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$year = filter_input(INPUT_POST, 'year', FILTER_VALIDATE_INT);
$mileage = filter_input(INPUT_POST, 'mileage', FILTER_VALIDATE_INT);
$price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);

$title = isset($_POST['title']) && is_string($_POST['title']) ? trim($_POST['title']) : '';
$brand = isset($_POST['brand']) && is_string($_POST['brand']) ? trim($_POST['brand']) : '';
$model = isset($_POST['model']) && is_string($_POST['model']) ? trim($_POST['model']) : '';
$condition_type = isset($_POST['condition_type']) && is_string($_POST['condition_type']) ? trim($_POST['condition_type']) : '';
$fuel_type = isset($_POST['fuel_type']) && is_string($_POST['fuel_type']) ? trim($_POST['fuel_type']) : '';
$transmission = isset($_POST['transmission']) && is_string($_POST['transmission']) ? trim($_POST['transmission']) : '';
$color = isset($_POST['color']) && is_string($_POST['color']) ? trim($_POST['color']) : '';
$location = isset($_POST['location']) && is_string($_POST['location']) ? trim($_POST['location']) : '';
$description = isset($_POST['description']) && is_string($_POST['description']) ? trim($_POST['description']) : '';
$status = $_POST['status'] ?? '';
$moderation_status = $_POST['moderation_status'] ?? '';

if (!$id || $id < 1 || $title === '' || $brand === '' || $model === '' || !in_array($condition_type, ['New', 'Used'], true) || $year === false || $year < 1886 || $year > (int) date('Y') + 1 || $mileage === false || $mileage < 0 || $price === false || $price < 0) {
    http_response_code(400);
    exit('Please provide valid car information.');
}

if (($_SESSION['role'] ?? '') === 'admin') {
    if (!is_string($status) || !in_array($status, ['Available', 'Sold', 'Reserved'], true) || !is_string($moderation_status) || !in_array($moderation_status, ['Pending', 'Approved', 'Rejected'], true)) {
        http_response_code(400);
        exit('Please select valid listing and approval statuses.');
    }

    $stmt = $conn->prepare(
        'UPDATE cars
         SET title = ?, brand = ?, model = ?, condition_type = ?, year = ?, mileage = ?, fuel_type = ?, transmission = ?, color = ?, price = ?, location = ?, description = ?, status = ?, moderation_status = ?
         WHERE id = ?'
    );
    $stmt->bind_param(
        'ssssiisssdssssi',
        $title,
        $brand,
        $model,
        $condition_type,
        $year,
        $mileage,
        $fuel_type,
        $transmission,
        $color,
        $price,
        $location,
        $description,
        $status,
        $moderation_status,
        $id
    );
} else {
    $stmt = $conn->prepare(
        'UPDATE cars
         SET title = ?, brand = ?, model = ?, condition_type = ?, year = ?, mileage = ?, fuel_type = ?, transmission = ?, color = ?, price = ?, location = ?, description = ?, moderation_status = "Pending"
         WHERE id = ? AND user_id = ?'
    );
    $stmt->bind_param(
        'ssssiisssdssii',
        $title,
        $brand,
        $model,
        $condition_type,
        $year,
        $mileage,
        $fuel_type,
        $transmission,
        $color,
        $price,
        $location,
        $description,
        $id,
        $current_user_id
    );
}
$stmt->execute();
$updated = $stmt->affected_rows;
$stmt->close();

if ($updated === 0) {
    $check = $conn->prepare('SELECT id FROM cars WHERE id = ? AND user_id = ?');
    $check->bind_param('ii', $id, $current_user_id);
    $check->execute();
    $owned_car_exists = $check->get_result()->num_rows === 1;
    $check->close();
    if (!$owned_car_exists && ($_SESSION['role'] ?? '') !== 'admin') {
        http_response_code(404);
        exit('Car not found or you do not own this listing.');
    }
}

header('Location: ' . (($_SESSION['role'] ?? '') === 'admin' ? 'index.php' : 'my_cars.php'));
exit();
