USE bookloop_test;
DROP PROCEDURE IF EXISTS verify_marketplace;
-- A session-local transaction keeps all fixtures out of the persisted dataset.
DELIMITER //
CREATE PROCEDURE verify_marketplace()
BEGIN
    DECLARE rejected INT DEFAULT 0;
    DECLARE seller BIGINT UNSIGNED;
    DECLARE category BIGINT UNSIGNED;
    DECLARE copy_id BIGINT UNSIGNED;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;
    IF (SELECT COUNT(*) FROM categories) <> 13 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Expected 13 seeded categories';
    END IF;
    SELECT id INTO category FROM categories WHERE slug = 'science';
    INSERT INTO users (name,email,password_hash) VALUES ('Test','fixture@example.invalid','disabled');
    SET seller = LAST_INSERT_ID();
    INSERT INTO books (seller_id,category_id,title,author,isbn,price,`condition`,language) VALUES
        (seller,category,'Copy','Author','9780306406157',1.125,'used','English'),
        (seller,category,'Copy','Author','9780306406157',0,'new','English');
    SET copy_id = LAST_INSERT_ID();
    INSERT INTO favorites (user_id,book_id) VALUES (seller,copy_id);
    INSERT INTO book_images (book_id,image_path,is_primary) VALUES
        (copy_id,'a.jpg',1),(copy_id,'b.jpg',0),(copy_id,'c.jpg',0);
    BEGIN
        DECLARE CONTINUE HANDLER FOR 1062 SET rejected = rejected + 1;
        DECLARE CONTINUE HANDLER FOR 3819 SET rejected = rejected + 1;
        DECLARE CONTINUE HANDLER FOR 1451 SET rejected = rejected + 1;
        DECLARE CONTINUE HANDLER FOR 1452 SET rejected = rejected + 1;
        INSERT INTO favorites (user_id,book_id) VALUES (seller,copy_id);
        INSERT INTO users (name,email,password_hash) VALUES ('Duplicate','fixture@example.invalid','disabled');
        UPDATE book_images SET is_primary = 1 WHERE book_id = copy_id AND image_path = 'b.jpg';
        UPDATE books SET price = -1 WHERE id = copy_id;
        UPDATE books SET is_sold = 1 WHERE id = copy_id;
        UPDATE books SET category_id = 0 WHERE id = copy_id;
        DELETE FROM categories WHERE id = category;
    END;
    IF rejected <> 7 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Expected seven constraint violations';
    END IF;
    UPDATE books SET is_sold = 1, sold_at = NOW() WHERE id = copy_id;
    UPDATE books SET is_sold = 0, sold_at = NULL WHERE id = copy_id;
    EXPLAIN SELECT id FROM books WHERE deleted_at IS NULL AND is_sold = 0
        ORDER BY created_at DESC, id DESC LIMIT 12;
    EXPLAIN SELECT id FROM books WHERE deleted_at IS NULL AND is_sold = 0
        ORDER BY price, id LIMIT 12;
    ROLLBACK;
END//
DELIMITER ;
CALL verify_marketplace();
DROP PROCEDURE verify_marketplace;
