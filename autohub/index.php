<?php
require_once __DIR__ . '/includes/security.php';
start_secure_session();
require_once __DIR__ . '/includes/config.php';

$search_input = $_GET['search'] ?? '';
$search = is_string($search_input) ? trim($search_input) : '';
$make_input = $_GET['make'] ?? '';
$make = is_string($make_input) ? trim($make_input) : '';
$condition_input = $_GET['condition'] ?? '';
$condition = is_string($condition_input) ? trim($condition_input) : '';
$category_input = $_GET['category'] ?? '';
$category = is_string($category_input) ? trim($category_input) : '';
$price_input = $_GET['max_price'] ?? '';
$max_price = is_string($price_input) && $price_input !== '' ? filter_var($price_input, FILTER_VALIDATE_FLOAT) : 0.0;
$location_input = $_GET['location'] ?? '';
$location = is_string($location_input) ? trim($location_input) : '';
$makes = ['Toyota', 'Mercedes', 'Lexus', 'Honda', 'Hyundai', 'BMW', 'Audi'];
$categories = ['SUV', 'Sedan', 'Truck', 'Luxury'];

if ($make !== '' && !in_array($make, $makes, true)) {
    http_response_code(400);
    exit('Invalid make filter.');
}
if (!in_array($condition, ['', 'New', 'Used'], true) || !in_array($category, array_merge([''], $categories), true) || $max_price === false || $max_price < 0 || strlen($location) > 100) {
    http_response_code(400);
    exit('Invalid car search filter.');
}

$make_pattern = $make === '' ? '' : '%' . $make . '%';
$category_pattern = $category === '' ? '' : '%' . $category . '%';
$search_pattern = $search === '' ? '' : '%' . $search . '%';
$location_pattern = $location === '' ? '' : '%' . $location . '%';
$app_path = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$app_base = ($app_path === '' ? '' : $app_path) . '/';
$app_base = $app_base === '/' ? '/' : $app_base;

$hero_stmt = $conn->prepare(
    "SELECT brand, model, image, featured
     FROM cars
     WHERE moderation_status = 'Approved'
       AND status <> 'Sold'
       AND image <> ''
       AND EXISTS (
           SELECT 1 FROM users AS listing_owner
           WHERE listing_owner.id = cars.user_id AND listing_owner.is_blocked = 0
       )
     ORDER BY featured DESC, id DESC
       LIMIT 12"
);
$hero_stmt->execute();
$hero_candidates = $hero_stmt->get_result();
$hero_car = null;
$hero_featured = -1;
$hero_aspect_ratio = 0.0;
while ($candidate = $hero_candidates->fetch_assoc()) {
    $candidate_image = __DIR__ . '/uploads/' . basename($candidate['image']);
    $image_dimensions = @getimagesize($candidate_image);
    if ($image_dimensions === false || $image_dimensions[1] < 1) {
          continue;
    }

    $candidate_featured = (int) $candidate['featured'];
    $candidate_aspect_ratio = $image_dimensions[0] / $image_dimensions[1];
    if (
          $hero_car === null ||
          $candidate_featured > $hero_featured ||
          ($candidate_featured === $hero_featured && $candidate_aspect_ratio > $hero_aspect_ratio)
    ) {
          $hero_car = $candidate;
          $hero_featured = $candidate_featured;
          $hero_aspect_ratio = $candidate_aspect_ratio;
    }
}
$hero_stmt->close();

