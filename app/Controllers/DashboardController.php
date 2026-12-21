<?php

declare(strict_types=1);

namespace BookLoop\Controllers;

use BookLoop\Core\Database;
use BookLoop\Core\Request;
use BookLoop\Core\Response;
use BookLoop\Models\Book;

final class DashboardController
{
    public function index(Request $request, array $user): Response
    {
        $books = new Book(Database::connect());
        return Response::view('dashboard/index', [
            'user' => $user,
            'totals' => $books->totals($user['id']),
            'recent' => array_slice($books->inventory($user['id'], 'all', 1), 0, 4),
        ]);
    }
}
