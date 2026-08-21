<section class="panel panel-narrow">
    <h1>Sign in</h1>
    <p class="muted">Use your email address or your handle.</p>

    <?php require th_config('paths.views') . '/partials/flash.php'; ?>

    <form class="form" method="post" action="/login" novalidate>
        <?= th_csrf_field() ?>

        <label for="identifier">Email or handle</label>
        <input type="text" id="identifier" name="identifier" value="<?= e(th_old('identifier')) ?>"
               autocomplete="username" required>
        <?php if ($m = th_error('identifier')): ?><p class="field-error"><?= e($m) ?></p><?php endif; ?>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" autocomplete="current-password" required>
        <?php if ($m = th_error('password')): ?><p class="field-error"><?= e($m) ?></p><?php endif; ?>

        <label class="checkbox">
            <input type="checkbox" name="remember" value="1">
            <span>Keep me signed in</span>
        </label>

        <button class="btn btn-primary" type="submit">Sign in</button>
    </form>

    <p class="muted"><a href="/forgot-password">Forgot your password?</a></p>
    <p class="muted">No account yet? <a href="/register">Claim your handle</a>.</p>
</section>
