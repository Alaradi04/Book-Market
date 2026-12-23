<?php

declare(strict_types=1);

use BookLoop\Services\MailService;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/vendor/autoload.php';

if (!in_array(getenv('MAIL_TRANSPORT'), ['smtp', 'gmail'], true)) {
    fwrite(STDERR, "SMTP is not selected. No connection attempted.\n");
    exit(1);
}

try {
    (new MailService())->checkConnection();
    echo "SMTP connection and authentication succeeded. No email sent.\n";
} catch (Throwable $error) {
    fwrite(STDERR, "SMTP check failed. Check the host, port, encryption, credentials and sender address.\n");
    exit(1);
}
