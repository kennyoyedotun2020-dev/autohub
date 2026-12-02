<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/config.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid user ID.');
}

$stmt = $conn->prepare('SELECT id, fullname, email, phone, role FROM users WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$user) {
    http_response_code(404);
    exit('User not found.');
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit User | Car Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/site.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-dark market-dark"><div class="container"><a class="navbar-brand" href="index.php">Car Marketplace Admin</a><a class="btn btn-outline-light" href="users.php">Back to users</a></div></nav>
<main class="market-page">
    <section class="market-panel">
        <h1 class="market-page-title h2 mb-4">Edit user</h1>
        <form action="user_action.php" method="POST" class="row g-3">
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" value="<?php echo (int) $user['id']; ?>">
            <div class="col-md-6"><label class="form-label" for="fullname">Full name</label><input class="form-control" id="fullname" name="fullname" maxlength="100" value="<?php echo e($user['fullname']); ?>" required></div>
            <div class="col-md-6"><label class="form-label" for="email">Email</label><input class="form-control" type="email" id="email" name="email" maxlength="100" value="<?php echo e($user['email']); ?>" required></div>
            <div class="col-md-6"><label class="form-label" for="phone">Phone</label><input class="form-control" id="phone" name="phone" maxlength="20" value="<?php echo e($user['phone'] ?? ''); ?>"></div>
            <div class="col-md-6">
                <label class="form-label" for="role">Role</label>
                <select class="form-select" id="role" name="role" required>
                    <?php foreach (['buyer' => 'Buyer', 'seller' => 'Seller', 'admin' => 'Admin'] as $role => $label): ?>
                        <option value="<?php echo $role; ?>" <?php echo $user['role'] === $role ? 'selected' : ''; ?>><?php echo $label; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12"><button class="btn btn-yellow" type="submit">Save changes</button><a class="btn btn-outline-dark" href="users.php">Cancel</a></div>
        </form>
    </section>
</main>
</body>
</html>
