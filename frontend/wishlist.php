<?php
/**
 * --------------------------------------------------------------------------
 * My Wishlist - MegaFoot Storefront
 * --------------------------------------------------------------------------
 * Lists the customer's saved items and handles removing an item or moving it
 * on to the shopping cart.
 * --------------------------------------------------------------------------
 */

// ---------- Session bootstrap --------------------------------
require_once __DIR__ . '/../backend/security.php';
mf_session_start();
require_once __DIR__ . '/../backend/db.php';
require_once __DIR__ . '/../backend/auth_helper.php';

// ---------- Require customer login ---------------------------
if (!is_customer_logged_in()) {
    $_SESSION['redirect_after_login'] = 'wishlist.php';
    header("Location: login.php");
    exit();
}

$customer_id = (int) $_SESSION['customer_id'];

// ---------- CSRF guard for wishlist mutations -----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !mf_csrf_valid()) {
    mf_csrf_fail('wishlist.php', '');
}

// ---------- Handle remove-from-wishlist action ---------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_wishlist'])) {
    $pid = (int)($_POST['product_id'] ?? 0);
    if ($pid > 0) {
        $stmt = mysqli_prepare($conn, "DELETE FROM wishlists WHERE customer_id = ? AND product_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $customer_id, $pid);
        mysqli_stmt_execute($stmt);
        $_SESSION['wishlist_action'] = 'removed';
    }
    header("Location: wishlist.php");
    exit();
}

// ---------- Handle move-to-cart action -----------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['move_to_cart'])) {
    $pid = (int)($_POST['product_id'] ?? 0);
    if ($pid > 0) {
        // Check stock before moving to cart
        $stock_check = mysqli_prepare($conn, "SELECT stock FROM products WHERE id = ?");
        mysqli_stmt_bind_param($stock_check, "i", $pid);
        mysqli_stmt_execute($stock_check);
        $stock_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stock_check));
        if (!$stock_row || $stock_row['stock'] <= 0) {
            $_SESSION['wishlist_action'] = 'out_of_stock';
            header("Location: wishlist.php");
            exit();
        }
        $existing = $_SESSION['cart'][$pid] ?? 0;
        if ($existing + 1 > $stock_row['stock']) {
            $_SESSION['wishlist_action'] = 'stock_limit';
            header("Location: wishlist.php");
            exit();
        }
        $_SESSION['cart'][$pid] = $existing + 1;
        $stmt = mysqli_prepare($conn, "DELETE FROM wishlists WHERE customer_id = ? AND product_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $customer_id, $pid);
        mysqli_stmt_execute($stmt);
        $_SESSION['wishlist_action'] = 'moved';
    }
    header("Location: cart.php");
    exit();
}

// ---------- Read and clear wishlist flash message -----------
$wishlist_action = $_SESSION['wishlist_action'] ?? '';
unset($_SESSION['wishlist_action']);

