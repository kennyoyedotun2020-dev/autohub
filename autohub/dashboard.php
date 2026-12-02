<?php
require_once __DIR__ . '/includes/security.php';
$user_id = require_login();
require_once __DIR__ . '/includes/config.php';

$name = htmlspecialchars($_SESSION['fullname'] ?? 'Driver', ENT_QUOTES, 'UTF-8');
$csrf_token_value = htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8');

$cars_stmt = $conn->prepare('SELECT COUNT(*) AS listing_count FROM cars WHERE user_id = ?');
$cars_stmt->bind_param('i', $user_id);
$cars_stmt->execute();
$listing_count = (int) $cars_stmt->get_result()->fetch_assoc()['listing_count'];
$cars_stmt->close();

$favorites_stmt = $conn->prepare('SELECT COUNT(*) AS favorite_count FROM favorites WHERE user_id = ?');
$favorites_stmt->bind_param('i', $user_id);
$favorites_stmt->execute();
$favorite_count = (int) $favorites_stmt->get_result()->fetch_assoc()['favorite_count'];
$favorites_stmt->close();

$recent_stmt = $conn->prepare(
    'SELECT id, brand, model, image, price, year, status, moderation_status
     FROM cars
     WHERE user_id = ?
     ORDER BY id DESC
     LIMIT 3'
);
$recent_stmt->bind_param('i', $user_id);
$recent_stmt->execute();
$recent_cars = $recent_stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111827">
    <title>My Dashboard | Car Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/site.css" rel="stylesheet">
    <style>
        :root {
            --ink: #17191f;
            --yellow: #ffd51f;
            --muted: #6b7280;
        }

        body {
            color: var(--ink);
            background: #f7f7f4;
        }

        .site-nav {
            background: #fff;
        }

        .brand-mark {
            display: inline-grid;
            width: 2rem;
            height: 2rem;
            margin-right: .55rem;
            place-items: center;
            border-radius: .65rem;
            background: var(--yellow);
        }

        .btn-yellow {
            border-color: var(--yellow);
            background: var(--yellow);
            color: var(--ink);
            font-weight: 700;
        }

        .btn-yellow:hover,
        .btn-yellow:focus {
            border-color: #efc400;
            background: #efc400;
            color: var(--ink);
        }

        .hero {
            position: relative;
            overflow: hidden;
            min-height: 23rem;
            background: var(--yellow);
        }

        .hero::after {
            position: absolute;
            right: -5rem;
            bottom: -16rem;
            width: 37rem;
            height: 37rem;
            border: 1px solid rgba(23, 25, 31, .12);
            border-radius: 50%;
            box-shadow: 0 0 0 2.5rem rgba(23, 25, 31, .035), 0 0 0 5rem rgba(23, 25, 31, .025);
            content: "";
            pointer-events: none;
        }

        .hero-content {
            position: relative;
            z-index: 1;
        }

        .eyebrow {
            font-size: .75rem;
            font-weight: 800;
            letter-spacing: .14em;
            text-transform: uppercase;
        }

        .hero-title {
            max-width: 46rem;
            font-size: clamp(2.4rem, 6vw, 4.7rem);
            font-weight: 850;
            letter-spacing: -.055em;
            line-height: .98;
        }

        .seller-card {
            max-width: 20rem;
            border: 1px solid rgba(23, 25, 31, .08);
            border-radius: 1rem;
            box-shadow: 0 .75rem 2rem rgba(23, 25, 31, .12);
        }

        .content-wrap {
            margin-top: -1.5rem;
            position: relative;
            z-index: 2;
        }

        .stat-card,
        .listing-card {
            border: 1px solid #ecece8;
            border-radius: 1rem;
            box-shadow: 0 .5rem 1.5rem rgba(23, 25, 31, .045);
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 800;
            letter-spacing: -.04em;
        }

        .listing-image {
            width: 100%;
            height: 12rem;
            object-fit: cover;
            background: #eee;
        }

        .empty-art {
            display: grid;
            min-height: 12rem;
            place-items: center;
            background: linear-gradient(135deg, #fff5b8, #f1f1ec);
            font-size: 3rem;
        }

        @media (max-width: 767.98px) {
            .hero {
                min-height: 27rem;
            }

            .content-wrap {
                margin-top: -1rem;
            }
        }
    </style>
</head>
<body>
<?php require __DIR__ . '/includes/site_nav.php'; ?>

<header class="hero">
    <div class="container hero-content py-5">
        <div class="row align-items-center g-4 py-lg-4">
            <div class="col-lg-8">
                <p class="eyebrow mb-3">Your marketplace dashboard</p>
                <h1 class="hero-title">Welcome back, <?php echo $name; ?>.</h1>
                <p class="lead mt-3 mb-4">Manage your cars, keep track of favorites, and find your next great drive.</p>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-dark px-4 py-2" href="add_car.php">List a car</a>
                    <a class="btn btn-outline-dark px-4 py-2" href="index.php">Browse cars</a>
                </div>
            </div>
            <div class="col-lg-4 d-flex justify-content-lg-end">
                <div class="seller-card card bg-white">
                    <div class="card-body p-4">
                        <p class="eyebrow text-secondary mb-2">Ready to sell?</p>
                        <h2 class="h4 fw-bold">Turn your car into someone’s next adventure.</h2>
                        <p class="text-secondary mb-3">Create a listing and connect with interested buyers.</p>
                        <a class="btn btn-yellow w-100" href="add_car.php">Start a listing</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

<main class="container content-wrap pb-5">
    <section class="row g-3 mb-5" aria-label="Your marketplace activity">
        <div class="col-sm-6 col-lg-3">
            <a class="card stat-card bg-white text-decoration-none text-dark h-100" href="admin/my_cars.php">
                <div class="card-body p-4">
                    <div class="text-secondary small">Your listings</div>
                    <div class="stat-value"><?php echo $listing_count; ?></div>
                    <div class="small text-secondary">Cars you’re selling</div>
                </div>
            </a>
        </div>
        <div class="col-sm-6 col-lg-3">
            <a class="card stat-card bg-white text-decoration-none text-dark h-100" href="admin/my_favorites.php">
                <div class="card-body p-4">
                    <div class="text-secondary small">Saved favorites</div>
                    <div class="stat-value"><?php echo $favorite_count; ?></div>
                    <div class="small text-secondary">Cars you’ve bookmarked</div>
                </div>
            </a>
        </div>
    </section>

    <section aria-labelledby="recent-listings-title">
        <div class="d-flex align-items-end justify-content-between gap-3 mb-3">
            <div>
                <p class="eyebrow text-secondary mb-1">Seller space</p>
                <h2 class="h3 fw-bold mb-0" id="recent-listings-title">Your recent listings</h2>
            </div>
            <a class="link-dark fw-semibold" href="admin/my_cars.php">View all</a>
        </div>

        <?php if ($recent_cars->num_rows === 0): ?>
            <div class="card listing-card bg-white">
                <div class="card-body p-4 p-md-5 text-center">
                    <div class="display-5 mb-3" aria-hidden="true">🚘</div>
                    <h3 class="h5 fw-bold">Your seller space is ready</h3>
                    <p class="text-secondary">You haven’t listed a car yet. Add your first listing to get started.</p>
                    <a class="btn btn-yellow px-4" href="add_car.php">Add your first car</a>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php while ($car = $recent_cars->fetch_assoc()): ?>
                    <div class="col-md-6 col-lg-4">
                        <article class="card listing-card bg-white h-100 overflow-hidden">
                            <?php if (!empty($car['image'])): ?>
                                <img class="listing-image" src="uploads/<?php echo htmlspecialchars(basename($car['image']), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($car['brand'] . ' ' . $car['model'], ENT_QUOTES, 'UTF-8'); ?>">
                            <?php else: ?>
                                <div class="empty-art" aria-hidden="true">🚘</div>
                            <?php endif; ?>
                            <div class="card-body p-4">
                                <div class="small text-secondary"><?php echo (int) $car['year']; ?></div>
                                <h3 class="h5 fw-bold"><?php echo htmlspecialchars($car['brand'] . ' ' . $car['model'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                <p class="fs-5 fw-bold mb-3">₦<?php echo number_format((float) $car['price']); ?></p>
                                <p class="small mb-3">
                                    <span class="badge text-bg-secondary"><?php echo htmlspecialchars($car['status'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    <span class="badge <?php echo $car['moderation_status'] === 'Approved' ? 'text-bg-success' : ($car['moderation_status'] === 'Pending' ? 'text-bg-warning' : 'text-bg-secondary'); ?>"><?php echo htmlspecialchars($car['moderation_status'], ENT_QUOTES, 'UTF-8'); ?></span>
                                </p>
                                <?php if ($car['moderation_status'] === 'Approved'): ?>
                                    <a class="btn btn-outline-dark btn-sm" href="car_details.php?id=<?php echo (int) $car['id']; ?>">View listing</a>
                                <?php endif; ?>
                                <a class="btn btn-outline-dark btn-sm" href="admin/edit_car.php?id=<?php echo (int) $car['id']; ?>">Edit listing</a>
                            </div>
                        </article>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>
    </section>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php $recent_stmt->close(); ?>
