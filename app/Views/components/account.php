<aside class="rounded-3xl bg-[#e6ecdf] p-5 lg:p-6">
    <div class="flex items-center gap-3">
        <?php if ($data['user']['profile_image']): ?>
            <img src="/profile/avatar" alt="" class="size-12 shrink-0 rounded-full object-cover">
        <?php else: ?>
            <span class="grid size-12 shrink-0 place-items-center rounded-full bg-forest font-display text-2xl text-white" aria-hidden="true"><?= $escape(mb_strtoupper(mb_substr($data['user']['name'], 0, 1))) ?></span>
        <?php endif ?>
        <div class="min-w-0">
            <p class="text-xs text-muted">My account</p>
            <p class="font-semibold wrap-anywhere" dir="auto"><?= $escape($data['user']['name']) ?></p>
        </div>
    </div>
    <nav aria-label="Member pages" class="mt-5 flex flex-wrap gap-1 lg:flex-col">
        <?php foreach (['/dashboard' => 'Overview', '/my-books' => 'My books', '/favorites' => 'Favorites', '/profile' => 'Profile'] as $href => $label): ?>
            <a href="<?= $href ?>" class="rounded-xl px-3 py-3 font-semibold hover:underline aria-[current=page]:bg-white"
                <?= $active === $href ? 'aria-current="page"' : '' ?>><?= $label ?></a>
        <?php endforeach ?>
        <?php if ($data['user']['role'] === 'admin'): ?>
            <a class="link px-3 py-3" href="/admin/dashboard">Administration</a>
        <?php endif ?>
    </nav>
    <a class="mt-4 block border-t border-forest/20 pt-4 text-sm underline" href="/profile#whatsapp">WhatsApp settings</a>
</aside>
