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
    'SELECT c.*, COUNT(p.product_id) as prod_count, MIN(p.product_image) as cat_image
     FROM categories c
     LEFT JOIN products p ON c.cat_id = p.cat_id AND p.product_stock > 0
     GROUP BY c.cat_id
     ORDER BY prod_count DESC'
)->fetchAll();

$page_title = SITE_NAME;
require_once __DIR__ . '/includes/header.php';
?>

<main class="container">
    <?php if (isset($_GET['welcome'])): ?>
        <div class="alert alert-success mt-3 mb-0" role="status">
            Your account is ready, <?= htmlspecialchars($_SESSION['customer_name'] ?? '') ?>. You can now check out and follow your orders.
        </div>
    <?php endif; ?>

    <section class="banner">
        <div>
            <h1>Campus essentials, delivered to your college</h1>
            <p>Stationery, snacks, UKM clothing and textbooks from the co-op, with free delivery.</p>
            <a href="customer/pages/catalog.php" class="btn btn-primary btn-lg">Shop all products</a>
        </div>
        <div class="banner-photos">
            <?php foreach (array_slice($featured, 2, 3) as $p): ?>
                <a class="photo" href="customer/pages/product.php?id=<?= $p['product_id'] ?>">
                    <img src="<?= PRODUCT_IMG_URL . htmlspecialchars($p['product_image']) ?>" alt="<?= htmlspecialchars($p['product_title']) ?>"
                         onerror="this.onerror=null;this.src='<?= SITE_URL ?>/assets/images/placeholder.png'">
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="section">
        <div class="section-head"><h2>Shop by category</h2></div>
        <div class="cats">
            <?php foreach ($cats as $cat): if (!$cat['prod_count']) continue; ?>
                <a href="customer/pages/catalog.php?cat=<?= $cat['cat_id'] ?>">
                    <span class="photo"><img src="<?= PRODUCT_IMG_URL . htmlspecialchars($cat['cat_image']) ?>" alt=""
                        onerror="this.onerror=null;this.src='<?= SITE_URL ?>/assets/images/placeholder.png'"></span>
                    <?= htmlspecialchars($cat['cat_title']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="section">
        <div class="section-head"><h2>New in</h2><a href="customer/pages/catalog.php">View all</a></div>
        <div class="products">
            <?php foreach ($featured as $p) require __DIR__ . '/includes/product_card.php'; ?>
        </div>
    </section>

    <section class="promises" aria-label="Shopping with us">
        <div><h2>Free delivery</h2><p>Every order is delivered free on campus.</p></div>
        <div><h2>Pay by online banking</h2><p>FPX through ToyyibPay, with nothing to upload.</p></div>
        <div><h2>Follow your order</h2><p>See when it is paid and completed in My orders.</p></div>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
