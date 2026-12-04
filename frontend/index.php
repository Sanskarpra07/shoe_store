<?php
/**
 * --------------------------------------------------------------------------
 * MEGA FOOT HOMEPAGE
 * --------------------------------------------------------------------------
 * The storefront landing page. Shows the hero, trust bar, hot-deal / new
 * arrival product cards, category and brand grids, then the shared footer.
 * --------------------------------------------------------------------------
 */

// --- Session bootstrap + shared requires ------------------------------------
require_once __DIR__ . '/../backend/security.php';
mf_session_start();
require_once __DIR__ . '/../backend/db.php';
require_once __DIR__ . '/../backend/auth_helper.php';

// --- Fetch featured (discounted) products ------------------------------------
$featured = mysqli_query($conn,
    "SELECT p.*, c.name AS category_name, b.name AS brand_name
     FROM products p
     LEFT JOIN categories c ON p.category_id = c.id
     LEFT JOIN brands b ON p.brand_id = b.id
     WHERE p.discount_price IS NOT NULL
     ORDER BY p.created_at DESC
     LIMIT 4"
);

// --- Fetch the newest arrivals -----------------------------------------------
$new_arrivals = mysqli_query($conn,
    "SELECT p.*, c.name AS category_name, b.name AS brand_name
     FROM products p
     LEFT JOIN categories c ON p.category_id = c.id
     LEFT JOIN brands b ON p.brand_id = b.id
     ORDER BY p.created_at DESC
     LIMIT 8"
);