$stmt = $conn->prepare(
    'SELECT id, brand, model, category, condition_type, image, year, price, status, featured
     FROM cars
     WHERE moderation_status = "Approved"
       AND EXISTS (
           SELECT 1 FROM users AS listing_owner
           WHERE listing_owner.id = cars.user_id AND listing_owner.is_blocked = 0
       )
       AND (? = "" OR brand LIKE ?)
       AND (? = "" OR brand LIKE ? OR model LIKE ?)
       AND (? = "" OR condition_type = ?)
       AND (? = "" OR category LIKE ?)
       AND (? = 0 OR price <= ?)
       AND (? = "" OR location LIKE ?)
     ORDER BY (featured = 1 AND status <> "Sold") DESC, id DESC'
);
$stmt->bind_param(
    'sssssssssddss',
    $make_pattern,
    $make_pattern,
    $search_pattern,
    $search_pattern,
    $search_pattern,
    $condition,
    $condition,
    $category,
    $category_pattern,
    $max_price,
    $max_price,
    $location_pattern,
    $location_pattern
);
$stmt->execute();
$cars = $stmt->get_result();

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function listing_filter_url(array $filters, string $app_base): string
{
    $params = [];
    foreach (['make', 'search', 'condition', 'category', 'max_price', 'location'] as $key) {
        if (isset($filters[$key]) && $filters[$key] !== '') {
            $params[$key] = $filters[$key];
        }
    }

    return $app_base . 'index.php' . ($params ? '?' . http_build_query($params) : '');
}

