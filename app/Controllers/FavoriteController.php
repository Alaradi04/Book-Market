<?php

declare(strict_types=1);

namespace BookLoop\Controllers;

use BookLoop\Core\Database;
use BookLoop\Core\Request;
use BookLoop\Core\Response;
use BookLoop\Core\Session;
use BookLoop\Models\Favorite;

final class FavoriteController
{
    public function index(Request $request, array $user): Response
    {
        $page = filter_var($request->query['page'] ?? 1, FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 1000000]]);
        if (!$page) {
            return Response::error(400);
        }
        $books = (new Favorite(Database::connect()))->page($user['id'], $page);
        if (!$books && $page > 1) {
            return Response::redirect('/favorites');
        }
        $saved = array_fill_keys(array_column($books, 'id'), true);
        return Response::view('favorites/index', compact('user', 'books', 'saved', 'page'));
    }

    public function change(Request $request, array $user, string $bookId): Response
    {
        $favorites = new Favorite(Database::connect());
        if ($request->effectiveMethod() === 'DELETE') {
            $favorites->remove($user['id'], $bookId);
            Session::flash('favorite', 'Removed from favorites.');
        } elseif ($favorites->save($user['id'], $bookId)) {
            Session::flash('favorite', 'Saved to favorites.');
        } else {
            return Response::error(404);
        }

        // Restore local browsing context without accepting arbitrary redirect targets.
        $return = $request->form['return'] ?? '';
        if (!is_string($return) || !preg_match('#^/(?:books(?:/[0-9]+)?|categories/[a-z0-9-]+|favorites)?(?:\?[!-\x7e]*)?$#D', $return)) {
            $return = '/favorites';
        }
        return Response::redirect($return);
    }
}
