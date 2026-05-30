<?php
/**
 * Spectre — PDO database connection
 */

declare(strict_types=1);

$configPath = __DIR__ . '/config.php';

if (!file_exists($configPath)) {
    throw new RuntimeException(
        'Missing includes/config.php. Copy includes/config.example.php to config.php and set your credentials.'
    );
}

require_once $configPath;

/**
 * Returns a shared PDO instance (singleton per request).
 */
function get_db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        error_log('Spectre DB connection failed: ' . $e->getMessage());
        throw new RuntimeException('Database connection failed. Check includes/config.php.');
    }

    return $pdo;
}
