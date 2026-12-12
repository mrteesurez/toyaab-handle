<?php /** Admin subscriptions, plans, and payments overview (/admin/subscriptions - Phase 13). */ ?>
<?php
$stats          = $stats ?? [];
$catalog        = $catalog ?? ['plans' => []];
$gatewaySummary = $gatewaySummary ?? ['active_label' => 'Not configured', 'checkout_ready' => false];
$subscriptions  = $subscriptions ?? [];
$payments       = $payments ?? [];
$plans          = $catalog['plans'] ?? [];
?>
<section class="admin-shell">
    <?php require th_config('paths.views') . '/partials/flash.php'; ?>

    <header class="admin-head">
        <div>
            <p class="dash-label">Administration</p>
            <h1 class="admin-title">Subscriptions &amp; Monetization</h1>
            <p class="muted dash-sub">Review plans, inspect user subscriptions, monitor payment records, and manage statuses.</p>
        </div>
    </header>

    <?php require th_config('paths.views') . '/admin/partials/nav.php'; ?>

    <div class="admin-stats">
        <article class="admin-stat">
            <p class="admin-stat-label">Total Subscriptions</p>
            <p class="admin-stat-value"><?= (int) ($stats['total_subscriptions'] ?? 0) ?></p>
            <p class="admin-stat-sub">
                <?= (int) ($stats['personal_count'] ?? 0) ?> Personal &middot;
                <?= (int) ($stats['pro_count'] ?? 0) ?> Pro &middot;
                <?= (int) ($stats['business_count'] ?? 0) ?> Business
            </p>
        </article>
        <article class="admin-stat">
            <p class="admin-stat-label">Active Paid Plans</p>
            <p class="admin-stat-value"><?= (int) ($stats['paid_active_count'] ?? 0) ?></p>
            <p class="admin-stat-sub"><?= (int) ($stats['past_due_count'] ?? 0) ?> past due &middot; <?= (int) ($stats['suspended_count'] ?? 0) ?> suspended</p>
        </article>
        <article class="admin-stat">
            <p class="admin-stat-label">Payments Recorded</p>
            <p class="admin-stat-value"><?= (int) ($stats['succeeded_payments'] ?? 0) ?></p>
            <p class="admin-stat-sub"><?= (int) ($stats['failed_payments'] ?? 0) ?> failed payments</p>
        </article>
        <article class="admin-stat">
            <p class="admin-stat-label">Payment Gateway</p>
            <p class="admin-stat-value"><?= e((string) ($gatewaySummary['active_label'] ?? 'None')) ?></p>
            <p class="admin-stat-sub"><?= !empty($gatewaySummary['checkout_ready']) ? 'Live checkout enabled (USD)' : 'Disabled until .env keys added' ?></p>
        </article>
    </div>

    <!-- ---------------------------------------------------- Plans Reference -->
    <section class="dash-card">
        <h2>Configured Plans (USD)</h2>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Plan</th>
                        <th>Target Audience</th>
                        <th>Monthly</th>
                        <th>Annual</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($plans as $pl): ?>
                        <tr>
                            <td><strong><?= e((string) $pl['name']) ?></strong> (<code><?= e((string) $pl['slug']) ?></code>)</td>
                            <td><?= e((string) $pl['target_audience']) ?></td>
                            <td><?= e((string) ($pl['monthly_formatted'] ?? '$0')) ?> USD</td>
                            <td><?= e((string) ($pl['annual_formatted'] ?? '$0')) ?> USD</td>
                            <td><span class="admin-badge <?= !empty($pl['is_active']) ? 'is-ok' : 'is-warn' ?>"><?= !empty($pl['is_active']) ? 'Active' : 'Inactive' ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- -------------------------------------------- User Subscriptions List -->
    <section class="dash-card">
        <h2>User Subscriptions</h2>
        <form class="admin-filter admin-table-gap" method="get" action="/admin/subscriptions">
            <div class="field">
                <label for="sub-q">Search user</label>
                <input id="sub-q" type="text" name="q" value="<?= e($query) ?>" placeholder="Email, name, or @handle">
            </div>
            <div class="field admin-filter-sm">
                <label for="sub-plan">Plan</label>
                <select id="sub-plan" name="plan">
                    <?php foreach (['all' => 'All plans', 'personal' => 'Personal', 'pro' => 'Pro', 'business' => 'Business'] as $k => $lbl): ?>
                        <option value="<?= e($k) ?>"<?= $planSlug === $k ? ' selected' : '' ?>><?= e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field admin-filter-sm">
                <label for="sub-status">Status</label>
                <select id="sub-status" name="status">
                    <option value="all"<?= $status === 'all' ? ' selected' : '' ?>>All statuses</option>
                    <?php foreach (TH_SUBSCRIPTION_STATUSES as $k => $lbl): ?>
                        <option value="<?= e($k) ?>"<?= $status === $k ? ' selected' : '' ?>><?= e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn-primary" type="submit">Filter</button>
        </form>

        <?php if ($subscriptions === []): ?>
            <p class="muted">No subscriptions found matching the current filters (ensure migration 009 is applied).</p>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Account</th>
                            <th>Plan</th>
                            <th>Cycle</th>
                            <th>Status</th>
                            <th>Period End</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($subscriptions as $sub): ?>
                            <?php
                            $st = (string) $sub['status'];
                            $badge = match ($st) {
                                'active' => 'is-ok',
                                'past_due', 'cancelled' => 'is-warn',
                                'suspended', 'expired' => 'is-danger',
                                default => '',
                            };
                            ?>
                            <tr>
                                <td>
                                    <strong><?= e((string) $sub['user_name']) ?></strong>
                                    <?php if (!empty($sub['user_username'])): ?>
                                        <span class="muted">(@<?= e((string) ($sub['user_username_display'] ?: $sub['user_username'])) ?>)</span>
                                    <?php endif; ?>
                                    <br><span class="muted"><?= e((string) $sub['user_email']) ?></span>
                                </td>
                                <td><strong><?= e((string) $sub['plan_name']) ?></strong></td>
                                <td><?= e(ucfirst((string) $sub['billing_interval'])) ?></td>
                                <td>
                                    <span class="admin-badge <?= e($badge) ?>"><?= e(TH_SUBSCRIPTION_STATUSES[$st] ?? ucfirst($st)) ?></span>
                                    <?php if (!empty($sub['cancel_at_period_end'])): ?>
                                        <span class="muted">(Cancels at end)</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= !empty($sub['current_period_end']) ? e((string) $sub['current_period_end']) : '<span class="muted">Lifetime</span>' ?></td>
                                <td><a class="btn btn-sm" href="/admin/subscriptions/view?id=<?= (int) $sub['id'] ?>">Manage</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="admin-pagination">
                <span class="muted">Showing page <?= (int) $page ?> of <?= (int) $totalPages ?> (<?= (int) $total ?> total)</span>
                <div class="dash-actions">
                    <?php if ($page > 1): ?>
                        <a class="btn btn-sm" href="/admin/subscriptions?<?= e(http_build_query(['q' => $query, 'plan' => $planSlug, 'status' => $status, 'page' => $page - 1])) ?>">Previous</a>
                    <?php endif; ?>
                    <?php if ($page < $totalPages): ?>
                        <a class="btn btn-sm" href="/admin/subscriptions?<?= e(http_build_query(['q' => $query, 'plan' => $planSlug, 'status' => $status, 'page' => $page + 1])) ?>">Next</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <!-- ---------------------------------------------- Recent Payment Records -->
    <section class="dash-card">
        <h2>Recent Payment Records</h2>
        <form class="admin-filter admin-table-gap" method="get" action="/admin/subscriptions">
            <input type="hidden" name="q" value="<?= e($query) ?>">
            <input type="hidden" name="plan" value="<?= e($planSlug) ?>">
            <input type="hidden" name="status" value="<?= e($status) ?>">
            <div class="field admin-filter-sm">
                <label for="pay-status">Payment Status</label>
                <select id="pay-status" name="pay_status">
                    <option value="all"<?= $payStatus === 'all' ? ' selected' : '' ?>>All payments</option>
                    <?php foreach (TH_PAYMENT_STATUSES as $k => $lbl): ?>
                        <option value="<?= e($k) ?>"<?= $payStatus === $k ? ' selected' : '' ?>><?= e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn-sm" type="submit">Filter Payments</button>
        </form>

        <?php if ($payments === []): ?>
            <p class="muted">No payment transactions recorded yet.</p>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Account</th>
                            <th>Plan</th>
                            <th>Amount</th>
                            <th>Gateway</th>
                            <th>Status</th>
                            <th>Reference</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payments as $pm): ?>
                            <?php
                            $ps = (string) $pm['payment_status'];
                            $pBadge = match ($ps) {
                                'succeeded' => 'is-ok',
                                'pending'   => 'is-warn',
                                'failed', 'cancelled' => 'is-danger',
                                default     => '',
                            };
                            ?>
                            <tr>
                                <td><?= e((string) $pm['payment_date']) ?></td>
                                <td>
                                    <a href="/admin/users/view?id=<?= (int) $pm['user_id'] ?>"><?= e((string) $pm['user_name']) ?></a><br>
                                    <span class="muted"><?= e((string) $pm['user_email']) ?></span>
                                </td>
                                <td><?= e((string) $pm['plan_name']) ?> (<?= e(ucfirst((string) $pm['billing_interval'])) ?>)</td>
                                <td>$<?= e(number_format((float) $pm['amount'], 2)) ?> <?= e((string) $pm['currency']) ?></td>
                                <td><?= e(ucfirst((string) $pm['payment_gateway'])) ?></td>
                                <td><span class="admin-badge <?= e($pBadge) ?>"><?= e(TH_PAYMENT_STATUSES[$ps] ?? ucfirst($ps)) ?></span></td>
                                <td><code><?= e((string) $pm['gateway_reference']) ?></code></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</section>
