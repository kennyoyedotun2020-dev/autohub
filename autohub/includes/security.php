<?php

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $cookie_params = session_get_cookie_params();
    $cookie_params['httponly'] = true;
    $cookie_params['secure'] = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $cookie_params['samesite'] = 'Lax';
    session_set_cookie_params($cookie_params);
    session_start();
}

function require_login(string $login_path = 'login.php'): int
{
    start_secure_session();

    $user_id = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
    if ($user_id === false || $user_id === null || $user_id < 1) {
        header('Location: ' . $login_path);
        exit();
    }

    global $conn;
    require_once __DIR__ . '/config.php';
    $stmt = $conn->prepare('SELECT is_blocked, role, fullname FROM users WHERE id = ?');
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $user_status = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$user_status || (int) $user_status['is_blocked'] === 1) {
        $_SESSION = [];
        session_destroy();
        header('Location: ' . $login_path . '?blocked=1');
        exit();
    }

    $_SESSION['role'] = $user_status['role'];
    $_SESSION['fullname'] = $user_status['fullname'];
    return $user_id;
}

function csrf_token(): string
{
    start_secure_session();

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf_token(): void
{
    start_secure_session();

    $submitted_token = $_POST['csrf_token'] ?? '';
    $session_token = $_SESSION['csrf_token'] ?? '';
    if (!is_string($submitted_token) || !is_string($session_token) || $session_token === '' || !hash_equals($session_token, $submitted_token)) {
        http_response_code(403);
        exit('Invalid request token. Please try again.');
    }
}
