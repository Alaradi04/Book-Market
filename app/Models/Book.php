<?php

declare(strict_types=1);

namespace BookLoop\Models;

use PDO;

final class Book
{
    private const PUBLIC_FROM = ' FROM books b
        JOIN users u ON u.id = b.seller_id
        JOIN categories c ON c.id = b.category_id
        WHERE b.deleted_at IS NULL AND u.is_active = 1';

    public function available(?string $condition = null, ?int $category = null, ?int $exclude = null,
        int $limit = 4, int $offset = 0, array $filters = []): array
    {
        $sql = 'SELECT b.id, b.title, b.author, b.price, b.`condition`, u.name AS seller, c.name AS category,
            (SELECT id FROM book_images WHERE book_id = b.id AND is_primary = 1) AS cover'
            . self::PUBLIC_FROM . ' AND b.is_sold = 0';
        $params = [];
        $criteria = [
            'b.`condition` = ?' => $condition,
            'b.category_id = ?' => $category,
            'b.id <> ?' => $exclude,
            'b.language = ?' => $filters['language'] ?? null,
            'b.price >= CAST(? AS DECIMAL(10,3))' => $filters['min'] ?? null,
            'b.price <= CAST(? AS DECIMAL(10,3))' => $filters['max'] ?? null,
        ];
        foreach ($criteria as $clause => $value) {
            if ($value !== null) {
                $sql .= ' AND ' . $clause;
                $params[] = $value;
            }
        }
        if (isset($filters['q'])) {
            // LOCATE treats percent signs and underscores as literal characters.
            $term = $filters['q'];
            $isbn = strtoupper(str_replace([' ', '-'], '', $term));
            $sql .= ' AND (LOCATE(?, b.title) > 0 OR LOCATE(?, b.author) > 0 OR b.isbn = ?)';
            array_push($params, $term, $term, $isbn);
        }
        $order = match ($filters['sort'] ?? 'newest') {
            'newest' => 'b.created_at DESC, b.id DESC',
            'oldest' => 'b.created_at ASC, b.id ASC',
            'price_asc' => 'b.price ASC, b.id ASC',
            'price_desc' => 'b.price DESC, b.id DESC',
        };
        $query = $this->db->prepare($sql . " ORDER BY $order LIMIT ? OFFSET ?");
        $query->execute([...$params, $limit, $offset]);
        return $query->fetchAll();
    }

    public function languages(): array
    {
        return $this->db->query('SELECT DISTINCT b.language' . self::PUBLIC_FROM .
            ' AND b.is_sold = 0 ORDER BY b.language')->fetchAll(PDO::FETCH_COLUMN);
    }

    public function sellerWhatsapp(string $id): ?string
    {
        $query = $this->db->prepare('SELECT COALESCE(b.whatsapp_number, u.whatsapp_number)'
            . self::PUBLIC_FROM . ' AND b.id = ? AND b.is_sold = 0
            AND b.whatsapp_enabled = 1 AND u.whatsapp_enabled = 1');
        $query->execute([$id]);
        return $query->fetchColumn() ?: null;
    }

    public function detail(string $id): ?array
    {
        // Direct links remain useful after the seller marks a copy sold.
        $query = $this->db->prepare('SELECT b.id, b.category_id, b.title, b.author, b.isbn, b.description,
            b.price, b.`condition`, b.language, b.publisher, b.publication_year, b.is_sold, b.sold_at, b.created_at,
            u.name AS seller, c.name AS category, c.slug'
            . self::PUBLIC_FROM . ' AND b.id = ?');
        $query->execute([$id]);
        return $query->fetch() ?: null;
    }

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

    public function totals(int $seller): array
    {
        $query = $this->db->prepare('SELECT COUNT(*) AS total, COUNT(CASE WHEN is_sold = 0 THEN 1 END) AS available,
            COUNT(CASE WHEN is_sold = 1 THEN 1 END) AS sold FROM books WHERE seller_id = ? AND deleted_at IS NULL');
        $query->execute([$seller]);
        return $query->fetch();
    }

    public function inventory(int $seller, string $status, int $page): array
    {
        $sql = 'SELECT id, title, author, price, `condition`, is_sold,
                (SELECT id FROM book_images WHERE book_id = books.id AND is_primary = 1) AS cover FROM books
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

    public function save(?string $id, int $actor, array $values, ?array $contact = null): string
    {
        // Column names come exclusively from the constant allowlist.
        $assignments = [];
        $params = [];
        foreach (self::FIELDS as $field) {
            $assignments[] = "`$field` = ?";
            $params[] = $values[$field] === '' ? null : $values[$field];
        }
        if ($contact !== null) {
            $assignments[] = 'whatsapp_enabled = ?, whatsapp_number = ?';
            $params[] = (int) $contact['enabled'];
            $params[] = $contact['number'];
        }
        $columns = implode(', ', $assignments);
        $sql = $id === null ? "INSERT INTO books SET $columns, seller_id = ?" : "UPDATE books SET $columns WHERE id = ?";
        $this->db->prepare($sql)->execute([...$params, $id ?? $actor]);
        return $id ?? $this->db->lastInsertId();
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
