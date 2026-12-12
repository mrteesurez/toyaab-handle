<?php
/**
 * Central Subscription, Entitlement, Lifecycle & Billing Engine (Phase 13).
 *
 * Exposes authoritative server-side plan and entitlement helpers across the
 * entire application:
 *   th_user_subscription($userId)
 *   th_user_plan($userId)
 *   th_user_has_feature($userId, $featureKey)
 *   th_user_feature_limit($userId, $featureKey, $default)
 *   th_user_can_create_profile($userId)
 *   th_user_storage_limit_mb($userId)
 *   th_user_storage_usage_bytes($userId)
 *   th_user_within_storage_limit($userId, $additionalBytes)
 *   th_user_upgrade_required($userId, $featureKey)
 *   th_user_upgrade_prompt($userId, $featureKey)
 */

declare(strict_types=1);

require_once TH_ROOT . '/models/Subscription.php';
require_once TH_ROOT . '/models/Admin.php';
require_once TH_ROOT . '/models/Profile.php';
require_once TH_ROOT . '/includes/upload.php';
require_once TH_ROOT . '/services/PaymentGatewayService.php';

// ------------------------------------------------ authoritative fallback ----

/**
 * In-PHP plan catalog matching database/migrations/009_monetization_subscriptions.sql.
 * Guarantees /pricing and server entitlement helpers never fail before migration 009 is run.
 */
function subscription_fallback_plans(): array
{
    return [
        'personal' => [
            'id'              => 1,
            'name'            => 'Personal',
            'slug'            => 'personal',
            'description'     => 'A genuinely useful free digital identity page with your unique @username, links, photo, privacy switches, and shareable link forever.',
            'target_audience' => 'Everyone',
            'monthly_price'   => '0.00',
            'annual_price'    => '0.00',
            'currency'        => 'USD',
            'is_active'       => 1,
            'is_recommended'  => 0,
            'display_order'   => 1,
        ],
        'pro' => [
            'id'              => 2,
            'name'            => 'Pro',
            'slug'            => 'pro',
            'description'     => 'Expanded storage, custom SEO, advanced theme controls, visitor analytics, and custom domains as they roll out.',
            'target_audience' => 'Professionals, freelancers, entrepreneurs, and content creators',
            'monthly_price'   => '2.99',
            'annual_price'    => '29.99',
            'currency'        => 'USD',
            'is_active'       => 1,
            'is_recommended'  => 1,
            'display_order'   => 2,
        ],
        'business' => [
            'id'              => 3,
            'name'            => 'Business',
            'slug'            => 'business',
            'description'     => 'Multi-profile management, team permissions, lead capture, business layouts, and advanced insights for organisations.',
            'target_audience' => 'Small businesses, organisations, entrepreneurs, and multi-identity managers',
            'monthly_price'   => '7.99',
            'annual_price'    => '79.99',
            'currency'        => 'USD',
            'is_active'       => 1,
            'is_recommended'  => 0,
            'display_order'   => 3,
        ],
    ];
}

