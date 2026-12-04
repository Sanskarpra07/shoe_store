<?php
/**
 * --------------------------------------------------------------------------
 * ADMIN SALES REPORTS
 * --------------------------------------------------------------------------
 * Shows sales metrics for a selectable date range: revenue, pending
 * payments, orders, average order value, orders by status, payment method
 * breakdown, and top selling products. Also exports the same data as a CSV.
 * --------------------------------------------------------------------------
 */

// --- Session bootstrap + shared database connection -------------------------
require_once __DIR__ . '/../backend/security.php';
mf_session_start();
$page_title = 'Sales Reports';
$current_page = 'reports';
require_once __DIR__ . '/../backend/db.php';

// --- Admin auth guard -------------------------------------------------------
// The shared header repeats this check for the HTML page, but the CSV export
// below calls exit() BEFORE the header is included. Guarding here means the
// export can never be reached unauthenticated (previously it was).
if (!isset($_SESSION['username']) || !isset($_SESSION['role'])
    || !in_array($_SESSION['role'], ['admin', 'staff'], true)) {
    header("Location: login.php");
    exit();
}
if (!empty($_SESSION['must_change_password'])) {
    header("Location: change_password.php");
    exit();
}

// --- Date range filter ------------------------------------------------------
// Defaults to the current month; converts dates into full timestamps so the
// BETWEEN comparison also covers the end of the "to" day.
$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');
$from = is_string($from) ? $from : date('Y-m-01');
$to   = is_string($to)   ? $to   : date('Y-m-d');

$from_ts = strtotime($from);
$to_ts   = strtotime($to);
if ($from_ts === false) { $from_ts = strtotime(date('Y-m-01')); }
if ($to_ts === false)   { $to_ts   = strtotime(date('Y-m-d')); }

// Normalize to strict Y-m-d. This keeps the values safe inside HTML attributes
// and the CSV filename (no reflected XSS / response-header injection).
$from   = date('Y-m-d', $from_ts);
$to     = date('Y-m-d', $to_ts);
$from_s = date('Y-m-d 00:00:00', $from_ts);
$to_s   = date('Y-m-d 23:59:59', $to_ts);

$export = $_GET['export'] ?? '';

// --- Helper: count rows for a parameterized query -----------------------------
function row_count($conn, $sql, $from_s, $to_s) {
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $from_s, $to_s);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['c'];
}

// --- Metrics within the selected range --------------------------------------
$range_orders   = row_count($conn, "SELECT COUNT(*) AS c FROM orders WHERE created_at BETWEEN ? AND ?", $from_s, $to_s);
$stmt = mysqli_prepare($conn, "SELECT IFNULL(SUM(total_amount),0) AS r FROM orders WHERE created_at BETWEEN ? AND ? AND payment_status='completed'");
mysqli_stmt_bind_param($stmt, "ss", $from_s, $to_s);
mysqli_stmt_execute($stmt);
$range_revenue = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['r'];
$stmt = mysqli_prepare($conn, "SELECT IFNULL(SUM(total_amount),0) AS r FROM orders WHERE created_at BETWEEN ? AND ? AND payment_status='pending'");
mysqli_stmt_bind_param($stmt, "ss", $from_s, $to_s);
mysqli_stmt_execute($stmt);
$range_pending_pay = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['r'];
$avg_order_value = $range_orders > 0 ? $range_revenue / $range_orders : 0;

// --- Orders grouped by status ---------------------------------------------------
$stmt = mysqli_prepare($conn, "SELECT status, COUNT(*) AS c FROM orders WHERE created_at BETWEEN ? AND ? GROUP BY status");
mysqli_stmt_bind_param($stmt, "ss", $from_s, $to_s);
mysqli_stmt_execute($stmt);
$status_data = mysqli_stmt_get_result($stmt);

// --- Payment method breakdown -----------------------------------------------------
$stmt = mysqli_prepare($conn, "SELECT payment_method, COUNT(*) AS c, IFNULL(SUM(total_amount),0) AS rev FROM orders WHERE created_at BETWEEN ? AND ? GROUP BY payment_method");
mysqli_stmt_bind_param($stmt, "ss", $from_s, $to_s);
mysqli_stmt_execute($stmt);
$payment_data = mysqli_stmt_get_result($stmt);

