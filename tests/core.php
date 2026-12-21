<?php

declare(strict_types=1);

use BookLoop\Core\Csrf;
use BookLoop\Core\Request;
use BookLoop\Core\Response;
use BookLoop\Core\Router;
use BookLoop\Core\Session;

require dirname(__DIR__) . '/vendor/autoload.php';

function check(bool $ok, string $label): void
{
    if (!$ok) {
        throw new RuntimeException("Failed: $label");
    }
    echo "PASS $label\n";
}

Session::start();
Session::flash('notice', 'saved');
check(Session::pull('notice') === 'saved' && Session::pull('notice') === null, 'one-time flash');

$router = new Router();
$router->add('GET', '/categories/{slug}', fn(Request $r, string $slug) => new Response($slug));
$router->add('PATCH', '/books/{id}', fn(Request $r, string $id) => new Response($id));
$router->add('DELETE', '/books/{id}', fn() => Response::redirect('/'));
$router->add('POST', '/save', fn() => new Response('saved'));
$router->add('GET', '/fail', fn() => throw new RuntimeException('private detail'));

check($router->dispatch(new Request('GET', '/categories/used-books'))->body === 'used-books', 'slug');
check($router->dispatch(new Request('GET', '/books/no'))->status === 404, 'invalid id');
$wrong = $router->dispatch(new Request('GET', '/books/7', ['_method' => 'DELETE']));
check($wrong->status === 405 && $wrong->headers['Allow'] === 'PATCH, DELETE', 'GET override ignored');
check($router->dispatch(new Request('POST', '/save'))->status === 403, 'missing token');
$form = ['_token' => Csrf::token()];
check($router->dispatch(new Request('POST', '/save', [], $form))->body === 'saved', 'valid token');
foreach (['wrong', ['bad']] as $token) {
    check($router->dispatch(new Request('POST', '/save', [], ['_token' => $token]))->status === 403, 'bad token');
}
$submit = fn(string $method) => $router->dispatch(new Request('POST', '/books/7', [], $form + ['_method' => $method]));
check($submit('PATCH')->body === '7', 'PATCH override');
check($submit('DELETE')->status === 303, 'DELETE redirect');
check($submit('GET')->status === 400, 'unsafe override rejected');
$error = $router->dispatch(new Request('GET', '/fail'));
check($error->status === 500 && !str_contains($error->body, 'private detail'), 'safe error page');
session_destroy();
