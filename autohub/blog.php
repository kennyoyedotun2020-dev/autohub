<?php
require_once __DIR__ . '/includes/security.php';
start_secure_session();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Blog | Car Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/site.css" rel="stylesheet">
</head>
<body>
<?php require __DIR__ . '/includes/site_nav.php'; ?>
<main class="market-page">
    <section class="market-panel">
        <h1 class="market-page-title h2">Marketplace Blog</h1>
        <p class="text-secondary">There are no articles yet. Check back later for car buying and selling updates.</p>
        <a class="btn btn-yellow" href="cars/">Browse cars</a>
    </section>
</main>
</body>
</html>
