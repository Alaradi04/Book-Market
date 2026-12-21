<?php

declare(strict_types=1);

use BookLoop\Core\Database;
use BookLoop\Models\BookImage;
use BookLoop\Services\ImageService;
use BookLoop\Services\BookService;

require dirname(__DIR__) . '/vendor/autoload.php';
if (PHP_SAPI !== 'cli' || getenv('DB_DATABASE') !== 'bookloop_test' || getenv('DB_USER') !== 'bookloop_books_test') {
    throw new RuntimeException('Test environment required');
}
$db = Database::connect();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'bookloop_test') {
    throw new RuntimeException('Test database required');
}

// Two independent PHP processes exercise the actual service and InnoDB locks.
if (($argv[1] ?? '') === 'cover-worker') {
    $book = (new BookLoop\Models\Book($db))->find($argv[2]);
    $input = array_map('strval', $book);
    $input['primary'] = 'saved-' . $argv[3];
    $result = (new BookService($db))->change($book['seller_id'], $argv[2], 'save', $input);
    exit($result['status'] === 303 ? 0 : 1);
}

function expectPhoto(bool $ok, string $label): void
{
    if (!$ok) {
        throw new RuntimeException("Failed: $label");
    }
    echo "PASS $label\n";
}

// Real HTTP multipart requests exercise PHP upload handling and session cookies.
function visit(string $path, ?array $form = null, array $photos = [], string $fieldName = 'photos'): array
{
    static $cookie = '';
    $headers = ["Cookie: $cookie"];
    $body = '';
    if ($form !== null) {
        $boundary = bin2hex(random_bytes(16));
        $headers[] = "Content-Type: multipart/form-data; boundary=$boundary";
        foreach ($form as $field => $value) {
            $body .= "--$boundary\r\nContent-Disposition: form-data; name=\"$field\"\r\n\r\n$value\r\n";
        }
        foreach ($photos as $bytes) {
            $body .= "--$boundary\r\nContent-Disposition: form-data; name=\"{$fieldName}[]\"; filename=\"test.jpg\"\r\n"
                . "Content-Type: image/jpeg\r\n\r\n$bytes\r\n";
        }
        $body .= "--$boundary--\r\n";
    }
    $context = stream_context_create(['http' => [
        'method' => $form === null ? 'GET' : 'POST', 'header' => $headers,
        'content' => $body, 'follow_location' => 0, 'ignore_errors' => true, 'timeout' => 15,
    ]]);
    $result = file_get_contents('http://127.0.0.1:18765' . $path, false, $context);
    foreach ($http_response_header as $line) {
        if (preg_match('/^Set-Cookie: (bookloop=[^;]+)/i', $line, $match)) {
            $cookie = $match[1];
        }
    }
    return [(int) substr($http_response_header[0], 9, 3), $result, $http_response_header];
}

function formToken(string $path): string
{
    [, $html] = visit($path);
    if (!preg_match('/name="_token" value="([0-9a-f]{64})"/', $html, $match)) {
        throw new RuntimeException('Missing CSRF token');
    }
    return $match[1];
}

