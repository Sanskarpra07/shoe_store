<?php
/**
 * --------------------------------------------------------------------------
 * Reset Password - MegaFoot Storefront
 * --------------------------------------------------------------------------
 * Lets an OTP-verified customer set a new password, hashing the value and
 * updating the record before redirecting to the login page.
 * --------------------------------------------------------------------------
 */

// ---------- Session bootstrap --------------------------------
require_once __DIR__ . '/../backend/security.php';
mf_session_start();
require_once __DIR__ . '/../backend/db.php';
require_once __DIR__ . '/../backend/auth_helper.php';

// ---------- Guard: OTP must be verified first ----------------
// Only allow this page after the OTP has been verified in the reset flow.
if (empty($_SESSION['reset_otp_verified']) || empty($_SESSION['reset_email'])) {
    header("Location: login.php");
    exit();
}

$email = $_SESSION['reset_email'];
$errors = [];

// ---------- Handle new password submit -----------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!mf_csrf_valid()) { mf_csrf_fail('reset_password.php', ''); }

    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (strlen($password) < 6) $errors[] = "Password must be at least 6 characters.";
    if ($password !== $confirm) $errors[] = "Passwords do not match.";

    if (empty($errors)) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($conn, "UPDATE customers SET password_eg = ? WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "ss", $hashed, $email);
        mysqli_stmt_execute($stmt);

        unset($_SESSION['reset_email'], $_SESSION['reset_otp_verified']);
        $_SESSION['login_success'] = "Your password has been reset successfully. Please login with your new password.";
        header("Location: login.php");
        exit();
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
    <title>Reset Password - MegaFoot</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/frontend.css" rel="stylesheet">
</head>
<body>

<!-- ======== NAVBAR ======== -->
<?php frontend_navbar(); ?>

<!-- ======== PAGE CONTENT ======== -->
<main class="auth-section">
    <div class="container">
        <div class="auth-shell">
            <aside class="auth-aside">
                <span class="eyebrow eyebrow--light">Almost done</span>
                <h2>Choose a password you'll remember.</h2>
                <p>Use at least six characters and avoid reusing a password from another account.</p>
                <ul class="auth-perks">
                    <li><i class="bi bi-check-circle"></i>Use a mix of letters and numbers</li>
                    <li><i class="bi bi-check-circle"></i>Never share your password</li>
                    <li><i class="bi bi-check-circle"></i>Sign in again once it's updated</li>
                </ul>
            </aside>

            <div class="auth-card card">
                <div class="card-header">
                    <i class="bi bi-shield-lock me-2"></i>Set a new password
                </div>
                <div class="card-body">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger py-2 small">
                            <?php foreach ($errors as $e): ?><div><?= htmlspecialchars($e) ?></div><?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <p class="text-muted small">
                        Account email: <strong class="text-dark"><?= htmlspecialchars($email) ?></strong>
                    </p>

                    <!-- ======== RESET PASSWORD FORM ======== -->
                    <form method="POST" action="reset_password.php">
                        <?= mf_csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label" for="reset-password">New password <span class="text-danger">*</span></label>
                            <input type="password" id="reset-password" name="password" class="form-control" required minlength="6" autofocus>
                        </div>
                        <div class="mb-4">
                            <label class="form-label" for="reset-confirm">Confirm new password <span class="text-danger">*</span></label>
                            <input type="password" id="reset-confirm" name="confirm_password" class="form-control" required minlength="6">
                        </div>
                        <button type="submit" class="btn btn-accent w-100">
                            <i class="bi bi-check-circle me-1"></i>Save new password
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- ======== FOOTER ======== -->
<?php frontend_footer(); ?>

<!-- ======== SCRIPTS ======== -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>