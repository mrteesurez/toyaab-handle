<section class="panel panel-narrow">
    <h1>Claim your handle</h1>
    <p class="muted">Create your account and reserve your @username.</p>

    <?php require th_config('paths.views') . '/partials/flash.php'; ?>

    <form class="form" method="post" action="/register" novalidate>
        <?= th_csrf_field() ?>

        <label for="name">Full name</label>
        <input type="text" id="name" name="name" value="<?= e(th_old('name')) ?>" autocomplete="name" required>
        <?php if ($m = th_error('name')): ?><p class="field-error"><?= e($m) ?></p><?php endif; ?>

        <label for="username">Handle</label>
        <div class="input-prefix">
            <span>@</span>
            <input type="text" id="username" name="username" value="<?= e(th_old('username')) ?>"
                   placeholder="yourname" minlength="3" maxlength="30" required>
        </div>
        <p class="hint" id="username-hint">3-30 characters, starts with a letter. Letters, numbers and underscore.</p>
        <?php if ($m = th_error('username')): ?><p class="field-error"><?= e($m) ?></p><?php endif; ?>

        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= e(th_old('email')) ?>" autocomplete="email" required>
        <?php if ($m = th_error('email')): ?><p class="field-error"><?= e($m) ?></p><?php endif; ?>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" required>
        <p class="hint">At least 8 characters, including a letter and a number.</p>
        <?php if ($m = th_error('password')): ?><p class="field-error"><?= e($m) ?></p><?php endif; ?>

        <label for="password_confirmation">Confirm password</label>
        <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
        <?php if ($m = th_error('password_confirmation')): ?><p class="field-error"><?= e($m) ?></p><?php endif; ?>

        <label class="checkbox">
            <input type="checkbox" name="terms" value="1" <?= th_old('terms') ? 'checked' : '' ?>>
            <span>I accept the <a href="/terms" target="_blank" rel="noopener">Terms of Service</a> and <a href="/privacy" target="_blank" rel="noopener">Privacy Policy</a>.</span>
        </label>
        <?php if ($m = th_error('terms')): ?><p class="field-error"><?= e($m) ?></p><?php endif; ?>

        <button class="btn btn-primary" type="submit">Create account</button>
    </form>

    <p class="muted">Already have an account? <a href="/login">Sign in</a>.</p>
</section>
