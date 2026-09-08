<?php
/**
 * Profile editor (Phase 4).
 *
 * Data management only - the public profile page gets its own styling later.
 */
$p            = $profile ?? [];
$platforms    = $platforms ?? [];
$visibilities = $visibilities ?? [];
$links        = $links ?? [];
$errors       = th_errors();

/** Value for an input: old input after a failed save, otherwise the stored one. */
$val = static function (string $field, mixed $stored = null): string {
    $old = th_old($field, '__none__');

    return $old !== '__none__' ? $old : (string) ($stored ?? '');
};
$currentVisibility = (string) ($p['visibility'] ?? 'public');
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
            <h1 class="dash-title">Edit profile</h1>
            <p class="muted dash-sub"><?= e($displayName) ?></p>
        </div>
    </header>

    <?php require th_config('paths.views') . '/dashboard/partials/nav.php'; ?>

    <section class="dash-card">
        <h2>Profile completion</h2>
        <div class="progress" role="progressbar" aria-valuenow="<?= (int) $completion['percent'] ?>"
             aria-valuemin="0" aria-valuemax="100">
            <span class="progress-bar" style="width: <?= (int) $completion['percent'] ?>%"></span>
        </div>
        <p class="muted"><?= (int) $completion['percent'] ?>% complete
            (<?= (int) $completion['done'] ?> of <?= (int) $completion['total'] ?> steps). Nothing here is
            compulsory - fill in only what you want the world to see.</p>
    </section>

    <!-- ------------------------------------------------------------ images -->
    <section class="dash-card">
        <h2>Photos</h2>

        <div class="cover-preview">
            <?php if (!empty($coverUrl)): ?>
                <img src="<?= e($coverUrl) ?>" alt="Your cover image">
            <?php else: ?>
                <span class="muted">No cover image yet</span>
            <?php endif; ?>
        </div>

        <div class="upload-row">
            <form method="post" action="/dashboard/profile/image" enctype="multipart/form-data" class="upload-form">
                <?= th_csrf_field() ?>
                <input type="hidden" name="kind" value="avatar">
                <label for="avatar">Profile photo <span class="muted">(JPG, PNG, GIF or WebP, max 2 MB)</span></label>
                <input type="file" id="avatar" name="image" accept="image/jpeg,image/png,image/gif,image/webp" required>
                <button type="submit" class="btn btn-secondary">Upload photo</button>
            </form>

            <?php if (!empty($p['avatar_path'])): ?>
                <form method="post" action="/dashboard/profile/image/remove" class="inline-form">
                    <?= th_csrf_field() ?>
                    <input type="hidden" name="kind" value="avatar">
                    <button type="submit" class="btn btn-link">Remove photo</button>
                </form>
            <?php endif; ?>
        </div>

        <div class="upload-row">
            <form method="post" action="/dashboard/profile/image" enctype="multipart/form-data" class="upload-form">
                <?= th_csrf_field() ?>
                <input type="hidden" name="kind" value="cover">
                <label for="cover">Cover image <span class="muted">(wide banner, max 5 MB)</span></label>
                <input type="file" id="cover" name="image" accept="image/jpeg,image/png,image/gif,image/webp" required>
                <button type="submit" class="btn btn-secondary">Upload cover</button>
            </form>

            <?php if (!empty($p['cover_path'])): ?>
                <form method="post" action="/dashboard/profile/image/remove" class="inline-form">
                    <?= th_csrf_field() ?>
                    <input type="hidden" name="kind" value="cover">
                    <button type="submit" class="btn btn-link">Remove cover</button>
                </form>
            <?php endif; ?>
        </div>
    </section>

    <!-- ------------------------------------------------------------- form -->
    <form method="post" action="/dashboard/profile" class="profile-form">
        <?= th_csrf_field() ?>

        <section class="dash-card">
            <h2>Identity</h2>

            <div class="field">
                <label for="display_name">Display name</label>
                <input type="text" id="display_name" name="display_name" maxlength="100"
                       value="<?= e($val('display_name', $p['display_name'] ?? '')) ?>">
                <?php if (!empty($errors['display_name'])): ?>
                    <p class="field-error"><?= e($errors['display_name']) ?></p>
                <?php endif; ?>
            </div>

            <div class="field">
                <label>Handle</label>
                <p class="static-value">
                    <?= !empty($handle) ? '@' . e((string) $handle) : '<span class="muted">Not claimed yet</span>' ?>
                </p>
                <p class="hint">Your handle is permanent for now and is changed from
                    <a href="/dashboard/handle">Handle settings</a>.</p>
            </div>

            <div class="field">
                <label for="headline">Short bio / headline</label>
                <input type="text" id="headline" name="headline" maxlength="160"
                       value="<?= e($val('headline', $p['headline'] ?? '')) ?>">
                <?php if (!empty($errors['headline'])): ?>
                    <p class="field-error"><?= e($errors['headline']) ?></p>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="bio">About you</label>
                <textarea id="bio" name="bio" rows="5" maxlength="1000"><?= e($val('bio', $p['bio'] ?? '')) ?></textarea>
                <?php if (!empty($errors['bio'])): ?>
                    <p class="field-error"><?= e($errors['bio']) ?></p>
                <?php endif; ?>
            </div>
        </section>

        <section class="dash-card">
            <h2>Optional information</h2>

            <div class="field">
                <label for="professional_title">Professional title</label>
                <input type="text" id="professional_title" name="professional_title" maxlength="120"
                       value="<?= e($val('professional_title', $p['professional_title'] ?? '')) ?>">
                <?php if (!empty($errors['professional_title'])): ?>
                    <p class="field-error"><?= e($errors['professional_title']) ?></p>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="pronouns">Pronouns</label>
                <input type="text" id="pronouns" name="pronouns" maxlength="40" placeholder="e.g. he/him"
                       value="<?= e($val('pronouns', $p['pronouns'] ?? '')) ?>">
            </div>

            <div class="field">
                <label for="location">Location</label>
                <input type="text" id="location" name="location" maxlength="120"
                       value="<?= e($val('location', $p['location'] ?? '')) ?>">
                <?php if (!empty($errors['location'])): ?>
                    <p class="field-error"><?= e($errors['location']) ?></p>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="website_url">Website</label>
                <input type="url" id="website_url" name="website_url" maxlength="255" placeholder="https://"
                       value="<?= e($val('website_url', $p['website_url'] ?? '')) ?>">
                <?php if (!empty($errors['website_url'])): ?>
                    <p class="field-error"><?= e($errors['website_url']) ?></p>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="public_email">Contact email</label>
                <input type="email" id="public_email" name="public_email" maxlength="190"
                       value="<?= e($val('public_email', $p['public_email'] ?? '')) ?>">
                <?php if (!empty($errors['public_email'])): ?>
                    <p class="field-error"><?= e($errors['public_email']) ?></p>
                <?php endif; ?>
                <label class="check">
                    <input type="checkbox" name="show_email" value="1"
                        <?= !empty($p['show_email']) ? 'checked' : '' ?>>
                    Show this email on my public profile
                </label>
            </div>

            <div class="field">
                <label for="public_phone">Contact phone</label>
                <input type="tel" id="public_phone" name="public_phone" maxlength="40"
                       value="<?= e($val('public_phone', $p['public_phone'] ?? '')) ?>">
                <?php if (!empty($errors['public_phone'])): ?>
                    <p class="field-error"><?= e($errors['public_phone']) ?></p>
                <?php endif; ?>
                <label class="check">
                    <input type="checkbox" name="show_phone" value="1"
                        <?= !empty($p['show_phone']) ? 'checked' : '' ?>>
                    Show this phone number on my public profile
                </label>
            </div>
        </section>

        <section class="dash-card">
            <h2>Social links</h2>
            <p class="hint">Leave a field blank to remove that link. Addresses without https:// are completed
                for you.</p>

            <?php foreach ($platforms as $key => [$label, $placeholder]): ?>
                <div class="field">
                    <label for="link_<?= e($key) ?>"><?= e($label) ?></label>
                    <input type="url" id="link_<?= e($key) ?>" name="links[<?= e($key) ?>]" maxlength="500"
                           placeholder="<?= e($placeholder) ?>"
                           value="<?= e((string) ($links[$key]['url'] ?? '')) ?>">
                    <?php if ($key === 'custom'): ?>
                        <input type="text" name="link_labels[custom]" maxlength="80" placeholder="Link name (optional)"
                               value="<?= e((string) ($links['custom']['label'] ?? '')) ?>">
                    <?php endif; ?>
                    <?php if (!empty($errors['link_' . $key])): ?>
                        <p class="field-error"><?= e($errors['link_' . $key]) ?></p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </section>

        <section class="dash-card">
            <h2>Profile visibility</h2>
            <?php foreach ($visibilities as $value => $label): ?>
                <label class="check">
                    <input type="radio" name="visibility" value="<?= e($value) ?>"
                        <?= $currentVisibility === $value ? 'checked' : '' ?>>
                    <?= e($label) ?>
                </label>
            <?php endforeach; ?>

            <label class="check">
                <input type="checkbox" name="is_indexable" value="1"
                    <?= !empty($p['is_indexable']) ? 'checked' : '' ?>>
                List me in Toyaab Search (public profiles only)
            </label>

            <p class="hint">An unlisted profile still opens for anyone with the direct link
                <?= !empty($handleUrl) ? '(' . e((string) $handleUrl) . ')' : '' ?> - it is simply kept out of
                discovery and search.</p>
        </section>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save profile</button>
            <?php if (!empty($handleUrl)): ?>
                <a class="btn btn-link" href="<?= e((string) $handleUrl) ?>">View public profile</a>
            <?php endif; ?>
        </div>
    </form>
</section>
<?php th_clear_old(); ?>