/** Authoritative fallback matrix mirroring 009_monetization_subscriptions.sql. */
function subscription_fallback_matrix(): array
{
    return [
        [
            'feature_key' => 'unique_handle', 'name' => 'Unique Toyaab Handle (@username)',
            'description' => 'Permanent case-preserving handle at handle.toyaab.com/@username.',
            'feature_type' => 'boolean', 'implementation_status' => 'implemented',
            'plans' => [
                'personal' => ['is_enabled' => 1, 'limit_value' => null, 'limit_label' => 'Included'],
                'pro'      => ['is_enabled' => 1, 'limit_value' => null, 'limit_label' => 'Included'],
                'business' => ['is_enabled' => 1, 'limit_value' => null, 'limit_label' => 'Included'],
            ],
        ],
        [
            'feature_key' => 'max_profiles', 'name' => 'Public Profiles Allowed',
            'description' => 'Maximum number of profiles managed under one account.',
            'feature_type' => 'limit', 'implementation_status' => 'implemented',
            'plans' => [
                'personal' => ['is_enabled' => 1, 'limit_value' => 1, 'limit_label' => '1 profile'],
                'pro'      => ['is_enabled' => 1, 'limit_value' => 1, 'limit_label' => '1 profile'],
                'business' => ['is_enabled' => 1, 'limit_value' => 10, 'limit_label' => 'Planned (up to 10)'],
            ],
        ],
        [
            'feature_key' => 'basic_profile_info', 'name' => 'Complete Identity Details & Bio',
            'description' => 'Display name, headline, pronouns, professional title, location, and bio.',
            'feature_type' => 'boolean', 'implementation_status' => 'implemented',
            'plans' => [
                'personal' => ['is_enabled' => 1, 'limit_value' => null, 'limit_label' => 'Included'],
                'pro'      => ['is_enabled' => 1, 'limit_value' => null, 'limit_label' => 'Included'],
                'business' => ['is_enabled' => 1, 'limit_value' => null, 'limit_label' => 'Included'],
            ],
        ],
        [
            'feature_key' => 'profile_media', 'name' => 'Profile Photo & Cover Banner',
            'description' => 'Safe EXIF-stripped JPG, PNG, GIF, or WebP avatar and cover uploads.',
            'feature_type' => 'boolean', 'implementation_status' => 'implemented',
            'plans' => [
                'personal' => ['is_enabled' => 1, 'limit_value' => null, 'limit_label' => 'Included'],
                'pro'      => ['is_enabled' => 1, 'limit_value' => null, 'limit_label' => 'Included'],
                'business' => ['is_enabled' => 1, 'limit_value' => null, 'limit_label' => 'Included'],
            ],
        ],
        [
            'feature_key' => 'storage_mb', 'name' => 'Media Storage Allowance',
            'description' => 'Upload storage capacity across avatar and cover media.',
            'feature_type' => 'limit', 'implementation_status' => 'implemented',
            'plans' => [
                'personal' => ['is_enabled' => 1, 'limit_value' => 10, 'limit_label' => '10 MB'],
                'pro'      => ['is_enabled' => 1, 'limit_value' => 100, 'limit_label' => '100 MB'],
                'business' => ['is_enabled' => 1, 'limit_value' => 500, 'limit_label' => '500 MB'],
            ],
        ],
        [
            'feature_key' => 'max_custom_links', 'name' => 'Custom Link Cards',
            'description' => 'Custom titled link cards with icons, ordering, and visibility toggles.',
            'feature_type' => 'limit', 'implementation_status' => 'implemented',
            'plans' => [
                'personal' => ['is_enabled' => 1, 'limit_value' => 50, 'limit_label' => 'Up to 50 links'],
                'pro'      => ['is_enabled' => 1, 'limit_value' => 200, 'limit_label' => 'Up to 200 links'],
                'business' => ['is_enabled' => 1, 'limit_value' => 500, 'limit_label' => 'Up to 500 links'],
            ],
        ],
        [
            'feature_key' => 'social_links', 'name' => 'Website & 8 Social Platforms',
            'description' => 'Connect your primary website plus Facebook, X, Instagram, LinkedIn, GitHub, YouTube, TikTok, and WhatsApp.',
            'feature_type' => 'boolean', 'implementation_status' => 'implemented',
            'plans' => [
                'personal' => ['is_enabled' => 1, 'limit_value' => null, 'limit_label' => 'Included'],
                'pro'      => ['is_enabled' => 1, 'limit_value' => null, 'limit_label' => 'Included'],
                'business' => ['is_enabled' => 1, 'limit_value' => null, 'limit_label' => 'Included'],
            ],
        ],
        [
            'feature_key' => 'basic_customisation', 'name' => 'Built-in Themes & Presets',
            'description' => 'Five core themes, backgrounds, button styles, alignments, and avatar frames.',
            'feature_type' => 'boolean', 'implementation_status' => 'implemented',
            'plans' => [
                'personal' => ['is_enabled' => 1, 'limit_value' => null, 'limit_label' => 'Included'],
                'pro'      => ['is_enabled' => 1, 'limit_value' => null, 'limit_label' => 'Included'],
                'business' => ['is_enabled' => 1, 'limit_value' => null, 'limit_label' => 'Included'],
            ],
        ],
        [
            'feature_key' => 'basic_privacy', 'name' => 'Privacy & Search Indexing Controls',
            'description' => 'Public vs. Unlisted visibility, opt-in email/phone display, and crawler indexing toggle.',
            'feature_type' => 'boolean', 'implementation_status' => 'implemented',
            'plans' => [
                'personal' => ['is_enabled' => 1, 'limit_value' => null, 'limit_label' => 'Included'],
                'pro'      => ['is_enabled' => 1, 'limit_value' => null, 'limit_label' => 'Included'],
                'business' => ['is_enabled' => 1, 'limit_value' => null, 'limit_label' => 'Included'],
            ],
        ],
        [
            'feature_key' => 'advanced_customisation', 'name' => 'Advanced Customisation & Premium Themes',
            'description' => 'Eight premium profile themes, validated custom hex colours, typography presets, spacing, width controls, and live previews.',
            'feature_type' => 'boolean', 'implementation_status' => 'implemented',
            'plans' => [
                'personal' => ['is_enabled' => 0, 'limit_value' => null, 'limit_label' => 'Not included'],
                'pro'      => ['is_enabled' => 1, 'limit_value' => null, 'limit_label' => 'Included'],
                'business' => ['is_enabled' => 1, 'limit_value' => null, 'limit_label' => 'Included'],
            ],
        ],
        [
            'feature_key' => 'max_profile_sections', 'name' => 'Additional Profile Sections',
            'description' => 'Add, reorder, show/hide, and customise structured sections such as Services, Skills, Portfolio, Experience, Education, and Featured Links.',
            'feature_type' => 'limit', 'implementation_status' => 'implemented',
            'plans' => [
                'personal' => ['is_enabled' => 1, 'limit_value' => 1, 'limit_label' => 'Standard layout'],
                'pro'      => ['is_enabled' => 1, 'limit_value' => 5, 'limit_label' => 'Up to 5 sections'],
                'business' => ['is_enabled' => 1, 'limit_value' => 15, 'limit_label' => 'Up to 15 sections'],
            ],
        ],
        [
            'feature_key' => 'advanced_analytics', 'name' => 'Advanced Profile Analytics & Visitor Insights',
            'description' => 'Privacy-first profile views, link clicks, traffic source categories, and device insights.',
            'feature_type' => 'boolean', 'implementation_status' => 'implemented',
            'plans' => [
                'personal' => ['is_enabled' => 0, 'limit_value' => null, 'limit_label' => 'Not included'],
                'pro'      => ['is_enabled' => 1, 'limit_value' => null, 'limit_label' => 'Included'],
                'business' => ['is_enabled' => 1, 'limit_value' => null, 'limit_label' => 'Included'],
            ],
        ],
        [
            'feature_key' => 'custom_seo', 'name' => 'Custom SEO Settings',
            'description' => 'Per-profile custom page titles, social share descriptions, and meta overrides.',
            'feature_type' => 'boolean', 'implementation_status' => 'planned',
            'plans' => [
                'personal' => ['is_enabled' => 0, 'limit_value' => null, 'limit_label' => 'Not included'],
                'pro'      => ['is_enabled' => 1, 'limit_value' => null, 'limit_label' => 'Planned'],
                'business' => ['is_enabled' => 1, 'limit_value' => null, 'limit_label' => 'Planned'],
            ],
        ],
        [
            'feature_key' => 'custom_domain', 'name' => 'Custom Domain Connection',
            'description' => 'Connect your own custom domain directly to your Toyaab Handle profile.',
            'feature_type' => 'boolean', 'implementation_status' => 'planned',
            'plans' => [
                'personal' => ['is_enabled' => 0, 'limit_value' => null, 'limit_label' => 'Not included'],
                'pro'      => ['is_enabled' => 1, 'limit_value' => null, 'limit_label' => 'Planned'],
                'business' => ['is_enabled' => 1, 'limit_value' => null, 'limit_label' => 'Planned'],
            ],
        ],
        [
            'feature_key' => 'brand_removal', 'name' => 'Remove Toyaab Branding',
            'description' => 'Hide the Toyaab Handle footer attribution on your public page.',
            'feature_type' => 'boolean', 'implementation_status' => 'planned',
            'plans' => [
                'personal' => ['is_enabled' => 0, 'limit_value' => null, 'limit_label' => 'Not included'],
                'pro'      => ['is_enabled' => 1, 'limit_value' => null, 'limit_label' => 'Planned'],
                'business' => ['is_enabled' => 1, 'limit_value' => null, 'limit_label' => 'Planned'],
            ],
        ],
        [
            'feature_key' => 'team_profiles', 'name' => 'Team & Staff Profiles',
            'description' => 'Publish structured directory and staff identity profiles under one organisation.',
            'feature_type' => 'boolean', 'implementation_status' => 'planned',
            'plans' => [
                'personal' => ['is_enabled' => 0, 'limit_value' => null, 'limit_label' => 'Not included'],
                'pro'      => ['is_enabled' => 0, 'limit_value' => null, 'limit_label' => 'Not included'],
                'business' => ['is_enabled' => 1, 'limit_value' => null, 'limit_label' => 'Planned'],
            ],
        ],
        [
            'feature_key' => 'centralised_management', 'name' => 'Centralised Multi-Profile Management',
            'description' => 'Manage, publish, and update multiple profiles from one central workspace.',
            'feature_type' => 'boolean', 'implementation_status' => 'planned',
            'plans' => [
                'personal' => ['is_enabled' => 0, 'limit_value' => null, 'limit_label' => 'Not included'],
                'pro'      => ['is_enabled' => 0, 'limit_value' => null, 'limit_label' => 'Not included'],
                'business' => ['is_enabled' => 1, 'limit_value' => null, 'limit_label' => 'Planned'],
            ],
        ],
        [
            'feature_key' => 'lead_capture_forms', 'name' => 'Lead Capture & Contact Forms',
            'description' => 'Built-in inquiry and lead capture workflows on business profiles.',
            'feature_type' => 'boolean', 'implementation_status' => 'planned',
            'plans' => [
                'personal' => ['is_enabled' => 0, 'limit_value' => null, 'limit_label' => 'Not included'],
                'pro'      => ['is_enabled' => 0, 'limit_value' => null, 'limit_label' => 'Not included'],
                'business' => ['is_enabled' => 1, 'limit_value' => null, 'limit_label' => 'Planned'],
            ],
        ],
        [
            'feature_key' => 'business_branding', 'name' => 'Business Branding & Team Permissions',
            'description' => 'Organisation-wide visual branding and delegated management permissions.',
            'feature_type' => 'boolean', 'implementation_status' => 'planned',
            'plans' => [
                'personal' => ['is_enabled' => 0, 'limit_value' => null, 'limit_label' => 'Not included'],
                'pro'      => ['is_enabled' => 0, 'limit_value' => null, 'limit_label' => 'Not included'],
                'business' => ['is_enabled' => 1, 'limit_value' => null, 'limit_label' => 'Planned'],
            ],
        ],
    ];
}

