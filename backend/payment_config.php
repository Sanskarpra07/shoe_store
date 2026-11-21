<?php
/**
 * --------------------------------------------------------------------------
 * PAYMENT GATEWAY CONFIGURATION
 * --------------------------------------------------------------------------
 * Holds the eSewa (ePay V2) and Khalti settings used by the storefront.
 *
 * SECURITY: credentials are NEVER stored in source control. They are read
 * from environment variables, which can also be supplied by a git-ignored
 * .env file in the project root (copy .env.example to .env and fill it in).
 * --------------------------------------------------------------------------
 */

// --- Load a local .env file when present ------------------------------------
// Real environment variables set by the hosting panel always win. A .env
// file is just the convenient option for local XAMPP development.
require_once __DIR__ . '/env.php';

// --- base_url() fallback ----------------------------------------------------
// base_url() lives in backend/db.php, but a few pages load this file on its
// own. Provide it here so the payment callback URLs still resolve.
if (!function_exists('base_url')) {
    function base_url($path = '') {
        $https   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? 80) == 443)
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $scheme  = $https ? 'https' : 'http';
        $host    = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $docroot = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? 'C:/xampp/htdocs') ?: 'C:/xampp/htdocs'), '/');
        $approot = rtrim(str_replace('\\', '/', dirname(__DIR__)), '/');
        $webpath = '';
        if ($docroot !== '/' && strpos($approot, $docroot) === 0) {
            $webpath = substr($approot, strlen($docroot));
        }
        return $scheme . '://' . $host . $webpath . '/' . ltrim($path, '/');
    }
}

// ---------- eSewa Sandbox (ePay V2) ----------
// The merchant code is a public identifier (EPAYTEST = eSewa UAT), not a secret.
define('ESEWA_MERCHANT_CODE', getenv('ESEWA_MERCHANT_CODE') ?: 'EPAYTEST');

// Secrets have no in-code fallback. If they are missing, payment pages show a
// clear setup error instead of sending a broken signature to the gateway.
define('ESEWA_SECRET_KEY', (string) getenv('ESEWA_SECRET_KEY'));
define('ESEWA_URL', 'https://rc-epay.esewa.com.np/api/epay/main/v2/form'); // ePay v2 initiation form
define('ESEWA_STATUS_URL', 'https://rc-epay.esewa.com.np/api/epay/transaction/status/'); // txn verification
// Return URLs that eSewa redirects the customer to after payment.
define('ESEWA_SUCCESS_URL', base_url('esewa_success.php'));
define('ESEWA_FAILURE_URL', base_url('esewa_failure.php'));

// ---------- Khalti Sandbox ----------
define('KHALTI_SECRET_KEY', (string) getenv('KHALTI_SECRET_KEY'));
define('KHALTI_PUBLIC_KEY', (string) getenv('KHALTI_PUBLIC_KEY'));
// KPG-2 API endpoints (sandbox). Switch to non-dev endpoints in production.
define('KHALTI_API_BASE', 'https://dev.khalti.com/api/v2');
define('KHALTI_INITIATE_URL', KHALTI_API_BASE . '/epayment/initiate/'); // start a payment
define('KHALTI_LOOKUP_URL', KHALTI_API_BASE . '/epayment/lookup/');     // verify a payment
define('KHALTI_REFUND_URL', 'https://dev.khalti.com/api/merchant-transaction/'); // refund API
// Return URL Khalti redirects the customer to after payment.
define('KHALTI_CALLBACK_URL', base_url('khalti_callback.php'));

/**
 * Whether the credentials needed for a given payment method are present.
 * Used by checkout so we never create an unpaid pending order we cannot charge.
 */
function payment_method_configured($method) {
    if ($method === 'esewa') {
        return ESEWA_SECRET_KEY !== '';
    }
    if ($method === 'khalti') {
        return KHALTI_SECRET_KEY !== '';
    }
    return true; // Cash on Delivery needs no gateway credentials
}
