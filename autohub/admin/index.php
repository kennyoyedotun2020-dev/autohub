<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/config.php';

$cars_stmt = $conn->prepare(
    "SELECT cars.id, cars.brand, cars.model, cars.price, cars.image, cars.status, cars.featured,
            cars.moderation_status, users.fullname AS seller
     FROM cars
     LEFT JOIN users ON users.id = cars.user_id
     ORDER BY (cars.moderation_status = 'Pending') DESC, (cars.featured  = 1) DESC, cars.id DESC"
);
$cars_stmt->execute();
$result = $cars_stmt->get_result();

$enquiries_stmt = $conn->prepare(
    "SELECT enquiries.id, enquiries.buyer_name, enquiries.buyer_email, enquiries.message, enquiries.created_at,
            cars.brand, cars.model, users.fullname AS seller
     FROM enquiries
     LEFT JOIN cars ON cars.id = enquiries.car_id
     LEFT JOIN users ON users.id = cars.user_id
     ORDER BY enquiries.created_at DESC"
);
$enquiries_stmt->execute();
$enquiries = $enquiries_stmt->get_result();

$stats = $conn->query(
    "SELECT
        (SELECT COUNT(*) FROM users) AS total_users,
        (SELECT COUNT(*) FROM cars) AS total_cars,
        (SELECT COUNT(*) FROM cars WHERE status = 'Sold') AS sold_cars,
        (SELECT COUNT(*) FROM cars WHERE status = 'Available') AS available_cars,
        (SELECT COUNT(*) FROM cars WHERE DATE(created_at) = CURDATE()) AS todays_listings"
)->fetch_assoc();
$activity_stmt = $conn->prepare('SELECT email, outcome, attempted_at FROM login_activity ORDER BY attempted_at DESC LIMIT 20');
$activity_stmt->execute();
$login_activity = $activity_stmt->get_result();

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
    <title>Admin Dashboard | Car Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/site.css" rel="stylesheet">
