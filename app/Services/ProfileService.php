<?php

declare(strict_types=1);

namespace BookLoop\Services;

use BookLoop\Models\User;
use InvalidArgumentException;
use PDO;
use PDOException;

final class ProfileService
{
    public function __construct(private PDO $db)
    {
    }

    public function updateWhatsapp(int $id, array $form): array
    {
        $raw = $form['whatsapp_number'] ?? null;
        $enabled = $form['whatsapp_enabled'] ?? '0';
        if (!is_string($raw) || strlen($raw) > 32 || !in_array($enabled, ['0', '1'], true)) {
            return ['whatsapp' => 'Check your WhatsApp settings and try again.'];
        }
        $number = self::whatsappNumber($raw);
        if ($number === null && trim($raw, ' ') !== '') {
            return ['whatsapp' => 'Enter 8 Bahrain digits or a number starting with + and 7 to 15 digits.'];
        }
        (new User($this->db))->updateWhatsapp($id, $number, $number !== null && $enabled === '1');
        return [];
    }

    public static function whatsappNumber(mixed $raw): ?string
    {
        if (!is_string($raw) || strlen($raw) > 32) {
            return null;
        }
        $number = str_replace([' ', '-'], '', $raw);
        if (preg_match('/^[0-9]{8}$/D', $number)) {
            $number = '+973' . $number;
        }
        if (!preg_match('/^[+][1-9][0-9]{6,14}$/D', $number)
            || (str_starts_with($number, '+973') && strlen($number) !== 12)) {
            return null;
        }
        return $number;
    }

    public function update(array $user, array $values, array $files, bool $passwordOnly, bool $pendingOnly = false): array
    {
        $sensitive = $passwordOnly || $values['email'] !== $user['email'];
        $errors = $passwordOnly
            ? AuthService::passwordErrors($values['password'], $values['confirmation'])
            : AuthService::profileErrors($values['name'], $values['email']);
        if ($errors) {
            return $errors;
        }
        $new = [];
        $committing = false;
        $users = new User($this->db);
        try {
            if (!$passwordOnly) {
                $new = ImageService::prepare($files, profile: true);
            }
            $this->db->beginTransaction();
            $account = $users->lockAccount($user['id']);
            if (!$account || !hash_equals($user['stamp'], User::stamp($account))
                || ($pendingOnly && $account['email_verified_at'] !== null)) {
                return ['account' => 'Account changed. Sign in again.'];
            }
            if ($sensitive) {
                $current = $values['current'];
                if (strlen($current) > 72 || str_contains($current, "\0")
                    || !password_verify($current, $account['password_hash'])) {
                    return ['current' => 'Enter your current password to confirm this change.'];
                }
            }

            $previous = $account['profile_image'];
            if ($passwordOnly) {
                $users->changePassword($user['id'], password_hash($values['password'], PASSWORD_DEFAULT));
            } else {
                if ($values['email'] !== $account['email']) {
                    $this->db->prepare('UPDATE users SET email_verified_at=NULL, email_verification_required=1 WHERE id=?')
                        ->execute([$user['id']]);
                    $this->db->prepare('UPDATE email_verifications SET invalidated_at=NOW()
                        WHERE user_id=? AND pending=1')->execute([$user['id']]);
                }
                $users->updateProfile($user['id'], $values['name'], $values['email'], $new[0] ?? $previous);
            }
            $committing = true;
            $this->db->commit();
            if ($new && $previous) {
                ImageService::remove([$previous], profile: true);
            }
            return [];
        } catch (InvalidArgumentException $error) {
            return ['avatar' => $error->getMessage()];
        } catch (PDOException $error) {
            if (($error->errorInfo[1] ?? null) === 1062) {
                return ['email' => 'This email is already registered.'];
            }
            throw $error;
        } finally {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if (!$committing) {
                ImageService::remove($new, profile: true);
            }
        }
    }
}
