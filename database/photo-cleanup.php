<?php

declare(strict_types=1);

use BookLoop\Core\Database;
use BookLoop\Services\ImageService;

require dirname(__DIR__) . '/vendor/autoload.php';

if (PHP_SAPI !== 'cli' || getenv('DB_DATABASE') !== 'bookloop') {
    throw new RuntimeException('Run only in the BookLoop application container');
}
$db = Database::connect();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'bookloop') {
    throw new RuntimeException('Unexpected database');
}

// Never delete newly staged files or files retained by soft-deleted books.
$cutoff = time() - 86400;
$apply = ($argv[1] ?? '') === '--apply';
$referenced = $db->prepare('SELECT 1 FROM book_images WHERE image_path = ? LIMIT 1');
$count = 0;
foreach (new DirectoryIterator(ImageService::DIRECTORY) as $entry) {
    $name = $entry->getFilename();
    if (!ImageService::path($name) || $entry->getMTime() >= $cutoff) {
        continue;
    }
    $referenced->execute([$name]);
    if ($referenced->fetchColumn()) {
        continue;
    }
    echo "Unreferenced: $name\n";
    $count++;
    if ($apply) {
        ImageService::remove([$name]);
    }
}
echo "Candidates: $count\n";
if (!$apply) {
    echo "Dry run only. No files removed.\n";
}
