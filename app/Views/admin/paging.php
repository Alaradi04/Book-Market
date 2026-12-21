<?php
$page = $data['page'];
$link = fn(int $n) => $escape('?' . http_build_query($data['filters'] + ['page' => $n]));
?>
<?php if (!$data['rows']): ?><p class="panel">No matches. Try changing your search.</p><?php endif ?>
<?php if ($page > 1 || count($data['rows']) > 12): ?>
    <nav class="mt-6 flex gap-5" aria-label="Results">
        <?php if ($page > 1): ?><a class="link" href="<?= $link($page - 1) ?>">Previous</a><?php endif ?>
        Page <?= $page ?>
        <?php if (count($data['rows']) > 12): ?><a class="link" href="<?= $link($page + 1) ?>">Next</a><?php endif ?>
    </nav>
<?php endif ?>
