<?php /** Shared page head + site header. Expects $title and $description. */ ?>
<?php
$thUser   = function_exists('th_auth_user') ? th_auth_user() : null;
$isHome   = !empty($home_styles);
$navLink  = static fn (string $anchor): string => $isHome ? $anchor : '/' . $anchor;
$mainCls  = 'site-main' . (!empty($full_bleed_main) ? ' site-main-wide' : '');
$adminOk  = $thUser !== null && function_exists('th_is_admin') && th_is_admin($thUser);
$hasHandle = $thUser !== null && !empty($thUser['username']);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
    <meta name="description" content="<?= e($description) ?>">
    <meta property="og:site_name" content="<?= e((string) th_config('app.name', 'Toyaab Handle')) ?>">
    <meta property="og:title" content="<?= e($title) ?>">
    <meta property="og:description" content="<?= e($description) ?>">
    <meta property="og:type" content="<?= e((string) ($og_type ?? 'website')) ?>">
    <meta name="twitter:card" content="<?= e((string) ($twitter_card ?? (!empty($og_image) ? 'summary_large_image' : 'summary'))) ?>">
    <meta name="twitter:title" content="<?= e($title) ?>">
    <meta name="twitter:description" content="<?= e($description) ?>">
<?php if (!empty($robots)): ?>
    <meta name="robots" content="<?= e($robots) ?>">
<?php endif; ?>
<?php if (!empty($canonical)): ?>
    <link rel="canonical" href="<?= e($canonical) ?>">
    <meta property="og:url" content="<?= e($canonical) ?>">
<?php endif; ?>
<?php if (!empty($profile_username)): ?>
    <meta property="profile:username" content="<?= e($profile_username) ?>">
<?php endif; ?>
<?php if (!empty($og_image)): ?>
    <meta property="og:image" content="<?= e($og_image) ?>">
    <meta name="twitter:image" content="<?= e($og_image) ?>">
<?php if (!empty($og_image_alt)): ?>
    <meta property="og:image:alt" content="<?= e($og_image_alt) ?>">
    <meta name="twitter:image:alt" content="<?= e($og_image_alt) ?>">