</head>
<body>
<?php
$site_nav_admin = true;
require __DIR__ . '/../includes/site_nav.php';
?>
<main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="market-page-title">Manage Cars</h1>
        <div class="d-flex gap-2">
            <a href="../add_car.php" class="btn btn-yellow">Add new car</a>
            <a href="users.php" class="btn btn-outline-dark">Users</a>
            <a href="reports.php" class="btn btn-outline-dark">Reports</a>
            <a href="../index.php" class="btn btn-outline-dark">View marketplace</a>
        </div>
    </div>
    <section class="row g-3 mb-4" aria-label="Dashboard statistics">
        <?php foreach ([
            'Total users' => $stats['total_users'],
            'Total cars' => $stats['total_cars'],
            'Cars sold' => $stats['sold_cars'],
            'Available cars' => $stats['available_cars'],
            "Today's listings" => $stats['todays_listings'],
        ] as $stat_label => $stat_value): ?>
            <div class="col-6 col-lg">
                <article class="card h-100"><div class="card-body">
                    <p class="small text-secondary mb-1"><?php echo e($stat_label); ?></p>
                    <p class="h3 fw-bold mb-0"><?php echo number_format((int) $stat_value); ?></p>
                </div></article>
            </div>
        <?php endforeach; ?>
        <div class="col-12"><p class="small text-secondary mb-0">Revenue: unavailable because payment records are not configured.</p></div>
    </section>
    <?php if ($result->num_rows === 0): ?>
        <p>No cars have been listed.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Image</th>
                        <th>Car</th>
                        <th>Seller</th>
                        <th>Price</th>
                        <th>Listing status</th>
                        <th>Approval</th>
                        <th>Featured</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($car = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo (int) $car['id']; ?></td>
                        <td>
                            <?php if (!empty($car['image'])): ?>
                                <img src="../uploads/<?php echo htmlspecialchars(basename($car['image']), ENT_QUOTES, 'UTF-8'); ?>" alt="" width="100">
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($car['brand'] . ' ' . $car['model'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($car['seller'] ?? 'Unknown', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>₦<?php echo number_format((float) $car['price']); ?></td>
                        <td>
                            <form action="moderate_car.php" method="POST" class="d-flex gap-2">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="id" value="<?php echo (int) $car['id']; ?>">
                                <input type="hidden" name="action" value="status">
                                <select class="form-select form-select-sm" name="status" aria-label="Listing status">
                                    <?php foreach (['Available', 'Sold', 'Reserved'] as $status_option): ?>
                                        <option value="<?php echo $status_option; ?>" <?php echo $car['status'] === $status_option ? 'selected' : ''; ?>><?php echo $status_option; ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-outline-dark btn-sm">Update</button>
                            </form>
                        </td>
                        <td>
                            <span class="badge <?php echo $car['moderation_status'] === 'Approved' ? 'text-bg-success' : ($car['moderation_status'] === 'Pending' ? 'text-bg-warning' : 'text-bg-secondary'); ?>">
                                <?php echo e($car['moderation_status']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($car['moderation_status'] === 'Approved'): ?>
                                <form action="moderate_car.php" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                    <input type="hidden" name="id" value="<?php echo (int) $car['id']; ?>">
                                    <input type="hidden" name="action" value="feature">
                                    <input type="hidden" name="featured" value="<?php echo (int) $car['featured'] === 1 ? '0' : '1'; ?>">
                                    <button type="submit" class="btn btn-sm <?php echo (int) $car['featured'] === 1 ? 'btn-warning' : 'btn-outline-dark'; ?>"><?php echo (int) $car['featured'] === 1 ? 'Featured' : 'Feature'; ?></button>
                                </form>
                            <?php else: ?>
                                <span class="text-secondary">Approve first</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-nowrap">
                            <a href="edit_car.php?id=<?php echo (int) $car['id']; ?>" class="btn btn-warning btn-sm">Edit</a>
                            <?php if ($car['moderation_status'] !== 'Approved'): ?>
                                <form action="moderate_car.php" method="POST" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                                    <input type="hidden" name="id" value="<?php echo (int) $car['id']; ?>">
                                    <input type="hidden" name="action" value="approve">
                                    <button type="submit" class="btn btn-success btn-sm">Approve</button>
                                </form>
                            <?php endif; ?>
                            <?php if ($car['moderation_status'] === 'Pending'): ?>
                                <form action="moderate_car.php" method="POST" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                                    <input type="hidden" name="id" value="<?php echo (int) $car['id']; ?>">
                                    <input type="hidden" name="action" value="reject">
                                    <button type="submit" class="btn btn-outline-secondary btn-sm">Reject</button>
                                </form>
                            <?php endif; ?>
                            <form action="delete_car.php" method="POST" class="d-inline" onsubmit="return confirm('Delete this car listing?');">
                                <input type="hidden" name="id" value="<?php echo (int) $car['id']; ?>">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <h2 class="mt-5 market-page-title" id="inquiries">Seller Enquiries</h2>
    <?php if ($enquiries->num_rows === 0): ?>
        <p>No seller enquiries have been received.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead>
                    <tr>
                        <th>Car</th>
                        <th>Seller</th>
                        <th>From</th>
                        <th>Message</th>
                        <th>Received</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($enquiry = $enquiries->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars(trim(($enquiry['brand'] ?? '') . ' ' . ($enquiry['model'] ?? '')), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($enquiry['seller'] ?? 'Unknown', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <?php echo htmlspecialchars($enquiry['buyer_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?><br>
                            <a href="mailto:<?php echo htmlspecialchars($enquiry['buyer_email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                <?php echo htmlspecialchars($enquiry['buyer_email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                            </a>
                        </td>
                        <td><?php echo nl2br(htmlspecialchars($enquiry['message'] ?? '', ENT_QUOTES, 'UTF-8')); ?></td>
                        <td><?php echo htmlspecialchars($enquiry['created_at'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <form action="delete_enquiry.php" method="POST" onsubmit="return confirm('Remove this inquiry?');">
                                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                <input type="hidden" name="id" value="<?php echo (int) $enquiry['id']; ?>">
                                <button class="btn btn-outline-danger btn-sm" type="submit">Remove spam</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <h2 class="mt-5 market-page-title">Recent Login Activity</h2>
    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle">
            <thead><tr><th>Email</th><th>Result</th><th>Time</th></tr></thead>
            <tbody>
            <?php if ($login_activity->num_rows === 0): ?><tr><td colspan="3" class="text-center">No login attempts recorded yet.</td></tr><?php endif; ?>
            <?php while ($activity = $login_activity->fetch_assoc()): ?>
                <tr>
                    <td><?php echo e($activity['email']); ?></td>
                    <td><span class="badge <?php echo $activity['outcome'] === 'success' ? 'text-bg-success' : 'text-bg-warning'; ?>"><?php echo e(ucfirst($activity['outcome'])); ?></span></td>
                    <td><?php echo e($activity['attempted_at']); ?></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</main>
</body>
</html>
