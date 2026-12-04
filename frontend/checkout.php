<?php
/**
 * --------------------------------------------------------------------------
 * Checkout - MegaFoot Storefront
 * --------------------------------------------------------------------------
 * Collects shipping details, delivery slot, and payment method, then shows
 * an order summary sidebar before the customer places the final order.
 * --------------------------------------------------------------------------
 */

// ---------- Session bootstrap ----------
require_once __DIR__ . '/../backend/security.php';
mf_session_start();

// ---------- Shared includes ----------
require_once __DIR__ . '/../backend/db.php';
require_once __DIR__ . '/../backend/auth_helper.php';

// ---------- Guard: redirect if cart is empty ----------
$cart = $_SESSION['cart'] ?? [];
if (empty($cart)) {
    header("Location: cart.php");
    exit();
}

// ---------- Guard: must be logged in ----------
if (!is_customer_logged_in()) {
    $_SESSION['redirect_after_login'] = 'checkout.php';
    header("Location: login.php");
    exit();
}

// ---------- Build cart items & compute total ----------
$cart_items = [];
$total      = 0;
$ids        = array_keys($cart);
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$types = str_repeat('i', count($ids));
$stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE id IN ($placeholders)");
mysqli_stmt_bind_param($stmt, $types, ...$ids);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
while ($row = mysqli_fetch_assoc($result)) {
    $qty          = $cart[$row['id']] ?? 1;
    $price        = $row['discount_price'] ?: $row['price'];
    $row['qty']   = $qty;
    $row['line_total'] = $price * $qty;
    $total += $row['line_total'];
    $cart_items[] = $row;
}

// ---------- Restore flash data from previous submission ----------
$errors = $_SESSION['checkout_errors'] ?? [];
$prev   = $_SESSION['checkout_data'] ?? [];
unset($_SESSION['checkout_errors'], $_SESSION['checkout_data']);

