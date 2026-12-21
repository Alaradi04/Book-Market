<?php
$title = match ($data['status']) {
    400 => 'Invalid request',
    403 => 'Access denied',
    404 => 'Page not found',
    405 => 'Method not allowed',
    413 => 'Upload too large. Choose up to five photos of 5 MB each.',
    default => 'Something went wrong',
};
?>
<section class="text-center">
    <p class="eyebrow mb-4">Error <?= $data['status'] ?></p>
    <h1><?= $title ?></h1>
    <a class="btn mt-8" href="/">Return to BookLoop</a>
</section>
