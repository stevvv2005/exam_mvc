<?php
declare(strict_types=1);

final class Database
{
    private static ?PDO $instance = null;

    private function __construct() {}
    private function __clone() {}

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            require_once __DIR__ . '/../config/db.php';
            self::$instance = getDB();
        }
        return self::$instance;
    }
}
