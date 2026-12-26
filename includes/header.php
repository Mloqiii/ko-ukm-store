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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@75..100,400..900&display=swap" rel="stylesheet">
    <link href="<?= SITE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>

<header class="site-header">
    <div class="container">
        <a class="brand" href="<?= SITE_URL ?>/index.php">
            <span class="brand-label">Ko-UKM</span> Online Store
        </a>
        <nav class="site-nav" aria-label="Main">
            <a href="<?= SITE_URL ?>/customer/pages/catalog.php" <?= $current_page === 'catalog.php' ? 'aria-current="page"' : '' ?>>Shop</a>
            <a href="<?= SITE_URL ?>/customer/pages/cart.php" <?= $current_page === 'cart.php' ? 'aria-current="page"' : '' ?>>
                Cart<?php if ($cart_count > 0): ?> <span class="cart-count"><?= $cart_count ?></span><?php endif; ?>
            </a>
            <?php if (isset($_SESSION['customer_id'])): ?>
                <a href="<?= SITE_URL ?>/customer/pages/orders.php" <?= $current_page === 'orders.php' ? 'aria-current="page"' : '' ?>>My orders</a>
                <a href="<?= SITE_URL ?>/customer/pages/logout.php" class="push">Log out</a>
            <?php else: ?>
                <a href="<?= SITE_URL ?>/customer/pages/login.php" class="push" <?= $current_page === 'login.php' ? 'aria-current="page"' : '' ?>>Log in</a>
                <a href="<?= SITE_URL ?>/customer/pages/register.php" class="btn btn-primary btn-sm">Create account</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
