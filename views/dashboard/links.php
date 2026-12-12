<?php
/**
 * Phase 6.1 - profile links manager.
 *
 * Mobile-first, no JavaScript required: every action is a small POST form so
 * the screen keeps working on slow or old browsers.
 */
$customLinks = $customLinks ?? [];
$linkIcons   = $linkIcons ?? [];
$editingId   = (int) ($editingId ?? 0);
$errors      = th_errors();
$total       = count($customLinks);

$old = static function (string $field, string $fallback = ''): string {
    $value = th_old($field, '__none__');

    return $value !== '__none__' ? $value : $fallback;
};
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
            <h1 class="dash-title">Profile links</h1>
            <p class="muted dash-sub">Anything you want people to reach from your profile.</p>
        </div>
    </header>

    <?php require th_config('paths.views') . '/dashboard/partials/nav.php'; ?>

    <!-- --------------------------------------------------------- add link -->
    <?php if ($editingId === 0): ?>
        <section class="dash-card">
            <h2>Add a link</h2>
            <form method="post" action="/dashboard/links" class="link-form">
                <?= th_csrf_field() ?>

                <div class="field">
                    <label for="link-label">Title</label>
                    <input id="link-label" type="text" name="label" maxlength="80" required
                           placeholder="My Store" value="<?= e($old('label')) ?>">
                    <?php if (isset($errors['label'])): ?>
                        <p class="field-error"><?= e($errors['label']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="field">
                    <label for="link-url">Web address</label>
                    <input id="link-url" type="text" name="url" maxlength="500" required
                           inputmode="url" placeholder="https://example.com"
                           value="<?= e($old('url')) ?>">
                    <?php if (isset($errors['url'])): ?>
                        <p class="field-error"><?= e($errors['url']) ?></p>
                    <?php endif; ?>
                    <p class="muted hint">Only web addresses (https:// or http://) are allowed.</p>
                </div>

                <div class="field">
                    <label for="link-icon">Icon</label>
                    <select id="link-icon" name="icon">
                        <?php foreach ($linkIcons as $key => [$label, $glyph]): ?>
                            <option value="<?= e($key) ?>" <?= $old('icon', 'link') === $key ? 'selected' : '' ?>>
                                <?= $glyph ?> <?= e($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <label class="check">
                    <input type="checkbox" name="is_visible" value="1" checked>
                    <span>Show this link on my public profile</span>
                </label>

                <button class="btn btn-primary" type="submit">Add link</button>
            </form>
        </section>
    <?php endif; ?>

    <!-- ------------------------------------------------------- link list -->
    <section class="dash-card">
        <h2>Your links <span class="muted">(<?= (int) $total ?>)</span></h2>

        <?php if ($customLinks === []): ?>
            <p class="muted">No links yet. Add your website, store, portfolio or anything else you share often.</p>
        <?php else: ?>
            <ul class="link-list">
                <?php foreach ($customLinks as $index => $link): ?>
                    <?php
                    $id        = (int) $link['id'];
                    $isVisible = !empty($link['is_visible']);
                    $editing   = $editingId === $id;
                    ?>
                    <li class="link-item<?= $isVisible ? '' : ' is-hidden' ?>">
                        <?php if ($editing): ?>
                            <form method="post" action="/dashboard/links/update" class="link-form">
                                <?= th_csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $id ?>">

                                <div class="field">
                                    <label for="edit-label-<?= $id ?>">Title</label>
                                    <input id="edit-label-<?= $id ?>" type="text" name="label" maxlength="80" required
                                           value="<?= e($old('label', (string) $link['label'])) ?>">
                                    <?php if (isset($errors['label'])): ?>
                                        <p class="field-error"><?= e($errors['label']) ?></p>
                                    <?php endif; ?>
                                </div>

                                <div class="field">
                                    <label for="edit-url-<?= $id ?>">Web address</label>
                                    <input id="edit-url-<?= $id ?>" type="text" name="url" maxlength="500" required
                                           inputmode="url" value="<?= e($old('url', (string) $link['url'])) ?>">
                                    <?php if (isset($errors['url'])): ?>
                                        <p class="field-error"><?= e($errors['url']) ?></p>
                                    <?php endif; ?>
                                </div>

                                <div class="field">
                                    <label for="edit-icon-<?= $id ?>">Icon</label>
                                    <select id="edit-icon-<?= $id ?>" name="icon">
                                        <?php foreach ($linkIcons as $key => [$label, $glyph]): ?>
                                            <option value="<?= e($key) ?>"
                                                <?= (string) ($link['icon'] ?? 'link') === $key ? 'selected' : '' ?>>
                                                <?= $glyph ?> <?= e($label) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <label class="check">
                                    <input type="checkbox" name="is_visible" value="1" <?= $isVisible ? 'checked' : '' ?>>
                                    <span>Show this link on my public profile</span>
                                </label>

                                <div class="link-actions">
                                    <button class="btn btn-primary" type="submit">Save link</button>
                                    <a class="btn" href="/dashboard/links">Cancel</a>
                                </div>
                            </form>
                        <?php else: ?>
                            <div class="link-main">
                                <span class="link-glyph" aria-hidden="true"><?= profile_link_glyph($link['icon'] ?? null) ?></span>
                                <div class="link-text">
                                    <strong class="link-title"><?= e((string) $link['label']) ?></strong>
                                    <?php $safeLinkUrl = profile_normalize_url((string) ($link['url'] ?? '')); ?>
                                    <?php if ($safeLinkUrl !== null): ?>
                                        <a class="link-url" href="<?= e($safeLinkUrl) ?>"
                                           rel="noopener nofollow" target="_blank"><?= e($safeLinkUrl) ?></a>
                                    <?php endif; ?>
                                    <?php if (!$isVisible): ?>
                                        <span class="link-tag">Hidden</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="link-actions">
                                <form method="post" action="/dashboard/links/move">
                                    <?= th_csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= $id ?>">
                                    <input type="hidden" name="direction" value="up">
                                    <button class="btn btn-icon" type="submit" title="Move up"
                                            aria-label="Move <?= e((string) $link['label']) ?> up"
                                        <?= $index === 0 ? 'disabled' : '' ?>>&#9650;</button>
                                </form>
                                <form method="post" action="/dashboard/links/move">
                                    <?= th_csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= $id ?>">
                                    <input type="hidden" name="direction" value="down">
                                    <button class="btn btn-icon" type="submit" title="Move down"
                                            aria-label="Move <?= e((string) $link['label']) ?> down"
                                        <?= $index === $total - 1 ? 'disabled' : '' ?>>&#9660;</button>
                                </form>
                                <form method="post" action="/dashboard/links/toggle">
                                    <?= th_csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= $id ?>">
                                    <button class="btn" type="submit"><?= $isVisible ? 'Hide' : 'Show' ?></button>
                                </form>
                                <a class="btn" href="/dashboard/links?edit=<?= $id ?>">Edit</a>
                                <form method="post" action="/dashboard/links/delete"
                                      data-confirm="Delete this link?">
                                    <?= th_csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= $id ?>">
                                    <button class="btn btn-danger" type="submit">Delete</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <?php if (!empty($handleUrl)): ?>
        <p class="muted">Links appear on your public profile:
            <a href="<?= e($handleUrl) ?>" target="_blank" rel="noopener">view profile</a>.</p>
    <?php endif; ?>
</section>
