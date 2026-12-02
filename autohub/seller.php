<?php
require_once __DIR__ . '/includes/security.php';
start_secure_session();
require_once __DIR__ . '/includes/config.php';

$seller_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$seller_id || $seller_id < 1) {
    http_response_code(400);
    exit('Invalid seller ID.');
}

$seller_stmt = $conn->prepare('SELECT id, fullname FROM users WHERE id = ? AND is_blocked = 0');
$seller_stmt->bind_param('i', $seller_id);
$seller_stmt->execute();
$seller = $seller_stmt->get_result()->fetch_assoc();
$seller_stmt->close();
if (!$seller) {
    http_response_code(404);
    exit('Seller not found.');
}

$cars_stmt = $conn->prepare(
    "SELECT id, brand, model, image, year, price, status, featured
     FROM cars
     WHERE user_id = ? AND moderation_status = 'Approved'
     ORDER BY (featured = 1 AND status <> 'Sold') DESC, id DESC"
);
$cars_stmt->bind_param('i', $seller_id);
$cars_stmt->execute();
$cars = $cars_stmt->get_result();
$app_path = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$app_base = ($app_path === '' ? '' : $app_path) . '/';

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
    <title><?php echo e($seller['fullname']); ?> | Car Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/site.css" rel="stylesheet">
</head>
<body>
<?php require __DIR__ . '/includes/site_nav.php'; ?>
<main class="container py-5">
    <h1 class="market-page-title mb-4"><?php echo e($seller['fullname']); ?>’s listings</h1>
    <div class="row g-3">
        <?php if ($cars->num_rows === 0): ?><p class="text-secondary">This seller has no approved cars listed.</p><?php endif; ?>
        <?php while ($car = $cars->fetch_assoc()): ?>
            <div class="col-md-6 col-lg-4">
                <article class="card h-100 overflow-hidden">
                    <?php if (!empty($car['image'])): ?><img src="<?php echo e($app_base . 'uploads/' . basename($car['image'])); ?>" class="card-img-top" alt="<?php echo e($car['brand'] . ' ' . $car['model']); ?>" style="height:220px;object-fit:cover;"><?php endif; ?>
                    <div class="card-body">
                        <h2 class="h5"><?php echo e($car['brand'] . ' ' . $car['model']); ?></h2>
                        <p><?php echo (int) $car['year']; ?> · ₦<?php echo number_format((float) $car['price']); ?></p>
                        <a class="btn btn-outline-dark" href="<?php echo e($app_base); ?>car_details.php?id=<?php echo (int) $car['id']; ?>">View details</a>
                    </div>
                </article>
            </div>
        <?php endwhile; ?>
    </div>
</main>
</body>
</html>
