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

$status_colors = [
    'pending'   => 'warning',
    'confirmed' => 'info',
    'completed' => 'success',
    'cancelled' => 'danger',
];
$status_labels = [
    'pending'   => 'Awaiting Payment',
    'confirmed' => 'Paid — Processing',
    'completed' => 'Completed',
    'cancelled' => 'Payment Failed',
];
?>

<main class="py-4">
<div class="container">

    <h1 class="catalog-title mb-4"><i class="bi bi-box-seam me-2"></i>My Orders</h1>

    <?php if (empty($orders)): ?>
        <div class="text-center py-5">
            <i class="bi bi-bag-x display-3 text-muted"></i>
            <h4 class="mt-3 text-muted">No orders yet</h4>
            <a href="catalog.php" class="btn btn-primary mt-2">Start Shopping</a>
        </div>
    <?php else: ?>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">#</th>
                        <th>Product</th>
                        <th>Qty</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($orders as $o): ?>
                <tr>
                    <td class="ps-3 text-muted small"><?= $o['order_id'] ?></td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <img src="<?= PRODUCT_IMG_URL . htmlspecialchars($o['product_image']) ?>"
                                 onerror="this.src='<?= SITE_URL ?>/assets/images/placeholder.png'"
                                 style="width:40px;height:40px;object-fit:cover;border-radius:6px;">
                            <span class="small fw-semibold"><?= htmlspecialchars($o['product_title']) ?></span>
                        </div>
                    </td>
                    <td><?= $o['order_amount'] ?></td>
                    <td class="fw-semibold">RM <?= number_format($o['product_price'] * $o['order_amount'], 2) ?></td>
                    <td>
                        <span class="badge bg-<?= $status_colors[$o['order_status']] ?? 'secondary' ?>">
                            <?= $status_labels[$o['order_status']] ?? ucfirst($o['order_status']) ?>
                        </span>
                    </td>
                    <td class="text-muted small"><?= date('d M Y', strtotime($o['order_date'])) ?></td>
                    <td>
                        <?php if ($o['order_status'] === 'pending' && $o['bill_code']): ?>
                            <!-- Let customer retry payment if they abandoned it earlier -->
                            <a href="<?= TOYYIBPAY_BASE_URL . '/' . htmlspecialchars($o['bill_code']) ?>"
                               target="_blank" class="btn btn-sm btn-warning">
                                <i class="bi bi-credit-card"></i> Pay Now
                            </a>
                        <?php elseif ($o['bill_code']): ?>
                            <span class="text-muted small">Ref: <?= htmlspecialchars($o['transaction_ref']) ?></span>
                        <?php else: ?>
                            <span class="text-muted small">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php endif; ?>
</div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
