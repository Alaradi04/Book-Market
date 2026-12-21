<?php
use BookLoop\Core\Csrf;

$isSaved = isset($data['saved'][$copy['id']]);
$action = $isSaved ? 'Remove from favorites' : 'Save to favorites';
?>
<form method="post" action="/favorites/<?= $copy['id'] ?>">
    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
    <input type="hidden" name="return" value="<?= $escape($_SERVER['REQUEST_URI'] ?? '/favorites') ?>">
    <?php if ($isSaved): ?><input type="hidden" name="_method" value="DELETE"><?php endif ?>
    <button class="inline-flex min-h-11 min-w-11 items-center justify-center gap-2 rounded-full border border-forest/15 bg-white p-2 text-rust shadow-sm hover:bg-orange-50"
            aria-label="<?= $action ?> — <?= $escape($copy['title']) ?>" title="<?= $action ?>">
        <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="<?= $isSaved ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round">
            <path d="M12 21 3.7 12.6C-1.7 6.5 6.3-1.1 12 5.7 17.7-1.1 25.7 6.5 20.3 12.6Z"/>
        </svg>
        <?php if ($showLabel): ?><span class="pe-2 text-sm font-semibold"><?= $action ?></span><?php endif ?>
    </button>
</form>
