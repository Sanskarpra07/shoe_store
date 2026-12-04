<?php
/**
 * --------------------------------------------------------------------------
 * About Us - MegaFoot Storefront
 * --------------------------------------------------------------------------
 * Static informational page describing the MegaFoot brand story, mission,
 * and key reasons customers should choose the store.
 * --------------------------------------------------------------------------
 */
// ---------- Shared bootstrap ----------
require_once __DIR__ . '/../backend/auth_helper.php';
$active = 'about';
?>
<!DOCTYPE html>
<html lang="en">
<!-- ======== <head> ======== -->
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="shortcut icon" type="image/x-icon" href="favicon.ico">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - MegaFoot</title>
    <meta name="description" content="Learn about MegaFoot, Nepal's destination for authentic premium footwear from the world's best brands.">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/frontend.css" rel="stylesheet">
</head>
<body>
    <!-- ======== Navbar ======== -->
    <?php frontend_navbar('about'); ?>

    <!-- ======== Hero ======== -->
    <header class="editorial-hero">
        <div class="container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php" class="text-white-50">Home</a></li>
                    <li class="breadcrumb-item active text-white" aria-current="page">About</li>
                </ol>
            </nav>
            <span class="eyebrow eyebrow--light">Our story</span>
            <h1>Shoes for every step of the way.</h1>
            <p>MegaFoot brings authentic premium footwear from the world's best brands to customers across Nepal — with a shopping experience that feels as good as the shoes.</p>
        </div>
    </header>

    <!-- ======== Stats ======== -->
    <section class="section-pad-sm">
        <div class="container">
            <div class="stat-grid">
                <div class="stat-card"><strong>12k+</strong><span>Happy customers</span></div>
                <div class="stat-card"><strong>40+</strong><span>Curated styles</span></div>
                <div class="stat-card"><strong>4.9/5</strong><span>Average rating</span></div>
                <div class="stat-card"><strong>30</strong><span>Day easy returns</span></div>
            </div>
        </div>
    </section>

    <!-- ======== Story ======== -->
    <section class="section-pad pt-0">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="info-card">
                        <span class="info-icon"><i class="bi bi-bag-heart"></i></span>
                        <h5>Our story</h5>
                        <p>Founded in Kathmandu, MegaFoot started with a simple idea: great footwear should be easy to find, fairly priced and backed by real service. Today we curate running, casual, sports and formal shoes from the brands people trust.</p>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="info-card">
                        <span class="info-icon info-icon--blue"><i class="bi bi-bullseye"></i></span>
                        <h5>Our mission</h5>
                        <p>To make premium footwear accessible to everyone in Nepal through a seamless, trustworthy online shopping experience — from browsing and checkout to delivery and returns.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ======== Why choose us ======== -->
    <section class="section-pad-sm section-tint">
        <div class="container">
            <div class="row g-4 align-items-center">
                <div class="col-lg-5">
                    <span class="eyebrow">Why MegaFoot</span>
                    <h2 class="section-title mt-2">Built around the customer.</h2>
                    <p class="text-muted mb-0">Every part of the store is designed to make buying shoes online simpler, safer and more enjoyable.</p>
                </div>
                <div class="col-lg-7">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="info-card h-100">
                                <span class="info-icon info-icon--green"><i class="bi bi-patch-check"></i></span>
                                <h5>Authentic products</h5>
                                <p>Genuine footwear sourced from trusted brand partners.</p>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="info-card h-100">
                                <span class="info-icon info-icon--amber"><i class="bi bi-shield-check"></i></span>
                                <h5>Secure payments</h5>
                                <p>Pay with eSewa, Khalti or cash on delivery.</p>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="info-card h-100">
                                <span class="info-icon"><i class="bi bi-truck"></i></span>
                                <h5>Fast delivery</h5>
                                <p>Reliable shipping across Nepal with order tracking.</p>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="info-card h-100">
                                <span class="info-icon info-icon--green"><i class="bi bi-arrow-repeat"></i></span>
                                <h5>Easy returns</h5>
                                <p>A simple 30-day return policy for peace of mind.</p>
                            </div>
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
                        <span class="eyebrow eyebrow--light">Ready to explore?</span>
                        <h2>Find a pair that fits your story.</h2>
                        <p>Browse the full collection and enjoy free delivery on every order.</p>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <a href="shop.php" class="btn btn-accent btn-lg">Shop the collection <i class="bi bi-arrow-right ms-1"></i></a>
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
