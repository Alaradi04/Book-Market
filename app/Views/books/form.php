<?php
use BookLoop\Core\Csrf;

$id = $data['id'];
$base = $data['admin'] ? '/admin/books' : '/my-books';
if ($data['admin']) {
    $adminSection = 'books';
}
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
    <a class="link" href="<?= $base ?>">← <?= $data['admin'] ? 'Manage books' : 'My books' ?></a>
    <h1 class="my-6"><?= $title ?></h1>
    <form class="panel grid gap-5 sm:grid-cols-2" method="post" enctype="multipart/form-data" action="<?= $base ?><?= $id ? '/' . $id : '' ?>">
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
        <fieldset class="min-w-0 sm:col-span-2">
            <legend class="font-display text-2xl">Book photos</legend>
            <p class="my-2 text-sm text-muted" id="photo-help">Keep 1–5 JPEG, PNG or WebP photos, up to 5 MB and 16 megapixels each. The first photo is the cover by default. To replace a photo, mark it for removal and select a new file.</p>
            <?php if ($data['errors']): ?>
                <p class="error" role="alert"><?= $escape($data['errors']['photo'] ?? '') ?> Reselect any new files and check the cover before saving.</p>
            <?php endif ?>
            <label for="photos" class="text-sm font-semibold">Add photos</label>
            <input type="file" id="photos" name="photos[]" multiple accept="image/jpeg,image/png,image/webp" aria-describedby="photo-help" <?= $id ? '' : 'required' ?>>
            <p id="photo-status" class="mt-2 text-sm" aria-live="polite"></p>
            <div id="gallery" class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                <?php foreach ($data['photos'] as $i => $photo): ?>
                    <div class="photo">
                        <img src="/images/<?= $photo['id'] ?>" alt="Book photo <?= $i + 1 ?>">
                        <label><input type="radio" name="primary" value="saved-<?= $photo['id'] ?>" <?= $photo['is_primary'] ? 'checked' : '' ?>> Cover</label>
                        <label><input type="checkbox" name="remove[]" value="<?= $photo['id'] ?>"> Remove</label>
                    </div>
                <?php endforeach ?>
            </div>
            <template id="preview">
                <div class="photo"><img alt=""><label><input type="radio" name="primary"> Cover</label></div>
            </template>
        </fieldset>
        <?php if ($contact = $data['contact'] ?? null): ?>
            <fieldset class="min-w-0 space-y-3 sm:col-span-2" aria-describedby="contact-help">
                <legend class="font-display text-2xl">WhatsApp contact</legend>
                <p id="contact-help" class="text-sm text-muted">
                    Only signed-in members will see the selected number while this book is available.
                    <?php if (empty($contact['whatsapp_enabled'])): ?>
                        Sharing is off in <a class="link underline" href="/profile#whatsapp" target="_blank" rel="noopener">My profile (new tab)</a>.
                        Saved choices stay paused until you enable it.
                    <?php endif ?>
                </p>
                <?php foreach (['off' => 'Off for this book', 'profile' => 'Use my profile number', 'custom' => 'Use a different number for this book'] as $mode => $label): ?>
                    <label class="flex items-center gap-3 py-2 text-sm font-semibold">
                        <input type="radio" class="size-4 shrink-0 accent-forest" name="whatsapp_mode" value="<?= $mode ?>"
                            <?= $contact['mode'] === $mode ? 'checked' : '' ?>>
                        <?= $label ?>
                    </label>
                <?php endforeach ?>
                <div id="book-contact-number">
                    <label for="whatsapp-number" class="mb-2 block text-sm font-semibold">Number for this book only</label>
                    <input id="whatsapp-number" name="whatsapp_number" type="tel" dir="ltr" autocomplete="off"
                           maxlength="32" value="<?= $escape($contact['custom']) ?>" aria-describedby="number-help">
                    <p id="number-help" class="mt-1 text-sm text-muted">Enter 8 digits for Bahrain (+973) or include + and the country code.</p>
                </div>
                <?php if (isset($data['errors']['whatsapp'])): ?>
                    <p class="error" role="alert"><?= $escape($data['errors']['whatsapp']) ?></p>
                <?php endif ?>
            </fieldset>
        <?php endif ?>
        <div class="flex items-center gap-6 sm:col-span-2">
            <button class="btn"><?= $id ? 'Save changes' : 'Publish book' ?></button>
            <a class="link" href="<?= $base ?>">Cancel</a>
        </div>
    </form>
</section>
