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

$page_title = $p['product_title'] . ' — ' . SITE_NAME;
require_once __DIR__ . '/../../includes/header.php';
?>

<main class="py-4">
<div class="container">
    <nav aria-label="Breadcrumb" class="mb-4">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="catalog.php">Shop</a></li>
            <li class="breadcrumb-item"><a href="catalog.php?cat=<?= $p['cat_id'] ?>"><?= htmlspecialchars($p['cat_title']) ?></a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($p['product_title']) ?></li>
        </ol>
    </nav>

    <?php if ($cart_msg === 'success'): ?>
        <div class="alert alert-success d-flex flex-wrap align-items-center justify-content-between gap-2" role="status">
            Added to your cart. <a href="cart.php" class="alert-link">View cart</a>
        </div>
    <?php endif; ?>

    <div class="row g-4 g-lg-5">
        <div class="col-md-6">
            <div class="wall stand pb-4 overflow-hidden">
                <div class="stand-photo">
                    <img src="<?= PRODUCT_IMG_URL . htmlspecialchars($p['product_image']) ?>"
                         onerror="this.onerror=null;this.src='<?= SITE_URL ?>/assets/images/placeholder.png'"
                         alt="<?= htmlspecialchars($p['product_title']) ?>">
                </div>
                <div class="shelf-edge"></div>
            </div>
        </div>

        <div class="col-md-6">
            <h1><?= htmlspecialchars($p['product_title']) ?></h1>
            <p class="my-3"><span class="price price-lg"><small>RM</small><?= number_format($p['product_price'], 2) ?></span></p>
            <p><?= nl2br(htmlspecialchars($p['product_desc'] ?? '')) ?></p>

            <?php if ($p['product_stock'] > 0): ?>
                <p class="<?= $p['product_stock'] <= 10 ? 'fw-semibold text-danger' : 'text-muted' ?>">
                    <?= $p['product_stock'] <= 10 ? 'Only ' . $p['product_stock'] . ' left' : $p['product_stock'] . ' in stock' ?>
                </p>
                <form method="POST" class="mt-4">
                    <label class="form-label" for="qtyInput">Quantity</label>
                    <div class="d-flex flex-wrap gap-3">
                        <div class="qty">
                            <button type="button" id="qtyMinus" aria-label="One fewer">−</button>
                            <input type="number" name="qty" id="qtyInput" value="1" min="1" max="<?= $p['product_stock'] ?>">
                            <button type="button" id="qtyPlus" aria-label="One more">+</button>
                        </div>
                        <button type="submit" name="add_cart" value="1" class="btn btn-primary btn-lg">Add to cart</button>
                    </div>
                </form>
            <?php else: ?>
                <p class="fw-semibold text-danger">Out of stock</p>
                <a href="catalog.php?cat=<?= $p['cat_id'] ?>" class="btn btn-quiet">See similar products</a>
            <?php endif; ?>
        </div>
    </div>
</div>
</main>

<script>
const qtyInput = document.getElementById('qtyInput');
document.getElementById('qtyMinus')?.addEventListener('click', () => qtyInput.stepDown());
document.getElementById('qtyPlus')?.addEventListener('click', () => qtyInput.stepUp());
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
