<?php /** Admin single subscription detail, payments & status controls (/admin/subscriptions/view - Phase 13). */ ?>
<?php
$sub      = $sub ?? [];
$payments = $payments ?? [];
$events   = $events ?? [];
$status   = (string) ($sub['status'] ?? 'active');
$planSlug = strtolower((string) ($sub['plan_slug'] ?? 'personal'));
$badge = match ($status) {
    'active' => 'is-ok',
    'past_due', 'cancelled' => 'is-warn',
    'suspended', 'expired' => 'is-danger',
    default => '',
};
?>
<section class="admin-shell">
    <?php require th_config('paths.views') . '/partials/flash.php'; ?>

    <header class="admin-head">
        <div>
            <p class="dash-label"><a href="/admin/subscriptions">&larr; Back to subscriptions</a></p>
            <h1 class="admin-title">Subscription #<?= (int) $sub['id'] ?></h1>
            <p class="muted dash-sub">
                <?= e((string) $sub['user_name']) ?> &middot; <?= e((string) $sub['user_email']) ?>
                <?php if (!empty($sub['user_username'])): ?>
                    &middot; @<?= e((string) ($sub['user_username_display'] ?: $sub['user_username'])) ?>
                <?php endif; ?>
            </p>
        </div>
    </header>

    <?php require th_config('paths.views') . '/admin/partials/nav.php'; ?>

    <div class="admin-grid-2">
        <section class="dash-card">
            <h2>Subscription Details</h2>
            <dl class="detail-grid">
                <dt>User Account</dt>
                <dd><a href="/admin/users/view?id=<?= (int) $sub['user_id'] ?>">Account #<?= (int) $sub['user_id'] ?> (<?= e((string) $sub['user_name']) ?>)</a></dd>
                <dt>Plan</dt>
                <dd><strong><?= e((string) $sub['plan_name']) ?></strong> (<code><?= e($planSlug) ?></code>)</dd>
                <dt>Billing Cycle</dt>
                <dd><?= e(ucfirst((string) $sub['billing_interval'])) ?></dd>
                <dt>Status</dt>
                <dd><span class="admin-badge <?= e($badge) ?>"><?= e(TH_SUBSCRIPTION_STATUSES[$status] ?? ucfirst($status)) ?></span></dd>
                <dt>Cancel at Period End</dt>
                <dd><?= !empty($sub['cancel_at_period_end']) ? 'Yes' : 'No' ?></dd>
                <dt>Current Period Start</dt>
                <dd><?= !empty($sub['current_period_start']) ? e((string) $sub['current_period_start']) : '-' ?></dd>
                <dt>Current Period End</dt>
                <dd><?= !empty($sub['current_period_end']) ? e((string) $sub['current_period_end']) : 'Lifetime / No expiry' ?></dd>
                <dt>Gateway</dt>
                <dd><?= !empty($sub['gateway']) ? e(ucfirst((string) $sub['gateway'])) : 'None' ?></dd>
                <?php if (!empty($sub['suspended_reason'])): ?>
                    <dt>Suspension Reason</dt>
                    <dd><?= e((string) $sub['suspended_reason']) ?></dd>
                <?php endif; ?>
            </dl>
        </section>

        <section class="dash-card">
            <h2>Administrative Controls</h2>
            <p class="muted admin-note-sm">
                Every action updates the subscription safely and appends an entry to the immutable admin audit log.
            </p>

            <?php if ($status === 'suspended'): ?>
                <form method="post" action="/admin/subscriptions/status" class="admin-btn-gap">
                    <?= th_csrf_field() ?>
                    <input type="hidden" name="subscription_id" value="<?= (int) $sub['id'] ?>">
                    <input type="hidden" name="action" value="reactivate">
                    <div class="field">
                        <label for="reactivate-reason">Note (optional)</label>
                        <input id="reactivate-reason" type="text" name="reason" maxlength="255" placeholder="Billing review resolved...">
                    </div>
                    <button class="btn btn-primary" type="submit">Reactivate Subscription</button>
                </form>
            <?php else: ?>
                <form method="post" action="/admin/subscriptions/status"
                      data-confirm="Suspend paid entitlements on this subscription? The user drops safely to Personal limits without data loss.">
                    <?= th_csrf_field() ?>
                    <input type="hidden" name="subscription_id" value="<?= (int) $sub['id'] ?>">
                    <input type="hidden" name="action" value="suspend">
                    <div class="field">
                        <label for="sub-suspend-reason">Suspension reason</label>
                        <input id="sub-suspend-reason" type="text" name="reason" maxlength="255" placeholder="Chargeback, abuse, or billing review...">
                    </div>
                    <button class="btn btn-danger" type="submit">Suspend Subscription</button>
                </form>
            <?php endif; ?>

            <?php if ($planSlug !== 'personal'): ?>
                <hr class="admin-sep">
                <form method="post" action="/admin/subscriptions/status"
                      data-confirm="End this paid subscription immediately and transition the user cleanly to Personal (Free)? Profile and link data will be preserved.">
                    <?= th_csrf_field() ?>
                    <input type="hidden" name="subscription_id" value="<?= (int) $sub['id'] ?>">
                    <input type="hidden" name="action" value="expire">
                    <div class="field">
                        <label for="expire-reason">Downgrade / Expiry note</label>
                        <input id="expire-reason" type="text" name="reason" maxlength="255" placeholder="Manual cancellation or expired billing term...">
                    </div>
                    <button class="btn btn-sm" type="submit">End Paid Term &amp; Move to Personal</button>
                </form>
            <?php endif; ?>
        </section>
    </div>

    <section class="dash-card">
        <h2>Payment Records</h2>
        <?php if ($payments === []): ?>
            <p class="muted">No payment records associated with this user.</p>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Plan</th>
                            <th>Amount</th>
                            <th>Gateway</th>
                            <th>Status</th>
                            <th>Reference</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payments as $pm): ?>
                            <tr>
                                <td><?= e((string) $pm['payment_date']) ?></td>
                                <td><?= e((string) $pm['plan_name']) ?> (<?= e(ucfirst((string) $pm['billing_interval'])) ?>)</td>
                                <td>$<?= e(number_format((float) $pm['amount'], 2)) ?> <?= e((string) $pm['currency']) ?></td>
                                <td><?= e(ucfirst((string) $pm['payment_gateway'])) ?></td>
                                <td><span class="admin-badge"><?= e((string) $pm['payment_status']) ?></span></td>
                                <td><code><?= e((string) $pm['gateway_reference']) ?></code></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="dash-card">
        <h2>Subscription Event History</h2>
        <?php if ($events === []): ?>
            <p class="muted">No subscription events recorded.</p>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Event</th>
                            <th>Summary</th>
                            <th>Gateway</th>
                            <th>Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($events as $ev): ?>
                            <tr>
                                <td><code><?= e((string) $ev['event_type']) ?></code></td>
                                <td><?= e((string) ($ev['summary'] ?? '')) ?></td>
                                <td><?= !empty($ev['gateway']) ? e((string) $ev['gateway']) : '-' ?></td>
                                <td class="muted"><?= e((string) $ev['created_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</section>
