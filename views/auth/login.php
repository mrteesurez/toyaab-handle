<section class="panel">
    <h1>Sign in</h1>
    <p class="muted">Authentication is implemented in Phase 2. This page is the placeholder foundation.</p>

    <form class="form" method="post" action="/login">
        <?= th_csrf_field() ?>
        <label for="email">Email</label>
        <input type="email" id="email" name="email" autocomplete="email" disabled>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" autocomplete="current-password" disabled>

        <button class="btn btn-primary" type="submit" disabled>Sign in (coming in Phase 2)</button>
    </form>

    <p class="muted">No account yet? <a href="/register">Claim your handle</a>.</p>
</section>
