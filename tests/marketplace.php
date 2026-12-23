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

BookLoop\Core\Session::start();
ob_start();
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
        '9780306406157', 'Sign in to contact the seller', 'Related title', 'data-thumbnail'] as $expected) {
        verifyPage(str_contains($detail->body, $expected), "detail $expected");
    }
    verifyPage(!preg_match('/example.invalid|hidden-hash|Sold copy|Deleted copy|Inactive copy/', $detail->body)
        && !str_contains($detail->body, 'href="/books/' . $id . '"'), 'privacy and related exclusions');
    verifyPage(str_contains($get('/books/' . $sold)->body, 'Sold copy'), 'direct sold link');
    verifyPage($get('/books/' . $inactive)->status === 404 && $get('/books/' . $deleted)->status === 404,
        'hidden detail links');
    $accounts = new BookLoop\Models\User($db);
    $accounts->updateWhatsapp((int) $users[0], '+12025550123', true);
    $enable = $db->prepare("UPDATE books SET whatsapp_enabled=1, whatsapp_number='+12025550124' WHERE id=?");
    $enable->execute([$id]);
    $enable->execute([$sold]);
    $private = static fn(string $html) => !preg_match('~wa\.me|1202555012[34]~', $html);
    verifyPage($private($get('/books/' . $id)->body), 'guest cannot receive opted-in contact');
    $accounts->create('Buyer', "$tag-buyer@example.invalid", 'disabled');
    $users[] = $db->lastInsertId();
    $buyer = $accounts->active((int) end($users));
    $buyerSession = ['user_id' => $buyer['id'], 'stamp' => $buyer['stamp']];
    $_SESSION = $buyerSession;
    $pendingDetail = $get('/books/' . $id);
    verifyPage($pendingDetail->status === 200 && $private($pendingDetail->body)
        && str_contains($pendingDetail->body, 'Sign in to contact') && !isset($_SESSION['user_id']),
        'pending account cannot see contact even with a matching session stamp');
    $db->prepare('UPDATE users SET email_verified_at=NOW() WHERE id=?')->execute([$buyer['id']]);
    $buyer = $accounts->active($buyer['id']);
    $_SESSION = ['user_id' => $buyer['id'], 'stamp' => $buyer['stamp']];
    $html = $get('/books/' . $id)->body;
    verifyPage(str_contains($html, '+12025550124') && str_contains($html, 'https://wa.me/12025550124?text=')
        && !str_contains($html, '12025550123'), 'custom contact takes priority');
    verifyPage(str_contains($html, rawurlencode('Title <test>')) && str_contains($html, rawurlencode('BHD 1.250'))
        && str_contains($html, rawurlencode('http://localhost:8080/books/' . $id)), 'encoded draft and listing URL');
    verifyPage($private($get('/books/' . $sold)->body), 'sold contact hidden');
    verifyPage($private($get('/books/' . $other)->body), 'disabled listing hides profile number');
    $accounts->updateWhatsapp((int) $users[0], '+12025550123', false);
    verifyPage($private($get('/books/' . $id)->body), 'profile switch pauses custom contact');
    $db->prepare('UPDATE books SET whatsapp_number=NULL WHERE id=?')->execute([$id]);
    $accounts->updateWhatsapp((int) $users[0], '+12025550123', true);
    verifyPage(str_contains($get('/books/' . $id)->body, 'https://wa.me/12025550123?text='), 'profile fallback');
    $accounts->updateWhatsapp((int) $users[0], null, true);
    verifyPage($private($get('/books/' . $id)->body), 'missing number hides contact');
    $_SESSION = [];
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
    $criteria = ['q' => '978-0 306-40615-7', 'category' => $slug, 'condition' => 'used',
        'language' => 'English', 'min' => '1.25', 'max' => '1.250', 'sort' => 'price_desc'];
    $results = $get('/books', $criteria);
    verifyPage(substr_count($results->body, '<article') === 12, 'combined inclusive filters');
    verifyPage(str_contains(html_entity_decode($results->body), http_build_query($criteria + ['page' => 2])),
        'bookmark retains all criteria');
    $second = $get('/books', $criteria + ['page' => '2']);
    verifyPage(substr_count($second->body, '<article') === 1 && str_contains($second->body, 'Related title'),
        'ISBN duplicates and stable price ties');

    $a = $add('مكتبة 100%');
    $b = $add('مكتبة 100%');
    $update = $db->prepare("UPDATE books SET price=?, language='Arabic', author='Demo Writer' WHERE id=?");
    $update->execute(['2.555', $a]);
    $update->execute(['0', $b]);
    $ids = function (array $params) use ($get, $slug): array {
        $response = $get('/books', $params + ['category' => $slug]);
        if ($response->status !== 200) {
            throw new RuntimeException('Expected successful search');
        }
        preg_match_all('#href="/books/([0-9]+)"#', $response->body, $matches);
        return $matches[1];
    };
    verifyPage($ids(['q' => 'مكتبة']) === [$b, $a], 'identical Arabic titles');
    verifyPage($ids(['q' => 'writer']) === [$b, $a], 'partial author');
    verifyPage($ids(['q' => '%']) === [$b, $a] && !$ids(['q' => '_']), 'literal wildcards');
    verifyPage($ids(['language' => 'Arabic']) === [$b, $a], 'language');
    verifyPage($ids(['max' => '0']) === [$b], 'zero price bound');
    verifyPage($ids(['min' => '2.555']) === [$a] && !$ids(['min' => '2.556']), 'one fils boundary');
    foreach (['newest' => [$b, $a], 'oldest' => [$a, $b], 'price_asc' => [$b, $a], 'price_desc' => [$a, $b]] as $sort => $expected) {
        verifyPage($ids(['language' => 'Arabic', 'sort' => $sort]) === $expected, $sort);
    }
    verifyPage(!$ids(['q' => 'Sold copy']) && !$ids(['q' => 'Inactive copy']) && !$ids(['q' => 'Deleted copy']),
        'search visibility');
    verifyPage($get('/books', ['sort' => 'unknown'])->status === 400 && $get('/books', ['q' => []])->status === 400,
        'unknown sort and malformed search');
    verifyPage($get('/books', ['min' => '2', 'max' => '1.999'])->status === 422
        && $get('/books', ['min' => '-1'])->status === 422
        && $get('/books', ['max' => '1.0001'])->status === 422, 'invalid ranges');
    verifyPage(str_contains($get('/books', ['q' => '<absent>'])->body, '&lt;absent&gt;'), 'escaped search');
} finally {
    foreach ($users as $user) {
        $db->prepare('DELETE FROM book_images WHERE book_id IN (SELECT id FROM books WHERE seller_id=?)')->execute([$user]);
        $db->prepare('DELETE FROM books WHERE seller_id=?')->execute([$user]);
        $db->prepare('DELETE FROM users WHERE id=?')->execute([$user]);
    }
    if ($category) {
        $db->prepare('DELETE FROM categories WHERE id=?')->execute([$category]);
    }
    session_destroy();
    ob_end_flush();
}
