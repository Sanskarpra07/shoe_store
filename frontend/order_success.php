<?php
/**
 * --------------------------------------------------------------------------
 * Order Success - MegaFoot Storefront
 * --------------------------------------------------------------------------
 * Displays a confirmation message after a successful order, showing the
 * order total, delivery slot, and quick links to track or continue shopping.
 * --------------------------------------------------------------------------
 */

// ---------- Session bootstrap ----------
require_once __DIR__ . '/../backend/security.php';
mf_session_start();

// ---------- Shared includes ----------
require_once __DIR__ . '/../backend/db.php';
require_once __DIR__ . '/../backend/auth_helper.php';

// ---------- Retrieve & clear flash data ----------
$success    = $_SESSION['order_success'] ?? '';
unset($_SESSION['order_success']);
$last_order = $_SESSION['last_order'] ?? null;
unset($_SESSION['last_order']);
?>
<!DOCTYPE html>
<html lang="en">
<!-- ======== <head> ======== -->
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="shortcut icon" type="image/x-icon" href="favicon.ico">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Placed - MegaFoot</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/frontend.css" rel="stylesheet">
</head>
<body>

<!-- ======== Navbar ======== -->
<?php frontend_navbar(); ?>

<!-- ======== Order Confirmation ======== -->
<section class="result-section">
    <div class="container">
        <div class="result-card">
            <span class="result-icon result-icon--success"><i class="bi bi-check-lg"></i></span>
            <span class="eyebrow justify-content-center">Order confirmed</span>
            <h1>Thank you for your order!</h1>
            <p><?= $success ? htmlspecialchars($success) : 'Your order has been placed successfully. We will keep you updated as it moves through delivery.' ?></p>

            <?php if ($last_order): ?>
                <div class="result-meta">
                    <div>
                        <span>Order number</span>
                        <strong>#<?= (int) $last_order['id'] ?></strong>
                    </div>
                    <div>
                        <span>Order total</span>
                        <strong>NPR <?= number_format($last_order['total'], 2) ?></strong>
                    </div>
                    <?php if (!empty($last_order['slot'])): ?>
                        <div>
                            <span>Delivery slot</span>
                            <strong><?= htmlspecialchars($last_order['slot']) ?></strong>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="result-actions">
                <?php if ($last_order): ?>
                    <a href="invoice.php?order_id=<?= (int) $last_order['id'] ?>" target="_blank" class="btn btn-outline-dark">
                        <i class="bi bi-receipt me-1"></i>View invoice
                    </a>
                <?php endif; ?>
                <a href="track_order.php" class="btn btn-outline-success"><i class="bi bi-box me-1"></i>Track order</a>
                <a href="shop.php" class="btn btn-accent px-4">Continue shopping</a>
            </div>
        </div>
    </div>
</section>

<!-- ======== Footer ======== -->
<?php frontend_footer(); ?>

<!-- ======== Scripts ======== -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
