<?php
require_once __DIR__ . '/includes/security.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Please submit the contact form from a car details page.');
}

verify_csrf_token();
require_once __DIR__ . '/includes/config.php';

$car_id = filter_input(INPUT_POST, 'car_id', FILTER_VALIDATE_INT);
$name = isset($_POST['name']) && is_string($_POST['name']) ? trim($_POST['name']) : '';
$email = isset($_POST['email']) && is_string($_POST['email']) ? trim($_POST['email']) : '';
$message = isset($_POST['message']) && is_string($_POST['message']) ? trim($_POST['message']) : '';

if (!$car_id || $car_id < 1 || $name === '' || strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100 || $message === '' || strlen($message) > 5000) {
    http_response_code(400);
    exit('Please provide a valid name, email, and message.');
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
    exit('Car not found.');
}

$stmt = $conn->prepare('INSERT INTO enquiries (car_id, buyer_name, buyer_email, message) VALUES (?, ?, ?, ?)');
$stmt->bind_param('isss', $car_id, $name, $email, $message);
$stmt->execute();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Message Sent | Car Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/site.css" rel="stylesheet">
</head>
<body>
<?php require __DIR__ . '/includes/site_nav.php'; ?>
<main class="market-page">
    <section class="market-panel text-center">
        <div class="display-4 mb-3" aria-hidden="true">✓</div>
        <h1 class="market-page-title h2">Message received</h1>
        <p class="text-secondary">Your inquiry has been recorded and is available to marketplace administrators.</p>
        <a class="btn btn-yellow" href="car_details.php?id=<?php echo (int) $car_id; ?>">Return to car details</a>
    </section>
</main>
</body>
</html>
