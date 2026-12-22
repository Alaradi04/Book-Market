-- Each ALTER is atomic. A retry skips a completed table and rejects a partial pair.
SET @contact_sql = IF(
    (SELECT COUNT(*) FROM information_schema.columns
     WHERE table_schema = DATABASE() AND table_name = 'users'
       AND column_name IN ('whatsapp_number', 'whatsapp_enabled')) = 2,
    'SELECT 1',
    'ALTER TABLE users
        ADD COLUMN whatsapp_number VARCHAR(16) CHARACTER SET ascii DEFAULT NULL,
        ADD COLUMN whatsapp_enabled BOOLEAN NOT NULL DEFAULT FALSE,
        ADD CONSTRAINT users_whatsapp_flag CHECK (whatsapp_enabled IN (0, 1)),
        ADD CONSTRAINT users_whatsapp_format CHECK (
            whatsapp_number IS NULL OR REGEXP_LIKE(whatsapp_number, ''^[+][1-9][0-9]{1,14}$'')
        )'
);
PREPARE contact_change FROM @contact_sql;
EXECUTE contact_change;
DEALLOCATE PREPARE contact_change;

-- Each ALTER is atomic. A retry skips a completed table and rejects a partial pair.
SET @contact_sql = IF(
    (SELECT COUNT(*) FROM information_schema.columns
     WHERE table_schema = DATABASE() AND table_name = 'books'
       AND column_name IN ('whatsapp_number', 'whatsapp_enabled')) = 2,
    'SELECT 1',
    'ALTER TABLE books
        ADD COLUMN whatsapp_number VARCHAR(16) CHARACTER SET ascii DEFAULT NULL,
        ADD COLUMN whatsapp_enabled BOOLEAN NOT NULL DEFAULT FALSE,
        ADD CONSTRAINT books_whatsapp_flag CHECK (whatsapp_enabled IN (0, 1)),
        ADD CONSTRAINT books_whatsapp_format CHECK (
            whatsapp_number IS NULL OR REGEXP_LIKE(whatsapp_number, ''^[+][1-9][0-9]{1,14}$'')
        )'
);
PREPARE contact_change FROM @contact_sql;
EXECUTE contact_change;
DEALLOCATE PREPARE contact_change;
