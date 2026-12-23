<?php

declare(strict_types=1);

namespace BookLoop\Services;

use BookLoop\Models\User;
use PDOException;

final class AuthService
{
    public function __construct(private User $users)
    {
    }

    public static function profileErrors(string $name, string $email): array
    {
        $errors = [];
        if ($name === '' || !mb_check_encoding($name, 'UTF-8') || mb_strlen($name) > 100) {
            $errors['name'] = 'Enter a display name of up to 100 characters.';
        }
        if (strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        }
        return $errors;
    }

    public static function passwordErrors(string $password, string $confirmation): array
    {
        $errors = [];
        if (mb_strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
            $errors['password'] = 'Use at least 12 characters and at most 72 bytes.';
        }
        if ($password !== $confirmation) {
            $errors['confirmation'] = 'Passwords must match.';
        }
        return $errors;
    }

    public function register(string $name, string $email, string $password, string $confirmation,
        mixed $whatsapp = ''): array
    {
        $errors = self::profileErrors($name, $email) + self::passwordErrors($password, $confirmation);
        $number = ProfileService::whatsappNumber($whatsapp);
        if ($number === null && (!is_string($whatsapp) || trim($whatsapp, ' ') !== '')) {
            $errors['whatsapp_number'] = 'Enter 8 Bahrain digits, include + and your country code, or leave this blank.';
        }
        if ($errors) {
            return $errors;
        }

        try {
            $this->users->create($name, $email, password_hash($password, PASSWORD_DEFAULT), $number);
        } catch (PDOException $error) {
            if (($error->errorInfo[1] ?? null) === 1062) {
                return ['email' => 'This email is already registered.'];
            }
            throw $error;
        }
        return [];
    }

    public function authenticate(string $email, string $password): ?array
    {
        $user = $this->users->credentials($email);
        // Also perform bcrypt work for unknown addresses.
        $hash = $user['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi';
        if (strlen($password) > 72 || str_contains($password, "\0") || !password_verify($password, $hash)) {
            return null;
        }
        return $user && $user['is_active'] ? [
            'id' => $user['id'], 'stamp' => User::stamp($user),
            'needs_verification' => (bool) $user['needs_verification'],
        ] : null;
    }
}
