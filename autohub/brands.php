<?php
require_once __DIR__ . '/includes/security.php';
start_secure_session();

$brands = [
    'Toyota' => 'toyota',
    'Mercedes-Benz' => 'mercedes-benz',
    'Lexus' => 'lexus',
    'Honda' => 'honda',
    'Hyundai' => 'hyundai',
    'BMW' => 'bmw',
    'Audi' => 'audi',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Car Brands | Car Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/site.css" rel="stylesheet">
</head>
<body>
<?php require __DIR__ . '/includes/site_nav.php'; ?>
<main class="container py-5">
    <h1 class="market-page-title mb-2">Browse by brand</h1>
    <p class="text-secondary mb-4">Choose a make to see its approved car listings.</p>
    <div class="row g-3">
        <?php foreach ($brands as $brand => $slug): ?>
            <div class="col-6 col-md-4 col-lg-3">
                <a class="card h-100 text-decoration-none text-dark" href="<?php echo htmlspecialchars($site_nav_base . 'cars/' . $slug, ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <span class="h5 mb-0"><?php echo htmlspecialchars($brand, ENT_QUOTES, 'UTF-8'); ?></span>
                        <span aria-hidden="true">→</span>
                    </div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</main>
</body>
</html>
