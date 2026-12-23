<?php

declare(strict_types=1);

namespace BookLoop\Services;

use PHPMailer\PHPMailer\PHPMailer;

final class MailService
{
    private function client(): PHPMailer
    {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->CharSet = PHPMailer::CHARSET_UTF8;
        $mail->Timeout = 10;
        $transport = getenv('MAIL_TRANSPORT') ?: 'mailpit';
        if ($transport === 'mailpit' && getenv('APP_ENV') !== 'production') {
            $mail->Host = 'mailpit';
            $mail->Port = 1025;
            $mail->setFrom('no-reply@bookloop.test', 'BookLoop');
            return $mail;
        }
        if (!in_array($transport, ['smtp', 'gmail'], true)) {
            throw new \RuntimeException('Select an available mail transport.');
        }

        $username = trim((string) getenv('SMTP_USERNAME'));
        $password = (string) getenv('SMTP_PASSWORD');
        if ($transport === 'gmail') {
            // Never send the Google credential to a leftover generic SMTP host.
            $host = 'smtp.gmail.com';
            $port = 587;
            $encryption = 'starttls';
            $sender = $username;
            $password = str_replace(' ', '', $password);
            if (!preg_match('/^[a-zA-Z0-9]{16}$/D', $password)) {
                throw new \RuntimeException('Gmail requires a 16-character Google App Password.');
            }
        } else {
            $host = trim((string) getenv('SMTP_HOST'));
            $port = filter_var(getenv('SMTP_PORT'), FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1, 'max_range' => 65535]]);
            $encryption = getenv('SMTP_ENCRYPTION');
            $sender = trim((string) getenv('MAIL_FROM_ADDRESS'));
        }
        if (!filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) || !$port
            || !PHPMailer::validateAddress($sender) || $username === '' || $password === '') {
            throw new \RuntimeException('Missing or invalid SMTP configuration.');
        }
        $mail->SMTPSecure = match ($encryption) {
            'starttls' => PHPMailer::ENCRYPTION_STARTTLS,
            'smtps' => PHPMailer::ENCRYPTION_SMTPS,
            default => throw new \RuntimeException('SMTP requires starttls or smtps.'),
        };
        $mail->Host = $host;
        $mail->Port = $port;
        $mail->SMTPAuth = true;
        $mail->Username = $username;
        $mail->Password = $password;
        $mail->setFrom($sender, 'BookLoop');
        return $mail;
    }

    public function checkConnection(): void
    {
        $mail = $this->client();
        try {
            if (!$mail->smtpConnect()) {
                throw new \RuntimeException('SMTP connection failed.');
            }
        } finally {
            $mail->smtpClose();
        }
    }

    public function send(string $recipient, string $subject, string $body): void
    {
        $mail = $this->client();
        $mail->addAddress($recipient);
        $mail->Subject = $subject;
        $mail->Body = $body;
        $mail->send();
    }
}
