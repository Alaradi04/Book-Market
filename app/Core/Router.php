<?php

declare(strict_types=1);

namespace BookLoop\Core;

use Throwable;

final class Router
{
    private array $routes = [];

    // Register literal paths before overlapping parameterized paths.
    public function add(string $method, string $path, callable $handler): void
    {
        $parts = explode('/', $path);
        foreach ($parts as &$part) {
            $part = match ($part) {
                '{id}', '{bookId}' => '([1-9][0-9]*)',
                '{slug}' => '([a-z0-9]+(?:-[a-z0-9]+)*)',
                default => preg_quote($part, '#'),
            };
        }
        $this->routes[] = [$method, '#^' . implode('/', $parts) . '$#D', $handler];
    }

    public function dispatch(Request $request): Response
    {
        $method = $request->effectiveMethod();
        if ($method === '') {
            return Response::error(400);
        }

        $allowed = [];
        foreach ($this->routes as [$verb, $pattern, $handler]) {
            if (!preg_match($pattern, $request->path, $matches)) {
                continue;
            }
            $allowed[] = $verb;
            if ($verb !== $method) {
                continue;
            }
            if ($verb !== 'GET' && !Csrf::valid($request->form['_token'] ?? null)) {
                return Response::error(403);
            }

            try {
                return $handler($request, ...array_slice($matches, 1));
            } catch (Throwable $error) {
                error_log('BookLoop handler failed: ' . $error::class);
                return Response::error(500);
            }
        }

        return $allowed
            ? Response::error(405, ['Allow' => implode(', ', $allowed)])
            : Response::error(404);
    }
}
