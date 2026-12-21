<?php

declare(strict_types=1);

use BookLoop\Core\Csrf;
use BookLoop\Core\Database;
use BookLoop\Core\Request;
use BookLoop\Core\Session;
use BookLoop\Models\User;

require dirname(__DIR__) . '/vendor/autoload.php';
if (PHP_SAPI !== 'cli' || getenv('DB_DATABASE') !== 'bookloop_test' || getenv('DB_USER') !== 'bookloop_books_test') {
    throw new RuntimeException('Dedicated test credentials required');
}
$db = Database::connect();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'bookloop_test') {
    throw new RuntimeException('Wrong database');
}

function verifyFavorite(bool $ok, string $label): void
{
    if (!$ok) {
        throw new RuntimeException("Failed: $label");
    }
    echo "PASS $label\n";
}

Session::start();
$router = require dirname(__DIR__) . '/routes/web.php';
$get = fn($path, $query = []) => $router->dispatch(new Request('GET', $path, $query));
$post = fn($id, $fields = []) => $router->dispatch(new Request('POST', "/favorites/$id", [],
    $fields + ['_token' => Csrf::token()]));
$login = function ($id) use ($db): void {
    $_SESSION = ['user_id' => $id, 'stamp' => (new User($db))->active($id)['stamp']];
};
$users = [];
try {
    foreach (['seller', 'reader', 'second'] as $name) {
        $db->prepare("INSERT INTO users(name,email,password_hash) VALUES (?,?,'disabled')")
            ->execute([$name, bin2hex(random_bytes(10)) . '@example.invalid']);
        $users[] = (int) $db->lastInsertId();
    }
    [$seller, $reader, $second] = $users;
    $category = $db->query('SELECT MIN(id) FROM categories')->fetchColumn();
    $add = function (string $title) use ($db, $seller, $category): string {
        $db->prepare("INSERT INTO books(seller_id,category_id,title,author,price,`condition`,language)
            VALUES (?,?,?,'Fixture',1.250,'used','English')")->execute([$seller, $category, $title]);
        return $db->lastInsertId();
    };
    $id = $add('Saved <copy>');
    $detail = "/books/$id";
    $delete = ['_method' => 'DELETE'];
    verifyFavorite($get('/favorites')->status === 303 && $post($id)->status === 303, 'guest protection');
    verifyFavorite(!str_contains($get($detail)->body, 'Save to favorites'), 'guest controls hidden');
    $login($reader);
    verifyFavorite(str_contains($get('/favorites')->body, 'No saved books'), 'empty list');
    verifyFavorite($get("/favorites/$id")->status === 405, 'GET cannot write');
    verifyFavorite($post($id, ['_token' => 'bad'])->status === 403, 'invalid token');
    $url = '/books?q=Saved&min=1.25&page=1';
    verifyFavorite($post($id, ['user_id' => $second, 'return' => $url])->headers['Location'] === $url, 'restore search');
    verifyFavorite($post($id, ['return' => '//example.invalid'])->headers['Location'] === '/favorites', 'external redirect rejected');
    $body = $get('/favorites')->body;
    verifyFavorite(substr_count($body, '<article') === 1 && str_contains($body, 'Saved &lt;copy&gt;'), 'duplicates prevented');
    foreach (['/', '/books', $detail] as $route) {
        verifyFavorite(str_contains($get($route)->body, 'Remove from favorites'), "saved heart $route");
    }
    $login($second);
    verifyFavorite(str_contains($get('/favorites')->body, 'No saved books'), 'account isolation');
    $post($id, $delete + ['user_id' => $reader]);
    $login($reader);
    verifyFavorite(str_contains($get('/favorites')->body, '<article'), 'foreign removal prevented');
    $db->prepare('UPDATE books SET is_sold=1,sold_at=NOW() WHERE id=?')->execute([$id]);
    verifyFavorite(str_contains($get('/favorites')->body, '>Sold<'), 'sold badge');
    verifyFavorite($post($id, $delete)->status === 303 && !str_contains($get('/favorites')->body, '<article'), 'sold removal');
    $post($id);
    $db->prepare('UPDATE users SET is_active=0 WHERE id=?')->execute([$seller]);
    verifyFavorite($post($id)->status === 404 && !str_contains($get('/favorites')->body, '<article'), 'inactive seller hidden');
    $db->prepare('UPDATE users SET is_active=1 WHERE id=?')->execute([$seller]);
    verifyFavorite(str_contains($get('/favorites')->body, '<article'), 'reactivated seller restored');
    $db->prepare('UPDATE books SET deleted_at=NOW() WHERE id=?')->execute([$id]);
    verifyFavorite($post($id)->status === 404 && !str_contains($get('/favorites')->body, '<article'), 'deleted copy hidden');
    for ($i = 0; $i < 13; $i++) {
        $post($add("Favorite $i"));
    }
    verifyFavorite(substr_count($get('/favorites')->body, '<article') === 12
        && substr_count($get('/favorites', ['page' => '2'])->body, '<article') === 1, 'pagination');
    verifyFavorite($get('/favorites', ['page' => '0'])->status === 400, 'invalid page');
} finally {
    foreach ($users as $user) {
        $db->prepare('DELETE FROM favorites WHERE user_id=?')->execute([$user]);
    }
    foreach ($users as $user) {
        $db->prepare('DELETE FROM books WHERE seller_id=?')->execute([$user]);
        $db->prepare('DELETE FROM users WHERE id=?')->execute([$user]);
    }
    session_destroy();
}
