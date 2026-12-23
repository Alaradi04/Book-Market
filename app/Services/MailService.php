<?php

declare(strict_types=1);

namespace BookLoop\Services;

use PHPMailer\PHPMailer\PHPMailer;

final class MailService
{
    public function send(string $recipient, string $subject, string $body): void
    {
        if (getenv('APP_ENV') === 'production') {
            throw new \RuntimeException('Production email delivery is not configured.');
        }

        // Development only. SMTP stays on the private Compose network.
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = 'mailpit';
        $mail->Port = 1025;
        $mail->Timeout = 5;
        $mail->CharSet = PHPMailer::CHARSET_UTF8;
        $mail->setFrom('no-reply@bookloop.test', 'BookLoop');
        $mail->addAddress($recipient);
        $mail->Subject = $subject;
        $mail->Body = $body;
        $mail->send();
    }
}
