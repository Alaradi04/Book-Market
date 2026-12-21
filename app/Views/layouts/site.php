<?php use BookLoop\Core\Csrf; ?>
<!doctype html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $escape($title) ?> | BookLoop</title>
    <link rel="stylesheet" href="/assets/css/app.css">
    <script defer src="/assets/js/site.js"></script>
</head>
<body class="flex min-h-screen flex-col">
<a class="sr-only focus:not-sr-only" href="#main">Skip to content</a>
<header class="border-b border-forest/15">
    <div class="wrap flex flex-wrap items-center justify-between gap-2 py-5">
        <a class="brand" href="/" aria-label="BookLoop home">
            <svg width="38" height="34" viewBox="0 0 40 34" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linejoin="round" aria-hidden="true">
                <path d="M20 29Q14 23 2 24V5Q14 4 20 11Q26 4 38 5V24Q26 23 20 29ZM20 11V29"/>
                <path stroke="#b55b37" d="M8 10Q14 11 16 14M8 16Q14 17 16 20M32 10Q26 11 24 14M32 16Q26 17 24 20"/>
            </svg>BookLoop
        </a>
        <nav aria-label="Marketplace" class="order-last mt-3 flex w-full justify-between gap-3 border-t border-forest/10 pt-3 text-sm lg:order-none lg:mt-0 lg:w-auto lg:gap-8 lg:border-0 lg:pt-0">
            <a class="link" href="/books">Browse books</a>
            <a class="link" href="/categories">Categories</a>
            <?php if ($signedIn): ?><a class="link" href="/favorites">Favorites</a><?php endif ?>
            <a class="link text-rust" href="/my-books/create">Sell a book</a>
        </nav>
        <nav aria-label="Account" class="flex items-center gap-3 sm:gap-7">
        <?php if ($signedIn): ?>
            <a class="link" href="/dashboard">Dashboard</a>
            <form action="/logout" method="post">
                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                <button class="btn small">Sign out</button>
            </form>
        <?php else: ?>
            <a class="link" href="/login">Sign in</a>
            <a class="btn small" href="/register">Join free</a>
        <?php endif ?>
        </nav>
    </div>
</header>
<main id="main" class="wrap flex flex-1 flex-col justify-center py-10 lg:py-16">
    <?php if ($feedback = \BookLoop\Core\Session::pull('favorite')): ?>
        <p role="status" class="mb-5 rounded-xl bg-[#e6ecdf] p-4"><?= $escape($feedback) ?></p>
    <?php endif ?>
    <?php if (isset($adminSection)): ?>
        <?php require __DIR__ . '/admin.php'; ?>
    <?php else: ?>
        <?= $content ?>
    <?php endif ?>
</main>
<footer class="border-t border-forest/15">
    <div class="wrap flex flex-wrap justify-between gap-2 py-6 text-sm text-muted">
        <span>© <?= date('Y') ?> BookLoop</span>
        <span>Bahrain</span>
    </div>
</footer>
</body>
</html>
