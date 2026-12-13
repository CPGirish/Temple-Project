<?php
declare(strict_types=1);

namespace App\Helpers;

use PDO;

final class Database
{
    private static ?PDO $instance = null;

    public static function connect(array $dbConfig): PDO
    {
        if (self::$instance === null) {
            $factory = require dirname(__DIR__, 2) . '/config/database.php';
            self::$instance = $factory($dbConfig);
        }
        return self::$instance;
    }

    public static function setInstance(?PDO $pdo): void
    {
        self::$instance = $pdo;
    }
}