$photos = [];
$canvas = imagecreatetruecolor(48, 64);
foreach (['imagejpeg', 'imagepng', 'imagewebp'] as $encode) {
    ob_start();
    $encode($canvas);
    $photos[] = ob_get_clean() . 'test-metadata-marker';
}
$dir = ImageService::DIRECTORY;
if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
}
if (glob($dir . '*')) {
    throw new RuntimeException('An empty temporary upload volume is required');
}
$files = fn() => glob($dir . '*.webp');
$server = proc_open([PHP_BINARY, '-S', '127.0.0.1:18765', 'public/index.php'], [2 => STDERR], $pipes);
$email = bin2hex(random_bytes(12)) . '@example.invalid';
$password = bin2hex(random_bytes(16));
$owner = null;
try {
    usleep(350000);
    $db->prepare("INSERT INTO users(name,email,password_hash) VALUES ('Photo test',?,?)")
        ->execute([$email, password_hash($password, PASSWORD_DEFAULT)]);
    $owner = $db->lastInsertId();
    [$status, , $headers] = visit('/login');
    $headers = strtolower(implode("\n", $headers));
    expectPhoto($status === 200 && str_contains($headers, 'httponly') && str_contains($headers, 'samesite=lax'), 'session cookie flags');
    expectPhoto(str_contains($headers, "frame-ancestors 'none'") && str_contains($headers, "form-action 'self'")
        && str_contains($headers, "img-src 'self' blob:") && str_contains($headers, 'x-content-type-options: nosniff'),
        'page security headers and preview support');
    expectPhoto(str_contains($headers, 'no-store') && !str_contains($headers, 'x-powered-by:'), 'private responses');
    $login = ['_token' => formToken('/login'), 'email' => $email, 'password' => $password];
    expectPhoto(visit('/login', $login)[0] === 303, 'HTTP login');
    mkdir(ImageService::PROFILES, 0755, true);
    $profile = ['_token' => formToken('/profile'), '_method' => 'PATCH', 'name' => 'Account', 'email' => $email];
    expectPhoto(visit('/profile', $profile, ['invalid'], 'avatar')[0] === 422, 'invalid avatar');
    expectPhoto(visit('/profile', $profile, $photos, 'avatar')[0] === 422, 'single avatar only');
    expectPhoto(visit('/profile', $profile, [$photos[1]], 'avatar')[0] === 303, 'avatar upload');
    [$code, $avatar] = visit('/profile/avatar');
    expectPhoto($code === 200 && imagecreatefromstring($avatar) && !str_contains($avatar, 'test-metadata-marker'), 'private avatar response');
    $firstAvatar = glob(ImageService::PROFILES . '*.webp')[0];
    expectPhoto(visit('/profile', $profile, [$photos[2]], 'avatar')[0] === 303
        && !file_exists($firstAvatar) && count(glob(ImageService::PROFILES . '*.webp')) === 1, 'avatar replacement');
    $form = ['_token' => formToken('/my-books/create'), 'title' => 'Fixture', 'author' => 'Test',
        'condition' => 'new', 'language' => 'English', 'price' => '1.500',
        'category_id' => $db->query('SELECT MIN(id) FROM categories')->fetchColumn()];
    foreach ([
        'spoofed file' => [$photos[0], 'invalid'],
        'broken image' => [substr($photos[1], 0, 32)],
        'oversized file' => [str_repeat('a', 5242881)],
        'six images' => [...$photos, ...$photos],
    ] as $label => $bad) {
        expectPhoto(visit('/my-books', $form, $bad)[0] === 422 && !$files(), $label);
    }
    expectPhoto(visit('/my-books', ['primary' => 'new-4'] + $form, $photos)[0] === 422 && !$files(), 'rollback cleanup');
    expectPhoto(visit('/my-books', $form, $photos)[0] === 303 && count($files()) === 3, 'publish three formats');
    $query = $db->prepare('SELECT id FROM books WHERE seller_id=?');
    $query->execute([$owner]);
    $id = (string) $query->fetchColumn();
    $path = '/my-books/' . $id;
    $images = new BookImage($db);
    $rows = $images->gallery($id);
    expectPhoto(count($rows) === 3 && $rows[0]['is_primary'] === 1, 'first primary');
    foreach ($rows as $row) {
        [$status, $bytes, $headers] = visit('/images/' . $row['id']);
        expectPhoto($status === 200 && in_array('Content-Type: image/webp', $headers)
            && !str_contains($bytes, 'test-metadata-marker') && imagecreatefromstring($bytes), 'clean WebP response');
    }
    $edit = ['_method' => 'PATCH'] + $form;
    expectPhoto(visit($path, ['primary' => 'saved-' . $rows[1]['id']] + $edit)[0] === 303
        && $images->gallery($id)[1]['is_primary'] === 1, 'change cover');
    $db->beginTransaction();
    (new BookLoop\Models\Book($db))->find($id, true);
    $workers = [];
    foreach ([$rows[0], $rows[2]] as $row) {
        $workers[] = proc_open([PHP_BINARY, __FILE__, 'cover-worker', $id, (string) $row['id']], [2 => STDERR], $pipes);
    }
    usleep(300000);
    $db->commit();
    $codes = array_map('proc_close', $workers);
    expectPhoto($codes === [0, 0] && array_sum(array_column($images->gallery($id), 'is_primary')) === 1,
        'concurrent cover edits retain one primary');
    expectPhoto(visit($path, ['remove[]' => '0'] + $edit)[0] === 422, 'foreign image rejected');
    expectPhoto(visit($path, $edit, $photos)[0] === 422 && count($files()) === 3, 'combined limit');
    $replace = ['remove[]' => $rows[1]['id'], 'primary' => 'new-0'] + $edit;
    expectPhoto(visit($path, $replace, [$photos[0]])[0] === 303 && count($files()) === 3
        && !ImageService::path($rows[1]['image_path']), 'replacement and cleanup');
    $remove = [];
    foreach ($images->gallery($id) as $i => $row) {
        $remove["remove[$i]"] = $row['id'];
    }
    expectPhoto(visit($path, $remove + $edit)[0] === 422 && count($images->gallery($id)) === 3, 'last photo protected');
    expectPhoto(ImageService::path('../composer.json') === null, 'path containment');
    $last = $images->gallery($id);
    ImageService::remove([$last[2]['image_path']]);
    [$code, , $headers] = visit('/images/' . $last[2]['id']);
    expectPhoto($code === 302 && in_array('Location: /assets/placeholder.svg', $headers), 'missing file fallback');
    $db->prepare('UPDATE books SET deleted_at=NOW() WHERE id=?')->execute([$id]);
    expectPhoto(visit('/images/' . $rows[0]['id'])[0] === 404, 'deleted copy hidden');
    $db->prepare('UPDATE books SET deleted_at=NULL WHERE id=?')->execute([$id]);
    $db->prepare("UPDATE users SET role='admin' WHERE id=?")->execute([$owner]);
    [$status, , $headers] = visit('/admin/books', ['seller_id' => '0'] + $form, [$photos[0]]);
    $query->execute([$owner]);
    expectPhoto($status === 303 && in_array('Location: /admin/books', $headers)
        && count($query->fetchAll()) === 2, 'admin publishes with own seller identity');
    $db->prepare('UPDATE users SET is_active=0 WHERE id=?')->execute([$owner]);
    expectPhoto(visit('/images/' . $rows[0]['id'])[0] === 404, 'inactive seller hidden');
} finally {
    proc_terminate($server);
    proc_close($server);
    if ($owner) {
        $db->prepare('DELETE FROM book_images WHERE book_id IN (SELECT id FROM books WHERE seller_id=?)')->execute([$owner]);
        $db->prepare('DELETE FROM books WHERE seller_id=?')->execute([$owner]);
        $db->prepare('DELETE FROM users WHERE id=?')->execute([$owner]);
    }
}
