<?php

declare(strict_types=1);

namespace BookLoop\Tests\Unit;

use BookLoop\Services\MailService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MailServiceTest extends TestCase
{
    public static function invalidSettings(): array
    {
        return [
            'production capture' => ['MAIL_TRANSPORT', 'mailpit', 'transport'],
            'unknown transport' => ['MAIL_TRANSPORT', 'other', 'transport'],
            'invalid Google App Password' => ['MAIL_TRANSPORT', 'gmail', 'Google App Password'],
            'plaintext' => ['SMTP_ENCRYPTION', 'none', 'starttls'],
            'missing password' => ['SMTP_PASSWORD', '', 'configuration'],
            'invalid port' => ['SMTP_PORT', '65536', 'configuration'],
            'invalid sender' => ['MAIL_FROM_ADDRESS', 'invalid', 'configuration'],
            'multiple hosts' => ['SMTP_HOST', 'a.test;b.test', 'configuration'],
        ];
    }

    #[DataProvider('invalidSettings')]
    public function testRejectsInvalidConfiguration(string $key, string $value, string $message): void
    {
        $config = [
            'APP_ENV' => 'production', 'MAIL_TRANSPORT' => 'smtp', 'SMTP_ENCRYPTION' => 'starttls',
            'SMTP_HOST' => 'smtp.example.test', 'SMTP_PORT' => '587', 'SMTP_USERNAME' => 'fixture',
            'SMTP_PASSWORD' => 'fixture', 'MAIL_FROM_ADDRESS' => 'sender@example.test',
        ];
        $config[$key] = $value;
        $original = [];
        try {
            foreach ($config as $name => $setting) {
                $original[$name] = getenv($name);
                putenv("$name=$setting");
            }
            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage($message);
            (new MailService())->checkConnection();
        } finally {
            foreach ($original as $name => $setting) {
                putenv($setting === false ? $name : "$name=$setting");
            }
        }
    }
}
