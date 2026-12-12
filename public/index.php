<?php
/**
 * Toyaab Handle - front controller.
 *
 * All web traffic enters here (see .htaccess). It boots the application,
 * registers routes and dispatches the current request.
 */

declare(strict_types=1);

define('TH_ROOT', dirname(__DIR__));

// Trusted-service API bypasses browser sessions, not authentication.
$rawUri  = '/' . ltrim((string) ($_SERVER['REQUEST_URI'] ?? '/'), '/');
$apiPath = parse_url('http://localhost' . $rawUri, PHP_URL_PATH);
$apiPath = is_string($apiPath) ? rawurldecode($apiPath) : '/';
if ($apiPath === '/api/v1' || str_starts_with($apiPath, '/api/v1/')) {
    require TH_ROOT . '/api/v1.php';
    exit;
}

// Skip starting a PHP session for stateless SEO endpoints or cookieless public profile/home GETs.
$reqMethod = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$isSeoRoute = in_array($apiPath, ['/robots.txt', '/sitemap.xml', '/sitemap-static.xml'], true)
    || preg_match('#^/sitemap-profiles-[1-9][0-9]{0,4}\.xml$#', $apiPath) === 1;
$isPublicReadRoute = in_array($apiPath, ['/', '/pricing', '/privacy', '/terms', '/contact'], true)
    || preg_match('#^/@[A-Za-z0-9_]{3,30}$#', $apiPath) === 1;
$isWebhookPost = $reqMethod === 'POST'
    && (
        preg_match('#^/api/webhooks/payment/(paystack|flutterwave|stripe)$#', $apiPath) === 1
        || ($apiPath === '/api/analytics/click' && empty($_COOKIE['toyaab_handle_session']) && empty($_COOKIE['th_remember']))
    );
$hasAuthCookie = !empty($_COOKIE['toyaab_handle_session']) || !empty($_COOKIE['th_remember']);
if ($isWebhookPost || ($reqMethod === 'GET' && ($isSeoRoute || ($isPublicReadRoute && !$hasAuthCookie)))) {
    define('TH_STATELESS_REQUEST', true);
}

require_once TH_ROOT . '/includes/bootstrap.php';
require_once TH_ROOT . '/includes/auth.php';
require_once TH_ROOT . '/controllers/HomeController.php';
require_once TH_ROOT . '/controllers/AuthController.php';
require_once TH_ROOT . '/controllers/DashboardController.php';
require_once TH_ROOT . '/controllers/AnalyticsController.php';
require_once TH_ROOT . '/controllers/SubscriptionController.php';
require_once TH_ROOT . '/controllers/ProfileController.php';
require_once TH_ROOT . '/controllers/HandleController.php';
require_once TH_ROOT . '/controllers/MediaController.php';
require_once TH_ROOT . '/controllers/DiscoveryController.php';
require_once TH_ROOT . '/controllers/SeoController.php';
require_once TH_ROOT . '/controllers/ReportController.php';
require_once TH_ROOT . '/controllers/AdminController.php';

th_security_headers();

// ---------------------------------------------------------------- routes ----
th_get('/', 'home_index');
th_get('/pricing', 'subscription_pricing_page');
th_get('/privacy', 'home_privacy');
th_get('/terms', 'home_terms');
th_get('/contact', 'home_contact');
th_get('/health', 'home_health');
th_get('/robots.txt', 'seo_robots_txt');
th_get('/sitemap.xml', 'seo_sitemap_index');
th_get('/sitemap-static.xml', 'seo_sitemap_static');
th_get('/sitemap-profiles-([1-9][0-9]{0,4})\\.xml', 'seo_sitemap_profiles');

// Public handle discovery (Phase 7.1).
th_get('/search', 'discovery_page');
th_get('/api/handles/search', 'discovery_api');

// Authentication (Phase 2).
th_get('/register', 'auth_register_page');
th_post('/register', 'auth_register_submit');
th_get('/login', 'auth_login_page');
th_post('/login', 'auth_login_submit');
th_post('/logout', 'auth_logout_submit');

th_get('/forgot-password', 'auth_forgot_page');
th_post('/forgot-password', 'auth_forgot_submit');
th_get('/reset-password', 'auth_reset_page');
th_post('/reset-password', 'auth_reset_submit');

th_get('/verify-email', 'auth_verify_page');
th_post('/verify-email/resend', 'auth_verify_resend');

// Handle claiming (Phase 3.1).
th_get('/api/handle/check', 'handle_check_api');
th_get('/claim', 'handle_claim_page');
th_post('/claim', 'handle_claim_submit');

