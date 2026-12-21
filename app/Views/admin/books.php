<?php
$title = 'Manage books';
$adminSection = 'books';
$filters = $data['filters'];
?>
<div class="flex flex-wrap items-center justify-between gap-4">
    <h1>Manage books</h1>
    <a href="/admin/books/create" class="btn">Add a book</a>
</div>
<form method="get" class="my-6 grid gap-4 rounded-2xl bg-[#e6ecdf] p-5 sm:grid-cols-3">
    <label class="sm:col-span-3">Title, author, ISBN or seller
        <input type="search" class="mt-2" maxlength="255" name="q" value="<?= $escape($filters['q'] ?? '') ?>">
    </label>
    <?php foreach (['status' => ['available' => 'Available', 'sold' => 'Sold'],
        'category' => $data['categories'], 'condition' => ['new' => 'New', 'used' => 'Used']] as $field => $options): ?>
        <label class="min-w-0"><?= ucfirst($field) ?>
            <select name="<?= $field ?>" class="mt-2 block h-12 w-full rounded-lg border bg-white px-2">
                <option value="">All</option>
                <?php foreach ($options as $value => $label): ?>
                    <option value="<?= $value ?>" <?= ($filters[$field] ?? '') === (string) $value ? 'selected' : '' ?>><?= $escape($label) ?></option>
                <?php endforeach ?>
            </select>
        </label>
    <?php endforeach ?>
    <div class="flex flex-wrap items-center gap-4 sm:col-span-3">
        <?php if (isset($filters['seller'])): ?>
            <input type="hidden" name="seller" value="<?= $filters['seller'] ?>">
            Seller #<?= $filters['seller'] ?>
        <?php endif ?>
        <button class="btn small">Search</button>
        <a class="link" href="/admin/books">Clear all</a>
    </div>
</form>
<?php foreach (array_slice($data['rows'], 0, 12) as $book):
    $path = '/admin/books/' . $book['id'];
    $sold = $book['is_sold'];
?>
    <article class="mb-4 rounded-2xl border border-forest/15 bg-white p-5">
        <div class="flex gap-4">
            <img class="h-28 w-20 rounded-lg object-contain" alt="" src="<?= $book['cover'] ? '/images/' . $book['cover'] : '/assets/placeholder.svg' ?>">
            <div class="min-w-0 wrap-anywhere">
                <p class="text-sm text-rust"><?= $sold ? 'Sold' : 'Available' ?> · <?= ucfirst($book['condition']) ?> · <?= $escape($book['category']) ?></p>
                <h2 class="my-2 text-2xl"><?= $escape($book['title']) ?></h2>
                <p><?= $escape($book['author']) ?> · BHD <?= $escape($book['price']) ?></p>
                <a class="link" href="/admin/users/<?= $book['seller_id'] ?>"><?= $escape($book['seller']) ?></a>
                <?= $book['is_active'] ? '' : '(Inactive seller)' ?>
            </div>
        </div>
        <?php require __DIR__ . '/../components/book-actions.php'; ?>
    </article>
<?php endforeach ?>
<?php require __DIR__ . '/paging.php'; ?>
