<?php
declare(strict_types=1);

require_once __DIR__ . '/app.php';

/**
 * Custom exception so callers can present safe UI errors without leaking credentials.
 */
final class DatabaseConnectionException extends RuntimeException
{
}

/**
 * Returns a shared PDO instance using environment or config/database.local.php credentials.
 * Never hardcodes database credentials in source code.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $localConfigFile = __DIR__ . DIRECTORY_SEPARATOR . 'database.local.php';
    if (is_file($localConfigFile)) {
        $cfg = require $localConfigFile;
    } else {
        $cfg = [
            'host'    => env_val('DB_HOST'),
            'port'    => env_val('DB_PORT', '3306'),
            'dbname'  => env_val('DB_NAME'),
            'user'    => env_val('DB_USER'),
            'pass'    => env_val('DB_PASS', ''),
            'charset' => env_val('DB_CHARSET', 'utf8mb4'),
        ];
    }

    if (empty($cfg['host']) || empty($cfg['dbname']) || empty($cfg['user'])) {
        throw new DatabaseConnectionException(
            'Database configuration is incomplete. Configure .env or config/database.local.php.'
        );
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $cfg['host'],
        $cfg['port'] ?? '3306',
        $cfg['dbname'],
        $cfg['charset'] ?? 'utf8mb4'
    );

    try {
        $pdo = new PDO($dsn, (string) $cfg['user'], (string) ($cfg['pass'] ?? ''), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        error_log('[Sushil Decor DB Error] ' . $e->getMessage());
        throw new DatabaseConnectionException('Unable to connect to database service.');
    }

    return $pdo;
}

