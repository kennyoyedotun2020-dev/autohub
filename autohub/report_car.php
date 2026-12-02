<?php
require_once __DIR__ . '/includes/security.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Please submit the report from a car details page.');
}
verify_csrf_token();
require_once __DIR__ . '/includes/config.php';

$car_id = filter_input(INPUT_POST, 'car_id', FILTER_VALIDATE_INT);
$reason = $_POST['reason'] ?? '';
$email = $_POST['email'] ?? '';
if (!$car_id || $car_id < 1 || !is_string($reason) || !is_string($email)) {
    http_response_code(400);
    exit('Please provide a valid report.');
}
$reason = trim($reason);
$email = trim($email);
if ($reason === '' || strlen($reason) > 1000 || ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100))) {
    http_response_code(400);
    exit('Please provide a valid report reason and optional email address.');
}

$stmt = $conn->prepare(
    "SELECT cars.id
     FROM cars
     JOIN users ON users.id = cars.user_id
     WHERE cars.id = ? AND cars.moderation_status = 'Approved' AND users.is_blocked = 0"
);
$stmt->bind_param('i', $car_id);
$stmt->execute();
$car_exists = $stmt->get_result()->num_rows === 1;
$stmt->close();
if (!$car_exists) {
    http_response_code(404);
    exit('Car listing not found.');
}

$stmt = $conn->prepare('INSERT INTO listing_reports (car_id, reason, reporter_email) VALUES (?, ?, ?)');
$stmt->bind_param('iss', $car_id, $reason, $email);
$stmt->execute();
$stmt->close();
header('Location: car_details.php?id=' . $car_id . '&reported=1');
exit();
