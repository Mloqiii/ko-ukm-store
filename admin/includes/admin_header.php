<?php
// ============================================================
// admin/includes/admin_header.php
// Shared admin layout: <head> + sidebar + topbar
// ============================================================
$admin_page = basename($_SERVER['PHP_SELF']);
?>
<?php
$admin_menu = [
    ''          => ['dashboard.php' => 'Dashboard'],
    'Catalogue' => ['products.php' => 'Products', 'categories.php' => 'Categories'],
    'Store'     => ['orders.php' => 'Orders', 'customers.php' => 'Customers', 'reports.php' => 'Sales report'],
];
$menu_page = in_array($admin_page, ['add_product.php', 'edit_product.php']) ? 'products.php' : $admin_page;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($admin_title ?? 'Admin') ?> — Ko-UKM Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@75..100,400..900&display=swap" rel="stylesheet">
    <link href="<?= SITE_URL ?>/assets/css/style.css" rel="stylesheet">
    <link href="<?= SITE_URL ?>/admin/css/admin.css" rel="stylesheet">
</head>
<body class="admin-body">

<nav class="admin-sidebar" id="adminSidebar" aria-label="Admin">
    <a class="brand" href="<?= SITE_URL ?>/admin/dashboard.php"><span class="brand-label">Ko-UKM</span> Admin</a>
    <ul>
        <?php foreach ($admin_menu as $group => $links): ?>
            <?php if ($group): ?><li class="group"><?= $group ?></li><?php endif; ?>
            <?php foreach ($links as $file => $label): ?>
                <li><a href="<?= SITE_URL ?>/admin/<?= $file ?>" <?= $menu_page === $file ? 'aria-current="page"' : '' ?>><?= $label ?></a></li>
            <?php endforeach; ?>
        <?php endforeach; ?>
        <li class="group">Account</li>
        <li><a href="<?= SITE_URL ?>/index.php" target="_blank" rel="noopener">Open the shop</a></li>
        <li><a href="<?= SITE_URL ?>/admin/logout.php">Log out</a></li>
    </ul>
</nav>
<div class="admin-scrim"></div>

<div class="admin-main">
    <div class="admin-topbar">
        <button type="button" class="btn btn-quiet btn-sm" id="sidebarToggle" aria-controls="adminSidebar" aria-expanded="false">Menu</button>
        <span class="ms-auto text-muted">Logged in as <?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin') ?></span>
    </div>
    <main class="admin-content">
