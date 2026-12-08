<?php
/**
 * --------------------------------------------------------------------------
 * My Account - MegaFoot Storefront
 * --------------------------------------------------------------------------
 * Displays the logged-in customer's profile, account stats, edit forms and
 * recent orders, and handles profile and password updates in the same page.
 * --------------------------------------------------------------------------
 */

// ---------- Session bootstrap --------------------------------
require_once __DIR__ . '/../backend/security.php';
mf_session_start();
require_once __DIR__ . '/../backend/db.php';
require_once __DIR__ . '/../backend/auth_helper.php';

// ---------- Require customer login ---------------------------
if (!is_customer_logged_in()) {
    $_SESSION['redirect_after_login'] = 'my_account.php';
    header("Location: login.php");
    exit();
}

// ---------- Fetch customer record ----------------------------
$customer_id = (int) $_SESSION['customer_id'];
$stmt = mysqli_prepare($conn, "SELECT * FROM customers WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $customer_id);
mysqli_stmt_execute($stmt);
$customer = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// ---------- Guard: invalid customer record -------------------
if (!$customer) {
    session_destroy();
    header("Location: login.php");
    exit();
}

$errors = [];
$success = "";
if (!empty($_SESSION['account_error'])) {
    $errors[] = $_SESSION['account_error'];
    unset($_SESSION['account_error']);
}

// ---------- CSRF guard for account mutations -----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !mf_csrf_valid()) {
    mf_csrf_fail('my_account.php', 'account_error');
}

// ---------- Handle profile update ----------------------------
// Update profile
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'profile') {
    $full_name = trim($_POST['full_name'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $address   = trim($_POST['address'] ?? '');

    if (empty($full_name)) $errors[] = "Full name is required.";

    if (empty($errors)) {
        $stmt = mysqli_prepare($conn, "UPDATE customers SET full_name = ?, phone = ?, address = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "sssi", $full_name, $phone, $address, $customer_id);
        mysqli_stmt_execute($stmt);
        $_SESSION['customer_name'] = $full_name;
        $success = "Profile updated successfully!";
        $customer['full_name'] = $full_name;
        $customer['phone']     = $phone;
        $customer['address']   = $address;
    }
}

// ---------- Handle password change ---------------------------
// Change password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'password') {
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!password_verify($current, $customer['password_eg'])) {
        $errors[] = "Current password is incorrect.";
    } elseif (strlen($new) < 6) {
        $errors[] = "New password must be at least 6 characters.";
    } elseif ($new !== $confirm) {
        $errors[] = "New passwords do not match.";
    } elseif ($new === $current) {
        $errors[] = "New password cannot be the same as the current password.";
    }

    if (empty($errors)) {
        $hashed = password_hash($new, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($conn, "UPDATE customers SET password_eg = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $hashed, $customer_id);
        mysqli_stmt_execute($stmt);
        $success = "Password changed successfully!";
    }
}

// ---------- Fetch dashboard stats ----------------------------
// Recent orders for dashboard
$recent_orders = mysqli_query($conn,
    "SELECT o.*, (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
     FROM orders o WHERE o.customer_id = $customer_id ORDER BY o.created_at DESC LIMIT 5"
);

$total_spent = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COALESCE(SUM(total_amount),0) AS total FROM orders WHERE customer_id = $customer_id AND status != 'cancelled'"
))['total'];

$order_count = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) AS c FROM orders WHERE customer_id = $customer_id"
))['c'];
?>
<!DOCTYPE html>
<html lang="en">
<!-- ======== HEAD ======== -->
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="shortcut icon" type="image/x-icon" href="favicon.ico">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Account - MegaFoot</title>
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
                <li class="breadcrumb-item active" aria-current="page">My account</li>
            </ol>
        </nav>
        <span class="eyebrow">Your space</span>
        <h1>My account</h1>
        <p>Manage your details, password and recent orders in one place.</p>
    </div>
</header>

