<?php
/**
 * Phase 13 Pricing, Subscription, Entitlement & Gateway Tests.
 *
 * Run:
 *   APP_ENV=test DB_NAME=toyaab_handle_test php tests/subscriptions.test.php
 */

declare(strict_types=1);

define('TH_ROOT', dirname(__DIR__));
require_once TH_ROOT . '/includes/bootstrap.php';
require_once TH_ROOT . '/includes/auth.php';
require_once TH_ROOT . '/models/User.php';
require_once TH_ROOT . '/models/Profile.php';

$passed = [];

function sub_test(string $name, callable $fn): void
{
    $fn();
    $GLOBALS['passed'][] = $name;
}

function sub_assert(bool $cond, string $message): void
{
    if (!$cond) {
        throw new RuntimeException('Assertion failed: ' . $message);
    }
}

function sub_expect_same(mixed $actual, mixed $expected, string $label = ''): void
{
    if ($actual !== $expected) {
        throw new RuntimeException(
            ($label !== '' ? $label . ': ' : '')
            . 'Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true)
        );
    }
}

// ------------------------------------------------ 1. Pure Catalog & Security --

sub_test('official USD pricing catalog and annual savings match specification', function (): void {
    $catalog = subscription_plan_catalog();
    $plans   = $catalog['plans'];

    sub_expect_same((float) $plans['personal']['monthly_price_num'], 0.0, 'Personal monthly');
    sub_expect_same((float) $plans['personal']['annual_price_num'], 0.0, 'Personal annual');
    sub_expect_same((float) $plans['pro']['monthly_price_num'], 2.99, 'Pro monthly');
    sub_expect_same((float) $plans['pro']['annual_price_num'], 29.99, 'Pro annual');
    sub_expect_same((float) $plans['business']['monthly_price_num'], 7.99, 'Business monthly');
    sub_expect_same((float) $plans['business']['annual_price_num'], 79.99, 'Business annual');
    sub_expect_same((int) $plans['pro']['annual_savings_pct'], 16, 'Pro savings %');
    sub_expect_same((int) $plans['business']['annual_savings_pct'], 16, 'Business savings %');
});

sub_test('payment gateways remain disabled until real env credentials exist', function (): void {
    sub_expect_same(payment_gateway_active(), 'none', 'Default gateway is none');
    sub_expect_same(payment_gateway_is_configured('paystack'), false);
    sub_expect_same(payment_gateway_is_configured('flutterwave'), false);
    sub_expect_same(payment_gateway_is_configured('stripe'), false);
});

sub_test('checkout host allowlist blocks arbitrary redirects', function (): void {
    sub_assert(payment_gateway_allowed_checkout_host('paystack', 'https://checkout.paystack.com/abc'), 'Paystack allowed');
    sub_assert(!payment_gateway_allowed_checkout_host('paystack', 'https://evil.example.com/abc'), 'Evil host blocked');
    sub_assert(!payment_gateway_allowed_checkout_host('stripe', 'http://checkout.stripe.com/abc'), 'Non-HTTPS blocked');
});

sub_test('cryptographic webhook verification enforces Paystack, Flutterwave, and Stripe signatures', function (): void {
    $GLOBALS['th_config']['billing']['paystack']['webhook_secret'] = 'test_ps_wh_secret';
    $GLOBALS['th_config']['billing']['flutterwave']['webhook_hash']  = 'test_flw_hash';
    $GLOBALS['th_config']['billing']['stripe']['webhook_secret']    = 'test_st_wh_secret';

    $psBody = json_encode(['event' => 'charge.success', 'data' => ['id' => 101, 'reference' => 'ref_1', 'amount' => 299, 'currency' => 'USD']]);
    $psSig  = hash_hmac('sha512', (string) $psBody, 'test_ps_wh_secret');

    sub_assert(payment_gateway_verify_webhook('paystack', (string) $psBody, ['X-Paystack-Signature' => $psSig])['ok'] === true, 'Valid Paystack passes');
    sub_assert(payment_gateway_verify_webhook('paystack', (string) $psBody, ['X-Paystack-Signature' => 'bad_sig'])['ok'] === false, 'Tampered Paystack fails');

    $flwBody = json_encode(['event' => 'charge.completed', 'data' => ['id' => 202, 'tx_ref' => 'ref_2', 'amount' => 29.99, 'currency' => 'USD']]);
    sub_assert(payment_gateway_verify_webhook('flutterwave', (string) $flwBody, ['verif-hash' => 'test_flw_hash'])['ok'] === true, 'Valid Flutterwave passes');
    sub_assert(payment_gateway_verify_webhook('flutterwave', (string) $flwBody, ['verif-hash' => 'wrong'])['ok'] === false, 'Wrong Flutterwave fails');

    $now    = 1700000000;
    $stBody = json_encode(['id' => 'evt_1', 'type' => 'checkout.session.completed', 'data' => ['object' => ['id' => 'cs_1', 'amount_total' => 799, 'currency' => 'usd']]]);
    $stSig  = hash_hmac('sha256', $now . '.' . $stBody, 'test_st_wh_secret');
    sub_assert(payment_gateway_verify_webhook('stripe', (string) $stBody, ['Stripe-Signature' => 't=' . $now . ',v1=' . $stSig], $now + 10)['ok'] === true, 'Fresh Stripe passes');
    sub_assert(payment_gateway_verify_webhook('stripe', (string) $stBody, ['Stripe-Signature' => 't=' . $now . ',v1=' . $stSig], $now + 600)['ok'] === false, 'Stale Stripe replay rejected');

    // Clear test overrides cleanly
    $GLOBALS['th_config']['billing']['paystack']['webhook_secret'] = '';
    $GLOBALS['th_config']['billing']['flutterwave']['webhook_hash']  = '';
    $GLOBALS['th_config']['billing']['stripe']['webhook_secret']    = '';
});

