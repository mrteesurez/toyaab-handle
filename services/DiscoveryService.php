<?php
/**
 * Reusable discovery logic. No request globals: future Toyaab Search adapters
 * can call the same service, rather than reimplementing visibility rules.
 */
declare(strict_types=1);

require_once TH_ROOT . '/models/Discovery.php';
require_once TH_ROOT . '/services/HandleService.php';
require_once TH_ROOT . '/services/ProfileService.php';

/** Strict prefix input: optional single @, case-insensitive, 3-30 characters. */
function discovery_query(mixed $input): array
{
    $invalid = ['status' => 'invalid', 'query' => '', 'message' => 'Enter 3–30 letters, numbers or underscores, starting with a letter.'];
    if (!is_string($input) || strlen($input) > 64) {
        return $invalid;
    }
    $query = trim($input);
    if ($query === '' || $query === '@') {
        return ['status' => 'empty', 'query' => '', 'message' => null];
    }
    if (str_starts_with($query, '@')) {
        $query = substr($query, 1);
    }
    if (preg_match('/\A[a-zA-Z][a-zA-Z0-9_]{2,29}\z/', $query) !== 1) {
        return $invalid;
    }

    return ['status' => 'ready', 'query' => strtolower($query), 'message' => null];
}

/** Only these six public identity fields leave the service. */
function discovery_result(array $row): array
{
    $username = (string) $row['username'];
    $handle = (string) ($row['username_display'] ?? '');
    if (strtolower($handle) !== $username) {
        $handle = $username;
    }
    $name = trim((string) ($row['display_name'] ?? ''));
    $name = $name === '' ? $handle : $name;
    $bio = trim((string) ($row['bio'] ?? ''));
    $bio = mb_strlen($bio) > 160 ? mb_substr($bio, 0, 160) . '…' : $bio;
    $avatar = $row['avatar_thumb_path'] ?? $row['avatar_path'] ?? null;
    // Discovery may encounter legacy data: only serve the existing media route.
    $avatarUrl = is_string($avatar)
        && preg_match('#\Aavatars/[A-Za-z0-9_]+\.(?:jpg|jpeg|png|gif|webp)\z#', $avatar) === 1
        ? th_upload_url($avatar)
        : null;

    return [
        'username' => $handle,
        'display_name' => $name,
        'bio' => $bio,
        'avatar_url' => $avatarUrl,
        // Existing app badge is email verification, NOT identity verification.
        'verification' => !empty($row['email_verified']) ? 'email_verified' : null,
        'profile_url' => th_handle_url($username),
    ];
}

/** Blank and invalid queries never run SQL, and no total/offset is exposed. */
function discovery_search(mixed $input): array
{
    $query = discovery_query($input);
    $response = array_merge($query, ['results' => []]);
    if ($query['status'] !== 'ready') {
        return $response;
    }

    try {
        $rows = discovery_public_rows($query['query'], th_reserved_handles());
        foreach ($rows as $row) {
            // Defensive legacy-data check; do not link malformed stored handles.
            if (!handle_is_valid((string) $row['username'])) {
                continue;
            }
            $response['results'][] = discovery_result($row);
        }
        $response['status'] = $response['results'] === [] ? 'no_results' : 'results';
    } catch (Throwable $exception) {
        // Do not log the query, personal fields, or connection credentials.
        th_log('Discovery query failed (' . get_class($exception) . ').', 'warning');
        $response['status'] = 'unavailable';
        $response['message'] = 'Handle search is temporarily unavailable. Please try again later.';
    }

    return $response;
}
