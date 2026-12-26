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

<h4 class="fw-bold mb-4">Customers</h4>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-3">#</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Contact</th>
                    <th>Orders</th>
                    <th>Registered</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($customers as $c): ?>
            <tr>
                <td class="ps-3 text-muted small"><?= $c['customer_id'] ?></td>
                <td class="fw-semibold"><?= htmlspecialchars($c['customer_name']) ?></td>
                <td class="text-muted small"><?= htmlspecialchars($c['customer_email']) ?></td>
                <td class="text-muted small"><?= htmlspecialchars($c['customer_contact'] ?? '—') ?></td>
                <td><span class="badge bg-primary"><?= $c['order_count'] ?></span></td>
                <td class="text-muted small"><?= date('d M Y', strtotime($c['created_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>