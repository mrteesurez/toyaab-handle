<section class="panel panel-narrow">
    <h1>Verify your email</h1>
    <p class="muted">We sent a verification link to your inbox. Open it to activate your handle.</p>

    <?php require th_config('paths.views') . '/partials/flash.php'; ?>

    <form class="form" method="post" action="/verify-email/resend" novalidate>
        <?= th_csrf_field() ?>

        <label for="email">Didn't get it? Resend to</label>
        <input type="email" id="email" name="email" value="<?= e(th_old('email')) ?>" autocomplete="email" required>

        <button class="btn" type="submit">Resend verification email</button>
    </form>

    <p class="muted">Already verified? <a href="/login">Sign in</a>.</p>
    <?php if (th_config('app.debug') && th_config('mail.driver') === 'log'): ?>
        <p class="hint">Development note: emails are written to <code>storage/logs/mail.log</code>.</p>
    <?php endif; ?>
</section>
