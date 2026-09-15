<?php
/**
 * Public identity page (Phase 5.1).
 * Expects: $view (shaped profile data), $social, $custom (link lists).
 * Identity only - no posts, comments, likes or follower counts by design.
 */
?>
<?php /* Phase 6.2: preset keys only, mapped to predefined classes server-side. */ ?>
<section class="identity <?= e($view['style_class'] ?? 'theme-default') ?>"
         aria-label="Profile of <?= e($view['display_name']) ?>">

    <div class="identity-cover<?= $view['cover_url'] === null ? ' is-empty' : '' ?>">
        <?php if ($view['cover_url'] !== null): ?>
            <img src="<?= e($view['cover_url']) ?>" alt="" loading="lazy">
        <?php endif; ?>
    </div>

    <div class="identity-card">
        <div class="identity-head">
            <div class="identity-avatar" aria-hidden="true">
                <?php if ($view['avatar_url'] !== null): ?>
                    <img src="<?= e($view['avatar_url']) ?>" alt="">
                <?php else: ?>
                    <span><?= e($view['initials']) ?></span>
                <?php endif; ?>
            </div>
            <div class="identity-actions">
                <button class="btn btn-secondary" type="button"
                        data-share-url="<?= e($view['handle_url']) ?>"
                        data-share-title="<?= e($view['display_name'] . ' on Toyaab Handle') ?>">
                    Share profile
                </button>
                <button class="btn" type="button"
                        data-copy-target="identity-url"
                        data-copy-status="identity-copy-status">
                    Copy link
                </button>
            </div>
        </div>

        <h1 class="identity-name">
            <?= e($view['display_name']) ?>
            <?php if ($view['verified']): ?>
                <span class="identity-badge" title="Verified account" aria-label="Verified account">&#10003;</span>
            <?php endif; ?>
        </h1>
        <p class="identity-handle">
            @<?= e($view['handle']) ?>
            <?php if (!empty($view['pronouns'])): ?>
                <span class="identity-pronouns">&middot; <?= e($view['pronouns']) ?></span>
            <?php endif; ?>
        </p>

        <?php if (!empty($view['title'])): ?>
            <p class="identity-title"><?= e($view['title']) ?></p>
        <?php endif; ?>
        <?php if (!empty($view['headline'])): ?>
            <p class="identity-headline"><?= e($view['headline']) ?></p>
        <?php endif; ?>
        <?php if (!empty($view['bio'])): ?>
            <p class="identity-bio"><?= nl2br(e($view['bio'])) ?></p>
        <?php endif; ?>

        <ul class="identity-meta">
            <?php if (!empty($view['location'])): ?>
                <li><span aria-hidden="true">&#9906;</span> <?= e($view['location']) ?></li>
            <?php endif; ?>
            <?php if (!empty($view['website'])): ?>
                <li><span aria-hidden="true">&#128279;</span>
                    <a href="<?= e($view['website']) ?>" rel="noopener nofollow" target="_blank">
                        <?= e(profile_link_host($view['website'])) ?>
                    </a>
                </li>
            <?php endif; ?>
            <?php if (!empty($view['email'])): ?>
                <li><span aria-hidden="true">&#9993;</span>
                    <a href="mailto:<?= e($view['email']) ?>"><?= e($view['email']) ?></a>
                </li>
            <?php endif; ?>
            <?php if (!empty($view['phone'])): ?>
                <li><span aria-hidden="true">&#9990;</span>
                    <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $view['phone']) ?? '') ?>"><?= e($view['phone']) ?></a>
                </li>
            <?php endif; ?>
        </ul>

        <?php if ($social !== []): ?>
            <ul class="identity-social">
                <?php foreach ($social as $link): ?>
                    <li>
                        <a class="social-chip social-<?= e($link['platform']) ?>"
                           href="<?= e($link['url']) ?>" rel="noopener me" target="_blank">
                            <?= e($link['label']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <?php if ($custom !== []): ?>
        <div class="identity-links">
            <?php foreach ($custom as $link): ?>
                <a class="identity-link" href="<?= e($link['url']) ?>" rel="noopener nofollow" target="_blank">
                    <span class="identity-link-glyph" aria-hidden="true"><?= $link['glyph'] ?></span>
                    <span class="identity-link-label"><?= e($link['label']) ?></span>
                    <span class="identity-link-host"><?= e($link['host']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="identity-share">
        <input id="identity-url" class="copy-input" type="text" readonly
               value="<?= e($view['handle_url']) ?>" aria-label="Profile URL">
        <p id="identity-copy-status" class="copy-status" role="status" aria-live="polite"></p>
    </div>

    <p class="identity-footer muted">
        <a href="/">Create your own Toyaab Handle</a>
    </p>
</section>
