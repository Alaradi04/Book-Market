<?php

declare(strict_types=1);

namespace BookLoop\Models;

use PDO;

final class Category
{
    public function __construct(private PDO $db)
    {
    }

    public function options(): array
    {
        return $this->db->query('SELECT id, name FROM categories ORDER BY name')->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function lockForUse(string $id): bool
    {
        $query = $this->db->prepare('SELECT id FROM categories WHERE id = ? FOR SHARE');
        $query->execute([$id]);
        return (bool) $query->fetchColumn();
    }
}