$current_filters = [
    'make' => $make,
    'search' => $search,
    'condition' => $condition,
    'category' => $category,
    'max_price' => $max_price > 0 ? (string) $max_price : '',
    'location' => $location,
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Car Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/site.css" rel="stylesheet">
</head>
<body>
<?php require __DIR__ . '/includes/site_nav.php'; ?>

<header class="home-hero">
    <?php if ($hero_car): ?>
        <img class="home-hero-image" src="<?php echo e($app_base . 'uploads/' . basename($hero_car['image'])); ?>" alt="<?php echo e($hero_car['brand'] . ' ' . $hero_car['model']); ?>">
    <?php endif; ?>
    <div class="home-hero-shade"></div>
    <div class="home-hero-content container">
        <p class="home-hero-kicker">Your next drive starts here</p>
        <?php if ($hero_car): ?>
            <p class="home-hero-label">MARKETPLACE SPOTLIGHT</p>
            <h1><?php echo e($hero_car['brand']); ?><br><span><?php echo e($hero_car['model']); ?></span></h1>
        <?php else: ?>
            <h1>Find a car<br><span>you’ll love.</span></h1>
        <?php endif; ?>
        <p class="home-hero-subtitle">Buy and sell cars with confidence in Nigeria.</p>
        <a class="btn btn-yellow home-hero-cta" href="#browse-cars">Explore cars <span aria-hidden="true">→</span></a>
    </div>
    <div class="home-hero-counter"><span></span> APPROVED LISTINGS</div>
</header>

<main>
    <section class="search-panel container" aria-labelledby="car-search-title">
        <div class="search-panel-heading">
            <div>
                <p class="search-eyebrow">Start your search</p>
                <h2 id="car-search-title">I’m looking for</h2>
            </div>
            <?php if ($search !== '' || $make !== '' || $condition !== '' || $category !== '' || $max_price > 0 || $location !== ''): ?>
                <a class="search-reset" href="<?php echo e($app_base . 'index.php'); ?>">Clear filters</a>
            <?php endif; ?>
        </div>
        <div class="condition-tabs" role="group" aria-label="Filter by condition">
            <?php foreach (['' => 'All conditions', 'Used' => 'Used cars', 'New' => 'Brand new'] as $condition_value => $condition_label): ?>
                <a
                    class="condition-tab <?php echo $condition === $condition_value ? 'is-active' : ''; ?>"
                    href="<?php echo e(listing_filter_url(array_merge($current_filters, ['condition' => $condition_value]), $app_base)); ?>"
                    <?php echo $condition === $condition_value ? 'aria-current="page"' : ''; ?>>
                    <?php echo e($condition_label); ?>
                </a>
            <?php endforeach; ?>
        </div>
        <form method="GET" action="<?php echo e($app_base . 'index.php'); ?>" class="search-fields">
            <?php if ($condition !== ''): ?>
                <input type="hidden" name="condition" value="<?php echo e($condition); ?>">
            <?php endif; ?>
            <?php if ($category !== ''): ?>
                <input type="hidden" name="category" value="<?php echo e($category); ?>">
            <?php endif; ?>
            <label class="search-field">
                <span>KEY WORD</span>
                <input type="search" name="search" value="<?php echo e($search); ?>" placeholder="Make, model or keyword">
            </label>
            <label class="search-field">
                <span>MAKE</span>
                <select name="make">
                    <option value="">All makes</option>
                    <?php foreach ($makes as $make_option): ?>
                        <option value="<?php echo e($make_option); ?>" <?php echo $make === $make_option ? 'selected' : ''; ?>><?php echo e($make_option); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="search-field">
                <span>MAXIMUM PRICE</span>
                <select name="max_price">
                    <option value="">Any price</option>
                    <?php foreach ([5000000 => '₦5 million', 10000000 => '₦10 million', 25000000 => '₦25 million', 50000000 => '₦50 million', 100000000 => '₦100 million'] as $price_value => $price_label): ?>
                        <option value="<?php echo $price_value; ?>" <?php echo (float) $max_price === (float) $price_value ? 'selected' : ''; ?>>Up to <?php echo e($price_label); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="search-field">
                <span>LOCALITY</span>
                <input type="search" name="location" value="<?php echo e($location); ?>" placeholder="City or state">
            </label>
            <button class="btn btn-yellow search-submit" type="submit"><span>Search cars</span><span aria-hidden="true">→</span></button>
        </form>
    </section>

    <section class="container listings-section" id="browse-cars">
        <div class="listings-heading">
            <div>
                <p class="search-eyebrow">Find your perfect match</p>
                <h2>Cars for sale</h2>
            </div>
            <a class="view-all-link" href="<?php echo e($app_base . 'cars/'); ?>">Browse all cars <span aria-hidden="true">→</span></a>
        </div>
        <?php if ($cars->num_rows === 0): ?>
            <div class="empty-listings">
                <h3>No cars match those filters.</h3>
                <p>Try changing your search or clearing the filters.</p>
                <a class="btn btn-yellow" href="<?php echo e($app_base . 'index.php'); ?>">Show all cars</a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php while ($car = $cars->fetch_assoc()): ?>
                    <div class="col-md-6 col-xl-4">
                        <article class="listing-card h-100">
                            <a class="listing-card-image" href="<?php echo e($app_base); ?>car_details.php?id=<?php echo (int) $car['id']; ?>">
                                <?php if (!empty($car['image'])): ?>
                                    <img src="<?php echo e($app_base . 'uploads/' . basename($car['image'])); ?>" alt="<?php echo e($car['brand'] . ' ' . $car['model']); ?>">
                                <?php else: ?>
                                    <span class="listing-image-placeholder" aria-hidden="true">CAR MARKETPLACE</span>
                                <?php endif; ?>
                                <?php if ((int) $car['featured'] === 1 && $car['status'] !== 'Sold'): ?>
                                    <span class="listing-badge">Featured</span>
                                <?php endif; ?>
                                <?php if ($car['status'] !== 'Available'): ?>
                                    <span class="listing-status"><?php echo e($car['status']); ?></span>
                                <?php endif; ?>
                            </a>
                            <div class="listing-card-body">
                                <div class="listing-card-meta"><?php echo (int) $car['year']; ?> <span>·</span> <?php echo e($car['condition_type'] ?: 'Used'); ?> <span>·</span> <?php echo e($car['category'] ?: 'Car'); ?></div>
                                <h3><?php echo e($car['brand'] . ' ' . $car['model']); ?></h3>
                                <div class="listing-card-footer">
                                    <p class="listing-price">₦<?php echo number_format((float) $car['price']); ?></p>
                                    <a class="listing-card-link" href="<?php echo e($app_base); ?>car_details.php?id=<?php echo (int) $car['id']; ?>" aria-label="View <?php echo e($car['brand'] . ' ' . $car['model']); ?>">View details <span aria-hidden="true">→</span></a>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="container browse-types-section" aria-labelledby="browse-types-title">
        <div class="listings-heading">
            <div>
                <p class="search-eyebrow">Explore the marketplace</p>
                <h2 id="browse-types-title">Browse by type</h2>
            </div>
            <a class="view-all-link" href="<?php echo e($app_base . 'cars/'); ?>">See all cars <span aria-hidden="true">→</span></a>
        </div>
        <div class="browse-types-grid">
            <?php foreach ([
                'SUV' => ['icon' => 'SUV', 'description' => 'Space for every journey'],
                'Sedan' => ['icon' => 'SEDAN', 'description' => 'Comfort for everyday drives'],
                'Truck' => ['icon' => 'TRUCK', 'description' => 'Ready for bigger loads'],
                'Luxury' => ['icon' => 'LUXURY', 'description' => 'A more refined drive'],
            ] as $type => $details): ?>
                <a class="browse-type-card" href="<?php echo e($app_base . 'index.php?' . http_build_query(['category' => $type]) . '#browse-cars'); ?>">
                    <span class="browse-type-icon" aria-hidden="true"><?php echo e($details['icon']); ?></span>
                    <span class="browse-type-name"><?php echo e($type === 'Truck' ? 'Pickup / Truck' : $type); ?></span>
                    <span class="browse-type-description"><?php echo e($details['description']); ?></span>
                    <span class="browse-type-arrow" aria-hidden="true">→</span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="why-marketplace-section">
        <div class="container why-marketplace-inner">
            <div class="why-marketplace-intro">
                <p class="search-eyebrow">A better way to shop</p>
                <h2>Why use Car Marketplace?</h2>
                <p>Find cars from sellers across Nigeria and reach out directly to learn more about a listing.</p>
            </div>
            <article class="why-marketplace-point">
                <span class="why-marketplace-number">01</span>
                <h3>More choice, in one place</h3>
                <p>Explore a range of cars and compare listings from different sellers.</p>
            </article>
            <article class="why-marketplace-point">
                <span class="why-marketplace-number">02</span>
                <h3>Clear listing details</h3>
                <p>Review vehicle information and photos to help narrow down your search.</p>
            </article>
            <article class="why-marketplace-point">
                <span class="why-marketplace-number">03</span>
                <h3>Connect with sellers</h3>
                <p>Contact a seller directly when you find a car you want to know more about.</p>
            </article>
        </div>
    </section>
</main>
<footer class="marketplace-footer">
    <div class="container marketplace-footer-main">
        <div class="marketplace-footer-about">
            <a class="marketplace-footer-brand" href="<?php echo e($app_base . 'index.php'); ?>">
                <img src="<?php echo e($app_base . 'assets/images/marketplace-logo.png'); ?>" alt="">
                <span>Car Marketplace</span>
            </a>
            <p>Car Marketplace connects car shoppers with sellers. Browse listings and contact sellers directly.</p>
            <address>
                <span><?php echo e('Old Ife Road, Ibadan, Oyo state'); ?></span>
                <a href="mailto:kennyoyedotun2020@gmail.com">kennyoyedotun2020@gmail.com</a>
            </address>
        </div>
        <div class="marketplace-footer-links">
            <h2>Explore</h2>
            <a href="<?php echo e($app_base . 'cars/'); ?>">Cars</a>
            <a href="<?php echo e($app_base . 'brands'); ?>">Brands</a>
            <a href="<?php echo e($app_base . 'pricing'); ?>">Car prices</a>
            <a href="<?php echo e($app_base . 'sellers'); ?>">Sellers</a>
            <a href="<?php echo e($app_base . 'blog'); ?>">Blog</a>
        </div>
        <div class="marketplace-footer-links">
            <h2>Popular makes</h2>
            <?php foreach (['Toyota', 'Mercedes-Benz', 'Lexus', 'Honda', 'BMW', 'Hyundai'] as $footer_make): ?>
                <?php $footer_make_slug = strtolower(str_replace(' ', '-', $footer_make)); ?>
                <a href="<?php echo e($app_base . 'cars/' . $footer_make_slug); ?>"><?php echo e($footer_make); ?></a>
            <?php endforeach; ?>
        </div>
        <div class="marketplace-footer-links">
            <h2>Browse by type</h2>
            <?php foreach ($categories as $footer_category): ?>
                <a href="<?php echo e($app_base . 'index.php?' . http_build_query(['category' => $footer_category]) . '#browse-cars'); ?>"><?php echo e($footer_category === 'Truck' ? 'Pickup / Truck' : $footer_category); ?></a>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="marketplace-footer-bottom">
        <div class="container">© <?php echo date('Y'); ?> Car Marketplace. All rights reserved.</div>
    </div>
</footer>
</body>
</html>
