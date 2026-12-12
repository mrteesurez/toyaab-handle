<?php
/**
 * Application bootstrap.
 *
 * Every entry point (public/index.php, future api/*.php) includes this file.
 * It defines paths, loads configuration, wires error handling, starts a secure
 * session and makes the shared helpers available.
 */

declare(strict_types=1);

if (!defined('TH_ROOT')) {
    define('TH_ROOT', dirname(__DIR__));
}

require_once TH_ROOT . '/includes/errors.php';
require_once TH_ROOT . '/includes/helpers.php';

/** Global, read-only application config. */
$GLOBALS['th_config'] = require TH_ROOT . '/config/config.php';

th_register_error_handling((bool) th_config('app.debug'));

require_once TH_ROOT . '/includes/security.php';
require_once TH_ROOT . '/includes/session.php';
require_once TH_ROOT . '/includes/database.php';
require_once TH_ROOT . '/includes/ratelimit.php';
require_once TH_ROOT . '/includes/router.php';
require_once TH_ROOT . '/includes/view.php';

if (!defined('TH_STATELESS_REQUEST') || !TH_STATELESS_REQUEST) {
    th_session_start();
}
