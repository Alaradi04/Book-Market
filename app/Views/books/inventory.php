<?php
use BookLoop\Core\Csrf;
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
            <div class="mt-5 flex flex-wrap items-center gap-5">
                <a class="link" href="<?= $path ?>/edit">Edit</a>
                <form action="<?= $path ?>/status" method="post">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="_method" value="PATCH">
                    <button class="btn small" name="is_sold" value="<?= $sold ? 0 : 1 ?>">Mark <?= $sold ? 'available' : 'sold' ?></button>
                </form>
                <details>
                    <summary class="cursor-pointer text-red-800">Delete</summary>
                    <form action="<?= $path ?>" method="post" class="mt-3">
                        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                        <input type="hidden" name="_method" value="DELETE">
                        <p>Remove this copy from your inventory?</p>
                        <button name="confirm" value="yes" class="link text-red-800">Yes, delete this book</button>
                    </form>
                </details>
            </div>
        </article>
    <?php endforeach ?>
    <nav aria-label="Pages" class="mt-6 flex gap-5">
        <?php if ($page > 1): ?><a class="link" href="?status=<?= $status ?>&amp;page=<?= $page - 1 ?>">Previous</a><?php endif ?>
        <?php if (count($data['books']) > 12): ?><a class="link" href="?status=<?= $status ?>&amp;page=<?= $page + 1 ?>">Next</a><?php endif ?>
    </nav>
</section>
