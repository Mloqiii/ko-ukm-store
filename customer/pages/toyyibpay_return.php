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
    <div class="form-page py-4">
        <?php if ($status_id === '1'): ?>
            <span class="status status-confirmed mb-3">Confirming payment</span>
            <h1>Thank you, we have your order</h1>
            <p>We are checking the payment with ToyyibPay. My orders will show it as paid in a few seconds.</p>
        <?php elseif ($status_id === '2'): ?>
            <span class="status status-pending mb-3">Waiting for your bank</span>
            <h1>Your payment is still being processed</h1>
            <p>FPX payments can take up to 30 minutes. You do not need to pay again. Check My orders for the result.</p>
        <?php else: ?>
            <span class="status status-cancelled mb-3">Not paid</span>
            <h1>The payment did not go through</h1>
            <p>Check My orders for the latest status. If the order was cancelled, add the items to your cart again to retry.</p>
        <?php endif; ?>

        <?php if ($orderRows): ?>
        <div class="summary my-4">
            <dl>
                <?php foreach ($orderRows as $row): ?>
                    <dt><?= htmlspecialchars($row['product_title']) ?></dt><dd>× <?= $row['order_amount'] ?></dd>
                <?php endforeach; ?>
            </dl>
            <p class="text-muted mt-3 mb-0">Reference <?= htmlspecialchars($order_id) ?></p>
        </div>
        <?php endif; ?>

        <div class="d-flex flex-wrap gap-2">
            <a href="orders.php" class="btn btn-primary">Go to My orders</a>
            <a href="catalog.php" class="btn btn-quiet">Keep shopping</a>
        </div>
    </div>
</div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
