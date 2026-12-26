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

$status_colors = ['pending'=>'warning','confirmed'=>'info','completed'=>'success','cancelled'=>'danger'];
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">Dashboard</h4>
    <span class="text-muted small"><?= date('l, d F Y') ?></span>
</div>

<!-- ── Stat Cards ── -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="stat-label">Total Orders</p>
                        <h3 class="stat-value"><?= number_format($total_orders) ?></h3>
                        <span class="badge bg-warning"><?= $pending_orders ?> pending</span>
                    </div>
                    <div class="stat-icon text-warning"><i class="bi bi-cart3"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="stat-label">Revenue</p>
                        <h3 class="stat-value">RM <?= number_format($revenue, 2) ?></h3>
                        <span class="text-muted small">Completed orders</span>
                    </div>
                    <div class="stat-icon text-success"><i class="bi bi-currency-dollar"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="stat-label">Products</p>
                        <h3 class="stat-value"><?= number_format($total_products) ?></h3>
                        <span class="text-muted small"><?= count($low_stock) ?> low stock</span>
                    </div>
                    <div class="stat-icon text-primary"><i class="bi bi-box-seam"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="stat-label">Customers</p>
                        <h3 class="stat-value"><?= number_format($total_customers) ?></h3>
                        <span class="text-muted small">Registered</span>
                    </div>
                    <div class="stat-icon text-info"><i class="bi bi-people"></i></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">

    <!-- Recent Orders -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <h6 class="fw-bold mb-0">Recent Orders</h6>
                <a href="orders.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>#</th><th>Customer</th><th>Product</th><th>Total</th><th>Status</th><th>Date</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recent_orders as $o): ?>
                    <tr>
                        <td class="text-muted small"><?= $o['order_id'] ?></td>
                        <td class="small fw-semibold"><?= htmlspecialchars($o['customer_name']) ?></td>
                        <td class="small"><?= htmlspecialchars(substr($o['product_title'], 0, 25)) ?>…</td>
                        <td class="small">RM <?= number_format($o['product_price'] * $o['order_amount'], 2) ?></td>
                        <td><span class="badge bg-<?= $status_colors[$o['order_status']] ?>"><?= ucfirst($o['order_status']) ?></span></td>
                        <td class="text-muted small"><?= date('d M', strtotime($o['order_date'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Low Stock Alert -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0 text-danger"><i class="bi bi-exclamation-triangle me-2"></i>Low Stock Alert</h6>
            </div>
            <div class="card-body p-0">
                <?php if (empty($low_stock)): ?>
                    <div class="text-center text-muted py-4 small">All products adequately stocked ✓</div>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                    <?php foreach ($low_stock as $item): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center py-3">
                            <span class="small"><?= htmlspecialchars($item['product_title']) ?></span>
                            <span class="badge bg-<?= $item['product_stock'] == 0 ? 'danger' : 'warning text-dark' ?>">
                                <?= $item['product_stock'] ?> left
                            </span>
                        </li>
                    <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="card border-0 shadow-sm mt-3">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0">Quick Actions</h6>
            </div>
            <div class="card-body d-grid gap-2">
                <a href="add_product.php" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-circle me-2"></i>Add New Product
                </a>
                <a href="orders.php?status=pending" class="btn btn-warning btn-sm">
                    <i class="bi bi-clock me-2"></i>View Pending Orders
                </a>
                <a href="reports.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-download me-2"></i>Download Report
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>