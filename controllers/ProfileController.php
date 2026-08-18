<?php
/**
 * Public handle route: /@username
 *
 * PHASE 1 only validates the handle format and renders a placeholder page.
 * Real profile data lands in PHASE 4/5.
 */

declare(strict_types=1);

function profile_show(string $username): void
{
    if (!th_is_valid_username($username)) {
        th_not_found();

        return;
    }

    th_view('profile/public', [
        'title'       => '@' . $username . ' - Toyaab Handle',
        'description' => 'The Toyaab Handle profile page for @' . $username . '.',
        'username'    => $username,
    ]);
}
