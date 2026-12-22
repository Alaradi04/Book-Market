<?php

declare(strict_types=1);

namespace BookLoop\Controllers;

use BookLoop\Core\Database;
use BookLoop\Core\Request;
use BookLoop\Core\Response;
use BookLoop\Core\Session;
use BookLoop\Models\Book;
use BookLoop\Models\BookImage;
use BookLoop\Models\User;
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
        return $this->renderForm($db, $user['id'], $id, $values);
    }

    private function renderForm(PDO $db, int $actor, ?string $id, array $values, array $errors = []): Response
    {
        $categories = (new Category($db))->options();
        $photos = $id ? (new BookImage($db))->gallery($id) : [];
        $admin = $this->admin;
        $stored = $errors && $id ? (new Book($db))->find($id) : $values;
        $contact = null;
        if (!$id || ($stored['seller_id'] ?? null) === $actor) {
            $contact = (new User($db))->whatsapp($actor);
            $savedMode = empty($stored['whatsapp_enabled']) || !$id ? 'off' : ($stored['whatsapp_number'] ? 'custom' : 'profile');
            $mode = $values['whatsapp_mode'] ?? $savedMode;
            $contact['mode'] = in_array($mode, ['off', 'profile', 'custom'], true) ? $mode : 'off';
            $number = $values['whatsapp_number'] ?? '';
            $contact['custom'] = is_string($number) && $mode === 'custom' ? $number : '';
        }
        return Response::view('books/form', compact('id', 'values', 'categories', 'photos', 'errors', 'admin', 'contact'), $errors ? 422 : 200);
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
                return $this->renderForm($db, $user['id'], $id, $request->form, ['photo' => $error->getMessage()]);
            }
        }
        $result = (new BookService($db))->change($user['id'], $id, $action, $request->form, $photos);
        if ($result['status'] === 422) {
            return $this->renderForm($db, $user['id'], $id, $request->form, $result['errors']);
        }
        if ($result['status'] !== 303) {
            return Response::error($result['status']);
        }
        Session::flash($this->admin ? 'admin' : 'books', !$id ? 'Book published.' : ($action === 'delete' ? 'Book removed.' : 'Book updated.'));
        return Response::redirect($this->admin ? '/admin/books' : '/my-books');
    }
}
