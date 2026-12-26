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
// Dates go into the page and the CSV file name, so accept nothing but a date
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $from)) $from = date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $to))   $to   = date('Y-m-d');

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
    "SELECT COUNT(*) AS total, COALESCE(SUM(order_status = 'completed'), 0) AS completed
     FROM orders WHERE DATE(order_date) BETWEEN ? AND ?"
);
$ord_count->execute([$from, $to]);
['total' => $order_count, 'completed' => $completed_count] = $ord_count->fetch();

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

$admin_title = 'Sales report';
require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="page-head">
    <h1>Sales report</h1>
    <form method="GET" class="d-flex flex-wrap align-items-end gap-2">
        <div><label class="form-label" for="from">From</label><input type="date" id="from" name="from" class="form-control form-control-sm" value="<?= $from ?>"></div>
        <div><label class="form-label" for="to">To</label><input type="date" id="to" name="to" class="form-control form-control-sm" value="<?= $to ?>"></div>
        <button type="submit" class="btn btn-primary btn-sm">Show</button>
        <a href="?from=<?= $from ?>&to=<?= $to ?>&export=1" class="btn btn-quiet btn-sm">Download CSV</a>
    </form>
</div>

<dl class="panel figures">
    <div><dt>Revenue</dt><dd class="num">RM <?= number_format($revenue, 2) ?></dd><small>Completed orders</small></div>
    <div><dt>Average order</dt><dd class="num">RM <?= number_format($completed_count > 0 ? $revenue / $completed_count : 0, 2) ?></dd><small>Completed orders</small></div>
    <div><dt>Orders</dt><dd><?= $order_count ?></dd><small><?= $completed_count ?> completed</small></div>
    <div><dt>Best seller</dt><dd class="words"><?= $top_products ? htmlspecialchars($top_products[0]['product_title']) : 'None yet' ?></dd><small><?= $top_products ? $top_products[0]['units_sold'] . ' sold' : '' ?></small></div>
</dl>

<div class="row g-4">
    <div class="col-xl-7">
        <section class="panel h-100">
            <div class="panel-head"><h2>Revenue on days with sales</h2></div>
            <div class="panel-body">
                <?php if ($daily_data): ?>
                    <div style="height:260px"><canvas id="revenueChart" role="img" aria-label="Bar chart of revenue on days with sales. The orders are listed in the table below."></canvas></div>
                <?php else: ?>
                    <p class="text-muted mb-0">No completed orders between these dates.</p>
                <?php endif; ?>
            </div>
        </section>
    </div>
    <div class="col-xl-5">
        <section class="panel h-100">
            <div class="panel-head"><h2>Top products</h2></div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Product</th><th class="text-end">Sold</th><th class="text-end">Revenue</th></tr></thead>
                    <tbody>
                    <?php if (empty($top_products)): ?><tr><td colspan="3" class="text-muted">No sales between these dates.</td></tr><?php endif; ?>
                    <?php foreach ($top_products as $tp): ?>
                    <tr>
                        <td><?= htmlspecialchars($tp['product_title']) ?></td>
                        <td class="num text-end"><?= $tp['units_sold'] ?></td>
                        <td class="num text-end text-nowrap">RM <?= number_format($tp['revenue'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
    <div class="col-12">
        <section class="panel">
            <div class="panel-head"><h2>Orders from <?= date('j M Y', strtotime($from)) ?> to <?= date('j M Y', strtotime($to)) ?></h2></div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Order</th><th>Date</th><th>Customer</th><th>Product</th><th class="text-end">Quantity</th><th class="text-end">Total</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php if (empty($order_details)): ?><tr><td colspan="7" class="text-muted">No orders between these dates.</td></tr><?php endif; ?>
                    <?php foreach ($order_details as $o): ?>
                    <tr>
                        <td class="text-muted"><?= $o['order_id'] ?></td>
                        <td class="text-nowrap"><?= date('j M Y', strtotime($o['order_date'])) ?></td>
                        <td class="fw-semibold"><?= htmlspecialchars($o['customer_name']) ?></td>
                        <td><?= htmlspecialchars($o['product_title']) ?></td>
                        <td class="num text-end"><?= $o['order_amount'] ?></td>
                        <td class="num text-end text-nowrap">RM <?= number_format($o['product_price'] * $o['order_amount'], 2) ?></td>
                        <td><span class="status status-<?= $o['order_status'] ?>"><?= ucfirst($o['order_status']) ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>

<?php if ($daily_data): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const days = <?= json_encode(array_map(fn($d) => date('j M', strtotime($d['day'])), $daily_data)) ?>;
const revenue = <?= json_encode(array_map('floatval', array_column($daily_data, 'revenue'))) ?>;
Chart.defaults.font.family = 'Archivo, sans-serif';
Chart.defaults.font.size = 13;
Chart.defaults.color = '#56617a';
new Chart(document.getElementById('revenueChart'), {
    type: 'bar',
    data: { labels: days, datasets: [{ data: revenue, backgroundColor: '#2340a8', borderRadius: 4, maxBarThickness: 24 }] },
    options: {
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: { legend: { display: false }, tooltip: { displayColors: false, callbacks: { label: c => 'RM ' + c.parsed.y.toFixed(2) } } },
        scales: {
            x: { grid: { display: false }, border: { color: '#97a4b8' } },
            y: { beginAtZero: true, border: { display: false }, grid: { color: '#e8edf3' }, ticks: { maxTicksLimit: 5, callback: v => 'RM ' + v } }
        }
    }
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
