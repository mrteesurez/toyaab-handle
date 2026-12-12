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
require_once TH_ROOT . '/services/HandleService.php';

const TH_PASSWORD_MIN = 8;
const TH_PASSWORD_MAX = 256;

function auth_password_errors(string $password, string $confirm): array
{
    $errors = [];

    if (strlen($password) < TH_PASSWORD_MIN) {
        $errors['password'] = 'Password must be at least ' . TH_PASSWORD_MIN . ' characters.';
    } elseif (strlen($password) > TH_PASSWORD_MAX) {
        $errors['password'] = 'Password must be ' . TH_PASSWORD_MAX . ' characters or fewer.';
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
    $name     = th_clean(th_str($input['name'] ?? null));
    $email    = strtolower(th_clean(th_str($input['email'] ?? null)));
    $username = handle_normalize(th_str($input['username'] ?? null));
    $password = th_str($input['password'] ?? null);
    $confirm  = th_str($input['password_confirmation'] ?? null);
    $terms    = !empty($input['terms']);

    $errors = [];

    if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $errors['name'] = 'Please enter your name (2-100 characters).';
    }
    if (!th_is_valid_email($email) || mb_strlen($email) > 190) {
        $errors['email'] = 'Please enter a valid email address.';
    }
    if ($handleError = handle_format_error($username)) {
        $errors['username'] = $handleError;
    } elseif (handle_is_reserved($username)) {
        $errors['username'] = 'That handle is reserved by Toyaab.';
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

    if ($user !== null) {
        if ($requireVerification) {
            $token = token_issue('email_verification_tokens', $userId, (int) th_config('auth.verification_ttl_minutes', 1440));
            th_mail_verification($user, $token);
        } else {
            user_mark_email_verified($userId);
        }
    }

    return ['ok' => true, 'errors' => [], 'user_id' => $userId, 'requires_verification' => $requireVerification];
}

/** Attempt a login by email or handle. */
function auth_login(string $identifier, string $password, bool $remember): array
{
    $identifier  = th_clean($identifier);
    $maxAttempts = max(1, (int) th_config('auth.max_login_attempts', 5));
    $decay       = max(1, (int) th_config('auth.lockout_minutes', 15));

    if ($identifier === '' || $password === '') {
        return ['ok' => false, 'errors' => ['identifier' => 'Enter your email or handle and your password.']];
    }

    if (strlen($password) > TH_PASSWORD_MAX) {
        return ['ok' => false, 'errors' => ['identifier' => 'Those credentials do not match our records.']];
    }

    $counts = login_attempt_counts($identifier, $decay);
    if ($counts['identifier'] >= $maxAttempts || $counts['ip'] >= ($maxAttempts * 4)) {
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

    if ($user['status'] === 'deactivated') {
        login_attempt_record($identifier, false);

        return ['ok' => false, 'errors' => ['identifier' => 'This account has been deactivated.']];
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

/** Log a user in: rotate session + CSRF ids, bind password signature, optionally remember. */
function auth_start_session_for(array $user, bool $remember = false): void
{
    session_regenerate_id(true);           // session fixation protection
    $_SESSION['user_id']   = (int) $user['id'];
    $_SESSION['_created']  = time();
    $_SESSION['_auth_sig'] = hash('sha256', (string) ($user['password_hash'] ?? ''));
    th_csrf_rotate();
    user_touch_login((int) $user['id']);

    if ($remember) {
        $days   = max(1, (int) th_config('auth.remember_days', 30));
        $cookie = remember_issue((int) $user['id'], $days);
        th_set_cookie((string) th_config('auth.remember_cookie', 'th_remember'), $cookie, time() + ($days * 86400));
    }
}

function auth_logout(): void
{
    $cookieName = (string) th_config('auth.remember_cookie', 'th_remember');
    if (!empty($_COOKIE[$cookieName]) && is_string($_COOKIE[$cookieName])) {
        $parts = explode(':', $_COOKIE[$cookieName], 2);
        if (preg_match('/\A[a-f0-9]{32}\z/', $parts[0]) === 1) {
            remember_revoke($parts[0]);
        }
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
    if (preg_match('/\A[a-f0-9]{64}\z/', $token) !== 1) {
        return ['ok' => false, 'message' => 'This verification link is invalid or has expired.'];
    }

    $row = token_find_valid('email_verification_tokens', $token);
    if ($row === null) {
        return ['ok' => false, 'message' => 'This verification link is invalid or has expired.'];
    }

    $user = user_find((int) $row['user_id']);
    if ($user === null || $user['status'] === 'suspended' || $user['status'] === 'deactivated') {
        return ['ok' => false, 'message' => 'This verification link is invalid or has expired.'];
    }

    token_consume('email_verification_tokens', (int) $row['id']);
    user_mark_email_verified((int) $row['user_id']);

    return ['ok' => true, 'message' => 'Your email is verified. You can sign in now.'];
}

function auth_resend_verification(string $email): void
{
    $email = strtolower(th_clean($email));
    if (!th_is_valid_email($email)) {
        return;
    }

    $user = user_find_by_email($email);
    if ($user !== null && $user['email_verified_at'] === null && !in_array($user['status'], ['suspended', 'deactivated'], true)) {
        $token = token_issue('email_verification_tokens', (int) $user['id'], (int) th_config('auth.verification_ttl_minutes', 1440));
        th_mail_verification($user, $token);
    }
}

/** Always behaves identically so email addresses cannot be enumerated. */
function auth_send_password_reset(string $email): void
{
    $email = strtolower(th_clean($email));
    if (!th_is_valid_email($email)) {
        return;
    }

    $user = user_find_by_email($email);
    if ($user === null || in_array($user['status'], ['suspended', 'deactivated'], true)) {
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

    if (preg_match('/\A[a-f0-9]{64}\z/', $token) !== 1) {
        return ['ok' => false, 'errors' => ['token' => 'This reset link is invalid or has expired.']];
    }

    $row = token_find_valid('password_reset_tokens', $token);
    if ($row === null) {
        return ['ok' => false, 'errors' => ['token' => 'This reset link is invalid or has expired.']];
    }

    $userId = (int) $row['user_id'];
    $user   = user_find($userId);
    if ($user === null || in_array($user['status'], ['suspended', 'deactivated'], true)) {
        return ['ok' => false, 'errors' => ['token' => 'This reset link is invalid or has expired.']];
    }

    user_update_password($userId, $password);
    token_consume('password_reset_tokens', (int) $row['id']);
    token_invalidate_all('password_reset_tokens', $userId);
    remember_revoke_all($userId);          // active sessions on other devices also fail _auth_sig check

    return ['ok' => true, 'errors' => []];
}