<?php endif; ?>
<?php endif; ?>
<?php if (!empty($json_ld) && is_array($json_ld)): ?>
    <script type="application/ld+json"><?= json_encode($json_ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
<?php endif; ?>
    <link rel="icon" href="<?= e(th_asset('/assets/images/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(th_asset('/assets/css/main.css')) ?>">
<?php if (!empty($home_styles)): ?>
    <link rel="stylesheet" href="<?= e(th_asset('/assets/css/home.css')) ?>">
<?php endif; ?>
<?php if (!empty($discovery_styles)): ?>
    <link rel="stylesheet" href="<?= e(th_asset('/assets/css/discovery.css')) ?>">
<?php endif; ?>
<?php if (!empty($admin_styles)): ?>
    <link rel="stylesheet" href="<?= e(th_asset('/assets/css/admin.css')) ?>">
<?php endif; ?>
<?php if (!empty($pricing_styles)): ?>
    <link rel="stylesheet" href="<?= e(th_asset('/assets/css/pricing.css')) ?>">
<?php endif; ?>
<?php if (!empty($analytics_styles)): ?>
    <link rel="stylesheet" href="<?= e(th_asset('/assets/css/analytics.css')) ?>">
<?php endif; ?>
<?php if (!empty($profile_theme_styles)): ?>
    <link rel="stylesheet" href="<?= e(th_asset('/assets/css/profile-themes.css')) ?>">
<?php endif; ?>
<?php if (!empty($customise_styles)): ?>
    <link rel="stylesheet" href="<?= e(th_asset('/assets/css/customise.css')) ?>">
<?php endif; ?>
</head>
<body<?= $isHome ? ' class="page-home"' : '' ?>>
<a class="skip-link" href="#main-content">Skip to content</a>

<header class="site-header">
    <div class="site-header-inner">
        <a class="brand" href="/">
            <span class="brand-mark" aria-hidden="true">@</span>
            <span class="brand-name">Toyaab <strong>Handle</strong></span>
        </a>

        <nav class="site-nav-links" aria-label="Primary navigation">
            <a href="/">Home</a>
            <a href="<?= e($navLink('#features')) ?>">Features</a>
            <a href="/pricing"<?= !empty($pricing_styles) ? ' class="is-active"' : '' ?>>Pricing</a>
            <a href="<?= e($navLink('#faq')) ?>">FAQ</a>
            <a href="/search">Directory</a>
        </nav>

        <div class="site-nav-actions">
            <?php if ($thUser !== null): ?>
                <?php if ($hasHandle): ?>
                    <a class="nav-action-link" href="<?= e(th_handle_url($thUser['username_display'])) ?>">@<?= e($thUser['username_display']) ?></a>
                <?php else: ?>
                    <a class="nav-action-link" href="/claim">Claim Handle</a>
                <?php endif; ?>
                <a class="nav-action-link" href="/dashboard">Dashboard</a>
                <?php if ($adminOk): ?>
                    <a class="nav-action-link" href="/admin">Admin</a>
                <?php endif; ?>
                <form class="nav-form" method="post" action="/logout">
                    <?= th_csrf_field() ?>
                    <button class="btn btn-nav-ghost" type="submit">Sign out</button>
                </form>
            <?php else: ?>
                <a class="nav-action-link" href="/login">Login</a>
                <a class="btn btn-primary nav-cta" href="/register">Create Your Handle</a>
            <?php endif; ?>
        </div>

        <button class="nav-toggle" type="button"
                id="mobile-nav-toggle"
                aria-expanded="false"
                aria-controls="mobile-nav-drawer"
                aria-label="Open navigation menu">
            <span class="nav-toggle-icon" aria-hidden="true">
                <span></span>
                <span></span>
                <span></span>
            </span>
        </button>
    </div>

    <div class="mobile-nav-backdrop" id="mobile-nav-backdrop" hidden></div>
    <nav class="mobile-nav" id="mobile-nav-drawer" aria-label="Mobile navigation" hidden>
        <ul class="mobile-nav-list">
            <li><a class="mobile-nav-link" href="/" data-mobile-nav-close>Home</a></li>
            <li><a class="mobile-nav-link" href="<?= e($navLink('#features')) ?>" data-mobile-nav-close>Features</a></li>
            <li><a class="mobile-nav-link" href="<?= e($navLink('#how-it-works')) ?>" data-mobile-nav-close>How It Works</a></li>
            <li><a class="mobile-nav-link" href="/pricing" data-mobile-nav-close>Pricing</a></li>
            <li><a class="mobile-nav-link" href="<?= e($navLink('#faq')) ?>" data-mobile-nav-close>FAQ</a></li>
            <li><a class="mobile-nav-link" href="/search" data-mobile-nav-close>Find a Handle</a></li>
        </ul>

        <div class="mobile-nav-divider" aria-hidden="true"></div>

        <div class="mobile-nav-actions">
            <?php if ($thUser !== null): ?>
                <?php if ($hasHandle): ?>
                    <a class="mobile-nav-link" href="<?= e(th_handle_url($thUser['username_display'])) ?>" data-mobile-nav-close>@<?= e($thUser['username_display']) ?> (Public Profile)</a>
                <?php else: ?>
                    <a class="mobile-nav-link" href="/claim" data-mobile-nav-close>Claim Your Handle</a>
                <?php endif; ?>
                <a class="mobile-nav-link" href="/dashboard" data-mobile-nav-close>Dashboard</a>
                <?php if ($adminOk): ?>
                    <a class="mobile-nav-link" href="/admin" data-mobile-nav-close>Admin Moderation</a>
                <?php endif; ?>
                <form class="mobile-nav-form" method="post" action="/logout">
                    <?= th_csrf_field() ?>
                    <button class="btn btn-secondary mobile-nav-btn" type="submit">Sign out</button>
                </form>
            <?php else: ?>
                <a class="btn btn-secondary mobile-nav-btn" href="/login" data-mobile-nav-close>Login</a>
                <a class="btn btn-primary mobile-nav-btn" href="/register" data-mobile-nav-close>Create Your Handle</a>
            <?php endif; ?>
        </div>
    </nav>
</header>

<main id="main-content" class="<?= e($mainCls) ?>">
