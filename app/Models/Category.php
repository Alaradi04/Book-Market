<?php

declare(strict_types=1);

namespace BookLoop\Models;

use PDO;

final class Category
{
    public function __construct(private PDO $db)
    {
    }

    public function assignments(): array
    {
        return $this->db->query('SELECT c.*, COUNT(b.id) AS assigned FROM categories c
            LEFT JOIN books b ON b.category_id=c.id GROUP BY c.id ORDER BY c.name')->fetchAll();
    }

    public function manage(?string $id, array $values, bool $delete): bool
    {
        if ($delete) {
            // The FK protects retained and concurrently assigned copies as well.
            $query = $this->db->prepare('DELETE FROM categories WHERE id=?');
            $query->execute([$id]);
            return $query->rowCount() === 1;
        }
        $params = [$values['name'], $values['slug'], $values['description'] === '' ? null : $values['description']];
        if ($id === null) {
            return $this->db->prepare('INSERT INTO categories(name,slug,description) VALUES (?,?,?)')->execute($params);
        }
        $query = $this->db->prepare('UPDATE categories SET name=?,slug=?,description=? WHERE id=?');
        $query->execute([...$params, $id]);
        return $query->rowCount() > 0 || isset($this->options()[$id]);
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
