<?php

declare(strict_types=1);

use BookLoop\Core\Request;
use BookLoop\Core\Response;
use BookLoop\Core\Session;

ini_set('display_errors', '0');
require dirname(__DIR__) . '/vendor/autoload.php';

try {
    $request = Request::capture();
    if ($request->path !== '/health') {
        Session::start();
    }
    // PHP drops both POST and FILES when the request exceeds post_max_size.
    if ($request->method === 'POST' && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > ini_parse_quantity(ini_get('post_max_size'))) {
        $response = Response::error(413);
    } else {
        $router = require dirname(__DIR__) . '/routes/web.php';
        $response = $router->dispatch($request);
    }
} catch (Throwable $error) {
    error_log('BookLoop startup failed: ' . $error::class);
    $response = Response::error(500);
}

$response->send();
