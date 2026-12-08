<?php
/**
 * --------------------------------------------------------------------------
 * Invoice - MegaFoot Storefront
 * --------------------------------------------------------------------------
 * Generates a printable order invoice for a given order. The logged-in
 * customer can view their own orders; completed orders are also accessible
 * via tracking links.
 * --------------------------------------------------------------------------
 */
// ---------- Shared requires ----------
require_once __DIR__ . '/../backend/db.php';
require_once __DIR__ . '/../backend/auth_helper.php';

// ---------- Load order ----------
$order_id = (int)($_GET['order_id'] ?? 0);
if ($order_id <= 0) { header("Location: index.php"); exit(); }

$stmt = mysqli_prepare($conn, "SELECT o.*, o.id AS oid FROM orders o WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $order_id);
mysqli_stmt_execute($stmt);
$order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$order) { header("Location: index.php"); exit(); }

// ---------- Auth check ----------
// Only the customer who owns the order may view its invoice. Checkout requires
// login, so every legitimate invoice request comes from the owner (via
// my_orders.php or order_success.php). Anyone else is redirected without
// revealing whether the order exists.
$is_owner = isset($_SESSION['customer_id'])
    && (int)$order['customer_id'] === (int)$_SESSION['customer_id'];
if (!$is_owner) {
    if (empty($_SESSION['customer_id'])) {
        $_SESSION['redirect_after_login'] = 'invoice.php?order_id=' . $order_id;
        header("Location: login.php");
    } else {
        header("Location: index.php");
    }
    exit();
}

// ---------- Fetch order items ----------
$items_stmt = mysqli_prepare($conn,
    "SELECT oi.*, p.product_name, p.image FROM order_items oi
     JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
mysqli_stmt_bind_param($items_stmt, "i", $order_id);
mysqli_stmt_execute($items_stmt);
$items = mysqli_stmt_get_result($items_stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="shortcut icon" type="image/x-icon" href="favicon.ico">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #<?= (int) $order['oid'] ?> - MegaFoot</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/frontend.css" rel="stylesheet">
</head>
<body>

<div class="invoice-page">
    <div class="invoice-doc">
        <!-- ======== Invoice Header ======== -->
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div class="invoice-brand">
                <span class="invoice-brand__mark"><i class="bi bi-bag-heart"></i></span>
                <div>
                    <div class="invoice-brand__name">MegaFoot</div>
                    <div class="small text-muted">Durbar Marg, Kathmandu, Nepal</div>
                    <div class="small text-muted">info@megafoot.com · +977-1-456789</div>
                </div>
            </div>
            <div class="text-md-end">
                <h1 class="h3 mb-1">Invoice</h1>
                <div class="small"><strong>#<?= (int) $order['oid'] ?></strong></div>
                <div class="small text-muted"><?= date('d M Y, h:i A', strtotime($order['created_at'])) ?></div>
            </div>
        </div>

        <hr class="my-4">

        <!-- ======== Billing & Payment Info ======== -->
        <div class="invoice-meta">
            <div>
                <h2>Bill to</h2>
                <strong><?= htmlspecialchars($order['customer_name']) ?></strong><br>
                <?= htmlspecialchars($order['customer_email']) ?><br>
                <?php if ($order['customer_phone']): ?><?= htmlspecialchars($order['customer_phone']) ?><br><?php endif; ?>
                <?= nl2br(htmlspecialchars($order['customer_address'])) ?>
            </div>
            <div>
                <h2>Payment</h2>
                <div class="small mb-1">Method: <strong class="text-uppercase"><?= htmlspecialchars($order['payment_method']) ?></strong></div>
                <div class="small mb-1">Payment: <span class="badge order-status-<?= $order['payment_status'] === 'completed' ? 'delivered' : ($order['payment_status'] === 'failed' ? 'cancelled' : 'pending') ?>"><?= htmlspecialchars(ucfirst($order['payment_status'])) ?></span></div>
                <div class="small mb-1">Order: <span class="badge order-status-<?= htmlspecialchars($order['status']) ?>"><?= htmlspecialchars(ucfirst($order['status'])) ?></span></div>
                <?php if (!empty($order['delivery_slot'])): ?>
                    <div class="small">Delivery slot: <strong><?= htmlspecialchars($order['delivery_slot']) ?></strong></div>
                <?php endif; ?>
            </div>
        </div>

        <!-- ======== Order Items Table ======== -->
        <div class="table-responsive">
            <table class="table invoice-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th class="text-center">Qty</th>
                        <th class="text-end">Price</th>
                        <th class="text-end">Total</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($item = mysqli_fetch_assoc($items)): ?>
                    <tr>
                        <td><?= htmlspecialchars($item['product_name']) ?></td>
                        <td class="text-center"><?= (int) $item['quantity'] ?></td>
                        <td class="text-end">NPR <?= number_format($item['price'], 2) ?></td>
                        <td class="text-end fw-semibold">NPR <?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- ======== Totals ======== -->
        <div class="invoice-totals">
            <div><span>Subtotal</span><span>NPR <?= number_format($order['total_amount'], 2) ?></span></div>
            <div><span>Delivery</span><span class="text-success fw-semibold">Free</span></div>
            <div class="grand-total"><span>Grand total</span><span>NPR <?= number_format($order['total_amount'], 2) ?></span></div>
        </div>

        <div class="text-center text-muted small mt-4">Thank you for shopping with MegaFoot!</div>
    </div>

    <!-- ======== Print / Back Actions ======== -->
    <div class="text-center no-print my-4 d-flex justify-content-center flex-wrap gap-2">
        <button onclick="window.print()" class="btn btn-dark"><i class="bi bi-printer me-1"></i>Print invoice</button>
        <a href="my_orders.php?view=<?= (int) $order['oid'] ?>" class="btn btn-outline-dark">Back to order</a>
        <a href="shop.php" class="btn btn-outline-secondary">Continue shopping</a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
