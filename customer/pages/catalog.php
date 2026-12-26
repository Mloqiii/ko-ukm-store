<?php
// ============================================================
// customer/pages/catalog.php
// Ko-UKM — Product Catalog with Category Filtering & Search
// ============================================================
require_once __DIR__ . '/../../config/db_connect.php';

$pdo = getDB();

// ── Fetch all categories for filter sidebar ─────────────────
$cats = $pdo->query('SELECT * FROM categories ORDER BY cat_title')->fetchAll();

// ── Build query based on filters ───────────────────────────
$selected_cat = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;
$search       = trim($_GET['search'] ?? '');

$sql    = 'SELECT p.*, c.cat_title FROM products p
           JOIN categories c ON p.cat_id = c.cat_id
           WHERE p.product_stock > 0';
$params = [];

if ($selected_cat > 0) {
    $sql    .= ' AND p.cat_id = ?';
    $params[] = $selected_cat;
}

if ($search !== '') {
    $sql    .= ' AND (p.product_title LIKE ? OR p.product_keywords LIKE ? OR p.product_desc LIKE ?)';
    $like    = '%' . $search . '%';
    $params  = array_merge($params, [$like, $like, $like]);
}

$sql .= ' ORDER BY p.product_id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$page_title = 'Catalog — ' . SITE_NAME;
require_once __DIR__ . '/../../includes/header.php';
?>

<main class="py-4">
<div class="container">

    <!-- Page heading -->
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h1 class="catalog-title mb-0">Product Catalog</h1>
            <p class="text-muted small mb-0">
                <?= count($products) ?> product<?= count($products) !== 1 ? 's' : '' ?> found
                <?= $search ? ' for "<strong>' . htmlspecialchars($search) . '</strong>"' : '' ?>
            </p>
        </div>
    </div>

    <div class="row g-4">

        <!-- ── Sidebar ── -->
        <div class="col-lg-3">
            <div class="card border-0 shadow-sm p-3 mb-3 sticky-sidebar">
                <!-- Search -->
                <form method="GET" class="mb-3">
                    <?php if ($selected_cat): ?>
                        <input type="hidden" name="cat" value="<?= $selected_cat ?>">
                    <?php endif; ?>
                    <label class="form-label fw-semibold small">Search Products</label>
                    <div class="input-group">
                        <input type="text" name="search" class="form-control"
                               placeholder="e.g. notebook…"
                               value="<?= htmlspecialchars($search) ?>">
                        <button class="btn btn-primary" type="submit">
                            <i class="bi bi-search"></i>
                        </button>
                    </div>
                </form>

                <hr class="my-2">

                <!-- Category filter -->
                <p class="fw-semibold small mb-2 text-uppercase text-muted">Categories</p>
                <ul class="list-unstyled mb-0">
                    <li class="mb-1">
                        <a href="catalog.php<?= $search ? '?search=' . urlencode($search) : '' ?>"
                           class="cat-link <?= $selected_cat === 0 ? 'active' : '' ?>">
                            <i class="bi bi-grid me-2"></i>All Products
                        </a>
                    </li>
                    <?php foreach ($cats as $cat): ?>
                    <li class="mb-1">
                        <a href="catalog.php?cat=<?= $cat['cat_id'] ?><?= $search ? '&search=' . urlencode($search) : '' ?>"
                           class="cat-link <?= $selected_cat === (int)$cat['cat_id'] ? 'active' : '' ?>">
                            <i class="bi bi-tag me-2"></i><?= htmlspecialchars($cat['cat_title']) ?>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <!-- ── Product Grid ── -->
        <div class="col-lg-9">
            <?php if (empty($products)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-search display-4 text-muted"></i>
                    <h4 class="mt-3 text-muted">No Products Found</h4>
                    <p class="text-muted">Try a different search or category.</p>
                    <a href="catalog.php" class="btn btn-primary">Clear Filters</a>
                </div>
            <?php else: ?>
            <div class="row row-cols-2 row-cols-md-3 g-3">
                <?php foreach ($products as $p): ?>
                <div class="col">
                    <div class="product-card card h-100 border-0 shadow-sm">

                        <!-- Product Image -->
                        <div class="product-img-wrap">
                            <img src="<?= PRODUCT_IMG_URL . htmlspecialchars($p['product_image']) ?>"
                                 onerror="this.src='<?= SITE_URL ?>/assets/images/placeholder.png'"
                                 class="card-img-top product-img"
                                 alt="<?= htmlspecialchars($p['product_title']) ?>">
                            <!-- Category badge -->
                            <span class="badge bg-primary cat-badge"><?= htmlspecialchars($p['cat_title']) ?></span>
                            <!-- Stock low warning -->
                            <?php if ($p['product_stock'] <= 10): ?>
                                <span class="badge bg-warning text-dark stock-badge">Only <?= $p['product_stock'] ?> left!</span>
                            <?php endif; ?>
                        </div>

                        <div class="card-body d-flex flex-column p-3">
                            <h6 class="card-title product-name mb-1">
                                <?= htmlspecialchars($p['product_title']) ?>
                            </h6>
                            <p class="card-text text-muted small flex-grow-1 mb-2">
                                <?= htmlspecialchars(substr($p['product_desc'] ?? '', 0, 60)) ?>…
                            </p>
                            <div class="d-flex align-items-center justify-content-between mt-auto">
                                <span class="product-price">RM <?= number_format($p['product_price'], 2) ?></span>
                                <a href="product.php?id=<?= $p['product_id'] ?>" class="btn btn-sm btn-primary">
                                    View
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

    </div>
</div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>