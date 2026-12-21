<?php $title = $data['adminPage'] ? 'Administration' : 'My dashboard'; ?>
<section class="panel mx-auto w-full max-w-2xl text-center">
    <p class="eyebrow mb-4"><?= $title ?></p>
    <h1 class="wrap-anywhere">Welcome, <?= $escape($data['user']['name']) ?></h1>
    <p class="mt-5"><a class="link" href="/my-books">Manage my books</a></p>
    <?php if ($data['user']['role'] === 'admin'): ?>
        <a class="btn mt-6" href="<?= $data['adminPage'] ? '/dashboard' : '/admin/dashboard' ?>"><?= $data['adminPage'] ? 'My dashboard' : 'Administration' ?></a>
    <?php endif ?>
</section>
