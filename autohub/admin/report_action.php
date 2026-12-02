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
if (!$id || $id < 1 || $action !== 'review') {
    http_response_code(400);
    exit('Invalid report action.');
}
$stmt = $conn->prepare("UPDATE listing_reports SET status = 'Reviewed' WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->close();
header('Location: reports.php');
exit();
