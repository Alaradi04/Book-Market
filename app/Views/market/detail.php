<?php
$book = $data['book'];
$title = $book['title'];
$photos = $data['photos'];
$metadata = [
    'Language' => $book['language'],
    'ISBN' => $book['isbn'],
    'Publisher' => $book['publisher'],
    'Publication year' => $book['publication_year'],
    'Date added' => date('j M Y', strtotime($book['created_at'])),
];
?>
<nav class="mb-7 flex flex-wrap gap-3" aria-label="Breadcrumb">
    <a class="link" href="/books">Books</a> /
    <a class="link wrap-anywhere" href="/categories/<?= $escape($book['slug']) ?>"><?= $escape($book['category']) ?></a>
</nav>
<article class="grid items-start gap-8 md:grid-cols-2 lg:gap-16">
    <div class="min-w-0">
        <img id="book-photo" class="h-[min(55vh,32rem)] w-full rounded-3xl bg-[#efece3] object-contain p-4"
             src="<?= $photos ? '/images/' . $photos[0]['id'] : '/assets/placeholder.svg' ?>" alt="<?= $escape($title) ?> — cover">
        <?php if (count($photos) > 1): ?>
            <div class="mt-4 grid grid-cols-5 gap-3" role="group" aria-label="Book photos">
                <?php foreach ($photos as $i => $photo): ?>
                    <a href="/images/<?= $photo['id'] ?>" data-thumbnail aria-current="<?= $i ? 'false' : 'true' ?>"
                       class="rounded-xl bg-white p-1 aria-[current=true]:ring-2 aria-[current=true]:ring-forest">
                        <img class="aspect-square w-full object-contain" src="/images/<?= $photo['id'] ?>" alt="<?= $escape($title) ?> — photo <?= $i + 1 ?>">
                    </a>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </div>
    <div class="min-w-0 wrap-anywhere">
        <p class="eyebrow mb-5"><?= $book['is_sold'] ? 'Sold' : 'Available' ?> · <?= ucfirst($book['condition']) ?></p>
        <h1><?= $escape($title) ?></h1>
        <p class="mt-3 text-xl text-muted">by <?= $escape($book['author']) ?></p>
        <div class="my-6 flex flex-wrap items-center justify-between gap-3">
            <p class="text-2xl font-semibold">BHD <?= $escape($book['price']) ?></p>
            <?php if ($signedIn):
                $copy = $book;
                $showLabel = true;
                require __DIR__ . '/../components/favorite.php';
            endif ?>
        </div>
        <div class="rounded-2xl bg-[#e6ecdf] p-5">
            <p>Listed by <strong><?= $escape($book['seller']) ?></strong></p>
            <?php if ($book['is_sold']): ?>
                <p class="mt-2 text-sm text-muted">This copy is sold. Seller contact is unavailable.</p>
            <?php elseif (!$signedIn): ?>
                <a class="link mt-2 inline-block underline" href="/login">Sign in to contact the seller</a>
            <?php elseif ($data['contact']): ?>
                <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                    <bdi dir="ltr" class="font-semibold wrap-anywhere"><?= $escape($data['contact']['number']) ?></bdi>
                    <a class="btn small" href="<?= $escape($data['contact']['url']) ?>" target="_blank" rel="noopener noreferrer">
                        Contact via WhatsApp
                    </a>
                </div>
            <?php else: ?>
                <p class="mt-2 text-sm text-muted">WhatsApp contact is unavailable for this book.</p>
            <?php endif ?>
        </div>
        <?php if ($book['description'] !== null): ?>
            <h2 class="mt-7 text-2xl">About this copy</h2>
            <p class="mt-3 whitespace-pre-line text-muted"><?= $escape($book['description']) ?></p>
        <?php endif ?>
        <dl class="mt-6">
            <?php foreach ($metadata as $label => $value): if ($value === null) continue; ?>
                <div class="flex justify-between gap-5 border-t border-forest/15 py-3">
                    <dt class="text-muted"><?= $label ?></dt><dd class="text-end"><?= $escape((string) $value) ?></dd>
                </div>
            <?php endforeach ?>
        </dl>
    </div>
</article>
<?php if ($data['related']): ?>
    <section class="mt-16">
        <h2 class="mb-6 text-3xl">More in <?= $escape($book['category']) ?></h2>
        <?php $items = $data['related']; require __DIR__ . '/../components/books.php'; ?>
    </section>
<?php endif ?>
