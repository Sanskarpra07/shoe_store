<?php
/**
 * --------------------------------------------------------------------------
 * eSewa Failure Callback - MegaFoot Storefront
 * --------------------------------------------------------------------------
 * Handles the eSewa failure redirect: marks the order as payment-failed
 * and displays a friendly error page with retry options.
 * --------------------------------------------------------------------------
 */
// ---------- Session bootstrap ----------
require_once __DIR__ . '/../backend/security.php';
mf_session_start();

// ---------- Shared requires ----------
require_once __DIR__ . '/../backend/db.php';
require_once __DIR__ . '/../backend/auth_helper.php';

// ---------- Mark order as failed ----------
// The order reference arrives in the URL and is therefore user-controlled.
// Only update the order when it belongs to the logged-in customer or is the
// order this browser just started paying for. Without this check any visitor
// could mark an arbitrary order as failed with ?oid=<id>.
$oid = $_GET['oid'] ?? $_GET['pid'] ?? '';
if (is_numeric($oid)) {
    $order_id = (int)$oid;
} else {
    $order_id = (int)str_replace('order_', '', $oid);
}

if ($order_id > 0) {
    $stmt = mysqli_prepare($conn,
        "SELECT id, customer_id, payment_method, payment_status FROM orders WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $order_id);
    mysqli_stmt_execute($stmt);
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    $session_order    = (int)($_SESSION['order_id_on_payment'] ?? 0);
    $session_customer = (int)($_SESSION['customer_id'] ?? 0);

    $is_owner          = $order && $session_customer > 0
        && (int)$order['customer_id'] === $session_customer;
    $is_current_attempt = ($session_order === $order_id);

    // Never downgrade a completed/refunded payment, and only touch eSewa orders
    // that are still awaiting payment.
    if ($order && ($is_owner || $is_current_attempt)
        && $order['payment_method'] === 'esewa'
        && $order['payment_status'] === 'pending') {
        $stmt = mysqli_prepare($conn,
            "UPDATE orders SET payment_status = 'failed' WHERE id = ? AND payment_status = 'pending'");
        mysqli_stmt_bind_param($stmt, "i", $order_id);
        mysqli_stmt_execute($stmt);
    }
}
unset($_SESSION['order_id_on_payment']);
?>
<!DOCTYPE html>
<html lang="en">
<!-- ======== <head> ======== -->
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="shortcut icon" type="image/x-icon" href="favicon.ico">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Failed - MegaFoot</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/frontend.css" rel="stylesheet">
</head>
<body>

<!-- ======== Navbar ======== -->
<?php frontend_navbar(); ?>

<!-- ======== Page Content ======== -->
<section class="result-section">
    <div class="container">
        <div class="result-card">
            <span class="result-icon result-icon--danger"><i class="bi bi-x-lg"></i></span>
            <span class="eyebrow justify-content-center">Payment not completed</span>
            <h1>Payment failed</h1>
            <p>Your payment was not completed, so the order was not confirmed. You can try again or choose another payment option at checkout.</p>
            <div class="result-actions">
                <a href="cart.php" class="btn btn-accent"><i class="bi bi-bag me-1"></i>Back to cart</a>
                <a href="checkout.php" class="btn btn-outline-dark">Try again</a>
                <a href="contact.php" class="btn btn-outline-secondary">Contact support</a>
            </div>
        </div>
    </div>
</section>

<!-- ======== Footer ======== -->
<?php frontend_footer(); ?>

<!-- ======== Scripts ======== -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
