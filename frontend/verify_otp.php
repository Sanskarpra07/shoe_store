<?php
/**
 * --------------------------------------------------------------------------
 * OTP Verification - MegaFoot Storefront
 * --------------------------------------------------------------------------
 * Verifies the 6-digit email OTP used by both the registration and password
 * reset flows, and lets the customer resend a fresh code when needed.
 * --------------------------------------------------------------------------
 */

// ---------- Session bootstrap --------------------------------
require_once __DIR__ . '/../backend/security.php';
mf_session_start();
require_once __DIR__ . '/../backend/db.php';
require_once __DIR__ . '/../backend/auth_helper.php';

// ---------- Read pending OTP session data --------------------
// OTP verification is used both during registration and password reset.
$email = $_SESSION['pending_otp_email'] ?? '';
$mode  = $_SESSION['pending_otp_mode'] ?? 'register';
$demo_otp = $_SESSION['pending_otp_code'] ?? '';

// ---------- Guard: require a pending OTP flow ----------------
if (empty($email)) {
    header("Location: login.php");
    exit();
}

$errors = $_SESSION['otp_error'] ?? '';
unset($_SESSION['otp_error']);
$success = '';

// ---------- CSRF guard for resend / verify actions -----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !mf_csrf_valid()) {
    mf_csrf_fail('verify_otp.php', 'otp_error');
}

// ---------- Handle OTP resend request ------------------------
// Resend the OTP
if (isset($_POST['resend'])) {
    $otp        = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $otp_expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
    $stmt = mysqli_prepare($conn, "UPDATE customers SET otp_code = ?, otp_expires_at = ? WHERE email = ?");
    mysqli_stmt_bind_param($stmt, "sss", $otp, $otp_expiry, $email);
    mysqli_stmt_execute($stmt);

    // Keep a copy only when demo mode is allowed; never expose it in production.
    if (demo_mode_enabled()) {
        $_SESSION['pending_otp_code'] = $otp;
        $demo_otp = $otp;
    }
    @mail($email, "MegaFoot Email Verification",
        "Your new OTP verification code is: $otp\nIt expires in 10 minutes.\n\n- MegaFoot");
    $success = "A new OTP has been sent to your email.";
}

// ---------- Handle OTP verification --------------------------
// Verify the entered OTP
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify'])) {
    $entered = trim($_POST['otp'] ?? '');

    $stmt = mysqli_prepare($conn, "SELECT * FROM customers WHERE email = ?");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $customer = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$customer || empty($customer['otp_code'])) {
        $errors = "No OTP found. Please register again or resend the code.";
    } elseif ($customer['otp_code'] !== $entered) {
        $errors = "Incorrect OTP. Please check and try again.";
    } elseif (strtotime($customer['otp_expires_at']) < time()) {
        $errors = "This OTP has expired. Please resend a new code.";
    } else {
        // OTP is correct and valid
        $stmt = mysqli_prepare($conn,
            "UPDATE customers SET otp_code = NULL, otp_expires_at = NULL, is_verified = 1 WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $customer['id']);
        mysqli_stmt_execute($stmt);

        unset($_SESSION['pending_otp_email'], $_SESSION['pending_otp_code'], $_SESSION['pending_otp_mode']);

        if ($mode === 'reset') {
            // Password reset flow proceeds to the reset form
            $_SESSION['reset_email']        = $email;
            $_SESSION['reset_otp_verified'] = true;
            header("Location: reset_password.php");
            exit();
        }

        // Registration flow: log the customer in immediately
        session_regenerate_id(true);
        $_SESSION['customer_id']    = $customer['id'];
        $_SESSION['customer_name']  = $customer['full_name'];
        $_SESSION['customer_email'] = $customer['email'];
        $_SESSION['login_success']  = "Your account has been verified successfully. Welcome to MegaFoot!";
        header("Location: my_account.php");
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
    <title><?= $mode === 'reset' ? 'Verify OTP - Password Reset - MegaFoot' : 'Verify OTP - MegaFoot' ?></title>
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
                <span class="eyebrow eyebrow--light">One last step</span>
                <h2><?= $mode === 'reset' ? 'Confirm it\'s really you.' : 'Verify your email address.' ?></h2>
                <p>We sent a six-digit code to your inbox. Enter it to <?= $mode === 'reset' ? 'continue resetting your password' : 'activate your MegaFoot account' ?>.</p>
                <ul class="auth-perks">
                    <li><i class="bi bi-check-circle"></i>Check your inbox and spam folder</li>
                    <li><i class="bi bi-check-circle"></i>The code expires after 10 minutes</li>
                    <li><i class="bi bi-check-circle"></i>Resend a fresh code any time</li>
                </ul>
            </aside>

            <div class="auth-card card">
                <div class="card-header">
                    <i class="bi bi-shield-lock me-2"></i><?= $mode === 'reset' ? 'Verify OTP — password reset' : 'Email verification' ?>
                </div>
                <div class="card-body">
                    <?php if ($success): ?>
                        <div class="alert alert-success py-2 small"><?= htmlspecialchars($success) ?></div>
                    <?php endif; ?>

                    <p class="text-muted small">
                        We sent a 6-digit code to <strong class="text-dark"><?= htmlspecialchars($email) ?></strong>.
                        Enter it below to <?= $mode === 'reset' ? 'confirm your identity' : 'verify your account' ?>.
                    </p>

                    <?php if (demo_mode_enabled() && !empty($demo_otp)): ?>
                        <div class="alert alert-info py-2 small">
                            <strong>Demo mode:</strong> mail is not configured locally, so your OTP is
                            <span class="fw-bold fs-5"><?= htmlspecialchars($demo_otp) ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if ($errors): ?>
                        <div class="alert alert-danger py-2 small"><?= htmlspecialchars($errors) ?></div>
                    <?php endif; ?>

                    <!-- ======== OTP VERIFICATION FORM ======== -->
                    <form method="POST" action="verify_otp.php">
                        <?= mf_csrf_field() ?>
                        <div class="mb-4">
                            <label class="form-label" for="otp-code">Enter OTP code <span class="text-danger">*</span></label>
                            <input type="text" id="otp-code" name="otp" class="form-control text-center fs-4" maxlength="6" required
                                   placeholder="______" pattern="[0-9]{6}" inputmode="numeric" autocomplete="one-time-code" autofocus>
                        </div>
                        <button type="submit" name="verify" class="btn btn-accent w-100">
                            <i class="bi bi-check-circle me-1"></i>Verify OTP
                        </button>
                    </form>

                    <div class="text-center mt-3 small">
                        Didn't receive the code?
                        <form method="POST" action="verify_otp.php" class="d-inline">
                            <?= mf_csrf_field() ?>
                            <button type="submit" name="resend" class="btn btn-link btn-sm p-0 align-baseline">Resend OTP</button>
                        </form>
                        <br><a href="<?= $mode === 'reset' ? 'forgot_password.php' : 'register.php' ?>" class="text-muted mt-1 d-inline-block">
                            <?= $mode === 'reset' ? 'Start over' : 'Use a different email' ?>
                        </a>
                    </div>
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