<?php

declare(strict_types=1);

namespace BookLoop\Services;

use PDO;

final class EmailVerificationService
{
    public function __construct(private PDO $db)
    {
    }

    // Callers must derive the account ID from trusted registration or session state.
    public function send(int $userId): bool
    {
        $this->db->beginTransaction();
        try {
            $email = $this->lockRecipient($userId);
            if ($email === null) {
                return false;
            }
            // Include exhausted and invalidated codes in the cooldown.
            $recent = $this->db->prepare('SELECT 1 FROM email_verifications
                WHERE user_id=? AND created_at > NOW() - INTERVAL 60 SECOND LIMIT 1');
            $recent->execute([$userId]);
            if ($recent->fetchColumn()) {
                return false;
            }

            $this->db->prepare('UPDATE email_verifications SET invalidated_at=NOW()
                WHERE user_id=? AND pending=1')->execute([$userId]);
            $code = sprintf('%06d', random_int(0, 999999));
            $this->db->prepare('INSERT INTO email_verifications (user_id,email,code_hash,expires_at)
                VALUES (?,?,?,NOW() + INTERVAL 10 MINUTE)')
                ->execute([$userId, $email, password_hash($code, PASSWORD_DEFAULT)]);

            // An SMTP exception rolls back both the replacement and the invalidation.
            (new MailService())->send($email, 'Verify your BookLoop email',
                "Your BookLoop verification code is $code.\n\nIt expires in 10 minutes. Never share this code.\n"
                . "If you did not request it, you can ignore this message.");
            $this->db->commit();
            return true;
        } finally {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
        }
    }

    public function verify(int $userId, #[\SensitiveParameter] string $code): bool
    {
        $this->db->beginTransaction();
        try {
            $email = $this->lockRecipient($userId);
            if ($email === null) {
                return false;
            }
            $query = $this->db->prepare('SELECT id,email,code_hash,attempts FROM email_verifications
                WHERE user_id=? AND pending=1 AND attempts < 5 AND expires_at > NOW() FOR UPDATE');
            $query->execute([$userId]);
            $record = $query->fetch();
            if (!$record || $record['email'] !== $email) {
                return false;
            }
            if (!preg_match('/^[0-9]{6}$/D', $code) || !password_verify($code, $record['code_hash'])) {
                $this->db->prepare('UPDATE email_verifications SET attempts=attempts+1,
                    invalidated_at=IF(?, NOW(), NULL) WHERE id=?')
                    ->execute([(int) ($record['attempts'] === 4), $record['id']]);
                $this->db->commit();
                return false;
            }

            // Recheck expiry after the password hash comparison.
            $consume = $this->db->prepare('UPDATE email_verifications SET consumed_at=NOW()
                WHERE id=? AND pending=1 AND expires_at > NOW()');
            $consume->execute([$record['id']]);
            if ($consume->rowCount() !== 1) {
                return false;
            }
            $this->db->prepare('UPDATE users SET email_verified_at=NOW() WHERE id=?')->execute([$userId]);
            $this->db->commit();
            return true;
        } finally {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
        }
    }

    private function lockRecipient(int $userId): ?string
    {
        $query = $this->db->prepare('SELECT email FROM users
            WHERE id=? AND is_active=1 AND email_verified_at IS NULL FOR UPDATE');
        $query->execute([$userId]);
        return $query->fetchColumn() ?: null;
    }
}
