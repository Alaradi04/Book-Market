<?php

declare(strict_types=1);

use BookLoop\Core\Csrf;
use BookLoop\Core\Database;
use BookLoop\Core\Request;
use BookLoop\Core\Session;

require dirname(__DIR__) . '/vendor/autoload.php';
$isolated = getenv('APP_ENV') === 'testing' && getenv('DB_HOST') === 'test-db'
    && getenv('DB_USER') === 'bookloop_books_test';
if (PHP_SAPI !== 'cli' || getenv('DB_DATABASE') !== 'bookloop_test' || (!$isolated && getenv('DB_USER') !== 'bookloop_auth_test')) {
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
$replacement = 'updated-' . $email;
$taken = 'taken-' . $email;
try {
    verify($get('/profile/avatar')->status === 303 && $get('/profile')->status === 303, 'private profile routes');
    verify($get('/dashboard')->headers['Location'] === '/login', 'guest redirect');
    verify($post('/register', ['_token' => 'bad'] + $form)->status === 403, 'CSRF rejection');
    verify($post('/register', ['confirmation' => 'wrong'] + $form)->status === 422, 'mismatch');
    verify(str_contains($get('/register')->body, 'name="whatsapp_number"')
        && !str_contains($get('/login')->body, 'name="whatsapp_number"'), 'registration-only contact field');
    $invalid = $post('/register', ['whatsapp_number' => '123"bad'] + $form);
    verify($invalid->status === 422 && str_contains($invalid->body, 'whatsapp_number-error')
        && str_contains($invalid->body, '123&quot;bad'), 'invalid number escaped on redisplay');
    verify($post('/register', ['whatsapp_number' => ['bad']] + $form)->status === 422, 'reject non-string number');
    verify($post('/register', ['whatsapp_number' => '1234 5678', 'whatsapp_enabled' => '1'] + $form)->status === 303, 'registration');
    verify($post('/register', $form)->status === 422, 'duplicate rejection');
    $find = $db->prepare('SELECT * FROM users WHERE email = ?');
    $find->execute([$email]);
    $user = $find->fetch();
    verify($user['whatsapp_number'] === '+97312345678' && !$user['whatsapp_enabled'], 'registration saves private number');
    verify($user['role'] === 'user' && password_verify($password, $user['password_hash']), 'hash and role');
    verify($post('/login', ['password' => 'wrong'] + $form)->status === 422, 'wrong password');
    $old = session_id();
    verify($post('/login', $form)->status === 303 && session_id() !== $old, 'session rotation');
    verify(str_contains($get('/dashboard')->body, '&lt;Test&gt;'), 'member view and escaping');
    verify($get('/login')->status === 303, 'guest-only page');
    verify($get('/admin/dashboard')->status === 403, 'admin denial');
    verify(!str_contains($get('/categories')->body, 'href="/admin/dashboard"'), 'member header hides administration');
    $db->prepare("UPDATE users SET role='admin' WHERE email=?")->execute([$email]);
    verify($get('/admin/dashboard')->status === 200, 'admin access');
    verify(str_contains($get('/categories')->body, 'href="/admin/dashboard"'), 'admin header shortcut');
    verify($post('/logout', [])->status === 303 && !isset($_SESSION['user_id']), 'logout');
    $contactPath = '/profile/whatsapp';
    $contact = ['_method' => 'PATCH', 'whatsapp_number' => '1234 5678', 'id' => 0];
    verify($post($contactPath, $contact)->status === 303 && $get('/profile')->status === 303, 'private contact settings');
    $post('/login', $form);
    $db->prepare('UPDATE users SET is_active=0 WHERE email=?')->execute([$email]);
    verify($get('/dashboard')->status === 303 && !isset($_SESSION['user_id']), 'revocation');
    verify($post('/login', $form)->status === 422, 'inactive login');
    $post('/login', $form);
    Session::resetIdentity();
    verify($post('/login', $form)->status === 429, 'throttle across sessions');
    $_SERVER['REMOTE_ADDR'] = 'profile-' . bin2hex(random_bytes(8));
    $db->prepare("UPDATE users SET is_active=1,role='user' WHERE email=?")->execute([$email]);
    $post('/login', $form);
    $profile = ['_method' => 'PATCH', 'name' => 'Updated <Name>', 'email' => $email, 'role' => 'admin', 'id' => 0];
    $settings = fn() => (new BookLoop\Models\User($db))->whatsapp($user['id']);
    verify($post($contactPath, ['_token' => 'bad'] + $contact)->status === 403, 'contact CSRF');
    verify($post($contactPath, $contact)->status === 303 && $settings()['whatsapp_number'] === '+97312345678'
        && !$settings()['whatsapp_enabled'], 'local number private by default');
    $share = ['whatsapp_enabled' => '1', 'whatsapp_number' => '+1 202-555-0123'] + $contact;
    verify($post($contactPath, $share)->status === 303 && $settings()['whatsapp_enabled']
        && str_contains($get('/profile')->body, 'value="+12025550123"'), 'international number with consent');
    verify($post($contactPath, ['whatsapp_number' => '+9731234567'] + $share)->status === 422
        && $settings()['whatsapp_number'] === '+12025550123', 'invalid Bahrain length preserves number');
    verify($post($contactPath, ['whatsapp_number' => ['bad']] + $contact)->status === 422
        && $post($contactPath, ['whatsapp_enabled' => 'yes'] + $contact)->status === 422, 'malformed contact fields');
    verify($post($contactPath, $contact)->status === 303 && !$settings()['whatsapp_enabled']
        && $settings()['whatsapp_number'] === '+97312345678', 'disable and retain number');
    verify($post($contactPath, ['whatsapp_number' => ''] + $share)->status === 303
        && !$settings()['whatsapp_enabled'] && $settings()['whatsapp_number'] === null, 'clear disables sharing');
    verify($post('/profile', ['_token' => 'bad'] + $profile)->status === 403, 'profile CSRF');
    verify($post('/profile', ['name' => ''] + $profile)->status === 422, 'profile name validation');
    verify($post('/profile', $profile)->status === 303 && str_contains($get('/profile')->body, 'Updated &lt;Name&gt;')
        && $get('/admin/dashboard')->status === 403, 'profile edits cannot promote account');
    $db->prepare("INSERT INTO users(name,email,password_hash) VALUES ('Other',?,'disabled')")->execute([$taken]);
    verify($post('/profile', ['email' => $taken, 'current' => $password] + $profile)->status === 422, 'email uniqueness');
    $change = ['email' => $replacement] + $profile;
    verify($post('/profile', $change)->status === 422, 'email identity check');
    $prior = $_SESSION;
    verify($post('/profile', ['current' => $password] + $change)->status === 303 && !isset($_SESSION['user_id']), 'email change signs out');
    $_SESSION = $prior;
    verify($get('/dashboard')->status === 303 && !isset($_SESSION['user_id']), 'old session revoked');
    $newLogin = ['email' => $replacement] + $form;
    verify($post('/login', $newLogin)->status === 303, 'new email login');
    $newPassword = bin2hex(random_bytes(12));
    $reset = ['_method' => 'PATCH', 'password' => $newPassword, 'confirmation' => $newPassword];
    verify($post('/profile/password', ['current' => 'wrong'] + $reset)->status === 422, 'password identity check');
    verify($post('/profile/password', ['current' => $password] + $reset)->status === 303
        && !isset($_SESSION['user_id']), 'password change signs out');
    verify($post('/login', $newLogin)->status === 422
        && $post('/login', ['password' => $newPassword] + $newLogin)->status === 303, 'password replaced');
} finally {
    $db->prepare('DELETE FROM users WHERE email IN (?,?,?)')->execute([$email, $replacement, $taken]);
    session_destroy();
    ob_end_flush();
}
