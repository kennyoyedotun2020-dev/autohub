<?php
require_once __DIR__ . '/includes/security.php';
$user_id = require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit("Please submit the form from add_car.php.");
}

verify_csrf_token();

$required_fields = [
    'title',
    'brand',
    'model',
    'category',
    'condition_type',
    'year',
    'mileage',
    'price',
];
foreach (['fuel_type', 'transmission', 'color', 'location', 'description'] as $field) {
    if (isset($_POST[$field]) && !is_string($_POST[$field])) {
        http_response_code(400);
        exit("Invalid value for field: " . htmlspecialchars($field, ENT_QUOTES, 'UTF-8'));
    }
}
foreach ($required_fields as $field) {
    if (!isset($_POST[$field]) || !is_string($_POST[$field]) || trim($_POST[$field]) === '') {
        http_response_code(400);
        exit("Missing required field: " . htmlspecialchars($field, ENT_QUOTES, 'UTF-8'));
    }
}

$title = trim($_POST['title']);
$brand = trim($_POST['brand']);
$model = trim($_POST['model']);
$category = trim($_POST['category']);
$condition_type = trim($_POST['condition_type']);
if (!in_array($category, ['SUV', 'Sedan', 'Truck', 'Luxury'], true)) {
    http_response_code(400);
    exit("Please select a valid car category.");
}
if (!in_array($condition_type, ['New', 'Used'], true)) {
    http_response_code(400);
    exit("Please select a valid vehicle condition.");
}

$year = filter_var($_POST['year'], FILTER_VALIDATE_INT);
$mileage = filter_var($_POST['mileage'], FILTER_VALIDATE_INT);
$price = filter_var($_POST['price'], FILTER_VALIDATE_FLOAT);
if ($year === false || $year < 1886 || $year > (int) date('Y') + 1 || $mileage === false || $mileage < 0 || $price === false || $price < 0) {
    http_response_code(400);
    exit("Please provide a valid year, mileage, and price.");
}

$fuel_type = trim($_POST['fuel_type'] ?? '');
$transmission = trim($_POST['transmission'] ?? '');
$color = trim($_POST['color'] ?? '');
$location = trim($_POST['location'] ?? '');
$description = trim($_POST['description'] ?? '');

if (
    !isset($_FILES['image']) ||
    !is_array($_FILES['image']) ||
    !isset($_FILES['image']['error'], $_FILES['image']['tmp_name'], $_FILES['image']['size']) ||
    !is_string($_FILES['image']['tmp_name']) ||
    !is_int($_FILES['image']['error']) ||
    !is_int($_FILES['image']['size']) ||
    $_FILES['image']['error'] !== UPLOAD_ERR_OK
) {
    http_response_code(400);
    exit("Please select an image and try again.");
}

$max_image_size = 5 * 1024 * 1024;
if ($_FILES['image']['size'] < 1 || $_FILES['image']['size'] > $max_image_size || !is_uploaded_file($_FILES['image']['tmp_name'])) {
    http_response_code(400);
    exit("The image must be smaller than 5 MB.");
}

$image_mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['image']['tmp_name']);
$allowed_image_types = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
];
$image_info = @getimagesize($_FILES['image']['tmp_name']);
if (!isset($allowed_image_types[$image_mime]) || $image_info === false) {
    http_response_code(400);
    exit("Please upload a valid JPEG, PNG, or WebP image.");
}

include __DIR__ . '/includes/config.php';

$image_name = bin2hex(random_bytes(16)) . '.' . $allowed_image_types[$image_mime];
$image_path = __DIR__ . '/uploads/' . $image_name;
if (!move_uploaded_file($_FILES['image']['tmp_name'], $image_path)) {
    http_response_code(500);
    exit("The image could not be uploaded.");
}

$sql = "INSERT INTO cars
    (user_id, title, brand, model, category, condition_type, year, mileage, fuel_type, transmission, color, price, location, description, image, status, moderation_status)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Available', ?)";
$moderation_status = ($_SESSION['role'] ?? '') === 'admin' ? 'Approved' : 'Pending';

try {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param(
        "isssssiisssdssss",
        $user_id,
        $title,
        $brand,
        $model,
        $category,
        $condition_type,
        $year,
        $mileage,
        $fuel_type,
        $transmission,
        $color,
        $price,
        $location,
        $description,
        $image_name,
        $moderation_status
    );
    $stmt->execute();
    $stmt->close();
} catch (mysqli_sql_exception $exception) {
    error_log("Failed to save car: " . $exception->getMessage());
    if (is_file($image_path) && !unlink($image_path)) {
        error_log("Failed to remove unused uploaded image: " . $image_path);
    }
    http_response_code(500);
    exit("The car could not be saved.");
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Listing Submitted | Car Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/site.css" rel="stylesheet">
</head>
<body>
<?php require __DIR__ . '/includes/site_nav.php'; ?>
<main class="market-page">
    <section class="market-panel text-center">
        <div class="display-4 mb-3" aria-hidden="true">✓</div>
        <h1 class="market-page-title h2"><?php echo $moderation_status === 'Approved' ? 'Your listing is live' : 'Your listing is awaiting review'; ?></h1>
        <p class="text-secondary"><?php echo $moderation_status === 'Approved' ? 'Your car has been added to the marketplace.' : 'An administrator will review your car before it appears publicly.'; ?></p>
        <div class="d-flex justify-content-center flex-wrap gap-2">
            <?php if ($moderation_status === 'Approved'): ?>
                <a class="btn btn-yellow" href="car_details.php?id=<?php echo (int) $conn->insert_id; ?>">View listing</a>
            <?php endif; ?>
            <a class="btn btn-outline-dark" href="<?php echo $moderation_status === 'Approved' ? 'admin/index.php' : 'admin/my_cars.php'; ?>"><?php echo $moderation_status === 'Approved' ? 'Manage listings' : 'Manage your cars'; ?></a>
        </div>
    </section>
</main>
</body>
</html>
