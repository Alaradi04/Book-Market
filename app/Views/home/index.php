<?php $title = 'Books in Bahrain'; ?>
<section class="grid items-center gap-6 md:grid-cols-2">
    <div>
        <p class="eyebrow mb-6">Bahrain’s book marketplace</p>
        <h1 class="hero">Good books<br>deserve <em class="text-rust">another</em><br>chapter.</h1>
        <p class="mt-6 max-w-md text-lg leading-relaxed text-muted">A place to find new and used books and pass your favourites on to readers across Bahrain.</p>
        <div class="mt-8 flex flex-wrap items-center gap-6">
            <a class="btn" href="<?= $signedIn ? '/dashboard' : '/register' ?>">
                <?= $signedIn ? 'My dashboard' : 'Join BookLoop' ?> <span aria-hidden="true">→</span>
            </a>
            <a class="link" href="#about">How it works</a>
        </div>
    </div>
    <img src="/assets/books.svg" width="600" height="500" alt="" class="mx-auto w-full max-w-lg lg:max-w-none">
</section>
<section id="about" class="mt-12 rounded-3xl bg-[#e6ecdf] p-7 sm:p-10">
    <p class="eyebrow mb-6">Coming to BookLoop</p>
    <div class="grid gap-7 md:grid-cols-3">
    <?php foreach ([
        ['Find your next read', 'Search by title, author or ISBN.'],
        ['Keep a reading list', 'Save books to your favourites for later.'],
        ['Pass a book on', 'List a copy with photos and a price in BHD.'],
    ] as $i => [$heading, $description]): ?>
        <div class="flex gap-4">
            <span class="font-display text-2xl italic text-rust">0<?= $i + 1 ?></span>
            <div><h2 class="mb-2 text-2xl"><?= $heading ?></h2><p class="text-muted"><?= $description ?></p></div>
        </div>
    <?php endforeach ?>
    </div>
</section>
