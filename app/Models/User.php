<?php

declare(strict_types=1);

namespace BookLoop\Models;

use PDO;

final class User
{
    public function __construct(private PDO $db)
    {
    }

    public function active(int $id): ?array
    {
        $query = $this->db->prepare('SELECT id, name, role FROM users WHERE id = ? AND is_active = 1');
        $query->execute([$id]);
        return $query->fetch() ?: null;
    }

    public function credentials(string $email): ?array
    {
        $query = $this->db->prepare('SELECT id, password_hash, is_active FROM users WHERE email = ?');
        $query->execute([$email]);
        return $query->fetch() ?: null;
    }

    public function create(string $name, string $email, string $hash): void
    {
        // Role and activation always use database defaults.
        $query = $this->db->prepare('INSERT INTO users (name,email,password_hash) VALUES (?,?,?)');
        $query->execute([$name, $email, $hash]);
    }
}