// ------------------------------------------------ 2. Database Integration ----

$dbName = (string) th_config('db.name', '');
$allowDbTests = th_db_configured()
    && (getenv('APP_ENV') === 'test' || str_contains($dbName, '_test'));

if ($allowDbTests) {
    $pdo = th_db();
    $pdo->beginTransaction();

    try {
        // Ensure Personal plan row exists in test DB (migration 009 seeded).
        $personal = subscription_plan_find_by_slug('personal');
        sub_assert($personal !== null, 'Migration 009 plans seeded in test DB');

        // 1. Account registration auto-assigns Personal (Free)
        $rand   = bin2hex(random_bytes(4));
        $userId = user_create('Plan Tester', "plan_{$rand}@example.com", "plantest_{$rand}", 'StrongPass#123', 'active');
        $adminId = user_create('Admin Tester', "adm_{$rand}@example.com", "admtest_{$rand}", 'StrongPass#123', 'active');
        th_query("UPDATE users SET role = 'admin' WHERE id = ?", [$adminId]);

        $user  = user_find($userId);
        $admin = user_find($adminId);
        $sub   = th_user_subscription($userId);

        sub_expect_same((string) $sub['plan_slug'], 'personal', 'New user assigned Personal');
        sub_expect_same((string) $sub['status'], 'active', 'New user subscription active');
        sub_expect_same(th_user_feature_limit($userId, 'max_custom_links', 50), 50, 'Personal link limit 50');
        sub_expect_same(th_user_storage_limit_mb($userId), 10, 'Personal storage limit 10 MB');
        sub_expect_same(th_user_has_feature($userId, 'advanced_analytics'), false, 'Personal has no advanced analytics');
        sub_expect_same(th_user_has_feature($userId, 'team_profiles'), false, 'Personal has no team profiles');

        // Create sample profile link to verify preservation across upgrades/cancellations/downgrades
        $profile = profile_ensure($userId, 'Plan Tester');
        profile_link_create((int) $profile['id'], 'Portfolio', 'https://example.com', 'link', true);
        sub_expect_same(profile_custom_link_count((int) $profile['id']), 1);

        // 2. Payment tampering resistance (wrong amount / wrong currency rejected)
        $proPlan = subscription_plan_find_by_slug('pro');
        $tamperRef = 'ref_tamper_' . $rand;
        subscription_payment_create([
            'user_id'           => $userId,
            'subscription_id'   => (int) $sub['id'],
            'plan_id'           => (int) $proPlan['id'],
            'billing_interval'  => 'monthly',
            'amount'            => 2.99,
            'currency'          => 'USD',
            'payment_status'    => 'pending',
            'payment_gateway'   => 'paystack',
            'gateway_reference' => $tamperRef,
            'description'       => 'Pro Monthly tamper check',
        ]);

        $tamperRes = subscription_finalize_payment_from_verification('paystack', $tamperRef, [
            'ok'               => true,
            'status'           => 'succeeded',
            'amount_minor'     => 100, // tampered $1.00 instead of $2.99
            'currency'         => 'USD',
            'gateway_event_id' => 'evt_tamper_' . $rand,
        ]);
        sub_expect_same($tamperRes['ok'], false, 'Tampered amount rejected');
        sub_expect_same(th_user_plan($userId)['slug'], 'personal', 'Tampered payment must NOT upgrade user');

        // 3. Valid verified payment upgrades user to Pro + idempotent duplicate protection
        $proRef = 'ref_pro_' . $rand;
        subscription_payment_create([
            'user_id'           => $userId,
            'subscription_id'   => (int) $sub['id'],
            'plan_id'           => (int) $proPlan['id'],
            'billing_interval'  => 'monthly',
            'amount'            => 2.99,
            'currency'          => 'USD',
            'payment_status'    => 'pending',
            'payment_gateway'   => 'paystack',
            'gateway_reference' => $proRef,
            'description'       => 'Pro Monthly',
        ]);

        $okRes = subscription_finalize_payment_from_verification('paystack', $proRef, [
            'ok'               => true,
            'status'           => 'succeeded',
            'amount_minor'     => 299,
            'currency'         => 'USD',
            'gateway_event_id' => 'evt_pro_' . $rand,
        ], 'wh_pro_' . $rand);
        sub_expect_same($okRes['ok'], true, 'Valid Pro verification activates plan');
        sub_expect_same(th_user_plan($userId)['slug'], 'pro');
        sub_expect_same(th_user_feature_limit($userId, 'max_custom_links', 50), 200, 'Pro link limit 200');
        sub_expect_same(th_user_storage_limit_mb($userId), 100, 'Pro storage limit 100 MB');

        // Duplicate replay must be cleanly idempotent
        $dupRes = subscription_finalize_payment_from_verification('paystack', $proRef, [
            'ok'           => true,
            'status'       => 'succeeded',
            'amount_minor' => 299,
            'currency'     => 'USD',
        ], 'wh_pro_' . $rand);
        sub_expect_same(!empty($dupRes['already_processed']), true, 'Duplicate confirmation is idempotent');

        // 4. Cancellation keeps access until current_period_end, then expiry returns safely to Personal
        $cancelRes = subscription_cancel_active($user);
        sub_expect_same($cancelRes['ok'], true, 'Cancellation accepted');
        $afterCancel = th_user_subscription($userId);
        sub_expect_same((int) $afterCancel['cancel_at_period_end'], 1, 'Cancel at period end flagged');
        sub_expect_same(th_user_plan($userId)['slug'], 'pro', 'Access kept until period end');

        $expiredEval = subscription_evaluate_expiry($afterCancel, strtotime('+2 months'));
        sub_expect_same($expiredEval['plan_slug'], 'personal', 'Expired plan returns cleanly to Personal');
        sub_expect_same(profile_custom_link_count((int) $profile['id']), 1, 'Existing profile links preserved on expiry');

        // 5. Admin authorization boundary + audit trail on Business subscription
        $bizPlan = subscription_plan_find_by_slug('business');
        $bizRef  = 'ref_biz_' . $rand;
        subscription_payment_create([
            'user_id'           => $userId,
            'subscription_id'   => (int) $expiredEval['id'],
            'plan_id'           => (int) $bizPlan['id'],
            'billing_interval'  => 'annual',
            'amount'            => 79.99,
            'currency'          => 'USD',
            'payment_status'    => 'pending',
            'payment_gateway'   => 'stripe',
            'gateway_reference' => $bizRef,
            'description'       => 'Business Annual',
        ]);
        subscription_finalize_payment_from_verification('stripe', $bizRef, [
            'ok'           => true,
            'status'       => 'succeeded',
            'amount_minor' => 7999,
            'currency'     => 'USD',
        ]);
        sub_expect_same(th_user_feature_limit($userId, 'max_profiles', 1), 10, 'Business max_profiles 10');

        // Normal user must fail admin subscription action
        $nonAdminAttempt = subscription_admin_update_status($user, (int) $expiredEval['id'], 'suspend', 'No permission');
        sub_expect_same($nonAdminAttempt['ok'], false, 'Non-admin blocked from admin subscription controls');

        // Admin suspends -> entitlements drop safely to Personal
        $admSuspend = subscription_admin_update_status($admin, (int) $expiredEval['id'], 'suspend', 'Billing dispute');
        sub_expect_same($admSuspend['ok'], true, 'Admin suspension succeeds');
        sub_expect_same(th_user_plan($userId)['slug'], 'personal', 'Suspended paid subscription falls back to Personal');

        // Admin reactivates -> Business restored
        $admReactivate = subscription_admin_update_status($admin, (int) $expiredEval['id'], 'reactivate', 'Dispute cleared');
        sub_expect_same($admReactivate['ok'], true, 'Admin reactivation succeeds');
        sub_expect_same(th_user_plan($userId)['slug'], 'business', 'Reactivated Business restored');

        $pdo->rollBack();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

echo count($passed) . " Phase 13 subscription tests passed:\n - " . implode("\n - ", $passed) . "\n";
if (!$allowDbTests) {
    echo "(Database integration assertions skipped; run with APP_ENV=test and a *_test database after applying migration 009.)\n";
}
