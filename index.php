<?php
// ============================================================
// index.php  — Ko-UKM Online Store Homepage
// ============================================================
require_once __DIR__ . '/config/db_connect.php';

$pdo = getDB();

// Featured products (latest 8 in stock)
$featured = $pdo->query(
    'SELECT p.*, c.cat_title FROM products p
     JOIN categories c ON p.cat_id = c.cat_id
     WHERE p.product_stock > 0
     ORDER BY p.product_id DESC LIMIT 8'
)->fetchAll();

// Categories with product count
$cats = $pdo->query(
    'SELECT c.*, COUNT(p.product_id) as prod_count
     FROM categories c
     LEFT JOIN products p ON c.cat_id = p.cat_id AND p.product_stock > 0
     GROUP BY c.cat_id
     ORDER BY prod_count DESC'
)->fetchAll();

$page_title = SITE_NAME . ' — UKM Cooperative Online Store';
require_once __DIR__ . '/includes/header.php';
?>

<!-- ── Hero Banner ──────────────────────────────────────────── -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center py-5">
            <div class="col-lg-6">
                <span class="badge bg-warning text-dark mb-3 px-3 py-2"> UKM Students & Staff</span>
                <h1 class="hero-title">Your Campus<br>Store  <span class="text-primary">Online</span></h1>
                <p class="hero-sub text-muted mb-4">
                    Shop stationery, food, apparel, books and more, all from the official UKM Cooperative Store. Fast, convenient, and affordable.
                </p>
                <div class="d-flex gap-3 flex-wrap">
                    <a href="customer/pages/catalog.php" class="btn btn-primary btn-lg px-4">
                        <i class="bi bi-grid me-2"></i>Shop Now
                    </a>
                    <?php if (!isset($_SESSION['customer_id'])): ?>
                    <a href="customer/pages/register.php" class="btn btn-outline-primary btn-lg px-4">
                        <i class="bi bi-person-plus me-2"></i>Join Free
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-6 text-center mt-4 mt-lg-0">
                <div class="hero-illustration">
                    <i class="bi bi-shop-window"></i>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ── Welcome flash message ──────────────────────────────── -->
<?php if (isset($_GET['welcome'])): ?>
<div class="container mt-3">
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-star-fill me-2 text-warning"></i>
        Welcome, <strong><?= htmlspecialchars($_SESSION['customer_name'] ?? 'friend') ?></strong>! Your Ko-UKM account is ready. Happy shopping!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
</div>
<?php endif; ?>

<!-- ── Category Chips ─────────────────────────────────────── -->
<section class="py-4 bg-light">
    <div class="container">
        <h2 class="section-title text-center mb-4">Shop by Category</h2>
        <div class="d-flex flex-wrap gap-3 justify-content-center">
            <?php foreach ($cats as $cat): ?>
            <a href="customer/pages/catalog.php?cat=<?= $cat['cat_id'] ?>"
               class="cat-chip btn btn-outline-primary">
                <i class="bi bi-tag me-2"></i><?= htmlspecialchars($cat['cat_title']) ?>
                <span class="badge bg-primary ms-1"><?= $cat['prod_count'] ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ── Featured Products ──────────────────────────────────── -->
<section class="py-5">
    <div class="container">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <h2 class="section-title mb-0">Featured Products</h2>
            <a href="customer/pages/catalog.php" class="btn btn-outline-primary btn-sm">
                View All <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
        <div class="row row-cols-2 row-cols-md-4 g-3">
            <?php foreach ($featured as $p): ?>
            <div class="col">
                <div class="product-card card h-100 border-0 shadow-sm">
                    <div class="product-img-wrap">
                        <img src="<?= PRODUCT_IMG_URL . htmlspecialchars($p['product_image']) ?>"
                             onerror="this.src='<?= SITE_URL ?>/assets/images/placeholder.png'"
                             class="card-img-top product-img"
                             alt="<?= htmlspecialchars($p['product_title']) ?>">
                        <span class="badge bg-primary cat-badge"><?= htmlspecialchars($p['cat_title']) ?></span>
                    </div>
                    <div class="card-body d-flex flex-column p-3">
                        <h6 class="card-title product-name mb-1"><?= htmlspecialchars($p['product_title']) ?></h6>
                        <div class="d-flex align-items-center justify-content-between mt-auto">
                            <span class="product-price">RM <?= number_format($p['product_price'], 2) ?></span>
                            <a href="customer/pages/product.php?id=<?= $p['product_id'] ?>"
                               class="btn btn-sm btn-primary">View</a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ── Features strip ─────────────────────────────────────── -->
<section class="py-4 bg-light">
    <div class="container">
        <div class="row g-4 text-center">
            <div class="col-6 col-md-3">
                <div class="feature-icon"><i class="bi bi-shield-check"></i></div>
                <h6 class="mt-2 mb-0 fw-semibold">Halal Certified</h6>
                <p class="text-muted small mb-0">All food products</p>
            </div>
            <div class="col-6 col-md-3">
                <div class="feature-icon"><i class="bi bi-tag-heart"></i></div>
                <h6 class="mt-2 mb-0 fw-semibold">Best Prices</h6>
                <p class="text-muted small mb-0">Co-op member prices</p>
            </div>
            <div class="col-6 col-md-3">
                <div class="feature-icon"><i class="bi bi-headset"></i></div>
                <h6 class="mt-2 mb-0 fw-semibold">Support</h6>
                <p class="text-muted small mb-0">Mon–Fri 8am–5pm</p>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>