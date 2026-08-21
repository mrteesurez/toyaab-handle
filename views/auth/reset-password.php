<section class="panel panel-narrow">
    <h1>Choose a new password</h1>

    <?php require th_config('paths.views') . '/partials/flash.php'; ?>

    <?php if (($token ?? '') === ''): ?>
        <p class="alert alert-error">This reset link is missing its token. Please request a new one.</p>
        <p class="muted"><a href="/forgot-password">Request a new reset link</a>.</p>
    <?php else: ?>
        <form class="form" method="post" action="/reset-password" novalidate>
            <?= th_csrf_field() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>">

            <label for="password">New password</label>
            <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" required>
            <p class="hint">At least 8 characters, including a letter and a number.</p>
            <?php if ($m = th_error('password')): ?><p class="field-error"><?= e($m) ?></p><?php endif; ?>

            <label for="password_confirmation">Confirm new password</label>
            <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
            <?php if ($m = th_error('password_confirmation')): ?><p class="field-error"><?= e($m) ?></p><?php endif; ?>

            <?php if ($m = th_error('token')): ?><p class="field-error"><?= e($m) ?></p><?php endif; ?>

            <button class="btn btn-primary" type="submit">Update password</button>
        </form>
    <?php endif; ?>
</section>
