<?php
/**
 * Public handle route: /@username
 *
 * Phase 5.1 renders the real public identity page. Malformed, reserved and
 * unknown handles - and accounts that are suspended, deactivated or deleted -
 * all render the same 404 page so no profile information is ever exposed.
 * Visibility is honoured here: "private" profiles 404 for everyone, while
 * "unlisted" profiles stay reachable by direct URL but ask search engines not
 * to index them.
 */

declare(strict_types=1);

require_once TH_ROOT . '/services/HandleService.php';
require_once TH_ROOT . '/services/ProfileService.php';

function profile_show(string $username): void
{
    if (!handle_is_valid($username) || handle_is_reserved($username)) {
        th_not_found();

        return;
    }

    $record = profile_public_by_username($username);

    // Unknown handle, unavailable account, or a profile set to private.
    if ($record === null || ($record['visibility'] ?? 'public') === 'private') {
        th_not_found();

        return;
    }

    $view  = profile_public_view($record);
    $links = profile_public_links((int) $record['id']);

    $description = $view['bio'] !== null && $view['bio'] !== ''
        ? mb_substr((string) $view['bio'], 0, 160)
        : $view['display_name'] . ' (@' . $view['handle'] . ') on Toyaab Handle.';

    th_view('profile/public', [
        'title'       => $view['display_name'] . ' (@' . $view['handle'] . ') - Toyaab Handle',
        'description' => $description,
        'canonical'   => $view['handle_url'],
        'robots'      => $view['unlisted'] ? 'noindex, nofollow' : null,
        'og_image'    => $view['cover_url'] ?? $view['avatar_url'],
        'view'        => $view,
        'social'      => $links['social'],
        'custom'      => $links['custom'],
    ]);
}