// ---------- Pre-fill form from logged-in customer ----------
if (is_customer_logged_in()) {
    $cid = (int)$_SESSION['customer_id'];
    $stmt = mysqli_prepare($conn, "SELECT * FROM customers WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $cid);
    mysqli_stmt_execute($stmt);
    $cust = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if ($cust) {
        $name    = $prev['name']  ?? $cust['full_name'];
        $email   = $prev['email'] ?? $cust['email'];
        $phone   = $prev['phone'] ?? $cust['phone'];
        $address = $prev['address'] ?? $cust['address'];
    }
} else {
    $name    = $prev['name'] ?? '';
    $email   = $prev['email'] ?? '';
    $phone   = $prev['phone'] ?? '';
    $address = $prev['address'] ?? '';
}
$selected_payment = $prev['payment'] ?? 'cod';
$selected_slot    = $prev['delivery_slot'] ?? '';

// ---------- Fetch active delivery slots ----------
$slots = mysqli_query($conn, "SELECT * FROM delivery_slots WHERE is_active = 1 ORDER BY slot_time ASC");
?>
<!DOCTYPE html>
<html lang="en">
<!-- ======== <head> ======== -->
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="shortcut icon" type="image/x-icon" href="favicon.ico">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - MegaFoot</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/frontend.css" rel="stylesheet">
</head>
<body>

<!-- ======== Navbar ======== -->
<?php frontend_navbar('cart'); ?>

<!-- ======== Page head ======== -->
<header class="page-head">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item"><a href="cart.php">Cart</a></li>
                <li class="breadcrumb-item active" aria-current="page">Checkout</li>
            </ol>
        </nav>
        <span class="eyebrow">Almost there</span>
        <h1>Checkout</h1>
        <p>Add your delivery details and choose how you would like to pay.</p>
    </div>
</header>

<!-- ======== Checkout ======== -->
<div class="container pb-5">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger mb-4">
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $e): ?>
                    <li><?= htmlspecialchars($e) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="panel checkout-panel mb-4">
                <div class="card-header"><i class="bi bi-person me-2"></i>Shipping information</div>
                <div class="card-body">
                    <form method="POST" action="process_order.php" id="checkout_form">
                        <?= mf_csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label" for="co-name">Full name <span class="text-danger">*</span></label>
                            <input type="text" id="co-name" name="name" class="form-control" required
                                   value="<?= htmlspecialchars($name) ?>">
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label" for="co-email">Email <span class="text-danger">*</span></label>
                                <input type="email" id="co-email" name="email" class="form-control" required
                                       value="<?= htmlspecialchars($email) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="co-phone">Phone</label>
                                <input type="text" id="co-phone" name="phone" class="form-control"
                                       value="<?= htmlspecialchars($phone) ?>">
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label" for="co-address">Shipping address <span class="text-danger">*</span></label>
                            <textarea id="co-address" name="address" class="form-control" rows="3" required
                                      placeholder="Street, City, State, ZIP, Country"><?= htmlspecialchars($address) ?></textarea>
                        </div>

                        <!-- Delivery slot -->
                        <h6 class="fw-bold mt-4 mb-3"><i class="bi bi-clock me-2 text-success"></i>Delivery slot</h6>
                        <div class="mb-4">
                            <label class="form-label" for="co-slot">Preferred delivery time</label>
                            <select id="co-slot" name="delivery_slot" class="form-select">
                                <option value="">Select a delivery slot (optional)</option>
                                <?php while ($s = mysqli_fetch_assoc($slots)): ?>
                                    <option value="<?= htmlspecialchars($s['slot_name']) ?>"
                                        <?= $selected_slot === $s['slot_name'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($s['slot_name'] . ' (' . $s['slot_time'] . ')') ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                            <small class="text-muted">Choose when you would like your order delivered.</small>
                        </div>

                        <!-- Payment method -->
                        <h6 class="fw-bold mt-4 mb-3"><i class="bi bi-credit-card me-2 text-primary"></i>Payment method</h6>

                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <label class="payment-option <?= $selected_payment === 'cod' ? 'selected' : '' ?>">
                                    <input type="radio" name="payment_method" value="cod" class="form-check-input"
                                           <?= $selected_payment === 'cod' ? 'checked' : '' ?>>
                                    <div class="d-flex align-items-center gap-2 mt-2">
                                        <i class="bi bi-cash-coin text-success"></i>
                                        <div>
                                            <strong>Cash on Delivery</strong>
                                            <small>Pay when delivered</small>
                                        </div>
                                    </div>
                                </label>
                            </div>
                            <div class="col-md-4">
                                <label class="payment-option <?= $selected_payment === 'esewa' ? 'selected' : '' ?>">
                                    <input type="radio" name="payment_method" value="esewa" class="form-check-input"
                                           <?= $selected_payment === 'esewa' ? 'checked' : '' ?>>
                                    <div class="d-flex align-items-center gap-2 mt-2">
                                        <i class="bi bi-credit-card text-danger"></i>
                                        <div>
                                            <strong>eSewa</strong>
                                            <small>Nepal's payment gateway</small>
                                        </div>
                                    </div>
                                </label>
                            </div>
                            <div class="col-md-4">
                                <label class="payment-option <?= $selected_payment === 'khalti' ? 'selected' : '' ?>">
                                    <input type="radio" name="payment_method" value="khalti" class="form-check-input"
                                           <?= $selected_payment === 'khalti' ? 'checked' : '' ?>>
                                    <div class="d-flex align-items-center gap-2 mt-2">
                                        <i class="bi bi-wallet2 text-primary"></i>
                                        <div>
                                            <strong>Khalti</strong>
                                            <small>Digital wallet</small>
                                        </div>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-accent btn-lg w-100">
                            <i class="bi bi-shield-check me-1"></i>
                            Place order — NPR <?= number_format($total, 2) ?>
                        </button>
                        <p class="text-muted text-center small mt-2 mb-0">
                            <i class="bi bi-lock me-1"></i>Secure checkout. Your payment details are protected.
                        </p>
                    </form>
                </div>
            </div>
        </div>

        <!-- Order summary -->
        <div class="col-lg-5">
            <div class="summary-card">
                <div class="card-header"><i class="bi bi-bag me-2"></i>Order summary</div>
                <div class="card-body">
                    <?php foreach ($cart_items as $item): ?>
                        <div class="d-flex justify-content-between align-items-center mb-3 gap-2">
                            <div class="d-flex align-items-center">
                                <div class="cart-item-thumb me-3" style="width:56px;height:56px;">
                                    <?php if (!empty($item['image'])): ?>
                                        <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['product_name']) ?>">
                                    <?php else: ?>
                                        <div class="placeholder"><i class="bi bi-basket"></i></div>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <small class="fw-semibold d-block text-dark"><?= htmlspecialchars($item['product_name']) ?></small>
                                    <small class="text-muted">Qty <?= (int) $item['qty'] ?></small>
                                </div>
                            </div>
                            <span class="fw-bold text-nowrap">NPR <?= number_format($item['line_total'], 2) ?></span>
                        </div>
                    <?php endforeach; ?>
                    <hr>
                    <div class="d-flex justify-content-between mb-1">
                        <span>Subtotal</span>
                        <span>NPR <?= number_format($total, 2) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span>Shipping</span>
                        <span class="text-success fw-semibold">Free</span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between fw-bold fs-5">
                        <span>Total</span>
                        <span>NPR <?= number_format($total, 2) ?></span>
                    </div>
                </div>
            </div>

            <div class="checkout-note mt-3">
                <i class="bi bi-shield-check"></i>
                <span>Your order data is encrypted and safe. eSewa and Khalti payments are processed on their secure gateways.</span>
            </div>
        </div>
    </div>
</div>

<!-- ======== Footer ======== -->
<?php frontend_footer(); ?>

<!-- ======== Scripts ======== -->
<script>
// Highlight the selected payment option
document.querySelectorAll('.payment-option input').forEach(input => {
    input.addEventListener('change', function () {
        document.querySelectorAll('.payment-option').forEach(opt => opt.classList.remove('selected'));
        this.closest('.payment-option').classList.add('selected');
    });
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
