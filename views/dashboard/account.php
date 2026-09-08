<?php /** Account settings: read-only status plus sign-out. */ ?>
<section class="dash">
    <?php require th_config('paths.views') . '/partials/flash.php'; ?>

    <header class="dash-head">
        <div class="avatar avatar-sm" aria-hidden="true"><?= e($initials) ?></div>
        <div>
            <h1 class="dash-title">Account settings</h1>
            <p class="muted dash-sub"><?= e($user['email']) ?></p>
        </div>
    </header>

    <?php require th_config('paths.views') . '/dashboard/partials/nav.php'; ?>

    <section class="dash-card">
        <h2>Account</h2>
        <dl class="detail-grid">
            <dt>Name</dt><dd><?= e($user['name']) ?></dd>
            <dt>Email</dt><dd><?= e($user['email']) ?></dd>
            <dt>Status</dt><dd><?= e(ucfirst((string) $user['status'])) ?></dd>
            <dt>Email verified</dt>
            <dd><?= $user['email_verified_at'] ? e($user['email_verified_at']) : '<a href="/verify-email">Not yet - verify now</a>' ?></dd>
            <dt>Member since</dt><dd><?= e((string) $user['created_at']) ?></dd>
            <dt>Last sign in</dt><dd><?= $user['last_login_at'] ? e($user['last_login_at']) : 'This is your first' ?></dd>
        </dl>
    </section>

    <section class="dash-card">
        <h2>Security</h2>
        <p class="muted">Change your password by requesting a reset link.</p>
        <div class="dash-actions">
            <a class="btn" href="/forgot-password">Reset password</a>
            <form class="nav-form" method="post" action="/logout">
                <?= th_csrf_field() ?>
                <button class="btn" type="submit">Sign out</button>
            </form>
        </div>
    </section>
</section>
