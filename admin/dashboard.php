<?php
// ============================================================
// admin/dashboard.php — Ko-UKM Admin Dashboard
// ============================================================
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/includes/admin_auth.php';

$pdo = getDB();

// ── Summary stats ───────────────────────────────────────────
$total_orders     = $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$pending_orders   = $pdo->query("SELECT COUNT(*) FROM orders WHERE order_status='pending'")->fetchColumn();
$total_products   = $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$total_customers  = $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn();

// Revenue (completed orders)
$revenue = $pdo->query(
    "SELECT COALESCE(SUM(o.order_amount * p.product_price), 0)
     FROM orders o JOIN products p ON o.product_id = p.product_id
     WHERE o.order_status = 'completed'"
)->fetchColumn();

// Low stock products (≤5)
$low_stock = $pdo->query(
    'SELECT product_title, product_stock FROM products WHERE product_stock <= 5 ORDER BY product_stock ASC LIMIT 5'
)->fetchAll();

// Recent 5 orders
$recent_orders = $pdo->query(
    "SELECT o.order_id, o.order_status, o.order_date, o.order_amount,
            c.customer_name, p.product_title, p.product_price
     FROM orders o
     JOIN customers c ON o.customer_id = c.customer_id
     JOIN products  p ON o.product_id  = p.product_id
     ORDER BY o.order_date DESC LIMIT 5"
)->fetchAll();

// Monthly revenue for simple chart (last 6 months)
$monthly = $pdo->query(
    "SELECT DATE_FORMAT(o.order_date,'%b %Y') as month,
            COALESCE(SUM(o.order_amount * p.product_price), 0) as revenue
     FROM orders o JOIN products p ON o.product_id = p.product_id
     WHERE o.order_status = 'completed'
       AND o.order_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
     GROUP BY DATE_FORMAT(o.order_date,'%Y-%m')
     ORDER BY DATE_FORMAT(o.order_date,'%Y-%m') ASC"
)->fetchAll();

$admin_title = 'Dashboard';
require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="page-head">
    <h1>Dashboard</h1>
    <a href="add_product.php" class="btn btn-primary">Add product</a>
</div>

<dl class="panel figures">
    <div><dt>Waiting for payment</dt><dd><?= number_format($pending_orders) ?></dd><small><a href="orders.php?status=pending">See these orders</a></small></div>
    <div><dt>Revenue</dt><dd class="num">RM <?= number_format($revenue, 2) ?></dd><small>Completed orders</small></div>
    <div><dt>All orders</dt><dd><?= number_format($total_orders) ?></dd><small><?= number_format($total_customers) ?> registered customers</small></div>
    <div><dt>Products</dt><dd><?= number_format($total_products) ?></dd><small><?= count($low_stock) ? 'Some are running low' : 'All well stocked' ?></small></div>
</dl>

<div class="row g-4">
    <div class="col-xl-8">
        <section class="panel">
            <div class="panel-head"><h2>Latest orders</h2><a href="orders.php">See all orders</a></div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Order</th><th>Customer</th><th>Product</th><th class="text-end">Total</th><th>Status</th><th>Date</th></tr></thead>
                    <tbody>
                    <?php if (empty($recent_orders)): ?>
                        <tr><td colspan="6" class="text-muted">Orders will show here once a customer checks out.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($recent_orders as $o): ?>
                    <tr>
                        <td class="text-muted"><?= $o['order_id'] ?></td>
                        <td class="fw-semibold"><?= htmlspecialchars($o['customer_name']) ?></td>
                        <td><?= htmlspecialchars($o['product_title']) ?></td>
                        <td class="num text-end text-nowrap">RM <?= number_format($o['product_price'] * $o['order_amount'], 2) ?></td>
                        <td><span class="status status-<?= $o['order_status'] ?>"><?= ucfirst($o['order_status']) ?></span></td>
                        <td class="text-nowrap"><?= date('j M', strtotime($o['order_date'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <div class="col-xl-4">
        <section class="panel mb-4">
            <div class="panel-head"><h2>Revenue by month</h2></div>
            <div class="panel-body">
                <?php if (empty($monthly)): ?>
                    <p class="text-muted mb-0">No completed orders in the last six months.</p>
                <?php else: $top_month = max(array_column($monthly, 'revenue')) ?: 1; ?>
                    <dl class="month-bars">
                        <?php foreach ($monthly as $m): ?>
                            <dt><?= $m['month'] ?></dt>
                            <dd><div class="bar" style="width:<?= round($m['revenue'] / $top_month * 100, 1) ?>%"></div></dd>
                            <dd class="num text-end">RM <?= number_format($m['revenue'], 2) ?></dd>
                        <?php endforeach; ?>
                    </dl>
                <?php endif; ?>
            </div>
        </section>
        <section class="panel">
            <div class="panel-head"><h2>Running low</h2></div>
            <?php if (empty($low_stock)): ?>
                <p class="panel-body text-muted mb-0">Every product has more than 5 in stock.</p>
            <?php else: ?>
                <ul class="stock-list">
                    <?php foreach ($low_stock as $item): ?>
                        <li><?= htmlspecialchars($item['product_title']) ?><span class="low text-nowrap"><?= $item['product_stock'] == 0 ? 'Sold out' : $item['product_stock'] . ' left' ?></span></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
