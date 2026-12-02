<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("Not found.\n");
}

if ($argc !== 2 || in_array($argv[1], ['-h', '--help'], true)) {
    fwrite(STDERR, "Usage: php scripts/promote_admin.php user@example.com\n");
    fwrite(STDERR, "The email must belong to an existing registered account.\n");
    exit($argc === 2 ? 0 : 2);
}

$email = trim($argv[1]);
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
    fwrite(STDERR, "kennyoyedotun2020@gmail.com.\n");
    exit(2);
}

require_once __DIR__ . '/../includes/config.php';

$stmt = $conn->prepare('SELECT id, role FROM users WHERE email = ?');
$stmt->bind_param('s', $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    fwrite(STDERR, "No registered account was found for that email. Register the account first, then retry.\n");
    exit(1);
}

if ($user['role'] === 'admin') {
    fwrite(STDOUT, "This account already has admin access.\n");
    exit(0);
}

fwrite(STDOUT, "Promote the existing account to admin? Type PROMOTE to confirm: ");
$confirmation = trim((string) fgets(STDIN));
if ($confirmation !== 'PROMOTE') {
    fwrite(STDOUT, "No changes made.\n");
    exit(0);
}

$user_id = (int) $user['id'];
$stmt = $conn->prepare("UPDATE users SET role = 'admin' WHERE id = ?");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$stmt->close();

fwrite(STDOUT, "Admin access granted. The user can now sign in at /car-marketplace/login.php.\n");
