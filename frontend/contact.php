<?php
/**
 * --------------------------------------------------------------------------
 * Contact Us - MegaFoot Storefront
 * --------------------------------------------------------------------------
 * Displays store contact details including address, email, phone, and
 * business hours so customers can reach out for support.
 * --------------------------------------------------------------------------
 */
// ---------- Shared bootstrap ----------
require_once __DIR__ . '/../backend/auth_helper.php';
$active = 'contact';
?>
<!DOCTYPE html>
<html lang="en">
<!-- ======== <head> ======== -->
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="shortcut icon" type="image/x-icon" href="favicon.ico">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - MegaFoot</title>
    <meta name="description" content="Contact MegaFoot for order help, product questions, delivery updates and returns. Reach us by phone, email or visit our Kathmandu store.">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/frontend.css" rel="stylesheet">
</head>
<body>
    <!-- ======== Navbar ======== -->
    <?php frontend_navbar('contact'); ?>

    <!-- ======== Hero ======== -->
    <header class="editorial-hero">
        <div class="container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php" class="text-white-50">Home</a></li>
                    <li class="breadcrumb-item active text-white" aria-current="page">Contact</li>
                </ol>
            </nav>
            <span class="eyebrow eyebrow--light">We're here to help</span>
            <h1>Talk to the MegaFoot team.</h1>
            <p>Questions about an order, a product or a return? Reach out and we will get back to you as soon as possible.</p>
        </div>
    </header>

    <!-- ======== Contact cards ======== -->
    <section class="section-pad">
        <div class="container">
            <div class="row g-4">
                <div class="col-sm-6 col-lg-3">
                    <div class="contact-tile">
                        <span class="info-icon mb-0"><i class="bi bi-geo-alt"></i></span>
                        <div>
                            <h6>Visit us</h6>
                            <p>Durbar Marg,<br>Kathmandu, Nepal</p>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <div class="contact-tile">
                        <span class="info-icon info-icon--blue mb-0"><i class="bi bi-envelope"></i></span>
                        <div>
                            <h6>Email us</h6>
                            <p><a href="mailto:info@megafoot.com">info@megafoot.com</a><br>Replies within 24 hours</p>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <div class="contact-tile">
                        <span class="info-icon info-icon--green mb-0"><i class="bi bi-telephone"></i></span>
                        <div>
                            <h6>Call us</h6>
                            <p><a href="tel:+9771456789">+977-1-456789</a><br>Sun – Fri</p>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <div class="contact-tile">
                        <span class="info-icon info-icon--amber mb-0"><i class="bi bi-clock"></i></span>
                        <div>
                            <h6>Opening hours</h6>
                            <p>Sun – Fri<br>9:00 AM – 8:00 PM</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ======== Help options ======== -->
    <section class="section-pad-sm section-tint">
        <div class="container">
            <div class="row g-4 align-items-center">
                <div class="col-lg-5">
                    <span class="eyebrow">Quick answers</span>
                    <h2 class="section-title mt-2">Looking for something specific?</h2>
                    <p class="text-muted mb-0">These self-service pages cover the questions we get asked most.</p>
                </div>
                <div class="col-lg-7">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <a href="track_order.php" class="info-card d-block text-decoration-none">
                                <span class="info-icon info-icon--blue"><i class="bi bi-box-seam"></i></span>
                                <h5>Track your order</h5>
                                <p class="mb-0">Check the latest status of a delivery.</p>
                            </a>
                        </div>
                        <div class="col-sm-6">
                            <a href="my_orders.php" class="info-card d-block text-decoration-none">
                                <span class="info-icon info-icon--green"><i class="bi bi-receipt"></i></span>
                                <h5>Order history</h5>
                                <p class="mb-0">Review past orders and invoices.</p>
                            </a>
                        </div>
                        <div class="col-sm-6">
                            <a href="shop.php" class="info-card d-block text-decoration-none">
                                <span class="info-icon"><i class="bi bi-bag"></i></span>
                                <h5>Browse the shop</h5>
                                <p class="mb-0">Explore the full footwear collection.</p>
                            </a>
                        </div>
                        <div class="col-sm-6">
                            <a href="about.php" class="info-card d-block text-decoration-none">
                                <span class="info-icon info-icon--amber"><i class="bi bi-info-circle"></i></span>
                                <h5>About MegaFoot</h5>
                                <p class="mb-0">Learn about our story and values.</p>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ======== CTA ======== -->
    <section class="section-pad-sm">
        <div class="container">
            <div class="cta-band">
                <div class="row align-items-center g-4">
                    <div class="col-lg-8">
                        <span class="eyebrow eyebrow--light">Still need a hand?</span>
                        <h2>We're happy to help.</h2>
                        <p>Email us at <a href="mailto:info@megafoot.com" class="text-white fw-semibold">info@megafoot.com</a> or call <a href="tel:+9771456789" class="text-white fw-semibold">+977-1-456789</a>.</p>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <a href="shop.php" class="btn btn-accent btn-lg">Continue shopping <i class="bi bi-arrow-right ms-1"></i></a>
                    </div>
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
