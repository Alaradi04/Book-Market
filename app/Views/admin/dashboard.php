<?php
$title = 'Administration';
$adminSection = 'dashboard';
$metrics = [
    'users' => 'Registered users', 'active' => 'Active users', 'categories' => 'Categories',
    'books' => 'Total books', 'available' => 'Available', 'sold' => 'Reported sold',
    'new_books' => 'New books', 'used_books' => 'Used books',
];
?>
<p class="eyebrow mb-3">BookLoop administration</p>
<h1 class="mb-7">Marketplace overview</h1>
<dl class="grid grid-cols-2 gap-3 md:grid-cols-4">
    <?php foreach ($metrics as $key => $label): ?>
        <div class="rounded-2xl border border-forest/15 bg-white p-4">
            <dt class="text-sm text-muted"><?= $label ?></dt>
            <dd class="mt-2 font-display text-4xl"><?= $data['stats'][$key] ?></dd>
        </div>
    <?php endforeach ?>
</dl>
<p class="mt-4 text-sm text-muted">Counts include inactive sellers’ inventory and exclude deleted copies. Sales are seller-reported and unverified.</p>
<div class="mt-8 grid gap-5 xl:grid-cols-2">
    <section class="min-w-0 rounded-2xl border border-forest/15 bg-white p-5">
        <h2 class="mb-4 text-2xl">Recently registered</h2>
        <?php foreach ($data['users'] as $row): ?>
            <a class="block border-t border-forest/10 py-3 wrap-anywhere hover:underline" href="/admin/users/<?= $row['id'] ?>">
                <?= $escape($row['name']) ?> <span class="block text-sm text-muted"><?= $escape(substr($row['created_at'], 0, 10)) ?></span>
            </a>
        <?php endforeach ?>
        <a class="link text-rust" href="/admin/users">Manage users →</a>
    </section>
    <section class="min-w-0 rounded-2xl border border-forest/15 bg-white p-5">
        <h2 class="mb-4 text-2xl">Recently added books</h2>
        <?php require __DIR__ . '/recent.php'; ?>
        <a class="link text-rust" href="/admin/books">Manage books →</a>
    </section>
</div>
