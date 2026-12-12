<?php /** Admin audit log viewer (Phase 11.1). */ ?>
<section class="admin-shell">
    <?php require th_config('paths.views') . '/partials/flash.php'; ?>

    <header class="admin-head">
        <div>
            <p class="dash-label">Administration</p>
            <h1 class="admin-title">Admin Audit Log</h1>
            <p class="muted dash-sub">Immutable record of administrative actions across accounts, handles, profiles, and reports.</p>
        </div>
    </header>

    <?php require th_config('paths.views') . '/admin/partials/nav.php'; ?>

    <section class="dash-card">
        <form class="admin-filter" method="get" action="/admin/logs">
            <div class="field">
                <label for="l-q">Search action, target, or details</label>
                <input id="l-q" type="text" name="q" value="<?= e($query) ?>" placeholder="user.suspend, @handle, report...">
            </div>
            <div class="field admin-filter-sm">
                <label for="l-type">Target type</label>
                <select id="l-type" name="target_type">
                    <?php foreach (['all' => 'All types', 'user' => 'User', 'handle' => 'Handle', 'profile' => 'Profile', 'report' => 'Report'] as $k => $lbl): ?>
                        <option value="<?= e($k) ?>"<?= $targetType === $k ? ' selected' : '' ?>><?= e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn-primary" type="submit">Filter</button>
        </form>
    </section>

    <section class="dash-card">
        <?php if ($logs === []): ?>
            <p class="muted">No audit entries matched this filter.</p>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Time (UTC)</th>
                            <th>Admin</th>
                            <th>Action</th>
                            <th>Target</th>
                            <th>Details</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td class="muted"><?= e((string) $log['created_at']) ?></td>
                                <td>
                                    <?php if (!empty($log['admin_user_id'])): ?>
                                        <a href="/admin/users/view?id=<?= (int) $log['admin_user_id'] ?>">
                                            <?= e((string) ($log['admin_username'] ? '@' . $log['admin_username'] : $log['admin_name'])) ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="muted">CLI / System</span>
                                    <?php endif; ?>
                                </td>
                                <td><code><?= e((string) $log['action']) ?></code></td>
                                <td>
                                    <span class="admin-badge"><?= e((string) $log['target_type']) ?></span>
                                    <?= e((string) ($log['target_identifier'] ?? ('#' . ($log['target_id'] ?? '')))) ?>
                                </td>
                                <td><pre class="admin-code"><?= e((string) ($log['details'] ?? '-')) ?></pre></td>
                                <td class="muted"><?= e((string) (th_format_ip($log['ip_address'] ?? null) ?? '-')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="admin-pagination">
                <span class="muted">Showing page <?= (int) $page ?> of <?= (int) $totalPages ?> (<?= (int) $total ?> total)</span>
                <div class="dash-actions">
                    <?php if ($page > 1): ?>
                        <a class="btn btn-sm" href="/admin/logs?q=<?= rawurlencode($query) ?>&target_type=<?= rawurlencode($targetType) ?>&page=<?= $page - 1 ?>">Previous</a>
                    <?php endif; ?>
                    <?php if ($page < $totalPages): ?>
                        <a class="btn btn-sm" href="/admin/logs?q=<?= rawurlencode($query) ?>&target_type=<?= rawurlencode($targetType) ?>&page=<?= $page + 1 ?>">Next</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>
</section>
