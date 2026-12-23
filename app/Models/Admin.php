<?php

declare(strict_types=1);

namespace BookLoop\Models;

use PDO;

final class Admin
{
    public function __construct(private PDO $db)
    {
    }

    public function stats(): array
    {
        return $this->db->query("SELECT
            (SELECT COUNT(*) FROM users) AS users,
            (SELECT COUNT(*) FROM users WHERE is_active=1) AS active,
            (SELECT COUNT(*) FROM categories) AS categories,
            COUNT(*) AS books,
            COUNT(CASE WHEN is_sold=0 THEN 1 END) AS available,
            COUNT(CASE WHEN is_sold=1 THEN 1 END) AS sold,
            COUNT(CASE WHEN `condition`='new' THEN 1 END) AS new_books,
            COUNT(CASE WHEN `condition`='used' THEN 1 END) AS used_books
            FROM books WHERE deleted_at IS NULL")->fetch();
    }

    public function users(string $q = '', int $limit = 5, int $offset = 0): array
    {
        $query = $this->db->prepare('SELECT id,name,email,role,is_active,created_at FROM users
            WHERE LOCATE(?, name)>0 OR LOCATE(?, email)>0 ORDER BY created_at DESC,id DESC LIMIT ? OFFSET ?');
        $query->execute([$q, $q, $limit, $offset]);
        return $query->fetchAll();
    }

    public function account(string $id): ?array
    {
        $query = $this->db->prepare('SELECT id,name,email,role,is_active,created_at FROM users WHERE id=?');
        $query->execute([$id]);
        return $query->fetch() ?: null;
    }

    public function setActive(int $actor, string $target, string $active): int
    {
        $this->db->beginTransaction();
        try {
            // Serialize changes and recheck the caller after any competing update.
            $admins = $this->db->query("SELECT id FROM users WHERE role='admin' AND is_active=1 AND NOT "
                . User::NEEDS_VERIFICATION . ' ORDER BY id FOR UPDATE')->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array($actor, $admins, true)) {
                return 403;
            }
            $query = $this->db->prepare('SELECT id,role,is_active FROM users WHERE id=? FOR UPDATE');
            $query->execute([$target]);
            $account = $query->fetch();
            if (!$account) {
                return 404;
            }
            if ($active === '0' && ($account['id'] === $actor ||
                (in_array($account['id'], $admins, true) && count($admins) <= 1))) {
                return 403;
            }
            $this->db->prepare('UPDATE users SET is_active=? WHERE id=?')->execute([$active, $target]);
            $this->db->commit();
            return 303;
        } finally {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
        }
    }

    public function books(array $filters = [], int $limit = 5, int $offset = 0): array
    {
        $sql = 'SELECT b.id,b.title,b.author,b.price,b.`condition`,b.is_sold,b.seller_id,
                   u.name AS seller,u.is_active,c.name AS category,
                   (SELECT id FROM book_images WHERE book_id=b.id AND is_primary=1) AS cover
                FROM books b JOIN users u ON b.seller_id=u.id JOIN categories c ON c.id=b.category_id
                WHERE b.deleted_at IS NULL';
        $params = [];
        if (isset($filters['q'])) {
            $term = $filters['q'];
            $sql .= ' AND (LOCATE(?,b.title)>0 OR LOCATE(?,b.author)>0 OR LOCATE(?,u.name)>0 OR b.isbn=?)';
            $params = [$term, $term, $term, strtoupper(str_replace([' ', '-'], '', $term))];
        }
        foreach (['seller' => 'b.seller_id', 'category' => 'b.category_id', 'condition' => 'b.`condition`', 'status' => 'b.is_sold'] as $key => $column) {
            if (isset($filters[$key])) {
                $sql .= " AND $column=?";
                $params[] = $key === 'status' ? (int) ($filters[$key] === 'sold') : $filters[$key];
            }
        }
        $query = $this->db->prepare($sql . ' ORDER BY b.created_at DESC,b.id DESC LIMIT ? OFFSET ?');
        $query->execute([...$params, $limit, $offset]);
        return $query->fetchAll();
    }
}
