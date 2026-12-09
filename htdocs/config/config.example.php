<?php
/**
 * Copy this file to config.php in the same folder and fill in your values.
 * config.php is git-ignored. Never commit real credentials.
 */

// Site name shown in the header, page titles and certificates.
define('APP_NAME', 'PUPSPC Events Hub');

// Short line under the organization name on the home page.
define('APP_TAGLINE', 'Seminars, workshops and competitions for BSIT students, all in one place.');

// Campus shown in the footer.
define('APP_CAMPUS', 'PUP San Pedro Campus');

// 'development' shows PHP errors on screen. Use 'production' on the live host.
define('APP_ENV', 'development');

// URL path where the contents of htdocs/ are served, without a trailing slash.
// Use '' when htdocs/ is the web root (InfinityFree, or an XAMPP virtual host).
// Use '/explicit' if the site lives at http://localhost/explicit/.
define('BASE_URL', '');

define('APP_TIMEZONE', 'Asia/Manila');

// Log out after this many seconds without a request.
define('SESSION_IDLE_TIMEOUT', 1800);

// Database. On InfinityFree these values come from the control panel's MySQL page.
define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_NAME', 'explicit_events_hub');
define('DB_USER', 'root');
define('DB_PASS', '');
