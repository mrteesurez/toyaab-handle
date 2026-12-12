<?php
/**
 * Phase 14.2 Advanced Profile Customisation & Profile Sections Tests.
 *
 * Run:
 *   APP_ENV=test DB_NAME=toyaab_handle_test php tests/customisation.test.php
 */

declare(strict_types=1);

define('TH_ROOT', dirname(__DIR__));
require_once TH_ROOT . '/includes/bootstrap.php';
require_once TH_ROOT . '/includes/auth.php';
require_once TH_ROOT . '/models/User.php';
require_once TH_ROOT . '/models/Profile.php';
require_once TH_ROOT . '/services/SubscriptionService.php';
require_once TH_ROOT . '/services/ProfileService.php';
require_once TH_ROOT . '/services/CustomisationService.php';

$passed = [];

function cs_test(string $name, callable $fn): void
{
    $fn();
    $GLOBALS['passed'][] = $name;
}

function cs_assert(bool $cond, string $message): void
{
    if (!$cond) {
        throw new RuntimeException('Assertion failed: ' . $message);
    }
}

function cs_expect_same(mixed $actual, mixed $expected, string $label = ''): void
{
    if ($actual !== $expected) {
        throw new RuntimeException(
            ($label !== '' ? $label . ': ' : '')
            . 'Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true)
        );
    }
}

// -------------------------------------------------- 1. Pure Validation Tests -

cs_test('free themes preserve all 5 original presets and stay disjoint from premium themes', function (): void {
    $free    = customisation_free_themes();
    $premium = customisation_premium_themes();

    cs_expect_same(array_keys($free), ['default', 'clean', 'professional', 'creator', 'dark']);
    cs_assert(count($premium) >= 8, 'At least 8 premium themes defined');
    cs_expect_same(array_intersect(array_keys($free), array_keys($premium)), [], 'No duplicate theme slugs');

    foreach (customisation_all_themes() as $slug => $meta) {
        cs_assert(isset($meta['name'], $meta['description'], $meta['preview']['accent']), "Theme {$slug} has complete metadata");
    }
});

cs_test('hex colour normaliser strictly accepts #RRGGBB or blank and rejects CSS/XSS payloads', function (): void {
    $blank = customisation_normalize_hex('   ');
    cs_expect_same($blank['valid'], true);
    cs_expect_same($blank['hex'], null);

    $ok = customisation_normalize_hex(' #2563eb ');
    cs_expect_same($ok['valid'], true);
    cs_expect_same($ok['hex'], '#2563EB');

    $badInputs = [
        'red',
        '#fff',
        '#GGGGGG',
        'rgb(37, 99, 235)',
        '#2563EB; background:url(javascript:alert(1))',
        'url(https://evil.test/x)',
        '<script>alert(1)</script>',
        '" onclick="alert(1)',
    ];

    foreach ($badInputs as $bad) {
        $res = customisation_normalize_hex($bad);
        cs_expect_same($res['valid'], false, "Must reject invalid colour payload: {$bad}");
        cs_expect_same($res['hex'], null);
    }
});

cs_test('contrast helper picks accessible dark or light ink against fill hex', function (): void {
    cs_expect_same(customisation_contrast_ink('#FFFFFF'), '#0F172A');
    cs_expect_same(customisation_contrast_ink('#FACC15'), '#0F172A');
    cs_expect_same(customisation_contrast_ink('#123B8A'), '#FFFFFF');
    cs_expect_same(customisation_contrast_ink('#0B1120'), '#FFFFFF');
});

cs_test('inline CSS custom properties helper emits only validated hex tokens', function (): void {
    $css = customisation_build_inline_css_vars([
        'bg_color'      => '#eff6ff',
        'accent_color'  => '#2563eb',
        'text_color'    => 'invalid;color:red',
        'button_color'  => '#facc15',
        'card_bg_color' => '#ffffff',
        'border_color'  => '#dbeafe',
    ]);

    cs_assert(str_contains($css, '--p-page:#EFF6FF'), 'Background color var present');
    cs_assert(str_contains($css, '--p-accent:#2563EB'), 'Accent color var present');
    cs_assert(str_contains($css, '--p-accent-ink:#FFFFFF'), 'Accent contrast ink computed');
    cs_assert(str_contains($css, '--p-btn-ink:#0F172A'), 'Light button background switches ink dark');
    cs_assert(!str_contains($css, 'invalid'), 'Invalid color never reaches CSS var output');
});

