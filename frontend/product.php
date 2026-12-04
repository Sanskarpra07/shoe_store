<?php
/**
 * --------------------------------------------------------------------------
 * Product Detail - MegaFoot Storefront
 * --------------------------------------------------------------------------
 * Shows a single product's full details, image, specs, add-to-cart form,
 * up-sells, related products, and a customer reviews section with submission.
 * --------------------------------------------------------------------------
 */

// ---------- Session bootstrap ----------
require_once __DIR__ . '/../backend/security.php';
mf_session_start();

// ---------- Shared includes ----------
require_once __DIR__ . '/../backend/db.php';
require_once __DIR__ . '/../backend/auth_helper.php';

// ---------- Validate product ID ----------
$id = (int)($_GET['id'] ?? 0);
if ($id === 0) {
    header("Location: shop.php");
    exit();
}

// ---------- Fetch product with category & brand ----------
$stmt = mysqli_prepare($conn,
    "SELECT p.*, c.name AS category_name, b.name AS brand_name
     FROM products p
     LEFT JOIN categories c ON p.category_id = c.id
     LEFT JOIN brands b ON p.brand_id = b.id
     WHERE p.id = ?"
);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$product = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($product);

if (!$row) {
    header("Location: shop.php");
    exit();
}

$cat_id = $row['category_id'] !== null ? (int) $row['category_id'] : null;

// ---------- Related products in same category ----------
if ($cat_id !== null) {
    $related = mysqli_query($conn,
        "SELECT p.*, b.name AS brand_name
         FROM products p
         LEFT JOIN brands b ON p.brand_id = b.id
         WHERE p.category_id = $cat_id AND p.id != $id
         LIMIT 4"
    );
} else {
    $related = mysqli_query($conn,
        "SELECT p.*, b.name AS brand_name
         FROM products p
         LEFT JOIN brands b ON p.brand_id = b.id
         WHERE p.id != $id
         ORDER BY p.created_at DESC
         LIMIT 4"
    );
}

// ---------- Up-selling: higher-value alternatives ----------
$current_price = $row['discount_price'] ?: $row['price'];
$upsell = false;
if ($cat_id !== null) {
    $upsell_stmt = mysqli_prepare($conn,
        "SELECT p.*, b.name AS brand_name
         FROM products p
         LEFT JOIN brands b ON p.brand_id = b.id
         WHERE p.category_id = ? AND p.id != ?
           AND IFNULL(p.discount_price, p.price) > ?
         ORDER BY IFNULL(p.discount_price, p.price) DESC
         LIMIT 4"
    );
    mysqli_stmt_bind_param($upsell_stmt, "iid", $cat_id, $id, $current_price);
    mysqli_stmt_execute($upsell_stmt);
    $upsell = mysqli_stmt_get_result($upsell_stmt);
}

// ---------- Review metadata & approved reviews ----------
$review_meta = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) AS c, IFNULL(AVG(rating),0) AS avg, SUM(CASE WHEN rating=5 THEN 1 ELSE 0 END) AS r5,
            SUM(CASE WHEN rating=4 THEN 1 ELSE 0 END) AS r4, SUM(CASE WHEN rating=3 THEN 1 ELSE 0 END) AS r3,
            SUM(CASE WHEN rating=2 THEN 1 ELSE 0 END) AS r2, SUM(CASE WHEN rating=1 THEN 1 ELSE 0 END) AS r1
     FROM reviews WHERE product_id = $id AND status = 'approved'"));
$review_count = (int)$review_meta['c'];
$review_avg = round((float)$review_meta['avg'], 1);
$rating_bars = [$review_meta['r1'], $review_meta['r2'], $review_meta['r3'], $review_meta['r4'], $review_meta['r5']];

