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
