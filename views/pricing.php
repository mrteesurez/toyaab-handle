<?php
/**
 * Public SaaS Pricing Page (/pricing - Phase 13).
 *
 * Displays Personal (Free forever), Pro (Paid), and Business (Paid) in USD,
 * an interactive Monthly/Annual billing toggle, an honest feature comparison
 * matrix separating live capabilities from planned features, billing terms,
 * and an accessible FAQ accordion.
 */

$plans           = $plans ?? [];
$matrix          = $matrix ?? [];
$faqs            = $faqs ?? [];
$gatewaySummary  = $gatewaySummary ?? ['checkout_ready' => false];
$authUser        = $authUser ?? null;
$currentPlanSlug = $currentPlanSlug ?? null;
$isCheckoutLive  = !empty($gatewaySummary['checkout_ready']);

$planHighlights = [
    'personal' => [
        ['1 unique @username & shareable URL', false, 'Live today'],
        ['1 complete public digital profile', false, 'Live today'],
        ['Photo & cover upload (10 MB storage)', false, 'Live today'],
        ['Website + 8 social platforms & 50 custom links', false, 'Live today'],
        ['5 built-in themes & privacy/indexing switches', false, 'Live today'],
    ],
    'pro' => [
        ['Everything in Personal (Free)', false, 'Live today'],
        ['Privacy-first visitor analytics & link clicks', false, 'Live today'],
        ['8 premium themes, custom colours & up to 5 profile sections', false, 'Live today'],
        ['Up to 200 custom link cards & 100 MB storage', false, 'Live today'],
        ['Custom SEO, custom domain & branding removal', true, 'Planned'],
    ],
    'business' => [
        ['Everything in Pro (incl. visitor analytics)', false, 'Live today'],
        ['Up to 15 structured profile sections & Business Modern theme', false, 'Live today'],
        ['Up to 500 custom link cards & 500 MB storage', false, 'Live today'],
        ['Up to 10 public profiles & team permissions', true, 'Planned'],
        ['Centralised workspace, business branding & lead capture', true, 'Planned'],
    ],
];
?>

<!-- ============================================================ Hero + Toggle -->
<section class="pricing-hero">
    <div class="pricing-container">
        <p class="pricing-eyebrow">Plans &amp; Pricing</p>
        <h1>The Right Plan for Your Digital Identity.</h1>
        <p class="pricing-hero-lead">
            Start free forever on Personal with everything you need for a complete public <code>@username</code>, or choose Pro or Business in USD as your professional or multi-profile needs grow.
        </p>

        <div class="billing-switch-wrap">
            <div class="billing-switch" role="group" aria-label="Billing interval">
                <button type="button"
                        class="billing-btn is-active"
                        data-pricing-interval="monthly"
                        aria-pressed="true">Monthly</button>
                <button type="button"
                        class="billing-btn"
                        data-pricing-interval="annual"
                        aria-pressed="false">Annual (Save ~16%)</button>
            </div>
            <p class="billing-savings-note" id="billing-savings-note" aria-live="polite">
                Switch to annual billing to save ~16% (2 months free on Pro and Business).
            </p>
        </div>
    </div>
</section>

