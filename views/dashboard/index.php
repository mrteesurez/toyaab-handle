<section class="panel">
    <h1>Hello, <?= e($user['name']) ?></h1>
    <?php if (!empty($user['username'])): ?>
        <p class="muted">Your handle is live at
            <a href="<?= e(th_handle_url($user['username_display'])) ?>"><?= e(th_handle_url($user['username_display'])) ?></a>.
        </p>
    <?php else: ?>
        <p class="muted">You have not claimed a handle yet.
            <a href="/claim">Claim your handle</a> to get your public address.</p>
    <?php endif; ?>

    <?php require th_config('paths.views') . '/partials/flash.php'; ?>

    <dl class="detail-grid">
        <dt>Handle</dt><dd><?= !empty($user['username']) ? '@' . e($user['username_display']) : '<a href="/claim">Not claimed yet</a>' ?></dd>
        <dt>Email</dt><dd><?= e($user['email']) ?></dd>
        <dt>Status</dt><dd><?= e(ucfirst($user['status'])) ?></dd>
        <dt>Email verified</dt><dd><?= $user['email_verified_at'] ? e($user['email_verified_at']) : 'Not yet' ?></dd>
        <dt>Last sign in</dt><dd><?= $user['last_login_at'] ? e($user['last_login_at']) : 'This is your first' ?></dd>
    </dl>

    <p class="hint">Profile editing, images and links arrive in Phase 4.</p>

    <form method="post" action="/logout">
        <?= th_csrf_field() ?>
        <button class="btn" type="submit">Sign out</button>
    </form>
</section>
