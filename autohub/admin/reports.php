<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/config.php';

$reports_stmt = $conn->prepare(
    'SELECT listing_reports.id, listing_reports.car_id, listing_reports.reason, listing_reports.reporter_email,
            listing_reports.status, listing_reports.created_at, cars.brand, cars.model
     FROM listing_reports
     JOIN cars ON cars.id = listing_reports.car_id
     ORDER BY (listing_reports.status = "New") DESC, listing_reports.created_at DESC'
);
$reports_stmt->execute();
$reports = $reports_stmt->get_result();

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
    <title>Listing Reports | Car Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/site.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-dark market-dark"><div class="container"><a class="navbar-brand" href="index.php">Car Marketplace Admin</a><a class="btn btn-outline-light" href="index.php">Dashboard</a></div></nav>
<main class="container py-4">
    <h1 class="market-page-title mb-4">Reported Listings</h1>
    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle">
            <thead><tr><th>Car</th><th>Reason</th><th>Reporter</th><th>Status</th><th>Reported</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if ($reports->num_rows === 0): ?><tr><td colspan="6" class="text-center">No reports received.</td></tr><?php endif; ?>
            <?php while ($report = $reports->fetch_assoc()): ?>
                <tr>
                    <td><?php echo e(trim($report['brand'] . ' ' . $report['model'])); ?></td>
                    <td><?php echo nl2br(e($report['reason'])); ?></td>
                    <td><?php echo e($report['reporter_email'] ?? 'Not provided'); ?></td>
                    <td><?php echo e($report['status']); ?></td>
                    <td><?php echo e($report['created_at']); ?></td>
                    <td class="text-nowrap">
                        <?php if ($report['status'] === 'New'): ?>
                            <form action="report_action.php" method="POST" class="d-inline">
                                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                <input type="hidden" name="id" value="<?php echo (int) $report['id']; ?>">
                                <input type="hidden" name="action" value="review">
                                <button class="btn btn-outline-dark btn-sm" type="submit">Mark reviewed</button>
                            </form>
                        <?php endif; ?>
                        <form action="delete_car.php" method="POST" class="d-inline" onsubmit="return confirm('Delete this reported car listing?');">
                            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                            <input type="hidden" name="id" value="<?php echo (int) $report['car_id']; ?>">
                            <button class="btn btn-danger btn-sm" type="submit">Delete listing</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</main>
</body>
</html>
