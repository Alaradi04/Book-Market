<?php if (!$items): ?>
    <div class="rounded-2xl border border-dashed border-forest/30 p-8 text-center">
        <p class="text-muted">No available copies here yet.</p>
        <a class="link mt-2 inline-block" href="/my-books/create">List a book</a>
    </div>
<?php else: ?>
<div class="grid grid-cols-2 gap-4 md:grid-cols-3 <?= ($active ?? '') === '/favorites' ? 'lg:grid-cols-3' : 'lg:grid-cols-4' ?> lg:gap-6">
    <?php foreach ($items as $item): ?>
        <article class="relative min-w-0">
            <a class="group flex h-full flex-col overflow-hidden rounded-2xl border border-forest/10 bg-white transition-shadow hover:shadow-md" href="/books/<?= $item['id'] ?>">
                <div class="relative bg-[#efece3] p-4">
                    <img class="aspect-[4/5] w-full object-contain" loading="lazy"
                         src="<?= $item['cover'] ? '/images/' . $item['cover'] : '/assets/placeholder.svg' ?>"
                         alt="Cover of <?= $escape($item['title']) ?>">
                    <span class="absolute start-2 top-2 rounded-full bg-white px-2 py-1 text-xs font-semibold"><?= ucfirst($item['condition']) ?></span>
                    <?php if (!empty($item['is_sold'])): ?>
                        <span class="absolute bottom-2 start-2 rounded-full bg-forest px-3 py-1 text-sm font-semibold text-white">Sold</span>
                    <?php endif ?>
                </div>
                <div class="flex flex-1 flex-col gap-1 p-3 wrap-anywhere sm:p-5">
                    <span class="text-xs font-semibold text-rust"><?= $escape($item['category']) ?></span>
                    <h3 class="font-display text-xl leading-tight group-hover:underline"><?= $escape($item['title']) ?></h3>
                    <p class="mb-3 text-sm text-muted"><?= $escape($item['author']) ?></p>
                    <p class="mt-auto font-semibold">BHD <?= $escape($item['price']) ?></p>
                    <p class="text-xs text-muted">Listed by <?= $escape($item['seller']) ?></p>
                </div>
            </a>
            <?php if ($signedIn): ?>
                <div class="absolute end-2 top-2">
                    <?php
                    $copy = $item;
                    $showLabel = false;
                    require __DIR__ . '/favorite.php';
                    ?>
                </div>
            <?php endif ?>
        </article>
    <?php endforeach ?>
</div>
<?php endif ?>
