<?php

require_once __DIR__ . '/../includes/security.php';
$user_id = require_login('../login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

verify_csrf_token();
require_once __DIR__ . '/../includes/config.php';

$car_id = filter_input(INPUT_POST, 'car_id', FILTER_VALIDATE_INT);
if (!$car_id || $car_id < 1) {
    http_response_code(400);
    exit('Invalid car ID.');
}

$stmt = $conn->prepare('SELECT id FROM cars WHERE id = ?');
$stmt->bind_param('i', $car_id);
$stmt->execute();
$car_exists = $stmt->get_result()->num_rows === 1;
$stmt->close();
if (!$car_exists) {
    http_response_code(404);
    exit('Car not found.');
}

$stmt = $conn->prepare('SELECT id FROM favorites WHERE user_id = ? AND car_id = ?');
$stmt->bind_param('ii', $user_id, $car_id);
$stmt->execute();
$already_favorited = $stmt->get_result()->num_rows > 0;
$stmt->close();

if (!$already_favorited) {
    $stmt = $conn->prepare('INSERT INTO favorites (user_id, car_id) VALUES (?, ?)');
    $stmt->bind_param('ii', $user_id, $car_id);
    $stmt->execute();
    $stmt->close();
}

header('Location: my_favorites.php');
exit();