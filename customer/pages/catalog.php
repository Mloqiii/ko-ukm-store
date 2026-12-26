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

$page_title = 'Shop — ' . SITE_NAME;
require_once __DIR__ . '/../../includes/header.php';
?>

<main class="wall py-5">
<div class="container">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-3">
            <form method="GET" role="search" class="mb-4">
                <?php if ($selected_cat): ?>
                    <input type="hidden" name="cat" value="<?= $selected_cat ?>">
                <?php endif; ?>
                <label class="form-label" for="search">Search</label>
                <div class="d-flex gap-2">
                    <input type="search" id="search" name="search" class="form-control" value="<?= htmlspecialchars($search) ?>">
                    <button class="btn btn-primary" type="submit">Go</button>
                </div>
            </form>
            <h2>Categories</h2>
            <ul class="filter-list">
                <li><a href="catalog.php<?= $search ? '?search=' . urlencode($search) : '' ?>" <?= $selected_cat === 0 ? 'aria-current="true"' : '' ?>>All products</a></li>
                <?php foreach ($cats as $cat): ?>
                <li>
                    <a href="catalog.php?cat=<?= $cat['cat_id'] ?><?= $search ? '&search=' . urlencode($search) : '' ?>"
                       <?= $selected_cat === (int)$cat['cat_id'] ? 'aria-current="true"' : '' ?>><?= htmlspecialchars($cat['cat_title']) ?></a>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="col-lg-9">
            <h1 class="mb-1">Shop</h1>
            <p class="text-muted">
                <?= count($products) ?> product<?= count($products) !== 1 ? 's' : '' ?><?= $search !== '' ? ' matching “' . htmlspecialchars($search) . '”' : '' ?>
            </p>
            <?php if (empty($products)): ?>
                <div class="empty">
                    <h2>Nothing matches that search</h2>
                    <p>Try a shorter word, or look through every category.</p>
                    <a href="catalog.php" class="btn btn-primary">Show all products</a>
                </div>
            <?php else: ?>
                <div class="shelf shelf-3">
                    <?php foreach ($products as $p) require __DIR__ . '/../../includes/product_item.php'; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
