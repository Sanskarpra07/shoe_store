<?php
/**
 * --------------------------------------------------------------------------
 * My Orders - MegaFoot Storefront
 * --------------------------------------------------------------------------
 * Lists the customer's order history and, when a specific order is requested,
 * shows its detail view with items, timeline and payment information.
 * --------------------------------------------------------------------------
 */

// ---------- Session bootstrap --------------------------------
require_once __DIR__ . '/../backend/security.php';
mf_session_start();
require_once __DIR__ . '/../backend/db.php';
require_once __DIR__ . '/../backend/auth_helper.php';

// ---------- Require customer login ---------------------------
if (!is_customer_logged_in()) {
    $_SESSION['redirect_after_login'] = 'my_orders.php';
    header("Location: login.php");
    exit();
}

$customer_id = (int) $_SESSION['customer_id'];

// ---------- Handle view-order GET action ---------------------
$view_order_id = isset($_GET['view']) ? (int)$_GET['view'] : 0;
$order_detail  = null;
$order_items   = [];

if ($view_order_id > 0) {
    $stmt = mysqli_prepare($conn, "SELECT * FROM orders WHERE id = ? AND customer_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $view_order_id, $customer_id);
    mysqli_stmt_execute($stmt);
    $order_detail = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($order_detail) {
        $oi = mysqli_query($conn,
            "SELECT oi.*, p.product_name, p.image
             FROM order_items oi
             LEFT JOIN products p ON oi.product_id = p.id
             WHERE oi.order_id = $view_order_id"
        );
        while ($r = mysqli_fetch_assoc($oi)) { $order_items[] = $r; }
    }
}

// ---------- Fetch order list --------------------------------
$orders = mysqli_query($conn,
    "SELECT o.*, (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
     FROM orders o WHERE o.customer_id = $customer_id ORDER BY o.created_at DESC"
);
$order_count = mysqli_num_rows($orders);
?>
<!DOCTYPE html>
<html lang="en">
<!-- ======== HEAD ======== -->
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="shortcut icon" type="image/x-icon" href="favicon.ico">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - MegaFoot</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/frontend.css" rel="stylesheet">
</head>
<body>

<!-- ======== NAVBAR ======== -->
<?php frontend_navbar(); ?>

<?php if ($order_detail): ?>
<!-- ======== ORDER DETAIL HEAD ======== -->
<header class="page-head pb-0">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item"><a href="my_account.php">My account</a></li>
                <li class="breadcrumb-item"><a href="my_orders.php">My orders</a></li>
                <li class="breadcrumb-item active" aria-current="page">#<?= (int) $order_detail['id'] ?></li>
            </ol>
        </nav>
        <span class="eyebrow">Order details</span>
        <h1>Order #<?= (int) $order_detail['id'] ?></h1>
        <p>Placed on <?= date('d M Y, h:i A', strtotime($order_detail['created_at'])) ?>.</p>
    </div>
</header>

<!-- ======== ORDER DETAIL ======== -->
<div class="container pb-5">
    <div class="row g-4">
        <div class="col-lg-8">
            <section class="panel">
                <div class="panel-header">
                    <h2><i class="bi bi-receipt me-2"></i>Items in this order</h2>
                    <a href="invoice.php?order_id=<?= (int) $order_detail['id'] ?>" target="_blank" class="section-link">
                        <i class="bi bi-printer"></i>Invoice
                    </a>
                </div>
                <div class="panel-body panel-body--flush">
                    <div class="table-responsive">
                        <table class="table orders-table align-middle">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Qty</th>
                                    <th>Price</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($order_items as $item): ?>
                                <tr>
                                    <td data-label="Product">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="cart-item-thumb" style="width:56px;height:56px;">
                                                <?php if (!empty($item['image'])): ?>
                                                    <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['product_name'] ?? 'Product') ?>">
                                                <?php else: ?>
                                                    <div class="placeholder"><i class="bi bi-basket"></i></div>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <span class="fw-semibold"><?= htmlspecialchars($item['product_name'] ?? 'Product') ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td data-label="Qty"><?= (int) $item['quantity'] ?></td>
                                    <td data-label="Price">NPR <?= number_format($item['price'], 2) ?></td>
                                    <td class="fw-bold" data-label="Total">NPR <?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($order_items)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-4">No items recorded for this order.</td></tr>
                            <?php endif; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3" class="text-end fw-semibold">Order total</td>
                                    <td class="fw-bold fs-5 text-success">NPR <?= number_format($order_detail['total_amount'], 2) ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </section>
        </div>

        <div class="col-lg-4">
            <section class="panel mb-3">
                <div class="panel-header">
                    <h2><i class="bi bi-truck me-2"></i>Status</h2>
                    <span class="badge order-status-<?= htmlspecialchars($order_detail['status']) ?>"><?= htmlspecialchars(ucfirst($order_detail['status'])) ?></span>
                </div>
                <div class="panel-body">
                    <div class="order-timeline">
                        <?php
                        $steps = ['pending' => 'Order placed', 'processing' => 'Processing', 'shipped' => 'Shipped', 'delivered' => 'Delivered'];
                        $order_status = $order_detail['status'];
                        $current_idx = array_search($order_status, array_keys($steps), true);
                        $idx = 0;
                        foreach ($steps as $key => $label):
                            $done = $current_idx !== false && $idx <= $current_idx;
                            $current = $key === $order_status;
                        ?>
                            <div class="timeline-step <?= $done ? 'done' : '' ?> <?= $current ? 'current' : '' ?>">
                                <span class="timeline-step__dot"><i class="bi <?= $done ? 'bi-check-lg' : 'bi-circle' ?>"></i></span>
                                <span class="timeline-label"><?= $label ?><?php if ($current): ?> <span class="badge bg-success ms-1">Now</span><?php endif; ?></span>
                            </div>
                        <?php $idx++; endforeach; ?>
                        <?php if ($order_status === 'cancelled'): ?>
                            <div class="timeline-step cancelled">
                                <span class="timeline-step__dot"><i class="bi bi-x-lg"></i></span>
                                <span class="timeline-label">Order cancelled</span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <section class="panel">
                <div class="panel-header">
                    <h2><i class="bi bi-credit-card me-2"></i>Payment & delivery</h2>
                </div>
                <div class="panel-body">
                    <div class="order-detail-summary">
                        <div>
                            <span>Method</span>
                            <strong class="text-uppercase"><?= htmlspecialchars($order_detail['payment_method']) ?></strong>
                        </div>
                        <div>
                            <span>Status</span>
                            <strong><?= htmlspecialchars(ucfirst($order_detail['payment_status'])) ?></strong>
                        </div>
                        <?php if ($order_detail['transaction_id']): ?>
                            <div>
                                <span>Transaction</span>
                                <strong><?= htmlspecialchars($order_detail['transaction_id']) ?></strong>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($order_detail['delivery_slot'])): ?>
                            <div>
                                <span>Delivery slot</span>
                                <strong><?= htmlspecialchars($order_detail['delivery_slot']) ?></strong>
                            </div>
                        <?php endif; ?>
                        <div>
                            <span>Shipping to</span>
                            <strong><?= htmlspecialchars($order_detail['customer_address']) ?></strong>
                        </div>
                    </div>
                    <a href="my_orders.php" class="btn btn-outline-dark w-100 mt-3"><i class="bi bi-arrow-left me-1"></i>Back to orders</a>
                </div>
            </section>
        </div>
    </div>
