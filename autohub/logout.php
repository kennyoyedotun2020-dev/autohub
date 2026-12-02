<?php
require_once __DIR__ . '/includes/security.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

verify_csrf_token();

$_SESSION = [];
$cookie_params = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires' => time() - 42000,
    'path' => $cookie_params['path'],
    'domain' => $cookie_params['domain'],
    'secure' => $cookie_params['secure'],
    'httponly' => $cookie_params['httponly'],
    'samesite' => $cookie_params['samesite'] ?? 'Lax',
]);
session_destroy();

header('Location: login.php');
exit();
?>