// ---------- Fetch wishlist items ----------------------------
$stmt = mysqli_prepare($conn,
    "SELECT w.id AS wishlist_id, w.created_at, p.*,
            b.name AS brand_name, c.name AS category_name
     FROM wishlists w
     JOIN products p ON w.product_id = p.id
     LEFT JOIN brands b ON p.brand_id = b.id
     LEFT JOIN categories c ON p.category_id = c.id
     WHERE w.customer_id = ?
     ORDER BY w.created_at DESC");
mysqli_stmt_bind_param($stmt, "i", $customer_id);
mysqli_stmt_execute($stmt);
$wishlist = mysqli_stmt_get_result($stmt);
$wishlist_count = mysqli_num_rows($wishlist);
?>
<!DOCTYPE html>
<html lang="en">
<!-- ======== HEAD ======== -->
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="shortcut icon" type="image/x-icon" href="favicon.ico">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wishlist - MegaFoot</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/frontend.css" rel="stylesheet">
</head>
<body>

<!-- ======== NAVBAR ======== -->
<?php frontend_navbar(); ?>

<!-- ======== PAGE HEAD ======== -->
<header class="page-head pb-0">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item"><a href="my_account.php">My account</a></li>
                <li class="breadcrumb-item active" aria-current="page">My wishlist</li>
            </ol>
        </nav>
        <span class="eyebrow">Saved for later</span>
        <h1>My wishlist</h1>
        <p>Keep your favourite pairs in one place and move them to your cart when you're ready.</p>
    </div>
</header>

<!-- ======== PAGE CONTENT ======== -->
<div class="container pb-5">
    <!-- ======== WISHLIST ALERTS ======== -->
    <?php if ($wishlist_action === 'added'): ?>
        <div class="alert alert-success"><i class="bi bi-check-circle me-1"></i>Item added to your wishlist.</div>
    <?php elseif ($wishlist_action === 'removed'): ?>
        <div class="alert alert-info"><i class="bi bi-info-circle me-1"></i>Item removed from your wishlist.</div>
    <?php elseif ($wishlist_action === 'moved'): ?>
        <div class="alert alert-success"><i class="bi bi-bag-check me-1"></i>Item moved to your cart.</div>
    <?php elseif ($wishlist_action === 'out_of_stock'): ?>
        <div class="alert alert-danger"><i class="bi bi-x-circle me-1"></i>Cannot add to cart: product is out of stock.</div>
    <?php elseif ($wishlist_action === 'stock_limit'): ?>
        <div class="alert alert-warning"><i class="bi bi-exclamation-circle me-1"></i>Cannot add to cart: insufficient stock.</div>
    <?php endif; ?>

    <?php if ($wishlist_count > 0): ?>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <p class="mb-0 text-muted"><strong class="text-dark"><?= (int) $wishlist_count ?></strong> saved item<?= $wishlist_count === 1 ? '' : 's' ?></p>
            <a href="shop.php" class="section-link">Continue shopping <i class="bi bi-arrow-right"></i></a>
        </div>

        <div class="row g-4">
            <?php while ($item = mysqli_fetch_assoc($wishlist)): ?>
                <?php
                $has_discount = !empty($item['discount_price']) && (float) $item['discount_price'] < (float) $item['price'];
                $display_price = $has_discount ? $item['discount_price'] : $item['price'];
                ?>
                <div class="col-sm-6 col-lg-4 col-xl-3">
                    <div class="card product-card wishlist-card h-100">
                        <a href="product.php?id=<?= (int) $item['id'] ?>">
                            <?php if (!empty($item['image'])): ?>
                                <img src="<?= htmlspecialchars($item['image']) ?>" class="card-img-top" alt="<?= htmlspecialchars($item['product_name']) ?>" loading="lazy">
                            <?php else: ?>
                                <div class="card-img-top img-placeholder"><i class="bi bi-basket" style="font-size:3rem;"></i></div>
                            <?php endif; ?>
                        </a>
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="badge badge-brand"><?= htmlspecialchars($item['brand_name'] ?? 'MegaFoot') ?></span>
                                <?php if ($has_discount): ?>
                                    <span class="badge bg-danger">-<?= (int) round((((float) $item['price'] - (float) $item['discount_price']) / (float) $item['price']) * 100) ?>%</span>
                                <?php endif; ?>
                            </div>
                            <h6 class="card-title">
                                <a href="product.php?id=<?= (int) $item['id'] ?>" class="text-decoration-none text-reset"><?= htmlspecialchars($item['product_name']) ?></a>
                            </h6>
                            <?php if (!empty($item['category_name'])): ?>
                                <small class="text-muted"><?= htmlspecialchars($item['category_name']) ?></small>
                            <?php endif; ?>

                            <div class="d-flex align-items-end gap-2 mt-2 mb-2">
                                <span class="price">NPR <?= number_format($display_price, 2) ?></span>
                                <?php if ($has_discount): ?>
                                    <span class="old-price">NPR <?= number_format($item['price'], 2) ?></span>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <?php if ($item['stock'] > 0): ?>
                                    <span class="badge bg-success stock-badge">In stock (<?= (int) $item['stock'] ?>)</span>
                                <?php else: ?>
                                    <span class="badge bg-danger stock-badge">Out of stock</span>
                                <?php endif; ?>
                            </div>

                            <div class="wishlist-actions mt-auto">
                                <form method="POST" action="wishlist.php">
                                    <?= mf_csrf_field() ?>
                                    <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                                    <button type="submit" name="move_to_cart" class="btn btn-accent btn-sm" <?= $item['stock'] > 0 ? '' : 'disabled' ?>>
                                        <i class="bi bi-cart-plus me-1"></i>Move to cart
                                    </button>
                                </form>
                                <div class="wishlist-actions__row">
                                    <a href="product.php?id=<?= (int) $item['id'] ?>" class="btn btn-outline-dark btn-sm flex-grow-1">
                                        <i class="bi bi-eye me-1"></i>View
                                    </a>
                                    <form method="POST" action="wishlist.php">
                                        <?= mf_csrf_field() ?>
                                        <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                                        <button type="submit" name="remove_wishlist" class="btn btn-outline-danger btn-sm" title="Remove from wishlist" aria-label="Remove from wishlist" data-confirm="Remove from wishlist?">
                                            <i class="bi bi-heartbreak"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="panel empty-state">
            <i class="bi bi-heart"></i>
            <h4>Your wishlist is empty</h4>
            <p>Save the pairs you love and they will show up here.</p>
            <a href="shop.php" class="btn btn-accent">Browse the collection <i class="bi bi-arrow-right ms-1"></i></a>
        </div>
    <?php endif; ?>
</div>

<!-- ======== FOOTER ======== -->
<?php frontend_footer(); ?>

<!-- ======== SCRIPTS ======== -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>