<?php
/**
 * --------------------------------------------------------------------------
 * Shop - MegaFoot Storefront
 * --------------------------------------------------------------------------
 * Displays the full product catalogue with search, category, and brand
 * filters. Supports dynamic query building for customer-driven browsing.
 * --------------------------------------------------------------------------
 */

// ---------- Session bootstrap ----------
require_once __DIR__ . '/../backend/security.php';
mf_session_start();

// ---------- Shared includes ----------
require_once __DIR__ . '/../backend/db.php';
require_once __DIR__ . '/../backend/auth_helper.php';

// ---------- Filter parameters ----------
$search         = trim($_GET['search'] ?? '');
$category_filter = trim($_GET['category'] ?? '');
$brand_filter   = trim($_GET['brand'] ?? '');

// ---------- Build WHERE clause ----------
$where  = [];
$params = [];
$types  = '';

if (!empty($search)) {
    $where[] = "(p.product_name LIKE ? OR p.description LIKE ?)";
    $like = "%$search%";
    $params[] = $like;
    $params[] = $like;
    $types .= 'ss';
}
if (!empty($category_filter)) {
    $where[] = "c.name LIKE ?";
    $params[] = "%$category_filter%";
    $types .= 's';
}
if (!empty($brand_filter)) {
    $where[] = "b.name LIKE ?";
    $params[] = "%$brand_filter%";
    $types .= 's';
}

// ---------- Build & execute product query ----------
$sql = "SELECT p.*, c.name AS category_name, b.name AS brand_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN brands b ON p.brand_id = b.id";

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY p.created_at DESC";

if (!empty($params)) {
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $products = mysqli_stmt_get_result($stmt);
} else {
    $products = mysqli_query($conn, $sql);
}

$result_count = mysqli_num_rows($products);

// ---------- Fetch categories & brands for filters ----------
$categories  = mysqli_query($conn, "SELECT * FROM categories ORDER BY name ASC");
$brands_list = mysqli_query($conn, "SELECT * FROM brands ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<!-- ======== <head> ======== -->
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="shortcut icon" type="image/x-icon" href="favicon.ico">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shop Shoes - MegaFoot</title>
    <meta name="description" content="Browse and filter our full collection of running, casual, sports, formal shoes and boots by category, brand, price and color.">
    <meta name="keywords" content="shoes, sneakers, running shoes, casual shoes, sports shoes, footwear">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="<?= base_url('shop.php') ?>">
    <meta property="og:type" content="website">
    <meta property="og:title" content="Shop Shoes - MegaFoot">
    <meta property="og:url" content="<?= base_url('shop.php') ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/frontend.css" rel="stylesheet">
</head>
<body>

<!-- ======== Navbar ======== -->
<?php frontend_navbar('shop'); ?>

<!-- ======== Page head ======== -->
<header class="page-head">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Shop</li>
            </ol>
        </nav>
        <span class="eyebrow">The full collection</span>
        <h1>Shop all shoes</h1>
        <p>Running, casual, sports, formal and more — filter by category or brand to find your fit.</p>
    </div>
</header>

<!-- ======== Catalogue ======== -->
<div class="container pb-5">
    <!-- Filters -->
    <form method="GET" action="shop.php" class="panel panel-pad mb-4">
        <div class="row g-3 align-items-end">
            <div class="col-lg-4">
                <label class="form-label" for="shop-search">Search</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" id="shop-search" name="search" class="form-control"
                           placeholder="Search shoes..." value="<?= htmlspecialchars($search) ?>">
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <label class="form-label" for="shop-category">Category</label>
                <select id="shop-category" name="category" class="form-select">
                    <option value="">All categories</option>
                    <?php while ($cat = mysqli_fetch_assoc($categories)): ?>
                        <option value="<?= htmlspecialchars($cat['name']) ?>" <?= $category_filter === $cat['name'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-sm-6 col-lg-3">
                <label class="form-label" for="shop-brand">Brand</label>
                <select id="shop-brand" name="brand" class="form-select">
                    <option value="">All brands</option>
                    <?php
                    mysqli_data_seek($brands_list, 0);
                    while ($br = mysqli_fetch_assoc($brands_list)): ?>
                        <option value="<?= htmlspecialchars($br['name']) ?>" <?= $brand_filter === $br['name'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($br['name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-lg-2 d-flex gap-2">
                <button type="submit" class="btn btn-dark flex-grow-1">Filter</button>
                <a href="shop.php" class="btn btn-outline-secondary" title="Clear filters"><i class="bi bi-x-lg"></i></a>
            </div>
        </div>
    </form>

    <!-- Result summary -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <p class="mb-0 text-muted">
            <strong class="text-dark"><?= $result_count ?></strong> product<?= $result_count === 1 ? '' : 's' ?> found
            <?php if ($search !== ''): ?> for <strong class="text-dark">"<?= htmlspecialchars($search) ?>"</strong><?php endif; ?>
        </p>
        <?php if ($search !== '' || $category_filter !== '' || $brand_filter !== ''): ?>
            <div class="d-flex flex-wrap gap-2">
                <?php if ($category_filter !== ''): ?>
                    <span class="badge badge-brand"><?= htmlspecialchars($category_filter) ?></span>
                <?php endif; ?>
                <?php if ($brand_filter !== ''): ?>
                    <span class="badge badge-brand"><?= htmlspecialchars($brand_filter) ?></span>
                <?php endif; ?>
                <a href="shop.php" class="small fw-semibold">Clear all</a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Products grid -->
    <div class="row g-4">
        <?php while ($p = mysqli_fetch_assoc($products)): ?>
        <?php
            $has_discount = !empty($p['discount_price']) && (float) $p['discount_price'] < (float) $p['price'];
            $pct = $has_discount && (float) $p['price'] > 0
                ? round((((float) $p['price'] - (float) $p['discount_price']) / (float) $p['price']) * 100)
                : 0;
        ?>
        <div class="col-sm-6 col-lg-4 col-xl-3">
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
                    <small class="text-muted"><?= htmlspecialchars($p['category_name'] ?? 'Uncategorized') ?></small>
                    <?php if (!empty($p['color'])): ?>
                        <small class="text-muted mt-1"><i class="bi bi-palette me-1"></i><?= htmlspecialchars($p['color']) ?></small>
                    <?php endif; ?>
                    <div class="mt-auto pt-3">
                        <div class="d-flex align-items-end gap-2 mb-2">
                            <?php if ($has_discount): ?>
                                <span class="price">NPR <?= number_format($p['discount_price'], 2) ?></span>
                                <span class="old-price">NPR <?= number_format($p['price'], 2) ?></span>
                            <?php else: ?>
                                <span class="price">NPR <?= number_format($p['price'], 2) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <?php if ($p['stock'] > 0): ?>
                                <span class="badge bg-success stock-badge">In stock (<?= (int) $p['stock'] ?>)</span>
                            <?php else: ?>
                                <span class="badge bg-danger stock-badge">Out of stock</span>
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

        <?php if ($result_count === 0): ?>
            <div class="col-12">
                <div class="panel empty-state">
                    <i class="bi bi-search"></i>
                    <h4>No products found</h4>
                    <p>Try a different search term, category or brand.</p>
                    <a href="shop.php" class="btn btn-accent">Browse all products</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- ======== Footer ======== -->
<?php frontend_footer(); ?>

<!-- ======== Scripts ======== -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
