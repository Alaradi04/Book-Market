<?php

declare(strict_types=1);

namespace BookLoop\Models;

use PDO;
use PDOException;

final class Favorite
{
    public function __construct(private PDO $db)
    {
    }

    // Only look up the copies rendered on this page, including repeated homepage cards.
    public function savedIds(int $user, array $books): array
    {
        $ids = array_unique(array_column($books, 'id'));
        if (!$ids) {
            return [];
        }
        $slots = implode(',', array_fill(0, count($ids), '?'));
        $query = $this->db->prepare("SELECT book_id FROM favorites WHERE user_id = ? AND book_id IN ($slots)");
        $query->execute([$user, ...array_values($ids)]);
        return array_fill_keys($query->fetchAll(PDO::FETCH_COLUMN), true);
    }

    public function page(int $user, int $page): array
    {
        $query = $this->db->prepare('SELECT b.id, b.title, b.author, b.price, b.`condition`, b.is_sold,
                u.name AS seller, c.name AS category,
                (SELECT id FROM book_images WHERE book_id=b.id AND is_primary=1) AS cover
            FROM favorites f JOIN books b ON b.id=f.book_id
            JOIN categories c ON c.id=b.category_id JOIN users u ON u.id=b.seller_id
            WHERE f.user_id=? AND b.deleted_at IS NULL AND u.is_active=1
            ORDER BY f.created_at DESC, f.book_id DESC LIMIT 13 OFFSET ?');
        $query->execute([$user, ($page - 1) * 12]);
        return $query->fetchAll();
    }

    public function save(int $user, string $book): bool
    {
        // Check visibility in the same statement as the insert.
        $query = $this->db->prepare('INSERT INTO favorites (user_id, book_id)
            SELECT ?, b.id FROM books b JOIN users u ON u.id=b.seller_id
            WHERE b.id=? AND b.deleted_at IS NULL AND u.is_active=1');
        try {
            $query->execute([$user, $book]);
            return $query->rowCount() === 1;
        } catch (PDOException $error) {
            if (($error->errorInfo[1] ?? null) === 1062) {
                return true;
            }
            throw $error;
        }
    }

    public function remove(int $user, string $book): void
    {
        $this->db->prepare('DELETE FROM favorites WHERE user_id=? AND book_id=?')->execute([$user, $book]);
    }
}
