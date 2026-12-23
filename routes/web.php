<?php

declare(strict_types=1);

use BookLoop\Controllers\HomeController;
use BookLoop\Controllers\AdminController;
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
$router->add('GET', '/verify-email', Access::guest($auth->verifyEmail(...)));
$router->add('POST', '/verify-email', Access::guest($auth->verifyEmail(...)));
$router->add('POST', '/verify-email/resend', Access::guest($auth->verifyEmail(...)));
$router->add('POST', '/verify-email/change', Access::guest($auth->verifyEmail(...)));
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
$router->add('PATCH', '/profile/whatsapp', Access::member($profile->whatsapp(...)));
$router->add('PATCH', '/profile/password', Access::member($profile->update(...)));

$books = new BookController();
$router->add('GET', '/my-books', Access::member($books->inventory(...)));
$router->add('GET', '/my-books/create', Access::member($books->form(...)));
$router->add('GET', '/my-books/{id}/edit', Access::member($books->form(...)));
$router->add('GET', '/images/{id}', (new ImageController())->show(...));
$router->add('POST', '/my-books', Access::member($books->update(...)));
$router->add('PATCH', '/my-books/{id}', Access::member($books->update(...)));
$router->add('PATCH', '/my-books/{id}/status', Access::member($books->update(...)));
$router->add('DELETE', '/my-books/{id}', Access::member($books->update(...)));

$admin = new AdminController();
$moderation = new BookController(admin: true);
$adminRoute = static function (string $method, string $path, callable $handler) use ($router): void {
    $router->add($method, '/admin' . $path, Access::member($handler, admin: true));
};
$adminRoute('GET', '/dashboard', $admin->dashboard(...));
$adminRoute('GET', '/books', $admin->listing(...));
$adminRoute('GET', '/books/create', $moderation->form(...));
$adminRoute('GET', '/books/{id}/edit', $moderation->form(...));
$adminRoute('POST', '/books', $moderation->update(...));
$adminRoute('PATCH', '/books/{id}', $moderation->update(...));
$adminRoute('PATCH', '/books/{id}/status', $moderation->update(...));
$adminRoute('DELETE', '/books/{id}', $moderation->update(...));
$adminRoute('GET', '/users', $admin->listing(...));
$adminRoute('GET', '/users/{id}', $admin->account(...));
$adminRoute('PATCH', '/users/{id}/status', $admin->status(...));
$adminRoute('GET', '/categories', $admin->categories(...));
$adminRoute('POST', '/categories', $admin->categories(...));
$adminRoute('PATCH', '/categories/{id}', $admin->categories(...));
$adminRoute('DELETE', '/categories/{id}', $admin->categories(...));

return $router;
