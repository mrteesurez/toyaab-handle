<?php
/**
 * Public pricing, authenticated subscription management, checkout verification,
 * cancellation, and cryptographic payment webhook controller (Phase 13).
 */

declare(strict_types=1);

require_once TH_ROOT . '/includes/auth.php';
require_once TH_ROOT . '/includes/ratelimit.php';
require_once TH_ROOT . '/controllers/DashboardController.php';

/**
 * Shared pricing FAQs displayed on /pricing and emitted in FAQPage JSON-LD.
 *
 * @return array<int,array{q:string,a:string}>
 */
function subscription_pricing_faqs(): array
{
    return [
        [
            'q' => 'Is the Personal plan really free forever?',
            'a' => 'Yes. Every Toyaab Handle account starts on Personal at $0/month forever. You get your unique @username, public digital profile, photo and cover upload, bio, website and 8 social platforms, up to 50 custom links, 10 MB of upload storage, 5 built-in themes, and full privacy/search indexing controls.',
        ],
        [
            'q' => 'How does annual billing work and how much does it save?',
            'a' => 'Pro is $2.99/month or $29.99/year (saving $5.89/year — roughly 16% off). Business is $7.99/month or $79.99/year (saving $15.89/year — roughly 16% off). All plan prices are listed clearly in USD.',
        ],
        [
            'q' => 'What happens if I upgrade or later cancel a paid plan?',
            'a' => 'Upgrading preserves your exact handle URL, profile details, links, and media while unlocking higher account limits and paid entitlements. If you cancel a paid plan, your paid access remains active until the end of your current billing cycle and then transitions cleanly back to Personal (Free) without deleting your profile, @username, or links.',
        ],
        [
            'q' => 'Which Pro and Business features are live today versus planned?',
            'a' => 'Privacy-first visitor analytics and link click insights, 8 premium profile themes, custom hex colour overrides, typography and layout controls, structured profile sections (up to 5 on Pro, up to 15 on Business), expanded link limits (200 on Pro, 500 on Business), and expanded media storage allowances (100 MB on Pro, 500 MB on Business) are live and enforced right now. Capabilities labeled "Planned" in the comparison table — including custom domains, custom per-profile SEO overrides, brand removal, multi-profile management, team permissions, and lead capture forms — remain mapped to the subscription engine and clearly disclosed as upcoming releases.',
        ],
        [
            'q' => 'How are subscription payments processed?',
            'a' => 'Billing is integrated through a provider-agnostic gateway layer supporting Paystack, Flutterwave, and Stripe with server-side amount verification and cryptographic webhook validation. Checkout stays safely disabled until live gateway credentials are configured in the server environment.',
        ],
    ];
}

/** GET /pricing - Public SaaS pricing page. */
function subscription_pricing_page(): void
{
    $user = th_auth_user();
    if ($user === null) {
        if (th_public_cache_headers(300)) {
            return;
        }
    } else {
        th_no_store_headers();
    }

    $catalog         = subscription_plan_catalog();
    $plans           = $catalog['plans'];
    $matrix          = $catalog['matrix'];
    $faqs            = subscription_pricing_faqs();
    $gatewaySummary  = payment_gateway_status_summary();
    $currentPlanSlug = $user !== null ? (string) (th_user_plan((int) $user['id'])['slug'] ?? 'personal') : null;
    $canonicalUrl    = th_url('/pricing');

    $faqEntities = [];
    foreach ($faqs as $item) {
        $faqEntities[] = [
            '@type'          => 'Question',
            'name'           => $item['q'],
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text'  => $item['a'],
            ],
        ];
    }

    $offers = [];
    foreach ($plans as $plan) {
        $offers[] = [
            '@type'         => 'Offer',
            'name'          => $plan['name'] . ' (Monthly)',
            'price'         => number_format((float) ($plan['monthly_price_num'] ?? 0), 2, '.', ''),
            'priceCurrency' => 'USD',
            'url'           => $canonicalUrl,
        ];
        if ((float) ($plan['annual_price_num'] ?? 0) > 0) {
            $offers[] = [
                '@type'         => 'Offer',
                'name'          => $plan['name'] . ' (Annual)',
                'price'         => number_format((float) ($plan['annual_price_num'] ?? 0), 2, '.', ''),
                'priceCurrency' => 'USD',
                'url'           => $canonicalUrl,
            ];
        }
    }

    $jsonLd = [
        '@context' => 'https://schema.org',
        '@graph'   => [
            [
                '@type' => 'SoftwareApplication',
                'name'  => 'Toyaab Handle',
                'url'   => $canonicalUrl,
                'applicationCategory' => 'BusinessApplication',
                'operatingSystem'     => 'Web',
                'offers' => $offers,
            ],
            [
                '@type'      => 'FAQPage',
                'mainEntity' => $faqEntities,
            ],
        ],
    ];

    th_view('pricing', [
        'title'           => 'Pricing & Plans - Toyaab Handle',
        'description'     => 'Simple USD pricing for Toyaab Handle: Personal Free forever, Pro ($2.99/mo), and Business ($7.99/mo) with clear monthly and annual plans.',
        'canonical'       => $canonicalUrl,
        'pricing_styles'  => true,
        'pricing_scripts' => true,
        'full_bleed_main' => true,
        'plans'           => $plans,
        'matrix'          => $matrix,
        'faqs'            => $faqs,
        'gatewaySummary'  => $gatewaySummary,
        'currentPlanSlug' => $currentPlanSlug,
        'authUser'        => $user,
        'json_ld'         => $jsonLd,
    ]);
}

