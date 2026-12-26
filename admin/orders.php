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

$admin_title   = 'Orders';
$status_colors = ['pending'=>'warning','confirmed'=>'info','completed'=>'success','cancelled'=>'danger'];

require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">Order Management</h4>
    <div class="btn-group btn-group-sm">
        <a href="orders.php" class="btn btn-outline-secondary <?= !$filter ? 'active' : '' ?>">All</a>
        <a href="orders.php?status=pending" class="btn btn-outline-warning <?= $filter==='pending' ? 'active' : '' ?>">Pending</a>
        <a href="orders.php?status=confirmed" class="btn btn-outline-info <?= $filter==='confirmed' ? 'active' : '' ?>">Confirmed</a>
        <a href="orders.php?status=completed" class="btn btn-outline-success <?= $filter==='completed' ? 'active' : '' ?>">Completed</a>
        <a href="orders.php?status=cancelled" class="btn btn-outline-danger <?= $filter==='cancelled' ? 'active' : '' ?>">Cancelled</a>
    </div>
</div>

<?php if (isset($_GET['updated'])): ?>
    <div class="alert alert-success alert-dismissible fade show">Order status updated. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-3">#</th>
                    <th>Customer</th>
                    <th>Product</th>
                    <th>Qty</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>ToyyibPay Ref</th>
                    <th>Update</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($orders)): ?>
                <tr><td colspan="9" class="text-center text-muted py-4">No orders found.</td></tr>
            <?php endif; ?>
            <?php foreach ($orders as $o): ?>
            <tr>
                <td class="ps-3 text-muted small"><?= $o['order_id'] ?></td>
                <td>
                    <div class="small fw-semibold"><?= htmlspecialchars($o['customer_name']) ?></div>
                    <div class="text-muted" style="font-size:0.72rem"><?= htmlspecialchars($o['customer_email']) ?></div>
                </td>
                <td class="small"><?= htmlspecialchars($o['product_title']) ?></td>
                <td><?= $o['order_amount'] ?></td>
                <td class="fw-semibold">RM <?= number_format($o['product_price'] * $o['order_amount'], 2) ?></td>
                <td><span class="badge bg-<?= $status_colors[$o['order_status']] ?>"><?= ucfirst($o['order_status']) ?></span></td>
                <td class="text-muted small"><?= date('d M Y H:i', strtotime($o['order_date'])) ?></td>
                <td>
                    <?php if ($o['bill_code']): ?>
                        <div class="small"><?= htmlspecialchars($o['transaction_ref']) ?></div>
                        <a href="<?= TOYYIBPAY_BASE_URL . '/' . htmlspecialchars($o['bill_code']) ?>"
                           target="_blank" class="small">View Bill →</a>
                    <?php else: ?>
                        <span class="text-muted small">—</span>
                    <?php endif; ?>
                </td>
                <td>
                    <form method="POST" class="d-flex gap-1 align-items-center">
                        <input type="hidden" name="order_id" value="<?= $o['order_id'] ?>">
                        <select name="order_status" class="form-select form-select-sm" style="width:120px">
                            <?php foreach ($status_colors as $s => $c): ?>
                                <option value="<?= $s ?>" <?= $o['order_status'] === $s ? 'selected' : '' ?>>
                                    <?= ucfirst($s) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" name="update_status" class="btn btn-sm btn-primary">
                            <i class="bi bi-check"></i>
                        </button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
