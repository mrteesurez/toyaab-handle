<?php
/**
 * Phase 6.2 - basic profile customization.
 *
 * A short list of polished presets, not a website builder: the form only ever
 * submits preset keys, which the server re-checks against its whitelist.
 * Works without JavaScript and stays readable on a small screen.
 */
$themes       = $themes ?? [];
$styleOptions = $styleOptions ?? [];
$appearance   = $appearance ?? [];
$previewClass = 'theme-' . ($appearance['theme'] ?? 'default')
    . ' bg-' . ($appearance['background_style'] ?? 'plain')
    . ' btns-' . ($appearance['button_style'] ?? 'rounded')
    . ' align-' . ($appearance['text_align'] ?? 'left')
    . ' avatar-' . ($appearance['avatar_shape'] ?? 'circle')
    . ' cards-' . ($appearance['card_style'] ?? 'flat');
?>
<section class="dash">
    <?php require th_config('paths.views') . '/partials/flash.php'; ?>

    <header class="dash-head">
        <?php if (!empty($avatarUrl)): ?>
            <img class="avatar avatar-sm avatar-img" src="<?= e($avatarUrl) ?>" alt="Your profile photo">
        <?php else: ?>
            <div class="avatar avatar-sm" aria-hidden="true"><?= e($initials) ?></div>
        <?php endif; ?>
        <div>
            <h1 class="dash-title">Customize</h1>
            <p class="muted dash-sub">Pick a look for your public profile. A few polished presets, nothing complicated.</p>
        </div>
    </header>

    <?php require th_config('paths.views') . '/dashboard/partials/nav.php'; ?>

    <!-- ---------------------------------------------------------- preview -->
    <section class="dash-card">
        <h2>Preview</h2>
        <div class="style-preview <?= e($previewClass) ?>">
            <div class="style-preview-inner">
                <div class="style-preview-avatar" aria-hidden="true"><?= e($initials) ?></div>
                <p class="style-preview-name"><?= e($displayName) ?></p>
                <p class="style-preview-handle">@<?= e($handle ?? 'yourhandle') ?></p>
                <span class="style-preview-btn">Follow link</span>
                <span class="style-preview-card">Your link card</span>
            </div>
        </div>
        <p class="muted hint">Saved styles show on your public profile straight away.</p>
    </section>

    <form method="post" action="/dashboard/customize">
        <?= th_csrf_field() ?>

        <!-- ------------------------------------------------------- themes -->
        <section class="dash-card">
            <h2>Theme</h2>
            <ul class="theme-grid">
                <?php foreach ($themes as $key => [$name, $note]): ?>
                    <li>
                        <label class="theme-option theme-<?= e($key) ?><?= ($appearance['theme'] ?? 'default') === $key ? ' is-active' : '' ?>">
                            <input type="radio" name="theme" value="<?= e($key) ?>"
                                   <?= ($appearance['theme'] ?? 'default') === $key ? 'checked' : '' ?>>
                            <span class="theme-swatch" aria-hidden="true"></span>
                            <span class="theme-name"><?= e($name) ?></span>
                            <span class="theme-note muted"><?= e($note) ?></span>
                        </label>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>

        <!-- -------------------------------------------------- style presets -->
        <?php foreach ($styleOptions as $column => $spec): ?>
            <section class="dash-card">
                <h2><?= e($spec['label']) ?></h2>
                <ul class="style-grid">
                    <?php foreach ($spec['options'] as $key => $label): ?>
                        <?php $checked = ($appearance[$column] ?? $spec['default']) === $key; ?>
                        <li>
                            <label class="style-option<?= $checked ? ' is-active' : '' ?>">
                                <input type="radio" name="<?= e($column) ?>" value="<?= e($key) ?>"
                                       <?= $checked ? 'checked' : '' ?>>
                                <span><?= e($label) ?></span>
                            </label>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endforeach; ?>

        <div class="dash-card">
            <button class="btn btn-primary" type="submit">Save style</button>
            <?php if (!empty($handleUrl)): ?>
                <a class="btn btn-secondary" href="<?= e($handleUrl) ?>" target="_blank" rel="noopener">View profile</a>
            <?php endif; ?>
        </div>
    </form>
</section>
