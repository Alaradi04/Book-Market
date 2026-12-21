<?php $title = 'Categories'; ?>
<section>
    <p class="eyebrow mb-4">Explore the shelves</p>
    <h1 class="mb-9">Categories</h1>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($data['categories'] as $category): ?>
            <a class="rounded-2xl border border-forest/15 bg-white p-6 transition-colors hover:bg-[#e6ecdf]" href="/categories/<?= $escape($category['slug']) ?>">
                <h2 class="mb-3 text-2xl wrap-anywhere"><?= $escape($category['name']) ?></h2>
                <p class="text-sm text-muted"><?= $category['available'] ?> available <?= $category['available'] === 1 ? 'copy' : 'copies' ?> →</p>
            </a>
        <?php endforeach ?>
    </div>
    <?php if (!$data['categories']): ?><p>No categories yet.</p><?php endif ?>
</section>
