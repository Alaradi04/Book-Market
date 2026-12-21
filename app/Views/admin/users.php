<?php
$title = 'Manage users';
$adminSection = 'users';
?>
<h1>Manage users</h1>
<form class="my-6 flex flex-wrap items-end gap-3" method="get">
    <label class="min-w-0 flex-1">Name or email
        <input type="search" class="mt-2" name="q" maxlength="255" value="<?= $escape($data['filters']['q'] ?? '') ?>">
    </label>
    <button class="btn">Search</button>
    <a class="link py-3" href="/admin/users">Reset</a>
</form>
<?php foreach (array_slice($data['rows'], 0, 12) as $row): ?>
    <a class="mb-3 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-forest/15 bg-white p-5 hover:shadow-md" href="/admin/users/<?= $row['id'] ?>">
        <span class="min-w-0 wrap-anywhere"><strong><?= $escape($row['name']) ?></strong>
            <span class="block text-sm text-muted"><?= $escape($row['email']) ?></span>
        </span>
        <span class="text-sm"><?= ucfirst($row['role']) ?> · <?= $row['is_active'] ? 'Active' : 'Inactive' ?> →</span>
    </a>
<?php endforeach ?>
<?php require __DIR__ . '/paging.php'; ?>