// --- Fetch categories & brands for the grids -----------------------------------
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY name ASC");
$brands = mysqli_query($conn, "SELECT * FROM brands ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- ======== DOCUMENT META + SEO ======== -->
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="shortcut icon" type="image/x-icon" href="favicon.ico">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MegaFoot - Premium Shoe Store | Buy Shoes Online in Nepal</title>
    <meta name="description" content="Shop the latest running, casual, sports and formal shoes online. Top brands like Nike, Adidas, Puma and Reebok at MegaFoot.">
    <meta name="keywords" content="shoes, sneakers, buy shoes online, Nike, Adidas, Puma, Reebok, footwear Nepal">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="<?= base_url('') ?>">
    <meta property="og:type" content="website">
    <meta property="og:title" content="MegaFoot - Premium Shoe Store">
    <meta property="og:description" content="Discover the latest trends in footwear from top brands worldwide.">
    <meta property="og:url" content="<?= base_url('') ?>">

    <!-- ======== STYLESHEETS ======== -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link href="assets/css/frontend.css" rel="stylesheet">
</head>
<body>

<!-- ======== NAVBAR ======== -->
<?php frontend_navbar('home'); ?>

<!-- ======== HERO ======== -->
<section class="hero-section">
    <div class="container">
        <div class="hero-grid">
            <div class="hero-copy">
                <span class="hero-badge">
                    <i class="bi bi-star-fill"></i>Rated 4.9/5 by 12,000+ customers
                </span>
                <h1>Find your <span class="accent">perfect pair.</span></h1>
                <p class="hero-lede">
                    Premium sneakers, running shoes and everyday essentials from Nike,
                    Adidas, Puma and more — curated for comfort and built to last.
                </p>
                <div class="hero-actions">
                    <a href="shop.php" class="btn btn-accent btn-lg">
                        Shop the collection <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                    <a href="#new-arrivals" class="btn-hero-ghost">
                        New arrivals <i class="bi bi-arrow-down"></i>
                    </a>
                </div>
                <div class="hero-proof">
                    <div class="hero-avatars" aria-hidden="true">
                        <span>NK</span><span>AD</span><span>PM</span>
                    </div>
                    <div class="hero-proof__text">
                        <strong>Free delivery across Nepal</strong>
                        <span class="stars">★★★★★</span> 4.9 average rating
                    </div>
                </div>
            </div>

            <div class="hero-visual">
                <div class="hero-photo">
                    <img src="assets/img/nike_air_max_270.jpg" alt="Nike Air Max 270 sneaker" loading="eager">
                </div>
                <div class="hero-float hero-float--ship">
                    <div class="hero-float__icon"><i class="bi bi-truck"></i></div>
                    <div>
                        <strong>Free shipping</strong>
                        <small>On every order, across Nepal</small>
                    </div>
                </div>
                <div class="hero-float hero-float--price">
                    <div class="hero-float__icon"><i class="bi bi-tag"></i></div>
                    <div>
                        <strong>Up to 40% off</strong>
                        <small>Season highlights</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ======== TRUST BAR ======== -->
<section class="trust-bar">
    <div class="container">
        <div class="trust-grid">
            <div class="trust-item">
                <span class="trust-icon"><i class="bi bi-truck"></i></span>
                <div><strong>Free shipping</strong><span>On every order, across Nepal</span></div>
            </div>
            <div class="trust-item">
                <span class="trust-icon"><i class="bi bi-arrow-repeat"></i></span>
                <div><strong>Easy returns</strong><span>30-day return guarantee</span></div>
            </div>
            <div class="trust-item">
                <span class="trust-icon"><i class="bi bi-shield-check"></i></span>
                <div><strong>Secure payments</strong><span>eSewa, Khalti &amp; cash on delivery</span></div>
            </div>
            <div class="trust-item">
                <span class="trust-icon"><i class="bi bi-headset"></i></span>
                <div><strong>Real support</strong><span>We're here to help, every day</span></div>
            </div>
        </div>
    </div>
</section>

<!-- ======== HOT DEALS ======== -->
<?php if (mysqli_num_rows($featured) > 0): ?>
<section class="section-pad">
    <div class="container">
        <div class="section-head">
            <div class="section-head__copy">
                <span class="eyebrow">Limited-time offers</span>
                <h2 class="section-title">Hot deals</h2>
                <p>Fresh markdowns on the pairs everyone is talking about.</p>
            </div>
            <a href="shop.php" class="section-link">View all deals <i class="bi bi-arrow-right"></i></a>
        </div>

        <div class="row g-4">
            <?php while ($p = mysqli_fetch_assoc($featured)): ?>
            <?php
                $discounted = $p['discount_price'] !== null && (float) $p['discount_price'] < (float) $p['price'];
                $pct = $discounted && (float) $p['price'] > 0
                    ? round((((float) $p['price'] - (float) $p['discount_price']) / (float) $p['price']) * 100)
                    : 0;
            ?>
            <div class="col-sm-6 col-lg-3">
                <div class="card product-card">
                    <?php if (!empty($p['image'])): ?>
                        <img src="<?= htmlspecialchars($p['image']) ?>" class="card-img-top" alt="<?= htmlspecialchars($p['product_name']) ?>" loading="lazy">
                    <?php else: ?>
                        <div class="card-img-top img-placeholder"><i class="bi bi-basket" style="font-size:3rem;"></i></div>
                    <?php endif; ?>
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="badge badge-brand"><?= htmlspecialchars($p['brand_name'] ?? 'N/A') ?></span>
                            <?php if ($pct > 0): ?><span class="badge bg-danger">-<?= $pct ?>%</span><?php endif; ?>
                        </div>
                        <h6 class="card-title"><?= htmlspecialchars($p['product_name']) ?></h6>
                        <small class="text-muted"><?= htmlspecialchars($p['category_name'] ?? '') ?></small>
                        <div class="mt-auto pt-3">
                            <div class="d-flex align-items-end gap-2 mb-2">
                                <span class="price">NPR <?= number_format($p['discount_price'], 2) ?></span>
                                <span class="old-price">NPR <?= number_format($p['price'], 2) ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <?php if ($p['stock'] > 0): ?>
                                    <span class="badge bg-success stock-badge">In stock (<?= (int) $p['stock'] ?>)</span>
                                <?php else: ?>
                                    <span class="badge bg-danger stock-badge">Out of stock</span>
                                <?php endif; ?>
                                <?php if (!empty($p['color'])): ?>
                                    <small class="text-muted"><i class="bi bi-palette me-1"></i><?= htmlspecialchars($p['color']) ?></small>
                                <?php endif; ?>
                            </div>
                            <a href="product.php?id=<?= (int) $p['id'] ?>" class="btn btn-accent btn-sm w-100 add-to-cart">
                                View details <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ======== CATEGORIES ======== -->
<section class="section-pad section-tint">
    <div class="container">
        <div class="section-head">
            <div class="section-head__copy">
                <span class="eyebrow">Browse the range</span>
                <h2 class="section-title">Shop by category</h2>
                <p>Whatever the occasion, there is a pair made for it.</p>
            </div>
            <a href="shop.php" class="section-link">All categories <i class="bi bi-arrow-right"></i></a>
        </div>

        <div class="row g-3 g-lg-4">
            <?php while ($cat = mysqli_fetch_assoc($categories)): ?>
            <?php
                $cat_icons = ['fa-solid fa-basket-shopping', 'fa-solid fa-bag-shopping', 'fa-solid fa-trophy', 'fa-solid fa-briefcase', 'fa-solid fa-boot'];
                $icon = !empty($cat['icon']) ? $cat['icon'] : $cat_icons[$cat['id'] % 5];
            ?>
            <div class="col-6 col-md-4 col-lg-2">
                <a href="shop.php?category=<?= urlencode($cat['name']) ?>" class="text-decoration-none d-block h-100">
                    <div class="category-card">
                        <i class="<?= htmlspecialchars($icon) ?>"></i>
                        <h6><?= htmlspecialchars($cat['name']) ?></h6>
                        <small class="d-block"><?= htmlspecialchars(substr($cat['description'] ?? '', 0, 36)) ?></small>
                    </div>
                </a>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</section>

<!-- ======== NEW ARRIVALS ======== -->
<section class="section-pad" id="new-arrivals">
    <div class="container">
        <div class="section-head">
            <div class="section-head__copy">
                <span class="eyebrow">Just landed</span>
                <h2 class="section-title">New arrivals</h2>
                <p>The latest drops, straight from the brands you love.</p>
            </div>
            <a href="shop.php" class="section-link">View all <i class="bi bi-arrow-right"></i></a>
        </div>

        <div class="row g-4">
            <?php while ($p = mysqli_fetch_assoc($new_arrivals)): ?>
            <div class="col-sm-6 col-lg-3">
                <div class="card product-card">
                    <?php if (!empty($p['image'])): ?>
                        <img src="<?= htmlspecialchars($p['image']) ?>" class="card-img-top" alt="<?= htmlspecialchars($p['product_name']) ?>" loading="lazy">
                    <?php else: ?>
                        <div class="card-img-top img-placeholder"><i class="bi bi-basket" style="font-size:3rem;"></i></div>
                    <?php endif; ?>
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="badge badge-brand"><?= htmlspecialchars($p['brand_name'] ?? 'N/A') ?></span>
                            <?php if (!empty($p['discount_price'])): ?>
                                <?php
                                    $pct = (float) $p['price'] > 0
                                        ? round((((float) $p['price'] - (float) $p['discount_price']) / (float) $p['price']) * 100)
                                        : 0;
                                ?>
                                <?php if ($pct > 0): ?><span class="badge bg-danger">-<?= $pct ?>%</span><?php endif; ?>
                            <?php endif; ?>
                        </div>
                        <h6 class="card-title"><?= htmlspecialchars($p['product_name']) ?></h6>
                        <small class="text-muted"><?= htmlspecialchars($p['category_name'] ?? '') ?></small>
                        <div class="mt-auto pt-3">
                            <div class="d-flex align-items-end gap-2 mb-2">
                                <?php if ($p['discount_price']): ?>
                                    <span class="price">NPR <?= number_format($p['discount_price'], 2) ?></span>
                                    <span class="old-price">NPR <?= number_format($p['price'], 2) ?></span>
                                <?php else: ?>
                                    <span class="price">NPR <?= number_format($p['price'], 2) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <?php if ($p['stock'] > 0): ?>
                                    <span class="badge bg-success stock-badge">In stock</span>
                                <?php else: ?>
                                    <span class="badge bg-danger stock-badge">Out of stock</span>
                                <?php endif; ?>
                                <?php if (!empty($p['color'])): ?>
                                    <small class="text-muted"><i class="bi bi-palette me-1"></i><?= htmlspecialchars($p['color']) ?></small>
                                <?php endif; ?>
                            </div>
                            <a href="product.php?id=<?= (int) $p['id'] ?>" class="btn btn-accent btn-sm w-100 add-to-cart">
                                View details <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</section>

<!-- ======== BRANDS ======== -->
<section class="section-pad section-tint">
    <div class="container">
        <div class="section-head">
            <div class="section-head__copy">
                <span class="eyebrow">Trusted names</span>
                <h2 class="section-title">Our brands</h2>
                <p>Authentic footwear from the brands that shape the industry.</p>
            </div>
            <a href="shop.php" class="section-link">Shop all brands <i class="bi bi-arrow-right"></i></a>
        </div>

        <div class="row g-3 g-lg-4">
            <?php
            $brand_icons = ['fa-solid fa-certificate', 'fa-solid fa-award', 'fa-solid fa-bolt', 'fa-solid fa-hexagon', 'fa-solid fa-shield-halved'];
            $brand_i = 0;
            while ($br = mysqli_fetch_assoc($brands)):
                $bicon = !empty($br['icon']) ? $br['icon'] : $brand_icons[$brand_i % 5]; ?>
            <div class="col-6 col-md-4 col-lg-2">
                <a href="shop.php?brand=<?= urlencode($br['name']) ?>" class="text-decoration-none d-block h-100">
                    <div class="category-card category-card--brand">
                        <i class="<?= htmlspecialchars($bicon) ?>"></i>
                        <h6><?= htmlspecialchars($br['name']) ?></h6>
                        <small class="d-block"><?= htmlspecialchars(substr($br['description'] ?? '', 0, 36)) ?></small>
                    </div>
                </a>
            </div>
            <?php $brand_i++; endwhile; ?>
        </div>
    </div>
</section>

<!-- ======== CTA BAND ======== -->
<section class="section-pad-sm">
    <div class="container">
        <div class="cta-band">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <span class="eyebrow eyebrow--light">Ready when you are</span>
                    <h2>Your next favourite pair is waiting.</h2>
                    <p>Explore the full collection with free delivery, easy returns and secure checkout.</p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="shop.php" class="btn btn-accent btn-lg">
                        Start shopping <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ======== FOOTER ======== -->
<?php frontend_footer(); ?>

<!-- ======== SCRIPTS ======== -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
