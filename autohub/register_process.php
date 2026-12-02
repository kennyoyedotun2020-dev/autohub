<?php

require_once __DIR__ . '/includes/security.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
verify_csrf_token();

if (!isset($_POST['fullname'], $_POST['email'], $_POST['password']) || !is_string($_POST['fullname']) || !is_string($_POST['email']) || !is_string($_POST['password'])) {
    http_response_code(400);
    exit('Please complete the required registration fields.');
}

$fullname = trim($_POST['fullname']);
$email = trim($_POST['email']);
$phone = $_POST['phone'] ?? '';
if (!is_string($phone)) {
    http_response_code(400);
    exit('Invalid phone number.');
}
$phone = trim($phone);
$plain_password = $_POST['password'];

if ($fullname === '' || strlen($fullname) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100 || strlen($phone) > 20 || strlen($plain_password) < 8) {
    http_response_code(400);
    exit('Please provide valid details and a password of at least 8 characters.');
}

require_once __DIR__ . '/includes/config.php';

$password_hash = password_hash($plain_password, PASSWORD_DEFAULT);
$role = 'buyer';
$stmt = $conn->prepare('INSERT INTO users (fullname, email, phone, password, role) VALUES (?, ?, ?, ?, ?)');
$stmt->bind_param('sssss', $fullname, $email, $phone, $password_hash, $role);
try {
    $stmt->execute();
} catch (mysqli_sql_exception $exception) {
    error_log('Account registration failed: ' . $exception->getMessage());
    if ($exception->getCode() === 1062) {
        http_response_code(409);
        exit('An account with that email already exists.');
    }

    http_response_code(500);
    exit('Registration could not be completed.');
}
$stmt->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Account Created | Car Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/site.css" rel="stylesheet">
</head>
<body>
<?php require __DIR__ . '/includes/site_nav.php'; ?>
<main class="market-page">
    <section class="market-panel text-center">
        <div class="display-4 mb-3" aria-hidden="true">✓</div>
        <h1 class="market-page-title h2">Your account is ready</h1>
        <p class="text-secondary">Registration was successful. Log in to continue.</p>
        <a class="btn btn-yellow" href="login.php">Log in</a>
    </section>
</main>
</body>
</html>