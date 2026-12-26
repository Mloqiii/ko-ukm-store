<?php
// ============================================================
// admin/pages/customers.php — Customer List
// ============================================================
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/admin_auth.php';

$pdo = getDB();

$customers = $pdo->query(
    'SELECT c.*, COUNT(o.order_id) as order_count
     FROM customers c
     LEFT JOIN orders o ON c.customer_id = o.customer_id
     GROUP BY c.customer_id
     ORDER BY c.created_at DESC'
)->fetchAll();

$admin_title = 'Customers';
require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="page-head"><h1>Customers</h1></div>

<div class="panel table-responsive">
    <table class="table">
        <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th class="text-end">Orders</th><th>Joined</th></tr></thead>
        <tbody>
        <?php if (empty($customers)): ?><tr><td colspan="5" class="text-muted">Nobody has created an account yet.</td></tr><?php endif; ?>
        <?php foreach ($customers as $c): ?>
        <tr>
            <td class="fw-semibold"><?= htmlspecialchars($c['customer_name']) ?></td>
            <td><?= htmlspecialchars($c['customer_email']) ?></td>
            <td class="num text-nowrap"><?= htmlspecialchars($c['customer_contact'] ?: 'Not given') ?></td>
            <td class="num text-end"><?= $c['order_count'] ?></td>
            <td class="text-nowrap"><?= date('j M Y', strtotime($c['created_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
