<?php

declare(strict_types=1);

use BookLoop\Core\Csrf;
use BookLoop\Core\Database;
use BookLoop\Core\Request;
use BookLoop\Core\Session;
use BookLoop\Models\Admin;
use BookLoop\Models\User;

require dirname(__DIR__) . '/vendor/autoload.php';
if (PHP_SAPI !== 'cli' || getenv('DB_DATABASE') !== 'bookloop_test' || getenv('DB_USER') !== 'bookloop_books_test') {
    throw new RuntimeException('Dedicated test credentials required');
}
$db = Database::connect();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'bookloop_test') {
    throw new RuntimeException('Wrong database');
}
$model = new Admin($db);
if (($argv[1] ?? '') === 'worker') {
    $status = $model->setActive((int) $argv[2], $argv[3], '0');
    exit(match ($status) { 303 => 0, 403 => 1, default => 2 });
}

function verifyAdmin(bool $ok, string $label): void
{
    if (!$ok) {
        throw new RuntimeException("Failed: $label");
    }
    echo "PASS $label\n";
}

Session::start();
ob_start();
$router = require dirname(__DIR__) . '/routes/web.php';
$login = function (int $id) use ($db): void {
    $_SESSION = ['user_id' => $id, 'stamp' => (new User($db))->active($id)['stamp']];
};
$get = fn($path, $query = []) => $router->dispatch(new Request('GET', '/admin/' . $path, $query));
$write = function ($path, $method, $form = []) use ($router) {
    $fields = $form + ['_token' => Csrf::token()];
    if ($method !== 'POST') {
        $fields['_method'] = $method;
    }
    return $router->dispatch(new Request('POST', '/admin/' . $path, [], $fields));
};
$tag = bin2hex(random_bytes(8));
$users = [];
$before = $model->stats();
try {
    foreach (['admin', 'admin', 'user'] as $i => $role) {
        $db->prepare("INSERT INTO users(name,email,password_hash,role) VALUES (?,?,'disabled',?)")
            ->execute(["Member $tag $i", "$tag-$i@example.invalid", $role]);
        $users[] = (int) $db->lastInsertId();
    }
    [$admin, $second, $seller] = $users;
    verifyAdmin($get('dashboard')->status === 303, 'guest redirect');
    $login($seller);
    foreach (['dashboard', 'books', 'books/create', 'books/1/edit', 'users', 'users/1', 'categories'] as $path) {
        verifyAdmin($get($path)->status === 403, "member denied GET $path");
    }
    foreach (['POST books', 'PATCH books/1', 'DELETE books/1', 'PATCH books/1/status',
        'PATCH users/1/status', 'POST categories', 'PATCH categories/1', 'DELETE categories/1'] as $route) {
        [$method, $path] = explode(' ', $route);
        verifyAdmin($write($path, $method)->status === 403, "member denied $route");
    }
    $login($admin);
    $db->prepare('UPDATE users SET email_verification_required=1 WHERE id=?')->execute([$admin]);
    verifyAdmin(($get('dashboard')->headers['Location'] ?? '') === '/login' && !isset($_SESSION['user_id']),
        'admin session loses access when verification becomes required');
    verifyAdmin($model->setActive($admin, (string) $second, '0') === 403, 'pending admin cannot deactivate another admin');
    $db->prepare('UPDATE users SET email_verified_at=NOW() WHERE id=?')->execute([$admin]);
    $login($admin);
    verifyAdmin($write('categories', 'POST', ['_token' => 'bad'])->status === 403, 'CSRF');
    $category = ['name' => "Category $tag", 'slug' => "category-$tag", 'description' => '<sample>'];
    verifyAdmin($write('categories', 'POST', ['slug' => 'bad slug'] + $category)->status === 422, 'slug validation');
    verifyAdmin($write('categories', 'POST', $category)->status === 303, 'create category');
    verifyAdmin($write('categories', 'POST', $category)->status === 422, 'duplicate category');
    $lookup = $db->prepare('SELECT id FROM categories WHERE slug=?');
    $lookup->execute([$category['slug']]);
    $id = $lookup->fetchColumn();
    verifyAdmin($write("categories/$id", 'PATCH', ['name' => "Renamed $tag"] + $category)->status === 303
        && str_contains($get('categories')->body, "Renamed $tag"), 'edit category');
    $db->prepare("INSERT INTO books(seller_id,category_id,title,author,price,`condition`,language)
        VALUES (?,?,?,'Author',1.500,'used','English')")->execute([$seller, $id, "Book $tag"]);
    $book = $db->lastInsertId();
    $db->prepare("INSERT INTO book_images(book_id,image_path,is_primary) VALUES (?,'fixture.jpg',1)")->execute([$book]);
    $stats = $model->stats();
    verifyAdmin($stats['users'] === $before['users'] + 3 && $stats['active'] === $before['active'] + 3
        && $stats['books'] === $before['books'] + 1 && $stats['available'] === $before['available'] + 1
        && $stats['categories'] === $before['categories'] + 1 && $stats['used_books'] === $before['used_books'] + 1
        && $stats['new_books'] === $before['new_books'] && $stats['sold'] === $before['sold'], 'live statistics');
    $dashboard = $get('dashboard')->body;
    verifyAdmin(str_contains($dashboard, "Book $tag") && str_contains($dashboard, "Member $tag")
        && str_contains($dashboard, 'unverified'), 'recent activity and disclosure');
    verifyAdmin(str_contains($get('users', ['q' => "$tag-2@"])->body, "Member $tag 2")
        && !str_contains($get('users', ['q' => "$tag-2@"])->body, "Member $tag 1"), 'user search');
    verifyAdmin(str_contains($get("users/$seller")->body, "Book $tag"), 'user inventory');
    $off = ['is_active' => '0', 'confirm' => 'yes'];
    verifyAdmin($write("users/$admin/status", 'PATCH', $off)->status === 403, 'self protection');
    verifyAdmin($write("users/$seller/status", 'PATCH', ['is_active' => '0'])->status === 400, 'confirmation required');
    verifyAdmin($write("users/$seller/status", 'PATCH', $off)->status === 303
        && !$model->account((string) $seller)['is_active'], 'deactivate user');
    $filters = ['seller' => (string) $seller, 'category' => (string) $id, 'q' => $tag, 'condition' => 'used'];
    verifyAdmin(str_contains($get('books', $filters)->body, 'Inactive seller')
        && !str_contains($get('books', ['status' => 'sold'] + $filters)->body, "Book $tag"), 'moderation filters');
    verifyAdmin($write("users/$seller/status", 'PATCH', ['is_active' => '1'] + $off)->status === 303
        && $model->account((string) $seller)['is_active'], 'reactivate user');
    verifyAdmin(str_contains($get('books/create')->body, 'action="/admin/books"')
        && str_contains($get("books/$book/edit")->body, "action=\"/admin/books/$book\""), 'admin forms');
    $edit = ['title' => 'Revised', 'author' => 'Author', 'category_id' => (string) $id, 'price' => '2.000',
        'language' => 'English', 'condition' => 'new', 'seller_id' => $admin];
    verifyAdmin($write("books/$book", 'PATCH', $edit)->status === 303
        && $model->books(['seller' => $seller])[0]['title'] === 'Revised', 'edit without ownership transfer');
    foreach (['1', '0'] as $sold) {
        verifyAdmin($write("books/$book/status", 'PATCH', ['is_sold' => $sold])->status === 303
            && $model->stats()['sold'] === $before['sold'] + (int) $sold, "sold status $sold");
    }
    $confirm = ['confirm' => 'yes'];
    verifyAdmin($write("books/$book", 'DELETE', $confirm)->status === 303 && $model->stats()['books'] === $before['books'], 'soft delete');
    verifyAdmin($write("categories/$id", 'DELETE', $confirm)->status === 422, 'retained reference protected');
    $db->prepare('DELETE FROM book_images WHERE book_id=?')->execute([$book]);
    $db->prepare('DELETE FROM books WHERE id=?')->execute([$book]);
    verifyAdmin($write("categories/$id", 'DELETE', $confirm)->status === 303, 'delete unused category');

    $db->beginTransaction();
    $db->query("SELECT id FROM users WHERE role='admin' FOR UPDATE")->fetchAll();
    $workers = [];
    foreach ([[$admin, $second], [$second, $admin]] as [$actor, $target]) {
        $workers[] = proc_open([PHP_BINARY, __FILE__, 'worker', (string) $actor, (string) $target], [2 => STDERR], $pipes);
    }
    usleep(300000);
    $db->commit();
    $codes = array_map('proc_close', $workers);
    sort($codes);
    verifyAdmin($codes === [0, 1] && $model->account((string) $admin)['is_active']
        + $model->account((string) $second)['is_active'] === 1, 'simultaneous deactivation retains an admin');
} finally {
    if ($db->inTransaction()) $db->rollBack();
    foreach ($users as $user) {
        $db->prepare('DELETE FROM book_images WHERE book_id IN (SELECT id FROM books WHERE seller_id=?)')->execute([$user]);
        $db->prepare('DELETE FROM books WHERE seller_id=?')->execute([$user]);
        $db->prepare('DELETE FROM users WHERE id=?')->execute([$user]);
    }
    $db->prepare('DELETE FROM categories WHERE slug=?')->execute(["category-$tag"]);
    session_destroy();
    ob_end_flush();
}
