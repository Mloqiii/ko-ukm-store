<?php
// ============================================================
// customer/pages/cart.php
// Ko-UKM — Shopping Cart (session-based)
// ============================================================
require_once __DIR__ . '/../../config/db_connect.php';

// ── Handle cart actions ─────────────────────────────────────
if (isset($_POST['remove'])) {
    $key = $_POST['remove'];
    unset($_SESSION['cart'][$key]);
    header('Location: cart.php');
    exit;
}

if (isset($_POST['update'])) {
    foreach ($_SESSION['cart'] as $key => &$item) {
        $new_qty = (int)($_POST['qty'][$key] ?? 1);
        if ($new_qty < 1) {
            unset($_SESSION['cart'][$key]);
        } else {
            $item['qty'] = $new_qty;
        }
    }
    unset($item);
    header('Location: cart.php?updated=1');
    exit;
}

if (isset($_POST['clear'])) {
    $_SESSION['cart'] = [];
    header('Location: cart.php');
    exit;
}

$cart  = $_SESSION['cart'] ?? [];
$total = 0;
foreach ($cart as $item) {
    $total += $item['product_price'] * $item['qty'];
}

$page_title = 'Cart — ' . SITE_NAME;
require_once __DIR__ . '/../../includes/header.php';
?>

<main class="py-5">
<div class="container">
    <h1 class="mb-4">Your cart</h1>

    <?php if (isset($_GET['updated'])): ?>
        <div class="alert alert-success" role="status">Cart updated.</div>
    <?php endif; ?>

    <?php if (empty($cart)): ?>
        <div class="empty wall rounded-3">
            <h2>Your cart is empty</h2>
            <p>Add something from the shop and it will wait for you here.</p>
            <a href="catalog.php" class="btn btn-primary">Go to the shop</a>
        </div>
    <?php else: ?>

    <div class="row g-4">
        <div class="col-lg-8">
            <form method="POST">
                <div class="panel">
                    <table class="table stack">
                        <thead>
                            <tr><th>Product</th><th>Price</th><th>Quantity</th><th>Subtotal</th><th><span class="visually-hidden">Remove</span></th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($cart as $key => $item): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3 text-start">
                                    <img src="<?= PRODUCT_IMG_URL . htmlspecialchars($item['product_image']) ?>" alt="" class="thumb"
                                         onerror="this.onerror=null;this.src='<?= SITE_URL ?>/assets/images/placeholder.png'">
                                    <span class="fw-semibold"><?= htmlspecialchars($item['product_title']) ?></span>
                                </div>
                            </td>
                            <td data-label="Price" class="num text-nowrap">RM <?= number_format($item['product_price'], 2) ?></td>
                            <td data-label="Quantity">
                                <input type="number" name="qty[<?= $key ?>]" value="<?= $item['qty'] ?>" min="1" max="99"
                                       aria-label="Quantity of <?= htmlspecialchars($item['product_title']) ?>"
                                       class="form-control form-control-sm" style="width:80px">
                            </td>
                            <td data-label="Subtotal" class="num fw-semibold text-nowrap">RM <?= number_format($item['product_price'] * $item['qty'], 2) ?></td>
                            <td>
                                <button type="submit" form="removeForm_<?= $key ?>" class="btn-remove"
                                        aria-label="Remove <?= htmlspecialchars($item['product_title']) ?>">Remove</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="d-flex flex-wrap justify-content-between gap-2 mt-3">
                    <button type="submit" name="update" value="1" class="btn btn-quiet">Update quantities</button>
                    <button type="submit" name="clear" value="1" class="btn-remove" onclick="return confirm('Remove everything from your cart?')">Empty cart</button>
                </div>
            </form>

            <?php foreach ($cart as $key => $item): ?>
            <form method="POST" id="removeForm_<?= $key ?>" hidden>
                <input type="hidden" name="remove" value="<?= $key ?>">
            </form>
            <?php endforeach; ?>
        </div>

        <div class="col-lg-4">
            <div class="summary">
                <h2 class="mb-3">Order summary</h2>
                <dl>
                    <dt>Subtotal</dt><dd>RM <?= number_format($total, 2) ?></dd>
                    <dt>Delivery</dt><dd>Free</dd>
                    <dt class="total">Total</dt><dd class="total">RM <?= number_format($total, 2) ?></dd>
                </dl>
                <?php if (isset($_SESSION['customer_id'])): ?>
                    <a href="checkout.php" class="btn btn-primary btn-lg w-100 mt-4">Check out</a>
                <?php else: ?>
                    <a href="login.php?redirect=<?= urlencode(SITE_URL . '/customer/pages/checkout.php') ?>" class="btn btn-primary btn-lg w-100 mt-4">Log in to check out</a>
                <?php endif; ?>
                <a href="catalog.php" class="btn btn-quiet w-100 mt-2">Keep shopping</a>
            </div>
        </div>
    </div>

    <?php endif; ?>
</div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
