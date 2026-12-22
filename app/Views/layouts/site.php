<?php use BookLoop\Core\Csrf; ?>
<!doctype html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $escape($title) ?> | BookLoop</title>
    <link rel="stylesheet" href="/assets/css/app.css?v=<?= hash_file('sha256', __DIR__ . '/../../../public/assets/css/app.css') ?>">
    <script defer src="/assets/js/site.js?v=<?= hash_file('sha256', __DIR__ . '/../../../public/assets/js/site.js') ?>"></script>
</head>
<body class="flex min-h-screen flex-col">
<a class="sr-only focus:not-sr-only" href="#main">Skip to content</a>
<?php
$path = explode('?', $_SERVER['REQUEST_URI'] ?? '/', 2)[0];
$current = static fn(string $href): string => $path === $href ? ' aria-current="page"' : '';
?>
<header class="site-header border-b border-forest/15">
    <div class="wrap flex flex-wrap items-center justify-between gap-4 py-4 lg:gap-8">
        <a class="brand" href="/" aria-label="BookLoop home"<?= $current('/') ?>>
            <svg width="38" height="34" viewBox="0 0 40 34" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linejoin="round" aria-hidden="true">
                <path d="M20 29Q14 23 2 24V5Q14 4 20 11Q26 4 38 5V24Q26 23 20 29ZM20 11V29"/>
                <path stroke="#b55b37" d="M8 10Q14 11 16 14M8 16Q14 17 16 20M32 10Q26 11 24 14M32 16Q26 17 24 20"/>
            </svg>BookLoop
        </a>
        <button type="button" class="nav-trigger btn small" hidden aria-expanded="false" aria-controls="site-links">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M1 4h16M1 9h16M1 14h16"/>
            </svg>
            Menu
        </button>
        <div id="site-links">
            <nav aria-label="Marketplace">
                <a href="/books"<?= $current('/books') ?>>Browse books</a>
                <a href="/categories"<?= $current('/categories') ?>>Categories</a>
                <?php if ($signedIn): ?>
                    <a href="/favorites"<?= $current('/favorites') ?>>Favorites</a>
                <?php endif ?>
                <a href="/my-books/create" class="text-rust"<?= $current('/my-books/create') ?>>Sell a book</a>
            </nav>
            <nav aria-label="Account">
                <?php if ($signedIn): ?>
                    <details class="account-menu">
                        <summary>
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <circle cx="12" cy="7" r="4"/><path d="M4 21v-2a8 6 0 0 1 16 0v2"/>
                            </svg>
                            My account
                        </summary>
                        <div class="account-links">
                            <?php foreach (['/dashboard' => 'Dashboard', '/my-books' => 'My books', '/profile' => 'My profile'] as $href => $label): ?>
                                <a href="<?= $href ?>"<?= $current($href) ?>><?= $label ?></a>
                            <?php endforeach ?>
                            <?php if ($_SESSION['show_admin_link'] ?? false): ?>
                                <a href="/admin/dashboard"<?= $current('/admin/dashboard') ?>>Administration</a>
                            <?php endif ?>
                            <form action="/logout" method="post" class="mt-1 border-t border-forest/15 pt-1">
                                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                                <button class="w-full text-rust">Sign out</button>
                            </form>
                        </div>
                    </details>
                <?php else: ?>
                    <a href="/login"<?= $current('/login') ?>>Sign in</a>
                    <a class="btn small" href="/register"<?= $current('/register') ?>>Join free</a>
                <?php endif ?>
            </nav>
        </div>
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
