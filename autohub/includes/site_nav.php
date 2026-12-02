<?php
$site_nav_admin = isset($site_nav_admin) && $site_nav_admin === true;
$site_nav_base = isset($site_nav_base) && is_string($site_nav_base) ? $site_nav_base : null;
if ($site_nav_base === null) {
    $site_nav_script_dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    if ($site_nav_admin) {
        $site_nav_script_dir = dirname($site_nav_script_dir);
    }
    $site_nav_base = rtrim($site_nav_script_dir, '/') . '/';
    if ($site_nav_base === '//') {
        $site_nav_base = '/';
    }
}
$site_nav_e = static function (string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
};
?>
<nav class="site-main-navbar" aria-label="Main navigation">
    <div class="site-navbar-inner">
        <a class="site-logo" href="<?php echo $site_nav_e($site_nav_base . 'index.php'); ?>">
            <img class="site-logo-image" src="<?php echo $site_nav_e($site_nav_base . 'assets/images/marketplace-logo.png'); ?>" alt="">
            <span>Car <span class="site-logo-light">Marketplace</span></span>
        </a>
        <div class="site-nav-links">
            <a class="site-nav-link" href="<?php echo $site_nav_e($site_nav_base . 'index.php'); ?>">Home</a>
            <details class="site-nav-dropdown">
                <summary>Cars <span aria-hidden="true">⌄</span></summary>
                <div class="site-nav-dropdown-menu">
                    <a href="<?php echo $site_nav_e($site_nav_base . 'cars/'); ?>">All cars</a>
                    <a href="<?php echo $site_nav_e($site_nav_base . 'cars/toyota'); ?>">Toyota</a>
                    <a href="<?php echo $site_nav_e($site_nav_base . 'cars/mercedes-benz'); ?>">Mercedes-Benz</a>
                    <a href="<?php echo $site_nav_e($site_nav_base . 'cars/lexus'); ?>">Lexus</a>
                    <a href="<?php echo $site_nav_e($site_nav_base . 'cars/honda'); ?>">Honda</a>
                    <a href="<?php echo $site_nav_e($site_nav_base . 'cars/hyundai'); ?>">Hyundai</a>
                    <a href="<?php echo $site_nav_e($site_nav_base . 'cars/bmw'); ?>">BMW</a>
                </div>
            </details>
            <a class="site-nav-link" href="<?php echo $site_nav_e($site_nav_base . 'brands'); ?>">Brands</a>
            <a class="site-nav-link" href="<?php echo $site_nav_e($site_nav_base . 'pricing'); ?>">Prices</a>
            <a class="site-nav-link" href="<?php echo $site_nav_e($site_nav_base . 'sellers'); ?>">Sellers</a>
            <a class="site-nav-link" href="<?php echo $site_nav_e($site_nav_base . 'blog'); ?>">Blog</a>
            <?php if ($site_nav_admin): ?>
                <a class="site-nav-link" href="<?php echo $site_nav_e($site_nav_base . 'admin/users.php'); ?>">Users</a>
                <a class="site-nav-link" href="<?php echo $site_nav_e($site_nav_base . 'admin/reports.php'); ?>">Reports</a>
            <?php endif; ?>
        </div>
        <div class="site-nav-actions">
            <?php if ($site_nav_admin): ?>
                <a class="btn btn-yellow site-nav-post" href="<?php echo $site_nav_e($site_nav_base . 'add_car.php'); ?>">＋ <span>Post ad</span></a>
                <form action="<?php echo $site_nav_e($site_nav_base . 'logout.php'); ?>" method="POST" class="m-0">
                    <input type="hidden" name="csrf_token" value="<?php echo $site_nav_e(csrf_token()); ?>">
                    <button type="submit" class="site-login-link">Log out</button>
                </form>
            <?php elseif (isset($_SESSION['user_id'])): ?>
                <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                    <a href="<?php echo $site_nav_e($site_nav_base . 'admin/index.php'); ?>" class="site-login-link">Admin</a>
                <?php endif; ?>
                <a href="<?php echo $site_nav_e($site_nav_base . 'add_car.php'); ?>" class="btn btn-yellow site-nav-post">＋ <span>Post ad</span></a>
                <a href="<?php echo $site_nav_e($site_nav_base . 'dashboard.php'); ?>" class="site-login-link">My account</a>
            <?php else: ?>
                <a href="<?php echo $site_nav_e($site_nav_base . 'add_car.php'); ?>" class="btn btn-yellow site-nav-post">＋ <span>Post ad</span></a>
                <a href="<?php echo $site_nav_e($site_nav_base . 'login.php'); ?>" class="site-login-link"><span class="site-login-icon" aria-hidden="true">●</span> Log in</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
