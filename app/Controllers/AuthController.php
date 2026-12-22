<?php

declare(strict_types=1);

namespace BookLoop\Controllers;

use BookLoop\Core\Database;
use BookLoop\Core\Request;
use BookLoop\Core\Response;
use BookLoop\Core\Session;
use BookLoop\Models\User;
use BookLoop\Services\AuthService;
use BookLoop\Services\LoginLimit;

final class AuthController
{
    public function form(Request $request): Response
    {
        $register = $request->path === '/register';
        $input = fn(string $key) => is_string($request->form[$key] ?? null) ? $request->form[$key] : '';
        $name = trim($input('name'));
        $email = strtolower(trim($input('email')));
        $errors = [];
        $notice = Session::pull('notice');
        $status = 200;

        if ($request->method === 'POST') {
            $auth = new AuthService(new User(Database::connect()));
            $password = $input('password');
            $status = 422;
            if ($register) {
                $errors = $auth->register($name, $email, $password, $input('confirmation'),
                    $request->form['whatsapp_number'] ?? '');
                if (!$errors) {
                    Session::flash('notice', 'Account created. Sign in to continue.');
                    return Response::redirect('/login');
                }
            } elseif (!LoginLimit::allow($email, $_SERVER['REMOTE_ADDR'])) {
                $errors['login'] = 'Too many attempts. Try again in five minutes.';
                $status = 429;
            } else {
                $identity = filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 255
                    ? $auth->authenticate($email, $password) : null;
                if ($identity !== null) {
                    Session::signIn($identity);
                    return Response::redirect('/dashboard');
                }
                $errors['login'] = 'Unable to sign in with these credentials.';
            }
        }

        $whatsapp_number = $register ? $input('whatsapp_number') : '';
        return Response::view('auth/form', compact('register', 'name', 'email', 'whatsapp_number', 'errors', 'notice'), $status);
    }

    public function logout(): Response
    {
        Session::resetIdentity();
        Session::flash('notice', 'You have signed out.');
        return Response::redirect('/login');
    }

}