// Authenticated area.
th_get('/dashboard', 'dashboard_index');
th_get('/dashboard/profile', 'dashboard_profile');
th_get('/dashboard/handle', 'dashboard_handle');
th_get('/dashboard/account', 'dashboard_account');

// Profile editing (Phase 4).
th_post('/dashboard/profile', 'dashboard_profile_update');
th_post('/dashboard/profile/image', 'dashboard_profile_image_upload');
th_post('/dashboard/profile/image/remove', 'dashboard_profile_image_remove');

// Profile links manager (Phase 6.1).
th_get('/dashboard/links', 'dashboard_links');
th_post('/dashboard/links', 'dashboard_link_add');
th_post('/dashboard/links/update', 'dashboard_link_update');
th_post('/dashboard/links/delete', 'dashboard_link_delete');
th_post('/dashboard/links/toggle', 'dashboard_link_toggle');
th_post('/dashboard/links/move', 'dashboard_link_move');

// Profile customisation & sections (Phase 6.2 + Phase 14.2).
th_get('/dashboard/customize', 'dashboard_customize');
th_post('/dashboard/customize', 'dashboard_customize_update');
th_get('/dashboard/profile/customise', 'dashboard_customise');
th_post('/dashboard/profile/customise', 'dashboard_customise_save');
th_post('/dashboard/profile/customise/reset', 'dashboard_customise_reset');
th_post('/dashboard/profile/customise/sections/add', 'dashboard_section_add');
th_post('/dashboard/profile/customise/sections/update', 'dashboard_section_update');
th_post('/dashboard/profile/customise/sections/delete', 'dashboard_section_delete');
th_post('/dashboard/profile/customise/sections/toggle', 'dashboard_section_toggle');
th_post('/dashboard/profile/customise/sections/move', 'dashboard_section_move');

// Analytics (Phase 14.1).
th_get('/dashboard/analytics', 'analytics_dashboard');
th_post('/api/analytics/click', 'analytics_click_api');

// Subscription & Billing (Phase 13).
th_get('/dashboard/subscription', 'subscription_dashboard');
th_post('/dashboard/subscription/checkout', 'subscription_checkout_post');
th_get('/dashboard/subscription/callback', 'subscription_callback_get');
th_post('/dashboard/subscription/cancel', 'subscription_cancel_post');
th_post('/api/webhooks/payment/(paystack|flutterwave|stripe)', 'subscription_webhook_post');

// Public reporting (Phase 11.1).
th_get('/report', 'report_form');
th_get('/@([A-Za-z0-9_]{3,30})/report', 'report_form');
th_post('/report', 'report_submit_post');

// Administrator & moderation area (Phase 11.1).
th_get('/admin', 'admin_dashboard');
th_get('/admin/users', 'admin_users');
th_get('/admin/users/view', 'admin_user_view');
th_post('/admin/users/suspend', 'admin_user_suspend_post');
th_post('/admin/users/unsuspend', 'admin_user_unsuspend_post');
th_post('/admin/users/delete', 'admin_user_delete_post');
th_get('/admin/handles', 'admin_handles');
th_post('/admin/handles/reserve', 'admin_handle_reserve_post');
th_post('/admin/handles/protect', 'admin_handle_protect_post');
th_post('/admin/handles/release', 'admin_handle_release_post');
th_get('/admin/profiles', 'admin_profiles');
th_get('/admin/profiles/view', 'admin_profile_view');
th_post('/admin/profiles/moderate', 'admin_profile_moderate_post');
th_post('/admin/profiles/clear-field', 'admin_profile_clear_field_post');
th_post('/admin/profiles/remove-media', 'admin_profile_remove_media_post');
th_post('/admin/profiles/link-action', 'admin_profile_link_action_post');
th_get('/admin/reports', 'admin_reports');
th_get('/admin/reports/view', 'admin_report_view');
th_post('/admin/reports/update', 'admin_report_update_post');
th_get('/admin/subscriptions', 'admin_subscriptions');
th_get('/admin/subscriptions/view', 'admin_subscription_view');
th_post('/admin/subscriptions/status', 'admin_subscription_status_post');
th_get('/admin/logs', 'admin_logs');

// Uploaded images live outside the web root and are streamed from here.
th_get('/media/(avatars|covers)/([A-Za-z0-9_]+\\.(?:jpg|jpeg|png|gif|webp))', 'media_show');

// Public handle: /@username  (real data in Phase 5).
th_get('/@([A-Za-z0-9_]{3,30})', 'profile_show');

th_dispatch();