cs_test('section validator enforces safe types, structured link schemes, and bounds', function (): void {
    [$okErrors, $okData] = customisation_validate_section([
        'section_type' => 'services',
        'title'        => 'Consulting & Audits',
        'subtitle'     => 'Q2 availability open',
        'body'         => "Technical advisory & system architecture.\nClean deliverables.",
        'items_text'   => "Architecture Review | 2-week sprint | https://example.com/review\nTeam Workshop | Half-day remote",
        'is_visible'   => '1',
    ]);

    cs_expect_same($okErrors, []);
    cs_expect_same($okData['section_type'], 'services');
    cs_expect_same($okData['is_visible'], true);

    $decoded = customisation_decode_section_items($okData['items_json']);
    cs_expect_same(count($decoded), 2);
    cs_expect_same($decoded[0]['url'], 'https://example.com/review');
    cs_expect_same($decoded[1]['url'], null);

    [$xssErrors] = customisation_validate_section([
        'section_type' => 'portfolio',
        'title'        => 'Work',
        'items_text'   => 'Demo | Trap | javascript:alert(1)',
    ]);
    cs_assert(isset($xssErrors['items_text']), 'Javascript URI in section item must be rejected');

    [$badTypeErrors] = customisation_validate_section([
        'section_type' => 'raw_html_embed',
        'title'        => 'Nope',
        'body'         => '<b>ignored</b>',
    ]);
    cs_assert(isset($badTypeErrors['section_type']), 'Unknown section type rejected');
});

// ---------------------------------------------- 2. Database Integration Tests -

