<?php
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/config.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid car ID.');
}

$stmt = $conn->prepare(
    'SELECT cars.*, users.fullname AS seller_name
     FROM cars
     LEFT JOIN users ON users.id = cars.user_id
     WHERE cars.id = ? AND cars.moderation_status = "Approved" AND users.is_blocked = 0'
);
$stmt->bind_param('i', $id);
$stmt->execute();
$car = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$car) {
    http_response_code(404);
    exit('Car not found.');
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$car_name = e($car['brand'] . ' ' . $car['model']);
$form_csrf_token = e(csrf_token());
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $car_name; ?> | Car Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/site.css" rel="stylesheet">
</head>
<body>
<?php require __DIR__ . '/includes/site_nav.php'; ?>
<main class="container py-4">
    <div class="row g-4">
        <section class="col-lg-7">
            <?php if (!empty($car['image'])): ?>
                <img class="img-fluid rounded" src="uploads/<?php echo e(basename($car['image'])); ?>" alt="<?php echo $car_name; ?>">
            <?php endif; ?>
            <h1 class="mt-3"><?php echo $car_name; ?></h1>
            <p class="fs-3 fw-bold">₦<?php echo number_format((float) $car['price']); ?></p>
            <?php if ($car['status'] !== 'Available'): ?>
                <p><span class="badge text-bg-secondary"><?php echo e($car['status']); ?></span></p>
            <?php endif; ?>
            <dl class="row">
                <dt class="col-sm-4">Year</dt><dd class="col-sm-8"><?php echo (int) $car['year']; ?></dd>
                <dt class="col-sm-4">Mileage</dt><dd class="col-sm-8"><?php echo number_format((int) $car['mileage']); ?> km</dd>
                <dt class="col-sm-4">Category</dt><dd class="col-sm-8"><?php echo e($car['category'] ?? ''); ?></dd>
                <dt class="col-sm-4">Fuel</dt><dd class="col-sm-8"><?php echo e($car['fuel_type'] ?? ''); ?></dd>
                <dt class="col-sm-4">Transmission</dt><dd class="col-sm-8"><?php echo e($car['transmission'] ?? ''); ?></dd>
                <dt class="col-sm-4">Color</dt><dd class="col-sm-8"><?php echo e($car['color'] ?? ''); ?></dd>
                <dt class="col-sm-4">Location</dt><dd class="col-sm-8"><?php echo e($car['location'] ?? ''); ?></dd>
                <dt class="col-sm-4">Seller</dt><dd class="col-sm-8"><?php echo e($car['seller_name'] ?? ''); ?></dd>
            </dl>
            <h2>Description</h2>
            <p><?php echo nl2br(e($car['description'] ?? '')); ?></p>
        </section>
        <section class="col-lg-5">
            <div class="card">
                <div class="card-body">
                    <h2 class="h4">Contact Seller</h2>
                    <?php if (isset($_GET['reported'])): ?>
                        <div class="alert alert-success" role="status">Thanks. Your listing report was sent to the moderation team.</div>
                    <?php endif; ?>
                    <form action="contact_seller.php" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo $form_csrf_token; ?>">
                        <input type="hidden" name="car_id" value="<?php echo (int) $car['id']; ?>">
                        <div class="mb-3">
                            <label class="form-label" for="name">Your name</label>
                            <input class="form-control" id="name" name="name" maxlength="100" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="email">Your email</label>
                            <input class="form-control" type="email" id="email" name="email" maxlength="100" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="message">Message</label>
                            <textarea class="form-control" id="message" name="message" rows="4" maxlength="5000" required></textarea>
                        </div>
                        <button class="btn btn-success" type="submit">Send Message</button>
                    </form>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <form action="admin/favourite.php" method="POST" class="mt-3">
                            <input type="hidden" name="csrf_token" value="<?php echo $form_csrf_token; ?>">
                            <input type="hidden" name="car_id" value="<?php echo (int) $car['id']; ?>">
                            <button class="btn btn-outline-danger" type="submit">Save to favorites</button>
                        </form>
                    <?php endif; ?>
                    <hr>
                    <h3 class="h5">Report this listing</h3>
                    <form action="report_car.php" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo $form_csrf_token; ?>">
                        <input type="hidden" name="car_id" value="<?php echo (int) $car['id']; ?>">
                        <div class="mb-3">
                            <label class="form-label" for="report_reason">Reason</label>
                            <textarea class="form-control" id="report_reason" name="reason" rows="3" maxlength="1000" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="report_email">Email (optional)</label>
                            <input class="form-control" type="email" id="report_email" name="email" maxlength="100">
                        </div>
                        <button class="btn btn-outline-danger" type="submit">Report listing</button>
                    </form>
                </div>
            </div>
        </section>
    </div>
</main>
</body>
</html>
