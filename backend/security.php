<?php
/**
 * --------------------------------------------------------------------------
 * SESSION & CSRF SECURITY HELPERS
 * --------------------------------------------------------------------------
 * Shared by the storefront and the admin panel.
 *
 *   mf_session_start()   - starts a session with hardened cookie flags
 *   mf_csrf_token()      - returns (and lazily creates) the session token
 *   mf_csrf_field()      - prints the hidden <input> for forms
 *   mf_csrf_valid()      - validates the token submitted with a POST
 *   mf_csrf_fail()       - redirects with a flash message on a bad token
 *
 * Every page must call mf_session_start() BEFORE any output, instead of the
 * bare session_start() it used previously, so the cookie flags always apply.
 * --------------------------------------------------------------------------
 */

if (!function_exists('mf_is_https')) {
    /**
     * Whether the current request is served over HTTPS (including proxies).
     */
    function mf_is_https() {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ((int)($_SERVER['SERVER_PORT'] ?? 80) === 443)
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    }
}

if (!function_exists('mf_session_start')) {
    /**
     * Start (or resume) the session with hardened cookie attributes.
     */
    function mf_session_start() {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        // Reject uninitialized session ids and refuse ids passed in the URL.
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');

        $current = session_get_cookie_params();
        session_set_cookie_params([
            'lifetime' => (int)($current['lifetime'] ?? 0),
            'path'     => $current['path'] ?? '/',
            'domain'   => $current['domain'] ?? '',
            'secure'   => mf_is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }
}

if (!function_exists('mf_csrf_token')) {
    /**
     * Get the per-session CSRF token, creating it on first use.
     */
    function mf_csrf_token() {
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('mf_csrf_field')) {
    /**
     * Hidden form field carrying the CSRF token.
     */
    function mf_csrf_field() {
        return '<input type="hidden" name="csrf_token" value="'
            . htmlspecialchars(mf_csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
    }
}

if (!function_exists('mf_csrf_valid')) {
    /**
     * Validate a submitted token with a timing-safe comparison.
     */
    function mf_csrf_valid($token = null) {
        if ($token === null) {
            $token = $_POST['csrf_token'] ?? '';
        }
        return is_string($token)
            && $token !== ''
            && !empty($_SESSION['csrf_token'])
            && is_string($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }
}

if (!function_exists('mf_csrf_fail')) {
    /**
     * Abort the request after a failed CSRF check, optionally flashing a
     * message and redirecting. Pass '' as $session_key to skip the message.
     */
    function mf_csrf_fail($redirect = '', $session_key = 'error') {
        if ($session_key !== '' && $session_key !== null) {
            $_SESSION[$session_key] = 'Your session expired or the request was invalid. Please try again.';
        }
        if ($redirect !== '') {
            header('Location: ' . $redirect);
        } else {
            http_response_code(403);
            echo 'Invalid or expired security token. Please go back and try again.';
        }
        exit();
    }
}
