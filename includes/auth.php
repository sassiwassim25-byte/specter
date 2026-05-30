<?php
/**
 * Spectre — Session and authentication helpers
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Whether a user is logged in.
 */
function is_logged_in(): bool
{
    return isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] > 0;
}

/**
 * Redirect to login if not authenticated.
 */
function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: ' . base_url('login.php'));
        exit;
    }
}

/**
 * Regenerate session ID (call after successful login).
 */
function regenerate_session(): void
{
    session_regenerate_id(true);
}

/**
 * Store user id in session after login.
 */
function login_user(int $userId, string $username): void
{
    regenerate_session();
    $_SESSION['user_id'] = $userId;
    $_SESSION['username'] = $username;
}

/**
 * Clear session and destroy on logout.
 */
function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }

    session_destroy();
}

/**
 * Generate or return existing CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Hidden input HTML for CSRF fields.
 */
function csrf_field(): string
{
    $token = htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8');
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

/**
 * Verify CSRF token on POST requests.
 */
function verify_csrf(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || $token === null || $token === '') {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Sanitize user input for storage/display prep.
 */
function sanitize_input(string $value): string
{
    return strip_tags(trim($value));
}

/**
 * Escape output for HTML context.
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Current script filename (e.g. dashboard.php).
 */
function current_script(): string
{
    return basename($_SERVER['PHP_SELF'] ?? 'index.php');
}

/**
 * Whether a nav link matches the current page.
 */
function nav_is_active(string $scriptName): bool
{
    return current_script() === $scriptName;
}

/**
 * Application base path (e.g. /pfe wassim). Auto-detected from the URL when BASE_PATH is empty.
 */
function get_base_path(): string
{
    static $resolved = null;

    if ($resolved !== null) {
        return $resolved;
    }

    if (defined('BASE_PATH') && BASE_PATH !== '') {
        $resolved = BASE_PATH;
        return $resolved;
    }

    $script = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $dir = str_replace('\\', '/', dirname($script));

    if ($dir === '/' || $dir === '.') {
        $resolved = '';
    } else {
        $resolved = $dir;
    }

    return $resolved;
}

/**
 * Build absolute path URL from app base.
 */
function base_url(string $path = ''): string
{
    $base = get_base_path();
    $path = ltrim($path, '/');

    if ($path === '') {
        return $base !== '' ? $base : '/';
    }

    return ($base !== '' ? rtrim($base, '/') : '') . '/' . $path;
}

/**
 * URL for static assets (CSS, JS, images).
 */
function asset_url(string $path): string
{
    return base_url(ltrim($path, '/'));
}

/**
 * Fetch current logged-in user row from database.
 *
 * @return array<string, mixed>|null
 */
function get_user(): ?array
{
    if (!is_logged_in()) {
        return null;
    }

    require_once __DIR__ . '/db.php';

    $pdo = get_db();
    $stmt = $pdo->prepare(
        'SELECT id, username, email, full_name, age, gender, height_cm, weight_kg,
                body_type, level, created_at, updated_at
         FROM users
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => (int) $_SESSION['user_id']]);
    $user = $stmt->fetch();

    return $user ?: null;
}

/**
 * Set remember-me cookie (30 days).
 */
function set_remember_cookie(int $userId, string $email): void
{
    if (!defined('REMEMBER_SECRET')) {
        return;
    }

    $token = hash_hmac('sha256', (string) $userId . '|' . $email, REMEMBER_SECRET);
    $value = $userId . ':' . $token;
    $expires = time() + (30 * 86400);

    setcookie(
        'spectre_remember',
        $value,
        [
            'expires'  => $expires,
            'path'     => '/',
            'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
            'httponly' => true,
            'samesite' => 'Lax',
        ]
    );
}

/**
 * Clear remember-me cookie.
 */
function clear_remember_cookie(): void
{
    setcookie('spectre_remember', '', [
        'expires'  => time() - 3600,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/**
 * Attempt auto-login from remember-me cookie.
 */
function try_remember_login(): bool
{
    if (is_logged_in() || empty($_COOKIE['spectre_remember']) || !defined('REMEMBER_SECRET')) {
        return false;
    }

    $parts = explode(':', $_COOKIE['spectre_remember'], 2);
    if (count($parts) !== 2) {
        clear_remember_cookie();
        return false;
    }

    $userId = (int) $parts[0];
    $token = $parts[1];

    if ($userId <= 0) {
        clear_remember_cookie();
        return false;
    }

    require_once __DIR__ . '/db.php';
    $pdo = get_db();
    $stmt = $pdo->prepare('SELECT id, username, email FROM users WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $userId]);
    $user = $stmt->fetch();

    if (!$user) {
        clear_remember_cookie();
        return false;
    }

    $expected = hash_hmac('sha256', (string) $user['id'] . '|' . $user['email'], REMEMBER_SECRET);

    if (!hash_equals($expected, $token)) {
        clear_remember_cookie();
        return false;
    }

    login_user((int) $user['id'], $user['username']);
    return true;
}
