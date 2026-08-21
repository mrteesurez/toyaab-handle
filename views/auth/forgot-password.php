<section class="panel panel-narrow">
    <h1>Forgot password</h1>
    <p class="muted">Enter your email address and we will send you a reset link.</p>

    <?php require th_config('paths.views') . '/partials/flash.php'; ?>

    <form class="form" method="post" action="/forgot-password" novalidate>
        <?= th_csrf_field() ?>

        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= e(th_old('email')) ?>" autocomplete="email" required>

        <button class="btn btn-primary" type="submit">Send reset link</button>
    </form>

    <p class="muted">Remembered it? <a href="/login">Sign in</a>.</p>
</section>