// --- Top selling products ----------------------------------------------------------
$stmt = mysqli_prepare($conn,
    "SELECT p.product_name, SUM(oi.quantity) AS qty_sold, SUM(oi.quantity * oi.price) AS revenue
     FROM order_items oi
     JOIN orders o ON oi.order_id = o.id
     JOIN products p ON oi.product_id = p.id
     WHERE o.created_at BETWEEN ? AND ?
     GROUP BY oi.product_id, p.product_name
     ORDER BY qty_sold DESC LIMIT 10");
mysqli_stmt_bind_param($stmt, "ss", $from_s, $to_s);
mysqli_stmt_execute($stmt);
$top_products = mysqli_stmt_get_result($stmt);

// --- CSV export ---------------------------------------------------------------------
if ($export === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="sales_report_' . $from . '_to_' . $to . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['MegaFoot Sales Report', $from, 'to', $to]);
    fputcsv($out, []);
    fputcsv($out, ['Metric', 'Value']);
    fputcsv($out, ['Orders', $range_orders]);
    fputcsv($out, ['Revenue (Paid)', $range_revenue]);
    fputcsv($out, ['Pending Payments', $range_pending_pay]);
    fputcsv($out, ['Avg Order Value', round($avg_order_value, 2)]);
    fputcsv($out, []);
    fputcsv($out, ['Product', 'Qty Sold', 'Revenue']);
    $stmt = mysqli_prepare($conn,
        "SELECT p.product_name, SUM(oi.quantity) AS qty_sold, SUM(oi.quantity * oi.price) AS revenue
         FROM order_items oi JOIN orders o ON oi.order_id = o.id JOIN products p ON oi.product_id = p.id
         WHERE o.created_at BETWEEN ? AND ?
         GROUP BY oi.product_id, p.product_name ORDER BY qty_sold DESC");
    mysqli_stmt_bind_param($stmt, "ss", $from_s, $to_s);
    mysqli_stmt_execute($stmt);
    $t = mysqli_stmt_get_result($stmt);
    while ($r = mysqli_fetch_assoc($t)) {
        fputcsv($out, [$r['product_name'], $r['qty_sold'], $r['revenue']]);
    }
    fclose($out);
    exit();
}
?>

<?php require_once 'includes/header.php'; ?>

<!-- ======== PAGE HEADER ======== -->
<div class="page-header">
    <div>
        <h2>Sales Reports</h2>
        <p class="page-sub">Analyze sales performance for a date range</p>
    </div>
</div>

<!-- ======== DATE RANGE FILTER ======== -->
<div class="card" style="padding:16px 20px;">
    <form method="GET" action="reports.php" class="report-filter">
        <label>From:</label>
        <input type="date" name="from" value="<?= htmlspecialchars($from) ?>">
        <label>To:</label>
        <input type="date" name="to" value="<?= htmlspecialchars($to) ?>">
        <button type="submit" class="btn btn-small"><i class="bi bi-funnel"></i> Filter</button>
        <a class="btn btn-green btn-small" href="reports.php?from=<?= urlencode($from) ?>&amp;to=<?= urlencode($to) ?>&amp;export=csv"><i class="bi bi-download"></i> Download CSV</a>
    </form>
</div>

<!-- ======== REPORT METRIC CARDS ======== -->
<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-icon icon-green"><i class="bi bi-currency-dollar"></i></div>
        <div>
            <div class="stat-value">NPR <?= number_format($range_revenue, 2) ?></div>
            <div class="stat-label">Revenue (Completed)</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon icon-warning"><i class="bi bi-hourglass"></i></div>
        <div>
            <div class="stat-value">NPR <?= number_format($range_pending_pay, 2) ?></div>
            <div class="stat-label">Pending Payments</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon icon-orange"><i class="bi bi-bag"></i></div>
        <div>
            <div class="stat-value"><?= $range_orders ?></div>
            <div class="stat-label">Orders Placed</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon icon-sky"><i class="bi bi-graph-up-arrow"></i></div>
        <div>
            <div class="stat-value">NPR <?= number_format($avg_order_value, 2) ?></div>
            <div class="stat-label">Avg Order Value</div>
        </div>
    </div>
</div>

<!-- ======== ORDERS BY STATUS (panel) ======== -->
<div class="panel-card" style="max-width:400px;">
    <div class="panel-header">
        <h3><i class="bi bi-bar-chart"></i> Orders by Status</h3>
    </div>
    <div class="panel-body">
    <div style="overflow-x:auto;">
    <table class="table">
    <tr>
        <th>Status</th>
        <th>Orders</th>
    </tr>
    <?php while ($s = mysqli_fetch_assoc($status_data)): ?>
    <tr>
        <td>
            <span class="badge badge-<?=
                ['pending'=>'warning','processing'=>'info','shipped'=>'primary','delivered'=>'success','cancelled'=>'danger'][$s['status']] ?? 'secondary'
            ?>"><?= ucfirst($s['status']) ?></span>
        </td>
        <td class="center"><?= $s['c'] ?></td>
    </tr>
    <?php endwhile; ?>
    </table>
    </div>
    </div>
</div>

<!-- ======== PAYMENT METHODS (panel) ======== -->
<div class="panel-card" style="max-width:520px;">
    <div class="panel-header">
        <h3><i class="bi bi-credit-card"></i> Payment Methods</h3>
    </div>
    <div class="panel-body">
    <div style="overflow-x:auto;">
    <table class="table">
    <tr>
        <th>Method</th>
        <th>Orders</th>
        <th>Revenue</th>
    </tr>
    <?php while ($p = mysqli_fetch_assoc($payment_data)): ?>
    <tr>
        <td><strong><?= htmlspecialchars($p['payment_method']) ?></strong></td>
        <td class="center"><?= $p['c'] ?></td>
        <td class="center">NPR <?= number_format($p['rev'], 2) ?></td>
    </tr>
    <?php endwhile; ?>
    </table>
    </div>
    </div>
</div>

<!-- ======== TOP SELLING PRODUCTS (panel) ======== -->
<div class="panel-card" style="max-width:620px;">
    <div class="panel-header">
        <h3><i class="bi bi-trophy"></i> Top Selling Products</h3>
    </div>
    <div class="panel-body">
    <div style="overflow-x:auto;">
    <table class="table">
    <tr>
        <th>#</th>
        <th>Product</th>
        <th>Quantity Sold</th>
        <th>Revenue</th>
    </tr>
    <?php $i = 1; while ($r = mysqli_fetch_assoc($top_products)): ?>
    <tr>
        <td class="center"><?= $i++ ?></td>
        <td><strong><?= htmlspecialchars($r['product_name']) ?></strong></td>
        <td class="center"><span class="badge badge-primary"><?= $r['qty_sold'] ?></span></td>
        <td class="center">NPR <?= number_format($r['revenue'], 2) ?></td>
    </tr>
    <?php endwhile; ?>
    <?php if (mysqli_num_rows($top_products) === 0): ?>
    <tr><td colspan="4"><div class="empty-state"><i class="bi bi-inbox"></i>No sales in this period.</div></td></tr>
    <?php endif; ?>
    </table>
    </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>