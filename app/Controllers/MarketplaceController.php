<?php

declare(strict_types=1);

namespace BookLoop\Controllers;

use BookLoop\Core\Database;
use BookLoop\Core\Request;
use BookLoop\Core\Response;
use BookLoop\Models\Book;
use BookLoop\Models\BookImage;
use BookLoop\Models\Category;
use BookLoop\Middleware\Access;
use BookLoop\Models\Favorite;

final class MarketplaceController
{
    public function categories(): Response
    {
        Access::current();
        return Response::view('market/categories', [
            'categories' => (new Category(Database::connect()))->directory(),
        ]);
    }

    public function browse(Request $request, ?string $slug = null): Response
    {
        $page = filter_var($request->query['page'] ?? 1, FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 1000000]]);
        $filters = [];
        foreach (['q', 'category', 'condition', 'language', 'min', 'max', 'sort'] as $field) {
            $value = $request->query[$field] ?? '';
            if (!is_string($value) || !mb_check_encoding($value, 'UTF-8') || mb_strlen($value) > 255) {
                return Response::error(400);
            }
            if (trim($value) !== '') {
                $filters[$field] = trim($value);
            }
        }
        $condition = $filters['condition'] ?? null;
        if (!$page || !in_array($condition, [null, 'new', 'used'], true)
            || !in_array($filters['sort'] ?? 'newest', ['newest', 'oldest', 'price_asc', 'price_desc'], true)
            || mb_strlen($filters['language'] ?? '') > 30) {
            return Response::error(400);
        }

        $db = Database::connect();
        if ($slug !== null && isset($filters['category']) && $filters['category'] !== $slug) {
            return Response::error(400);
        }
        $slug ??= $filters['category'] ?? null;
        $category = $slug === null ? null : (new Category($db))->bySlug($slug);
        if ($slug !== null && !$category) {
            return Response::error(404);
        }
        $errors = [];
        foreach (['min', 'max'] as $key) {
            if (isset($filters[$key]) && !preg_match('/^[0-9]{1,7}(\.[0-9]{1,3})?$/D', $filters[$key])) {
                $errors[$key] = 'Enter 0 to 9999999.999 BHD with up to three decimal places.';
            }
        }
        if (!$errors && isset($filters['min'], $filters['max'])
            && self::fils($filters['min']) > self::fils($filters['max'])) {
            $errors['max'] = 'Maximum price must be at least the minimum.';
        }
        $model = new Book($db);
        $languages = $model->languages();
        $categories = (new Category($db))->directory();
        $books = $errors ? [] : $model->available($condition, $category['id'] ?? null,
            limit: 13, offset: ($page - 1) * 12, filters: $filters);
        $user = Access::current();
        $saved = $user ? (new Favorite($db))->savedIds($user['id'], $books) : [];
        return Response::view('market/browse',
            compact('category', 'books', 'page', 'condition', 'filters', 'languages', 'categories', 'errors', 'saved'),
            $errors ? 422 : 200);
    }

    private static function fils(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount), 2, '');
        return (int) $whole * 1000 + (int) str_pad($fraction, 3, '0');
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
        $user = Access::current();
        $saved = $user ? (new Favorite($db))->savedIds($user['id'], [$book, ...$related]) : [];
        $contact = null;
        if ($user && !$book['is_sold'] && ($number = $books->sellerWhatsapp($id))) {
            $origin = rtrim(getenv('APP_URL') ?: 'http://localhost:8080', '/');
            $message = "Hello! Is “{$book['title']}” still available on BookLoop?\n"
                . "Price: BHD {$book['price']}\n$origin/books/$id";
            $contact = [
                'number' => $number,
                'url' => 'https://wa.me/' . substr($number, 1) . '?text=' . rawurlencode($message),
            ];
        }
        return Response::view('market/detail', compact('book', 'photos', 'related', 'saved', 'contact'));
    }
}
