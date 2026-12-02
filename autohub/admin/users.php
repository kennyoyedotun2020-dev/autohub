<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/config.php';

$users_stmt = $conn->prepare('SELECT id, fullname, email, phone, role, is_blocked FROM users ORDER BY id DESC');
$users_stmt->execute();
$users = $users_stmt->get_result();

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
    <title>Manage Users | Car Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/site.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-dark market-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php"><span class="market-brand-mark" aria-hidden="true">⌁</span>Car Marketplace Admin</a>
        <a class="btn btn-outline-light" href="index.php">Dashboard</a>
    </div>
</nav>
<main class="container py-4">
    <h1 class="market-page-title mb-4">Manage Users</h1>
    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle">
            <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Account</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if ($users->num_rows === 0): ?>
                <tr><td colspan="7" class="text-center">No users found.</td></tr>
            <?php endif; ?>
            <?php while ($user = $users->fetch_assoc()): ?>
                <tr>
                    <td><?php echo (int) $user['id']; ?></td>
                    <td><?php echo e($user['fullname']); ?></td>
                    <td><?php echo e($user['email']); ?></td>
                    <td><?php echo e($user['phone'] ?? ''); ?></td>
                    <td><?php echo e(ucfirst($user['role'])); ?></td>
                    <td><span class="badge <?php echo (int) $user['is_blocked'] === 1 ? 'text-bg-danger' : 'text-bg-success'; ?>"><?php echo (int) $user['is_blocked'] === 1 ? 'Blocked' : 'Active'; ?></span></td>
                    <td class="text-nowrap">
                        <a class="btn btn-warning btn-sm" href="edit_user.php?id=<?php echo (int) $user['id']; ?>">Edit</a>
                        <form action="user_action.php" method="POST" class="d-inline">
                            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                            <input type="hidden" name="id" value="<?php echo (int) $user['id']; ?>">
                            <input type="hidden" name="action" value="<?php echo (int) $user['is_blocked'] === 1 ? 'unblock' : 'block'; ?>">
                            <button class="btn btn-outline-dark btn-sm" type="submit"><?php echo (int) $user['is_blocked'] === 1 ? 'Unblock' : 'Block'; ?></button>
                        </form>
                        <?php if ((int) $user['id'] !== $admin_user_id): ?>
                            <form action="user_action.php" method="POST" class="d-inline" onsubmit="return confirm('Delete this user and all of their car listings? This cannot be undone.');">
                                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                <input type="hidden" name="id" value="<?php echo (int) $user['id']; ?>">
                                <input type="hidden" name="action" value="delete">
                                <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</main>
</body>
</html>
