<?php

declare(strict_types=1);

namespace BookLoop\Controllers;

use BookLoop\Core\Database;
use BookLoop\Core\Request;
use BookLoop\Core\Response;
use BookLoop\Core\Session;
use BookLoop\Models\User;
use BookLoop\Services\AuthService;
use BookLoop\Services\EmailVerificationService;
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
                    $identity = $auth->authenticate($email, $password);
                    if ($identity === null) {
                        return Response::redirect('/login');
                    }
                    return $this->beginVerification($identity);
                }
            } elseif (!LoginLimit::allow($email, $_SERVER['REMOTE_ADDR'])) {
                $errors['login'] = 'Too many attempts. Try again in five minutes.';
                $status = 429;
            } else {
                $identity = filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 255
                    ? $auth->authenticate($email, $password) : null;
                if ($identity !== null) {
                    if ($identity['needs_verification']) {
                        return $this->beginVerification($identity);
                    }
                    Session::signIn($identity);
                    return Response::redirect('/dashboard');
                }
                $errors['login'] = 'Unable to sign in with these credentials.';
            }
        }

        $whatsapp_number = $register ? $input('whatsapp_number') : '';
        return Response::view('auth/form', compact('register', 'name', 'email', 'whatsapp_number', 'errors', 'notice'), $status);
    }

    private function beginVerification(array $identity): Response
    {
        Session::resetIdentity();
        $_SESSION['verification'] = [
            'id' => $identity['id'], 'stamp' => $identity['stamp'], 'expires' => time() + 1800,
        ];
        return $this->sendCode($identity['id']);
    }

    private function sendCode(int $id): Response
    {
        $notice = 'Please wait before requesting another code. You can still use the last code sent.';
        if (LoginLimit::allow('mail', $_SERVER['REMOTE_ADDR'])) {
            try {
                if ((new EmailVerificationService(Database::connect()))->send($id)) {
                    $notice = 'We sent a six-digit code. It expires in 10 minutes.';
                }
            } catch (\PHPMailer\PHPMailer\Exception | \RuntimeException $error) {
                error_log('Verification delivery failed: ' . $error::class);
                $notice = 'We could not send the code. Try sending it again in a moment.';
            }
        } else {
            $notice = 'Too many requests. Wait five minutes before requesting a code.';
        }
        Session::flash('verification', $notice);
        return Response::redirect('/verify-email');
    }

    public function verifyEmail(Request $request): Response
    {
        $pending = $_SESSION['verification'] ?? null;
        $db = Database::connect();
        $user = $pending && $pending['expires'] > time() ? (new User($db))->active($pending['id']) : null;
        if (!$user || !hash_equals($pending['stamp'], $user['stamp'])) {
            unset($_SESSION['verification']);
            Session::flash('notice', 'Sign in to continue email verification.');
            return Response::redirect('/login');
        }
        if ($request->path === '/verify-email/resend') {
            return $this->sendCode($user['id']);
        }
        $notice = Session::pull('verification');
        $error = null;
        if ($request->method === 'POST') {
            $code = $request->form['code'] ?? '';
            if ((new EmailVerificationService($db))->verify($user['id'], is_string($code) ? $code : '')) {
                Session::signIn($user);
                return Response::redirect('/dashboard');
            }
            $error = 'Invalid or expired code. Try the latest code or request a new one.';
        }
        $email = $user['email'];
        return Response::view('auth/verify', compact('email', 'notice', 'error'), $error ? 422 : 200);
    }

    public function logout(): Response
    {
        Session::resetIdentity();
        Session::flash('notice', 'You have signed out.');
        return Response::redirect('/login');
    }

}
