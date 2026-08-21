<?php
/**
 * Authentication business logic.
 *
 * Controllers only validate/transport; every rule about accounts lives here.
 * Each function returns ['ok' => bool, 'errors' => [field => message], ...].
 */

declare(strict_types=1);

require_once TH_ROOT . '/models/User.php';
require_once TH_ROOT . '/models/Token.php';
require_once TH_ROOT . '/models/LoginAttempt.php';
require_once TH_ROOT . '/services/MailService.php';

const TH_PASSWORD_MIN = 8;

function auth_password_errors(string $password, string $confirm): array
{
    $errors = [];

    if (strlen($password) < TH_PASSWORD_MIN) {
        $errors['password'] = 'Password must be at least ' . TH_PASSWORD_MIN . ' characters.';
    } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $errors['password'] = 'Password must contain at least one letter and one number.';
    } elseif ($password !== $confirm) {
        $errors['password_confirmation'] = 'The two passwords do not match.';
    }

    return $errors;
}

/** Register a new account. Returns ok + user id, or field errors. */
function auth_register(array $input): array
{
    $name     = th_clean($input['name'] ?? '');
    $email    = strtolower(th_clean($input['email'] ?? ''));
    $username = strtolower(ltrim(th_clean($input['username'] ?? ''), '@'));
    $password = (string) ($input['password'] ?? '');
    $confirm  = (string) ($input['password_confirmation'] ?? '');
    $terms    = !empty($input['terms']);

    $errors = [];

    if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $errors['name'] = 'Please enter your name (2-100 characters).';
    }
    if (!th_is_valid_email($email) || mb_strlen($email) > 190) {
        $errors['email'] = 'Please enter a valid email address.';
    }
    if (!th_is_valid_username($username)) {
        $errors['username'] = 'Handles are 3-30 characters, start with a letter, and use letters, numbers or underscore.';
    } elseif (in_array($username, th_reserved_handles(), true)) {
        $errors['username'] = 'That handle is reserved.';
    }
    if (!$terms) {
        $errors['terms'] = 'You must accept the terms to continue.';
    }

    $errors += auth_password_errors($password, $confirm);

    if ($errors === []) {
        if (user_email_exists($email)) {
            $errors['email'] = 'An account with this email already exists.';
        }
        if (user_username_exists($username)) {
            $errors['username'] = 'That handle is already taken.';
        }
    }

    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }

    $requireVerification = (bool) th_config('auth.require_email_verification', true);
    $userId = user_create($name, $email, $username, $password, $requireVerification ? 'pending' : 'active');
    $user   = user_find($userId);

    if ($requireVerification) {
        $token = token_issue('email_verification_tokens', $userId, (int) th_config('auth.verification_ttl_minutes', 1440));
        th_mail_verification($user, $token);
    } else {
        user_mark_email_verified($userId);
    }

    return ['ok' => true, 'errors' => [], 'user_id' => $userId, 'requires_verification' => $requireVerification];
}

/** Attempt a login by email or handle. */
function auth_login(string $identifier, string $password, bool $remember): array
{
    $identifier = th_clean($identifier);
    $maxAttempts = (int) th_config('auth.max_login_attempts', 5);
    $decay       = (int) th_config('auth.lockout_minutes', 15);

    if ($identifier === '' || $password === '') {
        return ['ok' => false, 'errors' => ['identifier' => 'Enter your email or handle and your password.']];
    }

    if (login_attempt_failures($identifier, $decay) >= $maxAttempts) {
        return ['ok' => false, 'errors' => ['identifier' => "Too many failed attempts. Try again in {$decay} minutes."]];
    }

    $user = user_find_by_identifier($identifier);

    // Same generic message whether the account exists or the password is wrong.
    if ($user === null || !th_verify_password($password, $user['password_hash'])) {
        login_attempt_record($identifier, false);

        return ['ok' => false, 'errors' => ['identifier' => 'Those credentials do not match our records.']];
    }

    if ($user['status'] === 'suspended') {
        login_attempt_record($identifier, false);

        return ['ok' => false, 'errors' => ['identifier' => 'This account has been suspended.']];
    }

    if (th_config('auth.require_email_verification', true) && $user['email_verified_at'] === null) {
        login_attempt_record($identifier, false);

        return ['ok' => false, 'errors' => ['identifier' => 'Please verify your email address before signing in.'], 'unverified' => true];
    }

    login_attempt_record($identifier, true);
    login_attempt_clear($identifier);
    auth_start_session_for($user, $remember);

    return ['ok' => true, 'errors' => [], 'user_id' => (int) $user['id']];
}

