<?php
/**
 * --------------------------------------------------------------------------
 * Khalti Callback - MegaFoot Storefront
 * --------------------------------------------------------------------------
 * Handles the Khalti KPG-2 callback after payment. Looks up the
 * transaction via the Khalti Lookup API for final verification, then
 * completes the order and decrements stock on success.
 * Docs: https://docs.khalti.com/khalti-epayment/#payment-verification-lookup
 * --------------------------------------------------------------------------
 */
// ---------- Session bootstrap ----------
require_once __DIR__ . '/../backend/security.php';
mf_session_start();

// ---------- Shared requires ----------
require_once __DIR__ . '/../backend/db.php';
require_once __DIR__ . '/../backend/payment_config.php';
require_once __DIR__ . '/../backend/auth_helper.php';

// ---------- Parse callback parameters ----------
$order_id = (int)($_GET['order_id'] ?? 0);
$pidx     = $_GET['pidx'] ?? '';
$cb_status = $_GET['status'] ?? '';
$cb_txn   = $_GET['transaction_id'] ?? '';

if ($order_id === 0) {
    die("Missing order reference.");
}

// ---------- Load order ----------
$stmt = mysqli_prepare($conn, "SELECT * FROM orders WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $order_id);
mysqli_stmt_execute($stmt);
$order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$order) {
    die("Order not found.");
}

// ---------- Khalti Lookup API helper ----------
// Calls the Khalti Lookup API (recommended final validation per docs)
function khalti_lookup($pidx) {
    $ch = curl_init(KHALTI_LOOKUP_URL);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Key ' . KHALTI_SECRET_KEY,
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['pidx' => $pidx]));
    $response = curl_exec($ch);
    curl_close($ch);
    return json_decode($response, true);
}

// ---------- Call Lookup API ----------
// The docs require the merchant to hit the Lookup API for final validation.
// Only status "Completed" must be treated as success.
$lookup = null;
if (!empty($pidx)) {
    $lookup = khalti_lookup($pidx);
}

$status     = $lookup['status'] ?? '';
$txn_id     = $lookup['transaction_id'] ?? $cb_txn;
$paid_paisa = (int)($lookup['total_amount'] ?? 0);
$expected_paisa = (int)round((float)$order['total_amount'] * 100);

// ---------- Bind the lookup result to THIS order -----------------------------
// The callback's order_id is attacker-controllable (it is just a GET param),
// so a valid pidx from one order must not be able to complete another order
// with the same amount. Khalti echoes back the purchase_order_id we sent at
// initiation ("order_<id>"); require an exact match before trusting the lookup.
$expected_ref    = 'order_' . $order_id;
$lookup_verified = is_array($lookup) && (($lookup['purchase_order_id'] ?? '') === $expected_ref);

// Status changes that do not depend on a verified lookup (e.g. the customer
// pressing "cancel" in the wallet) are only allowed for the order this browser
// actually started paying for. This mirrors the ownership check in
// esewa_failure.php and stops arbitrary orders being marked failed.
$session_order    = (int)($_SESSION['order_id_on_payment'] ?? 0);
$session_customer = (int)($_SESSION['customer_id'] ?? 0);
$is_current_attempt = ($session_order === $order_id)
    || ($session_customer > 0 && (int)$order['customer_id'] === $session_customer);

// ---------- Idempotency guard ----------
if ($order['payment_status'] === 'completed') {
    unset($_SESSION['order_id_on_payment']);
    $_SESSION['cart'] = [];
    $_SESSION['order_success'] = "Payment already confirmed for Order #$order_id. Total: NPR " . number_format($order['total_amount'], 2);
    header("Location: order_success.php");
    exit();
}

// ---------- Handle canceled / expired ----------
if ($status === 'User canceled' || $status === 'user canceled' || $status === 'Expired' || (!empty($cb_status) && strtolower($cb_status) === 'canceled')) {
    // Only touch the order when the cancellation can be tied to this order.
    if ($lookup_verified || $is_current_attempt) {
        $stmt = mysqli_prepare($conn, "UPDATE orders SET payment_status = 'failed' WHERE id = ? AND payment_status = 'pending'");
        mysqli_stmt_bind_param($stmt, "i", $order_id);
        mysqli_stmt_execute($stmt);
    }
    unset($_SESSION['order_id_on_payment']);
    $_SESSION['checkout_errors'] = ["Khalti payment was canceled. Your order was not completed. You can try again or choose a different payment method."];
    header("Location: cart.php");
    exit();
}

// ---------- Handle pending / initiated ----------
if ($status === 'Pending' || $status === 'Initiated') {
    $_SESSION['checkout_errors'] = ["Your Khalti payment is still pending. We will confirm once the payment is completed."];
    header("Location: cart.php");
    exit();
}

// ---------- Success: Lookup API reports Completed ----------
if ($status === 'Completed' || $status === 'completed') {
    // Reject a lookup that is not bound to this order (cross-order replay).
    if (!$lookup_verified) {
        $_SESSION['checkout_errors'] = ["Payment verification failed: the transaction does not belong to this order. Please contact support."];
        header("Location: cart.php");
        exit();
    }

    // Verify the paid amount matches the order total (must equal, paisa)
    if ($paid_paisa !== $expected_paisa) {
        $stmt = mysqli_prepare($conn, "UPDATE orders SET payment_status = 'failed' WHERE id = ? AND payment_status = 'pending'");
        mysqli_stmt_bind_param($stmt, "i", $order_id);
        mysqli_stmt_execute($stmt);
        $_SESSION['checkout_errors'] = ["Payment amount mismatch detected. Please contact support."];
        header("Location: cart.php");
        exit();
    }

    // ---------- Complete order and decrement stock atomically ----------
    mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare($conn,
            "UPDATE orders SET payment_status = 'completed', transaction_id = ?, status = 'pending' WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $txn_id, $order_id);
        mysqli_stmt_execute($stmt);

        // Atomic stock decrement
        $istmt = mysqli_prepare($conn, "SELECT product_id, quantity FROM order_items WHERE order_id = ?");
        mysqli_stmt_bind_param($istmt, "i", $order_id);
        mysqli_stmt_execute($istmt);
        $items = mysqli_stmt_get_result($istmt);
        while ($it = mysqli_fetch_assoc($items)) {
            $sstmt = mysqli_prepare($conn,
                "UPDATE products SET stock = GREATEST(stock - ?, 0) WHERE id = ? AND stock >= ?");
            mysqli_stmt_bind_param($sstmt, "iii", $it['quantity'], $it['product_id'], $it['quantity']);
            mysqli_stmt_execute($sstmt);
        }
        mysqli_commit($conn);
    } catch (Exception $e) {
        mysqli_rollback($conn);
    }

    unset($_SESSION['order_id_on_payment']);

    // ---------- Redirect to order success ----------
    $_SESSION['cart'] = [];
    $_SESSION['order_success'] = "Payment successful via Khalti! Order #$order_id confirmed. Total: NPR " . number_format($order['total_amount'], 2);
    header("Location: order_success.php");
    exit();
} else {
    // ---------- Verification failed ----------
    // Lookup failed / no pidx / unknown status - do NOT mark paid. Also do not
    // mark the order failed here: an unverified callback must not be able to
    // change an order's state.
    $_SESSION['checkout_errors'] = ["Khalti payment verification failed. Your order was not completed. Please try again or choose a different payment method."];
    header("Location: cart.php");
    exit();
}
