<?php
/**
 * Public handle route: /@username
 *
 * Phase 3.1 rejects malformed and reserved handles here so the platform's own
 * words can never render a profile page. Real profile data lands in Phase 5.
 */

declare(strict_types=1);

require_once TH_ROOT . '/services/HandleService.php';

function profile_show(string $username): void
{
    if (!handle_is_valid($username) || handle_is_reserved($username)) {
        th_not_found();

        return;
    }

    $display = handle_display_normalize($username);

    th_view('profile/public', [
        'title'       => '@' . $display . ' - Toyaab Handle',
        'description' => 'The Toyaab Handle profile page for @' . $display . '.',
        'username'    => $display,
    ]);
}
