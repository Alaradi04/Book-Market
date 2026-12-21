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

    public function update(array $user, array $values, array $files, bool $passwordOnly): array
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
            if (!$account || !hash_equals($user['stamp'], User::stamp($account))) {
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
