<?php /** Handle settings: the single unique @username tied to this account. */ ?>
<section class="dash">
    <?php require th_config('paths.views') . '/partials/flash.php'; ?>

    <header class="dash-head">
        <div class="avatar avatar-sm" aria-hidden="true"><?= e($initials) ?></div>
        <div>
            <h1 class="dash-title">Handle settings</h1>
            <p class="muted dash-sub"><?= !empty($handle) ? '@' . e((string) $handle) : 'No handle yet' ?></p>
        </div>
    </header>

    <?php require th_config('paths.views') . '/dashboard/partials/nav.php'; ?>

    <?php require th_config('paths.views') . '/dashboard/partials/handle-card.php'; ?>

    <?php if (!empty($handle)): ?>
        <section class="dash-card">
            <h2>Details</h2>
            <dl class="detail-grid">
                <dt>Handle</dt><dd>@<?= e((string) $handle) ?></dd>
                <dt>Stored as</dt><dd><?= e((string) ($user['username'] ?? '')) ?></dd>
                <dt>Claimed on</dt>
                <dd><?= !empty($user['username_claimed_at']) ? e((string) $user['username_claimed_at']) : 'Unknown' ?></dd>
                <dt>Public URL</dt><dd><?= e((string) $handleUrl) ?></dd>
            </dl>
            <p class="hint">A handle is claimed once and is permanent for now. Handle changes and release
                rules are planned for a later phase.</p>
        </section>
    <?php endif; ?>
</section>
