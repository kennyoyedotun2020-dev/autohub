<?php
require_once __DIR__ . '/includes/security.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
verify_csrf_token();

require_once __DIR__ . '/includes/config.php';

if (!isset($_POST['email'], $_POST['password']) || !is_string($_POST['email']) || !is_string($_POST['password'])) {
    http_response_code(400);
    exit('Please provide your email and password.');
}

$email = trim($_POST['email']);
$activity_email = substr($email, 0, 100);
$password = $_POST['password'];

$stmt = $conn->prepare('SELECT id, fullname, role, password, is_blocked FROM users WHERE email = ?');
$stmt->bind_param('s', $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($user && password_verify($password, $user['password']) && (int) $user['is_blocked'] !== 1) {
    $activity = $conn->prepare("INSERT INTO login_activity (user_id, email, outcome) VALUES (?, ?, 'success')");
    $activity->bind_param('is', $user['id'], $activity_email);
    $activity->execute();
    $activity->close();

    session_regenerate_id(true);
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['fullname'] = $user['fullname'];
    $_SESSION['role'] = $user['role'];

    if ($user['role'] === 'admin') {
        header('Location: admin/index.php');
    } else {
        header('Location: dashboard.php');
    }
    exit();
}

$outcome = $user && (int) $user['is_blocked'] === 1 ? 'blocked' : 'failure';
if ($user) {
    $activity_user_id = (int) $user['id'];
    $activity = $conn->prepare('INSERT INTO login_activity (user_id, email, outcome) VALUES (?, ?, ?)');
    $activity->bind_param('iss', $activity_user_id, $activity_email, $outcome);
} else {
    $activity = $conn->prepare('INSERT INTO login_activity (user_id, email, outcome) VALUES (NULL, ?, ?)');
    $activity->bind_param('ss', $activity_email, $outcome);
}
$activity->execute();
$activity->close();

http_response_code(401);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Failed | Car Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/site.css" rel="stylesheet">
</head>
<body>
<?php require __DIR__ . '/includes/site_nav.php'; ?>
<main class="market-page">
    <section class="market-panel text-center">
        <h1 class="market-page-title h2">Unable to log in</h1>
        <p class="text-secondary">The email or password is incorrect. Please try again.</p>
        <a class="btn btn-yellow" href="login.php">Return to login</a>
    </section>
</main>
</body>
</html>