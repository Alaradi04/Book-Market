<?php
use BookLoop\Core\Csrf;
$title = 'Verify your email';
?>
<section class="panel mx-auto w-full max-w-lg space-y-5">
    <p class="eyebrow">BookLoop account</p>
    <h1><?= $title ?></h1>
    <p>Check the inbox for <strong class="wrap-anywhere"><?= $escape($data['email']) ?></strong>.</p>
    <?php if ($data['notice']): ?>
        <p role="status" class="text-muted"><?= $escape($data['notice']) ?></p>
    <?php endif ?>
    <form action="/verify-email" method="post" class="space-y-5">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <div>
            <label class="mb-2 block font-semibold" for="code">Six-digit code</label>
            <input id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                   autocomplete="one-time-code" required <?= $data['error'] ? 'aria-invalid="true" aria-describedby="code-error"' : '' ?>>
            <?php if ($data['error']): ?>
                <p class="error" role="alert" id="code-error"><?= $escape($data['error']) ?></p>
            <?php endif ?>
        </div>
        <button class="btn w-full">Verify and continue</button>
    </form>
    <form action="/verify-email/resend" method="post">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <button class="link text-rust">Send another code</button>
        <p class="text-sm text-muted">Wait 60 seconds between codes. Only the latest code works.</p>
    </form>
    <a href="/login" class="link inline-block">Back to sign in</a>
</section>