</div>

<?php else: ?>
<!-- ======== ORDERS LIST HEAD ======== -->
<header class="page-head pb-0">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item"><a href="my_account.php">My account</a></li>
                <li class="breadcrumb-item active" aria-current="page">My orders</li>
            </ol>
        </nav>
        <span class="eyebrow">Order history</span>
        <h1>My orders</h1>
        <p>Track deliveries, review past purchases and open your invoices.</p>
    </div>
</header>

<!-- ======== ORDERS LIST ======== -->
<div class="container pb-5">
    <section class="panel">
        <div class="panel-header">
            <h2><i class="bi bi-box-seam me-2"></i>All orders</h2>
            <span class="badge badge-brand"><?= (int) $order_count ?> total</span>
        </div>

        <?php if ($order_count === 0): ?>
            <div class="empty-state">
                <i class="bi bi-inbox"></i>
                <h4>No orders yet</h4>
                <p>Your order history will appear here after your first purchase.</p>
                <a href="shop.php" class="btn btn-accent">Start shopping <i class="bi bi-arrow-right ms-1"></i></a>
            </div>
        <?php else: ?>
            <div class="panel-body panel-body--flush">
                <div class="table-responsive">
                    <table class="table orders-table align-middle">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Date placed</th>
                                <th>Items</th>
                                <th>Total</th>
                                <th>Payment</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php while ($o = mysqli_fetch_assoc($orders)): ?>
                            <tr>
                                <td class="fw-semibold" data-label="Order">#<?= (int) $o['id'] ?></td>
                                <td class="small" data-label="Date"><?= date('d M Y, h:i A', strtotime($o['created_at'])) ?></td>
                                <td data-label="Items"><?= (int) $o['item_count'] ?></td>
                                <td class="fw-bold" data-label="Total">NPR <?= number_format($o['total_amount'], 2) ?></td>
                                <td data-label="Payment"><span class="badge badge-brand"><?= htmlspecialchars(strtoupper($o['payment_method'])) ?></span></td>
                                <td data-label="Status"><span class="badge order-status-<?= htmlspecialchars($o['status']) ?>"><?= htmlspecialchars(ucfirst($o['status'])) ?></span></td>
                                <td class="text-end" data-label="Action">
                                    <a href="my_orders.php?view=<?= (int) $o['id'] ?>" class="btn btn-sm btn-outline-dark">View details</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php endif; ?>

<!-- ======== FOOTER ======== -->
<?php frontend_footer(); ?>

<!-- ======== SCRIPTS ======== -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>