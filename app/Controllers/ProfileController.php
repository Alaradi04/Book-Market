<?php

declare(strict_types=1);

namespace BookLoop\Controllers;

use BookLoop\Core\Database;
use BookLoop\Core\Request;
use BookLoop\Core\Response;
use BookLoop\Core\Session;
use BookLoop\Models\User;
use BookLoop\Services\ImageService;
use BookLoop\Services\LoginLimit;
use BookLoop\Services\ProfileService;

final class ProfileController
{
    public function show(Request $request, array $user): Response
    {
        return $this->form($user, $user['name'], $user['email']);
    }

    private function form(array $user, string $name, string $email, array $errors = [],
        bool $passwordOnly = false, int $status = 200, ?array $contact = null): Response
    {
        $notice = Session::pull('profile');
        $contact ??= (new User(Database::connect()))->whatsapp($user['id']);
        return Response::view('profile/index', compact('user', 'name', 'email', 'errors', 'passwordOnly', 'notice', 'contact'), $status);
    }

    public function whatsapp(Request $request, array $user): Response
    {
        $errors = (new ProfileService(Database::connect()))->updateWhatsapp($user['id'], $request->form);
        if ($errors) {
            $number = $request->form['whatsapp_number'] ?? '';
            return $this->form($user, $user['name'], $user['email'], $errors, status: 422, contact: [
                'whatsapp_number' => is_string($number) ? $number : '',
                'whatsapp_enabled' => ($request->form['whatsapp_enabled'] ?? '') === '1',
            ]);
        }
        Session::flash('profile', 'WhatsApp settings saved.');
        return Response::redirect('/profile');
    }

    public function update(Request $request, array $user): Response
    {
        $passwordOnly = $request->path === '/profile/password';
        $input = fn(string $key) => is_string($request->form[$key] ?? null) ? $request->form[$key] : '';
        $name = $passwordOnly ? $user['name'] : trim($input('name'));
        $email = $passwordOnly ? $user['email'] : strtolower(trim($input('email')));
        $sensitive = $passwordOnly || $email !== $user['email'];
        if ($sensitive && !LoginLimit::allow('profile-' . $user['id'], $_SERVER['REMOTE_ADDR'])) {
            return $this->form($user, $name, $email, ['current' => 'Too many attempts. Try again in five minutes.'], $passwordOnly, 429);
        }
        $values = [
            'name' => $name, 'email' => $email, 'current' => $input('current'),
            'password' => $input('password'), 'confirmation' => $input('confirmation'),
        ];
        $service = new ProfileService(Database::connect());
        $errors = $service->update($user, $values, $request->files['avatar'] ?? [], $passwordOnly);
        if ($errors) {
            return $this->form($user, $name, $email, $errors, $passwordOnly, 422);
        }
        if ($sensitive) {
            Session::resetIdentity();
            Session::flash('notice', 'Account updated. Sign in again with your new details.');
            return Response::redirect('/login');
        }
        Session::flash('profile', 'Profile updated.');
        return Response::redirect('/profile');
    }

    public function avatar(Request $request, array $user): Response
    {
        $path = ImageService::path($user['profile_image'] ?? '', profile: true);
        $bytes = $path ? @file_get_contents($path) : false;
        if (!$bytes || (@getimagesizefromstring($bytes)['mime'] ?? '') !== 'image/webp') {
            return new Response('', 302, ['Location' => '/assets/placeholder.svg']);
        }
        return new Response($bytes, 200, ['Content-Type' => 'image/webp', 'Cache-Control' => 'private, no-store']);
    }
}
