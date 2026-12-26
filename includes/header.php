<?php
// ============================================================
// includes/header.php
// Ko-UKM — Shared HTML <head> + navbar for customer pages
// ============================================================
if (!defined('SITE_NAME')) {
    require_once __DIR__ . '/../config/db_connect.php';
}
$current_page = basename($_SERVER['PHP_SELF']);
$header_cats  = getDB()->query('SELECT cat_id, cat_title FROM categories ORDER BY cat_title')->fetchAll();
$header_cat   = $current_page === 'catalog.php' && empty($_GET['search']) ? (int)($_GET['cat'] ?? 0) : null;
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
    <div class="container header-main">
        <a class="logo" href="<?= SITE_URL ?>/index.php">Ko-UKM</a>
        <form class="header-search" action="<?= SITE_URL ?>/customer/pages/catalog.php" method="GET" role="search">
            <input type="search" name="search" class="form-control" placeholder="Search for products" aria-label="Search for products"
                   value="<?= $current_page === 'catalog.php' ? htmlspecialchars($_GET['search'] ?? '') : '' ?>">
            <button type="submit" class="btn btn-primary">Search</button>
        </form>
        <nav class="header-links" aria-label="Account">
            <?php if (isset($_SESSION['customer_id'])): ?>
                <a href="<?= SITE_URL ?>/customer/pages/orders.php" <?= $current_page === 'orders.php' ? 'aria-current="page"' : '' ?>>My orders</a>
                <a href="<?= SITE_URL ?>/customer/pages/logout.php">Log out</a>
            <?php else: ?>
                <a href="<?= SITE_URL ?>/customer/pages/login.php" <?= $current_page === 'login.php' ? 'aria-current="page"' : '' ?>>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></svg>Log in
                </a>
            <?php endif; ?>
            <a href="<?= SITE_URL ?>/customer/pages/cart.php" <?= $current_page === 'cart.php' ? 'aria-current="page"' : '' ?>>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 3h3l2.6 12.5h11L21 7H6"/><circle cx="9" cy="20" r="1.4"/><circle cx="17.5" cy="20" r="1.4"/></svg>Cart
                <?php if ($cart_count > 0): ?><span class="cart-count"><?= $cart_count ?></span><?php endif; ?>
            </a>
        </nav>
    </div>
    <nav class="header-cats" aria-label="Categories">
        <div class="container">
            <a href="<?= SITE_URL ?>/customer/pages/catalog.php" <?= $header_cat === 0 ? 'aria-current="page"' : '' ?>>All products</a>
            <?php foreach ($header_cats as $hc): ?>
                <a href="<?= SITE_URL ?>/customer/pages/catalog.php?cat=<?= $hc['cat_id'] ?>" <?= $header_cat === (int)$hc['cat_id'] ? 'aria-current="page"' : '' ?>><?= htmlspecialchars($hc['cat_title']) ?></a>
            <?php endforeach; ?>
        </div>
    </nav>
</header>
