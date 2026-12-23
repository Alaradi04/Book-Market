<?php

declare(strict_types=1);

namespace BookLoop\Middleware;

use BookLoop\Core\Database;
use BookLoop\Core\Request;
use BookLoop\Core\Response;
use BookLoop\Core\Session;
use BookLoop\Models\User;

final class Access
{
    public static function current(): ?array
    {
        if (!isset($_SESSION['user_id'])) {
            return null;
        }
        $user = (new User(Database::connect()))->active($_SESSION['user_id']);
        if (!$user || $user['needs_verification'] || !hash_equals($user['stamp'], $_SESSION['stamp'] ?? '')) {
            Session::resetIdentity();
            return null;
        }
        // Presentation only. Protected routes check the fresh database role below.
        $_SESSION['show_admin_link'] = $user['role'] === 'admin';
        return $user;
    }

    public static function guest(callable $next): callable
    {
        return static fn(Request $request) => self::current()
            ? Response::redirect('/dashboard')
            : $next($request);
    }

    public static function member(callable $next, bool $admin = false): callable
    {
        return static function (Request $request, string ...$params) use ($next, $admin): Response {
            $user = self::current();
            if (!$user) {
                return Response::redirect('/login');
            }
            if ($admin && $user['role'] !== 'admin') {
                return Response::error(403);
            }
            return $next($request, $user, ...$params);
        };
    }
}
