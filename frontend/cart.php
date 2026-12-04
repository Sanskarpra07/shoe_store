<?php
/**
 * --------------------------------------------------------------------------
 * SHOPPING CART
 * --------------------------------------------------------------------------
 * Renders the session-based cart: list products, allow quantity updates,
 * item removal, cart clear, and show an order summary before checkout.
 * --------------------------------------------------------------------------
 */

// --- Session bootstrap + shared requires ------------------------------------
require_once __DIR__ . '/../backend/security.php';
mf_session_start();
require_once __DIR__ . '/../backend/db.php';
require_once __DIR__ . '/../backend/auth_helper.php';

// --- CSRF guard for every cart mutation ---------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !mf_csrf_valid()) {
    mf_csrf_fail('cart.php', 'cart_error');
}

// --- Handle item removal (POST) -------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_item'])) {
    $remove_id = (int) $_POST['remove_item'];
    unset($_SESSION['cart'][$remove_id]);
    header("Location: cart.php");
    exit();
}

// --- Handle clearing the whole cart (POST) --------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_cart'])) {
    $_SESSION['cart'] = [];
    header("Location: cart.php");
    exit();
}

// --- Handle quantity updates -----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {
    foreach ($_POST['quantity'] as $pid => $qty) {
        $qty = max(1, (int)$qty);
        $_SESSION['cart'][(int)$pid] = $qty;
    }
    header("Location: cart.php");
    exit();
}

// --- Load the products in the cart + compute totals ------------------------------
$cart = $_SESSION['cart'] ?? [];
$cart_items = [];
$total = 0;

if (!empty($cart)) {
    // Fetch every product that is currently in the cart session.
    $ids = array_keys($cart);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $types = str_repeat('i', count($ids));
    $stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE id IN ($placeholders)");
    mysqli_stmt_bind_param($stmt, $types, ...$ids);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    // Enrich each product row with quantity and line total.
    while ($row = mysqli_fetch_assoc($result)) {
        $qty = $cart[$row['id']] ?? 1;
        $price = $row['discount_price'] ?: $row['price'];
        $row['qty'] = $qty;
        $row['line_total'] = $price * $qty;
        $total += $row['line_total'];
        $cart_items[] = $row;
    }
}

$cart_count = array_sum($cart);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- ======== DOCUMENT META + STYLES ======== -->
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="shortcut icon" type="image/x-icon" href="favicon.ico">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - MegaFoot</title>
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
                <li class="breadcrumb-item active" aria-current="page">Cart</li>
            </ol>
        </nav>
        <span class="eyebrow">Your selection</span>
        <h1>Shopping cart</h1>
        <p><?= $cart_count > 0 ? $cart_count . ' item' . ($cart_count === 1 ? '' : 's') . ' ready for checkout.' : 'Your cart is waiting for something good.' ?></p>
    </div>
</header>

<!-- ======== Cart content ======== -->
<div class="container pb-5">
    <!-- Cart error flash -->
    <?php if (!empty($_SESSION['cart_error'])): ?>
        <div class="alert alert-danger mb-4">
            <?= htmlspecialchars($_SESSION['cart_error']) ?>
        </div>
        <?php unset($_SESSION['cart_error']); ?>
    <?php endif; ?>

    <?php if (empty($cart_items)): ?>
        <div class="panel empty-state">
            <i class="bi bi-bag"></i>
            <h4>Your cart is empty</h4>
            <p>Browse the collection and add a pair you love.</p>
            <a href="shop.php" class="btn btn-accent">Start shopping <i class="bi bi-arrow-right ms-1"></i></a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="panel cart-panel">
                    <form method="POST" action="cart.php">
                        <?= mf_csrf_field() ?>
                        <input type="hidden" name="update_cart" value="1">
                        <div class="table-responsive">
                            <table class="table align-middle cart-table">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Price</th>
                                        <th style="width:140px;">Quantity</th>
                                        <th>Total</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($cart_items as $item): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="cart-item-thumb me-3">
                                                    <?php if (!empty($item['image'])): ?>
                                                        <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['product_name']) ?>">
                                                    <?php else: ?>
                                                        <div class="placeholder"><i class="bi bi-basket fs-4"></i></div>
                                                    <?php endif; ?>
                                                </div>
                                                <div>
                                                    <h6 class="mb-0"><?= htmlspecialchars($item['product_name']) ?></h6>
                                                    <small class="text-muted">
                                                        <?php if ($item['color']): ?><i class="bi bi-palette me-1"></i><?= htmlspecialchars($item['color']) ?><?php endif; ?>
                                                        <?php if ($item['size']): ?> · Size <?= htmlspecialchars($item['size']) ?><?php endif; ?>
                                                    </small>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-nowrap">NPR <?= number_format($item['discount_price'] ?: $item['price'], 2) ?></td>
                                        <td>
                                            <input type="number" name="quantity[<?= (int) $item['id'] ?>]" class="form-control form-control-sm"
                                                   value="<?= (int) $item['qty'] ?>" min="1" max="<?= (int) $item['stock'] ?>">
                                        </td>
                                        <td class="fw-bold text-nowrap">NPR <?= number_format($item['line_total'], 2) ?></td>
                                        <td class="text-end">
                                            <button type="submit" name="remove_item" value="<?= (int) $item['id'] ?>"
                                                    class="btn btn-sm btn-outline-danger" data-confirm="Remove this item?"
                                                    formnovalidate title="Remove item">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                            <a href="shop.php" class="btn btn-outline-dark">
                                <i class="bi bi-arrow-left me-1"></i>Continue shopping
                            </a>
                            <div class="d-flex gap-2">
                                <button type="submit" name="clear_cart" value="1" class="btn btn-outline-danger" data-confirm="Clear the whole cart?" formnovalidate>Clear cart</button>
                                <button type="submit" class="btn btn-dark">Update cart</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Order summary -->
            <div class="col-lg-4">
                <div class="summary-card">
                    <div class="card-header"><i class="bi bi-receipt me-2"></i>Order summary</div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal (<?= $cart_count ?> item<?= $cart_count === 1 ? '' : 's' ?>)</span>
                            <span>NPR <?= number_format($total, 2) ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Shipping</span>
                            <span class="text-success fw-semibold">Free</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between fw-bold fs-5">
                            <span>Total</span>
                            <span>NPR <?= number_format($total, 2) ?></span>
                        </div>
                        <a href="checkout.php" class="btn btn-accent w-100 mt-3 btn-lg">
                            Proceed to checkout <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                        <p class="text-muted small text-center mt-3 mb-0">
                            <i class="bi bi-shield-check me-1"></i>Secure checkout · Free returns
                        </p>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- ======== Footer ======== -->
<?php frontend_footer(); ?>

<!-- ======== Scripts ======== -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
