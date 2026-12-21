<?php
use BookLoop\Core\Csrf;
$title = 'Account details';
$adminSection = 'users';
$account = $data['account'];
$action = $account['is_active'] ? 'Deactivate' : 'Activate';
?>
<a class="link" href="/admin/users">← Manage users</a>
<section class="panel my-6 wrap-anywhere">
    <p class="eyebrow mb-4"><?= ucfirst($account['role']) ?> · <?= $account['is_active'] ? 'Active' : 'Inactive' ?></p>
    <h1><?= $escape($account['name']) ?></h1>
    <p class="my-3"><?= $escape($account['email']) ?></p>
    <p class="text-sm text-muted">Account #<?= $account['id'] ?> · Joined <?= $escape(substr($account['created_at'], 0, 10)) ?></p>
    <?php if ($account['id'] !== $data['user']['id']): ?>
        <details class="mt-5">
            <summary class="cursor-pointer font-semibold text-rust"><?= $action ?> account</summary>
            <form class="mt-3" method="post" action="/admin/users/<?= $account['id'] ?>/status">
                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                <input type="hidden" name="_method" value="PATCH">
                <input type="hidden" name="is_active" value="<?= $account['is_active'] ? 0 : 1 ?>">
                <p class="mb-4"><?= $account['is_active'] ? 'This blocks sign-in and hides all their listings.' : 'This restores access and makes their available listings visible.' ?></p>
                <button class="btn small" name="confirm" value="yes">Confirm <?= strtolower($action) ?></button>
            </form>
        </details>
    <?php endif ?>
</section>
<h2 class="mb-4 text-3xl">Recent books</h2>
<?php require __DIR__ . '/recent.php'; ?>
<a class="link" href="/admin/books?seller=<?= $account['id'] ?>">View all books by this user →</a>
