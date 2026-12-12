<?php /** Admin dashboard overview (Phase 11.1). */ ?>
<section class="admin-shell">
    <?php require th_config('paths.views') . '/partials/flash.php'; ?>

    <header class="admin-head">
        <div>
            <p class="dash-label">Administration</p>
            <h1 class="admin-title">Moderation &amp; Platform Overview</h1>
            <p class="muted dash-sub">Signed in as <?= e((string) $admin['name']) ?> (<?= e((string) ($admin['role'] ?? 'admin')) ?>)</p>
        </div>
    </header>

    <?php require th_config('paths.views') . '/admin/partials/nav.php'; ?>

    <?php if (!empty($dbUnavailable)): ?>
        <div class="alert alert-error">
            Database is currently unavailable. Admin tools require an active MySQL connection and migration <code>008_admin_moderation.sql</code>.
        </div>
    <?php else: ?>
        <div class="admin-stats">
            <article class="admin-stat">
                <p class="admin-stat-label">Total Accounts</p>
                <p class="admin-stat-value"><?= (int) $stats['total_users'] ?></p>
                <p class="admin-stat-sub"><?= (int) $stats['active_users'] ?> active &middot; <?= (int) $stats['suspended_users'] ?> suspended</p>
            </article>
            <article class="admin-stat">
                <p class="admin-stat-label">Claimed Handles</p>
                <p class="admin-stat-value"><?= (int) $stats['claimed_handles'] ?></p>
                <p class="admin-stat-sub"><?= (int) $stats['total_reserved'] ?> reserved in DB (<?= (int) $stats['protected_handles'] ?> protected)</p>
            </article>
            <article class="admin-stat">
                <p class="admin-stat-label">Moderated Profiles</p>
                <p class="admin-stat-value"><?= (int) $stats['hidden_profiles'] ?></p>
                <p class="admin-stat-sub">Hidden/removed &middot; <?= (int) $stats['flagged_profiles'] ?> flagged</p>
            </article>
            <article class="admin-stat">
                <p class="admin-stat-label">Open Reports</p>
                <p class="admin-stat-value"><?= (int) $stats['open_reports'] ?></p>
                <p class="admin-stat-sub"><?= (int) $stats['total_reports'] ?> total submitted</p>
            </article>
            <article class="admin-stat">
                <p class="admin-stat-label">Paid Subscriptions</p>
                <p class="admin-stat-value"><?= (int) ($subscriptionStats['paid_active_count'] ?? 0) ?></p>
                <p class="admin-stat-sub">
                    <?= (int) ($subscriptionStats['personal_count'] ?? 0) ?> Personal &middot;
                    <?= (int) ($subscriptionStats['failed_payments'] ?? 0) ?> failed payments
                </p>
            </article>
        </div>

        <div class="admin-grid-2">
            <section class="dash-card">
                <h2>Open reports</h2>
                <?php if ($openReports === []): ?>
                    <p class="muted">No open reports waiting for review.</p>
                <?php else: ?>
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Handle</th>
                                    <th>Category</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($openReports as $rep): ?>
                                    <tr>
                                        <td>@<?= e((string) $rep['reported_handle']) ?></td>
                                        <td><?= e(TH_REPORT_CATEGORIES[$rep['category']] ?? (string) $rep['category']) ?></td>
                                        <td><span class="admin-badge is-warn"><?= e(TH_REPORT_STATUSES[$rep['status']] ?? (string) $rep['status']) ?></span></td>
                                        <td><a href="/admin/reports/view?id=<?= (int) $rep['id'] ?>">Review</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
                <p class="dash-actions"><a class="btn btn-sm" href="/admin/reports">View all reports</a></p>
            </section>

            <section class="dash-card">
                <h2>Recent audit log</h2>
                <?php if ($recentLogs === []): ?>
                    <p class="muted">No administrative actions recorded yet.</p>
                <?php else: ?>
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Action</th>
                                    <th>Target</th>
                                    <th>Admin</th>
                                    <th>Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentLogs as $log): ?>
                                    <tr>
                                        <td><code><?= e((string) $log['action']) ?></code></td>
                                        <td><?= e((string) ($log['target_identifier'] ?: $log['target_type'])) ?></td>
                                        <td><?= e((string) ($log['admin_username'] ? '@' . $log['admin_username'] : ($log['admin_name'] ?: 'CLI'))) ?></td>
                                        <td class="muted"><?= e((string) $log['created_at']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
                <p class="dash-actions"><a class="btn btn-sm" href="/admin/logs">View full audit log</a></p>
            </section>
        </div>
    <?php endif; ?>
</section>
