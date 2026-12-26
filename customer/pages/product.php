<?php
// ============================================================
// customer/pages/product.php
// Ko-UKM — Single Product Detail + Add to Cart
// ============================================================
require_once __DIR__ . '/../../config/db_connect.php';

$pdo = getDB();
$id  = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch product with category
$stmt = $pdo->prepare(
    'SELECT p.*, c.cat_title FROM products p
     JOIN categories c ON p.cat_id = c.cat_id
     WHERE p.product_id = ?'
);
$stmt->execute([$id]);
$p = $stmt->fetch();

if (!$p) {
    header('Location: catalog.php');
    exit;
}

// ── Handle Add-to-Cart POST ─────────────────────────────────
$cart_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_cart'])) {
    $qty = max(1, (int)($_POST['qty'] ?? 1));
    $qty = min($qty, $p['product_stock']); // can't exceed stock

    if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

    $key = 'p' . $p['product_id'];
    if (isset($_SESSION['cart'][$key])) {
        // Increase quantity (cap at stock)
        $new_qty = min($_SESSION['cart'][$key]['qty'] + $qty, $p['product_stock']);
        $_SESSION['cart'][$key]['qty'] = $new_qty;
    } else {
        $_SESSION['cart'][$key] = [
            'product_id'    => $p['product_id'],
            'product_title' => $p['product_title'],
            'product_price' => $p['product_price'],
            'product_image' => $p['product_image'],
            'qty'           => $qty,
        ];
    }
    $cart_msg = 'success';
}

$page_title = htmlspecialchars($p['product_title']) . ' — ' . SITE_NAME;
require_once __DIR__ . '/../../includes/header.php';
?>

<main class="py-4">
<div class="container">

    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?= SITE_URL ?>/index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="catalog.php">Catalog</a></li>
            <li class="breadcrumb-item"><a href="catalog.php?cat=<?= $p['cat_id'] ?>"><?= htmlspecialchars($p['cat_title']) ?></a></li>
            <li class="breadcrumb-item active"><?= htmlspecialchars($p['product_title']) ?></li>
        </ol>
    </nav>

    <?php if ($cart_msg === 'success'): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-cart-check-fill me-2"></i>
            <strong>Added to cart!</strong>
            <a href="cart.php" class="alert-link ms-2">View Cart →</a>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4 align-items-start">

        <!-- Image -->
        <div class="col-md-5">
            <div class="product-detail-img-wrap shadow-sm rounded overflow-hidden">
                <img src="<?= PRODUCT_IMG_URL . htmlspecialchars($p['product_image']) ?>"
                     onerror="this.src='<?= SITE_URL ?>/assets/images/placeholder.png'"
                     class="img-fluid w-100"
                     alt="<?= htmlspecialchars($p['product_title']) ?>">
            </div>
        </div>

        <!-- Details -->
        <div class="col-md-7">
            <span class="badge bg-primary mb-2"><?= htmlspecialchars($p['cat_title']) ?></span>
            <h1 class="product-detail-title"><?= htmlspecialchars($p['product_title']) ?></h1>
            <div class="product-detail-price mb-3">RM <?= number_format($p['product_price'], 2) ?></div>

            <!-- Stock indicator -->
            <div class="mb-3">
                <?php if ($p['product_stock'] > 10): ?>
                    <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>In Stock (<?= $p['product_stock'] ?> available)</span>
                <?php elseif ($p['product_stock'] > 0): ?>
                    <span class="badge bg-warning text-dark"><i class="bi bi-exclamation-circle me-1"></i>Low Stock — only <?= $p['product_stock'] ?> left!</span>
                <?php else: ?>
                    <span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Out of Stock</span>
                <?php endif; ?>
            </div>

            <p class="text-muted"><?= nl2br(htmlspecialchars($p['product_desc'] ?? '')) ?></p>

            <!-- Add to Cart -->
            <?php if ($p['product_stock'] > 0): ?>
            <form method="POST" class="mt-3">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <label class="fw-semibold mb-0">Quantity:</label>
                    <div class="input-group qty-group" style="width:140px;">
                        <button type="button" class="btn btn-outline-secondary" id="qtyMinus">−</button>
                        <input type="number" name="qty" id="qtyInput" value="1" min="1"
                               max="<?= $p['product_stock'] ?>" class="form-control text-center">
                        <button type="button" class="btn btn-outline-secondary" id="qtyPlus">+</button>
                    </div>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <button type="submit" name="add_cart" value="1" class="btn btn-primary btn-lg px-4">
                        <i class="bi bi-cart-plus me-2"></i>Add to Cart
                    </button>
                    <a href="cart.php" class="btn btn-outline-secondary btn-lg px-4">
                        <i class="bi bi-cart3 me-2"></i>View Cart
                    </a>
                </div>
            </form>
            <?php else: ?>
                <button class="btn btn-secondary btn-lg" disabled>Out of Stock</button>
            <?php endif; ?>
        </div>
    </div>
</div>
</main>

<script>
// Quantity +/- buttons
const qtyInput = document.getElementById('qtyInput');
const max      = parseInt(qtyInput?.max || 99);
document.getElementById('qtyMinus')?.addEventListener('click', () => {
    if (parseInt(qtyInput.value) > 1) qtyInput.value = parseInt(qtyInput.value) - 1;
});
document.getElementById('qtyPlus')?.addEventListener('click', () => {
    if (parseInt(qtyInput.value) < max) qtyInput.value = parseInt(qtyInput.value) + 1;
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>