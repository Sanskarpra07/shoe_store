<?php
/**
 * --------------------------------------------------------------------------
 * Track Order - MegaFoot Storefront
 * --------------------------------------------------------------------------
 * Lets a customer look up an order by order number and email, then displays
 * the order items, payment details, and a visual delivery status tracker.
 * --------------------------------------------------------------------------
 */

// ---------- Session bootstrap ----------
require_once __DIR__ . '/../backend/security.php';
mf_session_start();

// ---------- Shared includes ----------
require_once __DIR__ . '/../backend/db.php';
require_once __DIR__ . '/../backend/auth_helper.php';

// ---------- Initialise lookup state ----------
$order_found = null;
$items       = [];
$searched    = false;

// ---------- Handle order lookup POST ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!mf_csrf_valid()) { mf_csrf_fail('track_order.php', ''); }

    $order_id = (int)($_POST['order_id'] ?? 0);
    $email    = trim($_POST['email'] ?? '');

    if ($order_id > 0 && !empty($email)) {
        $stmt = mysqli_prepare($conn, "SELECT * FROM orders WHERE id = ? AND customer_email = ?");
        mysqli_stmt_bind_param($stmt, "is", $order_id, $email);
        mysqli_stmt_execute($stmt);
        $order_found = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if ($order_found) {
            $oi = mysqli_query($conn,
                "SELECT oi.*, p.product_name
                 FROM order_items oi
                 LEFT JOIN products p ON oi.product_id = p.id
                 WHERE oi.order_id = $order_id"
            );
            while ($r = mysqli_fetch_assoc($oi)) { $items[] = $r; }
        }
        $searched = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<!-- ======== <head> ======== -->
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="shortcut icon" type="image/x-icon" href="favicon.ico">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Order - MegaFoot</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/frontend.css" rel="stylesheet">
</head>
<body>

<!-- ======== Navbar ======== -->
<?php frontend_navbar('track'); ?>

<!-- ======== PAGE HEAD ======== -->
<header class="page-head pb-0">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Track order</li>
            </ol>
        </nav>
        <span class="eyebrow">Where is my order?</span>
        <h1>Track your order</h1>
        <p>Enter your order number and the email you used at checkout to see the latest delivery status.</p>
    </div>
</header>

<!-- ======== Track Order ======== -->
<div class="container pb-5">
    <div class="track-grid">
        <div class="track-side">
            <section class="panel">
                <div class="panel-header">
                    <h2><i class="bi bi-search me-2"></i>Look up an order</h2>
                </div>
                <div class="panel-body">
                    <form method="POST" action="track_order.php">
                        <?= mf_csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label" for="track-id">Order number <span class="text-danger">*</span></label>
                            <input type="number" id="track-id" name="order_id" class="form-control" required
                                   placeholder="e.g. 1" value="<?= htmlspecialchars($_POST['order_id'] ?? '') ?>">
                        </div>
                        <div class="mb-4">
                            <label class="form-label" for="track-email">Email address <span class="text-danger">*</span></label>
                            <input type="email" id="track-email" name="email" class="form-control" required
                                   placeholder="you@example.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                        </div>
                        <button type="submit" class="btn btn-accent w-100">
                            <i class="bi bi-search me-1"></i>Track order
                        </button>
                    </form>
                </div>
            </section>

            <div class="track-help">
                <i class="bi bi-info-circle"></i>
                <div>
                    <strong class="d-block text-dark mb-1">Need a hand?</strong>
                    Your order number is in the confirmation email we sent after checkout. You can also
                    <a href="my_orders.php">view your orders</a> if you're signed in.
                </div>
            </div>
        </div>

        <div>
            <?php if ($searched && !$order_found): ?>
                <div class="panel empty-state">
                    <i class="bi bi-x-circle"></i>
                    <h4>No order found</h4>
                    <p>We couldn't match that order number and email. Check both details and try again.</p>
                    <a href="track_order.php" class="btn btn-outline-dark">Try another lookup</a>
                </div>
            <?php elseif ($order_found): ?>
                <section class="panel">
                    <div class="panel-header">
                        <h2><i class="bi bi-box me-2"></i>Order #<?= (int) $order_found['id'] ?></h2>
                        <span class="badge order-status-<?= htmlspecialchars($order_found['status']) ?>"><?= htmlspecialchars(ucfirst($order_found['status'])) ?></span>
                    </div>
                    <div class="panel-body">
                        <h3 class="h6 fw-bold mb-3"><i class="bi bi-bag me-2 text-muted"></i>Order items</h3>
                        <div class="table-responsive">
                            <table class="table orders-table align-middle">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Qty</th>
                                        <th class="text-end">Price</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td data-label="Product"><?= htmlspecialchars($item['product_name'] ?? 'Product') ?></td>
                                        <td data-label="Qty">x<?= (int) $item['quantity'] ?></td>
                                        <td class="text-end fw-semibold" data-label="Price">NPR <?= number_format($item['price'], 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($items)): ?>
                                    <tr><td colspan="3" class="text-center text-muted">No items recorded.</td></tr>
                                <?php endif; ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="2" class="text-end fw-bold">Total</td>
                                        <td class="text-end fw-bold text-success">NPR <?= number_format($order_found['total_amount'], 2) ?></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <h3 class="h6 fw-bold mt-4 mb-3"><i class="bi bi-truck me-2 text-muted"></i>Delivery status</h3>
                        <div class="order-timeline">
                            <?php
                            $steps = ['pending' => 'Order placed', 'processing' => 'Processing', 'shipped' => 'Shipped', 'delivered' => 'Delivered'];
                            $current_idx = array_search($order_found['status'], array_keys($steps), true);
                            $idx = 0;
                            foreach ($steps as $key => $label):
                                $done = $order_found['status'] !== 'cancelled' && $current_idx !== false && $idx <= $current_idx;
                                $current = $key === $order_found['status'];
                            ?>
                                <div class="timeline-step <?= $done ? 'done' : '' ?> <?= $current ? 'current' : '' ?>">
                                    <span class="timeline-step__dot"><i class="bi <?= $done ? 'bi-check-lg' : 'bi-circle' ?>"></i></span>
                                    <span class="timeline-label"><?= $label ?><?php if ($current): ?> <span class="badge bg-success ms-1">Now</span><?php endif; ?></span>
                                </div>
                            <?php $idx++; endforeach; ?>
                            <?php if ($order_found['status'] === 'cancelled'): ?>
                                <div class="timeline-step cancelled">
                                    <span class="timeline-step__dot"><i class="bi bi-x-lg"></i></span>
                                    <span class="timeline-label">Order cancelled</span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="track-order-meta">
                            <div>
                                <span>Payment method</span>
                                <strong class="text-uppercase"><?= htmlspecialchars($order_found['payment_method']) ?></strong>
                            </div>
                            <div>
                                <span>Payment status</span>
                                <strong><?= htmlspecialchars(ucfirst($order_found['payment_status'])) ?></strong>
                            </div>
                            <div>
                                <span>Placed on</span>
                                <strong><?= date('d M Y, h:i A', strtotime($order_found['created_at'])) ?></strong>
                            </div>
                            <div>
                                <span>Shipping to</span>
                                <strong><?= htmlspecialchars($order_found['customer_address']) ?></strong>
                            </div>
                            <?php if (!empty($order_found['delivery_slot'])): ?>
                                <div>
                                    <span>Delivery slot</span>
                                    <strong><?= htmlspecialchars($order_found['delivery_slot']) ?></strong>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>
            <?php else: ?>
                <div class="panel empty-state">
                    <i class="bi bi-geo-alt"></i>
                    <h4>Track any order</h4>
                    <p>Your delivery timeline, payment status and items will appear here after you look up an order.</p>
                    <a href="shop.php" class="btn btn-accent">Continue shopping <i class="bi bi-arrow-right ms-1"></i></a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ======== Footer ======== -->
<?php frontend_footer(); ?>

<!-- ======== Scripts ======== -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>