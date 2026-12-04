<?php
/**
 * --------------------------------------------------------------------------
 * Customer Login - MegaFoot Storefront
 * --------------------------------------------------------------------------
 * Renders the customer login form, redirects already-logged-in customers to
 * their account, and surfaces any login errors or success messages.
 * --------------------------------------------------------------------------
 */

// ---------- Session bootstrap --------------------------------
require_once __DIR__ . '/../backend/security.php';
mf_session_start();
require_once __DIR__ . '/../backend/db.php';
require_once __DIR__ . '/../backend/auth_helper.php';

// ---------- Redirect logged-in customers --------------------
if (is_customer_logged_in()) {
    header("Location: my_account.php");
    exit();
}

// ---------- Read and clear flash messages -------------------
$errors = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);
if (!empty($errors) && !is_array($errors)) {
    $errors = [$errors];
} elseif (!is_array($errors)) {
    $errors = [];
}

$success = $_SESSION['login_success'] ?? '';
unset($_SESSION['login_success']);
?>
<!DOCTYPE html>
<html lang="en">
<!-- ======== HEAD ======== -->
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="shortcut icon" type="image/x-icon" href="favicon.ico">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Login - MegaFoot</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/frontend.css" rel="stylesheet">
</head>
<body>

<!-- ======== Navbar ======== -->
<?php frontend_navbar(); ?>

<!-- ======== Login ======== -->
<main class="auth-section">
    <div class="container">
        <div class="auth-shell">
            <aside class="auth-aside">
                <span class="eyebrow eyebrow--light">Welcome back</span>
                <h2>Your next pair is closer than you think.</h2>
                <p>Sign in to check out faster, track orders and keep your wishlist in one place.</p>
                <ul class="auth-perks">
                    <li><i class="bi bi-check-circle"></i>Faster checkout with saved details</li>
                    <li><i class="bi bi-check-circle"></i>Order history and invoices</li>
                    <li><i class="bi bi-check-circle"></i>Wishlist across devices</li>
                </ul>
            </aside>

            <div class="auth-card card">
                <div class="card-header">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Customer login
                </div>
                <div class="card-body">
                    <?php if ($success): ?>
                        <div class="alert alert-success py-2 small"><?= htmlspecialchars($success) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger py-2 small">
                            <?php foreach ($errors as $e): ?>
                                <div><?= htmlspecialchars($e) ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="process_customer_login.php">
                        <?= mf_csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label" for="login-email">Email address <span class="text-danger">*</span></label>
                            <input type="email" id="login-email" name="email" class="form-control" required autofocus
                                   placeholder="you@example.com">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="password">Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" name="password" id="password" class="form-control" required
                                       placeholder="Your password">
                                <button type="button" class="btn btn-outline-secondary" onclick="togglePassword()" aria-label="Show password">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="d-flex justify-content-end mb-4">
                            <a href="forgot_password.php" class="small fw-semibold"><i class="bi bi-key me-1"></i>Forgot password?</a>
                        </div>
                        <button type="submit" class="btn btn-accent w-100">
                            <i class="bi bi-box-arrow-in-right me-1"></i>Sign in
                        </button>
                    </form>

                    <p class="text-center mt-4 mb-0 small">
                        New to MegaFoot? <a href="register.php" class="fw-semibold">Create an account</a>
                    </p>
                    <p class="text-center mt-2 mb-0 small">
                        <a href="track_order.php" class="text-muted"><i class="bi bi-box me-1"></i>Track an order without signing in</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- ======== Footer ======== -->
<?php frontend_footer(); ?>

<!-- ======== Scripts ======== -->
<script>
function togglePassword() {
    const field = document.getElementById("password");
    field.type = field.type === "password" ? "text" : "password";
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
