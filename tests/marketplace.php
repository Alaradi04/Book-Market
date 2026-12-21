<?php

declare(strict_types=1);

use BookLoop\Core\Database;
use BookLoop\Core\Request;
use BookLoop\Models\Category;

require dirname(__DIR__) . '/vendor/autoload.php';
if (PHP_SAPI !== 'cli' || getenv('DB_DATABASE') !== 'bookloop_test' || getenv('DB_USER') !== 'bookloop_books_test') {
    throw new RuntimeException('Dedicated test credentials required');
}
$db = Database::connect();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'bookloop_test') {
    throw new RuntimeException('Wrong database');
}

function verifyPage(bool $ok, string $label): void
{
    if (!$ok) {
        throw new RuntimeException("Failed: $label");
    }
    echo "PASS $label\n";
}

$router = require dirname(__DIR__) . '/routes/web.php';
$get = fn($path, $query = []) => $router->dispatch(new Request('GET', $path, $query));
$tag = bin2hex(random_bytes(8));
$slug = "fixture-$tag";
$users = [];
$category = null;
try {
    $db->prepare('INSERT INTO categories(name,slug) VALUES (?,?)')->execute([$tag, $slug]);
    $category = $db->lastInsertId();
    foreach ([1, 0] as $active) {
        $db->prepare('INSERT INTO users(name,email,password_hash,is_active) VALUES (?,?,?,?)')
            ->execute(['Seller <test>', "$tag-$active@example.invalid", 'hidden-hash', $active]);
        $users[] = $db->lastInsertId();
    }
    $path = '/categories/' . $slug;
    verifyPage(str_contains($get($path)->body, 'No available copies'), 'empty category');
    $add = function (string $name, string $condition = 'used', int $seller = 0) use ($db, $users, $category): string {
        $db->prepare("INSERT INTO books(seller_id,category_id,title,author,`condition`,language,price,publisher,publication_year,description,isbn)
            VALUES (?,?,?,'Author',?,'English',1.25,'Press',2020,'<sample>','9780306406157')")
            ->execute([$users[$seller], $category, $name, $condition]);
        return $db->lastInsertId();
    };
    $inactive = $add('Inactive copy', 'used', 1);
    $deleted = $add('Deleted copy');
    $sold = $add('Sold copy');
    $db->prepare('UPDATE books SET deleted_at=NOW() WHERE id=?')->execute([$deleted]);
    $db->prepare('UPDATE books SET is_sold=1,sold_at=NOW() WHERE id=?')->execute([$sold]);
    $other = $add('Related title');
    $id = $add('Title <test>', 'new');
    $images = [];
    foreach ([0, 1] as $primary) {
        $db->prepare('INSERT INTO book_images(book_id,image_path,is_primary) VALUES (?,?,?)')
            ->execute([$id, 'fixture.jpg', $primary]);
        $images[] = $db->lastInsertId();
    }
    foreach (['/', '/books', $path] as $route) {
        $page = $get($route);
        verifyPage($page->status === 200 && str_contains($page->body, 'Title &lt;test&gt;')
            && !preg_match('/(Inactive|Deleted|Sold) copy/', $page->body), "visibility $route");
        verifyPage(str_contains($page->body, '/images/' . $images[1] . '"')
            && !str_contains($page->body, '/images/' . $images[0] . '"'), "primary only $route");
    }
    $directory = array_column((new Category($db))->directory(), 'available', 'slug');
    verifyPage($directory[$slug] === 2 && str_contains($get('/categories')->body, $slug), 'category totals');
    $detail = $get('/books/' . $id);
    foreach (['BHD 1.250', 'Seller &lt;test&gt;', '&lt;sample&gt;', 'Press', '2020', 'English',
        '9780306406157', 'Contact Seller unavailable', 'Related title', 'data-thumbnail'] as $expected) {
        verifyPage(str_contains($detail->body, $expected), "detail $expected");
    }
    verifyPage(!preg_match('/example.invalid|hidden-hash|Sold copy|Deleted copy|Inactive copy/', $detail->body)
        && !str_contains($detail->body, 'href="/books/' . $id . '"'), 'privacy and related exclusions');
    verifyPage(str_contains($get('/books/' . $sold)->body, 'Sold copy'), 'direct sold link');
    verifyPage($get('/books/' . $inactive)->status === 404 && $get('/books/' . $deleted)->status === 404,
        'hidden detail links');
    verifyPage($get('/categories/no-such-' . $tag)->status === 404, 'missing category');
    verifyPage($get($path, ['condition' => 'invalid'])->status === 400 && $get($path, ['page' => 0])->status === 400,
        'invalid query');
    verifyPage(!str_contains($get($path, ['condition' => 'new'])->body, 'Related title'), 'condition');
    for ($i = 0; $i < 12; $i++) {
        $add("Copy $i");
    }
    $first = $get($path, ['condition' => 'used']);
    $next = $get($path, ['condition' => 'used', 'page' => '2']);
    verifyPage(substr_count($first->body, '<article') === 12 && str_contains($first->body, 'condition=used&amp;page=2')
        && substr_count($next->body, '<article') === 1 && str_contains($next->body, 'Related title'), 'stable paging');
} finally {
    foreach ($users as $user) {
        $db->prepare('DELETE FROM book_images WHERE book_id IN (SELECT id FROM books WHERE seller_id=?)')->execute([$user]);
        $db->prepare('DELETE FROM books WHERE seller_id=?')->execute([$user]);
        $db->prepare('DELETE FROM users WHERE id=?')->execute([$user]);
    }
    if ($category) {
        $db->prepare('DELETE FROM categories WHERE id=?')->execute([$category]);
    }
}
