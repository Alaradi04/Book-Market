<?php

declare(strict_types=1);

use BookLoop\Services\MailService;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/vendor/autoload.php';

if ((getenv('MAIL_TRANSPORT') ?: 'mailpit') !== 'mailpit' || getenv('APP_ENV') === 'production') {
    fwrite(STDERR, "Local Mailpit test only. Use tests/smtp.php to check SMTP.\n");
    exit(1);
}

$subject = 'BookLoop delivery test ' . bin2hex(random_bytes(5));
$recipient = 'reader@example.test';
$body = "Welcome to BookLoop! مرحباً\nThis is a local delivery test. No action is required.";
(new MailService())->send($recipient, $subject, $body);

// Verify this run's message, even when the inbox already contains other mail.
function inboxJson(string $path): array
{
    $context = stream_context_create(['http' => ['timeout' => 3]]);
    $json = file_get_contents('http://mailpit:8025/api/v1/' . $path, false, $context);
    if ($json === false) {
        throw new RuntimeException('Mailpit inbox is unavailable.');
    }
    return json_decode($json, true, flags: JSON_THROW_ON_ERROR);
}

for ($attempt = 0; $attempt < 10; $attempt++) {
    foreach (inboxJson('messages')['messages'] as $item) {
        if ($item['Subject'] !== $subject) {
            continue;
        }
        $message = inboxJson('message/' . rawurlencode($item['ID']));
        if ($message['From']['Address'] !== 'no-reply@bookloop.test'
            || $message['To'][0]['Address'] !== $recipient
            || trim(str_replace("\r\n", "\n", $message['Text'])) !== $body) {
            throw new RuntimeException('Unexpected sender, recipient or message text.');
        }
        echo "PASS $subject received in Mailpit.\n";
        exit(0);
    }
    usleep(200000);
}
throw new RuntimeException('Message did not appear in Mailpit.');
