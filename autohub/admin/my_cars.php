<?php
require_once __DIR__ . '/../includes/security.php';
$user_id = require_login('../login.php');
require_once __DIR__ . '/../includes/config.php';

$stmt = $conn->prepare('SELECT id, image, brand, model, price, status, moderation_status FROM cars WHERE user_id = ? ORDER BY id DESC');
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>

<title>My Cars</title>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="../assets/css/site.css" rel="stylesheet">

</head>

<body>

<?php
$site_nav_base = '../';
require __DIR__ . '/../includes/site_nav.php';
?>

<main class="market-page">
<section class="market-panel">

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="market-page-title mb-0">My Cars</h1>

<a href="../add_car.php"
class="btn btn-yellow">
Add New Car
</a>
</div>

<div class="table-responsive">
<table class="table table-striped table-hover align-middle">

<tr>
<th>Image</th>
<th>Brand</th>
<th>Model</th>
<th>Price</th>
<th>Listing status</th>
<th>Approval</th>
<th>Actions</th>
</tr>

<?php if ($result->num_rows === 0): ?>
<tr><td colspan="7" class="text-center text-secondary py-5">You have not listed any cars yet. Add a car to get started.</td></tr>
<?php endif; ?>

<?php while($car = $result->fetch_assoc()){ ?>

<tr>

<td>
<?php if (!empty($car['image'])): ?>
<img
src="../uploads/<?php echo htmlspecialchars(basename($car['image']), ENT_QUOTES, 'UTF-8'); ?>"
alt=""
width="100">
<?php endif; ?>
</td>

<td><?php echo htmlspecialchars($car['brand'], ENT_QUOTES, 'UTF-8'); ?></td>

<td><?php echo htmlspecialchars($car['model'], ENT_QUOTES, 'UTF-8'); ?></td>

<td>₦<?php echo number_format($car['price']); ?></td>
<td><?php echo htmlspecialchars($car['status'], ENT_QUOTES, 'UTF-8'); ?></td>
<td><?php echo htmlspecialchars($car['moderation_status'], ENT_QUOTES, 'UTF-8'); ?></td>

<td>

<a
href="edit_car.php?id=<?php echo (int) $car['id']; ?>"
class="btn btn-warning btn-sm">
Edit
</a>

<form action="delete_car.php" method="POST" class="d-inline" onsubmit="return confirm('Delete this car listing?');">
<input type="hidden" name="id" value="<?php echo (int) $car['id']; ?>">
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
<button type="submit" class="btn btn-danger btn-sm">
Delete
</button>
</form>

</td>

</tr>

<?php } ?>

</table>
</div>

</section>
</main>

</body>
</html>
<?php $stmt->close(); ?>