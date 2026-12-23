<?php

declare(strict_types=1);

namespace BookLoop\Tests\Feature;

use BookLoop\Models\User;
use BookLoop\Services\EmailVerificationService;
use BookLoop\Services\ProfileService;

require_once __DIR__ . '/DatabaseTestCase.php';

final class EmailVerificationTest extends DatabaseTestCase
{
    private int $id;
    private string $email;
    private EmailVerificationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->email = bin2hex(random_bytes(8)) . '@example.test';
        (new User($this->db))->create('Reader', $this->email, password_hash('fixture-password', PASSWORD_DEFAULT));
        $this->id = (int) $this->db->lastInsertId();
        $this->service = new EmailVerificationService($this->db);
    }

    protected function tearDown(): void
    {
        if (isset($this->id)) {
            $this->db->exec("DELETE FROM users WHERE id=$this->id");
        }
        parent::tearDown();
    }

    private function issue(): string
    {
        self::assertTrue($this->service->send($this->id));
        $inbox = json_decode(file_get_contents('http://mailpit:8025/api/v1/messages'), true, flags: JSON_THROW_ON_ERROR);
        foreach ($inbox['messages'] as $message) {
            if ($message['To'][0]['Address'] === $this->email) {
                self::assertSame(1, preg_match('/code is ([0-9]{6})\./', $message['Snippet'], $match));
                return $match[1];
            }
        }
        self::fail('Verification email missing from isolated Mailpit.');
    }

    private function record(): array
    {
        return $this->db->query("SELECT v.*, u.email_verified_at FROM email_verifications v
            JOIN users u ON u.id=v.user_id WHERE v.user_id=$this->id ORDER BY v.id DESC LIMIT 1")->fetch();
    }

    public function testDeliverySingleUseAndEmailChange(): void
    {
        $code = $this->issue();
        self::assertTrue(password_verify($code, $this->record()['code_hash']));
        self::assertFalse($this->service->send($this->id));
        self::assertTrue($this->service->verify($this->id, $code));
        self::assertNotNull($this->record()['consumed_at']);
        self::assertNotNull($this->record()['email_verified_at']);
        self::assertFalse($this->service->verify($this->id, $code));
        self::assertFalse($this->service->send($this->id));
        $user = (new User($this->db))->active($this->id);
        $profile = new ProfileService($this->db);
        self::assertSame([], $profile->update($user, ['name' => 'Reader', 'email' => 'new-' . $this->email,
            'current' => 'fixture-password'], [], false));
        self::assertNull($this->record()['email_verified_at']);
    }

    public function testAttemptsAndCooldown(): void
    {
        $code = $this->issue();
        $wrong = $code === '000000' ? '000001' : '000000';
        for ($i = 0; $i < 5; $i++) {
            self::assertFalse($this->service->verify($this->id, $wrong));
        }
        self::assertSame(5, $this->record()['attempts']);
        self::assertSame('exhausted', $this->service->status($this->id, $this->email)['state']);
        self::assertNotNull($this->record()['invalidated_at']);
        self::assertFalse($this->service->verify($this->id, $code));
        self::assertFalse($this->service->send($this->id));
        self::assertNull($this->record()['email_verified_at']);
    }

    public function testReplacementExpiryAndInactiveAccount(): void
    {
        $this->issue();
        $first = $this->record();
        $status = $this->service->status($this->id, $this->email);
        self::assertGreaterThan(0, $status['cooldown']);
        self::assertLessThanOrEqual(600, $status['seconds']);
        self::assertSame(600, strtotime($first['expires_at']) - strtotime($first['created_at']));
        $this->db->exec("UPDATE email_verifications SET created_at=NOW()-INTERVAL 60 SECOND WHERE user_id=$this->id");
        $code = $this->issue();
        self::assertNotNull($this->db->query("SELECT invalidated_at FROM email_verifications WHERE id={$first['id']}")->fetchColumn());
        $this->db->exec("UPDATE email_verifications SET created_at=NOW()-INTERVAL 10 MINUTE, expires_at=NOW()
            WHERE user_id=$this->id AND pending=1");
        self::assertFalse($this->service->verify($this->id, $code));
        self::assertSame('expired', $this->service->status($this->id, $this->email)['state']);
        $code = $this->issue();
        $this->db->exec("UPDATE users SET is_active=0 WHERE id=$this->id");
        self::assertFalse($this->service->verify($this->id, $code));
        self::assertNull($this->record()['email_verified_at']);
    }
}
