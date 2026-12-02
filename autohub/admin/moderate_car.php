<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

verify_csrf_token();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$action = $_POST['action'] ?? '';
if (!$id || $id < 1 || !is_string($action)) {
    http_response_code(400);
    exit('Invalid moderation request.');
}

if ($action === 'approve' || $action === 'reject') {
    $moderation_status = $action === 'approve' ? 'Approved' : 'Rejected';
    if ($action === 'reject') {
        $stmt = $conn->prepare("UPDATE cars SET moderation_status = ?, featured = 0 WHERE id = ?");
    } else {
        $stmt = $conn->prepare('UPDATE cars SET moderation_status = ? WHERE id = ?');
    }
    $stmt->bind_param('si', $moderation_status, $id);
} elseif ($action === 'status') {
    $status = $_POST['status'] ?? '';
    if (!is_string($status) || !in_array($status, ['Available', 'Sold', 'Reserved'], true)) {
        http_response_code(400);
        exit('Invalid listing status.');
    }

    $stmt = $conn->prepare('UPDATE cars SET status = ? WHERE id = ?');
    $stmt->bind_param('si', $status, $id);
} elseif ($action === 'feature') {
    $featured = filter_input(INPUT_POST, 'featured', FILTER_VALIDATE_INT);
    if ($featured !== 0 && $featured !== 1) {
        http_response_code(400);
        exit('Invalid featured listing value.');
    }
    $stmt = $conn->prepare("UPDATE cars SET featured = ? WHERE id = ? AND moderation_status = 'Approved'");
    $stmt->bind_param('ii', $featured, $id);
} else {
    http_response_code(400);
    exit('Invalid moderation action.');
}

$stmt->execute();
$affected_rows = $stmt->affected_rows;
$stmt->close();

if ($affected_rows === 0) {
    $check = $conn->prepare('SELECT id, moderation_status FROM cars WHERE id = ?');
    $check->bind_param('i', $id);
    $check->execute();
    $car_check = $check->get_result()->fetch_assoc();
    $check->close();

    if (!$car_check) {
        http_response_code(404);
        exit('Car listing not found.');
    }
    if ($action === 'feature' && $car_check['moderation_status'] !== 'Approved') {
        http_response_code(409);
        exit('Only approved listings can be featured.');
    }
}

header('Location: index.php');
exit();
