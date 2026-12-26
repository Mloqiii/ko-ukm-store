<?php
// ============================================================
// customer/pages/orders.php
// Ko-UKM — Customer Order History (updated for ToyyibPay)
// ============================================================
require_once __DIR__ . '/../../config/db_connect.php';
require_once __DIR__ . '/../../config/toyyibpay_config.php';

if (!isset($_SESSION['customer_id'])) {
    header('Location: login.php');
    exit;
}

$pdo  = getDB();
$stmt = $pdo->prepare(
    'SELECT o.*, p.product_title, p.product_image, p.product_price
     FROM orders o
     JOIN products p ON o.product_id = p.product_id
     WHERE o.customer_id = ?
     ORDER BY o.order_date DESC'
);
$stmt->execute([$_SESSION['customer_id']]);
$orders = $stmt->fetchAll();

$page_title = 'My Orders — ' . SITE_NAME;
require_once __DIR__ . '/../../includes/header.php';

$status_labels = [
    'pending'   => 'Waiting for payment',
    'confirmed' => 'Paid, being prepared',
    'completed' => 'Completed',
    'cancelled' => 'Cancelled',
];
?>

<main class="py-5">
<div class="container">
    <h1 class="mb-4">My orders</h1>

    <?php if (empty($orders)): ?>
        <div class="empty wall rounded-3">
            <h2>No orders yet</h2>
            <p>When you buy something, you can follow it here.</p>
            <a href="catalog.php" class="btn btn-primary">Go to the shop</a>
        </div>
    <?php else: ?>
    <div class="panel">
        <table class="table stack">
            <thead>
                <tr><th>Product</th><th>Ordered</th><th>Quantity</th><th>Total</th><th>Status</th><th>Payment</th></tr>
            </thead>
            <tbody>
            <?php foreach ($orders as $o): ?>
            <tr>
                <td>
                    <div class="d-flex align-items-center gap-3 text-start">
                        <img src="<?= PRODUCT_IMG_URL . htmlspecialchars($o['product_image']) ?>" alt="" class="thumb"
                             onerror="this.onerror=null;this.src='<?= SITE_URL ?>/assets/images/placeholder.png'">
                        <span class="fw-semibold"><?= htmlspecialchars($o['product_title']) ?></span>
                    </div>
                </td>
                <td data-label="Ordered" class="text-nowrap"><?= date('j M Y', strtotime($o['order_date'])) ?></td>
                <td data-label="Quantity"><?= $o['order_amount'] ?></td>
                <td data-label="Total" class="num text-nowrap">RM <?= number_format($o['product_price'] * $o['order_amount'], 2) ?></td>
                <td data-label="Status"><span class="status status-<?= $o['order_status'] ?>"><?= $status_labels[$o['order_status']] ?></span></td>
                <td data-label="Payment">
                    <?php if ($o['order_status'] === 'pending' && $o['bill_code']): ?>
                        <a href="<?= TOYYIBPAY_BASE_URL . '/' . htmlspecialchars($o['bill_code']) ?>" class="btn btn-primary btn-sm">Pay now</a>
                    <?php else: ?>
                        <small class="text-muted text-break"><?= htmlspecialchars($o['transaction_ref'] ?? 'None') ?></small>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
