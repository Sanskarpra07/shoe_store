<?php
/**
 * --------------------------------------------------------------------------
 * ADMIN : FIRST-LOGIN PASSWORD CHANGE
 * --------------------------------------------------------------------------
 * Standalone screen shown when a seeded or newly created staff account logs
 * in for the first time. Until the temporary password is replaced, the
 * shared admin header redirects every other admin page back here.
 * --------------------------------------------------------------------------
 */

require_once __DIR__ . '/../backend/security.php';
mf_session_start();
require_once __DIR__ . '/../backend/db.php';

// --- Guard: only logged-in admin / staff users may use this page -----------
if (!isset($_SESSION['username']) || !isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'staff'])) {
    header("Location: login.php");
    exit();
}

$error   = $_SESSION['error'] ?? '';
unset($_SESSION['error']);
$success = '';

// --- Handle the form submission --------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!mf_csrf_valid()) { mf_csrf_fail('change_password.php', 'error'); }

    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($current === '' || $new === '' || $confirm === '') {
        $error = 'Please fill in all fields.';
    } elseif (strlen($new) < 8) {
        $error = 'New password must be at least 8 characters.';
    } elseif ($new !== $confirm) {
        $error = 'New passwords do not match.';
    } else {
        // Re-check the current password before replacing it.
        $username = $_SESSION['username'];
        $stmt = mysqli_prepare($conn, "SELECT password_eg FROM users WHERE username = ?");
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if (!$row || !password_verify($current, $row['password_eg'])) {
            $error = 'Current password is incorrect.';
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);

            // Clear the flag when the column exists (older databases may not have it).
            $has_flag = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'must_change_password'");
            if ($has_flag && mysqli_num_rows($has_flag) > 0) {
                $update = mysqli_prepare($conn,
                    "UPDATE users SET password_eg = ?, must_change_password = 0 WHERE username = ?");
            } else {
                $update = mysqli_prepare($conn,
                    "UPDATE users SET password_eg = ? WHERE username = ?");
            }
            mysqli_stmt_bind_param($update, "ss", $hash, $username);

            if (mysqli_stmt_execute($update)) {
                unset($_SESSION['must_change_password']);
                $_SESSION['success_message'] = 'Password updated. You can now use the admin panel.';
                header("Location: dashboard.php");
                exit();
            }
            $error = 'Could not update your password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
    <link rel="shortcut icon" href="../favicon.ico">
    <title>Set New Password - Shoe Store Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>

<!-- ======== PASSWORD CHANGE PAGE ======== -->
<div class="login-page">
    <div class="login-box">
        <div class="login-logo"><i class="bi bi-shield-lock"></i></div>
        <h2>Set a New Password</h2>
        <p class="login-sub">For your security, change the temporary password before continuing.</p>

        <?php if ($error): ?>
            <div class="msg-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="msg-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form method="POST" action="change_password.php">
            <?= mf_csrf_field() ?>
            <div class="form-group">
                <label>Current (temporary) password *</label>
                <input type="password" name="current_password" class="pw-field" required autofocus placeholder="Temporary password">
            </div>
            <div class="form-group">
                <label>New password *</label>
                <input type="password" name="new_password" class="pw-field" required minlength="8" placeholder="At least 8 characters">
            </div>
            <div class="form-group">
                <label>Confirm new password *</label>
                <input type="password" name="confirm_password" class="pw-field" required minlength="8" placeholder="Repeat new password">
            </div>
            <div class="form-group">
                <label style="font-weight:normal; font-size:12px; display:flex; align-items:center; gap:6px;">
                    <input type="checkbox" id="show-password" onclick="togglePassword()" style="width:auto;"> Show Passwords
                </label>
            </div>
            <button type="submit" class="btn" style="width:100%;">
                <i class="bi bi-check2-circle me-1"></i> Save New Password
            </button>
        </form>

        <p class="link-row"><a href="../logout.php"><i class="bi bi-box-arrow-right"></i> Logout instead</a></p>
    </div>
</div>

<script>
function togglePassword() {
    document.querySelectorAll('.pw-field').forEach(function (field) {
        field.type = field.type === 'password' ? 'text' : 'password';
    });
}
</script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../assets/js/notify.js"></script>
</body>
</html>
