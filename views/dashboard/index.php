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

    <?php require th_config('paths.views') . '/dashboard/partials/handle-card.php'; ?>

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
            <a class="btn" href="/dashboard/account">Account settings</a>
        </div>
    </section>
</section>
