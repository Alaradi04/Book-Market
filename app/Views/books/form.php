<?php
use BookLoop\Core\Csrf;

$id = $data['id'];
$title = $id ? 'Edit book' : 'Add a book';
$fields = [
    'title' => ['Title', 'text', 'maxlength="255" required'],
    'author' => ['Author', 'text', 'maxlength="255" required'],
    'category_id' => ['Category', 'select', 'required'],
    'condition' => ['Condition', 'select', 'required'],
    'price' => ['Price (BHD)', 'number', 'required min="0" max="9999999.999" step="0.001"'],
    'language' => ['Language', 'text', 'maxlength="30" required'],
    'isbn' => ['ISBN (optional)', 'text', 'pattern="[0-9Xx \\-]+"'],
    'publisher' => ['Publisher (optional)', 'text', 'maxlength="150"'],
    'publication_year' => ['Publication year (optional)', 'number', 'min="1" max="' . date('Y') . '"'],
    'description' => ['Description (optional)', 'textarea', ''],
];
$options = ['category_id' => $data['categories'], 'condition' => ['new' => 'New', 'used' => 'Used']];
?>
<section class="mx-auto w-full max-w-3xl">
    <a class="link" href="/my-books">← My books</a>
    <h1 class="my-6"><?= $title ?></h1>
    <?php if (!$id): ?>
        <p class="mb-5 rounded-xl bg-amber-100 p-4">Form preview only. Publishing will open with photo uploads. Entries are not saved.</p>
    <?php endif ?>
    <form class="panel grid gap-5 sm:grid-cols-2" method="post" action="/my-books<?= $id ? '/' . $id : '' ?>">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <?php if ($id): ?><input type="hidden" name="_method" value="PATCH"><?php endif ?>
        <?php foreach ($fields as $key => [$label, $type, $attrs]):
            $raw = $data['values'][$key] ?? '';
            $value = is_scalar($raw) ? (string) $raw : '';
            $error = $data['errors'][$key] ?? '';
            $aria = $error ? 'aria-invalid="true" aria-describedby="' . $key . '-error"' : '';
        ?>
        <div class="<?= $type === 'textarea' ? 'sm:col-span-2' : '' ?>">
            <label class="mb-2 block text-sm font-semibold" for="<?= $key ?>"><?= $label ?></label>
            <?php if ($type === 'select'): ?>
                <select class="w-full rounded-lg border bg-white p-3" name="<?= $key ?>" id="<?= $key ?>" <?= $attrs ?> <?= $aria ?>>
                    <option value="">Choose one</option>
                    <?php foreach ($options[$key] as $option => $name): ?>
                        <option value="<?= $option ?>" <?= (string) $option === $value ? 'selected' : '' ?>><?= $escape($name) ?></option>
                    <?php endforeach ?>
                </select>
            <?php elseif ($type === 'textarea'): ?>
                <textarea class="w-full rounded-lg border p-3" name="<?= $key ?>" id="<?= $key ?>" rows="5" <?= $aria ?>><?= $escape($value) ?></textarea>
                <p class="text-sm text-muted">Keep contact details and addresses private.</p>
            <?php else: ?>
                <input type="<?= $type ?>" name="<?= $key ?>" id="<?= $key ?>" value="<?= $escape($value) ?>" <?= $attrs ?> <?= $aria ?>>
            <?php endif ?>
            <?php if ($error): ?><p role="alert" class="error" id="<?= $key ?>-error"><?= $escape($error) ?></p><?php endif ?>
        </div>
        <?php endforeach ?>
        <div class="flex items-center gap-6 sm:col-span-2">
            <button class="btn disabled:cursor-not-allowed disabled:opacity-50" <?= $id ? '' : 'disabled' ?>><?= $id ? 'Save changes' : 'Publish book' ?></button>
            <a class="link" href="/my-books">Cancel</a>
        </div>
    </form>
</section>
