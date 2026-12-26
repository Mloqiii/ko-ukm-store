<?php

require_once __DIR__ . '/../../config/db_connect.php';

if (!isset($_SESSION['customer_id'])) {
    header('Location: login.php');
    exit;
}

// ToyyibPay appends these query params to billReturnUrl:
// status_id (1=success, 2=pending, 3=fail), billcode, order_id
$status_id = $_GET['status_id'] ?? null;
$billcode  = $_GET['billcode']  ?? '';
$order_id  = $_GET['order_id']  ?? '';

$pdo = getDB();

// Look up the order rows for this transaction (for display purposes only)
$stmt = $pdo->prepare(
    'SELECT o.*, p.product_title FROM orders o
     JOIN products p ON o.product_id = p.product_id
     WHERE o.transaction_ref = ? AND o.customer_id = ?'
);
$stmt->execute([$order_id, $_SESSION['customer_id']]);
$orderRows = $stmt->fetchAll();

$page_title = 'Payment Status — ' . SITE_NAME;
require_once __DIR__ . '/../../includes/header.php';
?>

<main class="py-5">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-6 text-center">

            <?php if ($status_id === '1'): ?>
                <i class="bi bi-check-circle-fill text-success" style="font-size:4rem;"></i>
                <h2 class="mt-3">Payment Successful!</h2>
                <p class="text-muted">
                    Thank you! Your order (Ref: <strong><?= htmlspecialchars($order_id) ?></strong>) has been
                    received and is being processed.
                </p>
                <p class="text-muted small">
                    Note: it may take a few seconds for your order status to update to "Confirmed"
                    while we verify the payment with ToyyibPay.
                </p>

            <?php elseif ($status_id === '2'): ?>
                <i class="bi bi-hourglass-split text-warning" style="font-size:4rem;"></i>
                <h2 class="mt-3">Payment Pending</h2>
                <p class="text-muted">
                    Your payment (Ref: <strong><?= htmlspecialchars($order_id) ?></strong>) is still being
                    processed by your bank. This can take up to 30 minutes for FPX transactions.
                </p>

            <?php else: ?>
                <i class="bi bi-x-circle-fill text-danger" style="font-size:4rem;"></i>
                <h2 class="mt-3">Payment Failed</h2>
                <p class="text-muted">
                    Unfortunately your payment (Ref: <strong><?= htmlspecialchars($order_id) ?></strong>) was not
                    successful. Your items are still in a pending state, you can try paying again from
                    "My Orders".
                </p>
            <?php endif; ?>

            <a href="orders.php" class="btn btn-primary mt-3">
                <i class="bi bi-box-seam me-2"></i>View My Orders
            </a>
            <a href="catalog.php" class="btn btn-outline-secondary mt-3 ms-2">Continue Shopping</a>
        </div>
    </div>
</div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
