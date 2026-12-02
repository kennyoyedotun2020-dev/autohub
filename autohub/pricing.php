<?php
require_once __DIR__ . '/includes/security.php';
start_secure_session();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pricing | Car Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/site.css" rel="stylesheet">
</head>
<body>
<?php require __DIR__ . '/includes/site_nav.php'; ?>
<main class="market-page">
    <section class="market-panel">
        <h1 class="market-page-title h2">Pricing</h1>
        <p class="text-secondary">There are no paid plans or listing fees configured for this marketplace yet. Payments and sponsored-listing charges are not currently available.</p>
        <a class="btn btn-yellow" href="cars/">Browse cars</a>
    </section>
</main>
</body>
</html>
