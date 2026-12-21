<?php

declare(strict_types=1);

use BookLoop\Controllers\HomeController;
use BookLoop\Core\Router;
use BookLoop\Controllers\AuthController;
use BookLoop\Controllers\BookController;
use BookLoop\Controllers\ImageController;
use BookLoop\Controllers\MarketplaceController;
use BookLoop\Controllers\DashboardController;
use BookLoop\Controllers\FavoriteController;
use BookLoop\Controllers\ProfileController;
use BookLoop\Middleware\Access;

$router = new Router();
$home = new HomeController();
$router->add('GET', '/', $home->index(...));
$router->add('GET', '/health', $home->health(...));
$market = new MarketplaceController();
$router->add('GET', '/books', $market->browse(...));
$router->add('GET', '/books/{id}', $market->detail(...));
$router->add('GET', '/categories', $market->categories(...));
$router->add('GET', '/categories/{slug}', $market->browse(...));

$auth = new AuthController();
foreach (['/register', '/login'] as $path) {
    $router->add('GET', $path, Access::guest($auth->form(...)));
    $router->add('POST', $path, Access::guest($auth->form(...)));
}
$router->add('POST', '/logout', Access::member($auth->logout(...)));
$router->add('GET', '/dashboard', Access::member((new DashboardController())->index(...)));
$favorites = new FavoriteController();
$router->add('GET', '/favorites', Access::member($favorites->index(...)));
$router->add('POST', '/favorites/{bookId}', Access::member($favorites->change(...)));
$router->add('DELETE', '/favorites/{bookId}', Access::member($favorites->change(...)));
$profile = new ProfileController();
$router->add('GET', '/profile', Access::member($profile->show(...)));
$router->add('GET', '/profile/avatar', Access::member($profile->avatar(...)));
$router->add('PATCH', '/profile', Access::member($profile->update(...)));
$router->add('PATCH', '/profile/password', Access::member($profile->update(...)));
$router->add('GET', '/admin/dashboard', Access::member($auth->dashboard(...), admin: true));

$books = new BookController();
$router->add('GET', '/my-books', Access::member($books->inventory(...)));
$router->add('GET', '/my-books/create', Access::member($books->form(...)));
$router->add('GET', '/my-books/{id}/edit', Access::member($books->form(...)));
$router->add('GET', '/images/{id}', (new ImageController())->show(...));
$router->add('POST', '/my-books', Access::member($books->update(...)));
$router->add('PATCH', '/my-books/{id}', Access::member($books->update(...)));
$router->add('PATCH', '/my-books/{id}/status', Access::member($books->update(...)));
$router->add('DELETE', '/my-books/{id}', Access::member($books->update(...)));

return $router;
