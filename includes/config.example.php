<?php
/**
 * Spectre — Database configuration template
 * Copy this file to config.php and fill in your local credentials.
 * config.php is gitignored — never commit real credentials.
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'spectre');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Base URL path (no trailing slash). Leave empty to auto-detect from the URL.
 * Example manual value: '/spectre' if the site is http://localhost/spectre/
 */
define('BASE_PATH', '');

/** Application name */
define('APP_NAME', 'Spectre');

/** Secret for "Remember me" cookie HMAC — change to a random string in production */
define('REMEMBER_SECRET', 'change-this-to-a-long-random-secret-string');
