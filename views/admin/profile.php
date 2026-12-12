<?php /** Admin profile moderation detail view (Phase 11.1). */ ?>
<section class="admin-shell">
    <?php require th_config('paths.views') . '/partials/flash.php'; ?>

    <header class="admin-head">
        <div>
            <p class="dash-label"><a href="/admin/profiles">&larr; Back to profiles</a></p>
            <h1 class="admin-title">
                <?= e((string) ($profile['display_name'] ?: $profile['account_name'])) ?>
                <?php if (!empty($profile['username'])): ?>
                    (@<?= e((string) ($profile['username_display'] ?: $profile['username'])) ?>)
                <?php endif; ?>
            </h1>
            <p class="muted dash-sub">
                Profile #<?= (int) $profile['id'] ?> &middot;
                Owner: <a href="/admin/users/view?id=<?= (int) $profile['account_id'] ?>"><?= e((string) $profile['email']) ?></a>
            </p>
        </div>
        <div class="dash-actions">
            <?php
            $modStatus = (string) ($profile['moderation_status'] ?? 'approved');
            $isReachable = empty($profile['deleted_at'])
                && ($profile['user_status'] ?? '') === 'active'
                && ($profile['visibility'] ?? 'public') !== 'private'
                && !in_array($modStatus, ['hidden', 'removed'], true)
                && !empty($profile['username']);
            ?>
            <?php if ($isReachable): ?>
                <a class="btn btn-sm" href="<?= e(th_handle_url((string) $profile['username'])) ?>" target="_blank" rel="noopener">Open public profile</a>
            <?php endif; ?>
            <a class="btn btn-sm" href="/admin/users/view?id=<?= (int) $profile['account_id'] ?>">View owner account</a>
        </div>
    </header>

    <?php require th_config('paths.views') . '/admin/partials/nav.php'; ?>

    <div class="admin-grid-2">
        <section class="dash-card">
            <h2>Moderation visibility</h2>
            <dl class="detail-grid">
                <dt>User visibility</dt>
                <dd><span class="admin-badge"><?= e((string) ($profile['visibility'] ?? 'public')) ?></span></dd>
                <dt>Moderation status</dt>
                <dd>
                    <span class="admin-badge <?= $modStatus === 'approved' ? 'is-ok' : ($modStatus === 'flagged' ? 'is-warn' : 'is-danger') ?>">
                        <?= e($statuses[$modStatus] ?? $modStatus) ?>
                    </span>
                </dd>
                <?php if (!empty($profile['moderated_at'])): ?>
                    <dt>Last moderated</dt>
                    <dd>
                        <?= e((string) $profile['moderated_at']) ?>
                        <?php if (!empty($profile['moderator_name'])): ?>
                            by <?= e((string) $profile['moderator_name']) ?>
                        <?php endif; ?>
                    </dd>
                <?php endif; ?>
                <?php if (!empty($profile['moderation_note'])): ?>
                    <dt>Moderation note</dt>
                    <dd><?= e((string) $profile['moderation_note']) ?></dd>
                <?php endif; ?>
            </dl>

            <form method="post" action="/admin/profiles/moderate">
                <?= th_csrf_field() ?>
                <input type="hidden" name="profile_id" value="<?= (int) $profile['id'] ?>">
                <div class="field">
                    <label for="m-status">Set moderation status</label>
                    <select id="m-status" name="moderation_status">
                        <?php foreach ($statuses as $key => $label): ?>
                            <option value="<?= e($key) ?>"<?= $modStatus === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="m-note">Moderation note</label>
                    <textarea id="m-note" name="moderation_note" rows="3" maxlength="500"
                              placeholder="Internal moderation reason and action summary..."><?= e((string) ($profile['moderation_note'] ?? '')) ?></textarea>
                </div>
                <button class="btn btn-primary" type="submit">Save moderation status</button>
            </form>

            <?php if ($modStatus !== 'hidden'): ?>
                <form class="inline-form admin-section-gap" method="post" action="/admin/profiles/moderate"
                      data-confirm="Hide this profile from all public routes, search, and APIs?">
                    <?= th_csrf_field() ?>
                    <input type="hidden" name="profile_id" value="<?= (int) $profile['id'] ?>">
                    <input type="hidden" name="moderation_status" value="hidden">
                    <input type="hidden" name="moderation_note" value="<?= e((string) ($profile['moderation_note'] ?: 'Hidden by moderation')) ?>">
                    <button class="btn btn-danger btn-sm" type="submit">Quick hide profile</button>
                </form>
            <?php endif; ?>
        </section>

        <section class="dash-card">
            <h2>Profile images</h2>
            <div class="admin-grid-2">
                <div>
                    <p class="admin-heading-sm">Avatar</p>
                    <?php if ($avatarUrl !== null): ?>
                        <img class="admin-media-thumb" src="<?= e($avatarUrl) ?>" alt="Profile avatar">
                        <form method="post" action="/admin/profiles/remove-media"
                              data-confirm="Delete this user's avatar image?">
                            <?= th_csrf_field() ?>
                            <input type="hidden" name="profile_id" value="<?= (int) $profile['id'] ?>">
                            <input type="hidden" name="kind" value="avatar">
                            <button class="btn btn-danger btn-sm" type="submit">Remove avatar</button>
                        </form>
                    <?php else: ?>
                        <p class="muted">No avatar uploaded.</p>
                    <?php endif; ?>
                </div>
                <div>
                    <p class="admin-heading-sm">Cover image</p>
                    <?php if ($coverUrl !== null): ?>
                        <img class="admin-media-thumb" src="<?= e($coverUrl) ?>" alt="Profile cover">
                        <form method="post" action="/admin/profiles/remove-media"
                              data-confirm="Delete this user's cover image?">
                            <?= th_csrf_field() ?>
                            <input type="hidden" name="profile_id" value="<?= (int) $profile['id'] ?>">
                            <input type="hidden" name="kind" value="cover">
                            <button class="btn btn-danger btn-sm" type="submit">Remove cover</button>
                        </form>
                    <?php else: ?>
                        <p class="muted">No cover uploaded.</p>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </div>

    <section class="dash-card">
        <h2>Moderate profile information</h2>
        <p class="muted">Select any offending fields to clear them permanently from the profile.</p>
        <form method="post" action="/admin/profiles/clear-field"
              data-confirm="Clear the selected profile fields permanently?">
            <?= th_csrf_field() ?>
            <input type="hidden" name="profile_id" value="<?= (int) $profile['id'] ?>">
            <div class="admin-grid-2">
                <?php foreach ($clearableFields as $col => $label): ?>
                    <?php $val = trim((string) ($profile[$col] ?? '')); ?>
                    <label class="admin-field-check">
                        <input type="checkbox" name="fields[]" value="<?= e($col) ?>"<?= $val === '' ? ' disabled' : '' ?>>
                        <span>
                            <strong><?= e($label) ?></strong>
                            <span class="admin-field-preview"><?= $val !== '' ? e($val) : '(empty)' ?></span>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
            <div class="field admin-section-gap">
                <label for="cf-note">Moderation note (optional)</label>
                <input id="cf-note" type="text" name="moderation_note" maxlength="500" placeholder="Cleared abusive or impersonating field(s)...">
            </div>
            <button class="btn btn-danger" type="submit">Clear selected fields</button>
        </form>
    </section>

    <section class="dash-card">
        <h2>Profile links (<?= count($links) ?>)</h2>
        <?php if ($links === []): ?>
            <p class="muted">No links stored on this profile.</p>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Label &amp; URL</th>
                            <th>Visible</th>
                            <th>Moderation actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($links as $lnk): ?>
                            <tr>
                                <td><span class="admin-badge"><?= !empty($lnk['is_social']) ? 'Social' : 'Custom' ?></span></td>
                                <td>
                                    <strong><?= e((string) $lnk['label']) ?></strong><br>
                                    <span class="admin-code"><?= e((string) $lnk['url']) ?></span>
                                </td>
                                <td>
                                    <span class="admin-badge <?= !empty($lnk['is_visible']) ? 'is-ok' : 'is-warn' ?>">
                                        <?= !empty($lnk['is_visible']) ? 'Visible' : 'Hidden' ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="dash-actions">
                                        <?php if (!empty($lnk['is_visible'])): ?>
                                            <form class="inline-form" method="post" action="/admin/profiles/link-action">
                                                <?= th_csrf_field() ?>
                                                <input type="hidden" name="profile_id" value="<?= (int) $profile['id'] ?>">
                                                <input type="hidden" name="link_id" value="<?= (int) $lnk['id'] ?>">
                                                <input type="hidden" name="op" value="hide">
                                                <button class="btn btn-sm" type="submit">Hide</button>
                                            </form>
                                        <?php else: ?>
                                            <form class="inline-form" method="post" action="/admin/profiles/link-action">
                                                <?= th_csrf_field() ?>
                                                <input type="hidden" name="profile_id" value="<?= (int) $profile['id'] ?>">
                                                <input type="hidden" name="link_id" value="<?= (int) $lnk['id'] ?>">
                                                <input type="hidden" name="op" value="show">
                                                <button class="btn btn-sm" type="submit">Show</button>
                                            </form>
                                        <?php endif; ?>
                                        <form class="inline-form" method="post" action="/admin/profiles/link-action"
                                              data-confirm="Delete this link permanently?">
                                            <?= th_csrf_field() ?>
                                            <input type="hidden" name="profile_id" value="<?= (int) $profile['id'] ?>">
                                            <input type="hidden" name="link_id" value="<?= (int) $lnk['id'] ?>">
                                            <input type="hidden" name="op" value="delete">
                                            <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="dash-card">
        <h2>Reports for this profile</h2>
        <?php if ($reports === []): ?>
            <p class="muted">No reports filed against this profile.</p>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Category</th>
                            <th>Details</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reports as $rep): ?>
                            <tr>
                                <td>#<?= (int) $rep['id'] ?></td>
                                <td><?= e(TH_REPORT_CATEGORIES[$rep['category']] ?? (string) $rep['category']) ?></td>
                                <td><?= e(th_truncate((string) ($rep['description'] ?? ''), 100)) ?: '-' ?></td>
                                <td><span class="admin-badge"><?= e(TH_REPORT_STATUSES[$rep['status']] ?? (string) $rep['status']) ?></span></td>
                                <td><a href="/admin/reports/view?id=<?= (int) $rep['id'] ?>">Inspect</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</section>
