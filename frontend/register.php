<?php
/**
 * --------------------------------------------------------------------------
 * Customer Registration - MegaFoot Storefront
 * --------------------------------------------------------------------------
 * Validates the registration form and creates a customer record with an OTP
 * for email verification, then redirects to the OTP verification page.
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

$errors = [];
if (!empty($_SESSION['register_error'])) {
    $errors[] = $_SESSION['register_error'];
    unset($_SESSION['register_error']);
}

// ---------- Handle registration form submit -----------------

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!mf_csrf_valid()) { mf_csrf_fail('register.php', 'register_error'); }

    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    if (empty($full_name)) $errors[] = "Full name is required.";
    if (empty($email))     $errors[] = "Email is required.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Enter a valid email address.";
    if (strlen($password) < 6) $errors[] = "Password must be at least 6 characters.";
    if ($password !== $confirm) $errors[] = "Passwords do not match.";

    if (empty($errors)) {
        $stmt = mysqli_prepare($conn, "SELECT id FROM customers WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) > 0) {
            $errors[] = "An account with this email already exists.";
        } else {
            $otp        = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $otp_expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
            $hashed     = password_hash($password, PASSWORD_DEFAULT);

            $stmt = mysqli_prepare($conn,
                "INSERT INTO customers (full_name, email, phone, password_eg, otp_code, otp_expires_at, is_verified)
                 VALUES (?, ?, ?, ?, ?, ?, 0)"
            );
            mysqli_stmt_bind_param($stmt, "ssssss", $full_name, $email, $phone, $hashed, $otp, $otp_expiry);

            if (mysqli_stmt_execute($stmt)) {
                @mail($email, "MegaFoot Email Verification",
                    "Your OTP verification code is: $otp\nIt expires in 10 minutes.\n\n- MegaFoot");

                $_SESSION['pending_otp_email'] = $email;
                if (demo_mode_enabled()) {
                    $_SESSION['pending_otp_code'] = $otp; // Demo display only, never in production
                }
                $_SESSION['pending_otp_mode']  = 'register';
                header("Location: verify_otp.php");
                exit();
            } else {
                $errors[] = "Database error: " . mysqli_error($conn);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<!-- ======== HEAD ======== -->
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="shortcut icon" type="image/x-icon" href="favicon.ico">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - MegaFoot</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/frontend.css" rel="stylesheet">
</head>
<body>

<!-- ======== Navbar ======== -->
<?php frontend_navbar(); ?>

<!-- ======== Register ======== -->
<main class="auth-section">
    <div class="container">
        <div class="auth-shell">
            <aside class="auth-aside">
                <span class="eyebrow eyebrow--light">Join MegaFoot</span>
                <h2>Create an account and never miss a drop.</h2>
                <p>Save your details for faster checkout, keep a wishlist and follow every order from dispatch to doorstep.</p>
                <ul class="auth-perks">
                    <li><i class="bi bi-check-circle"></i>Free delivery on every order</li>
                    <li><i class="bi bi-check-circle"></i>30-day easy returns</li>
                    <li><i class="bi bi-check-circle"></i>Secure payments with eSewa &amp; Khalti</li>
                </ul>
            </aside>

            <div class="auth-card card">
                <div class="card-header">
                    <i class="bi bi-person-plus me-2"></i>Create your account
                </div>
                <div class="card-body">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger py-2 small">
                            <?php foreach ($errors as $e): ?>
                                <div><?= htmlspecialchars($e) ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="register.php">
                        <?= mf_csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label" for="reg-name">Full name <span class="text-danger">*</span></label>
                            <input type="text" id="reg-name" name="full_name" class="form-control" required
                                   value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="reg-email">Email <span class="text-danger">*</span></label>
                            <input type="email" id="reg-email" name="email" class="form-control" required
                                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="reg-phone">Phone</label>
                            <input type="text" id="reg-phone" name="phone" class="form-control"
                                   value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                        </div>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label" for="reg-password">Password <span class="text-danger">*</span></label>
                                <input type="password" id="reg-password" name="password" class="form-control" required minlength="6">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="reg-confirm">Confirm password <span class="text-danger">*</span></label>
                                <input type="password" id="reg-confirm" name="confirm_password" class="form-control" required minlength="6">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-accent w-100">
                            <i class="bi bi-envelope-check me-1"></i>Create account &amp; get code
                        </button>
                    </form>

                    <p class="text-center mt-4 mb-0 small">
                        Already have an account? <a href="login.php" class="fw-semibold">Sign in</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- ======== Footer ======== -->
<?php frontend_footer(); ?>

<!-- ======== Scripts ======== -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
