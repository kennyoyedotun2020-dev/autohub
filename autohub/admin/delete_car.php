<?php
require_once __DIR__ . '/../includes/security.php';
$current_user_id = require_login('../login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

verify_csrf_token();
require_once __DIR__ . '/../includes/config.php';

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid car ID.');
}

$stmt = $conn->prepare('SELECT user_id, image FROM cars WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$car = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$car) {
    http_response_code(404);
    exit('Car not found.');
}

if ((int) $car['user_id'] !== $current_user_id && ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('You can only delete your own car listings.');
}

if (($_SESSION['role'] ?? '') === 'admin') {
    $stmt = $conn->prepare('DELETE FROM cars WHERE id = ?');
    $stmt->bind_param('i', $id);
} else {
    $stmt = $conn->prepare('DELETE FROM cars WHERE id = ? AND user_id = ?');
    $stmt->bind_param('ii', $id, $current_user_id);
}
$stmt->execute();
$stmt->close();

if (!empty($car['image'])) {
    $image_name = basename($car['image']);
    $stmt = $conn->prepare('SELECT COUNT(*) AS image_references FROM cars WHERE image = ?');
    $stmt->bind_param('s', $image_name);
    $stmt->execute();
    $references = (int) $stmt->get_result()->fetch_assoc()['image_references'];
    $stmt->close();

    $image_path = __DIR__ . '/../uploads/' . $image_name;
    if ($references === 0 && is_file($image_path) && !unlink($image_path)) {
        error_log('Unable to remove unused car image: ' . $image_path);
    }
}

header('Location: ' . (($_SESSION['role'] ?? '') === 'admin' ? 'index.php' : 'my_cars.php'));
exit();
