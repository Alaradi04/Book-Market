<?php

declare(strict_types=1);

namespace BookLoop\Tests\Feature;

use BookLoop\Models\Book;
use BookLoop\Models\Favorite;
use BookLoop\Models\User;
use BookLoop\Services\AuthService;

require_once __DIR__ . '/DatabaseTestCase.php';

final class MarketplaceTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->db->beginTransaction();
    }

    protected function tearDown(): void
    {
        if (isset($this->db) && $this->db->inTransaction()) {
            $this->db->rollBack();
        }
        parent::tearDown();
    }

    public function testVerificationHistoryAndPendingCodeLimits(): void
    {
        $email = 'verification@example.invalid';
        (new User($this->db))->create('Reader', $email, 'disabled');
        $id = (int) $this->db->lastInsertId();
        self::assertNull($this->db->query("SELECT email_verified_at FROM users WHERE id=$id")->fetchColumn());
        $issue = $this->db->prepare("INSERT INTO email_verifications (user_id,email,code_hash,expires_at)
            VALUES (?,?,'fixture-hash',CURRENT_TIMESTAMP + INTERVAL 10 MINUTE)");
        $issue->execute([$id, $email]);
        $pending = "UPDATE email_verifications SET %s WHERE user_id=$id AND pending=1";
        foreach ([
            1062 => fn() => $issue->execute([$id, $email]),
            3819 => fn() => $this->db->exec(sprintf($pending, 'attempts=6')),
        ] as $expected => $operation) {
            try {
                $operation();
                self::fail('The database should reject this verification change.');
            } catch (\PDOException $error) {
                self::assertSame($expected, $error->errorInfo[1]);
            }
        }
        $this->db->exec(sprintf($pending, 'invalidated_at=CURRENT_TIMESTAMP'));
        $issue->execute([$id, $email]);
        $this->db->exec(sprintf($pending, 'consumed_at=CURRENT_TIMESTAMP'));
        $issue->execute([$id, $email]);
        $counts = "SELECT COUNT(*), COUNT(pending) FROM email_verifications WHERE user_id=$id";
        self::assertSame([3, 1], $this->db->query($counts)->fetch(\PDO::FETCH_NUM));
        $this->db->exec("DELETE FROM users WHERE id=$id");
        self::assertSame([0, 0], $this->db->query($counts)->fetch(\PDO::FETCH_NUM));
    }

    public function testRegistrationHashesPasswordAndRejectsDuplicateEmail(): void
    {
        $users = new User($this->db);
        $auth = new AuthService($users);
        $email = 'member@example.invalid';
        $password = bin2hex(random_bytes(16));
        self::assertSame([], $auth->register('Member', $email, $password, $password));
        $row = $users->credentials($email);
        self::assertNotSame($password, $row['password_hash']);
        self::assertTrue(password_verify($password, $row['password_hash']));
        self::assertSame('user', $users->active($row['id'])['role']);
        self::assertArrayHasKey('email', $auth->register('Other', $email, $password, $password));
        self::assertNull($auth->authenticate($email, 'incorrect'));
        self::assertSame($row['id'], $auth->authenticate($email, $password)['id']);
    }

    public function testContactDefaultsAndPublicDetailPrivacy(): void
    {
        (new User($this->db))->create('Seller', 'contact@example.invalid', 'disabled');
        $seller = (int) $this->db->lastInsertId();
        $this->db->exec("INSERT INTO books (seller_id, category_id, title, author, price, `condition`, language)
            SELECT $seller, MIN(id), 'Fixture', 'Author', 1, 'new', 'English' FROM categories");
        $id = (int) $this->db->lastInsertId();
        foreach (['users' => $seller, 'books' => $id] as $table => $key) {
            $row = $this->db->query("SELECT whatsapp_number, whatsapp_enabled FROM $table WHERE id = $key")->fetch();
            self::assertNull($row['whatsapp_number']);
            self::assertSame(0, $row['whatsapp_enabled']);
            $this->db->exec("UPDATE $table SET whatsapp_number = '+12025550123', whatsapp_enabled = 1 WHERE id = $key");
        }
        $detail = (new Book($this->db))->detail((string) $id);
        self::assertArrayNotHasKey('whatsapp_number', $detail);
        self::assertArrayNotHasKey('whatsapp_enabled', $detail);
    }

    public function testSoldCopyStaysSavedUntilRemovedAndCanBeRelisted(): void
    {
        $users = new User($this->db);
        $users->create('Seller', 'seller@example.invalid', 'disabled');
        $seller = (int) $this->db->lastInsertId();
        $users->create('Reader', 'reader@example.invalid', 'disabled');
        $reader = (int) $this->db->lastInsertId();
        $books = new Book($this->db);
        $values = [
            'title' => 'Fixture', 'author' => 'Example', 'language' => 'English',
            'category_id' => $this->db->query('SELECT MIN(id) FROM categories')->fetchColumn(),
            'price' => '1.250', 'condition' => 'new', 'isbn' => '9780306406157',
        ] + array_fill_keys(Book::FIELDS, '');
        $id = $books->save(null, $seller, $values);
        $favorites = new Favorite($this->db);
        self::assertTrue($favorites->save($reader, $id));
        self::assertTrue($favorites->save($reader, $id));
        self::assertCount(1, $favorites->page($reader, 1));
        $books->setSold($id, true);
        self::assertSame([], $books->available());
        self::assertSame(1, $favorites->page($reader, 1)[0]['is_sold']);
        self::assertNotNull($books->detail($id)['sold_at']);
        $favorites->remove($reader, $id);
        self::assertSame([], $favorites->page($reader, 1));
        $books->setSold($id, false);
        self::assertNull($books->detail($id)['sold_at']);
        self::assertSame((int) $id, $books->available()[0]['id']);
        $books->remove($id);
        self::assertNull($books->detail($id));
    }
}
