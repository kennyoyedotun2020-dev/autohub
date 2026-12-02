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
    exit('Invalid user action.');
}

$stmt = $conn->prepare('SELECT id, role, is_blocked FROM users WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$target = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$target) {
    http_response_code(404);
    exit('User not found.');
}

if ($action === 'block' || $action === 'unblock') {
    if ($action === 'block' && $id === $admin_user_id) {
        http_response_code(400);
        exit('You cannot block your own account while signed in.');
    }
    $blocked = $action === 'block' ? 1 : 0;
    if ($blocked === 1 && $target['role'] === 'admin') {
        $active_admins = $conn->query("SELECT COUNT(*) AS admin_count FROM users WHERE role = 'admin' AND is_blocked = 0")->fetch_assoc();
        if ((int) $active_admins['admin_count'] <= 1) {
            http_response_code(409);
            exit('The last active administrator cannot be blocked.');
        }
    }
    $stmt = $conn->prepare('UPDATE users SET is_blocked = ? WHERE id = ?');
    $stmt->bind_param('ii', $blocked, $id);
    $stmt->execute();
    $stmt->close();
} elseif ($action === 'delete') {
    if ($id === $admin_user_id) {
        http_response_code(400);
        exit('You cannot delete your own account while signed in.');
    }

    if ($target['role'] === 'admin' && (int) $target['is_blocked'] === 0) {
        $count = $conn->query("SELECT COUNT(*) AS admin_count FROM users WHERE role = 'admin' AND is_blocked = 0")->fetch_assoc();
        if ((int) $count['admin_count'] <= 1) {
            http_response_code(409);
            exit('The last active administrator account cannot be deleted.');
        }
    }
    $images_stmt = $conn->prepare('SELECT image FROM cars WHERE user_id = ? AND image <> ""');
    $images_stmt->bind_param('i', $id);
    $images_stmt->execute();
    $images_result = $images_stmt->get_result();
    $images = [];
    while ($image = $images_result->fetch_assoc()) {
        $images[] = basename($image['image']);
    }
    $images_stmt->close();
    $favorites_stmt = $conn->prepare('DELETE FROM favorites WHERE user_id = ?');
    $favorites_stmt->bind_param('i', $id);
    $favorites_stmt->execute();
    $favorites_stmt->close();
    $stmt = $conn->prepare('DELETE FROM users WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    foreach (array_unique($images) as $image_name) {
        $references_stmt = $conn->prepare('SELECT COUNT(*) AS image_references FROM cars WHERE image = ?');
        $references_stmt->bind_param('s', $image_name);
        $references_stmt->execute();
        $references = (int) $references_stmt->get_result()->fetch_assoc()['image_references'];
        $references_stmt->close();
        $image_path = __DIR__ . '/../uploads/' . $image_name;
        if ($references === 0 && is_file($image_path) && !unlink($image_path)) {
            error_log('Unable to remove unused car image after user deletion: ' . $image_path);
        }
    }
} elseif ($action === 'edit') {
    $fullname = $_POST['fullname'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $role = $_POST['role'] ?? '';
    if (!is_string($fullname) || !is_string($email) || !is_string($phone) || !is_string($role)) {
        http_response_code(400);
        exit('Invalid user fields.');
    }
    $fullname = trim($fullname);
    $email = trim($email);
    $phone = trim($phone);
    if ($fullname === '' || strlen($fullname) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100 || strlen($phone) > 20 || !in_array($role, ['buyer', 'seller', 'admin'], true)) {
        http_response_code(400);
        exit('Please provide valid user details and role.');
    }
    if ($id === $admin_user_id && $role !== 'admin') {
        http_response_code(400);
        exit('You cannot remove your own administrator role while signed in.');
    }
    if ($target['role'] === 'admin' && $role !== 'admin' && (int) $target['is_blocked'] === 0) {
        $count = $conn->query("SELECT COUNT(*) AS admin_count FROM users WHERE role = 'admin' AND is_blocked = 0")->fetch_assoc();
        if ((int) $count['admin_count'] <= 1) {
            http_response_code(409);
            exit('The last active administrator account cannot be demoted.');
        }
    }
    $stmt = $conn->prepare('UPDATE users SET fullname = ?, email = ?, phone = ?, role = ? WHERE id = ?');
    $stmt->bind_param('ssssi', $fullname, $email, $phone, $role, $id);
    try {
        $stmt->execute();
    } catch (mysqli_sql_exception $exception) {
        if ($exception->getCode() === 1062) {
            http_response_code(409);
            exit('That email address is already in use.');
        }
        throw $exception;
    }
    if ($id === $admin_user_id) {
        $_SESSION['fullname'] = $fullname;
        $_SESSION['role'] = $role;
    }
    $stmt->close();
} else {
    http_response_code(400);
    exit('Unknown user action.');
}

header('Location: users.php');
exit();
