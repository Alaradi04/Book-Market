-- Existing accounts retain their role and activation state. No mailbox has been verified yet.
SET @verification_sql = IF(
    EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE()
        AND table_name = 'users' AND column_name = 'email_verified_at'),
    'SELECT 1',
    'ALTER TABLE users ADD COLUMN email_verified_at DATETIME NULL DEFAULT NULL'
);
PREPARE verification_change FROM @verification_sql;
EXECUTE verification_change;
DEALLOCATE PREPARE verification_change;

CREATE TABLE IF NOT EXISTS email_verifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    email VARCHAR(255) NOT NULL,
    code_hash VARCHAR(255) NOT NULL,
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    expires_at DATETIME NOT NULL,
    consumed_at DATETIME NULL,
    invalidated_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    -- NULL permits multiple historical rows. Close even expired rows before issuing a replacement.
    pending TINYINT GENERATED ALWAYS AS (
        IF(consumed_at IS NULL AND invalidated_at IS NULL, 1, NULL)
    ) STORED,
    CONSTRAINT verification_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT verification_attempts CHECK (attempts <= 5),
    CONSTRAINT verification_expiry CHECK (expires_at > created_at),
    CONSTRAINT verification_consumed CHECK (consumed_at IS NULL OR (
        invalidated_at IS NULL AND attempts < 5 AND consumed_at >= created_at AND consumed_at < expires_at
    )),
    CONSTRAINT verification_invalidated CHECK (invalidated_at IS NULL OR invalidated_at >= created_at),
    UNIQUE KEY one_pending_verification (user_id, pending),
    INDEX verification_expiration (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
