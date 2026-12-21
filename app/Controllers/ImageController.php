<?php

declare(strict_types=1);

namespace BookLoop\Controllers;

use BookLoop\Core\Database;
use BookLoop\Core\Request;
use BookLoop\Core\Response;
use BookLoop\Middleware\Access;
use BookLoop\Models\BookImage;
use BookLoop\Services\ImageService;

final class ImageController
{
    public function show(Request $request, string $id): Response
    {
        $admin = (Access::current()['role'] ?? '') === 'admin';
        $name = (new BookImage(Database::connect()))->visiblePath($id, $admin);
        if (!$name) {
            return Response::error(404);
        }
        $path = ImageService::path($name);
        $bytes = $path ? @file_get_contents($path) : false;
        $headers = ['Cache-Control' => 'private, no-store'];
        if (!$bytes || (@getimagesizefromstring($bytes)['mime'] ?? '') !== 'image/webp') {
            return new Response('', 302, $headers + ['Location' => '/assets/placeholder.svg']);
        }
        return new Response($bytes, 200, $headers + ['Content-Type' => 'image/webp']);
    }
}
