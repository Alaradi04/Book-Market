-- Preserve pre-rollout accounts without fabricating a verification timestamp.
SET @registration_sql = IF(
    EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE()
        AND table_name = 'users' AND column_name = 'email_verification_required'),
    'SELECT 1',
    'ALTER TABLE users ADD COLUMN email_verification_required BOOLEAN NOT NULL DEFAULT FALSE
        CHECK (email_verification_required IN (0, 1))'
);
PREPARE registration_change FROM @registration_sql;
EXECUTE registration_change;
DEALLOCATE PREPARE registration_change;
