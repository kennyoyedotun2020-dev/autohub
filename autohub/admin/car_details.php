<?php
require_once __DIR__ . '/../includes/security.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid car ID.');
}

header('Location: ../car_details.php?id=' . $id);
exit();