<!-- ============================================================== Plan Cards -->
<section class="plans-section" aria-label="Subscription plans">
    <div class="pricing-container">
        <div class="plans-grid">
            <?php foreach (['personal', 'pro', 'business'] as $slug): ?>
                <?php
                $plan = $plans[$slug] ?? null;
                if ($plan === null) {
                    continue;
                }
                $isRec       = !empty($plan['is_recommended']);
                $isFree      = $slug === 'personal';
                $isCurrent   = $authUser !== null && $currentPlanSlug === $slug;
                $monthlyAmt  = (string) ($plan['monthly_formatted'] ?? '$0');
                $annualAmt   = (string) ($plan['annual_formatted'] ?? '$0');
                $annualEquiv = (string) ($plan['annual_equiv_month'] ?? '$0');
                $savingsUsd  = number_format((float) ($plan['annual_savings'] ?? 0), 2, '.', '');
                $savingsPct  = (int) ($plan['annual_savings_pct'] ?? 0);
                $items       = $planHighlights[$slug] ?? [];
                ?>
                <article class="plan-card<?= $isRec ? ' is-recommended' : '' ?>">
                    <div class="plan-card-head">
                        <h2><?= e((string) $plan['name']) ?></h2>
                        <?php if ($isRec): ?>
                            <span class="plan-tag">Recommended</span>
                        <?php endif; ?>
                    </div>

                    <p class="plan-audience">For <?= e((string) $plan['target_audience']) ?></p>
                    <p class="plan-desc"><?= e((string) $plan['description']) ?></p>

                    <div class="plan-price-block">
                        <?php if ($isFree): ?>
                            <div class="plan-price-row">
                                <span class="plan-price-amount">$0</span>
                                <span class="plan-price-cycle">USD / forever</span>
                            </div>
                            <p class="plan-price-sub">Free forever. No credit card required.</p>
                        <?php else: ?>
                            <div data-billing-view="monthly">
                                <div class="plan-price-row">
                                    <span class="plan-price-amount"><?= e($monthlyAmt) ?></span>
                                    <span class="plan-price-cycle">USD / month</span>
                                </div>
                                <p class="plan-price-sub">Or <?= e($annualAmt) ?>/year (save $<?= e($savingsUsd) ?> / <?= $savingsPct ?>%).</p>
                            </div>

                            <div class="is-hidden" data-billing-view="annual">
                                <div class="plan-price-row">
                                    <span class="plan-price-amount"><?= e($annualAmt) ?></span>
                                    <span class="plan-price-cycle">USD / year</span>
                                </div>
                                <p class="plan-price-sub"><?= e($annualEquiv) ?>/mo equivalent &middot; Save $<?= e($savingsUsd) ?> (<?= $savingsPct ?>% off).</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="plan-cta">
                        <?php if ($isCurrent): ?>
                            <a class="plan-cta-current" href="/dashboard/subscription">Current Plan &middot; Manage</a>
                        <?php elseif ($authUser !== null): ?>
                            <?php if ($isFree): ?>
                                <a class="btn btn-secondary" href="/dashboard/subscription">View Plan Details</a>
                            <?php else: ?>
                                <a class="btn <?= $isRec ? 'btn-primary' : 'btn-secondary' ?>" href="/dashboard/subscription#upgrade-plans">
                                    <?= $isCheckoutLive ? 'Upgrade to ' . e((string) $plan['name']) : 'Manage ' . e((string) $plan['name']) . ' Plan' ?>
                                </a>
                            <?php endif; ?>
                        <?php else: ?>
                            <?php if ($isFree): ?>
                                <a class="btn btn-secondary" href="/register">Create Your Free Handle</a>
                            <?php else: ?>
                                <a class="btn <?= $isRec ? 'btn-primary' : 'btn-secondary' ?>" href="/register?plan=<?= rawurlencode($slug) ?>">
                                    Start with <?= e((string) $plan['name']) ?>
                                </a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>

                    <p class="plan-features-label">Key inclusions</p>
                    <ul class="plan-features">
                        <?php foreach ($items as [$label, $isPlanned, $note]): ?>
                            <li>
                                <span class="plan-feature-icon<?= $isPlanned ? ' is-planned' : '' ?>" aria-hidden="true"><?= $isPlanned ? '&#9719;' : '&#10003;' ?></span>
                                <span>
                                    <?= e($label) ?>
                                    <?php if ($isPlanned): ?>
                                        <span class="plan-feature-note">(Planned)</span>
                                    <?php endif; ?>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ======================================================= Comparison Matrix -->
<section class="pricing-band pricing-band-alt" id="compare-plans">
    <div class="pricing-container">
        <div class="pricing-section-head">
            <p class="pricing-eyebrow">Transparent Comparison</p>
            <h2>Compare every feature and limit honestly</h2>
            <p>
                We clearly mark capabilities that are live and enforced today alongside upcoming Pro and Business features scheduled in our roadmap.
            </p>
        </div>

        <div class="matrix-legend" aria-label="Feature status legend">
            <span class="matrix-legend-item"><span class="matrix-status-live" aria-hidden="true">&#10003;</span> Available today</span>
            <span class="matrix-legend-item"><span class="matrix-status-planned" aria-hidden="true">&#9719;</span> Planned roadmap capability</span>
            <span class="matrix-legend-item"><span class="matrix-status-off" aria-hidden="true">&mdash;</span> Not included in tier</span>
        </div>

        <div class="pricing-table-wrap">
            <table class="pricing-matrix">
                <thead>
                    <tr>
                        <th scope="col">Capability</th>
                        <th scope="col">Personal ($0)</th>
                        <th scope="col">Pro ($2.99/mo)</th>
                        <th scope="col">Business ($7.99/mo)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($matrix as $row): ?>
                        <?php
                        $isRowPlanned = ($row['implementation_status'] ?? 'implemented') === 'planned';
                        ?>
                        <tr>
                            <th scope="row">
                                <?= e((string) $row['name']) ?>
                                <span class="matrix-feature-desc"><?= e((string) $row['description']) ?></span>
                            </th>
                            <?php foreach (['personal', 'pro', 'business'] as $colSlug): ?>
                                <?php
                                $cell      = $row['plans'][$colSlug] ?? ['is_enabled' => 0, 'limit_label' => 'Not included'];
                                $enabled   = !empty($cell['is_enabled']);
                                $cellLabel = (string) ($cell['limit_label'] ?? ($enabled ? 'Included' : 'Not included'));
                                $cellPlanned = $enabled && ($isRowPlanned || str_starts_with($cellLabel, 'Planned'));
                                ?>
                                <td>
                                    <?php if (!$enabled): ?>
                                        <span class="matrix-status-off">&mdash; <?= e($cellLabel) ?></span>
                                    <?php elseif ($cellPlanned): ?>
                                        <span class="matrix-status-planned">&#9719; <?= e($cellLabel) ?></span>
                                    <?php else: ?>
                                        <span class="matrix-status-live">&#10003; <?= e($cellLabel) ?></span>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<!-- ======================================================= How Billing Works -->