/** GET /dashboard/subscription - Authenticated billing & plan management screen. */
function subscription_dashboard(): void
{
    $context = dashboard_context();
    $userId  = (int) $context['user']['id'];

    th_view('dashboard/subscription', $context + [
        'title'          => 'Subscription & Billing - Toyaab Handle',
        'description'    => 'Manage your Toyaab Handle subscription plan, limits, renewals, and payment history.',
        'active'         => 'subscription',
        'catalog'        => subscription_plan_catalog(),
        'gatewaySummary' => payment_gateway_status_summary(),
        'payments'       => th_db_configured() ? subscription_payments_for_user($userId, 25) : [],
        'events'         => th_db_configured() ? subscription_events_for_user($userId, 15) : [],
    ]);
}

/** POST /dashboard/subscription/checkout - Initiate hosted plan checkout. */
function subscription_checkout_post(): void
{
    $user = th_require_auth();
    th_verify_csrf_or_fail('/dashboard/subscription');

    $rate = th_rate_limit('billing_checkout', 10, 900, (string) ((int) $user['id']));
    if (empty($rate['allowed'])) {
        th_flash('error', 'Too many checkout attempts. Please wait a few minutes and try again.');
        th_redirect('/dashboard/subscription');
    }

    $planSlug = th_post_str('plan');
    $interval = th_post_str('interval', 'monthly');

    $result = subscription_initiate_checkout($user, $planSlug, $interval);
    if (!empty($result['ok']) && !empty($result['checkout_url'])) {
        $url     = str_replace(["\r", "\n", "\0"], '', (string) $result['checkout_url']);
        $gateway = payment_gateway_active();
        if (payment_gateway_allowed_checkout_host($gateway, $url)) {
            header('Location: ' . $url, true, 303);
            exit;
        }
    }

    th_flash('error', (string) ($result['error'] ?? 'Could not initiate payment checkout.'));
    th_redirect('/dashboard/subscription');
}

/** GET /dashboard/subscription/callback - Server-side verification after hosted checkout return. */
function subscription_callback_get(): void
{
    $user = th_require_auth();
    th_no_store_headers();

    $rate = th_rate_limit('billing_callback', 20, 600, (string) ((int) $user['id']));
    if (empty($rate['allowed'])) {
        th_flash('error', 'Too many verification checks. Please refresh your subscription status in a minute.');
        th_redirect('/dashboard/subscription');
    }

    $gateway = th_clean(th_get_str('gateway', payment_gateway_active()));
    $ref     = th_clean(
        th_get_str('reference')
        ?: th_get_str('trxref')
        ?: th_get_str('tx_ref')
        ?: th_get_str('session_id')
    );

    $res = subscription_process_callback($user, $gateway, $ref);
    th_flash($res['ok'] ? 'success' : 'error', $res['message']);
    th_redirect('/dashboard/subscription');
}

/** POST /dashboard/subscription/cancel - Schedule cancellation at period end without data loss. */
function subscription_cancel_post(): void
{
    $user = th_require_auth();
    th_verify_csrf_or_fail('/dashboard/subscription');

    $rate = th_rate_limit('billing_cancel', 10, 900, (string) ((int) $user['id']));
    if (empty($rate['allowed'])) {
        th_flash('error', 'Too many requests. Please wait a moment and try again.');
        th_redirect('/dashboard/subscription');
    }

    $res = subscription_cancel_active($user);
    th_flash($res['ok'] ? 'success' : 'error', $res['message']);
    th_redirect('/dashboard/subscription');
}

/** Collect HTTP headers cleanly across Apache, Nginx/FPM, and built-in PHP servers. */
function subscription_request_headers(): array
{
    if (function_exists('getallheaders')) {
        $all = getallheaders();
        if (is_array($all)) {
            return $all;
        }
    }

    $headers = [];
    foreach ($_SERVER as $key => $value) {
        if (str_starts_with($key, 'HTTP_') && is_scalar($value)) {
            $name = str_replace('_', '-', strtolower(substr($key, 5)));
            $headers[$name] = (string) $value;
        }
    }

    return $headers;
}

/** POST /api/webhooks/payment/{gateway} - Verified, idempotent webhook endpoint. */
function subscription_webhook_post(string $gateway): void
{
    th_no_store_headers();

    $rate = th_rate_limit('payment_webhook', 120, 60);
    if (empty($rate['allowed'])) {
        th_json(['ok' => false, 'message' => 'Too many webhook requests.'], 429);
    }

    $rawBody = file_get_contents('php://input');
    if (!is_string($rawBody) || $rawBody === '') {
        th_json(['ok' => false, 'message' => 'Empty webhook payload.'], 400);
    }

    $res = subscription_process_webhook($gateway, $rawBody, subscription_request_headers());
    th_json(['ok' => $res['ok'], 'message' => $res['message']], (int) $res['status']);
}
