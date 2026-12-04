<?php
/**
 * --------------------------------------------------------------------------
 * FRONTEND AUTH & LAYOUT HELPERS
 * --------------------------------------------------------------------------
 * Shared helpers for the storefront:
 *   - session bootstrapping
 *   - customer login checks
 *   - cart count / price formatting
 *   - the storefront navbar and footer rendered by frontend_navbar() and
 *     frontend_footer().
 *
 * Every storefront page includes this file after backend/db.php.
 * --------------------------------------------------------------------------
 */

// --- Session bootstrap -----------------------------------------------------
// Make sure a session is available for cart / login state. Uses the shared
// hardened bootstrap (HttpOnly / Secure / SameSite cookie, strict mode).
require_once __DIR__ . '/security.php';
if (session_status() === PHP_SESSION_NONE) {
    mf_session_start();
}

// --- Demo mode helper ------------------------------------------------------
/**
 * Whether demo-only features (like showing the OTP on screen) are allowed.
 * Enabled automatically on localhost; can be overridden with DEMO_MODE=1/0
 * in the environment or .env file. Always off on a public host by default.
 */
function demo_mode_enabled() {
    $flag = getenv('DEMO_MODE');
    if ($flag !== false && $flag !== '') {
        return in_array(strtolower((string) $flag), ['1', 'true', 'yes', 'on'], true);
    }
    $host = strtolower((string) (parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST) ?: ''));
    return in_array($host, ['localhost', '127.0.0.1', '::1'], true);
}

// --- Shared database connection ---------------------------------------------
require_once __DIR__ . '/db.php';

/**
 * Whether the current visitor is a logged-in customer.
 * @return bool True when a customer session exists.
 */
function is_customer_logged_in() {
    return isset($_SESSION['customer_id']);
}

/**
 * Total number of items currently in the cart session.
 * @return int Sum of all quantities (0 when the cart is empty).
 */
function get_cart_count() {
    $count = 0;
    if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
        $count = array_sum($_SESSION['cart']);
    }
    return $count;
}

/**
 * Format a price in Nepali Rupees.
 * @param float $price Raw numeric price.
 * @return string "NPR 1,234.56" style label.
 */
function price_label($price) {
    return 'NPR ' . number_format($price, 2);
}

/**
 * Render the responsive storefront navigation bar.
 * @param string $active Key of the current page ('home','shop','track',...)
 *                       used to highlight the matching menu item.
 */
function frontend_navbar($active = '') {
    $cart_count = get_cart_count();
    ?>
    <!-- Slim announcement bar -->
    <div class="topbar d-none d-md-block">
        <div class="container">
            <span><i class="bi bi-truck me-2"></i><strong>Free delivery</strong> on every order across Nepal</span>
            <div class="topbar-links">
                <span><i class="bi bi-arrow-repeat me-1"></i>30-day easy returns</span>
                <a href="track_order.php"><i class="bi bi-box-seam me-1"></i>Track your order</a>
            </div>
        </div>
    </div>

    <nav class="navbar navbar-expand-lg navbar-light sticky-top">
        <div class="container">
            <!-- Brand / logo -->
            <a class="navbar-brand d-flex align-items-center" href="index.php" aria-label="MegaFoot home">
                <img src="assets/img/megafoot.jpg" alt="MegaFoot" class="navbar-logo">
            </a>

            <!-- Mobile toggler -->
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <!-- Primary page links -->
                <ul class="navbar-nav me-auto ms-lg-3">
                    <li class="nav-item"><a class="nav-link <?= $active === 'home' ? 'active' : '' ?>" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link <?= $active === 'shop' ? 'active' : '' ?>" href="shop.php">Shop</a></li>
                    <li class="nav-item"><a class="nav-link <?= $active === 'track' ? 'active' : '' ?>" href="track_order.php">Track Order</a></li>
                    <li class="nav-item"><a class="nav-link <?= $active === 'about' ? 'active' : '' ?>" href="about.php">About</a></li>
                    <li class="nav-item"><a class="nav-link <?= $active === 'contact' ? 'active' : '' ?>" href="contact.php">Contact</a></li>
                </ul>

                <!-- Right side: cart + account/login links -->
                <ul class="navbar-nav align-items-lg-center gap-lg-1">
                    <li class="nav-item">
                        <a class="nav-link nav-cart <?= $active === 'cart' ? 'active' : '' ?>" href="cart.php">
                            <i class="bi bi-bag"></i>Cart
                            <?php if ($cart_count > 0): ?>
                                <span class="badge"><?= $cart_count ?></span>
                            <?php endif; ?>
                        </a>
                    </li>

                    <?php if (is_customer_logged_in()): ?>
                        <!-- Logged-in customer dropdown -->
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle me-1"></i><?= htmlspecialchars($_SESSION['customer_name'] ?? 'Account') ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="my_account.php"><i class="bi bi-person me-2"></i>My Account</a></li>
                                <li><a class="dropdown-item" href="my_orders.php"><i class="bi bi-box-seam me-2"></i>My Orders</a></li>
                                <li><a class="dropdown-item" href="wishlist.php"><i class="bi bi-heart me-2"></i>My Wishlist</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-left me-2"></i>Logout</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <!-- Guest login / register links -->
                        <li class="nav-item"><a class="nav-link" href="login.php"><i class="bi bi-person me-1"></i>Login</a></li>
                        <li class="nav-item ms-lg-1">
                            <a class="btn btn-accent btn-sm px-3" href="register.php"><i class="bi bi-person-plus me-1"></i>Register</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    <?php
}

