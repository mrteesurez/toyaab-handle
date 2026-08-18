<section class="panel">
    <h1>Claim your handle</h1>
    <p class="muted">Registration is implemented in Phase 2. This page is the placeholder foundation.</p>

    <form class="form" method="post" action="/register">
        <?= th_csrf_field() ?>
        <label for="username">Handle</label>
        <input type="text" id="username" name="username"
               value="<?= e(th_clean($_GET['username'] ?? '')) ?>" placeholder="yourname" disabled>

        <label for="email">Email</label>
        <input type="email" id="email" name="email" autocomplete="email" disabled>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" autocomplete="new-password" disabled>

        <button class="btn btn-primary" type="submit" disabled>Create account (coming in Phase 2)</button>
    </form>

    <p class="muted">Already have an account? <a href="/login">Sign in</a>.</p>
</section>
