<?php /** Admin reports moderation queue (Phase 11.1). */ ?>
<section class="admin-shell">
    <?php require th_config('paths.views') . '/partials/flash.php'; ?>

    <header class="admin-head">
        <div>
            <p class="dash-label">Administration</p>
            <h1 class="admin-title">Abuse &amp; Profile Reports</h1>
            <p class="muted dash-sub">Review reports of impersonation, spam, abusive content, inappropriate profiles, and malicious links.</p>
        </div>
    </header>

    <?php require th_config('paths.views') . '/admin/partials/nav.php'; ?>

    <section class="dash-card">
        <form class="admin-filter" method="get" action="/admin/reports">
            <div class="field">
                <label for="r-q">Search</label>
                <input id="r-q" type="text" name="q" value="<?= e($query) ?>" placeholder="@handle or report details">
            </div>
            <div class="field admin-filter-sm">
                <label for="r-status">Status</label>
                <select id="r-status" name="status">
                    <option value="all"<?= $status === 'all' ? ' selected' : '' ?>>All statuses</option>
                    <?php foreach ($statuses as $k => $lbl): ?>
                        <option value="<?= e($k) ?>"<?= $status === $k ? ' selected' : '' ?>><?= e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field admin-filter-sm">
                <label for="r-cat">Category</label>
                <select id="r-cat" name="category">
                    <option value="all"<?= $category === 'all' ? ' selected' : '' ?>>All categories</option>
                    <?php foreach ($categories as $k => $lbl): ?>
                        <option value="<?= e($k) ?>"<?= $category === $k ? ' selected' : '' ?>><?= e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn-primary" type="submit">Filter</button>
        </form>
    </section>

    <section class="dash-card">
        <?php if ($reports === []): ?>
            <p class="muted">No reports matched this filter.</p>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Reported handle</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Submitted</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reports as $r): ?>
                            <?php
                            $rStatus = (string) $r['status'];
                            $rClass = match ($rStatus) {
                                'open'      => 'is-danger',
                                'reviewing' => 'is-warn',
                                'resolved'  => 'is-ok',
                                default     => '',
                            };
                            ?>
                            <tr>
                                <td>#<?= (int) $r['id'] ?></td>
                                <td>
                                    <strong>@<?= e((string) $r['reported_handle']) ?></strong>
                                    <?php if (!empty($r['reported_profile_moderation_status']) && $r['reported_profile_moderation_status'] !== 'approved'): ?>
                                        <br><span class="admin-badge"><?= e((string) $r['reported_profile_moderation_status']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($categories[$r['category']] ?? (string) $r['category']) ?></td>
                                <td><span class="admin-badge <?= e($rClass) ?>"><?= e($statuses[$rStatus] ?? $rStatus) ?></span></td>
                                <td class="muted"><?= e((string) $r['created_at']) ?></td>
                                <td><a class="btn btn-sm" href="/admin/reports/view?id=<?= (int) $r['id'] ?>">Review</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="admin-pagination">
                <span class="muted">Showing page <?= (int) $page ?> of <?= (int) $totalPages ?> (<?= (int) $total ?> total)</span>
                <div class="dash-actions">
                    <?php if ($page > 1): ?>
                        <a class="btn btn-sm" href="/admin/reports?q=<?= rawurlencode($query) ?>&status=<?= rawurlencode($status) ?>&category=<?= rawurlencode($category) ?>&page=<?= $page - 1 ?>">Previous</a>
                    <?php endif; ?>
                    <?php if ($page < $totalPages): ?>
                        <a class="btn btn-sm" href="/admin/reports?q=<?= rawurlencode($query) ?>&status=<?= rawurlencode($status) ?>&category=<?= rawurlencode($category) ?>&page=<?= $page + 1 ?>">Next</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>
</section>
