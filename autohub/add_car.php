<?php
require_once __DIR__ . '/includes/security.php';
require_login();
csrf_token();
$is_admin = ($_SESSION['role'] ?? '') === 'admin';

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Add Car | Car Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/site.css" rel="stylesheet">
</head>
<body>

<?php require __DIR__ . '/includes/site_nav.php'; ?>

<main class="market-page">
<section class="market-panel">
    <p class="text-uppercase small fw-bold text-secondary mb-2"><?php echo $is_admin ? 'Administration' : 'Seller space'; ?></p>
    <h1 class="market-page-title h2 mb-4">Create a car listing</h1>
    <p class="text-secondary"><?php echo $is_admin ? 'Admin-created listings are approved immediately.' : 'Your listing will be reviewed by an administrator before it appears publicly.'; ?></p>

<form action="save_car.php" method="POST" enctype="multipart/form-data" class="row g-3">
    <input type="hidden"
           name="csrf_token"
           value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">

    <div class="col-12">
        <label class="form-label" for="title">Listing title</label>
        <input class="form-control" type="text" id="title" name="title" placeholder="Car title" required>
    </div>

    <div class="col-md-6">
        <label class="form-label" for="brand">Brand</label>
        <input class="form-control" type="text" id="brand" name="brand" placeholder="Brand" required>
    </div>

    <div class="col-md-6">
        <label class="form-label" for="model">Model</label>
        <input class="form-control" type="text" id="model" name="model" placeholder="Model" required>
    </div>

    <div class="col-md-6">
        <label class="form-label" for="category">Category</label>
        <select class="form-select" name="category" id="category" required>
            <option value="">Select category</option>
            <option value="SUV">SUV</option>
            <option value="Sedan">Sedan</option>
            <option value="Truck">Truck</option>
            <option value="Luxury">Luxury</option>
        </select>
    </div>

    <div class="col-md-6">
        <label class="form-label" for="condition_type">Vehicle condition</label>
        <select class="form-select" name="condition_type" id="condition_type" required>
            <option value="Used" selected>Used</option>
            <option value="New">Brand new</option>
        </select>
    </div>

    <div class="col-md-3">
        <label class="form-label" for="year">Year</label>
        <input class="form-control" type="number" id="year" name="year" placeholder="Year" min="1886" required>
    </div>

    <div class="col-md-3">
        <label class="form-label" for="mileage">Mileage (km)</label>
        <input class="form-control" type="number" id="mileage" name="mileage" placeholder="Mileage" min="0" required>
    </div>

    <div class="col-md-4">
        <label class="form-label" for="fuel_type">Fuel type</label>
        <input class="form-control" type="text" id="fuel_type" name="fuel_type" placeholder="Fuel type">
    </div>

    <div class="col-md-4">
        <label class="form-label" for="transmission">Transmission</label>
        <input class="form-control" type="text" id="transmission" name="transmission" placeholder="Transmission">
    </div>

    <div class="col-md-4">
        <label class="form-label" for="color">Color</label>
        <input class="form-control" type="text" id="color" name="color" placeholder="Color">
    </div>

    <div class="col-md-6">
        <label class="form-label" for="price">Price (₦)</label>
        <input class="form-control" type="number" id="price" name="price" placeholder="Price" min="0" step="0.01" required>
    </div>

    <div class="col-md-6">
        <label class="form-label" for="location">Location</label>
        <input class="form-control" type="text" id="location" name="location" placeholder="Location">
    </div>

    <div class="col-12">
        <label class="form-label" for="description">Description</label>
        <textarea class="form-control" id="description" name="description" placeholder="Describe the car" rows="4"></textarea>
    </div>

    <input type="hidden" name="MAX_FILE_SIZE" value="5242880">

    <div class="col-12">
        <label class="form-label" for="image">Car photo</label>
        <input class="form-control" type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" required>
        <div class="form-text">JPEG, PNG, or WebP; maximum 5 MB.</div>
    </div>

    <div class="col-12 d-flex gap-2">
        <button class="btn btn-yellow px-4" type="submit"><?php echo $is_admin ? 'Create approved listing' : 'Submit for review'; ?></button>
        <a class="btn btn-outline-dark" href="<?php echo $is_admin ? 'admin/index.php' : 'dashboard.php'; ?>">Cancel</a>
    </div>

</form>
</section>
</main>
</body>
</html>