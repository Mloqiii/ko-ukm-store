<?php
// ============================================================
// customer/pages/catalog.php
// Ko-UKM — Product Catalog with Category Filtering & Search
// ============================================================
require_once __DIR__ . '/../../config/db_connect.php';

$pdo = getDB();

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

// Only these sort orders can reach the query
$sorts = [
    'new'  => ['Newest', 'p.product_id DESC'],
    'low'  => ['Price: low to high', 'p.product_price ASC'],
    'high' => ['Price: high to low', 'p.product_price DESC'],
    'name' => ['Name', 'p.product_title ASC'],
];
$sort = isset($sorts[$_GET['sort'] ?? '']) ? $_GET['sort'] : 'new';
$sql .= ' ORDER BY ' . $sorts[$sort][1];

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$heading = 'All products';
if ($selected_cat > 0) {
    $cat = $pdo->prepare('SELECT cat_title FROM categories WHERE cat_id = ?');
    $cat->execute([$selected_cat]);
    $heading = $cat->fetchColumn() ?: 'Products';
}
if ($search !== '') $heading = 'Results for “' . $search . '”';

$page_title = $heading . ' — ' . SITE_NAME;
require_once __DIR__ . '/../../includes/header.php';
?>

<main class="container pt-4">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
        <div>
            <h1 class="mb-1"><?= htmlspecialchars($heading) ?></h1>
            <p class="text-muted mb-0"><?= count($products) ?> product<?= count($products) !== 1 ? 's' : '' ?></p>
        </div>
        <?php if (count($products) > 1): ?>
        <form method="GET" class="d-flex align-items-center gap-2">
            <?php if ($selected_cat): ?><input type="hidden" name="cat" value="<?= $selected_cat ?>"><?php endif; ?>
            <?php if ($search !== ''): ?><input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>"><?php endif; ?>
            <label for="sort" class="text-nowrap">Sort by</label>
            <select id="sort" name="sort" class="form-select form-select-sm" onchange="this.form.submit()">
                <?php foreach ($sorts as $key => [$label]): ?>
                    <option value="<?= $key ?>" <?= $sort === $key ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
            <noscript><button type="submit" class="btn btn-quiet btn-sm">Sort</button></noscript>
        </form>
        <?php endif; ?>
    </div>

    <?php if (empty($products)): ?>
        <div class="empty wall rounded-3">
            <h2>No products found</h2>
            <p>Try a shorter word, or look through every product.</p>
            <a href="catalog.php" class="btn btn-primary">Show all products</a>
        </div>
    <?php else: ?>
        <div class="products">
            <?php foreach ($products as $p) require __DIR__ . '/../../includes/product_card.php'; ?>
        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
