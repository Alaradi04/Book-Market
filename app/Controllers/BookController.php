<?php

declare(strict_types=1);

namespace BookLoop\Controllers;

use BookLoop\Core\Database;
use BookLoop\Core\Request;
use BookLoop\Core\Response;
use BookLoop\Core\Session;
use BookLoop\Models\Book;
use BookLoop\Models\BookImage;
use BookLoop\Services\ImageService;
use InvalidArgumentException;
use PDO;
use BookLoop\Models\Category;
use BookLoop\Services\BookService;

final class BookController
{
    public function __construct(private bool $admin = false)
    {
    }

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
        return $this->renderForm($db, $id, $values);
    }

    private function renderForm(PDO $db, ?string $id, array $values, array $errors = []): Response
    {
        $categories = (new Category($db))->options();
        $photos = $id ? (new BookImage($db))->gallery($id) : [];
        $admin = $this->admin;
        return Response::view('books/form', compact('id', 'values', 'categories', 'photos', 'errors', 'admin'), $errors ? 422 : 200);
    }

    public function update(Request $request, array $user, ?string $id = null): Response
    {
        $action = match (true) {
            $request->effectiveMethod() === 'DELETE' => 'delete',
            str_ends_with($request->path, '/status') => 'status',
            default => 'save',
        };
        $db = Database::connect();
        $photos = [];
        if ($action === 'save' && isset($request->files['photos'])) {
            if ($id !== null) {
                $book = (new Book($db))->find($id);
                if (!$book || !BookService::canManage($user, $book)) {
                    return Response::error($book ? 403 : 404);
                }
            }
            try {
                $photos = ImageService::prepare($request->files['photos']);
            } catch (InvalidArgumentException $error) {
                return $this->renderForm($db, $id, $request->form, ['photo' => $error->getMessage()]);
            }
        }
        $result = (new BookService($db))->change($user['id'], $id, $action, $request->form, $photos);
        if ($result['status'] === 422) {
            return $this->renderForm($db, $id, $request->form, $result['errors']);
        }
        if ($result['status'] !== 303) {
            return Response::error($result['status']);
        }
        Session::flash($this->admin ? 'admin' : 'books', !$id ? 'Book published.' : ($action === 'delete' ? 'Book removed.' : 'Book updated.'));
        return Response::redirect($this->admin ? '/admin/books' : '/my-books');
    }
}