function subscription_format_usd(float $amount): string
{
    if (abs($amount) < 0.005) {
        return '$0';
    }

    return '$' . number_format($amount, 2, '.', '');
}

/**
 * Compute full plan catalog + matrix with annual savings percentages.
 *
 * @return array{plans:array<string,array<string,mixed>>, matrix:array<int,array<string,mixed>>}
 */
function subscription_plan_catalog(): array
{
    $dbPlans = th_db_configured() ? subscription_plans_all(true) : [];
    $plans   = [];

    if ($dbPlans !== []) {
        foreach ($dbPlans as $p) {
            $plans[(string) $p['slug']] = $p;
        }
    } else {
        $plans = subscription_fallback_plans();
    }

    foreach ($plans as $slug => &$plan) {
        $monthly      = (float) ($plan['monthly_price'] ?? 0);
        $annual       = (float) ($plan['annual_price'] ?? 0);
        $fullYearCost = $monthly * 12;
        $savingsAmt   = $fullYearCost > $annual ? round($fullYearCost - $annual, 2) : 0.0;
        $savingsPct   = $fullYearCost > 0 && $savingsAmt > 0 ? (int) round(($savingsAmt / $fullYearCost) * 100) : 0;

        $plan['monthly_price_num']  = $monthly;
        $plan['annual_price_num']   = $annual;
        $plan['monthly_formatted']  = subscription_format_usd($monthly);
        $plan['annual_formatted']   = subscription_format_usd($annual);
        $plan['annual_equiv_month'] = subscription_format_usd($annual > 0 ? round($annual / 12, 2) : 0.0);
        $plan['annual_savings']     = $savingsAmt;
        $plan['annual_savings_pct'] = $savingsPct;
    }
    unset($plan);

    $matrixRows = th_db_configured() ? subscription_features_matrix_rows() : [];
    $matrix     = [];

    if ($matrixRows !== []) {
        foreach ($matrixRows as $row) {
            $key = (string) $row['feature_key'];
            if (!isset($matrix[$key])) {
                $matrix[$key] = [
                    'feature_key'           => $key,
                    'name'                  => (string) $row['name'],
                    'description'           => (string) $row['description'],
                    'feature_type'          => (string) $row['feature_type'],
                    'implementation_status' => (string) $row['implementation_status'],
                    'plans'                 => [],
                ];
            }
            $matrix[$key]['plans'][(string) $row['plan_slug']] = [
                'is_enabled'  => !empty($row['is_enabled']) ? 1 : 0,
                'limit_value' => $row['limit_value'] !== null ? (int) $row['limit_value'] : null,
                'limit_label' => (string) ($row['limit_label'] ?? ''),
            ];
        }
        $matrix = array_values($matrix);
    } else {
        $matrix = subscription_fallback_matrix();
    }

    return [
        'plans'  => $plans,
        'matrix' => $matrix,
    ];
}

// -------------------------------------------- expiry & lifecycle engine -----

/**
 * Evaluate a paid subscription's end date cleanly:
 * if current_period_end has elapsed for a cancelled/unrenewed paid plan,
 * transition back to Personal (Free) preserving all profiles, handles, and data.
 */
