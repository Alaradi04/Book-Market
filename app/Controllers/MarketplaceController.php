<?php

declare(strict_types=1);

namespace BookLoop\Controllers;

use BookLoop\Core\Database;
use BookLoop\Core\Request;
use BookLoop\Core\Response;
use BookLoop\Models\Book;
use BookLoop\Models\BookImage;
use BookLoop\Models\Category;

final class MarketplaceController
{
    public function categories(): Response
    {
        return Response::view('market/categories', [
            'categories' => (new Category(Database::connect()))->directory(),
        ]);
    }

    public function browse(Request $request, ?string $slug = null): Response
    {
        $page = filter_var($request->query['page'] ?? 1, FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 1000000]]);
        $condition = $request->query['condition'] ?? null;
        if (!$page || !in_array($condition, [null, 'new', 'used'], true)) {
            return Response::error(400);
        }

        $db = Database::connect();
        $category = $slug === null ? null : (new Category($db))->bySlug($slug);
        if ($slug !== null && !$category) {
            return Response::error(404);
        }
        $books = (new Book($db))->available($condition, $category['id'] ?? null,
            limit: 13, offset: ($page - 1) * 12);
        return Response::view('market/browse', compact('category', 'books', 'page', 'condition'));
    }

    public function detail(Request $request, string $id): Response
    {
        $db = Database::connect();
        $books = new Book($db);
        $book = $books->detail($id);
        if (!$book) {
            return Response::error(404);
        }
        $photos = (new BookImage($db))->gallery($id);
        usort($photos, fn($a, $b) => $b['is_primary'] <=> $a['is_primary']);
        $related = $books->available(category: $book['category_id'], exclude: $book['id']);
        return Response::view('market/detail', compact('book', 'photos', 'related'));
    }
}
