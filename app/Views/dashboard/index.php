<?php
$title = 'My dashboard';
$active = '/dashboard';
?>
<div class="grid items-start gap-7 lg:grid-cols-[16rem_1fr]">
    <?php require __DIR__ . '/../components/account.php'; ?>
    <section class="min-w-0">
        <?php if ($verified = \BookLoop\Core\Session::pull('verified')): ?>
            <p role="status" class="mb-4 rounded-xl bg-green-100 p-4"><?= $escape($verified) ?></p>
        <?php endif ?>
        <div class="mb-7 flex flex-wrap items-center justify-between gap-4">
            <h1>My dashboard</h1>
            <a class="btn" href="/my-books/create">+ Add a book</a>
        </div>
        <div class="grid gap-3 sm:grid-cols-3">
            <?php foreach (['total' => 'Total books', 'available' => 'Available', 'sold' => 'Sold'] as $key => $label): ?>
                <a class="flex items-center justify-between rounded-2xl border border-forest/15 bg-white p-5 hover:shadow-sm sm:block"
                   href="/my-books<?= $key === 'total' ? '' : '?status=' . $key ?>">
                    <span class="font-semibold"><?= $label ?></span>
                    <strong class="block font-display text-4xl sm:mt-3"><?= $data['totals'][$key] ?></strong>
                </a>
            <?php endforeach ?>
        </div>
        <p class="mt-3 text-sm text-muted">Sold counts reflect your updates. BookLoop does not verify sales.</p>
        <div class="mt-10 mb-5 flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-3xl">Recently added</h2>
            <a class="link" href="/my-books">View all →</a>
        </div>
        <?php if (!$data['recent']): ?>
            <div class="panel text-center">
                <h3 class="font-display text-2xl">Your shelf is empty</h3>
                <a class="link mt-3 inline-block text-rust" href="/my-books/create">List your first book</a>
            </div>
        <?php endif ?>
        <?php foreach ($data['recent'] as $book): ?>
            <article class="mb-3 flex flex-wrap items-center gap-4 rounded-2xl border border-forest/15 bg-white p-4">
                <img class="h-20 w-14 rounded-md bg-stone-100 object-contain" alt=""
                    src="<?= $book['cover'] ? '/images/' . $book['cover'] : '/assets/placeholder.svg' ?>">
                <div class="min-w-24 flex-1 wrap-anywhere">
                    <h3 class="font-display text-xl" dir="auto"><a class="hover:underline" href="/books/<?= $book['id'] ?>"><?= $escape($book['title']) ?></a></h3>
                    <p class="text-sm text-muted"><?= $escape($book['author']) ?></p>
                    <p class="mt-1 text-sm font-semibold">BHD <?= $escape($book['price']) ?> · <?= $book['is_sold'] ? 'Sold' : 'Available' ?></p>
                </div>
                <a class="link text-rust" href="/my-books/<?= $book['id'] ?>/edit">Edit</a>
            </article>
        <?php endforeach ?>
    </section>
</div>
