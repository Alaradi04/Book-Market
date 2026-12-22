<?php

declare(strict_types=1);

use BookLoop\Core\Csrf;
use BookLoop\Core\Database;
use BookLoop\Core\Request;
use BookLoop\Core\Session;
use BookLoop\Models\Book;
use BookLoop\Services\BookService;

require dirname(__DIR__) . '/vendor/autoload.php';
if (PHP_SAPI !== 'cli' || getenv('DB_DATABASE') !== 'bookloop_test' || getenv('DB_USER') !== 'bookloop_books_test') {
    throw new RuntimeException('Dedicated test credentials required');
}
$db = Database::connect();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'bookloop_test') {
    throw new RuntimeException('Wrong database');
}
function checkBook(bool $pass, string $label): void
{
    if (!$pass) {
        throw new RuntimeException("Failed: $label");
    }
    echo "PASS $label\n";
}

Session::start();
$router = require dirname(__DIR__) . '/routes/web.php';
$get = fn($path, $query = []) => $router->dispatch(new Request('GET', $path, $query));
$post = fn($path, $form) => $router->dispatch(new Request('POST', $path, [], $form + ['_token' => Csrf::token()]));
$service = new BookService($db);
$books = new Book($db);
$users = [];
try {
    foreach (['user', 'user', 'admin'] as $role) {
        $db->prepare("INSERT INTO users (name,email,password_hash,role) VALUES ('Fixture',?,'disabled',?)")
            ->execute([bin2hex(random_bytes(12)) . '@example.invalid', $role]);
        $users[] = (int) $db->lastInsertId();
    }
    [$owner, $other, $admin] = $users;
    $form = ['title' => '<Copy>', 'author' => 'Test', 'isbn' => '978-0-306-40615-7',
        'category_id' => (string) $db->query('SELECT MIN(id) FROM categories')->fetchColumn(),
        'condition' => 'used', 'price' => '1.125', 'language' => 'English', 'seller_id' => $other];
    checkBook($get('/my-books')->status === 303, 'guest redirect');
    $signIn = function (int $id) use ($db): void {
        $_SESSION['user_id'] = $id;
        $_SESSION['stamp'] = (new BookLoop\Models\User($db))->active($id)['stamp'];
    };
    $signIn($owner);
    checkBook(str_contains($get('/my-books/create')->body, 'multipart/form-data'), 'upload form');
    checkBook($post('/my-books', $form)->status === 422, 'photo required on POST');
    checkBook($service->change($owner, null, 'save', $form)['status'] === 422, 'photo required');
    $create = fn($values) => $service->change($owner, null, 'save', $values, ['fixture.jpg']);
    $id = $create($form)['id'];
    $book = $books->find($id);
    checkBook($book['seller_id'] === $owner && $book['isbn'] === '9780306406157' && $book['price'] === '1.125', 'owner, ISBN and BHD');
    checkBook(!$book['whatsapp_enabled'] && $book['whatsapp_number'] === null, 'contact defaults off');
    $profileMode = ['whatsapp_mode' => 'profile'];
    $custom = ['whatsapp_mode' => 'custom', 'whatsapp_number' => '1234 5678'];
    checkBook($create($custom + $form)['status'] === 422, 'profile sharing required');
    $accounts = new BookLoop\Models\User($db);
    $accounts->updateWhatsapp($owner, '+12025550123', true);
    $second = $create($profileMode + $form)['id'];
    checkBook($second !== $id, 'duplicate copies');
    checkBook($books->find($second)['whatsapp_enabled'] && $books->find($second)['whatsapp_number'] === null,
        'profile mode stores no copy of number');
    $path = '/my-books/' . $id;
    $edit = ['_method' => 'PATCH'] + $form;
    checkBook($get($path . '/edit')->status === 200, 'edit form');
    checkBook($post($path, $custom + $edit)->status === 303
        && str_contains($get($path . '/edit')->body, 'value="+97312345678"'), 'custom number saved and restored');
    checkBook($post($path, ['whatsapp_number' => 'bad'] + $custom + $edit)->status === 422
        && $post($path, ['whatsapp_mode' => ['bad']] + $edit)->status === 422
        && $books->find($id)['whatsapp_number'] === '+97312345678', 'reject invalid modes and numbers');
    $accounts->updateWhatsapp($owner, '+12025550123', false);
    checkBook($post($path, $custom + $edit)->status === 303 && $post($path, $profileMode + $edit)->status === 422,
        'paused settings preserved');
    checkBook($post($path, ['whatsapp_mode' => 'off'] + $edit)->status === 303
        && !$books->find($id)['whatsapp_enabled'] && $books->find($id)['whatsapp_number'] === null, 'off clears override');
    $accounts->updateWhatsapp($owner, '+12025550123', true);
    $post($path, $custom + $edit);
    checkBook($post($path, $profileMode + $edit)->status === 303 && $books->find($id)['whatsapp_number'] === null,
        'profile mode clears override');
    $post($path, $custom + $edit);
    checkBook($post($path, ['_token' => 'bad'] + $edit)->status === 403, 'CSRF');
    foreach (['price' => '-1', 'condition' => 'bad', 'category_id' => '0', 'isbn' => '9780306406158',
        'publication_year' => '9999', 'title' => '', 'author' => [], 'language' => ''] as $key => $bad) {
        $response = $post($path, [$key => $bad] + $edit);
        checkBook($response->status === 422 && str_contains($response->body, $key . '-error'), "invalid $key");
    }
    checkBook($post($path, ['price' => '0.1234'] + $edit)->status === 422, 'price scale');
    checkBook($post($path, ['price' => '0', 'isbn' => '0-8044-2957-x'] + $edit)->status === 303
        && $books->find($id)['isbn'] === '080442957X', 'ISBN-10 edit');
    $sold = ['_method' => 'PATCH', 'is_sold' => '1'];
    $delete = ['_method' => 'DELETE', 'confirm' => 'yes'];
    $signIn($other);
    checkBook(str_contains($get('/dashboard')->body, 'Your shelf is empty'), 'dashboard isolation');
    checkBook($get($path . '/edit')->status === 403 && $post($path, $edit)->status === 403
        && $post($path . '/status', $sold)->status === 403 && $post($path, $delete)->status === 403, 'non-owner blocked');
    $signIn($admin);
    checkBook(!str_contains($get($path . '/edit')->body, 'whatsapp_mode')
        && !str_contains($get($path . '/edit')->body, '+97312345678')
        && $post($path, ['whatsapp_mode' => 'off', 'price' => '0'] + $edit)->status === 303
        && $books->find($id)['whatsapp_number'] === '+97312345678', 'moderation preserves seller contact');
    checkBook($post($path . '/status', $sold)->status === 303 && $books->find($id)['sold_at'] !== null, 'admin marks sold');
    $signIn($owner);
    checkBook($books->totals($owner) === ['total' => 2, 'available' => 1, 'sold' => 1]
        && substr_count($get('/dashboard')->body, '<article') === 2, 'available and sold dashboard');
    $inventory = $get('/my-books', ['status' => 'sold']);
    checkBook($inventory->status === 200 && str_contains($inventory->body, '&lt;Copy&gt;')
        && str_contains($inventory->body, 'BHD 0.000'), 'sold inventory');
    checkBook($post($path . '/status', ['is_sold' => '0'] + $sold)->status === 303
        && $books->find($id)['sold_at'] === null, 'relisted');
    checkBook($post($path, ['_method' => 'DELETE'])->status === 400, 'confirmation required');
    checkBook($post($path, $delete)->status === 303 && $get($path . '/edit')->status === 404, 'deleted hidden');
    $probe = $db->prepare('SELECT deleted_at FROM books WHERE id=?');
    $probe->execute([$id]);
    checkBook((bool) $probe->fetchColumn(), 'soft deletion retained');
    checkBook($books->totals($owner)['total'] === 1, 'dashboard hides deleted copies');
    for ($i = 0; $i < 12; $i++) {
        $create($form);
    }
    $first = $get('/my-books', ['status' => 'available']);
    checkBook(substr_count($get('/dashboard')->body, '<article') === 4, 'four recent copies');
    $second = $get('/my-books', ['status' => 'available', 'page' => '2']);
    checkBook(substr_count($first->body, '<article') === 12
        && substr_count($second->body, '<article') === 1, 'inventory pagination');
    $db->prepare('UPDATE users SET is_active=0 WHERE id=?')->execute([$owner]);
    checkBook($create($form)['status'] === 403, 'inactive seller blocked');
} finally {
    foreach ($users as $user) {
        $db->prepare('DELETE FROM book_images WHERE book_id IN (SELECT id FROM books WHERE seller_id=?)')->execute([$user]);
        $db->prepare('DELETE FROM books WHERE seller_id=?')->execute([$user]);
        $db->prepare('DELETE FROM users WHERE id=?')->execute([$user]);
    }
    session_destroy();
}
