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
$apiPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if ($apiPath === '/api/v1' || str_starts_with($apiPath, '/api/v1/')) {
    require TH_ROOT . '/api/v1.php';
    exit;
}

require_once TH_ROOT . '/includes/bootstrap.php';
require_once TH_ROOT . '/includes/auth.php';
require_once TH_ROOT . '/controllers/HomeController.php';
require_once TH_ROOT . '/controllers/AuthController.php';
require_once TH_ROOT . '/controllers/DashboardController.php';
require_once TH_ROOT . '/controllers/ProfileController.php';
require_once TH_ROOT . '/controllers/HandleController.php';
require_once TH_ROOT . '/controllers/MediaController.php';
require_once TH_ROOT . '/controllers/DiscoveryController.php';

th_security_headers();

// ---------------------------------------------------------------- routes ----
th_get('/', 'home_index');
th_get('/health', 'home_health');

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

// Profile customization (Phase 6.2).
th_get('/dashboard/customize', 'dashboard_customize');
th_post('/dashboard/customize', 'dashboard_customize_update');

// Uploaded images live outside the web root and are streamed from here.
th_get('/media/(avatars|covers)/([A-Za-z0-9_]+\\.(?:jpg|jpeg|png|gif|webp))', 'media_show');

// Public handle: /@username  (real data in Phase 5).
th_get('/@([A-Za-z0-9_]{3,30})', 'profile_show');

th_dispatch();
