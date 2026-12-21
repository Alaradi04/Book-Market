<?php

declare(strict_types=1);

namespace BookLoop\Core;

use PDO;
use RuntimeException;

final class Database
{
    public static function connect(): PDO
    {
        foreach (['DB_HOST', 'DB_DATABASE', 'DB_USER', 'DB_PASSWORD'] as $key) {
            if (in_array(getenv($key), [false, ''], true)) {
                throw new RuntimeException('Missing database configuration');
            }
        }

        return new PDO(
            'mysql:host=' . getenv('DB_HOST') . ';dbname=' . getenv('DB_DATABASE') . ';charset=utf8mb4',
            getenv('DB_USER'),
            getenv('DB_PASSWORD'),
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }
}
