<?php

declare(strict_types=1);

namespace BookLoop\Models;

use PDO;

final class Book
{
    public const FIELDS = ['title', 'author', 'category_id', 'isbn', 'description', 'price',
        'condition', 'language', 'publisher', 'publication_year'];

    public function __construct(private PDO $db)
    {
    }

    public function find(string $id, bool $lock = false): ?array
    {
        $sql = 'SELECT * FROM books WHERE id = ? AND deleted_at IS NULL';
        $query = $this->db->prepare($sql . ($lock ? ' FOR UPDATE' : ''));
        $query->execute([$id]);
        return $query->fetch() ?: null;
    }

    public function inventory(int $seller, string $status, int $page): array
    {
        $sql = 'SELECT id, title, author, price, `condition`, is_sold FROM books
                WHERE seller_id = ? AND deleted_at IS NULL';
        $params = [$seller];
        if ($status !== 'all') {
            $sql .= ' AND is_sold = ?';
            $params[] = $status === 'sold' ? 1 : 0;
        }
        // One extra row tells the view whether there is another page.
        $query = $this->db->prepare($sql . ' ORDER BY created_at DESC, id DESC LIMIT 13 OFFSET ?');
        $query->execute([...$params, ($page - 1) * 12]);
        return $query->fetchAll();
    }

    public function save(?string $id, int $actor, array $values): string
    {
        // Column names come exclusively from the constant allowlist.
        $assignments = [];
        $params = [];
        foreach (self::FIELDS as $field) {
            $assignments[] = "`$field` = ?";
            $params[] = $values[$field] === '' ? null : $values[$field];
        }
        $columns = implode(', ', $assignments);
        $sql = $id === null ? "INSERT INTO books SET $columns, seller_id = ?" : "UPDATE books SET $columns WHERE id = ?";
        $this->db->prepare($sql)->execute([...$params, $id ?? $actor]);
        return $id ?? $this->db->lastInsertId();
    }

    public function attachPrimary(string $id, string $path): void
    {
        $this->db->prepare('INSERT INTO book_images (book_id,image_path,is_primary) VALUES (?,?,1)')
            ->execute([$id, $path]);
    }

    public function setSold(string $id, bool $sold): void
    {
        $sql = $sold
            ? 'UPDATE books SET is_sold = 1, sold_at = COALESCE(sold_at, NOW()) WHERE id = ?'
            : 'UPDATE books SET is_sold = 0, sold_at = NULL WHERE id = ?';
        $this->db->prepare($sql)->execute([$id]);
    }

    public function remove(string $id): void
    {
        $this->db->prepare('UPDATE books SET deleted_at = NOW() WHERE id = ?')->execute([$id]);
    }
}
