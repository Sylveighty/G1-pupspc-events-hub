<?php
/**
 * Included at the top of every page:
 *   require __DIR__ . '/includes/bootstrap.php';         (pages in htdocs/)
 *   require __DIR__ . '/../includes/bootstrap.php';      (pages one folder down)
 */

declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

$configFile = APP_ROOT . '/config/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "Missing config/config.php. Copy config/config.example.php to config/config.php and fill in your database details.\n";
    exit;
}
require $configFile;

// Defaults for settings added after config.php may have been created.
if (!defined('APP_TAGLINE')) {
    define('APP_TAGLINE', 'Seminars, workshops and competitions for students, all in one place.');
}
if (!defined('APP_CAMPUS')) {
    define('APP_CAMPUS', 'PUP San Pedro Campus');
}

// Errors: visible while developing, logged only in production.
error_reporting(E_ALL);
ini_set('log_errors', '1');
ini_set('display_errors', APP_ENV === 'development' ? '1' : '0');

date_default_timezone_set(APP_TIMEZONE);

// Unexpected errors: log the details, show the friendly 500 page (details only in development).
set_exception_handler(static function (Throwable $ex): void {
    error_log((string) $ex);
    if (headers_sent()) {
        return;
    }
    abort(500, APP_ENV === 'development' ? get_class($ex) . ': ' . $ex->getMessage() : '');
});

require APP_ROOT . '/includes/db.php';
require APP_ROOT . '/includes/helpers.php';
require APP_ROOT . '/includes/csrf.php';
require APP_ROOT . '/includes/auth.php';
require APP_ROOT . '/includes/upload.php';
require APP_ROOT . '/includes/validation.php';
require APP_ROOT . '/includes/events.php';
require APP_ROOT . '/includes/admin_tools.php';
require APP_ROOT . '/includes/certificates.php';
require APP_ROOT . '/includes/announcements.php';

// A per-request nonce for the one inline <script> (the theme boot in head_boot_script()).
// Everything else is self-hosted, so the CSP can forbid inline and external scripts.
define('CSP_NONCE', base64_encode(random_bytes(16)));

// Basic security headers: no framing by other sites (clickjacking), no MIME sniffing.
if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    // Content Security Policy. Scripts run only from this origin or with the nonce
    // above, so an injected <script> or inline handler cannot run. data:/blob: images
    // are for the QR libraries (qrcodejs data URIs, html5-qrcode camera frames).
    // style-src keeps 'unsafe-inline' for the dashboard chart's inline bar heights.
    header(
        "Content-Security-Policy: "
        . "default-src 'self'; "
        . "base-uri 'self'; "
        . "object-src 'none'; "
        . "frame-ancestors 'self'; "
        . "form-action 'self'; "
        . "img-src 'self' data: blob:; "
        . "script-src 'self' 'nonce-" . CSP_NONCE . "'; "
        . "style-src 'self' 'unsafe-inline'; "
        . "connect-src 'self'"
    );
}

// Session with hardened cookie settings.
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name('EEHSESSID');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => BASE_URL === '' ? '/' : BASE_URL . '/',
    'secure'   => is_https(),
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

// Idle timeout: wipe the session after SESSION_IDLE_TIMEOUT seconds of inactivity.
$now = time();
if (isset($_SESSION['_last_activity']) && $now - (int) $_SESSION['_last_activity'] > SESSION_IDLE_TIMEOUT) {
    $hadUser = isset($_SESSION['user_id']);
    $_SESSION = [];
    session_regenerate_id(true);
    if ($hadUser) {
        flash('info', 'Your session expired after a period of inactivity. Please log in again.');
    }
}
// actions/session.php?peek=1 asks how long is left without counting as activity.
if (!defined('SESSION_PEEK') || SESSION_PEEK !== true || !isset($_SESSION['_last_activity'])) {
    $_SESSION['_last_activity'] = $now;
}
unset($now);

// Reload the logged-in user so deactivation or role changes apply right away.
sync_session_user();

// Move any input saved by remember_input() out of the session so it lasts one request only.
old_input();
