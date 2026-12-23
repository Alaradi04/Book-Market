<?php
use BookLoop\Core\Csrf;
$register = $data['register'];
$title = $register ? 'Create account' : 'Sign in';
$errors = $data['errors'];
$fields = [];
if ($register) {
    $fields[] = ['name', 'Public display name', 'text', 'nickname', ''];
}
$fields[] = ['email', 'Email address', 'email', 'username', ''];
if ($register) {
    $fields[] = ['whatsapp_number', 'WhatsApp number (optional)', 'tel', 'tel',
        'Enter 8 digits for Bahrain (+973) or include + and your country code. Sharing is off by default.'];
}
$fields[] = ['password', 'Password', 'password', $register ? 'new-password' : 'current-password',
    $register ? 'At least 12 characters and at most 72 bytes.' : ''];
if ($register) {
    $fields[] = ['confirmation', 'Confirm password', 'password', 'new-password', ''];
}
?>
<div class="mx-auto grid w-full max-w-5xl items-center gap-12 md:grid-cols-2">
    <div class="hidden md:block">
        <img src="/assets/books.svg" width="600" height="500" alt="">
    </div>
    <section class="panel mx-auto w-full max-w-lg">
        <p class="eyebrow mb-3"><?= $register ? 'Join BookLoop' : 'BookLoop account' ?></p>
        <h1 class="mb-6"><?= $register ? 'Create your account' : 'Welcome back' ?></h1>
        <?php if ($data['notice']): ?><p role="status" class="mb-4 rounded-lg bg-green-50 p-3"><?= $escape($data['notice']) ?></p><?php endif ?>
        <?php if (isset($errors['login'])): ?><p role="alert" class="mb-4 rounded-lg bg-red-50 p-3 text-red-900"><?= $escape($errors['login']) ?></p><?php endif ?>
        <?php if ($register): ?>
            <p class="mb-4 text-sm text-muted">We'll email you a six-digit code to verify your address.</p>
        <?php endif ?>
        <form method="post" class="space-y-5">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <?php foreach ($fields as [$key, $label, $type, $auto, $hint]) {
                require __DIR__ . '/../components/field.php';
            } ?>
            <button class="btn w-full"><?= $title ?></button>
        </form>
        <p class="mt-6 text-center text-sm"><?= $register ? 'Already registered?' : 'New to BookLoop?' ?>
            <a class="link text-rust" href="<?= $register ? '/login' : '/register' ?>"><?= $register ? 'Sign in' : 'Create an account' ?></a>
        </p>
    </section>
</div>
