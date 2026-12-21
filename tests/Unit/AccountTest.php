<?php

declare(strict_types=1);

namespace BookLoop\Tests\Unit;

use BookLoop\Services\AuthService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AccountTest extends TestCase
{
    public static function passwords(): array
    {
        return [
            'too short' => [str_repeat('a', 11), false],
            'lower boundary' => [str_repeat('a', 12), true],
            'bcrypt byte limit' => [str_repeat('a', 72), true],
            'over byte limit' => [str_repeat('a', 73), false],
            'unicode bytes' => [str_repeat('ب', 37), false],
            'null byte' => ["invalid\0password", false],
        ];
    }

    #[DataProvider('passwords')]
    public function testPasswordBoundaries(string $value, bool $valid): void
    {
        self::assertSame($valid, AuthService::passwordErrors($value, $value) === []);
    }

    public function testConfirmationMustMatch(): void
    {
        self::assertArrayHasKey('confirmation', AuthService::passwordErrors('long password', 'different'));
    }

    public function testProfileFieldsAreValidatedIndependently(): void
    {
        self::assertSame(['name', 'email'], array_keys(AuthService::profileErrors('', 'malformed')));
        self::assertSame([], AuthService::profileErrors('قارئ', 'reader@example.org'));
    }
}
