<?php

declare(strict_types=1);

namespace BookLoop\Services;

use BookLoop\Models\Book;
use BookLoop\Models\BookImage;
use InvalidArgumentException;
use BookLoop\Models\Category;
use BookLoop\Models\User;
use PDO;

final class BookService
{
    private Book $books;

    public function __construct(private PDO $db)
    {
        $this->books = new Book($db);
    }

    public static function canManage(array $actor, array $book): bool
    {
        return $actor['role'] === 'admin' || $actor['id'] === $book['seller_id'];
    }

    private static function validIsbn(string $isbn): bool
    {
        $ten = preg_match('/^[0-9]{9}[0-9X]$/D', $isbn);
        if (!$ten && !preg_match('/^97[89][0-9]{10}$/D', $isbn)) {
            return false;
        }
        $sum = 0;
        foreach (str_split($isbn) as $i => $digit) {
            $weight = $ten ? 10 - $i : ($i % 2 ? 3 : 1);
            $sum += ($digit === 'X' ? 10 : (int) $digit) * $weight;
        }
        return $sum % ($ten ? 11 : 10) === 0;
    }

    private function validate(array &$input): array
    {
        $errors = [];
        foreach (Book::FIELDS as $field) {
            $value = $input[$field] ?? '';
            if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
                $errors[$field] = 'Enter valid text.';
                $value = '';
            }
            $input[$field] = trim($value);
        }
        foreach (['title' => 255, 'author' => 255, 'language' => 30, 'publisher' => 150] as $field => $max) {
            if (($field !== 'publisher' && $input[$field] === '') || mb_strlen($input[$field]) > $max) {
                $errors[$field] = "Enter up to $max characters.";
            }
        }
        if (strlen($input['description']) > 65535) {
            $errors['description'] = 'Shorten the description to 65,535 bytes or fewer.';
        }
        if (!preg_match('/^[0-9]{1,7}(\.[0-9]{1,3})?$/D', $input['price'])) {
            $errors['price'] = 'Use 0 to 9999999.999 BHD with up to three decimal places.';
        }
        if (!in_array($input['condition'], ['new', 'used'], true)) {
            $errors['condition'] = 'Choose new or used.';
        }
        $year = $input['publication_year'];
        if ($year !== '' && (!preg_match('/^[1-9][0-9]{0,3}$/D', $year) || (int) $year > (int) date('Y'))) {
            $errors['publication_year'] = 'Choose a year between 1 and ' . date('Y') . '.';
        }
        if ($input['isbn'] !== '') {
            $input['isbn'] = strtoupper(str_replace([' ', '-'], '', $input['isbn']));
            if (!self::validIsbn($input['isbn'])) {
                $errors['isbn'] = 'Enter a valid ISBN-10 or ISBN-13.';
            }
        }
        $category = $input['category_id'];
        if (!preg_match('/^[1-9][0-9]{0,19}$/D', $category) || !(new Category($this->db))->lockForUse($category)) {
            $errors['category_id'] = 'Choose an existing category.';
        }
        return $errors;
    }

    // Only a trusted caller can supply a prepared photo. Never read a path from the form.
    public function change(int $actorId, ?string $id, string $action, array $input, array $photos = []): array
    {
        $detached = [];
        $committing = false;
        try {
            $this->db->beginTransaction();
            $query = $this->db->prepare('SELECT id, role, whatsapp_enabled, whatsapp_number FROM users
                WHERE id = ? AND is_active = 1 AND NOT ' . User::NEEDS_VERIFICATION . ' FOR SHARE');
            $query->execute([$actorId]);
            $actor = $query->fetch();
            if (!$actor) {
                return ['status' => 403];
            }
            if ($id !== null) {
                $book = $this->books->find($id, true);
                if (!$book) {
                    return ['status' => 404];
                }
                if (!self::canManage($actor, $book)) {
                    return ['status' => 403];
                }
            }

            if ($action === 'save') {
                $errors = $this->validate($input);
                $contact = null;
                // Moderation and older forms must leave the seller's consent untouched.
                if (($id === null || $book['seller_id'] === $actorId) && array_key_exists('whatsapp_mode', $input)) {
                    $mode = $input['whatsapp_mode'];
                    $number = $mode === 'custom' ? ProfileService::whatsappNumber($input['whatsapp_number'] ?? null) : null;
                    $enabled = $mode !== 'off';
                    $unchanged = !empty($book['whatsapp_enabled']) && $book['whatsapp_number'] === $number;
                    if (!in_array($mode, ['off', 'profile', 'custom'], true)) {
                        $errors['whatsapp'] = 'Choose a WhatsApp contact option.';
                    } elseif ($mode === 'custom' && $number === null) {
                        $errors['whatsapp'] = 'Enter 8 Bahrain digits or an international number starting with +.';
                    } elseif ($enabled && !$unchanged && (!$actor['whatsapp_enabled'] || ($mode === 'profile' && !$actor['whatsapp_number']))) {
                        $errors['whatsapp'] = 'Set up WhatsApp sharing in your profile first.';
                    } else {
                        $contact = compact('enabled', 'number');
                    }
                }
                if ($id === null && !$photos) {
                    $errors['photo'] = 'Select at least one photo.';
                }
                if ($errors) {
                    return ['status' => 422, 'errors' => $errors];
                }
                $id = $this->books->save($id, $actorId, $input, $contact);
                $detached = (new BookImage($this->db))->sync($id, $photos, $input);
            } elseif ($id !== null && $action === 'status' && in_array($input['is_sold'] ?? null, ['0', '1'], true)) {
                $this->books->setSold($id, $input['is_sold'] === '1');
            } elseif ($id !== null && $action === 'delete' && ($input['confirm'] ?? null) === 'yes') {
                $this->books->remove($id);
            } else {
                return ['status' => 400];
            }
            // If the connection drops during commit, preserve both sets until reconciliation.
            $committing = true;
            $this->db->commit();
            ImageService::remove($detached);
            return ['status' => 303, 'id' => $id];
        } catch (InvalidArgumentException $error) {
            return ['status' => 422, 'errors' => ['photo' => $error->getMessage()]];
        } finally {
            // Validation and access failures also release locks immediately.
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if (!$committing) {
                ImageService::remove($photos);
            }
        }
    }
}
