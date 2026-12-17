<?php

declare(strict_types=1);

namespace Tracker;

use PDO;

final class Database
{
    public static function connect(): PDO
    {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4',
            Config::get('DB_HOST', 'db'), Config::get('DB_NAME', 'tracker'));
        return new PDO($dsn, Config::get('DB_USER', 'tracker'), Config::get('DB_PASSWORD'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 5,
        ]);
    }
}
