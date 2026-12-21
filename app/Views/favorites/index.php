<?php
$title = 'Favorites';
$active = '/favorites';
$page = $data['page'];
$items = array_slice($data['books'], 0, 12);
?>
<div class="grid items-start gap-7 lg:grid-cols-[16rem_1fr]">
    <?php require __DIR__ . '/../components/account.php'; ?>
    <section class="min-w-0">
        <h1 class="mb-6">Favorites</h1>
        <?php if (!$items): ?>
            <div class="panel text-center">
                <h2 class="text-3xl">No saved books to show</h2>
                <p class="my-4 text-muted">Select the heart on a book to save it here.</p>
                <a href="/books" class="btn">Browse books</a>
            </div>
        <?php else: ?>
            <?php require __DIR__ . '/../components/books.php'; ?>
            <?php if ($page > 1 || count($data['books']) > 12): ?>
                <nav class="mt-7 flex justify-center gap-6" aria-label="Favorites pages">
                    <?php if ($page > 1): ?><a class="link" href="?page=<?= $page - 1 ?>">Previous</a><?php endif ?>
                    <span>Page <?= $page ?></span>
                    <?php if (count($data['books']) > 12): ?><a class="link" href="?page=<?= $page + 1 ?>">Next</a><?php endif ?>
                </nav>
            <?php endif ?>
        <?php endif ?>
    </section>
</div>
