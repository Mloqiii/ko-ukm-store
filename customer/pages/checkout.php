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
            $errors[] = 'There is not enough stock left for "' . $item['product_title'] . '". Change the quantity in your cart.';
        }
    }

    if (empty($errors)) {
        // 2. Generate one shared transaction reference for this whole checkout
        //    (a single ToyyibPay bill can cover multiple cart items)
        $transactionRef = 'KOUKM' . date('YmdHis') . strtoupper(substr(uniqid(), -4));

        // 3. Insert ONE order row per product, all sharing the same transaction_ref,
        //    status = 'pending' (stock is NOT deducted yet — only after payment is confirmed)
        $ins = $pdo->prepare(
            'INSERT INTO orders (customer_id, product_id, order_amount, unit_price, order_status, transaction_ref)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        foreach ($cart as $item) {
            $ins->execute([
                $_SESSION['customer_id'],
                $item['product_id'],
                $item['qty'],
                $item['product_price'], // the price charged, so later price changes leave this order alone
                'pending',
                $transactionRef,
            ]);
        }

        // 4. Create the ToyyibPay Bill via API
        $billCode = toyyibpay_create_bill(
            billName:        'KoUKM ' . $transactionRef,
            billDescription: 'Purchase of ' . count($cart) . ' products at KoUKM Online Store',
            amountRM:        $total,
            referenceNo:     $transactionRef,
            customerName:    $customer['customer_name'],
            customerEmail:   $customer['customer_email'],
            customerPhone:   $customer['customer_contact'] ?: '0000000000'
        );

        if ($billCode === false) {
            $errors[] = 'We could not reach ToyyibPay, so nothing was charged. Try again in a few minutes.';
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

<main class="py-5">
<div class="container">
    <h1 class="mb-4">Checkout</h1>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger" role="alert">
            <?php foreach ($errors as $e): ?><p class="mb-1"><?= htmlspecialchars($e) ?></p><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="row g-4">
        <div class="col-lg-7">
            <section class="panel panel-body mb-4">
                <h2 class="mb-3">Your details</h2>
                <dl class="details">
                    <dt>Name</dt><dd><?= htmlspecialchars($customer['customer_name']) ?></dd>
                    <dt>Email</dt><dd><?= htmlspecialchars($customer['customer_email']) ?></dd>
                    <dt>Phone</dt><dd><?= htmlspecialchars($customer['customer_contact'] ?: 'Not given') ?></dd>
                    <dt>Deliver to</dt><dd><?= nl2br(htmlspecialchars($customer['customer_address'] ?: 'Not given')) ?></dd>
                </dl>
            </section>
            <section class="panel panel-body">
                <h2>Online banking (FPX)</h2>
                <p class="mb-0">Next, ToyyibPay opens so you can choose your bank. When you finish, you come back here and we confirm the payment for you. This shop uses ToyyibPay's test mode, so no real money is taken.</p>
            </section>
        </div>

        <div class="col-lg-5">
            <div class="summary">
                <h2 class="mb-3">Order summary</h2>
                <dl>
                    <?php foreach ($cart as $item): ?>
                        <dt><?= htmlspecialchars($item['product_title']) ?> × <?= $item['qty'] ?></dt>
                        <dd>RM <?= number_format($item['product_price'] * $item['qty'], 2) ?></dd>
                    <?php endforeach; ?>
                    <dt class="total">Total</dt><dd class="total">RM <?= number_format($total, 2) ?></dd>
                </dl>
                <button type="submit" name="place_order" value="1" class="btn btn-primary btn-lg w-100 mt-4">Pay RM <?= number_format($total, 2) ?></button>
                <a href="cart.php" class="btn btn-quiet w-100 mt-2">Back to cart</a>
            </div>
        </div>
    </form>
</div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
