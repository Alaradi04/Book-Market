<?php

declare(strict_types=1);

namespace BookLoop\Controllers;

use BookLoop\Core\Database;
use BookLoop\Core\Request;
use BookLoop\Core\Response;
use BookLoop\Core\Session;
use BookLoop\Models\Admin;
use BookLoop\Models\Category;
use PDOException;

final class AdminController
{
    public function dashboard(): Response
    {
        $admin = new Admin(Database::connect());
        return Response::view('admin/dashboard', [
            'stats' => $admin->stats(), 'users' => $admin->users(), 'books' => $admin->books(),
        ]);
    }

    public function listing(Request $request): Response
    {
        $page = filter_var($request->query['page'] ?? 1, FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 1000000]]);
        $filters = [];
        $users = $request->path === '/admin/users';
        foreach ($users ? ['q'] : ['q', 'status', 'category', 'seller', 'condition'] as $key) {
            $value = $request->query[$key] ?? '';
            if (!is_string($value) || mb_strlen($value) > 255 || !mb_check_encoding($value, 'UTF-8')) {
                return Response::error(400);
            }
            if (trim($value) !== '') {
                $filters[$key] = trim($value);
            }
        }
        if (!$page || !in_array($filters['condition'] ?? '', ['', 'new', 'used'], true)
            || !in_array($filters['status'] ?? '', ['', 'sold', 'available'], true)) {
            return Response::error(400);
        }
        foreach (['seller', 'category'] as $key) {
            if (isset($filters[$key]) && !preg_match('/^[1-9][0-9]{0,19}$/D', $filters[$key])) {
                return Response::error(400);
            }
        }
        $db = Database::connect();
        $admin = new Admin($db);
        $offset = ($page - 1) * 12;
        if ($users) {
            $rows = $admin->users($filters['q'] ?? '', 13, $offset);
            return Response::view('admin/users', compact('rows', 'filters', 'page'));
        }
        $rows = $admin->books($filters, 13, $offset);
        $categories = (new Category($db))->options();
        return Response::view('admin/books', compact('rows', 'filters', 'page', 'categories'));
    }

    public function account(Request $request, array $user, string $id): Response
    {
        $admin = new Admin(Database::connect());
        $account = $admin->account($id);
        if (!$account) {
            return Response::error(404);
        }
        $books = $admin->books(['seller' => $id]);
        return Response::view('admin/account', compact('account', 'books', 'user'));
    }

    public function status(Request $request, array $user, string $id): Response
    {
        $active = $request->form['is_active'] ?? null;
        if (!in_array($active, ['0', '1'], true) || ($request->form['confirm'] ?? '') !== 'yes') {
            return Response::error(400);
        }
        $status = (new Admin(Database::connect()))->setActive($user['id'], $id, $active);
        if ($status !== 303) {
            return Response::error($status);
        }
        Session::flash('admin', $active === '1' ? 'Account activated.' : 'Account deactivated.');
        return Response::redirect('/admin/users/' . $id);
    }

    public function categories(Request $request, array $user, ?string $id = null): Response
    {
        $model = new Category(Database::connect());
        $method = $request->effectiveMethod();
        $errors = $values = [];
        if ($method !== 'GET') {
            $delete = $method === 'DELETE';
            if ($delete && ($request->form['confirm'] ?? '') !== 'yes') {
                return Response::error(400);
            }
            if (!$delete) {
                foreach (['name' => 100, 'slug' => 120, 'description' => 65535] as $key => $max) {
                    $raw = $request->form[$key] ?? '';
                    $values[$key] = is_string($raw) ? trim($raw) : '';
                    if (!is_string($raw) || !mb_check_encoding($raw, 'UTF-8')
                        || ($key === 'description' ? strlen($values[$key]) : mb_strlen($values[$key])) > $max
                        || ($key !== 'description' && $values[$key] === '')) {
                        $errors[$key] = 'Enter a valid ' . $key . '.';
                    }
                }
                if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $values['slug'])) {
                    $errors['slug'] = 'Use lowercase letters, numbers and single hyphens.';
                }
            }
            if (!$errors) {
                try {
                    if (!$model->manage($id, $values, $delete)) {
                        return Response::error(404);
                    }
                    Session::flash('admin', $delete ? 'Category removed.' : 'Category saved.');
                    return Response::redirect('/admin/categories');
                } catch (PDOException $error) {
                    $errors['category'] = match ($error->errorInfo[1] ?? null) {
                        1062 => 'That name or slug is already in use.',
                        1451 => 'This category still has assigned books, including retained copies.',
                        default => throw $error,
                    };
                }
            }
        }
        $rows = $model->assignments();
        return Response::view('admin/categories', compact('rows', 'id', 'values', 'errors'), $errors ? 422 : 200);
    }
}
