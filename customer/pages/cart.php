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

<main class="py-4">
<div class="container">

    <h1 class="catalog-title mb-4"><i class="bi bi-cart3 me-2"></i>Shopping Cart</h1>

    <?php if (isset($_GET['updated'])): ?>
        <div class="alert alert-info alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i>Cart updated.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (empty($cart)): ?>
        <div class="text-center py-5">
            <i class="bi bi-cart-x display-3 text-muted"></i>
            <h4 class="mt-3 text-muted">Your cart is empty</h4>
            <a href="catalog.php" class="btn btn-primary mt-3">
                <i class="bi bi-grid me-2"></i>Browse Products
            </a>
        </div>
    <?php else: ?>

    <div class="row g-4">
        <div class="col-lg-8">
            <form method="POST">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3">Product</th>
                                        <th>Price</th>
                                        <th style="width:120px">Qty</th>
                                        <th>Subtotal</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($cart as $key => $item): ?>
                                <tr>
                                    <td class="ps-3">
                                        <div class="d-flex align-items-center gap-3">
                                            <img src="<?= PRODUCT_IMG_URL . htmlspecialchars($item['product_image']) ?>"
                                                 onerror="this.src='<?= SITE_URL ?>/assets/images/placeholder.png'"
                                                 style="width:56px;height:56px;object-fit:cover;border-radius:8px;">
                                            <span class="fw-semibold small"><?= htmlspecialchars($item['product_title']) ?></span>
                                        </div>
                                    </td>
                                    <td class="text-muted">RM <?= number_format($item['product_price'], 2) ?></td>
                                    <td>
                                        <input type="number" name="qty[<?= $key ?>]"
                                               value="<?= $item['qty'] ?>" min="1" max="99"
                                               class="form-control form-control-sm text-center">
                                    </td>
                                    <td class="fw-semibold">
                                        RM <?= number_format($item['product_price'] * $item['qty'], 2) ?>
                                    </td>
                                    <td>
                                        <!-- Remove button (separate form to avoid conflict) -->
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-between mt-3">
                    <button type="submit" name="update" value="1" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-repeat me-1"></i>Update Cart
                    </button>
                    <button type="submit" name="clear" value="1" class="btn btn-outline-danger"
                            onclick="return confirm('Clear entire cart?')">
                        <i class="bi bi-trash me-1"></i>Clear Cart
                    </button>
                </div>
            </form>

            <!-- Individual remove buttons -->
            <?php foreach ($cart as $key => $item): ?>
            <form method="POST" style="display:none;" id="removeForm_<?= $key ?>">
                <input type="hidden" name="remove" value="<?= $key ?>">
            </form>
            <?php endforeach; ?>
        </div>

        <!-- ── Order Summary ── -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Order Summary</h5>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal</span>
                        <span>RM <?= number_format($total, 2) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Delivery</span>
                        <span class="text-success">Free</span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between fw-bold fs-5 mb-4">
                        <span>Total</span>
                        <span class="text-primary">RM <?= number_format($total, 2) ?></span>
                    </div>

                    <?php if (isset($_SESSION['customer_id'])): ?>
                        <a href="checkout.php" class="btn btn-primary w-100 btn-lg">
                            <i class="bi bi-credit-card me-2"></i>Proceed to Checkout
                        </a>
                    <?php else: ?>
                        <a href="login.php?redirect=<?= urlencode(SITE_URL . '/customer/pages/checkout.php') ?>"
                           class="btn btn-primary w-100 btn-lg">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Login to Checkout
                        </a>
                    <?php endif; ?>

                    <a href="catalog.php" class="btn btn-outline-secondary w-100 mt-2">
                        <i class="bi bi-arrow-left me-2"></i>Continue Shopping
                    </a>
                </div>
            </div>
        </div>
    </div>

    <?php endif; ?>
</div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>