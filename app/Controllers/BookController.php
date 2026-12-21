<?php

declare(strict_types=1);

namespace BookLoop\Controllers;

use BookLoop\Core\Database;
use BookLoop\Core\Request;
use BookLoop\Core\Response;
use BookLoop\Core\Session;
use BookLoop\Models\Book;
use BookLoop\Models\Category;
use BookLoop\Services\BookService;

final class BookController
{
    public function inventory(Request $request, array $user): Response
    {
        $status = $request->query['status'] ?? 'all';
        $page = filter_var($request->query['page'] ?? 1, FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 1000000]]);
        if (!$page || !in_array($status, ['all', 'available', 'sold'], true)) {
            return Response::error(400);
        }
        $books = (new Book(Database::connect()))->inventory($user['id'], $status, $page);
        $notice = Session::pull('books');
        return Response::view('books/inventory', compact('books', 'page', 'status', 'notice'));
    }

    public function form(Request $request, array $user, ?string $id = null): Response
    {
        $db = Database::connect();
        $values = [];
        if ($id !== null) {
            $values = (new Book($db))->find($id);
            if (!$values) {
                return Response::error(404);
            }
            if (!BookService::canManage($user, $values)) {
                return Response::error(403);
            }
        }
        return $this->renderForm($id, $values, (new Category($db))->options());
    }

    private function renderForm(?string $id, array $values, array $categories, array $errors = []): Response
    {
        return Response::view('books/form', compact('id', 'values', 'categories', 'errors'), $errors ? 422 : 200);
    }

    public function update(Request $request, array $user, string $id): Response
    {
        $action = match (true) {
            $request->effectiveMethod() === 'DELETE' => 'delete',
            str_ends_with($request->path, '/status') => 'status',
            default => 'save',
        };
        $db = Database::connect();
        $result = (new BookService($db))->change($user['id'], $id, $action, $request->form);
        if ($result['status'] === 422) {
            return $this->renderForm($id, $request->form, (new Category($db))->options(), $result['errors']);
        }
        if ($result['status'] !== 303) {
            return Response::error($result['status']);
        }
        Session::flash('books', $action === 'delete' ? 'Book removed.' : 'Book updated.');
        return Response::redirect('/my-books');
    }
}
