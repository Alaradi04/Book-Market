<?php

declare(strict_types=1);

namespace BookLoop\Models;

use PDO;

final class User
{
    // Legacy accounts keep access until they change their email.
    public const NEEDS_VERIFICATION = '(email_verification_required = 1 AND email_verified_at IS NULL)';

    public function __construct(private PDO $db)
    {
    }

    public function active(int $id): ?array
    {
        $query = $this->db->prepare('SELECT id, name, role, email, password_hash, profile_image, '
            . self::NEEDS_VERIFICATION . ' AS needs_verification FROM users WHERE id = ? AND is_active = 1');
        $query->execute([$id]);
        $row = $query->fetch();
        if (!$row) {
            return null;
        }
        $row['stamp'] = self::stamp($row);
        unset($row['password_hash']);
        return $row;
    }

    public static function stamp(array $row): string
    {
        return hash('sha256', $row['email'] . "\0" . $row['password_hash']);
    }

    public function lockAccount(int $id): ?array
    {
        $query = $this->db->prepare('SELECT email, password_hash, profile_image, email_verified_at FROM users
            WHERE id = ? AND is_active = 1 FOR UPDATE');
        $query->execute([$id]);
        return $query->fetch() ?: null;
    }

    public function updateProfile(int $id, string $name, string $email, ?string $avatar): void
    {
        $this->db->prepare('UPDATE users SET name=?, email=?, profile_image=? WHERE id=?')
            ->execute([$name, $email, $avatar, $id]);
    }

    public function whatsapp(int $id): array
    {
        $query = $this->db->prepare('SELECT whatsapp_number, whatsapp_enabled FROM users WHERE id = ? AND is_active = 1');
        $query->execute([$id]);
        return $query->fetch() ?: [];
    }

    public function updateWhatsapp(int $id, ?string $number, bool $enabled): void
    {
        $this->db->prepare('UPDATE users SET whatsapp_number = ?, whatsapp_enabled = ? WHERE id = ? AND is_active = 1')
            ->execute([$number, (int) $enabled, $id]);
    }

    public function changePassword(int $id, string $hash): void
    {
        $this->db->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([$hash, $id]);
    }

    public function credentials(string $email): ?array
    {
        $query = $this->db->prepare('SELECT id, email, password_hash, is_active, '
            . self::NEEDS_VERIFICATION . ' AS needs_verification FROM users WHERE email = ?');
        $query->execute([$email]);
        return $query->fetch() ?: null;
    }

    public function create(string $name, string $email, string $hash, ?string $number = null): void
    {
        // Role, activation and WhatsApp sharing always use database defaults.
        $query = $this->db->prepare('INSERT INTO users (name,email,password_hash,whatsapp_number,email_verification_required)
            VALUES (?,?,?,?,1)');
        $query->execute([$name, $email, $hash, $number]);
    }
}
