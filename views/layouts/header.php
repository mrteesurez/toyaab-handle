<?php /** Shared page head + site header. Expects $title and $description. */ ?>
<?php $thUser = function_exists('th_auth_user') ? th_auth_user() : null; ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
    <meta name="description" content="<?= e($description) ?>">
    <meta property="og:title" content="<?= e($title) ?>">
    <meta property="og:description" content="<?= e($description) ?>">
    <meta property="og:type" content="website">
    <meta name="twitter:card" content="summary_large_image">
<?php if (!empty($robots)): ?>
    <meta name="robots" content="<?= e($robots) ?>">
<?php endif; ?>
<?php if (!empty($canonical)): ?>
    <link rel="canonical" href="<?= e($canonical) ?>">
    <meta property="og:url" content="<?= e($canonical) ?>">
<?php endif; ?>
<?php if (!empty($og_image)): ?>
    <meta property="og:image" content="<?= e($og_image) ?>">
    <meta name="twitter:image" content="<?= e($og_image) ?>">
<?php endif; ?>
    <link rel="icon" href="/assets/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="/assets/css/main.css">
<?php if (!empty($discovery_styles)): ?>
    <link rel="stylesheet" href="/assets/css/discovery.css">
<?php endif; ?>
</head>
<body>
<header class="site-header">
    <a class="brand" href="/">
        <span class="brand-mark">@</span>
        <span class="brand-name">Toyaab <strong>Handle</strong></span>
    </a>
    <nav class="site-nav">
        <a href="/search">Find a handle</a>
        <?php if ($thUser !== null): ?>
            <?php if (!empty($thUser['username'])): ?>
                <a href="<?= e(th_handle_url($thUser['username_display'])) ?>">@<?= e($thUser['username_display']) ?></a>
            <?php else: ?>
                <a href="/claim">Claim your handle</a>
            <?php endif; ?>
            <a href="/dashboard">Dashboard</a>
            <form class="nav-form" method="post" action="/logout">
                <?= th_csrf_field() ?>
                <button class="btn" type="submit">Sign out</button>
            </form>
        <?php else: ?>
            <a href="/login">Sign in</a>
            <a class="btn btn-primary" href="/register">Claim your handle</a>
        <?php endif; ?>
    </nav>
</header>
<main class="site-main">
