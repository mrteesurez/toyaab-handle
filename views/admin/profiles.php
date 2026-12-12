<?php /** Admin profiles moderation queue & search (Phase 11.1). */ ?>
<section class="admin-shell">
    <?php require th_config('paths.views') . '/partials/flash.php'; ?>

    <header class="admin-head">
        <div>
            <p class="dash-label">Administration</p>
            <h1 class="admin-title">Profiles Moderation</h1>
            <p class="muted dash-sub">Inspect public or hidden profiles, change visibility status, and moderate profile information.</p>
        </div>
    </header>

    <?php require th_config('paths.views') . '/admin/partials/nav.php'; ?>

    <section class="dash-card">
        <form class="admin-filter" method="get" action="/admin/profiles">
            <div class="field">
                <label for="p-q">Search profiles</label>
                <input id="p-q" type="text" name="q" value="<?= e($query) ?>" placeholder="@handle, display name, headline, or email">
            </div>
            <div class="field admin-filter-sm">
                <label for="p-status">Moderation status</label>
                <select id="p-status" name="status">
                    <option value="all"<?= $modStatus === 'all' ? ' selected' : '' ?>>All statuses</option>
                    <?php foreach ($statuses as $key => $label): ?>
                        <option value="<?= e($key) ?>"<?= $modStatus === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn-primary" type="submit">Filter</button>
        </form>
    </section>

    <section class="dash-card">
        <?php if ($profiles === []): ?>
            <p class="muted">No profiles matched this filter.</p>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Profile</th>
                            <th>Visibility</th>
                            <th>Moderation</th>
                            <th>Open reports</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($profiles as $p): ?>
                            <?php
                            $m = (string) ($p['moderation_status'] ?? 'approved');
                            $mClass = match ($m) {
                                'approved' => 'is-ok',
                                'flagged'  => 'is-warn',
                                'hidden', 'removed' => 'is-danger',
                                default    => '',
                            };
                            ?>
                            <tr>
                                <td>
                                    <strong><?= e((string) ($p['display_name'] ?: $p['account_name'])) ?></strong><br>
                                    <span class="muted">
                                        <?= !empty($p['username']) ? '@' . e((string) ($p['username_display'] ?: $p['username'])) : 'no handle' ?>
                                        &middot; <?= e((string) $p['email']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="admin-badge"><?= e((string) ($p['visibility'] ?? 'public')) ?></span>
                                </td>
                                <td>
                                    <span class="admin-badge <?= e($mClass) ?>"><?= e($statuses[$m] ?? $m) ?></span>
                                </td>
                                <td>
                                    <?php if ((int) $p['open_reports'] > 0): ?>
                                        <span class="admin-badge is-danger"><?= (int) $p['open_reports'] ?> open</span>
                                    <?php else: ?>
                                        <span class="muted">0</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a class="btn btn-sm" href="/admin/profiles/view?id=<?= (int) $p['id'] ?>">Moderate</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="admin-pagination">
                <span class="muted">Showing page <?= (int) $page ?> of <?= (int) $totalPages ?> (<?= (int) $total ?> total)</span>
                <div class="dash-actions">
                    <?php if ($page > 1): ?>
                        <a class="btn btn-sm" href="/admin/profiles?q=<?= rawurlencode($query) ?>&status=<?= rawurlencode($modStatus) ?>&page=<?= $page - 1 ?>">Previous</a>
                    <?php endif; ?>
                    <?php if ($page < $totalPages): ?>
                        <a class="btn btn-sm" href="/admin/profiles?q=<?= rawurlencode($query) ?>&status=<?= rawurlencode($modStatus) ?>&page=<?= $page + 1 ?>">Next</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>
</section>