if (getenv('APP_ENV') === 'test' && th_db_configured()) {
    $pdo = th_db();
    $pdo->beginTransaction();

    try {
        // Seed test users directly across Personal, Pro, and Business plans.
        $suffix = bin2hex(random_bytes(4));
        $makeUser = static function (string $prefix) use ($suffix): array {
            $id = user_create($prefix . '_' . $suffix, $prefix . '_' . $suffix . '@example.test', th_hash_password('TestPass#12345'));
            th_query("UPDATE users SET status = 'active', username = ?, username_display = ? WHERE id = ?", [
                strtolower($prefix . '_' . $suffix),
                $prefix . '_' . $suffix,
                $id,
            ]);
            $profile = profile_ensure($id, $prefix);

            return [user_find($id), $profile];
        };

        [$personalUser, $personalProfile] = $makeUser('custpers');
        [$proUser, $proProfile]           = $makeUser('custpro');
        [$bizUser, $bizProfile]           = $makeUser('custbiz');

        $proPlan = subscription_plan_by_slug('pro');
        $bizPlan = subscription_plan_by_slug('business');
        cs_assert($proPlan !== null && $bizPlan !== null, 'Pro and Business plans exist');

        $assignPaid = static function (int $userId, int $planId): void {
            $sub = subscription_ensure_personal($userId);
            subscription_update_row((int) $sub['id'], [
                'plan_id'              => $planId,
                'billing_interval'     => 'monthly',
                'status'               => 'active',
                'cancel_at_period_end' => 0,
                'current_period_start' => gmdate('Y-m-d H:i:s'),
                'current_period_end'   => gmdate('Y-m-d H:i:s', time() + 86400 * 30),
            ]);
        };
        $assignPaid((int) $proUser['id'], (int) $proPlan['id']);
        $assignPaid((int) $bizUser['id'], (int) $bizPlan['id']);

        cs_test('personal plan preserves free theme & presets while blocking premium options & sections', function () use ($personalUser, $personalProfile): void {
            $uid = (int) $personalUser['id'];
            $ent = customisation_user_entitlements($uid);
            cs_expect_same($ent['advanced_customisation'], false);
            cs_expect_same($ent['max_sections'], 0);

            $ok = customisation_validate_submission($uid, [
                'theme'            => 'dark',
                'background_style' => 'gradient',
                'button_style'     => 'pill',
                'text_align'       => 'center',
                'avatar_shape'     => 'rounded',
                'card_style'       => 'elevated',
            ]);
            cs_expect_same($ok['entitlement_blocked'], false);
            cs_expect_same($ok['errors'], []);
            cs_expect_same($ok['appearance']['theme'], 'dark');

            $blockedTheme = customisation_validate_submission($uid, ['theme' => 'executive']);
            cs_expect_same($blockedTheme['entitlement_blocked'], true);

            $blockedColor = customisation_validate_submission($uid, [
                'theme'        => 'default',
                'accent_color' => '#2563EB',
            ]);
            cs_expect_same($blockedColor['entitlement_blocked'], true);

            $blockedFont = customisation_validate_submission($uid, [
                'theme'       => 'default',
                'font_family' => 'editorial_serif',
            ]);
            cs_expect_same($blockedFont['entitlement_blocked'], true);
        });

        cs_test('pro plan unlocks premium customisation, reset, 5 sections cap, and cross-user isolation', function () use ($proUser, $proProfile, $personalProfile): void {
            $uid = (int) $proUser['id'];
            $pid = (int) $proProfile['id'];

            $ent = customisation_user_entitlements($uid);
            cs_expect_same($ent['advanced_customisation'], true);
            cs_expect_same($ent['max_sections'], 5);

            $valid = customisation_validate_submission($uid, [
                'theme'               => 'modern_gradient',
                'background_style'    => 'soft',
                'button_style'        => 'pill',
                'text_align'          => 'right',
                'avatar_shape'        => 'circle',
                'card_style'          => 'elevated',
                'font_family'         => 'geometric_sans',
                'title_size'          => 'lg',
                'content_spacing'     => 'spacious',
                'profile_width'       => 'wide',
                'avatar_presentation' => 'ring',
                'accent_color'        => '#4f46e5',
                'button_color'        => '#facc15',
            ]);
            cs_expect_same($valid['entitlement_blocked'], false);
            cs_expect_same($valid['errors'], []);

            profile_save_details($proUser, $proProfile, $valid['appearance']);
            profile_customisation_upsert($pid, $valid['customisation']);

            $freshProfile = profile_find($pid);
            $resolved     = customisation_resolve_for_profile($freshProfile, $uid);
            cs_expect_same($resolved['appearance']['theme'], 'modern_gradient');
            cs_expect_same($resolved['customisation']['font_family'], 'geometric_sans');
            cs_expect_same($resolved['customisation']['accent_color'], '#4F46E5');
            cs_assert(str_contains($resolved['style_class'], 'width-wide'), 'Wide container class active');
            cs_assert(str_contains($resolved['style_inline'], '--p-btn-ink:#0F172A'), 'Auto contrast ink generated');

            // Create 5 sections + verify reorder/toggle/IDOR isolation.
            $ids = [];
            for ($i = 1; $i <= 5; $i++) {
                $ids[] = profile_section_create($pid, [
                    'section_type' => 'services',
                    'title'        => 'Section ' . $i,
                    'body'         => 'Detail ' . $i,
                    'is_visible'   => true,
                ]);
            }
            cs_expect_same(profile_section_count($pid), 5);

            // Reorder #2 up above #1.
            cs_assert(customisation_section_move($pid, $ids[1], 'up'), 'Move section 2 up');
            $ordered = profile_sections_all($pid);
            cs_expect_same((int) $ordered[0]['id'], $ids[1]);

            // Cross-profile IDOR check: personal profile cannot read/edit/delete Pro user's section.
            cs_expect_same(profile_section_find($ids[0], (int) $personalProfile['id']), null);
            cs_expect_same(profile_section_remove($ids[0], (int) $personalProfile['id']), false);

            // Reset customisation clears hex overrides back to defaults cleanly.
            profile_customisation_reset($pid);
            $afterReset = customisation_resolve_for_profile(profile_find($pid), $uid);
            cs_expect_same($afterReset['customisation']['accent_color'], null);
            cs_expect_same($afterReset['customisation']['font_family'], 'system_sans');
        });

        cs_test('downgrade to Personal preserves database customisation while enforcing free display fallback', function () use ($proUser, $proProfile): void {
            $uid = (int) $proUser['id'];
            $pid = (int) $proProfile['id'];

            // Save customisations & ensure visible section exists while Pro.
            profile_save_details($proUser, profile_find($pid), ['theme' => 'executive']);
            profile_customisation_upsert($pid, array_merge(customisation_defaults(), ['accent_color' => '#123B8A', 'font_family' => 'editorial_serif']));
            cs_assert(count(customisation_public_sections($pid, $uid)) > 0, 'Visible sections shown while Pro');

            // Expire/downgrade to Personal.
            $personalPlan = subscription_plan_by_slug('personal');
            $sub          = subscription_find_by_user($uid);
            subscription_update_row((int) $sub['id'], [
                'plan_id'          => (int) $personalPlan['id'],
                'billing_interval' => 'lifetime',
                'status'           => 'active',
            ]);

            // Underlying DB records survive downgrade untouched.
            cs_assert(profile_customisation_find($pid) !== null, 'Customisation row preserved in DB on downgrade');
            cs_assert(profile_section_count($pid) > 0, 'Sections preserved in DB on downgrade');

            // Public resolver enforces Personal rendering without showing paid features.
            $downgraded = customisation_resolve_for_profile(profile_find($pid), $uid);
            cs_expect_same($downgraded['entitled'], false);
            cs_expect_same($downgraded['appearance']['theme'], 'default');
            cs_expect_same($downgraded['style_inline'], '');
            cs_expect_same(customisation_public_sections($pid, $uid), []);
        });

        cs_test('business plan supports 15 structured profile sections', function () use ($bizUser): void {
            $ent = customisation_user_entitlements((int) $bizUser['id']);
            cs_expect_same($ent['advanced_customisation'], true);
            cs_expect_same($ent['max_sections'], 15);
        });

        $pdo->rollBack();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

echo count($passed) . " customisation tests passed.\n";
