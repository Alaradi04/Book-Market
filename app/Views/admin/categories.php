<?php
use BookLoop\Core\Csrf;
$title = 'Manage categories';
$adminSection = 'categories';
?>
<h1 class="mb-4">Manage categories</h1>
<p class="mb-6 text-muted">Counts include retained, deleted copies. Only unused categories can be removed.</p>
<?php foreach ([null, ...$data['rows']] as $category):
    $id = $category ? (string) $category['id'] : null;
    $editing = $data['errors'] && $id === $data['id'];
    $values = $editing && $data['values'] ? $data['values'] : $category;
    $errors = $editing ? $data['errors'] : [];
    $path = '/admin/categories' . ($id ? '/' . $id : '');
?>
    <details class="mb-3 rounded-xl border border-forest/15 bg-white p-5" <?= $editing ? 'open' : '' ?>>
        <summary class="cursor-pointer font-semibold wrap-anywhere">
            <?= $category ? $escape($category['name']) : '+ Add category' ?>
            <?php if ($category): ?><span class="ms-3 text-sm text-muted"><?= $category['assigned'] ?> assigned</span><?php endif ?>
        </summary>
        <?php if (isset($errors['category'])): ?><p role="alert" class="error"><?= $escape($errors['category']) ?></p><?php endif ?>
        <form class="mt-5 grid gap-4 sm:grid-cols-2" method="post" action="<?= $path ?>">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <?php if ($id): ?><input type="hidden" name="_method" value="PATCH"><?php endif ?>
            <?php foreach (['name' => 100, 'slug' => 120] as $field => $max): ?>
                <label><?= $field === 'name' ? 'Category name' : 'URL slug (e.g. short-stories)' ?>
                    <input class="mt-2" name="<?= $field ?>" required maxlength="<?= $max ?>" value="<?= $escape($values[$field] ?? '') ?>"
                        <?= $field === 'slug' ? 'pattern="[a-z0-9]+(-[a-z0-9]+)*"' : '' ?>>
                    <?php if (isset($errors[$field])): ?><span class="error" role="alert"><?= $escape($errors[$field]) ?></span><?php endif ?>
                </label>
            <?php endforeach ?>
            <label class="sm:col-span-2">Description (optional)
                <textarea name="description" class="mt-2 w-full rounded-lg border p-3"><?= $escape($values['description'] ?? '') ?></textarea>
                <?php if (isset($errors['description'])): ?><span class="error" role="alert"><?= $escape($errors['description']) ?></span><?php endif ?>
            </label>
            <button class="btn small justify-self-start"><?= $id ? 'Save changes' : 'Add category' ?></button>
        </form>
        <?php if ($id && !$category['assigned']): ?>
            <details class="mt-5 text-red-800">
                <summary class="cursor-pointer">Delete unused category</summary>
                <form method="post" action="<?= $path ?>">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="_method" value="DELETE">
                    <button class="link mt-3" name="confirm" value="yes">Confirm permanent deletion</button>
                </form>
            </details>
        <?php endif ?>
    </details>
<?php endforeach ?>
