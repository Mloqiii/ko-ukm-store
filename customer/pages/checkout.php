<?php
// ============================================================
// customer/pages/checkout.php
// Ko-UKM — Checkout using ToyyibPay Sandbox (replaces manual
// payment-proof upload)
// ============================================================
require_once __DIR__ . '/../../config/db_connect.php';
require_once __DIR__ . '/../../config/toyyibpay_config.php';

// Must be logged in
if (!isset($_SESSION['customer_id'])) {
    header('Location: login.php?redirect=' . urlencode(SITE_URL . '/customer/pages/checkout.php'));
    exit;
}

$cart = $_SESSION['cart'] ?? [];
if (empty($cart)) {
    header('Location: cart.php');
    exit;
}

$pdo    = getDB();
$errors = [];

// ── Fetch customer details ──────────────────────────────────
$cstmt = $pdo->prepare('SELECT * FROM customers WHERE customer_id = ?');
$cstmt->execute([$_SESSION['customer_id']]);
$customer = $cstmt->fetch();

// ── Totals ──────────────────────────────────────────────────
$total = 0;
foreach ($cart as $item) {
    $total += $item['product_price'] * $item['qty'];
}

// ── Handle "Pay with ToyyibPay" click ───────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {

    // 1. Verify stock is still sufficient for every item (defensive check)
    foreach ($cart as $item) {
        $s = $pdo->prepare('SELECT product_stock FROM products WHERE product_id = ?');
        $s->execute([$item['product_id']]);
        $row = $s->fetch();
        if (!$row || $row['product_stock'] < $item['qty']) {
            $errors[] = '"' . htmlspecialchars($item['product_title']) . '" tidak lagi mempunyai stok yang cukup.';
        }
    }

    if (empty($errors)) {
        // 2. Generate one shared transaction reference for this whole checkout
        //    (a single ToyyibPay bill can cover multiple cart items)
        $transactionRef = 'KOUKM' . date('YmdHis') . strtoupper(substr(uniqid(), -4));

        // 3. Insert ONE order row per product, all sharing the same transaction_ref,
        //    status = 'pending' (stock is NOT deducted yet — only after payment is confirmed)
        $ins = $pdo->prepare(
            'INSERT INTO orders (customer_id, product_id, order_amount, order_status, transaction_ref)
             VALUES (?, ?, ?, ?, ?)'
        );
        foreach ($cart as $item) {
            $ins->execute([
                $_SESSION['customer_id'],
                $item['product_id'],
                $item['qty'],
                'pending',
                $transactionRef,
            ]);
        }

        // 4. Create the ToyyibPay Bill via API
        $billCode = toyyibpay_create_bill(
            billName:        'KoUKM ' . $transactionRef,
            billDescription: 'Pembelian ' . count($cart) . ' produk di Ko-UKM Online Store',
            amountRM:        $total,
            referenceNo:     $transactionRef,
            customerName:    $customer['customer_name'],
            customerEmail:   $customer['customer_email'],
            customerPhone:   $customer['customer_contact'] ?: '0000000000'
        );

        if ($billCode === false) {
            $errors[] = 'Gagal menyambung ke ToyyibPay. Sila cuba semula sebentar lagi.';
            // Roll back the pending order rows we just created for this attempt
            $pdo->prepare('DELETE FROM orders WHERE transaction_ref = ?')->execute([$transactionRef]);
        } else {
            // 5. Save the bill_code against every order row in this transaction
            $pdo->prepare('UPDATE orders SET bill_code = ? WHERE transaction_ref = ?')
                ->execute([$billCode, $transactionRef]);

            // 6. Clear cart and redirect customer to ToyyibPay's payment page
            $_SESSION['cart'] = [];
            header('Location: ' . TOYYIBPAY_BASE_URL . '/' . $billCode);
            exit;
        }
    }
}

$page_title = 'Checkout — ' . SITE_NAME;
require_once __DIR__ . '/../../includes/header.php';
?>

<main class="py-4">
<div class="container">
    <h1 class="catalog-title mb-4"><i class="bi bi-credit-card me-2"></i>Checkout</h1>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><strong>Sila betulkan:</strong>
            <ul class="mb-0 mt-1 ps-3">
                <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST">
    <div class="row g-4">

        <!-- Left: Delivery Info -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-geo-alt me-2 text-primary"></i>Delivery Details</h5>
                    <div class="mb-2">
                        <label class="form-label small text-muted">Name</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($customer['customer_name']) ?>" readonly>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small text-muted">Email</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($customer['customer_email']) ?>" readonly>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small text-muted">Contact</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($customer['customer_contact'] ?? '') ?>" readonly>
                    </div>
                </div>
            </div>

            <!-- Payment method info card -->
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-1"><i class="bi bi-shield-check me-2 text-primary"></i>Payment Method</h5>
                    <p class="text-muted small mb-3">
                        You will be redirected to <strong>ToyyibPay</strong> (Sandbox) to complete payment
                        via online banking (FPX). No manual receipt upload needed, payment status is
                        confirmed automatically.
                    </p>
                    <div class="d-flex align-items-center gap-2 p-3 bg-light rounded">
                        <i class="bi bi-bank2 fs-3 text-primary"></i>
                        <div>
                            <div class="fw-semibold small"></div>
                            <div class="text-muted" style="font-size:0.75rem"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Order Summary -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Order Summary</h5>
                    <?php foreach ($cart as $item): ?>
                    <div class="d-flex justify-content-between mb-2 small">
                        <span><?= htmlspecialchars($item['product_title']) ?> &times;<?= $item['qty'] ?></span>
                        <span>RM <?= number_format($item['product_price'] * $item['qty'], 2) ?></span>
                    </div>
                    <?php endforeach; ?>
                    <hr>
                    <div class="d-flex justify-content-between fw-bold fs-5 mb-4">
                        <span>Total</span>
                        <span class="text-primary">RM <?= number_format($total, 2) ?></span>
                    </div>
                    <button type="submit" name="place_order" value="1" class="btn btn-primary w-100 btn-lg fw-semibold">
                        <i class="bi bi-bank2 me-2"></i>Pay
                    </button>
                    <a href="cart.php" class="btn btn-outline-secondary w-100 mt-2">← Back to Cart</a>
                </div>
            </div>
        </div>
    </div>
    </form>
</div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
