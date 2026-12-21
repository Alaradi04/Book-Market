<?php if (!$data['books']): ?><p class="my-4 text-muted">No books yet.</p><?php endif ?>
<?php foreach ($data['books'] as $book): ?>
    <a class="flex items-center gap-3 border-t border-forest/10 py-3 hover:underline" href="/admin/books/<?= $book['id'] ?>/edit">
        <img class="h-11 w-9 rounded object-contain" alt="" src="<?= $book['cover'] ? '/images/' . $book['cover'] : '/assets/placeholder.svg' ?>">
        <span class="min-w-0 wrap-anywhere"><?= $escape($book['title']) ?>
            <span class="block text-sm text-muted"><?= $escape($book['seller']) ?> · <?= $book['is_sold'] ? 'Sold' : 'Available' ?></span>
        </span>
    </a>
<?php endforeach ?>
