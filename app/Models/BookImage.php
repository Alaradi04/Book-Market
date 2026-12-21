<?php

declare(strict_types=1);

namespace BookLoop\Models;

use InvalidArgumentException;
use PDO;

final class BookImage
{
    public function __construct(private PDO $db)
    {
    }

    public function gallery(string $book): array
    {
        $query = $this->db->prepare('SELECT id, image_path, is_primary FROM book_images
            WHERE book_id = ? ORDER BY sort_order, id');
        $query->execute([$book]);
        return $query->fetchAll();
    }

    public function visiblePath(string $id, bool $admin): ?string
    {
        $query = $this->db->prepare('SELECT i.image_path FROM book_images i
            JOIN books b ON b.id = i.book_id JOIN users u ON u.id = b.seller_id
            WHERE i.id = ? AND b.deleted_at IS NULL AND (u.is_active = 1 OR ? = 1)');
        $query->execute([$id, (int) $admin]);
        return $query->fetchColumn() ?: null;
    }

    // The caller holds the parent book lock until the entire gallery is committed.
    public function sync(string $book, array $new, array $input): array
    {
        $remove = $input['remove'] ?? [];
        if (!is_array($remove) || !array_is_list($remove) || count($remove) > 5) {
            throw new InvalidArgumentException('Invalid photo selection.');
        }
        $kept = $detached = [];
        $current = null;
        foreach ($this->gallery($book) as $row) {
            $key = 'saved-' . $row['id'];
            if (in_array((string) $row['id'], $remove, true)) {
                $detached[$row['id']] = $row['image_path'];
                continue;
            }
            $kept[$key] = $row['id'];
            if ($row['is_primary']) {
                $current = $key;
            }
        }
        if (count($remove) !== count($detached)) {
            throw new InvalidArgumentException('Photos have changed. Reload the page and try again.');
        }
        $count = count($kept) + count($new);
        if ($count < 1 || $count > 5) {
            throw new InvalidArgumentException('Keep between one and five photos per book.');
        }
        $primary = $input['primary'] ?? $current ?? array_key_first($kept) ?? 'new-0';
        if (!is_string($primary)) {
            throw new InvalidArgumentException('Choose a cover photo.');
        }
        if (!$current && in_array($primary, array_map(fn($id) => 'saved-' . $id, $remove), true)) {
            $primary = array_key_first($kept) ?? 'new-0';
        }

        $this->db->prepare('UPDATE book_images SET is_primary = 0 WHERE book_id = ?')->execute([$book]);
        foreach ($detached as $id => $name) {
            $this->db->prepare('DELETE FROM book_images WHERE book_id = ? AND id = ?')->execute([$book, $id]);
        }
        $insert = $this->db->prepare('INSERT INTO book_images (book_id,image_path,sort_order) VALUES (?,?,?)');
        foreach ($new as $index => $name) {
            $insert->execute([$book, $name, count($kept)]);
            $kept['new-' . $index] = $this->db->lastInsertId();
        }
        if (!isset($kept[$primary])) {
            throw new InvalidArgumentException('Choose a cover from the remaining photos.');
        }
        $this->db->prepare('UPDATE book_images SET is_primary = 1 WHERE book_id = ? AND id = ?')
            ->execute([$book, $kept[$primary]]);
        return array_values($detached);
    }
}
