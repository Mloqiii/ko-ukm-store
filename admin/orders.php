<?php
// ============================================================
// admin/pages/orders.php — Order Management (updated for ToyyibPay)
// ============================================================
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../config/toyyibpay_config.php';
require_once __DIR__ . '/../includes/admin_auth.php';

$pdo = getDB();

// Update order status (admin can still manually mark as 'completed' once collected,
// or 'cancelled' — cancelling here still restores stock like before)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $ord_id     = (int)$_POST['order_id'];
    $new_status = $_POST['order_status'];
    $allowed    = ['pending','confirmed','completed','cancelled'];

    if (in_array($new_status, $allowed)) {
        if ($new_status === 'cancelled') {
            $ord = $pdo->prepare('SELECT product_id, order_amount, order_status FROM orders WHERE order_id = ?');
            $ord->execute([$ord_id]);
            $row = $ord->fetch();
            // Only restore stock if it had actually been deducted (i.e. was confirmed/completed)
            if ($row && in_array($row['order_status'], ['confirmed', 'completed'])) {
                $pdo->prepare('UPDATE products SET product_stock = product_stock + ? WHERE product_id = ?')
                    ->execute([$row['order_amount'], $row['product_id']]);
            }
        }
        $pdo->prepare('UPDATE orders SET order_status = ? WHERE order_id = ?')
            ->execute([$new_status, $ord_id]);
    }
    header('Location: orders.php?updated=1');
    exit;
}

$filter = $_GET['status'] ?? '';
$params = [];
$sql    = "SELECT o.*, c.customer_name, c.customer_email, p.product_title, p.product_price
           FROM orders o
           JOIN customers c ON o.customer_id = c.customer_id
           JOIN products  p ON o.product_id  = p.product_id";
if ($filter) {
    $sql   .= ' WHERE o.order_status = ?';
    $params[] = $filter;
}
$sql .= ' ORDER BY o.order_date DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$admin_title = 'Orders';

require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="page-head">
    <h1>Orders</h1>
    <nav class="filters" aria-label="Filter by status">
        <?php foreach (['' => 'All', 'pending' => 'Pending', 'confirmed' => 'Confirmed', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $s => $label): ?>
            <a href="orders.php<?= $s ? '?status=' . $s : '' ?>" <?= $filter === $s ? 'aria-current="true"' : '' ?>><?= $label ?></a>
        <?php endforeach; ?>
    </nav>
</div>

<?php if (isset($_GET['updated'])): ?><div class="alert alert-success" role="status">Order updated.</div><?php endif; ?>

<div class="panel table-responsive">
    <table class="table">
        <thead><tr><th>Order</th><th>Customer</th><th>Product</th><th class="text-end">Total</th><th>Status</th><th>Payment</th><th>Change status</th></tr></thead>
        <tbody>
        <?php if (empty($orders)): ?><tr><td colspan="7" class="text-muted">No orders here.</td></tr><?php endif; ?>
        <?php foreach ($orders as $o): ?>
        <tr>
            <td class="text-nowrap"><?= $o['order_id'] ?><br><small class="text-muted"><?= date('j M Y, H:i', strtotime($o['order_date'])) ?></small></td>
            <td><span class="fw-semibold"><?= htmlspecialchars($o['customer_name']) ?></span><br><small class="text-muted"><?= htmlspecialchars($o['customer_email']) ?></small></td>
            <td><?= htmlspecialchars($o['product_title']) ?> × <?= $o['order_amount'] ?></td>
            <td class="num fw-semibold text-end text-nowrap">RM <?= number_format($o['product_price'] * $o['order_amount'], 2) ?></td>
            <td><span class="status status-<?= $o['order_status'] ?>"><?= ucfirst($o['order_status']) ?></span></td>
            <td class="text-nowrap">
                <?php if ($o['bill_code']): ?>
                    <a href="<?= TOYYIBPAY_BASE_URL . '/' . htmlspecialchars($o['bill_code']) ?>" target="_blank" rel="noopener"
                       title="<?= htmlspecialchars($o['transaction_ref']) ?>">Open bill</a>
                <?php else: ?>
                    <span class="text-muted">None</span>
                <?php endif; ?>
            </td>
            <td>
                <form method="POST" class="d-flex gap-2">
                    <input type="hidden" name="order_id" value="<?= $o['order_id'] ?>">
                    <select name="order_status" class="form-select form-select-sm" style="width:8.5rem" aria-label="Status of order <?= $o['order_id'] ?>">
                        <?php foreach (['pending', 'confirmed', 'completed', 'cancelled'] as $s): ?>
                            <option value="<?= $s ?>" <?= $o['order_status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" name="update_status" class="btn btn-quiet btn-sm">Save</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
