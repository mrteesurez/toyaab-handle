<?php /** Admin account detail & moderation actions (Phase 11.1). */ ?>
<section class="admin-shell">
    <?php require th_config('paths.views') . '/partials/flash.php'; ?>

    <header class="admin-head">
        <div>
            <p class="dash-label"><a href="/admin/users">&larr; Back to users</a></p>
            <h1 class="admin-title"><?= e((string) $target['name']) ?></h1>
            <p class="muted dash-sub">Account #<?= (int) $target['id'] ?> &middot; <?= e((string) $target['email']) ?></p>
        </div>
    </header>

    <?php require th_config('paths.views') . '/admin/partials/nav.php'; ?>

    <div class="admin-grid-2">
        <section class="dash-card">
            <h2>Account details</h2>
            <?php $isDeleted = !empty($target['deleted_at']); ?>
            <dl class="detail-grid">
                <dt>Status</dt>
                <dd>
                    <span class="admin-badge <?= $isDeleted || $target['status'] === 'suspended' ? 'is-danger' : ($target['status'] === 'active' ? 'is-ok' : 'is-warn') ?>">
                        <?= e($isDeleted ? 'deleted' : (string) $target['status']) ?>
                    </span>
                </dd>
                <dt>Role</dt>
                <dd><span class="admin-badge"><?= e((string) ($target['role'] ?? 'user')) ?></span></dd>
                <dt>Handle</dt>
                <dd>
                    <?php if (!empty($target['username'])): ?>
                        @<?= e((string) ($target['username_display'] ?: $target['username'])) ?>
                        (<a href="/admin/handles?lookup=<?= rawurlencode((string) $target['username']) ?>">manage handle</a>)
                    <?php else: ?>
                        <span class="muted">No handle claimed</span>
                    <?php endif; ?>
                </dd>
                <dt>Email verified</dt>
                <dd><?= !empty($target['email_verified_at']) ? e((string) $target['email_verified_at']) : 'Unverified' ?></dd>
                <dt>Last login</dt>
                <dd>
                    <?= !empty($target['last_login_at']) ? e((string) $target['last_login_at']) : 'Never' ?>
                    <?php if ($ip = th_format_ip($target['last_login_ip'] ?? null)): ?>
                        <span class="muted">(<?= e($ip) ?>)</span>
                    <?php endif; ?>
                </dd>
                <dt>Subscription</dt>
                <dd>
                    <?php if (!empty($userSubscription)): ?>
                        <strong><?= e((string) $userSubscription['plan_name']) ?></strong>
                        <span class="admin-badge"><?= e((string) $userSubscription['status']) ?></span>
                        (<a href="/admin/subscriptions/view?id=<?= (int) $userSubscription['id'] ?>">inspect</a>)
                    <?php else: ?>
                        <span class="muted">Personal (Default)</span>
                    <?php endif; ?>
                </dd>
                <dt>Created</dt>
                <dd><?= e((string) $target['created_at']) ?></dd>
                <?php if (!empty($target['suspended_at'])): ?>
                    <dt>Suspended</dt>
                    <dd>
                        <?= e((string) $target['suspended_at']) ?>
                        <?php if (!empty($target['suspended_reason'])): ?>
                            <br><span class="muted">Reason: <?= e((string) $target['suspended_reason']) ?></span>
                        <?php endif; ?>
                    </dd>
                <?php endif; ?>
                <?php if ($isDeleted): ?>
                    <dt>Deleted at</dt>
                    <dd><?= e((string) $target['deleted_at']) ?></dd>
                <?php endif; ?>
            </dl>

            <?php if ($profile !== null && !empty($profile['id'])): ?>
                <div class="dash-actions">
                    <a class="btn btn-primary btn-sm" href="/admin/profiles/view?id=<?= (int) $profile['id'] ?>">Moderate profile (<?= (int) $linkCount ?> links)</a>
                    <?php if (!empty($target['username']) && !$isDeleted && $target['status'] === 'active' && !in_array($profile['moderation_status'] ?? 'approved', ['hidden', 'removed'], true)): ?>
                        <a class="btn btn-sm" href="<?= e(th_handle_url((string) $target['username'])) ?>" target="_blank" rel="noopener">View public profile</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="dash-card">
            <h2>Account moderation</h2>
            <?php if ($isDeleted): ?>
                <p class="muted">This account has been soft-deleted and all login tokens are invalidated.</p>
            <?php elseif ((int) $target['id'] === (int) $admin['id']): ?>
                <p class="muted">Self-suspension and self-deletion are disabled to prevent locking yourself out.</p>
            <?php else: ?>
                <?php if ($target['status'] === 'suspended'): ?>
                    <p class="alert alert-error">Account is currently suspended and cannot sign in.</p>
                    <form method="post" action="/admin/users/unsuspend">
                        <?= th_csrf_field() ?>
                        <input type="hidden" name="user_id" value="<?= (int) $target['id'] ?>">
                        <button class="btn btn-primary" type="submit">Unsuspend account</button>
                    </form>
                <?php else: ?>
                    <form method="post" action="/admin/users/suspend"
                          data-confirm="Suspend this account and revoke all active sessions?">
                        <?= th_csrf_field() ?>
                        <input type="hidden" name="user_id" value="<?= (int) $target['id'] ?>">
                        <div class="field">
                            <label for="suspend-reason">Suspension reason</label>
                            <input id="suspend-reason" type="text" name="reason" maxlength="255" placeholder="Policy violation, spam, impersonation...">
                        </div>
                        <button class="btn btn-danger" type="submit">
                            Suspend account
                        </button>
                    </form>
                <?php endif; ?>

                <?php if (!empty($isFullAdmin)): ?>
                    <hr class="admin-sep">
                    <div class="admin-danger-box">
                        <h3 class="admin-heading-sm">Delete account</h3>
                        <p class="muted admin-note-sm">
                            Soft-deletes the account, disables sign-in immediately, and revokes all tokens.
                            If you want the handle to become claimable again, release the handle in the Handles tab.
                        </p>
                        <form method="post" action="/admin/users/delete"
                              data-confirm="Permanently soft-delete this account? The user will lose access immediately.">
                            <?= th_csrf_field() ?>
                            <input type="hidden" name="user_id" value="<?= (int) $target['id'] ?>">
                            <div class="field">
                                <label for="delete-note">Deletion note</label>
                                <input id="delete-note" type="text" name="note" maxlength="255" placeholder="Reason for account removal">
                            </div>
                            <button class="btn btn-danger" type="submit">
                                Delete account
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </div>

    <section class="dash-card">
        <h2>Reports on this account's profile</h2>
        <?php if ($reports === []): ?>
            <p class="muted">No reports filed against this profile.</p>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reports as $rep): ?>
                            <tr>
                                <td>#<?= (int) $rep['id'] ?></td>
                                <td><?= e(TH_REPORT_CATEGORIES[$rep['category']] ?? (string) $rep['category']) ?></td>
                                <td><span class="admin-badge"><?= e(TH_REPORT_STATUSES[$rep['status']] ?? (string) $rep['status']) ?></span></td>
                                <td><?= e((string) $rep['created_at']) ?></td>
                                <td><a href="/admin/reports/view?id=<?= (int) $rep['id'] ?>">Inspect</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</section>