/**
 * Render the storefront footer plus the shared alert scripts
 * (SweetAlert2 + notify.js) at the end of every page.
 */
function frontend_footer() {
    ?>
    <footer class="footer">
        <div class="container">
            <div class="row gy-4 gy-lg-5">
                <!-- Brand blurb + social links -->
                <div class="col-lg-4 col-md-6">
                    <a href="index.php" class="d-inline-flex align-items-center gap-2 mb-3 text-decoration-none">
                        <i class="bi bi-bag-heart text-white fs-4"></i>
                        <span class="h5 mb-0 text-white">MegaFoot</span>
                    </a>
                    <p class="pe-lg-4 mb-3">Premium footwear from the world's best brands — quality you can feel, style you can trust, delivered across Nepal.</p>
                    <div class="d-flex gap-2 mt-3">
                        <a href="https://facebook.com" class="social-link" title="Facebook" target="_blank" rel="noopener"><i class="bi bi-facebook"></i></a>
                        <a href="https://instagram.com" class="social-link" title="Instagram" target="_blank" rel="noopener"><i class="bi bi-instagram"></i></a>
                        <a href="https://twitter.com" class="social-link" title="Twitter" target="_blank" rel="noopener"><i class="bi bi-twitter-x"></i></a>
                        <a href="https://youtube.com" class="social-link" title="YouTube" target="_blank" rel="noopener"><i class="bi bi-youtube"></i></a>
                    </div>
                </div>

                <!-- Shop links -->
                <div class="col-6 col-lg-2 col-md-3">
                    <h6 class="mb-3">Shop</h6>
                    <ul class="list-unstyled">
                        <li><a href="shop.php">All Shoes</a></li>
                        <li><a href="shop.php?category=Running">Running</a></li>
                        <li><a href="shop.php?category=Casual">Casual</a></li>
                        <li><a href="shop.php?category=Sports">Sports</a></li>
                        <li><a href="shop.php?category=Formal">Formal</a></li>
                    </ul>
                </div>

                <!-- Help links -->
                <div class="col-6 col-lg-2 col-md-3">
                    <h6 class="mb-3">Support</h6>
                    <ul class="list-unstyled">
                        <li><a href="track_order.php">Track Order</a></li>
                        <li><a href="my_account.php">My Account</a></li>
                        <li><a href="my_orders.php">My Orders</a></li>
                        <li><a href="about.php">About Us</a></li>
                        <li><a href="contact.php">Contact Us</a></li>
                    </ul>
                </div>

                <!-- Contact info -->
                <div class="col-lg-4 col-md-12">
                    <h6 class="mb-3">Get in touch</h6>
                    <p class="mb-2"><i class="bi bi-geo-alt me-2"></i>Durbar Marg, Kathmandu, Nepal</p>
                    <p class="mb-2"><i class="bi bi-envelope me-2"></i><a href="mailto:info@megafoot.com">info@megafoot.com</a></p>
                    <p class="mb-2"><i class="bi bi-telephone me-2"></i><a href="tel:+9771456789">+977-1-456789</a></p>
                    <p class="mb-0"><i class="bi bi-clock me-2"></i>Sun – Fri: 9:00 AM – 8:00 PM</p>
                </div>
            </div>
        </div>

        <!-- Copyright bar -->
        <div class="border-top mt-5 py-3">
            <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
                <p class="footer-bottom mb-0">&copy; 2026 MegaFoot. All rights reserved.</p>
                <p class="footer-bottom mb-0 d-flex align-items-center gap-3">
                    <span><i class="bi bi-shield-check me-1"></i>Secure payments</span>
                    <span>eSewa</span>
                    <span>Khalti</span>
                    <span>COD</span>
                </p>
            </div>
        </div>
    </footer>

    <!-- Global alert scripts (also used by data-confirm prompts) -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="assets/js/notify.js"></script>
    <?php
}