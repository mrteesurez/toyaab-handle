<?php
/** Dashboard section navigation. $active is set by the controller. */
$dashNav = [
    'overview'     => ['/dashboard', 'Overview'],
    'profile'      => ['/dashboard/profile', 'Edit profile'],
    'links'        => ['/dashboard/links', 'Profile links'],
    'customize'    => ['/dashboard/profile/customise', 'Customise'],
    'handle'       => ['/dashboard/handle', 'Handle settings'],
    'analytics'    => ['/dashboard/analytics', 'Analytics'],
    'subscription' => ['/dashboard/subscription', 'Subscription'],
    'account'      => ['/dashboard/account', 'Account settings'],
];
$activeKey = $active ?? 'overview';
?>
<nav class="dash-nav" aria-label="Dashboard sections">
    <?php foreach ($dashNav as $key => [$href, $label]): ?>
        <a href="<?= e($href) ?>"
           class="dash-nav-link<?= $key === $activeKey ? ' is-active' : '' ?>"
           <?= $key === $activeKey ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>
