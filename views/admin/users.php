<?php /** Admin user search & listing (Phase 11.1). */ ?>
<section class="admin-shell">
    <?php require th_config('paths.views') . '/partials/flash.php'; ?>

    <header class="admin-head">
        <div>
            <p class="dash-label">Administration</p>
            <h1 class="admin-title">Users</h1>
            <p class="muted dash-sub">Search accounts by ID, name, email, or @handle.</p>
        </div>
    </header>

    <?php require th_config('paths.views') . '/admin/partials/nav.php'; ?>

    <section class="dash-card">
        <form class="admin-filter" method="get" action="/admin/users">
            <div class="field">
                <label for="u-q">Search</label>
                <input id="u-q" type="text" name="q" value="<?= e($query) ?>" placeholder="ID, email, name, or @handle">
            </div>
            <div class="field admin-filter-sm">
                <label for="u-status">Status</label>
                <select id="u-status" name="status">
                    <?php foreach (['all' => 'All statuses', 'active' => 'Active', 'pending' => 'Pending', 'suspended' => 'Suspended', 'deactivated' => 'Deactivated', 'deleted' => 'Deleted'] as $k => $lbl): ?>
                        <option value="<?= e($k) ?>"<?= $status === $k ? ' selected' : '' ?>><?= e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field admin-filter-sm">
                <label for="u-role">Role</label>
                <select id="u-role" name="role">
                    <?php foreach (['all' => 'All roles', 'user' => 'User', 'moderator' => 'Moderator', 'admin' => 'Admin'] as $k => $lbl): ?>
                        <option value="<?= e($k) ?>"<?= $role === $k ? ' selected' : '' ?>><?= e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn-primary" type="submit">Filter</button>
        </form>
    </section>

    <section class="dash-card">
        <?php if ($users === []): ?>
            <p class="muted">No user accounts matched that search.</p>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Account</th>
                            <th>Handle</th>
                            <th>Status</th>
                            <th>Role</th>
                            <th>Profile</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <?php
                            $uStatus = !empty($u['deleted_at']) ? 'deleted' : (string) $u['status'];
                            $badgeClass = match ($uStatus) {
                                'active'    => 'is-ok',
                                'pending'   => 'is-warn',
                                'suspended', 'deleted', 'deactivated' => 'is-danger',
                                default     => '',
                            };
                            ?>
                            <tr>
                                <td>#<?= (int) $u['id'] ?></td>
                                <td>
                                    <strong><?= e((string) $u['name']) ?></strong><br>
                                    <span class="muted"><?= e((string) $u['email']) ?></span>
                                </td>
                                <td>
                                    <?php if (!empty($u['username'])): ?>
                                        @<?= e((string) ($u['username_display'] ?: $u['username'])) ?>
                                    <?php else: ?>
                                        <span class="muted">None</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="admin-badge <?= e($badgeClass) ?>"><?= e($uStatus) ?></span></td>
                                <td><span class="admin-badge"><?= e((string) ($u['role'] ?? 'user')) ?></span></td>
                                <td>
                                    <?php if (!empty($u['profile_id'])): ?>
                                        <a href="/admin/profiles/view?id=<?= (int) $u['profile_id'] ?>">
                                            <?= e((string) ($u['moderation_status'] ?? 'approved')) ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a class="btn btn-sm" href="/admin/users/view?id=<?= (int) $u['id'] ?>">Manage</a>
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
                        <a class="btn btn-sm" href="/admin/users?q=<?= rawurlencode($query) ?>&status=<?= rawurlencode($status) ?>&role=<?= rawurlencode($role) ?>&page=<?= $page - 1 ?>">Previous</a>
                    <?php endif; ?>
                    <?php if ($page < $totalPages): ?>
                        <a class="btn btn-sm" href="/admin/users?q=<?= rawurlencode($query) ?>&status=<?= rawurlencode($status) ?>&role=<?= rawurlencode($role) ?>&page=<?= $page + 1 ?>">Next</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>
</section>
