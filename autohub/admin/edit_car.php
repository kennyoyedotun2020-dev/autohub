<?php
require_once __DIR__ . '/../includes/security.php';
$current_user_id = require_login('../login.php');
require_once __DIR__ . '/../includes/config.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid car ID.');
}

$stmt = $conn->prepare('SELECT id, user_id, title, brand, model, condition_type, year, mileage, fuel_type, transmission, color, price, location, description, status, moderation_status FROM cars WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$car = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$car) {
    http_response_code(404);
    exit('Car not found.');
}

if ((int) $car['user_id'] !== $current_user_id && ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('You can only edit your own car listings.');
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
    <title>Edit Car | Car Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/site.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-dark market-dark">
    <div class="container">
        <a class="navbar-brand" href="../index.php"><span class="market-brand-mark" aria-hidden="true">⌁</span>Car Marketplace</a>
        <a class="btn btn-outline-light" href="<?php echo ($_SESSION['role'] ?? '') === 'admin' ? 'index.php' : 'my_cars.php'; ?>"><?php echo ($_SESSION['role'] ?? '') === 'admin' ? 'Admin dashboard' : 'My Cars'; ?></a>
    </div>
</nav>
<main class="market-page">
    <section class="market-panel">
    <p class="text-uppercase small fw-bold text-secondary mb-2"><?php echo ($_SESSION['role'] ?? '') === 'admin' ? 'Administration' : 'Seller space'; ?></p>
    <h1 class="market-page-title h2 mb-4">Edit car listing</h1>
    <form action="update_car.php" method="POST" class="row g-3">
        <input type="hidden" name="id" value="<?php echo (int) $car['id']; ?>">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
            <div class="col-md-6">
                <label class="form-label" for="status">Listing status</label>
                <select class="form-select" id="status" name="status">
                    <?php foreach (['Available', 'Sold', 'Reserved'] as $status_option): ?>
                        <option value="<?php echo $status_option; ?>" <?php echo $car['status'] === $status_option ? 'selected' : ''; ?>><?php echo $status_option; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="moderation_status">Approval status</label>
                <select class="form-select" id="moderation_status" name="moderation_status">
                    <?php foreach (['Pending', 'Approved', 'Rejected'] as $approval_option): ?>
                        <option value="<?php echo $approval_option; ?>" <?php echo $car['moderation_status'] === $approval_option ? 'selected' : ''; ?>><?php echo $approval_option; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        <div class="col-md-6">
            <label class="form-label" for="title">Title</label>
            <input class="form-control" id="title" name="title" value="<?php echo e($car['title']); ?>" required>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="brand">Brand</label>
            <input class="form-control" id="brand" name="brand" value="<?php echo e($car['brand']); ?>" required>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="model">Model</label>
            <input class="form-control" id="model" name="model" value="<?php echo e($car['model']); ?>" required>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="condition_type">Vehicle condition</label>
            <select class="form-select" id="condition_type" name="condition_type" required>
                <?php foreach (['Used' => 'Used', 'New' => 'Brand new'] as $condition_value => $condition_label): ?>
                    <option value="<?php echo $condition_value; ?>" <?php echo ($car['condition_type'] ?? 'Used') === $condition_value ? 'selected' : ''; ?>><?php echo $condition_label; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="year">Year</label>
            <input class="form-control" type="number" id="year" name="year" min="1886" max="<?php echo (int) date('Y') + 1; ?>" value="<?php echo (int) $car['year']; ?>" required>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="mileage">Mileage</label>
            <input class="form-control" type="number" id="mileage" name="mileage" min="0" value="<?php echo (int) $car['mileage']; ?>" required>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="fuel_type">Fuel type</label>
            <input class="form-control" id="fuel_type" name="fuel_type" value="<?php echo e($car['fuel_type'] ?? ''); ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label" for="transmission">Transmission</label>
            <input class="form-control" id="transmission" name="transmission" value="<?php echo e($car['transmission'] ?? ''); ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label" for="color">Color</label>
            <input class="form-control" id="color" name="color" value="<?php echo e($car['color'] ?? ''); ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label" for="price">Price</label>
            <input class="form-control" type="number" id="price" name="price" min="0" step="0.01" value="<?php echo e((string) $car['price']); ?>" required>
        </div>
        <div class="col-md-8">
            <label class="form-label" for="location">Location</label>
            <input class="form-control" id="location" name="location" value="<?php echo e($car['location'] ?? ''); ?>">
        </div>
        <div class="col-12">
            <label class="form-label" for="description">Description</label>
            <textarea class="form-control" id="description" name="description" rows="4"><?php echo e($car['description'] ?? ''); ?></textarea>
        </div>
        <div class="col-12">
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
    </section>
</main>
</body>
</html>
