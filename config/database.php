<?php
declare(strict_types=1);

/**
 * Creates a hardened PDO connection to MySQL (utf8mb4, UTC session timezone, native prepared statements).
 */
return static function (array $dbConfig): PDO {
    if ($dbConfig['database'] === '' || $dbConfig['username'] === '') {
        throw new RuntimeException('Database credentials are not configured in .env.');
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $dbConfig['host'],
        $dbConfig['port'],
        $dbConfig['database'],
        $dbConfig['charset'] ?? 'utf8mb4'
    );

    $pdo = new PDO($dsn, $dbConfig['username'], $dbConfig['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci, time_zone = '+00:00'",
    ]);

    return $pdo;
};
