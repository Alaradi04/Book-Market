<?php
$title = 'My books';
$page = $data['page'];
$status = $data['status'];
?>
<section class="mx-auto w-full max-w-4xl">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1>My books</h1>
        <a href="/my-books/create" class="btn">Add a book</a>
    </div>
    <nav aria-label="Availability" class="my-7 flex gap-5">
        <?php foreach (['all', 'available', 'sold'] as $filter): ?>
            <a class="link aria-[current=page]:underline" href="?status=<?= $filter ?>" <?= $status === $filter ? 'aria-current="page"' : '' ?>><?= ucfirst($filter) ?></a>
        <?php endforeach ?>
    </nav>
    <?php if ($data['notice']): ?><p class="mb-4" role="status"><?= $escape($data['notice']) ?></p><?php endif ?>
    <?php if (!$data['books']): ?>
        <div class="panel text-center">
            <h2 class="text-3xl">No books here yet</h2>
            <p class="mt-3 text-muted">Add a book or check another availability filter.</p>
        </div>
    <?php endif ?>
    <?php foreach (array_slice($data['books'], 0, 12) as $book):
        $path = '/my-books/' . $book['id'];
        $sold = $book['is_sold'];
    ?>
        <article class="panel mb-4 flow-root">
            <img class="float-start me-5 mb-3 h-32 w-24 rounded-lg bg-stone-100 object-contain" loading="lazy"
                src="<?= $book['cover'] ? '/images/' . $book['cover'] : '/assets/placeholder.svg' ?>" alt="Cover of <?= $escape($book['title']) ?>">
            <p class="eyebrow"><?= $sold ? 'Sold' : 'Available' ?> · <?= ucfirst($book['condition']) ?></p>
            <h2 class="my-3 text-3xl wrap-anywhere"><?= $escape($book['title']) ?></h2>
            <p class="wrap-anywhere"><?= $escape($book['author']) ?> · BHD <?= $escape($book['price']) ?></p>
            <?php require __DIR__ . '/../components/book-actions.php'; ?>
        </article>
    <?php endforeach ?>
    <nav aria-label="Pages" class="mt-6 flex gap-5">
        <?php if ($page > 1): ?><a class="link" href="?status=<?= $status ?>&amp;page=<?= $page - 1 ?>">Previous</a><?php endif ?>
        <?php if (count($data['books']) > 12): ?><a class="link" href="?status=<?= $status ?>&amp;page=<?= $page + 1 ?>">Next</a><?php endif ?>
    </nav>
</section>
