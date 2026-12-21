<?php

declare(strict_types=1);

namespace BookLoop\Core;

final class Session
{
    private const IDLE_LIMIT = 1800;
    private const ABSOLUTE_LIMIT = 43200;

    public static function signIn(array $identity): void
    {
        self::resetIdentity();
        $_SESSION['user_id'] = $identity['id'];
        $_SESSION['stamp'] = $identity['stamp'];
        $_SESSION['signed_in_at'] = $_SESSION['last_seen'] = time();
    }

    public static function expired(array $session, int $now): bool
    {
        return !isset($session['last_seen'], $session['signed_in_at'])
            || $now - $session['last_seen'] >= self::IDLE_LIMIT
            || $now - $session['signed_in_at'] >= self::ABSOLUTE_LIMIT;
    }

    public static function resetIdentity(): void
    {
        $_SESSION = [];
        if (!session_regenerate_id(true)) {
            throw new \RuntimeException('Session rotation failed');
        }
    }

    public static function start(): void
    {
        if (!session_start([
            'name' => 'bookloop',
            'use_strict_mode' => 1,
            'use_only_cookies' => 1,
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
            'cookie_secure' => getenv('APP_ENV') === 'production'
                || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        ])) {
            throw new \RuntimeException('Session unavailable');
        }
        if (isset($_SESSION['user_id'])) {
            $now = time();
            if (self::expired($_SESSION, $now)) {
                self::resetIdentity();
                self::flash('notice', 'Your session expired. Sign in again.');
            } else {
                $_SESSION['last_seen'] = $now;
            }
        }
    }

    public static function flash(string $key, string $message): void
    {
        $_SESSION['flash'][$key] = $message;
    }

    public static function pull(string $key): ?string
    {
        $value = $_SESSION['flash'][$key] ?? null;
        unset($_SESSION['flash'][$key]);
        return $value;
    }
}
