<?php
require_once __DIR__ . '/includes/security.php';
start_secure_session();
require_once __DIR__ . '/includes/config.php';

$stmt = $conn->prepare(
    "SELECT users.id, users.fullname, COUNT(cars.id) AS listing_count
     FROM users
     JOIN cars ON cars.user_id = users.id
     WHERE users.is_blocked = 0 AND cars.moderation_status = 'Approved'
     GROUP BY users.id, users.fullname
     ORDER BY listing_count DESC, users.fullname"
);
$stmt->execute();
$sellers = $stmt->get_result();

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
    <title>Sellers | Car Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/site.css" rel="stylesheet">
</head>
<body>
<?php require __DIR__ . '/includes/site_nav.php'; ?>
<main class="container py-5">
    <h1 class="market-page-title mb-4">Sellers</h1>
    <?php if ($sellers->num_rows === 0): ?>
        <p class="text-secondary">No approved seller listings are available right now.</p>
    <?php else: ?>
        <div class="row g-3">
            <?php while ($seller = $sellers->fetch_assoc()): ?>
                <div class="col-md-6 col-lg-4">
                    <article class="card h-100">
                        <div class="card-body">
                            <h2 class="h5"><?php echo e($seller['fullname']); ?></h2>
                            <p class="text-secondary"><?php echo (int) $seller['listing_count']; ?> approved listing(s)</p>
                            <a class="btn btn-outline-dark" href="<?php echo e($site_nav_base . 'sellers/' . (int) $seller['id']); ?>">View listings</a>
                        </div>
                    </article>
                </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>
</main>
</body>
</html>
