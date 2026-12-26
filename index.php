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

$page_title = SITE_NAME;
require_once __DIR__ . '/includes/header.php';
?>

<main>
    <?php if (isset($_GET['welcome'])): ?>
        <div class="container py-3">
            <div class="alert alert-success mb-0" role="status">
                Your account is ready, <?= htmlspecialchars($_SESSION['customer_name'] ?? '') ?>. You can now check out and follow your orders.
            </div>
        </div>
    <?php endif; ?>

    <section class="wall pb-5">
        <div class="container">
            <div class="hero row gy-4 align-items-end">
                <div class="col-lg-7">
                    <h1>Pens, noodles, textbooks. Order from your room.</h1>
                </div>
                <div class="col-lg-5">
                    <form action="customer/pages/catalog.php" method="GET" role="search">
                        <label class="form-label" for="search">Search the shop</label>
                        <div class="d-flex gap-2">
                            <input type="search" id="search" name="search" class="form-control">
                            <button type="submit" class="btn btn-primary">Search</button>
                        </div>
                    </form>
                    <ul class="cat-list">
                        <?php foreach ($cats as $cat): ?>
                            <li><a href="customer/pages/catalog.php?cat=<?= $cat['cat_id'] ?>"><?= htmlspecialchars($cat['cat_title']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>

            <h2 class="visually-hidden">Newest products</h2>
            <div class="shelf">
                <?php foreach ($featured as $p) require __DIR__ . '/includes/product_item.php'; ?>
            </div>
            <p class="mt-4 mb-0"><a href="customer/pages/catalog.php" class="btn btn-primary">See all products</a></p>
        </div>
    </section>

    <section class="container py-5">
        <h2 class="mb-4">How ordering works</h2>
        <ol class="steps">
            <li><strong>Fill your cart</strong><p>Stock levels are live, so you can see what is left before you order.</p></li>
            <li><strong>Pay by online banking</strong><p>You pay through FPX on ToyyibPay. There is no receipt to upload.</p></li>
            <li><strong>Follow your order</strong><p>My orders shows when your payment is confirmed and when the order is complete.</p></li>
        </ol>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
