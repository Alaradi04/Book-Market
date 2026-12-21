<?php
use BookLoop\Core\Csrf;

$title = 'My profile';
$active = '/profile';
$errors = $data['errors'];
?>
<div class="grid items-start gap-7 lg:grid-cols-[16rem_1fr]">
    <?php require __DIR__ . '/../components/account.php'; ?>
    <section class="min-w-0">
        <h1 class="mb-7">My profile</h1>
        <?php if ($data['notice']): ?><p role="status" class="mb-4 rounded-xl bg-green-100 p-4"><?= $escape($data['notice']) ?></p><?php endif ?>
        <?php if (isset($errors['account'])): ?><p role="alert" class="error"><?= $escape($errors['account']) ?></p><?php endif ?>
        <form class="panel space-y-5" action="/profile" method="post" enctype="multipart/form-data">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <input type="hidden" name="_method" value="PATCH">
            <h2 class="text-3xl">Account details</h2>
            <div>
                <label class="block text-sm font-semibold" for="avatar">Private profile picture</label>
                <p id="avatar-hint" class="my-2 text-sm text-muted">One JPEG, PNG or WebP up to 5 MB and 16 megapixels. Leave blank to keep your picture.</p>
                <input type="file" id="avatar" name="avatar[]" accept="image/jpeg,image/png,image/webp" aria-describedby="avatar-hint">
                <?php if (isset($errors['avatar'])): ?><p role="alert" class="error"><?= $escape($errors['avatar']) ?></p><?php endif ?>
            </div>
            <?php foreach ([
                ['name', 'Public display name', 'text', 'nickname', 'Shown on your book listings.'],
                ['email', 'Private email address', 'email', 'username', 'Changing your email signs you out.'],
            ] as [$key, $label, $type, $auto, $hint]) {
                require __DIR__ . '/../components/field.php';
            } ?>
            <div>
                <label for="verify-email" class="mb-2 block text-sm font-semibold">Current password (only for email changes)</label>
                <input type="password" name="current" id="verify-email" autocomplete="current-password">
                <?php if (!$data['passwordOnly'] && isset($errors['current'])): ?>
                    <p role="alert" class="error"><?= $escape($errors['current']) ?></p>
                <?php endif ?>
            </div>
            <button class="btn">Save profile</button>
        </form>
        <form class="panel mt-6 space-y-5" action="/profile/password" method="post">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <input type="hidden" name="_method" value="PATCH">
            <h2 class="text-3xl">Change password</h2>
            <p class="text-sm text-muted">After saving, sign in again on each device.</p>
            <?php
            if (!$data['passwordOnly']) $errors = [];
            foreach ([
                ['current', 'Current password', 'password', 'current-password', ''],
                ['password', 'New password', 'password', 'new-password', 'At least 12 characters and at most 72 bytes.'],
                ['confirmation', 'Confirm new password', 'password', 'new-password', ''],
            ] as [$key, $label, $type, $auto, $hint]) {
                require __DIR__ . '/../components/field.php';
            } ?>
            <button class="btn">Change password</button>
        </form>
    </section>
</div>