$approved_reviews = mysqli_query($conn,
    "SELECT r.*, c.full_name FROM reviews r
     LEFT JOIN customers c ON r.customer_id = c.id
     WHERE r.product_id = $id AND r.status = 'approved'
     ORDER BY r.created_at DESC LIMIT 20");

// ---------- Handle review submission ----------
$review_msg = '';
$review_err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!mf_csrf_valid()) {
        $review_err = "Your session expired. Please refresh the page and try again.";
    } elseif (!is_customer_logged_in()) {
        $review_err = "Please <a href='login.php'>login</a> to submit a review.";
    } else {
        $rating = (int)($_POST['rating'] ?? 0);
        $comment = trim($_POST['comment'] ?? '');
        $cid = (int)$_SESSION['customer_id'];
        if ($rating < 1 || $rating > 5) {
            $review_err = "Please select a star rating.";
        } elseif (strlen($comment) < 5) {
            $review_err = "Review must be at least 5 characters.";
        } else {
            $stmt = mysqli_prepare($conn,
                "INSERT INTO reviews (product_id, customer_id, rating, comment, status) VALUES (?, ?, ?, ?, 'pending')");
            mysqli_stmt_bind_param($stmt, "iiis", $id, $cid, $rating, $comment);
            mysqli_stmt_execute($stmt);
            $review_msg = "Thank you! Your review has been submitted and is awaiting moderation.";
        }
    }
}

