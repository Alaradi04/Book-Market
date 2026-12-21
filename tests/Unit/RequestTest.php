<?php

declare(strict_types=1);

namespace BookLoop\Tests\Unit;

use BookLoop\Core\Csrf;
use BookLoop\Core\Request;
use BookLoop\Core\Response;
use BookLoop\Core\Router;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RequestTest extends TestCase
{
    public static function methods(): array
    {
        return [
            'patch' => ['POST', 'PATCH', 'PATCH'],
            'delete' => ['POST', 'DELETE', 'DELETE'],
            'ignore on get' => ['GET', 'DELETE', 'GET'],
            'reject downgrade' => ['POST', 'GET', ''],
            'reject array' => ['POST', ['DELETE'], ''],
        ];
    }

    #[DataProvider('methods')]
    public function testMethodOverride(string $verb, mixed $override, string $expected): void
    {
        $request = new Request($verb, '/books', [], ['_method' => $override]);
        self::assertSame($expected, $request->effectiveMethod());
    }

    public function testWriteRequiresTheCurrentSessionToken(): void
    {
        $_SESSION = [];
        try {
            $router = new Router();
            $router->add('POST', '/save', fn() => Response::redirect('/'));
            $request = new Request('POST', '/save', [], ['_token' => Csrf::token()]);
            self::assertSame(303, $router->dispatch($request)->status);
            $_SESSION = [];
            self::assertSame(403, $router->dispatch($request)->status);
        } finally {
            unset($_SESSION);
        }
    }
}
