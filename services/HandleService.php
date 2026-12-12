<?php
/**
 * Handle (username) claiming rules - Phase 3.1.
 *
 * Everything about what a handle may look like, whether it is free and how it
 * is claimed lives here. Controllers, the JSON endpoint and the registration
 * flow all call these functions so the rules can never drift apart.
 *
 * Status vocabulary returned by handle_status():
 *   invalid      - the string breaks a formatting rule
 *   reserved     - valid, but the platform keeps it
 *   unavailable  - valid, but another account already claimed it
 *   available    - valid and free to claim
 */

declare(strict_types=1);

require_once TH_ROOT . '/models/User.php';

const TH_HANDLE_MIN = 3;
const TH_HANDLE_MAX = 30;

/**
 * Normalize user input into the stored form: no "@", no spaces, lowercase.
 * The casing the user typed is kept separately in users.username_display.
 */
function handle_normalize(string $input): string
{
    return strtolower(handle_display_normalize($input));
}

/** Normalization that preserves the user's preferred capitalization. */
function handle_display_normalize(string $input): string
{
    $value = th_clean($input);
    $value = preg_replace('/\s+/u', '', $value) ?? '';

    return ltrim($value, '@');
}

/** Clear in-request reserved handle cache (called after admin reserve/release mutations). */
function handle_clear_reserved_cache(): void
{
    unset($GLOBALS['th_reserved_handles_cache'], $GLOBALS['th_reserved_handles_db_cache']);
}

/** Database-managed reserved/protected handles keyed by lowercase handle. */
function handle_db_reserved_map(): array
{
    if (isset($GLOBALS['th_reserved_handles_db_cache']) && is_array($GLOBALS['th_reserved_handles_db_cache'])) {
        return $GLOBALS['th_reserved_handles_db_cache'];
    }

    if (!th_db_configured()) {
        return $GLOBALS['th_reserved_handles_db_cache'] = [];
    }

    try {
        $rows = th_fetch_all('SELECT handle, is_protected, reason FROM reserved_handles');
        $map  = [];
        foreach ($rows as $row) {
            $h = strtolower(trim((string) ($row['handle'] ?? '')));
            if ($h !== '') {
                $map[$h] = [
                    'handle'       => $h,
                    'is_protected' => !empty($row['is_protected']),
                    'reason'       => $row['reason'] ?? null,
                ];
            }
        }

        return $GLOBALS['th_reserved_handles_db_cache'] = $map;
    } catch (Throwable $e) {
        return $GLOBALS['th_reserved_handles_db_cache'] = [];
    }
}

/** Static config + env reserved handles (without DB). */
function th_config_reserved_handles(): array
{
    $list = require TH_ROOT . '/config/reserved_handles.php';
    $list = array_merge($list, (array) th_config('handle.extra_reserved', []));
    $list = array_map(static fn ($h) => strtolower(trim((string) $h)), $list);

    return array_values(array_unique(array_filter($list)));
}

/** The full list of handles nobody may claim (config + env + DB reserved_handles). */
function th_reserved_handles(): array
{
    if (isset($GLOBALS['th_reserved_handles_cache']) && is_array($GLOBALS['th_reserved_handles_cache'])) {
        return $GLOBALS['th_reserved_handles_cache'];
    }

    $list = array_merge(th_config_reserved_handles(), array_keys(handle_db_reserved_map()));

    return $GLOBALS['th_reserved_handles_cache'] = array_values(array_unique(array_filter($list)));
}

function handle_is_reserved(string $handle): bool
{
    return in_array(handle_normalize($handle), th_reserved_handles(), true);
}

/**
 * Format validation. Returns null when the handle is well formed, otherwise a
 * human readable reason.
 */
function handle_format_error(string $input): ?string
{
    $raw    = handle_display_normalize($input);
    $handle = strtolower($raw);

    if ($handle === '') {
        return 'Enter a handle.';
    }
    if (preg_match('/\s/u', th_clean($input)) === 1) {
        return 'Handles cannot contain spaces.';
    }
    if (strlen($handle) < TH_HANDLE_MIN) {
        return 'Handles must be at least ' . TH_HANDLE_MIN . ' characters.';
    }
    if (strlen($handle) > TH_HANDLE_MAX) {
        return 'Handles can be at most ' . TH_HANDLE_MAX . ' characters.';
    }
    if (!preg_match('/^[a-z0-9_]+$/', $handle)) {
        return 'Only letters, numbers and underscores are allowed.';
    }
    if (!preg_match('/^[a-z]/', $handle)) {
        return 'Handles must start with a letter.';
    }
    if (str_ends_with($handle, '_')) {
        return 'Handles cannot end with an underscore.';
    }
    if (str_contains($handle, '__')) {
        return 'Handles cannot contain two underscores in a row.';
    }
    return null;
}

/** Shorthand used by the registration flow and the router. */
function handle_is_valid(string $input): bool
{
    return handle_format_error($input) === null;
}

/**
 * Full availability answer for a candidate handle.
 * Never throws: when the database is unreachable it reports status "unknown".
 */
function handle_status(string $input): array
{
    $display = handle_display_normalize($input);
    $handle  = strtolower($display);

    $result = [
        'input'     => $input,
        'handle'    => $handle,
        'display'   => $display,
        'url'       => $handle === '' ? null : th_handle_url($handle),
        'valid'     => false,
        'available' => false,
        'reserved'  => false,
        'status'    => 'invalid',
        'message'   => '',
    ];

    if ($error = handle_format_error($input)) {
        $result['message'] = $error;

        return $result;
    }

    $result['valid'] = true;

    if (handle_is_reserved($handle)) {
        return array_merge($result, [
            'reserved' => true,
            'status'   => 'reserved',
            'message'  => 'That handle is reserved by Toyaab.',
        ]);
    }

    if (!th_db_configured()) {
        return array_merge($result, [
            'status'  => 'unknown',
            'message' => 'Availability cannot be checked right now.',
        ]);
    }

    if (user_username_exists($handle)) {
        return array_merge($result, [
            'status'  => 'unavailable',
            'message' => '@' . $display . ' is already taken.',
        ]);
    }

    return array_merge($result, [
        'available' => true,
        'status'    => 'available',
        'message'   => '@' . $display . ' is available.',
    ]);
}

/**
 * Claim a handle for a user that does not have one yet.
 *
 * The pre-check is a courtesy for the user; the database UNIQUE index on
 * users.username is the real protection, so a duplicate-key error from a
 * concurrent claim is translated into a normal "already taken" error.
 */
function handle_claim(array $user, string $input): array
{
    if (!empty($user['username'])) {
        return ['ok' => false, 'errors' => ['username' => 'Your account already has a handle.']];
    }

    $display = handle_display_normalize($input);
    $handle  = strtolower($display);
    $status  = handle_status($input);

    if ($status['status'] === 'unknown') {
        return ['ok' => false, 'errors' => ['username' => 'The service is temporarily unavailable. Try again shortly.']];
    }
    if (!$status['available']) {
        return ['ok' => false, 'errors' => ['username' => $status['message']]];
    }

    if (!user_claim_username((int) $user['id'], $handle, $display)) {
        return ['ok' => false, 'errors' => ['username' => '@' . $display . ' was just claimed by someone else.']];
    }

    return ['ok' => true, 'errors' => [], 'handle' => $handle, 'display' => $display];
}
