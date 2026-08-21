<?php
/**
 * Authentication controller.
 *
 * Controllers only handle HTTP: CSRF, input, redirects and flash messages.
 * Every rule lives in services/AuthService.php.
 */

declare(strict_types=1);

require_once TH_ROOT . '/includes/auth.php';

/** Shared guard: the auth pages need a working database. */
function auth_requires_database(): bool
{
    if (th_db_configured()) {
        return false;
    }

    th_flash('error', 'The database is not configured yet. Import database/schema.sql and set DB_* in .env.');

    return true;
}

// ------------------------------------------------------------- register ----

function auth_register_page(): void
{
    th_require_guest();

    th_view('auth/register', [
        'title'       => 'Claim your handle - Toyaab Handle',
        'description' => 'Create a Toyaab Handle account and claim your @username.',
    ]);
    th_clear_old();
}

function auth_register_submit(): void
{
    th_require_guest();
    th_verify_csrf_or_fail();

    if (auth_requires_database()) {
        th_flash_input($_POST);
        th_redirect('/register');
    }

    $result = auth_register($_POST);

    if (!$result['ok']) {
        th_flash_errors($result['errors']);
        th_flash_input($_POST);
        th_flash('error', 'Please correct the highlighted fields.');
        th_redirect('/register');
    }

    if ($result['requires_verification']) {
        th_flash('success', 'Account created. Check your email for the verification link.');
        th_redirect('/verify-email');
    }

    $user = user_find((int) $result['user_id']);
    auth_start_session_for($user);
    th_flash('success', 'Welcome to Toyaab Handle.');
    th_redirect('/dashboard');
}

// ---------------------------------------------------------------- login ----

function auth_login_page(): void
{
    th_require_guest();

    th_view('auth/login', [
        'title'       => 'Sign in - Toyaab Handle',
        'description' => 'Sign in to manage your Toyaab Handle.',
    ]);
    th_clear_old();
}

function auth_login_submit(): void
{
    th_require_guest();
    th_verify_csrf_or_fail();

    if (auth_requires_database()) {
        th_redirect('/login');
    }

    $result = auth_login(
        (string) ($_POST['identifier'] ?? ''),
        (string) ($_POST['password'] ?? ''),
        !empty($_POST['remember'])
    );

    if (!$result['ok']) {
        th_flash_errors($result['errors']);
        th_flash_input($_POST);
        if (!empty($result['unverified'])) {
            th_redirect('/verify-email');
        }
        th_redirect('/login');
    }

    th_flash('success', 'Signed in.');
    th_redirect('/dashboard');
}

function auth_logout_submit(): void
{
    th_verify_csrf_or_fail();
    auth_logout();
    th_redirect('/');
}

// ------------------------------------------------------- password reset ----

function auth_forgot_page(): void
{
    th_require_guest();

    th_view('auth/forgot-password', [
        'title'       => 'Forgot password - Toyaab Handle',
        'description' => 'Request a password reset link for your Toyaab Handle account.',
    ]);
    th_clear_old();
}

function auth_forgot_submit(): void
{
    th_require_guest();
    th_verify_csrf_or_fail();

    if (!auth_requires_database()) {
        auth_send_password_reset((string) ($_POST['email'] ?? ''));
    }

    // Identical response whether or not the address exists (no enumeration).
    th_flash('success', 'If that email is registered, a reset link is on its way.');
    th_redirect('/forgot-password');
}

function auth_reset_page(): void
{
    th_require_guest();

    th_view('auth/reset-password', [
        'title'       => 'Choose a new password - Toyaab Handle',
        'description' => 'Set a new password for your Toyaab Handle account.',
        'token'       => th_clean($_GET['token'] ?? ''),
    ]);
    th_clear_old();
}

function auth_reset_submit(): void
{
    th_require_guest();
    th_verify_csrf_or_fail();

    $token = th_clean($_POST['token'] ?? '');

    if (auth_requires_database()) {
        th_redirect('/reset-password?token=' . urlencode($token));
    }

    $result = auth_reset_password(
        $token,
        (string) ($_POST['password'] ?? ''),
        (string) ($_POST['password_confirmation'] ?? '')
    );

    if (!$result['ok']) {
        th_flash_errors($result['errors']);
        th_flash('error', 'Please correct the highlighted fields.');
        th_redirect('/reset-password?token=' . urlencode($token));
    }

    th_flash('success', 'Your password has been updated. Please sign in.');
    th_redirect('/login');
}

// -------------------------------------------------- email verification -----

function auth_verify_page(): void
{
    $token = th_clean($_GET['token'] ?? '');

    if ($token !== '' && !auth_requires_database()) {
        $result = auth_verify_email($token);
        th_flash($result['ok'] ? 'success' : 'error', $result['message']);
        if ($result['ok']) {
            th_redirect('/login');
        }
    }

    th_view('auth/verify-email', [
        'title'       => 'Verify your email - Toyaab Handle',
        'description' => 'Confirm your email address to activate your Toyaab Handle.',
    ]);
}

function auth_verify_resend(): void
{
    th_verify_csrf_or_fail();

    if (!auth_requires_database()) {
        auth_resend_verification(strtolower(th_clean($_POST['email'] ?? '')));
    }

    th_flash('success', 'If that account still needs verification, a new link has been sent.');
    th_redirect('/verify-email');
}