function subscription_evaluate_expiry(array $sub, ?int $now = null): array
{
    $planSlug = strtolower((string) ($sub['plan_slug'] ?? 'personal'));
    $status   = (string) ($sub['status'] ?? 'active');
    $periodEnd = (string) ($sub['current_period_end'] ?? '');

    if ($planSlug === 'personal' || $periodEnd === '' || $status === 'suspended') {
        return $sub;
    }

    $endTs     = strtotime($periodEnd);
    $currentTs = $now ?? time();
    if ($endTs === false || $endTs > $currentTs) {
        return $sub;
    }

    $personal = subscription_plan_find_by_slug('personal');
    if ($personal === null) {
        return $sub;
    }

    $subId  = (int) $sub['id'];
    $userId = (int) $sub['user_id'];
    $prevSlug = (string) $sub['plan_slug'];

    $pdo = th_db();
    $startedTx = !$pdo->inTransaction();
    if ($startedTx) {
        $pdo->beginTransaction();
    }

    try {
        subscription_update_row($subId, [
            'plan_id'                  => (int) $personal['id'],
            'billing_interval'         => 'lifetime',
            'status'                   => 'active',
            'cancel_at_period_end'     => 0,
            'pending_plan_id'          => null,
            'pending_billing_interval' => null,
            'current_period_start'     => gmdate('Y-m-d H:i:s', $currentTs),
            'current_period_end'       => null,
            'expired_at'               => gmdate('Y-m-d H:i:s', $endTs),
            'gateway_subscription_ref' => null,
        ]);

        subscription_event_record(
            $subId,
            $userId,
            'subscription_expired',
            sprintf('Paid %s term ended; transitioned safely to Personal (Free) with all profile data preserved.', ucfirst($prevSlug)),
            null,
            $sub['gateway'] ?? null,
            null,
            ['previous_plan' => $prevSlug, 'expired_at' => $periodEnd]
        );

        if ($startedTx) {
            $pdo->commit();
        }
    } catch (Throwable $e) {
        if ($startedTx && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return subscription_find_by_user($userId) ?? $sub;
}

function subscription_ensure_personal(int $userId): ?array
{
    if ($userId <= 0 || !th_db_configured()) {
        return null;
    }

    $sub = subscription_find_by_user($userId);
    if ($sub !== null) {
        return subscription_evaluate_expiry($sub);
    }

    $subId = subscription_assign_personal_row($userId);
    if ($subId !== null) {
        subscription_event_record(
            $subId,
            $userId,
            'subscription_created',
            'Assigned Personal (Free) plan automatically.'
        );
    }

    return subscription_find_by_user($userId);
}

// ----------------------------------------- central entitlement API helpers --

/** Return a safe default Personal subscription structure when DB is unavailable. */
function subscription_default_personal_array(int $userId): array
{
    $personal = subscription_fallback_plans()['personal'];

    return [
        'id'                       => 0,
        'user_id'                  => $userId,
        'plan_id'                  => (int) $personal['id'],
        'plan_slug'                => 'personal',
        'plan_name'                => 'Personal',
        'plan_description'         => $personal['description'],
        'plan_target_audience'     => $personal['target_audience'],
        'plan_monthly_price'       => '0.00',
        'plan_annual_price'        => '0.00',
        'plan_currency'            => 'USD',
        'billing_interval'         => 'lifetime',
        'status'                   => 'active',
        'cancel_at_period_end'     => 0,
        'pending_plan_id'          => null,
        'pending_plan_slug'        => null,
        'pending_plan_name'        => null,
        'pending_billing_interval' => null,
        'started_at'               => null,
        'current_period_start'     => null,
        'current_period_end'       => null,
        'cancelled_at'             => null,
        'expired_at'               => null,
        'suspended_at'             => null,
        'suspended_reason'         => null,
        'gateway'                  => null,
    ];
}

function th_user_subscription(int $userId): array
{
    if ($userId <= 0) {
        return subscription_default_personal_array(0);
    }

    if (!th_db_configured()) {
        return subscription_default_personal_array($userId);
    }

    $sub = subscription_ensure_personal($userId);

    return $sub ?? subscription_default_personal_array($userId);
}

/** Resolve the effective plan record for entitlements (suspended/expired paid subs fall back to Personal). */
function th_user_plan(int $userId): array
{
    $sub      = th_user_subscription($userId);
    $status   = (string) ($sub['status'] ?? 'active');
    $planSlug = strtolower((string) ($sub['plan_slug'] ?? 'personal'));

    // If a paid subscription is suspended or expired, entitlements drop safely to Personal.
    $effectiveSlug = $planSlug;
    if ($planSlug !== 'personal' && in_array($status, ['suspended', 'expired'], true)) {
        $effectiveSlug = 'personal';
    }

    if (th_db_configured()) {
        $plan = subscription_plan_find_by_slug($effectiveSlug);
        if ($plan !== null) {
            return $plan;
        }
    }

    $fallback = subscription_fallback_plans();

    return $fallback[$effectiveSlug] ?? $fallback['personal'];
}

function subscription_effective_entitlements(int $userId): array
{
    $plan   = th_user_plan($userId);
    $planId = (int) ($plan['id'] ?? 0);
    $slug   = (string) ($plan['slug'] ?? 'personal');

    if ($planId > 0 && th_db_configured()) {
        $map = subscription_plan_entitlements_map($planId);
        if ($map !== []) {
            return $map;
        }
    }

    $map = [];
    foreach (subscription_fallback_matrix() as $row) {
        $key = (string) $row['feature_key'];
        $p   = $row['plans'][$slug] ?? $row['plans']['personal'];
        $map[$key] = [
            'feature_key'           => $key,
            'name'                  => $row['name'],
            'description'           => $row['description'],
            'feature_type'          => $row['feature_type'],
            'implementation_status' => $row['implementation_status'],
            'is_enabled'            => $p['is_enabled'],
            'limit_value'           => $p['limit_value'],
            'limit_label'           => $p['limit_label'],
        ];
    }

    return $map;
}

function th_user_has_feature(int $userId, string $featureKey): bool
{
    $map = subscription_effective_entitlements($userId);
    if (!isset($map[$featureKey])) {
        return false;
    }

    return !empty($map[$featureKey]['is_enabled']);
}

function th_user_feature_limit(int $userId, string $featureKey, int $default = 0): int
{
    $map = subscription_effective_entitlements($userId);
    if (!isset($map[$featureKey])) {
        return $default;
    }

    $row = $map[$featureKey];
    if (empty($row['is_enabled'])) {
        return 0;
    }

    return $row['limit_value'] !== null ? (int) $row['limit_value'] : $default;
}

function th_user_can_create_profile(int $userId): bool
{
    if ($userId <= 0 || !th_db_configured()) {
        return false;
    }

    $maxProfiles = th_user_feature_limit($userId, 'max_profiles', 1);
    $row         = th_fetch('SELECT COUNT(*) AS c FROM profiles WHERE user_id = ?', [$userId]);
    $current     = (int) ($row['c'] ?? 0);

    return $current < $maxProfiles;
}

function th_user_storage_limit_mb(int $userId): int
{
    return max(10, th_user_feature_limit($userId, 'storage_mb', 10));
}

function th_user_storage_usage_bytes(int $userId): int
{
    if ($userId <= 0 || !th_db_configured()) {
        return 0;
    }

    $profile = profile_find_by_user($userId);
    if ($profile === null) {
        return 0;
    }

    $bytes = 0;
    foreach (['avatar_path', 'avatar_thumb_path', 'cover_path', 'cover_thumb_path'] as $col) {
        $rel = trim((string) ($profile[$col] ?? ''));
        if ($rel === '') {
            continue;
        }
        $full = th_upload_path($rel);
        if ($full !== null && is_file($full)) {
            $sz = @filesize($full);
            if (is_int($sz) && $sz > 0) {
                $bytes += $sz;
            }
        }
    }

    return $bytes;
}

function th_user_within_storage_limit(int $userId, int $additionalBytes = 0, ?array $replacingProfile = null, ?string $replacingKind = null): bool
{
    $limitBytes = th_user_storage_limit_mb($userId) * 1024 * 1024;
    $usedBytes  = th_user_storage_usage_bytes($userId);

    // Subtract size of media files that will be replaced on successful upload.
    $reclaimed = 0;
    if ($replacingProfile !== null && ($replacingKind === 'avatar' || $replacingKind === 'cover')) {
        $cols = $replacingKind === 'cover' ? ['cover_path', 'cover_thumb_path'] : ['avatar_path', 'avatar_thumb_path'];
        foreach ($cols as $col) {
            $rel = trim((string) ($replacingProfile[$col] ?? ''));
            if ($rel !== '') {
                $full = th_upload_path($rel);
                if ($full !== null && is_file($full)) {
                    $sz = @filesize($full);
                    if (is_int($sz) && $sz > 0) {
                        $reclaimed += $sz;
                    }
                }
            }
        }
    }

    $projected = max(0, $usedBytes - $reclaimed) + max(0, $additionalBytes);

    return $projected <= $limitBytes;
}

function th_user_upgrade_required(int $userId, string $featureKey): bool
{
    return !th_user_has_feature($userId, $featureKey);
}

function th_user_upgrade_prompt(int $userId, string $featureKey): ?string
{
    if (th_user_has_feature($userId, $featureKey)) {
        return null;
    }

    return match ($featureKey) {
        'advanced_analytics'     => 'Upgrade to Pro to access advanced profile analytics and visitor insights when they roll out.',
        'custom_domain'          => 'Upgrade to Pro to connect a custom domain to your Toyaab Handle profile when released.',
        'custom_seo'             => 'Upgrade to Pro to customize per-profile SEO metadata when released.',
        'team_profiles',
        'centralised_management',
        'lead_capture_forms',
        'business_branding'      => 'Upgrade to Business for multi-profile, lead capture, and team management capabilities.',
        default                  => 'Explore Pro or Business on the Pricing page for expanded limits and upcoming features.',
    };
}

// --------------------------------------------------- billing & lifecycle ----

function subscription_valid_billing_interval(string $interval): bool
{
    return in_array(strtolower(trim($interval)), ['monthly', 'annual'], true);
}

function subscription_plan_price_usd(array $plan, string $interval): float
{
    return $interval === 'annual'
        ? round((float) ($plan['annual_price'] ?? 0), 2)
        : round((float) ($plan['monthly_price'] ?? 0), 2);
}

function subscription_add_period_sql(string $interval, int $fromTs): string
{
    $dt = new DateTimeImmutable('@' . $fromTs);
    $dt = $dt->setTimezone(new DateTimeZone('UTC'));
    $next = $interval === 'annual' ? $dt->modify('+1 year') : $dt->modify('+1 month');

    return $next->format('Y-m-d H:i:s');
}

/**
 * Start a real hosted checkout session for Pro or Business.
 * Refuses fake/simulated checkouts when no gateway is configured.
 *
 * @return array{ok:bool, checkout_url:?string, error:?string}
 */
function subscription_initiate_checkout(array $user, string $planSlug, string $interval): array
{
    $planSlug = strtolower(trim($planSlug));
    $interval = strtolower(trim($interval));

    if (!in_array($planSlug, ['pro', 'business'], true)) {
        return ['ok' => false, 'checkout_url' => null, 'error' => 'Please choose Pro or Business to upgrade.'];
    }
    if (!subscription_valid_billing_interval($interval)) {
        return ['ok' => false, 'checkout_url' => null, 'error' => 'Please select Monthly or Annual billing.'];
    }
    if (!th_db_configured()) {
        return ['ok' => false, 'checkout_url' => null, 'error' => 'Database is currently unavailable.'];
    }

    $gateway = payment_gateway_active();
    if (!payment_gateway_is_configured($gateway)) {
        return [
            'ok'           => false,
            'checkout_url' => null,
            'error'        => 'Online payment checkout is not enabled in this environment yet because payment gateway API credentials are not configured.',
        ];
    }

    $userId = (int) $user['id'];
    $sub    = subscription_ensure_personal($userId);
    $plan   = subscription_plan_find_by_slug($planSlug);
    if ($sub === null || $plan === null) {
        return ['ok' => false, 'checkout_url' => null, 'error' => 'The subscription plan catalog is not initialized yet. Apply migration 009 first.'];
    }

    if (($sub['status'] ?? '') === 'suspended') {
        return ['ok' => false, 'checkout_url' => null, 'error' => 'This subscription is currently suspended by administration. Contact support for help.'];
    }

    $priceUsd    = subscription_plan_price_usd($plan, $interval);
    $amountMinor = (int) round($priceUsd * 100);
    $currency    = strtoupper((string) ($plan['currency'] ?? 'USD'));
    if ($amountMinor <= 0) {
        return ['ok' => false, 'checkout_url' => null, 'error' => 'Invalid plan billing price.'];
    }

    $reference   = 'th_' . $userId . '_' . $planSlug . '_' . bin2hex(random_bytes(8));
    $callbackUrl = th_url('/dashboard/subscription/callback?gateway=' . rawurlencode($gateway) . '&reference=' . rawurlencode($reference));

    $checkout = payment_gateway_create_checkout(
        $gateway,
        $user,
        $plan,
        $interval,
        $amountMinor,
        $currency,
        $reference,
        $callbackUrl
    );

    if (empty($checkout['ok']) || empty($checkout['checkout_url'])) {
        return ['ok' => false, 'checkout_url' => null, 'error' => (string) ($checkout['error'] ?? 'Could not initiate checkout.')];
    }

    $storedRef = (string) ($checkout['gateway_reference'] ?: $reference);
    subscription_payment_create([
        'user_id'           => $userId,
        'subscription_id'   => (int) $sub['id'],
        'plan_id'           => (int) $plan['id'],
        'billing_interval'  => $interval,
        'amount'            => $priceUsd,
        'currency'          => $currency,
        'payment_status'    => 'pending',
        'payment_gateway'   => $gateway,
        'gateway_reference' => $storedRef,
        'description'       => sprintf('Toyaab Handle %s (%s)', (string) $plan['name'], ucfirst($interval)),
    ]);

    subscription_event_record(
        (int) $sub['id'],
        $userId,
        'checkout_initiated',
        sprintf('Checkout started for %s (%s) via %s.', (string) $plan['name'], ucfirst($interval), ucfirst($gateway)),
        null,
        $gateway,
        null,
        ['plan_slug' => $planSlug, 'interval' => $interval, 'amount' => $priceUsd, 'currency' => $currency]
    );

    return ['ok' => true, 'checkout_url' => (string) $checkout['checkout_url'], 'error' => null];
}

/**
 * Verify a user-returned payment callback server-side against the gateway API.
 * Enforces payment ownership, exact USD amount, currency, and idempotency.
 *
 * @return array{ok:bool, message:string}
 */
function subscription_process_callback(array $user, string $gateway, string $reference): array
{
    $gateway   = strtolower(trim($gateway));
    $reference = trim($reference);

    if ($reference === '' || strlen($reference) > 190 || !in_array($gateway, payment_gateway_supported(), true)) {
        return ['ok' => false, 'message' => 'Invalid payment verification reference.'];
    }
    if (!th_db_configured()) {
        return ['ok' => false, 'message' => 'Database is currently unavailable.'];
    }

    $payment = subscription_payment_find_by_ref($gateway, $reference);
    if ($payment === null || (int) $payment['user_id'] !== (int) $user['id']) {
        return ['ok' => false, 'message' => 'Payment record could not be found for your account.'];
    }

    if ($payment['payment_status'] === 'succeeded') {
        return ['ok' => true, 'message' => 'Your ' . (string) $payment['plan_name'] . ' subscription is active.'];
    }

    $verified = payment_gateway_verify_transaction($gateway, $reference);

    return subscription_finalize_payment_from_verification($gateway, $reference, $verified);
}

/**
 * Atomically validate and apply a server-verified payment (used by both callback & webhook).
 *
 * @return array{ok:bool, message:string, already_processed?:bool}
 */
function subscription_finalize_payment_from_verification(
    string $gateway,
    string $reference,
    array $verified,
    ?string $webhookEventId = null,
    ?int $now = null
): array {
    $pdo = th_db();
    $pdo->beginTransaction();

    try {
        $payment = subscription_payment_find_for_update($gateway, $reference);
        if ($payment === null) {
            $pdo->rollBack();

            return ['ok' => false, 'message' => 'Payment reference was not found.'];
        }

        if ($payment['payment_status'] === 'succeeded') {
            $pdo->commit();

            return ['ok' => true, 'message' => 'Your subscription payment was already confirmed.', 'already_processed' => true];
        }

        $userId        = (int) $payment['user_id'];
        $paymentId     = (int) $payment['id'];
        $expectedMinor = (int) round(((float) $payment['amount']) * 100);
        $expectedCur   = strtoupper((string) $payment['currency']);
        $actualMinor   = (int) ($verified['amount_minor'] ?? 0);
        $actualCur     = strtoupper((string) ($verified['currency'] ?? ''));

        if (empty($verified['ok']) || ($verified['status'] ?? '') !== 'succeeded') {
            subscription_payment_mark_status($paymentId, 'failed', $verified['gateway_event_id'] ?? $webhookEventId, false);
            subscription_event_record(
                $payment['subscription_id'] !== null ? (int) $payment['subscription_id'] : null,
                $userId,
                'payment_failed',
                (string) ($verified['error'] ?? 'Payment was not completed.'),
                $paymentId,
                $gateway,
                $webhookEventId
            );
            $pdo->commit();

            return ['ok' => false, 'message' => (string) ($verified['error'] ?? 'Payment verification failed.')];
        }

        if ($actualMinor !== $expectedMinor || $actualCur !== $expectedCur) {
            subscription_payment_mark_status($paymentId, 'failed', $verified['gateway_event_id'] ?? $webhookEventId, false);
            subscription_event_record(
                $payment['subscription_id'] !== null ? (int) $payment['subscription_id'] : null,
                $userId,
                'payment_verification_mismatch',
                'Rejected payment because gateway amount or currency did not match server plan price.',
                $paymentId,
                $gateway,
                $webhookEventId,
                ['expected_minor' => $expectedMinor, 'actual_minor' => $actualMinor, 'expected_cur' => $expectedCur, 'actual_cur' => $actualCur]
            );
            $pdo->commit();

            return ['ok' => false, 'message' => 'Payment amount or currency did not match the selected plan.'];
        }

        subscription_payment_mark_status($paymentId, 'succeeded', $verified['gateway_event_id'] ?? $webhookEventId, true);

        $sub = subscription_find_by_user($userId);
        if ($sub === null) {
            subscription_assign_personal_row($userId);
            $sub = subscription_find_by_user($userId);
        }

        if ($sub !== null) {
            $nowTs       = $now ?? time();
            $interval    = (string) $payment['billing_interval'];
            $periodStart = gmdate('Y-m-d H:i:s', $nowTs);
            $periodEnd   = subscription_add_period_sql($interval, $nowTs);
            $isRenewal   = (int) $sub['plan_id'] === (int) $payment['plan_id'] && ($sub['plan_slug'] ?? '') !== 'personal';

            subscription_update_row((int) $sub['id'], [
                'plan_id'                  => (int) $payment['plan_id'],
                'billing_interval'         => $interval,
                'status'                   => 'active',
                'cancel_at_period_end'     => 0,
                'pending_plan_id'          => null,
                'pending_billing_interval' => null,
                'current_period_start'     => $periodStart,
                'current_period_end'       => $periodEnd,
                'cancelled_at'             => null,
                'expired_at'               => null,
                'gateway'                  => $gateway,
                'gateway_customer_ref'     => $verified['customer_ref'] ?? ($sub['gateway_customer_ref'] ?? null),
                'gateway_subscription_ref' => $verified['subscription_ref'] ?? ($sub['gateway_subscription_ref'] ?? null),
            ]);

            subscription_event_record(
                (int) $sub['id'],
                $userId,
                $isRenewal ? 'subscription_renewed' : 'subscription_upgraded',
                sprintf('Activated %s (%s) through %s UTC.', (string) $payment['plan_name'], ucfirst($interval), $periodEnd),
                $paymentId,
                $gateway,
                $webhookEventId,
                ['plan_id' => (int) $payment['plan_id'], 'interval' => $interval, 'period_end' => $periodEnd]
            );
        }

        $pdo->commit();

        return ['ok' => true, 'message' => 'Your ' . (string) $payment['plan_name'] . ' plan is now active.'];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Handle verified, idempotent webhook notifications from a configured gateway.
 *
 * @return array{ok:bool, status:int, message:string}
 */
function subscription_process_webhook(string $gateway, string $rawBody, array $headers, ?int $now = null): array
{
    $gw = strtolower(trim($gateway));
    if (!in_array($gw, payment_gateway_supported(), true)) {
        return ['ok' => false, 'status' => 404, 'message' => 'Unsupported payment gateway.'];
    }

    $verifiedSig = payment_gateway_verify_webhook($gw, $rawBody, $headers, $now);
    if (empty($verifiedSig['ok'])) {
        return ['ok' => false, 'status' => 401, 'message' => (string) ($verifiedSig['error'] ?? 'Unauthorized webhook.')];
    }

    if (!th_db_configured()) {
        return ['ok' => false, 'status' => 503, 'message' => 'Database unavailable.'];
    }

    $eventId   = (string) $verifiedSig['event_id'];
    $eventType = (string) $verifiedSig['event_type'];

    // Idempotency guard: ignore duplicate webhook deliveries safely.
    if ($eventId !== '' && subscription_event_exists($gw, $eventId)) {
        return ['ok' => true, 'status' => 200, 'message' => 'Event already processed.'];
    }

    $ref       = $verifiedSig['reference'];
    $subRef    = $verifiedSig['gateway_sub_ref'];

    $isSuccess = in_array($eventType, ['charge.success', 'charge.completed', 'payment.succeeded', 'checkout.session.completed'], true);
    $isFailed  = in_array($eventType, ['charge.failed', 'invoice.payment_failed', 'payment.failed'], true);
    $isCancel  = in_array($eventType, ['subscription.disable', 'customer.subscription.deleted', 'subscription.cancelled'], true);

    if ($isSuccess && is_string($ref) && $ref !== '') {
        // Re-verify directly with gateway API before granting access.
        $tx = payment_gateway_verify_transaction($gw, $ref);
        $res = subscription_finalize_payment_from_verification($gw, $ref, $tx, $eventId, $now);

        return ['ok' => true, 'status' => 200, 'message' => $res['message']];
    }

    if ($isFailed && is_string($ref) && $ref !== '') {
        $payment = subscription_payment_find_by_ref($gw, $ref);
        if ($payment !== null) {
            subscription_payment_mark_status((int) $payment['id'], 'failed', $eventId, false);
            $sub = subscription_find_by_user((int) $payment['user_id']);
            if ($sub !== null && ($sub['plan_slug'] ?? 'personal') !== 'personal') {
                subscription_update_row((int) $sub['id'], ['status' => 'past_due']);
            }
            subscription_event_record(
                $sub !== null ? (int) $sub['id'] : null,
                (int) $payment['user_id'],
                'payment_failed',
                'Renewal or checkout payment failed via gateway webhook.',
                (int) $payment['id'],
                $gw,
                $eventId
            );
        }

        return ['ok' => true, 'status' => 200, 'message' => 'Failed payment recorded.'];
    }

    if ($isCancel && is_string($subRef) && $subRef !== '') {
        $sub = subscription_find_by_gateway_sub($gw, $subRef);
        if ($sub !== null && ($sub['plan_slug'] ?? 'personal') !== 'personal') {
            $personal = subscription_plan_find_by_slug('personal');
            subscription_update_row((int) $sub['id'], [
                'status'                   => 'cancelled',
                'cancel_at_period_end'     => 1,
                'cancelled_at'             => gmdate('Y-m-d H:i:s', $now ?? time()),
                'pending_plan_id'          => $personal ? (int) $personal['id'] : null,
                'pending_billing_interval' => 'lifetime',
            ]);
            subscription_event_record(
                (int) $sub['id'],
                (int) $sub['user_id'],
                'subscription_cancelled',
                'Subscription marked for cancellation at end of current period via gateway webhook.',
                null,
                $gw,
                $eventId
            );
        }

        return ['ok' => true, 'status' => 200, 'message' => 'Cancellation recorded.'];
    }

    return ['ok' => true, 'status' => 200, 'message' => 'Webhook acknowledged.'];
}

/**
 * Cancel auto-renewal cleanly while keeping active paid access through current_period_end.
 * Never deletes user profiles, handles, links, or media.
 *
 * @return array{ok:bool, message:string}
 */
function subscription_cancel_active(array $user): array
{
    $userId = (int) $user['id'];
    if (!th_db_configured()) {
        return ['ok' => false, 'message' => 'Database is currently unavailable.'];
    }

    $sub = subscription_ensure_personal($userId);
    if ($sub === null || ($sub['plan_slug'] ?? 'personal') === 'personal') {
        return ['ok' => false, 'message' => 'Your account is already on the free Personal plan, which does not expire or renew.'];
    }
    if (!empty($sub['cancel_at_period_end'])) {
        return ['ok' => true, 'message' => 'Your subscription is already scheduled to end cleanly after the current billing period.'];
    }

    $personal = subscription_plan_find_by_slug('personal');
    $nowSql   = gmdate('Y-m-d H:i:s');

    $pdo = th_db();
    $pdo->beginTransaction();
    try {
        subscription_update_row((int) $sub['id'], [
            'status'                   => 'cancelled',
            'cancel_at_period_end'     => 1,
            'cancelled_at'             => $nowSql,
            'pending_plan_id'          => $personal ? (int) $personal['id'] : null,
            'pending_billing_interval' => 'lifetime',
        ]);

        subscription_event_record(
            (int) $sub['id'],
            $userId,
            'subscription_cancelled',
            sprintf(
                'Cancellation scheduled for %s. Paid features stay active until %s, then return cleanly to Personal (Free).',
                (string) $sub['plan_name'],
                (string) ($sub['current_period_end'] ?: 'period end')
            ),
            null,
            $sub['gateway'] ?? null
        );
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return [
        'ok'      => true,
        'message' => 'Cancellation scheduled. Your paid access remains active until ' . ((string) ($sub['current_period_end'] ?: 'the end of your billing cycle')) . ', and your profile data will remain safe.',
    ];
}

// --------------------------------------------------- admin actions ----------

/**
 * Administrative subscription status action (suspend, reactivate, expire).
 *
 * @return array{ok:bool, message:string}
 */
function subscription_admin_update_status(array $admin, int $subscriptionId, string $action, string $reason): array
{
    if (!th_is_admin($admin)) {
        return ['ok' => false, 'message' => 'Administrator permission required.'];
    }
    if (!th_db_configured()) {
        return ['ok' => false, 'message' => 'Database is currently unavailable.'];
    }

    $sub = subscription_find_by_id($subscriptionId);
    if ($sub === null) {
        return ['ok' => false, 'message' => 'Subscription record not found.'];
    }

    $action      = strtolower(trim($action));
    $cleanReason = trim(th_clean($reason));
    if (mb_strlen($cleanReason) > 255) {
        $cleanReason = mb_substr($cleanReason, 0, 255);
    }

    $pdo = th_db();
    $pdo->beginTransaction();

    try {
        if ($action === 'suspend') {
            subscription_update_row($subscriptionId, [
                'status'           => 'suspended',
                'suspended_at'     => gmdate('Y-m-d H:i:s'),
                'suspended_reason' => $cleanReason !== '' ? $cleanReason : 'Suspended by administrator',
            ]);
            subscription_event_record(
                $subscriptionId,
                (int) $sub['user_id'],
                'admin_suspended',
                $cleanReason !== '' ? 'Suspended by admin: ' . $cleanReason : 'Subscription suspended by administrator.'
            );
            $auditAction = 'subscription.suspend';
            $msg = 'Subscription suspended. Entitlements drop to Personal while suspended.';
        } elseif ($action === 'reactivate') {
            subscription_update_row($subscriptionId, [
                'status'           => 'active',
                'suspended_at'     => null,
                'suspended_reason' => null,
            ]);
            subscription_event_record(
                $subscriptionId,
                (int) $sub['user_id'],
                'admin_reactivated',
                $cleanReason !== '' ? 'Reactivated by admin: ' . $cleanReason : 'Subscription reactivated by administrator.'
            );
            $auditAction = 'subscription.reactivate';
            $msg = 'Subscription reactivated.';
        } elseif ($action === 'expire') {
            $personal = subscription_plan_find_by_slug('personal');
            if ($personal === null) {
                $pdo->rollBack();

                return ['ok' => false, 'message' => 'Personal fallback plan missing.'];
            }
            subscription_update_row($subscriptionId, [
                'plan_id'                  => (int) $personal['id'],
                'billing_interval'         => 'lifetime',
                'status'                   => 'active',
                'cancel_at_period_end'     => 0,
                'pending_plan_id'          => null,
                'pending_billing_interval' => null,
                'current_period_end'       => null,
                'expired_at'               => gmdate('Y-m-d H:i:s'),
                'suspended_at'             => null,
                'suspended_reason'         => null,
            ]);
            subscription_event_record(
                $subscriptionId,
                (int) $sub['user_id'],
                'admin_expired',
                $cleanReason !== '' ? 'Ended by admin: ' . $cleanReason : 'Paid subscription ended by admin; moved to Personal (Free).'
            );
            $auditAction = 'subscription.expire';
            $msg = 'Subscription ended cleanly and returned to Personal (Free).';
        } else {
            $pdo->rollBack();

            return ['ok' => false, 'message' => 'Unsupported subscription action.'];
        }

        admin_log_action(
            (int) $admin['id'],
            $auditAction,
            'subscription',
            $subscriptionId,
            (string) ($sub['user_username'] ?: $sub['user_email']),
            ['plan' => $sub['plan_slug'], 'reason' => $cleanReason !== '' ? $cleanReason : null]
        );

        $pdo->commit();

        return ['ok' => true, 'message' => $msg];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
