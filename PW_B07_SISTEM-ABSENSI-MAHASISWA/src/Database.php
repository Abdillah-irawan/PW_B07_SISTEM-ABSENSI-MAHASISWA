<?php
namespace App;

use PDO;

class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $d = (require __DIR__ . '/../config.php')['db'];
            self::$pdo = new PDO(
                "mysql:host={$d['host']};port={$d['port']};dbname={$d['name']};charset={$d['charset']}",
                $d['user'], $d['pass'],
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                 PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+07:00'"]
            );
        }
        return self::$pdo;
    }
}