<section class="pricing-band">
    <div class="pricing-container">
        <div class="pricing-section-head">
            <p class="pricing-eyebrow">Fair Billing Guarantees</p>
            <h2>Simple upgrades, annual savings, and clean cancellations</h2>
            <p>
                Your digital identity belongs to you—upgrading, renewing, or returning to Free never risks losing your handle.
            </p>
        </div>

        <div class="policy-grid">
            <article class="policy-card">
                <h3>Upgrades keep your handle &amp; data</h3>
                <p>Moving from Personal to Pro or Business upgrades your account entitlements in place while keeping your existing <code>@username</code>, public URL, profile fields, and links intact.</p>
            </article>
            <article class="policy-card">
                <h3>Clear USD monthly &amp; annual terms</h3>
                <p>Personal is $0 forever. Paid plans charge $2.99/mo ($29.99/yr) for Pro and $7.99/mo ($79.99/yr) for Business—annual billing saves roughly 16% automatically.</p>
            </article>
            <article class="policy-card">
                <h3>Cancel anytime without data loss</h3>
                <p>If you cancel a paid plan, your paid tier remains active until the end of your paid period, then moves smoothly back to Personal (Free) while preserving your profile and existing links.</p>
            </article>
            <article class="policy-card">
                <h3>Verified gateway architecture</h3>
                <p>Billing supports Paystack, Flutterwave, and Stripe with server-side price validation and signed webhooks. Live card processing activates only when real credentials are enabled in <code>.env</code>.</p>
            </article>
        </div>
    </div>
</section>

<!-- ============================================================= Pricing FAQ -->
<section class="pricing-band pricing-band-blue" id="pricing-faq">
    <div class="pricing-container">
        <div class="pricing-section-head pricing-faq-head">
            <p class="pricing-eyebrow">Pricing FAQ</p>
            <h2>Common questions about plans and billing</h2>
        </div>

        <div class="faq-list" data-pricing-faq="1">
            <?php foreach ($faqs as $idx => $faq): ?>
                <?php
                $panelId   = 'pricing-faq-panel-' . ($idx + 1);
                $triggerId = 'pricing-faq-trigger-' . ($idx + 1);
                ?>
                <article class="faq-item">
                    <h3 class="faq-question">
                        <button class="faq-trigger"
                                type="button"
                                id="<?= e($triggerId) ?>"
                                aria-expanded="true"
                                aria-controls="<?= e($panelId) ?>">
                            <span><?= e($faq['q']) ?></span>
                            <span class="faq-chevron" aria-hidden="true"></span>
                        </button>
                    </h3>
                    <div class="faq-panel" id="<?= e($panelId) ?>" role="region" aria-labelledby="<?= e($triggerId) ?>">
                        <div class="faq-answer">
                            <p><?= e($faq['a']) ?></p>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- =============================================================== Final CTA -->
<section class="pricing-cta-band">
    <div class="pricing-container pricing-cta-inner">
        <h2>Start Free With Your Own <code>@username</code></h2>
        <p>Claim your Toyaab Handle on the permanent Personal plan in minutes—and upgrade only when your digital presence demands more.</p>
        <div class="pricing-cta-actions">
            <?php if ($authUser !== null): ?>
                <a class="btn btn-cta-light" href="/dashboard/subscription">Open Billing Dashboard</a>
                <a class="pricing-cta-link" href="/dashboard">Back to Dashboard &rarr;</a>
            <?php else: ?>
                <a class="btn btn-cta-light" href="/register">Claim Your Free Handle</a>
                <a class="pricing-cta-link" href="/login">Already have an account? Sign in &rarr;</a>
            <?php endif; ?>
        </div>
    </div>
</section>
