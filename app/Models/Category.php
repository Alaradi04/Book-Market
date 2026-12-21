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

    public function directory(): array
    {
        return $this->db->query('SELECT c.id, c.name, c.slug, COUNT(u.id) AS available
            FROM categories c
            LEFT JOIN books b ON b.category_id = c.id AND b.deleted_at IS NULL AND b.is_sold = 0
            LEFT JOIN users u ON u.id = b.seller_id AND u.is_active = 1
            GROUP BY c.id ORDER BY available DESC, c.name')->fetchAll();
    }

    public function bySlug(string $slug): ?array
    {
        $query = $this->db->prepare('SELECT id, name, slug, description FROM categories WHERE slug = ?');
        $query->execute([$slug]);
        return $query->fetch() ?: null;
    }

    public function lockForUse(string $id): bool
    {
        $query = $this->db->prepare('SELECT id FROM categories WHERE id = ? FOR SHARE');
        $query->execute([$id]);
        return (bool) $query->fetchColumn();
    }
}
