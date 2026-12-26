<?php
// ============================================================
// includes/header.php
// Ko-UKM — Shared HTML <head> + navbar for customer pages
// ============================================================
if (!defined('SITE_NAME')) {
    require_once __DIR__ . '/../config/db_connect.php';
}
$current_page = basename($_SERVER['PHP_SELF']);
$cart_count   = isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'qty')) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title ?? SITE_NAME) ?></title>

    <!-- Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="<?= SITE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>

<!-- ── Top Announcement Bar ── -->
<div class="topbar text-center py-1">
    <small><i class="bi bi-shop-window me-1"></i> Ko-UKM — Serving UKM Community Since 1970 &nbsp;|&nbsp; <i class="bi bi-clock me-1"></i> Mon–Fri 8am–5pm</small>
</div>

<!-- ── Main Navbar ── -->
<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top">
    <div class="container">
        <!-- Brand -->
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= SITE_URL ?>/index.php">
            <div class="brand-icon"><i class="bi bi-bag-heart-fill"></i></div>
            <div>
                <span class="brand-name">Ko-UKM</span>
                <span class="brand-sub d-block">Online Store</span>
            </div>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navMain">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= $current_page === 'index.php' ? 'active' : '' ?>" href="<?= SITE_URL ?>/index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $current_page === 'catalog.php' ? 'active' : '' ?>" href="<?= SITE_URL ?>/customer/pages/catalog.php">Catalog</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $current_page === 'cart.php' ? 'active' : '' ?>" href="<?= SITE_URL ?>/customer/pages/cart.php">
                        Cart <span class="badge bg-danger rounded-pill cart-badge"><?= $cart_count > 0 ? $cart_count : '' ?></span>
                    </a>
                </li>
            </ul>

            <div class="d-flex align-items-center gap-2">
                <?php if (isset($_SESSION['customer_id'])): ?>
                    <a href="<?= SITE_URL ?>/customer/pages/orders.php" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-box-seam me-1"></i>My Orders
                    </a>
                    <a href="<?= SITE_URL ?>/customer/pages/logout.php" class="btn btn-outline-danger btn-sm">
                        <i class="bi bi-box-arrow-right me-1"></i>Logout
                    </a>
                <?php else: ?>
                    <a href="<?= SITE_URL ?>/customer/pages/login.php" class="btn btn-outline-primary btn-sm">Login</a>
                    <a href="<?= SITE_URL ?>/customer/pages/register.php" class="btn btn-primary btn-sm">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>