<?php
/**
 * Authenticated Dashboard Subscription & Billing Management (/dashboard/subscription - Phase 13).
 *
 * Displays active plan, limits & usage, upgrade options, cancellation controls,
 * verified payment history, and gateway status honestly without fabricating billing data.
 */

$subscription   = $subscription ?? [];
$plan           = $plan ?? [];
$catalog        = $catalog ?? ['plans' => [], 'matrix' => []];
$gatewaySummary = $gatewaySummary ?? ['checkout_ready' => false, 'active_label' => 'Not configured'];
$payments       = $payments ?? [];
$events         = $events ?? [];

$planSlug       = strtolower((string) ($plan['slug'] ?? 'personal'));
$planName       = (string) ($plan['name'] ?? 'Personal');
$subStatus      = (string) ($subscription['status'] ?? 'active');
$subStatusLabel = TH_SUBSCRIPTION_STATUSES[$subStatus] ?? ucfirst($subStatus);
$interval       = (string) ($subscription['billing_interval'] ?? 'lifetime');
$periodEnd      = (string) ($subscription['current_period_end'] ?? '');
$cancelAtEnd    = !empty($subscription['cancel_at_period_end']);
$checkoutReady  = !empty($gatewaySummary['checkout_ready']);

$usedBytes      = (int) ($storageUsedBytes ?? 0);
$usedMb         = number_format($usedBytes / 1048576, 2, '.', '');
$limitMb        = (int) ($storageLimitMb ?? 10);
$maxLinks       = (int) ($maxCustomLinks ?? 50);
$currentLinks   = (int) ($linkCount ?? 0);
$maxProfiles    = th_user_feature_limit((int) $user['id'], 'max_profiles', 1);
$catalogPlans   = $catalog['plans'] ?? [];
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
            <h1 class="dash-title">Subscription &amp; Billing</h1>
            <p class="muted dash-sub">Manage your plan, allowances, renewals, and payment history.</p>
        </div>
    </header>

    <?php require th_config('paths.views') . '/dashboard/partials/nav.php'; ?>

    <?php if ($subStatus === 'past_due'): ?>
        <div class="alert alert-warn">
            A recent billing charge failed or expired. Retry an upgrade or contact support if your bank declined the transaction.
        </div>
    <?php elseif ($subStatus === 'suspended' && ($subscription['plan_slug'] ?? 'personal') !== 'personal'): ?>
        <div class="alert alert-error">
            Your paid subscription is suspended<?php if (!empty($subscription['suspended_reason'])): ?> (<?= e((string) $subscription['suspended_reason']) ?>)<?php endif; ?>.
            Your account continues operating on Personal (Free) limits without data loss.
        </div>
    <?php endif; ?>

    <!-- -------------------------------------------------- Current Plan Summary -->
    <section class="dash-card">
        <h2>Current plan</h2>
        <dl class="detail-grid">
            <dt>Active plan</dt>
            <dd>
                <strong><?= e($planName) ?></strong>
                <?php if ($planSlug === 'personal'): ?>
                    <span class="sub-badge is-neutral">Free forever</span>
                <?php else: ?>
                    <span class="sub-badge <?= $subStatus === 'active' ? 'is-ok' : ($subStatus === 'past_due' ? 'is-warn' : 'is-neutral') ?>">
                        <?= e($subStatusLabel) ?>
                    </span>
                <?php endif; ?>
            </dd>

            <dt>Billing cycle</dt>
            <dd>
                <?php if ($planSlug === 'personal'): ?>
                    Lifetime ($0.00 USD)
                <?php else: ?>
                    <?= e(ucfirst($interval)) ?>
                    (<?= e($interval === 'annual'
                        ? '$' . number_format((float) ($plan['annual_price'] ?? 0), 2) . ' USD/year'
                        : '$' . number_format((float) ($plan['monthly_price'] ?? 0), 2) . ' USD/month') ?>)
                <?php endif; ?>
            </dd>

            <dt>Renewal / End date</dt>
            <dd>
                <?php if ($planSlug === 'personal' || $periodEnd === ''): ?>
                    Does not expire
                <?php elseif ($cancelAtEnd): ?>
                    Ends <?= e($periodEnd) ?> UTC &middot; Scheduled to move cleanly to Personal (Free)
                <?php else: ?>
                    Active through <?= e($periodEnd) ?> UTC
                <?php endif; ?>
            </dd>

            <dt>Payment gateway</dt>
            <dd>
                <?php if ($checkoutReady): ?>
                    <?= e((string) $gatewaySummary['active_label']) ?> (USD)
                <?php else: ?>
                    <span class="muted">Gateway not configured in this environment</span>
                <?php endif; ?>
            </dd>
        </dl>

        <div class="dash-actions">
            <a class="btn btn-sm" href="/pricing">View full plan comparison</a>
            <?php if ($planSlug !== 'personal' && !$cancelAtEnd): ?>
                <form method="post"
                      action="/dashboard/subscription/cancel"
                      class="inline-form"
                      data-confirm="Cancel paid renewal at the end of this period? You will keep paid benefits until your period end date and your profile/links will stay safe.">
                    <?= th_csrf_field() ?>
                    <button class="btn btn-danger btn-sm" type="submit">Cancel at period end</button>
                </form>
            <?php endif; ?>
        </div>
    </section>

    <!-- ---------------------------------------------------- Usage & Allowances -->
    <section class="dash-card">
        <h2>Usage &amp; limits</h2>
        <dl class="detail-grid sub-meta-compact">
            <dt>Custom links</dt>
            <dd><?= $currentLinks ?> of <?= $maxLinks ?> used</dd>

            <dt>Media storage</dt>
            <dd><?= e($usedMb) ?> MB of <?= $limitMb ?> MB used</dd>

            <dt>Public profiles</dt>
            <dd>1 created (plan allowance: up to <?= $maxProfiles ?>)</dd>

            <dt>Visitor analytics</dt>
            <dd>
                <?php if (th_user_has_feature((int) $user['id'], 'advanced_analytics')): ?>
                    <strong>Included</strong> &middot; <a href="/dashboard/analytics">Open Visitor Analytics</a>
                <?php else: ?>
                    <span class="muted">Pro &amp; Business &middot; <a href="/dashboard/analytics">Preview requirements</a></span>
                <?php endif; ?>
            </dd>

            <dt>Themes &amp; custom sections</dt>
            <dd>
                <?php if (th_user_has_feature((int) $user['id'], 'advanced_customisation')): ?>
                    <strong>Included</strong> (up to <?= (int) th_user_feature_limit((int) $user['id'], 'max_profile_sections', 5) ?> sections) &middot; <a href="/dashboard/profile/customise">Open Customisation Studio</a>
                <?php else: ?>
                    <span class="muted">5 built-in themes included &middot; <a href="/dashboard/profile/customise">Customise</a> (Pro/Business unlocks 8 premium themes, custom colours &amp; extra sections)</span>
                <?php endif; ?>
            </dd>

            <dt>Roadmap entitlements</dt>
            <dd class="muted">
                <?php if ($planSlug === 'personal'): ?>
                    Custom domains, custom SEO overrides, brand removal, and team tools require Pro or Business when released.
                <?php else: ?>
                    Your account holds server-side entitlements for upcoming <?= e($planName) ?> capabilities as they release.
                <?php endif; ?>
            </dd>
        </dl>
    </section>

    <!-- ------------------------------------------------------- Upgrade Options -->
    <section class="dash-card" id="upgrade-plans">
        <h2>Upgrade or change plan</h2>
        <?php if (!$checkoutReady): ?>
            <div class="alert alert-warn">
                Online checkout is currently paused because payment gateway API credentials are not configured in <code>.env</code>.
                Plans, limits, verification logic, and cancellation controls are active, and checkout activates automatically when Paystack, Flutterwave, or Stripe keys are supplied.
            </div>
        <?php endif; ?>

        <div class="sub-upgrade-grid">
            <?php foreach (['pro', 'business'] as $targetSlug): ?>
                <?php
                $targetPlan = $catalogPlans[$targetSlug] ?? null;
                if ($targetPlan === null) {
                    continue;
                }
                $isSamePlan = ($planSlug === $targetSlug && $subStatus === 'active' && !$cancelAtEnd);
                $monthlyStr = (string) ($targetPlan['monthly_formatted'] ?? '$0');
                $annualStr  = (string) ($targetPlan['annual_formatted'] ?? '$0');
                $savePct    = (int) ($targetPlan['annual_savings_pct'] ?? 0);
                ?>
                <article class="sub-upgrade-card">
                    <h3><?= e((string) $targetPlan['name']) ?></h3>
                    <p class="muted"><?= e((string) $targetPlan['target_audience']) ?></p>
                    <p class="sub-upgrade-price">
                        <strong><?= e($monthlyStr) ?></strong>/mo
                        <span class="muted">&middot; or <?= e($annualStr) ?>/yr (save <?= $savePct ?>%)</span>
                    </p>
                    <p class="muted sub-upgrade-summary"><?= e((string) $targetPlan['description']) ?></p>

                    <div class="sub-checkout-actions">
                        <form method="post" action="/dashboard/subscription/checkout" class="sub-checkout-form">
                            <?= th_csrf_field() ?>
                            <input type="hidden" name="plan" value="<?= e($targetSlug) ?>">
                            <input type="hidden" name="interval" value="monthly">
                            <button class="btn <?= $targetSlug === 'pro' ? 'btn-primary' : '' ?> btn-sm"
                                    type="submit"
                                    <?= !$checkoutReady ? 'disabled aria-disabled="true"' : '' ?>>
                                <?= $isSamePlan ? 'Renew Monthly (' . e($monthlyStr) . ')' : 'Choose Monthly (' . e($monthlyStr) . ')' ?>
                            </button>
                        </form>

                        <form method="post" action="/dashboard/subscription/checkout" class="sub-checkout-form">
                            <?= th_csrf_field() ?>
                            <input type="hidden" name="plan" value="<?= e($targetSlug) ?>">
                            <input type="hidden" name="interval" value="annual">
                            <button class="btn btn-secondary btn-sm"
                                    type="submit"
                                    <?= !$checkoutReady ? 'disabled aria-disabled="true"' : '' ?>>
                                Choose Annual (<?= e($annualStr) ?>)
                            </button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ------------------------------------------------------- Payment History -->
    <section class="dash-card">
        <h2>Payment history</h2>
        <?php if ($payments === []): ?>
            <p class="muted">No payment transactions have been recorded for your account yet.</p>
        <?php else: ?>
            <div class="sub-table-wrap">
                <table class="sub-table">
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
                            <?php
                            $pStatus = (string) ($pm['payment_status'] ?? 'pending');
                            $pClass  = match ($pStatus) {
                                'succeeded' => 'is-ok',
                                'pending'   => 'is-warn',
                                'failed', 'cancelled' => 'is-danger',
                                default     => 'is-neutral',
                            };
                            ?>
                            <tr>
                                <td><?= e((string) $pm['payment_date']) ?></td>
                                <td><?= e((string) $pm['plan_name']) ?> (<?= e(ucfirst((string) $pm['billing_interval'])) ?>)</td>
                                <td>$<?= e(number_format((float) $pm['amount'], 2)) ?> <?= e((string) $pm['currency']) ?></td>
                                <td><?= e(ucfirst((string) $pm['payment_gateway'])) ?></td>
                                <td><span class="sub-badge <?= e($pClass) ?>"><?= e(TH_PAYMENT_STATUSES[$pStatus] ?? ucfirst($pStatus)) ?></span></td>
                                <td><code><?= e((string) $pm['gateway_reference']) ?></code></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <!-- ------------------------------------------------------- Activity Log -->
    <section class="dash-card">
        <h2>Subscription activity</h2>
        <?php if ($events === []): ?>
            <p class="muted">No subscription lifecycle events recorded yet.</p>
        <?php else: ?>
            <ul class="sub-events">
                <?php foreach ($events as $ev): ?>
                    <li>
                        <strong><?= e((string) $ev['event_type']) ?></strong>
                        <?php if (!empty($ev['summary'])): ?>
                            &mdash; <?= e((string) $ev['summary']) ?>
                        <?php endif; ?>
                        <span class="muted">(<?= e((string) $ev['created_at']) ?>)</span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</section>
