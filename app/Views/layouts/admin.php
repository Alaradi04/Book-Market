<div class="grid items-start gap-7 lg:grid-cols-[14rem_1fr]">
    <aside class="rounded-3xl bg-forest p-5 text-white">
        <p class="mb-4 font-display text-2xl">Administration</p>
        <nav aria-label="Administration" class="flex flex-wrap gap-1 lg:flex-col">
            <?php foreach (['dashboard' => 'Overview', 'books' => 'Books', 'users' => 'Users', 'categories' => 'Categories'] as $key => $label): ?>
                <a class="rounded-xl px-3 py-3 font-semibold hover:underline aria-[current=page]:bg-white aria-[current=page]:text-forest"
                   href="/admin/<?= $key ?>" <?= $adminSection === $key ? 'aria-current="page"' : '' ?>><?= $label ?></a>
            <?php endforeach ?>
        </nav>
        <a class="mt-5 block border-t border-white/30 pt-4 text-sm hover:underline" href="/">← Marketplace</a>
    </aside>
    <div class="min-w-0">
        <?php if ($notice = \BookLoop\Core\Session::pull('admin')): ?>
            <p role="status" class="mb-5 rounded-xl bg-green-100 p-4"><?= $escape($notice) ?></p>
        <?php endif ?>
        <?= $content ?>
    </div>
</div>
