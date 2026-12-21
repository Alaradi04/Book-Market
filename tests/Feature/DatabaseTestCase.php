<?php

declare(strict_types=1);

namespace BookLoop\Tests\Feature;

use BookLoop\Core\Database;
use PDO;
use PHPUnit\Framework\TestCase;

abstract class DatabaseTestCase extends TestCase
{
    protected PDO $db;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['APP_ENV' => 'testing', 'DB_HOST' => 'test-db', 'DB_DATABASE' => 'bookloop_test',
            'DB_USER' => 'bookloop_books_test'] as $key => $expected) {
            if (getenv($key) !== $expected) {
                self::fail('Isolated environment required. Use tests/run.cmd.');
            }
        }
        $this->db = Database::connect();
        self::assertSame('bookloop_test', $this->db->query('SELECT DATABASE()')->fetchColumn());
    }
}
