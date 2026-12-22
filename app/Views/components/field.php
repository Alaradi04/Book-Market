<?php
$error = $errors[$key] ?? '';
$isPassword = $type === 'password';
?>
<div>
    <label class="mb-2 block text-sm font-semibold" for="<?= $key ?>"><?= $label ?></label>
    <div class="relative">
        <input id="<?= $key ?>" name="<?= $key ?>" type="<?= $type ?>" autocomplete="<?= $auto ?>"
            <?= $key === 'whatsapp_number' ? 'dir="ltr"' : 'required' ?>
            <?php if (!$isPassword): ?>value="<?= $escape($data[$key]) ?>" maxlength="<?= match ($key) { 'name' => 100, 'whatsapp_number' => 32, default => 255 } ?>"<?php endif ?>
            <?php if ($error): ?>aria-invalid="true" aria-describedby="<?= $key ?>-error"<?php elseif ($hint): ?>aria-describedby="<?= $key ?>-hint"<?php endif ?>>
        <?php if ($isPassword): ?>
            <button type="button" hidden class="toggle" aria-controls="<?= $key ?>" aria-label="Show <?= strtolower($label) ?>">Show</button>
        <?php endif ?>
    </div>
    <?php if ($error): ?><p class="error" id="<?= $key ?>-error" role="alert"><?= $escape($error) ?></p>
    <?php elseif ($hint): ?><p class="mt-1 text-sm text-muted" id="<?= $key ?>-hint"><?= $hint ?></p><?php endif ?>
</div>
