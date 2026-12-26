<?php
// ============================================================
// admin/pages/reports.php — Sales Report (FIXED: CSV export moved to top)
// ============================================================
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/admin_auth.php';

$pdo = getDB();

// Date range filter
$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');

// ── Fetch order details for the selected range (needed by BOTH the ──
// ── HTML table below AND the CSV export, so we fetch it once here) ──
$details = $pdo->prepare(
    "SELECT o.order_id, o.order_date, o.order_amount, o.order_status,
            c.customer_name, p.product_title, p.product_price
     FROM orders o
     JOIN customers c ON o.customer_id = c.customer_id
     JOIN products  p ON o.product_id  = p.product_id
     WHERE DATE(o.order_date) BETWEEN ? AND ?
     ORDER BY o.order_date DESC"
);
$details->execute([$from, $to]);
$order_details = $details->fetchAll();

// ============================================================
// ★★★ CSV EXPORT — MUST run BEFORE any HTML/header include ★★★
// This is the critical fix: header() and any output-changing
// function must run before a single byte of HTML is echoed.
// ============================================================
if (isset($_GET['export'])) {
    // Clear any accidental buffered output (extra safety net)
    if (ob_get_length()) {
        ob_clean();
    }

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="ko-ukm-report-' . $from . '-' . $to . '.csv"');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['Order ID', 'Date', 'Customer', 'Product', 'Qty', 'Total (RM)', 'Status']);
    foreach ($order_details as $o) {
        fputcsv($out, [
            $o['order_id'],
            date('d/m/Y', strtotime($o['order_date'])),
            $o['customer_name'],
            $o['product_title'],
            $o['order_amount'],
            number_format($o['product_price'] * $o['order_amount'], 2),
            ucfirst($o['order_status']),
        ]);
    }
    fclose($out);
    exit; // stop here — do NOT continue to render the HTML dashboard below
}

// ============================================================
// Everything below only runs for normal (non-export) page views
// ============================================================

// Total revenue
$rev = $pdo->prepare(
    "SELECT COALESCE(SUM(o.order_amount * p.product_price), 0)
     FROM orders o JOIN products p ON o.product_id = p.product_id
     WHERE o.order_status = 'completed' AND DATE(o.order_date) BETWEEN ? AND ?"
);
$rev->execute([$from, $to]);
$revenue = $rev->fetchColumn();

// Total orders in range
$ord_count = $pdo->prepare(
    "SELECT COUNT(*) FROM orders WHERE DATE(order_date) BETWEEN ? AND ?"
);
$ord_count->execute([$from, $to]);
$order_count = $ord_count->fetchColumn();

// Top 5 products by revenue
$top = $pdo->prepare(
    "SELECT p.product_title, SUM(o.order_amount) as units_sold,
            SUM(o.order_amount * p.product_price) as revenue
     FROM orders o JOIN products p ON o.product_id = p.product_id
     WHERE o.order_status = 'completed' AND DATE(o.order_date) BETWEEN ? AND ?
     GROUP BY p.product_id ORDER BY revenue DESC LIMIT 5"
);
$top->execute([$from, $to]);
$top_products = $top->fetchAll();

// Daily revenue for chart
$daily = $pdo->prepare(
    "SELECT DATE(o.order_date) as day,
            COALESCE(SUM(o.order_amount * p.product_price), 0) as revenue
     FROM orders o JOIN products p ON o.product_id = p.product_id
     WHERE o.order_status = 'completed' AND DATE(o.order_date) BETWEEN ? AND ?
     GROUP BY DATE(o.order_date) ORDER BY day ASC"
);
$daily->execute([$from, $to]);
$daily_data = $daily->fetchAll();

