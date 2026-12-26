<?php
// ============================================================
// admin/includes/admin_header.php
// Shared admin layout: <head> + sidebar + topbar
// ============================================================
$admin_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($admin_title ?? 'Admin') ?> — Ko-UKM Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= SITE_URL ?>/assets/css/style.css" rel="stylesheet">
    <link href="<?= SITE_URL ?>/admin/css/admin.css" rel="stylesheet">
</head>
<body class="admin-body">

<!-- ── Sidebar ── -->
<nav class="admin-sidebar" id="adminSidebar">
    <div class="sidebar-brand">
        <i class="bi bi-bag-heart-fill me-2"></i>
        <span>Ko-UKM Admin</span>
    </div>
    <ul class="sidebar-nav">
        <li>
            <a href="<?= SITE_URL ?>/admin/dashboard.php"
               class="<?= $admin_page === 'dashboard.php' ? 'active' : '' ?>">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
        </li>
        <li class="sidebar-heading">Catalogue</li>
        <li>
            <a href="<?= SITE_URL ?>/admin/products.php"
               class="<?= in_array($admin_page, ['products.php','add_product.php','edit_product.php']) ? 'active' : '' ?>">
                <i class="bi bi-box-seam"></i> Products
            </a>
        </li>
        <li>
            <a href="<?= SITE_URL ?>/admin/categories.php"
               class="<?= $admin_page === 'categories.php' ? 'active' : '' ?>">
                <i class="bi bi-tags"></i> Categories
            </a>
        </li>
        <li class="sidebar-heading">Store</li>
        <li>
            <a href="<?= SITE_URL ?>/admin/orders.php"
               class="<?= $admin_page === 'orders.php' ? 'active' : '' ?>">
                <i class="bi bi-cart-check"></i> Orders
            </a>
        </li>
        <li>
            <a href="<?= SITE_URL ?>/admin/customers.php"
               class="<?= $admin_page === 'customers.php' ? 'active' : '' ?>">
                <i class="bi bi-people"></i> Customers
            </a>
        </li>
        <li>
            <a href="<?= SITE_URL ?>/admin/reports.php"
               class="<?= $admin_page === 'reports.php' ? 'active' : '' ?>">
                <i class="bi bi-bar-chart-line"></i> Sales Report
            </a>
        </li>
        <li class="sidebar-heading">Account</li>
        <li>
            <a href="<?= SITE_URL ?>/index.php" target="_blank">
                <i class="bi bi-shop"></i> View Store
            </a>
        </li>
        <li>
            <a href="<?= SITE_URL ?>/admin/logout.php" class="text-danger-link">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </li>
    </ul>
</nav>

<!-- ── Main Content Area ── -->
<div class="admin-main" id="adminMain">

    <!-- Topbar -->
    <div class="admin-topbar d-flex align-items-center justify-content-between px-4">
        <button class="btn btn-link text-dark p-0" id="sidebarToggle">
            <i class="bi bi-list fs-5"></i>
        </button>
        <div class="d-flex align-items-center gap-3">
            <span class="text-muted small"><i class="bi bi-person-circle me-1"></i><?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin') ?></span>
        </div>
    </div>

    <!-- Page Content Wrapper -->
    <div class="admin-content p-4">