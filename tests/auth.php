<?php

declare(strict_types=1);

use BookLoop\Core\Csrf;
use BookLoop\Core\Database;
use BookLoop\Core\Request;
use BookLoop\Core\Session;

require dirname(__DIR__) . '/vendor/autoload.php';
if (PHP_SAPI !== 'cli' || getenv('DB_DATABASE') !== 'bookloop_test' || getenv('DB_USER') !== 'bookloop_auth_test') {
    throw new RuntimeException('Dedicated test credentials required');
}
$db = Database::connect();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'bookloop_test') {
    throw new RuntimeException('Wrong database');
}
Session::start();
ob_start();
$_SERVER['REMOTE_ADDR'] = 'test-' . bin2hex(random_bytes(8));
$router = require dirname(__DIR__) . '/routes/web.php';
$get = fn($path) => $router->dispatch(new Request('GET', $path));
$post = fn($path, $form) => $router->dispatch(new Request('POST', $path, [], $form + ['_token' => Csrf::token()]));
function verify(bool $ok, string $label): void
{
    if (!$ok) {
        throw new RuntimeException('Failed: ' . $label);
    }
    echo "PASS $label\n";
}

$email = bin2hex(random_bytes(10)) . '@example.invalid';
$password = bin2hex(random_bytes(12));
$form = ['name' => '<Test>', 'email' => $email, 'password' => $password, 'confirmation' => $password, 'role' => 'admin'];
try {
    verify($get('/dashboard')->headers['Location'] === '/login', 'guest redirect');
    verify($post('/register', ['_token' => 'bad'] + $form)->status === 403, 'CSRF rejection');
    verify($post('/register', ['confirmation' => 'wrong'] + $form)->status === 422, 'mismatch');
    verify($post('/register', $form)->status === 303, 'registration');
    verify($post('/register', $form)->status === 422, 'duplicate rejection');
    $find = $db->prepare('SELECT * FROM users WHERE email = ?');
    $find->execute([$email]);
    $user = $find->fetch();
    verify($user['role'] === 'user' && password_verify($password, $user['password_hash']), 'hash and role');
    verify($post('/login', ['password' => 'wrong'] + $form)->status === 422, 'wrong password');
    $old = session_id();
    verify($post('/login', $form)->status === 303 && session_id() !== $old, 'session rotation');
    verify(str_contains($get('/dashboard')->body, '&lt;Test&gt;'), 'member view and escaping');
    verify($get('/login')->status === 303, 'guest-only page');
    verify($get('/admin/dashboard')->status === 403, 'admin denial');
    $db->prepare("UPDATE users SET role='admin' WHERE email=?")->execute([$email]);
    verify($get('/admin/dashboard')->status === 200, 'admin access');
    verify($post('/logout', [])->status === 303 && !isset($_SESSION['user_id']), 'logout');
    $post('/login', $form);
    $db->prepare('UPDATE users SET is_active=0 WHERE email=?')->execute([$email]);
    verify($get('/dashboard')->status === 303 && !isset($_SESSION['user_id']), 'revocation');
    verify($post('/login', $form)->status === 422, 'inactive login');
    $post('/login', $form);
    Session::resetIdentity();
    verify($post('/login', $form)->status === 429, 'throttle across sessions');
} finally {
    $db->prepare('DELETE FROM users WHERE email=?')->execute([$email]);
    session_destroy();
    ob_end_flush();
}
