<?php /** Dashboard overview: identity, public URL and profile completion. */ ?>
<section class="dash">
    <?php require th_config('paths.views') . '/partials/flash.php'; ?>

    <header class="dash-head">
        <div class="avatar avatar-sm" aria-hidden="true"><?= e($initials) ?></div>
        <div>
            <h1 class="dash-title"><?= e($displayName) ?></h1>
            <p class="muted dash-sub"><?= !empty($handle) ? '@' . e((string) $handle) : 'No handle yet' ?></p>
        </div>
    </header>

    <?php require th_config('paths.views') . '/dashboard/partials/nav.php'; ?>

    <?php
    $subStatus = (string) ($subscription['status'] ?? 'active');
    $planSlug  = (string) ($plan['slug'] ?? 'personal');
    $planName  = (string) ($plan['name'] ?? 'Personal');
    $usedMb    = number_format(((int) ($storageUsedBytes ?? 0)) / 1048576, 2, '.', '');
    $limitMb   = (int) ($storageLimitMb ?? 10);
    $maxLinks  = (int) ($maxCustomLinks ?? 50);
    ?>

    <?php if (!empty($profile['moderation_status']) && in_array($profile['moderation_status'], ['hidden', 'removed'], true)): ?>
        <div class="alert alert-error">
            Your public profile is currently hidden by moderation and is not visible to the public.
            <?php if (!empty($profile['moderation_note'])): ?>
                Note: <?= e((string) $profile['moderation_note']) ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($subStatus === 'past_due'): ?>
        <div class="alert alert-warn">
            Your last subscription payment failed. <a href="/dashboard/subscription">Review billing details</a> to keep paid limits active.
        </div>
    <?php elseif ($subStatus === 'suspended' && $planSlug !== 'personal'): ?>
        <div class="alert alert-error">
            Your paid subscription is currently suspended; your account remains active on Personal (Free) limits. <a href="/dashboard/subscription">View status</a>.
        </div>
    <?php endif; ?>

    <?php require th_config('paths.views') . '/dashboard/partials/handle-card.php'; ?>

    <section class="dash-card">
        <h2>Current plan &amp; allowance</h2>
        <dl class="detail-grid sub-meta-compact">
            <dt>Plan</dt>
            <dd>
                <strong><?= e($planName) ?></strong>
                <?php if ($planSlug === 'personal'): ?>
                    <span class="muted">(Free forever)</span>
                <?php else: ?>
                    <span class="muted">(<?= e(ucfirst((string) ($subscription['billing_interval'] ?? 'monthly'))) ?> &middot; <?= e(ucfirst(str_replace('_', ' ', $subStatus))) ?>)</span>
                <?php endif; ?>
            </dd>
            <dt>Custom links</dt>
            <dd><?= (int) $linkCount ?> / <?= $maxLinks ?> used</dd>
            <dt>Media storage</dt>
            <dd><?= e($usedMb) ?> MB / <?= $limitMb ?> MB used</dd>
        </dl>
        <div class="dash-actions">
            <a class="btn btn-sm" href="/dashboard/subscription">Manage subscription</a>
            <?php if ($planSlug === 'personal'): ?>
                <a class="btn btn-secondary btn-sm" href="/pricing">Compare plans</a>
            <?php endif; ?>
        </div>
    </section>

    <section class="dash-card">
        <h2>Profile completion</h2>
        <div class="progress" role="progressbar" aria-valuenow="<?= (int) $completion['percent'] ?>"
             aria-valuemin="0" aria-valuemax="100"
             aria-label="Profile completion">
            <span class="progress-bar" style="width: <?= (int) $completion['percent'] ?>%"></span>
        </div>
        <p class="muted dash-sub"><?= (int) $completion['percent'] ?>% complete -
            <?= (int) $completion['done'] ?> of <?= (int) $completion['total'] ?> steps done.</p>

        <ul class="check-list">
            <?php foreach ($completion['items'] as $item): ?>
                <li class="check-item<?= $item['done'] ? ' is-done' : '' ?>">
                    <span class="check-mark" aria-hidden="true"><?= $item['done'] ? '&#10003;' : '&#8226;' ?></span>
                    <?php if ($item['done']): ?>
                        <span><?= e($item['label']) ?></span>
                    <?php else: ?>
                        <a href="<?= e($item['href']) ?>"><?= e($item['label']) ?></a>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="dash-card">
        <h2>Quick actions</h2>
        <div class="dash-actions">
            <a class="btn" href="/dashboard/profile">Edit profile</a>
            <a class="btn" href="/dashboard/profile/customise">Customise profile</a>
            <a class="btn" href="/dashboard/analytics">Visitor analytics</a>
            <a class="btn" href="/dashboard/account">Account settings</a>
        </div>
    </section>
</section>
