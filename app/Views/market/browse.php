<?php
$category = $data['category'];
$condition = $data['condition'];
$title = $category['name'] ?? ($condition ? ucfirst($condition) . ' books' : 'Browse books');
$page = $data['page'];
$items = array_slice($data['books'], 0, 12);
$filters = $data['filters'];
$url = fn(int $number) => '?' . http_build_query($filters + ['page' => $number]);
?>
<section>
    <p class="eyebrow mb-4">Available in Bahrain</p>
    <h1 class="mb-5 wrap-anywhere"><?= $escape($title) ?></h1>
    <?php if ($category['description'] ?? ''): ?>
        <p class="mb-5 max-w-2xl text-muted wrap-anywhere"><?= $escape($category['description']) ?></p>
    <?php endif ?>
    <?php require __DIR__ . '/../components/filters.php'; ?>
    <?php if (!$data['errors'] && !$items): ?>
        <div class="panel text-center">
            <h2 class="text-3xl">No available copies match this search</h2>
            <p class="my-3 text-muted">Try another title, author or ISBN, or widen the price range.</p>
            <a class="link" href="/books">Browse all books</a>
        </div>
    <?php elseif ($items): ?>
        <?php if (isset($filters['q'])): ?>
            <h2 class="mb-6 text-2xl wrap-anywhere">Results for “<?= $escape($filters['q']) ?>”</h2>
        <?php endif ?>
        <?php require __DIR__ . '/../components/books.php'; ?>
    <?php endif ?>
    <?php if (!$data['errors'] && ($page > 1 || count($data['books']) > 12)): ?>
        <nav class="mt-8 flex items-center justify-center gap-6" aria-label="Book pages">
            <?php if ($page > 1): ?><a class="link" href="<?= $escape($url($page - 1)) ?>">Previous</a><?php endif ?>
            <span>Page <?= $page ?></span>
            <?php if (count($data['books']) > 12): ?><a class="link" href="<?= $escape($url($page + 1)) ?>">Next</a><?php endif ?>
        </nav>
    <?php endif ?>
</section>