// ---------- Check if customer already reviewed ----------
$already_reviewed = false;
if (is_customer_logged_in()) {
    $cid = (int)$_SESSION['customer_id'];
    $chk = mysqli_query($conn, "SELECT id FROM reviews WHERE product_id = $id AND customer_id = $cid");
    $already_reviewed = mysqli_num_rows($chk) > 0;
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
    <title><?= htmlspecialchars($row['product_name']) ?> - MegaFoot</title>
    <meta name="description" content="Buy <?= htmlspecialchars($row['product_name']) ?> online. <?= htmlspecialchars(mb_substr(strip_tags($row['description'] ?? ''), 0, 150)) ?><?= $row['brand_name'] ? ' ' . htmlspecialchars($row['brand_name']) . '.' : '' ?>">
    <meta name="keywords" content="<?= htmlspecialchars($row['product_name']) ?>, shoes, sneakers, <?= htmlspecialchars($row['brand_name'] ?? '') ?>, footwear">
    <meta name="robots" content="index, follow">
    <meta property="og:type" content="product">
    <meta property="og:title" content="<?= htmlspecialchars($row['product_name']) ?> - MegaFoot">
    <meta property="og:description" content="<?= htmlspecialchars(mb_substr(strip_tags($row['description'] ?? ''), 0, 150)) ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/frontend.css" rel="stylesheet">
</head>
<body>

<!-- ======== Navbar ======== -->
<?php frontend_navbar('shop'); ?>

<!-- ======== Product Detail ======== -->
<div class="container py-4 py-lg-5">

    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="shop.php">Shop</a></li>
            <?php if (!empty($row['category_name'])): ?>
                <li class="breadcrumb-item"><a href="shop.php?category=<?= urlencode($row['category_name']) ?>"><?= htmlspecialchars($row['category_name']) ?></a></li>
            <?php endif; ?>
            <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($row['product_name']) ?></li>
        </ol>
    </nav>

    <div class="row g-4 g-lg-5 product-detail">
        <!-- Product image -->
        <div class="col-lg-6">
            <div class="product-image-container">
                <?php if (!empty($row['image'])): ?>
                    <img src="<?= htmlspecialchars($row['image']) ?>" class="img-fluid" alt="<?= htmlspecialchars($row['product_name']) ?>">
                <?php else: ?>
                    <div class="placeholder"><i class="bi bi-basket text-muted" style="font-size: 8rem;"></i></div>
                <?php endif; ?>
            </div>
            <?php if (!empty($row['color'])): ?>
                <div class="d-flex align-items-center gap-2 mt-3">
                    <small class="text-muted"><i class="bi bi-palette me-1"></i>Colour</small>
                    <span class="badge badge-brand"><?= htmlspecialchars($row['color']) ?></span>
                </div>
            <?php endif; ?>
        </div>

        <!-- Product info -->
        <div class="col-lg-6">
            <span class="detail-brand"><?= htmlspecialchars($row['brand_name'] ?? 'MegaFoot') ?></span>
            <h1><?= htmlspecialchars($row['product_name']) ?></h1>
            <p class="product-cat"><?= htmlspecialchars($row['category_name'] ?? 'Uncategorized') ?></p>

            <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
                <?php if ($row['discount_price']): ?>
                    <span class="detail-price">NPR <?= number_format($row['discount_price'], 2) ?></span>
                    <span class="old-price">NPR <?= number_format($row['price'], 2) ?></span>
                    <?php
                    $savings = $row['price'] - $row['discount_price'];
                    $percent = $row['price'] > 0 ? round(($savings / $row['price']) * 100) : 0;
                    ?>
                    <?php if ($percent > 0): ?>
                        <span class="badge bg-danger">Save <?= $percent ?>%</span>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="detail-price">NPR <?= number_format($row['price'], 2) ?></span>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <?php if ($row['stock'] > 0): ?>
                    <span class="badge bg-success fs-6">In stock — <?= (int) $row['stock'] ?> available</span>
                <?php else: ?>
                    <span class="badge bg-danger fs-6">Out of stock</span>
                <?php endif; ?>
            </div>

            <?php if ($row['description']): ?>
                <p class="mt-3"><?= nl2br(htmlspecialchars($row['description'])) ?></p>
            <?php endif; ?>

            <!-- Add to cart / wishlist -->
            <?php
                $in_stock = $row['stock'] > 0;
                $in_wishlist = false;
                if (is_customer_logged_in()) {
                    $wid = (int)$_SESSION['customer_id'];
                    $wchk = mysqli_query($conn, "SELECT id FROM wishlists WHERE customer_id = $wid AND product_id = {$row['id']}");
                    $in_wishlist = mysqli_num_rows($wchk) > 0;
                }
            ?>
            <?php if ($in_stock || is_customer_logged_in()): ?>
            <div class="buy-box">
                <form method="POST" action="add_to_cart.php" class="d-flex flex-wrap gap-3 align-items-center">
                    <?= mf_csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= (int) $row['id'] ?>">
                    <?php if ($in_stock): ?>
                        <div class="input-group" style="width: 140px;">
                            <span class="input-group-text">Qty</span>
                            <input type="number" name="quantity" class="form-control" value="1" min="1" max="<?= (int) $row['stock'] ?>">
                        </div>
                        <button type="submit" class="btn btn-accent btn-lg px-4 flex-grow-1">
                            <i class="bi bi-bag-plus me-1"></i>Add to cart
                        </button>
                    <?php endif; ?>
                    <?php if (is_customer_logged_in()): ?>
                        <button type="submit" formaction="add_to_wishlist.php"
                                class="btn <?= $in_wishlist ? 'btn-danger' : 'btn-outline-danger' ?> btn-lg"
                                title="<?= $in_wishlist ? 'Remove from wishlist' : 'Add to wishlist' ?>">
                            <i class="bi bi-heart<?= $in_wishlist ? '-fill' : '' ?>"></i>
                        </button>
                    <?php endif; ?>
                </form>
                <?php if (!$in_stock): ?>
                    <p class="text-muted small mb-0 mt-2">This product is currently out of stock. Add it to your wishlist to check back later.</p>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Product specs -->
            <div class="table-responsive mt-4">
                <table class="table detail-table">
                    <?php if ($row['size']): ?>
                        <tr><td>Size</td><td><?= htmlspecialchars($row['size']) ?></td></tr>
                    <?php endif; ?>
                    <?php if ($row['color']): ?>
                        <tr><td>Colour</td><td><?= htmlspecialchars($row['color']) ?></td></tr>
                    <?php endif; ?>
                    <tr><td>Brand</td><td><?= htmlspecialchars($row['brand_name'] ?? 'N/A') ?></td></tr>
                    <tr><td>Category</td><td><?= htmlspecialchars($row['category_name'] ?? 'N/A') ?></td></tr>
                </table>
            </div>

            <ul class="product-perks">
                <li><i class="bi bi-truck"></i>Free delivery on every order across Nepal</li>
                <li><i class="bi bi-arrow-repeat"></i>30-day easy returns and exchanges</li>
                <li><i class="bi bi-shield-check"></i>Secure checkout with eSewa, Khalti or COD</li>
            </ul>
        </div>
    </div>

    <!-- ======== Up-selling: premium options ======== -->
    <?php if ($upsell && mysqli_num_rows($upsell) > 0): ?>
    <section class="mt-5 pt-5 border-top">
        <div class="section-head">
            <div class="section-head__copy">
                <span class="eyebrow">Step it up</span>
                <h3 class="section-title">Premium options</h3>
                <p>Upgrade for more performance and style.</p>
            </div>
        </div>
        <div class="row g-4">
            <?php while ($u = mysqli_fetch_assoc($upsell)): ?>
            <div class="col-sm-6 col-lg-3">
                <div class="card product-card">
                    <?php if (!empty($u['image'])): ?>
                        <img src="<?= htmlspecialchars($u['image']) ?>" class="card-img-top" alt="<?= htmlspecialchars($u['product_name']) ?>" loading="lazy">
                    <?php else: ?>
                        <div class="card-img-top img-placeholder"><i class="bi bi-basket" style="font-size:3rem;"></i></div>
                    <?php endif; ?>
                    <div class="card-body">
                        <span class="badge badge-brand mb-2"><?= htmlspecialchars($u['brand_name'] ?? '') ?></span>
                        <h6 class="card-title"><?= htmlspecialchars($u['product_name']) ?></h6>
                        <div class="mt-auto pt-3">
                            <span class="price d-block mb-3">NPR <?= number_format($u['discount_price'] ?: $u['price'], 2) ?></span>
                            <a href="product.php?id=<?= (int) $u['id'] ?>" class="btn btn-outline-dark btn-sm w-100 add-to-cart">View upgrade</a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- ======== Related products ======== -->
    <?php if ($related && mysqli_num_rows($related) > 0): ?>
    <section class="mt-5 pt-5 border-top">
        <div class="section-head">
            <div class="section-head__copy">
                <span class="eyebrow">You may also like</span>
                <h3 class="section-title">Related products</h3>
            </div>
            <a href="shop.php" class="section-link">Shop all <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="row g-4">
            <?php while ($r = mysqli_fetch_assoc($related)): ?>
            <div class="col-sm-6 col-lg-3">
                <div class="card product-card">
                    <?php if (!empty($r['image'])): ?>
                        <img src="<?= htmlspecialchars($r['image']) ?>" class="card-img-top" alt="<?= htmlspecialchars($r['product_name']) ?>" loading="lazy">
                    <?php else: ?>
                        <div class="card-img-top img-placeholder"><i class="bi bi-basket" style="font-size:3rem;"></i></div>
                    <?php endif; ?>
                    <div class="card-body">
                        <span class="badge badge-brand mb-2"><?= htmlspecialchars($r['brand_name'] ?? '') ?></span>
                        <h6 class="card-title"><?= htmlspecialchars($r['product_name']) ?></h6>
                        <div class="mt-auto pt-3">
                            <span class="price d-block mb-3">NPR <?= number_format($r['discount_price'] ?: $r['price'], 2) ?></span>
                            <a href="product.php?id=<?= (int) $r['id'] ?>" class="btn btn-accent btn-sm w-100 add-to-cart">View details</a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- ======== Reviews ======== -->
    <section class="mt-5 pt-5 border-top" id="reviews">
        <div class="section-head">
            <div class="section-head__copy">
                <span class="eyebrow">Customer feedback</span>
                <h3 class="section-title">Reviews</h3>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="panel panel-pad h-100 text-center">
                    <h6 class="fw-bold mb-3">Overall rating</h6>
                    <div class="display-4 fw-bold"><?= $review_count > 0 ? number_format($review_avg, 1) : '—' ?></div>
                    <div class="fs-5 text-warning my-1">
                        <?= str_repeat('★', (int)round($review_avg)) ?><span class="text-muted"><?= str_repeat('☆', 5 - (int)round($review_avg)) ?></span>
                    </div>
                    <p class="text-muted mb-3"><?= $review_count ?> review<?= $review_count === 1 ? '' : 's' ?></p>
                    <?php for ($s = 5; $s >= 1; $s--): ?>
                        <div class="d-flex align-items-center gap-2 small mb-1">
                            <span class="text-warning" style="min-width:28px;"><?= $s ?>★</span>
                            <div class="progress flex-grow-1" style="height:7px;">
                                <div class="progress-bar bg-warning" style="width: <?= $review_count > 0 ? (int)($rating_bars[$s - 1] / $review_count * 100) : 0 ?>%"></div>
                            </div>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="panel mb-3">
                    <div class="card-header bg-white fw-semibold py-3 px-4">
                        <i class="bi bi-pencil-square me-2 text-primary"></i>Write a review
                    </div>
                    <div class="panel-pad pt-3">
                        <?php if ($review_msg): ?>
                            <div class="alert alert-success py-2"><?= $review_msg ?></div>
                        <?php endif; ?>
                        <?php if ($review_err): ?>
                            <div class="alert alert-danger py-2"><?= $review_err ?></div>
                        <?php endif; ?>

                        <?php if (!is_customer_logged_in()): ?>
                            <p class="text-muted mb-0"><a href="login.php">Login</a> to share your review and rating.</p>
                        <?php elseif ($already_reviewed): ?>
                            <p class="text-success mb-0"><i class="bi bi-check-circle me-1"></i>You have already reviewed this product.</p>
                        <?php else: ?>
                            <form method="POST">
                                <?= mf_csrf_field() ?>
                                <div class="mb-3">
                                    <label class="fw-semibold d-block mb-2">Your rating</label>
                                    <div class="star-input d-inline-flex gap-1">
                                        <?php for ($s = 1; $s <= 5; $s++): ?>
                                            <input type="radio" name="rating" value="<?= $s ?>" id="star<?= $s ?>" class="d-none">
                                            <label for="star<?= $s ?>" class="star-label fs-3" style="cursor:pointer;" onclick="fillStars(<?= $s ?>)">
                                                <i class="bi bi-star-fill"></i>
                                            </label>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="fw-semibold d-block mb-2">Your review</label>
                                    <textarea name="comment" class="form-control" rows="3" minlength="5" required placeholder="How is the quality, fit, comfort...?"></textarea>
                                </div>
                                <button name="submit_review" class="btn btn-accent">
                                    <i class="bi bi-send me-1"></i>Submit review
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Recent reviews -->
                <?php if ($review_count > 0): ?>
                <div class="panel">
                    <div class="card-header bg-white fw-semibold py-3 px-4">
                        <i class="bi bi-chat-quote me-2 text-success"></i>Recent reviews
                    </div>
                    <div class="panel-pad pt-3">
                        <?php while ($rv = mysqli_fetch_assoc($approved_reviews)): ?>
                            <div class="review-card">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <strong><?= htmlspecialchars($rv['full_name'] ?? 'Customer') ?></strong>
                                    <small class="text-muted"><?= date('d M Y', strtotime($rv['created_at'])) ?></small>
                                </div>
                                <div class="text-warning small mb-2">
                                    <?= str_repeat('★', (int)$rv['rating']) ?><span class="text-muted"><?= str_repeat('☆', 5 - (int)$rv['rating']) ?></span>
                                </div>
                                <p class="mb-0"><?= nl2br(htmlspecialchars($rv['comment'])) ?></p>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>

<!-- ======== Footer ======== -->
<?php frontend_footer(); ?>

<!-- ======== Scripts ======== -->
<script>
function fillStars(rating) {
    const labels = document.querySelectorAll('.star-input .star-label');
    labels.forEach(function (label) {
        const input = label.previousElementSibling;
        const value = parseInt(input.value, 10);
        label.style.color = value <= rating ? '#ffc247' : '#d8d5cd';
        if (input.value == rating) input.checked = true;
    });
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