<!-- ======== PAGE CONTENT ======== -->
<div class="container pb-5">
    <?php if (isset($_GET['verified'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-1"></i>Your email has been verified successfully! Welcome to MegaFoot.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= htmlspecialchars($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $e): ?>
                    <li><?= htmlspecialchars($e) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="account-shell">
        <!-- ======== ACCOUNT SIDEBAR ======== -->
        <aside class="account-sidebar">
            <div class="account-avatar" aria-hidden="true">
                <?= htmlspecialchars(strtoupper(mb_substr(trim($customer['full_name']), 0, 1) ?: 'M')) ?>
            </div>
            <h2><?= htmlspecialchars($customer['full_name']) ?></h2>
            <p class="account-email"><?= htmlspecialchars($customer['email']) ?></p>
            <?php if ($customer['is_verified']): ?>
                <span class="badge bg-success"><i class="bi bi-patch-check me-1"></i>Verified</span>
            <?php else: ?>
                <span class="badge bg-warning text-dark"><i class="bi bi-exclamation-circle me-1"></i>Not verified</span>
            <?php endif; ?>

            <nav class="account-nav" aria-label="Account navigation">
                <a href="my_account.php" class="active" aria-current="page"><i class="bi bi-person"></i>Profile</a>
                <a href="my_orders.php"><i class="bi bi-box-seam"></i>My orders</a>
                <a href="wishlist.php"><i class="bi bi-heart"></i>My wishlist</a>
                <a href="track_order.php"><i class="bi bi-geo-alt"></i>Track order</a>
                <a href="logout.php" class="account-nav__logout"><i class="bi bi-box-arrow-left"></i>Log out</a>
            </nav>
        </aside>

        <div class="account-main">
            <!-- ======== ACCOUNT STATS ======== -->
            <div class="account-stats">
                <div class="account-stat">
                    <div>
                        <div class="account-stat__value"><?= (int) $order_count ?></div>
                        <div class="account-stat__label">Total orders</div>
                    </div>
                    <span class="account-stat__icon"><i class="bi bi-bag"></i></span>
                </div>
                <div class="account-stat">
                    <div>
                        <div class="account-stat__value">NPR <?= number_format($total_spent, 2) ?></div>
                        <div class="account-stat__label">Total spent</div>
                    </div>
                    <span class="account-stat__icon account-stat__icon--success"><i class="bi bi-cash-stack"></i></span>
                </div>
                <div class="account-stat">
                    <div>
                        <div class="account-stat__value">
                            <?php
                            $reviews = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM reviews WHERE customer_id = $customer_id"));
                            echo (int) $reviews['c'];
                            ?>
                        </div>
                        <div class="account-stat__label">Reviews written</div>
                    </div>
                    <span class="account-stat__icon account-stat__icon--warning"><i class="bi bi-star"></i></span>
                </div>
            </div>

            <!-- ======== EDIT PROFILE ======== -->
            <section class="panel">
                <div class="panel-header">
                    <h2><i class="bi bi-person-lines-fill me-2"></i>Edit profile</h2>
                </div>
                <div class="panel-body">
                    <form method="POST" action="my_account.php">
                        <?= mf_csrf_field() ?>
                        <input type="hidden" name="action" value="profile">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label" for="acct-name">Full name <span class="text-danger">*</span></label>
                                <input type="text" id="acct-name" name="full_name" class="form-control" required value="<?= htmlspecialchars($customer['full_name']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="acct-email">Email</label>
                                <input type="email" id="acct-email" class="form-control" value="<?= htmlspecialchars($customer['email']) ?>" disabled>
                                <small class="text-muted">Email cannot be changed</small>
                            </div>
                        </div>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label" for="acct-phone">Phone</label>
                                <input type="text" id="acct-phone" name="phone" class="form-control" value="<?= htmlspecialchars($customer['phone'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="acct-address">Address</label>
                                <input type="text" id="acct-address" name="address" class="form-control" value="<?= htmlspecialchars($customer['address'] ?? '') ?>">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-accent"><i class="bi bi-check me-1"></i>Save changes</button>
                    </form>
                </div>
            </section>

            <!-- ======== CHANGE PASSWORD ======== -->
            <section class="panel">
                <div class="panel-header">
                    <h2><i class="bi bi-key me-2"></i>Change password</h2>
                </div>
                <div class="panel-body">
                    <form method="POST" action="my_account.php">
                        <?= mf_csrf_field() ?>
                        <input type="hidden" name="action" value="password">
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <label class="form-label" for="acct-current">Current password <span class="text-danger">*</span></label>
                                <input type="password" id="acct-current" name="current_password" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="acct-new">New password <span class="text-danger">*</span></label>
                                <input type="password" id="acct-new" name="new_password" class="form-control" required minlength="6">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="acct-confirm">Confirm new password <span class="text-danger">*</span></label>
                                <input type="password" id="acct-confirm" name="confirm_password" class="form-control" required minlength="6">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-dark"><i class="bi bi-shield-lock me-1"></i>Change password</button>
                    </form>
                </div>
            </section>

            <!-- ======== RECENT ORDERS ======== -->
            <section class="panel">
                <div class="panel-header">
                    <h2><i class="bi bi-clock-history me-2"></i>Recent orders</h2>
                    <a href="my_orders.php" class="section-link">View all <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="panel-body panel-body--flush">
                    <div class="table-responsive">
                        <table class="table orders-table align-middle">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Date</th>
                                    <th>Total</th>
                                    <th>Payment</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php while ($o = mysqli_fetch_assoc($recent_orders)): ?>
                                <tr>
                                    <td class="fw-semibold" data-label="Order">
                                        <a href="my_orders.php?view=<?= (int) $o['id'] ?>" class="text-decoration-none">#<?= (int) $o['id'] ?></a>
                                    </td>
                                    <td class="small" data-label="Date"><?= date('d M Y, h:i A', strtotime($o['created_at'])) ?></td>
                                    <td class="fw-bold" data-label="Total">NPR <?= number_format($o['total_amount'], 2) ?></td>
                                    <td data-label="Payment"><span class="badge badge-brand"><?= htmlspecialchars(strtoupper($o['payment_method'])) ?></span></td>
                                    <td data-label="Status"><span class="badge order-status-<?= htmlspecialchars($o['status']) ?>"><?= htmlspecialchars(ucfirst($o['status'])) ?></span></td>
                                </tr>
                            <?php endwhile; ?>
                            <?php if (mysqli_num_rows($recent_orders) === 0): ?>
                                <tr><td colspan="5" class="text-center text-muted py-4">No orders yet. <a href="shop.php">Start shopping</a>.</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>

<!-- ======== FOOTER ======== -->
<?php frontend_footer(); ?>

<!-- ======== SCRIPTS ======== -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>