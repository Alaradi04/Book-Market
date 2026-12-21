<?php
$category = $data['category'];
$condition = $data['condition'];
$title = $category['name'] ?? ($condition ? ucfirst($condition) . ' books' : 'Browse books');
$page = $data['page'];
$items = array_slice($data['books'], 0, 12);
$url = fn(int $number) => '?' . http_build_query(['condition' => $condition, 'page' => $number]);
?>
<section>
    <p class="eyebrow mb-4">Available in Bahrain</p>
    <h1 class="mb-5 wrap-anywhere"><?= $escape($title) ?></h1>
    <?php if ($category['description'] ?? ''): ?>
        <p class="mb-5 max-w-2xl text-muted wrap-anywhere"><?= $escape($category['description']) ?></p>
    <?php endif ?>
    <nav class="mb-8 flex gap-6" aria-label="Book condition">
        <?php foreach (['' => 'All', 'new' => 'New', 'used' => 'Used'] as $key => $label): ?>
            <a class="link aria-[current=page]:underline" href="<?= $key ? '?condition=' . $key : ($category ? '/categories/' . $category['slug'] : '/books') ?>"
                <?= ($condition ?? '') === $key ? 'aria-current="page"' : '' ?>><?= $label ?></a>
        <?php endforeach ?>
    </nav>
    <?php require __DIR__ . '/../components/books.php'; ?>
    <?php if ($page > 1 || count($data['books']) > 12): ?>
        <nav class="mt-8 flex items-center justify-center gap-6" aria-label="Book pages">
            <?php if ($page > 1): ?><a class="link" href="<?= $escape($url($page - 1)) ?>">Previous</a><?php endif ?>
            <span>Page <?= $page ?></span>
            <?php if (count($data['books']) > 12): ?><a class="link" href="<?= $escape($url($page + 1)) ?>">Next</a><?php endif ?>
        </nav>
    <?php endif ?>
</section>
