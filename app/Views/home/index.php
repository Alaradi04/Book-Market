<?php $title = 'Books in Bahrain'; ?>
<section class="grid items-center gap-6 md:grid-cols-2">
    <div>
        <p class="eyebrow mb-6">Bahrain’s book marketplace</p>
        <h1 class="hero">Good books<br>deserve <em class="text-rust">another</em><br>chapter.</h1>
        <p class="mt-6 max-w-md text-lg leading-relaxed text-muted">A place to find new and used books and pass your favourites on to readers across Bahrain.</p>
        <form action="/books" method="get" role="search" class="mt-7">
            <?php require __DIR__ . '/../components/search.php'; ?>
        </form>
        <div class="mt-5 flex flex-wrap items-center gap-6">
            <a class="link" href="/books">Browse books <span aria-hidden="true">→</span></a>
            <a class="link" href="/my-books/create">Sell a book</a>
        </div>
    </div>
    <img src="/assets/books.svg" width="600" height="500" alt="" class="mx-auto w-full max-w-lg lg:max-w-none">
</section>
<section class="mt-10 rounded-3xl bg-[#e6ecdf] p-7 sm:p-9">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-3xl">Featured categories</h2>
        <a class="link" href="/categories">All categories →</a>
    </div>
    <div class="flex flex-wrap gap-3">
        <?php foreach ($data['categories'] as $category): ?>
            <a class="rounded-full bg-white px-4 py-3 text-sm font-semibold wrap-anywhere hover:underline" href="/categories/<?= $escape($category['slug']) ?>">
                <?= $escape($category['name']) ?> <span class="ms-1 text-muted"><?= $category['available'] ?></span>
            </a>
        <?php endforeach ?>
    </div>
</section>
<?php foreach (['recent' => 'Recently added', 'new' => 'New books', 'used' => 'Used books'] as $key => $heading):
    $items = $data[$key];
    if (!$items && $key !== 'recent') continue;
?>
    <section class="mt-14">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-3xl"><?= $heading ?></h2>
            <a class="link" href="/books<?= $key === 'recent' ? '' : '?condition=' . $key ?>">View all →</a>
        </div>
        <?php require __DIR__ . '/../components/books.php'; ?>
    </section>
<?php endforeach ?>
