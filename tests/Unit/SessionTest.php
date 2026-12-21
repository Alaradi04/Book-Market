<?php

declare(strict_types=1);

namespace BookLoop\Tests\Unit;

use BookLoop\Core\Session;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SessionTest extends TestCase
{
    public static function ages(): array
    {
        return [
            'just signed in' => [0, 0, false],
            'under both limits' => [1799, 43199, false],
            'idle boundary' => [1800, 2000, true],
            'absolute boundary with recent activity' => [10, 43200, true],
        ];
    }

    #[DataProvider('ages')]
    public function testExpiration(int $idle, int $age, bool $expected): void
    {
        $now = 100000;
        $session = ['last_seen' => $now - $idle, 'signed_in_at' => $now - $age];
        self::assertSame($expected, Session::expired($session, $now));
    }

    public function testMissingTimestampsExpire(): void
    {
        self::assertTrue(Session::expired(['user_id' => 1], time()));
    }
}