$admin_title   = 'Sales Report';
$status_colors = ['pending'=>'warning','confirmed'=>'info','completed'=>'success','cancelled'=>'danger'];
require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <h4 class="fw-bold mb-0">Sales Report</h4>
    <form method="GET" class="d-flex align-items-center gap-2">
        <input type="date" name="from" class="form-control form-control-sm" value="<?= $from ?>" style="width:140px">
        <span class="text-muted small">to</span>
        <input type="date" name="to"   class="form-control form-control-sm" value="<?= $to ?>"   style="width:140px">
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    </form>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-md-3">
        <div class="stat-card card border-0 shadow-sm h-100">
            <div class="card-body">
                <p class="stat-label">Revenue</p>
                <h3 class="stat-value text-success">RM <?= number_format($revenue, 2) ?></h3>
                <span class="text-muted small">Completed orders</span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="stat-card card border-0 shadow-sm h-100">
            <div class="card-body">
                <p class="stat-label">Total Orders</p>
                <h3 class="stat-value"><?= $order_count ?></h3>
                <span class="text-muted small">All statuses</span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="stat-card card border-0 shadow-sm h-100">
            <div class="card-body">
                <p class="stat-label">Avg Order Value</p>
                <h3 class="stat-value">RM <?= $order_count > 0 ? number_format($revenue / $order_count, 2) : '0.00' ?></h3>
                <span class="text-muted small">Completed</span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="stat-card card border-0 shadow-sm h-100">
            <div class="card-body">
                <p class="stat-label">Top Product</p>
                <h6 class="stat-value fs-6"><?= !empty($top_products) ? htmlspecialchars(substr($top_products[0]['product_title'], 0, 20)) . '…' : '—' ?></h6>
                <span class="text-muted small"><?= !empty($top_products) ? $top_products[0]['units_sold'] . ' units' : '' ?></span>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0">Daily Revenue (RM)</h6>
            </div>
            <div class="card-body">
                <canvas id="revenueChart" height="100"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0">Top 5 Products</h6>
            </div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <thead class="table-light"><tr><th class="ps-3">Product</th><th>Units</th><th>Revenue</th></tr></thead>
                    <tbody>
                    <?php foreach ($top_products as $tp): ?>
                    <tr>
                        <td class="ps-3 small"><?= htmlspecialchars(substr($tp['product_title'], 0, 22)) ?>…</td>
                        <td class="small"><?= $tp['units_sold'] ?></td>
                        <td class="small fw-semibold">RM <?= number_format($tp['revenue'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($top_products)): ?>
                        <tr><td colspan="3" class="text-center text-muted small py-3">No data</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <h6 class="fw-bold mb-0">Order Detail (<?= date('d M Y', strtotime($from)) ?> – <?= date('d M Y', strtotime($to)) ?>)</h6>
                <a href="?from=<?= $from ?>&to=<?= $to ?>&export=1" class="btn btn-sm btn-outline-success">
                    <i class="bi bi-download me-1"></i>Export CSV
                </a>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0 small">
                    <thead class="table-light">
                        <tr><th class="ps-3">#</th><th>Date</th><th>Customer</th><th>Product</th><th>Qty</th><th>Total</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($order_details as $o): ?>
                    <tr>
                        <td class="ps-3 text-muted"><?= $o['order_id'] ?></td>
                        <td class="text-muted"><?= date('d M Y', strtotime($o['order_date'])) ?></td>
                        <td class="fw-semibold"><?= htmlspecialchars($o['customer_name']) ?></td>
                        <td><?= htmlspecialchars($o['product_title']) ?></td>
                        <td><?= $o['order_amount'] ?></td>
                        <td class="fw-semibold">RM <?= number_format($o['product_price'] * $o['order_amount'], 2) ?></td>
                        <td><span class="badge bg-<?= $status_colors[$o['order_status']] ?>"><?= ucfirst($o['order_status']) ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($order_details)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">No orders in this date range.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const labels = <?= json_encode(array_column($daily_data, 'day')) ?>;
const data   = <?= json_encode(array_map('floatval', array_column($daily_data, 'revenue'))) ?>;

new Chart(document.getElementById('revenueChart'), {
    type: 'bar',
    data: {
        labels,
        datasets: [{
            label: 'Revenue (RM)',
            data,
            backgroundColor: 'rgba(13,110,253,0.15)',
            borderColor: '#0d6efd',
            borderWidth: 2,
            borderRadius: 6,
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { callback: v => 'RM ' + v } } }
    }
});
</script>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>