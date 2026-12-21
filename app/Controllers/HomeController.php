<?php

declare(strict_types=1);

namespace BookLoop\Controllers;

use BookLoop\Models\Book;
use BookLoop\Models\Category;
use BookLoop\Core\Database;
use BookLoop\Core\Response;

final class HomeController
{
    public function index(): Response
    {
        $db = Database::connect();
        $books = new Book($db);
        return Response::view('home/index', [
            'categories' => array_slice((new Category($db))->directory(), 0, 6),
            'recent' => $books->available(),
            'new' => $books->available('new'),
            'used' => $books->available('used'),
        ]);
    }

    public function health(): Response
    {
        $headers = ['Content-Type' => 'text/plain; charset=utf-8'];
        try {
            Database::connect()->query('SELECT 1');
            return new Response('BookLoop development environment ready', 200, $headers);
        } catch (\RuntimeException $error) {
            error_log('BookLoop database check failed: ' . $error::class);
            return new Response('Database unavailable', 503, $headers);
        }
    }
}
