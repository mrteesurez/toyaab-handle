<?php
/**
 * Toyaab Handle - front controller.
 *
 * All web traffic enters here (see .htaccess). It boots the application,
 * registers routes and dispatches the current request.
 */

declare(strict_types=1);

define('TH_ROOT', dirname(__DIR__));

require_once TH_ROOT . '/includes/bootstrap.php';
require_once TH_ROOT . '/controllers/HomeController.php';
require_once TH_ROOT . '/controllers/AuthController.php';
require_once TH_ROOT . '/controllers/ProfileController.php';

th_security_headers();

// ---------------------------------------------------------------- routes ----
th_get('/', 'home_index');
th_get('/health', 'home_health');

// Authentication placeholders (implemented in Phase 2).
th_get('/login', 'auth_login_page');
th_get('/register', 'auth_register_page');

// Public handle: /@username  (implemented in Phase 5).
th_get('/@([A-Za-z0-9_]{3,30})', 'profile_show');

th_dispatch();
