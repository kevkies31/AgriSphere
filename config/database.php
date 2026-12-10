<?php

/**
 * AgriSphere Connect - configuration loader and PDO connection factory.
 *
 * Loads config.local.php when present; otherwise falls back to the
 * example file so a fresh copy still starts with local defaults.
 *
 * Security notes:
 *   - Credentials are never echoed or written to output.
 *   - PDO exception messages are logged, not displayed to the browser.
 *   - Emulated prepares are disabled so real server-side binding is used.
 */

declare(strict_types=1);

/**
 * Return the merged application configuration array.
 *
 * @return array{app: array<string, mixed>, db: array<string, mixed>}
 */
function app_config(): array
{
    static $config = null;

    if ($config === null) {
        $localPath   = __DIR__ . '/config.local.php';
        $examplePath = __DIR__ . '/config.example.php';
        $path        = is_file($localPath) ? $localPath : $examplePath;

        $loaded = require $path;

        if (!is_array($loaded) || !isset($loaded['app'], $loaded['db'])) {
            throw new RuntimeException('Invalid configuration file: ' . basename($path));
        }

        $config = $loaded;
    }

    return $config;
}

/**
 * Shared PDO connection.
 *
 * @throws RuntimeException when the configuration is incomplete.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $db = app_config()['db'];

    foreach (['host', 'database', 'username', 'charset'] as $required) {
        if (!isset($db[$required]) || $db[$required] === '') {
            throw new RuntimeException('Missing database setting: ' . $required);
        }
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        (string) $db['host'],
        (int) ($db['port'] ?? 3306),
        (string) $db['database'],
        (string) $db['charset']
    );

    try {
        $pdo = new PDO(
            $dsn,
            (string) $db['username'],
            (string) ($db['password'] ?? ''),
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_STRINGIFY_FETCHES  => false,
            ]
        );
    } catch (PDOException $exception) {
        // Log the technical cause, show a neutral message.
        error_log('[AgriSphere] Database connection failed: ' . $exception->getMessage());

        http_response_code(500);
        exit('Database connection failed. Confirm that MySQL is running and that config/config.local.php is correct.');
    }

    return $pdo;
}
