<?php
/** Admin section navigation. $active and $openReportCount are set by controller. */
$adminNav = [
    'overview'      => ['/admin', 'Overview'],
    'users'         => ['/admin/users', 'Users'],
    'handles'       => ['/admin/handles', 'Handles'],
    'profiles'      => ['/admin/profiles', 'Profiles'],
    'reports'       => ['/admin/reports', 'Reports'],
    'subscriptions' => ['/admin/subscriptions', 'Subscriptions'],
    'logs'          => ['/admin/logs', 'Audit Log'],
];
$activeKey = $active ?? 'overview';
$openCount = (int) ($openReportCount ?? 0);
?>
<nav class="dash-nav" aria-label="Administration sections">
    <?php foreach ($adminNav as $key => [$href, $label]): ?>
        <a href="<?= e($href) ?>"
           class="dash-nav-link<?= $key === $activeKey ? ' is-active' : '' ?>"
           <?= $key === $activeKey ? 'aria-current="page"' : '' ?>>
            <?= e($label) ?>
            <?php if ($key === 'reports' && $openCount > 0): ?>
                <span class="admin-nav-count"><?= $openCount ?></span>
            <?php endif; ?>
        </a>
    <?php endforeach; ?>
</nav>
