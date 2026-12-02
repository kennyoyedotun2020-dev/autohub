<?php
require_once __DIR__ . '/../includes/security.php';
$user_id = require_login('../login.php');
require_once __DIR__ . '/../includes/config.php';

$stmt = $conn->prepare(
    'SELECT cars.id, cars.brand, cars.model, cars.price
     FROM favorites
     JOIN cars ON favorites.car_id = cars.id
     JOIN users ON users.id = cars.user_id
     WHERE favorites.user_id = ? AND cars.moderation_status = "Approved" AND users.is_blocked = 0'
);
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Favorites</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/site.css" rel="stylesheet">
</head>
<body>
<?php
$site_nav_base = '../';
require __DIR__ . '/../includes/site_nav.php';
?>
<main class="market-page">
<section class="market-panel">
<h1 class="market-page-title mb-4">My Favorites</h1>

<?php if ($result->num_rows === 0): ?>
    <div class="text-center text-secondary py-5">
        <p class="fs-5">You have not saved any cars yet.</p>
        <a class="btn btn-yellow" href="../index.php">Browse cars</a>
    </div>
<?php endif; ?>
<?php while($car = $result->fetch_assoc()): ?>

<article class="card mb-3">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h2 class="h5 fw-bold mb-1"><?php echo htmlspecialchars($car['brand'] . ' ' . $car['model'], ENT_QUOTES, 'UTF-8'); ?></h2>
            <p class="mb-0">₦<?php echo number_format($car['price']); ?></p>
        </div>
        <a class="btn btn-outline-dark" href="../car_details.php?id=<?php echo (int) $car['id']; ?>">View details</a>
    </div>
</article>

<?php endwhile; ?>
</main>
</body>
</html>
<?php $stmt->close(); ?>