/** Log a user in: rotate the session id, store the id, optionally remember. */
function auth_start_session_for(array $user, bool $remember = false): void
{
    session_regenerate_id(true);           // session fixation protection
    $_SESSION['user_id']  = (int) $user['id'];
    $_SESSION['_created'] = time();
    user_touch_login((int) $user['id']);

    if ($remember) {
        $days   = (int) th_config('auth.remember_days', 30);
        $cookie = remember_issue((int) $user['id'], $days);
        th_set_cookie(th_config('auth.remember_cookie', 'th_remember'), $cookie, time() + ($days * 86400));
    }
}

function auth_logout(): void
{
    $cookieName = (string) th_config('auth.remember_cookie', 'th_remember');
    if (!empty($_COOKIE[$cookieName])) {
        $parts = explode(':', (string) $_COOKIE[$cookieName], 2);
        remember_revoke($parts[0]);
        th_set_cookie($cookieName, '', time() - 3600);
    }

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool) $params['secure'], true);
    }
    session_destroy();
}

/** Verify an email token. */
function auth_verify_email(string $token): array
{
    $row = token_find_valid('email_verification_tokens', $token);
    if ($row === null) {
        return ['ok' => false, 'message' => 'This verification link is invalid or has expired.'];
    }

    token_consume('email_verification_tokens', (int) $row['id']);
    user_mark_email_verified((int) $row['user_id']);

    return ['ok' => true, 'message' => 'Your email is verified. You can sign in now.'];
}

function auth_resend_verification(string $email): void
{
    $user = user_find_by_email($email);
    if ($user !== null && $user['email_verified_at'] === null) {
        $token = token_issue('email_verification_tokens', (int) $user['id'], (int) th_config('auth.verification_ttl_minutes', 1440));
        th_mail_verification($user, $token);
    }
}

/** Always behaves identically so email addresses cannot be enumerated. */
function auth_send_password_reset(string $email): void
{
    $user = user_find_by_email(th_clean($email));
    if ($user === null) {
        return;
    }

    $token = token_issue('password_reset_tokens', (int) $user['id'], (int) th_config('auth.reset_ttl_minutes', 60));
    th_mail_password_reset($user, $token);
}

function auth_reset_password(string $token, string $password, string $confirm): array
{
    $errors = auth_password_errors($password, $confirm);
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }

    $row = token_find_valid('password_reset_tokens', $token);
    if ($row === null) {
        return ['ok' => false, 'errors' => ['token' => 'This reset link is invalid or has expired.']];
    }

    $userId = (int) $row['user_id'];
    user_update_password($userId, $password);
    token_consume('password_reset_tokens', (int) $row['id']);
    token_invalidate_all('password_reset_tokens', $userId);
    remember_revoke_all($userId);          // every other device is signed out

    return ['ok' => true, 'errors' => []];
}

/** Handles the application reserves for itself. */
function th_reserved_handles(): array
{
    return [
        'admin', 'administrator', 'api', 'app', 'assets', 'blog', 'dashboard', 'help',
        'handle', 'login', 'logout', 'register', 'root', 'search', 'settings', 'support',
        'system', 'toyaab', 'user', 'users', 'www',
    ];
}
