<?php
use BookLoop\Core\Csrf;
$title = 'Verify your email';
$status = $data['status'];
$active = $status['state'] === 'active';
$time = static fn(int $seconds) => sprintf('%02d:%02d', intdiv($seconds, 60), $seconds % 60);
?>
<section class="panel mx-auto w-full max-w-lg space-y-5" data-verification
         data-expiry="<?= $status['seconds'] ?>" data-cooldown="<?= $status['cooldown'] ?>">
    <div class="flex items-center gap-3 text-rust">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
            <rect x="2" y="4" width="20" height="16" rx="3"/><path d="m3 6 9 7 9-7"/>
        </svg>
        <p class="eyebrow">BookLoop account</p>
    </div>
    <h1><?= $title ?></h1>
    <div>
        <p>Check the inbox for <strong class="wrap-anywhere"><?= $escape($data['email']) ?></strong>.</p>
        <details class="mt-2" <?= $data['changeError'] ? 'open' : '' ?>>
            <summary class="link cursor-pointer text-sm text-rust">Change email</summary>
            <form class="mt-4 space-y-3" action="/verify-email/change" method="post">
                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                <label class="block text-sm font-semibold">Correct email address
                    <input type="email" name="email" autocomplete="email" required maxlength="255" value="<?= $escape($data['replacement']) ?>">
                </label>
                <label class="block text-sm font-semibold">Current password
                    <input type="password" name="current" autocomplete="current-password" required>
                </label>
                <?php if ($data['changeError']): ?>
                    <p role="alert" class="error"><?= $escape($data['changeError']) ?></p>
                <?php endif ?>
                <p class="text-sm text-muted">This changes your sign-in address and cancels your previous code.</p>
                <button class="btn small">Update email and send code</button>
            </form>
        </details>
    </div>
    <?php if ($data['notice']): ?>
        <p role="status" class="text-sm text-muted"><?= $escape($data['notice']) ?></p>
    <?php endif ?>
    <p class="text-sm font-semibold text-rust" role="status" id="verification-state" <?= $active ? 'hidden' : '' ?>><?=
        match ($status['state']) {
            'exhausted' => 'No attempts left. Request a new code.',
            'expired' => 'Your code expired. Request a new code.',
            'missing' => 'No active code. Request a new one.',
            default => '',
        }
    ?></p>
    <?php if ($active): ?>
        <form action="/verify-email" method="post" class="space-y-4" id="verify-code">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <fieldset class="min-w-0" aria-describedby="code-info<?= $data['error'] ? ' code-error' : '' ?>">
                <legend class="mb-2 font-semibold">Six-digit code</legend>
                <input id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                       aria-label="Six-digit code" autocomplete="one-time-code" required>
                <?php if ($data['error']): ?>
                    <p class="error" role="alert" id="code-error"><?= $escape($data['error']) ?></p>
                <?php endif ?>
                <div id="code-info" class="mt-3 flex flex-wrap justify-between gap-2 text-sm text-muted">
                    <span>Expires in <strong class="tabular-nums" id="expiry"><?= $time($status['seconds']) ?></strong></span>
                    <span><?= $status['attempts'] ?> <?= $status['attempts'] === 1 ? 'attempt' : 'attempts' ?> left</span>
                </div>
            </fieldset>
            <button class="btn w-full">Verify and continue</button>
        </form>
    <?php endif ?>
    <form action="/verify-email/resend" method="post" class="border-t border-forest/15 pt-4">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <button id="resend" class="link min-h-11 text-rust disabled:cursor-wait disabled:text-muted">Send another code</button>
        <p class="text-sm text-muted">Only the most recent code works.</p>
        <noscript>Wait 60 seconds between codes. Reload to refresh the timer.</noscript>
    </form>
    <a href="/login" class="link inline-block text-sm">Back to sign in</a>
</section>
