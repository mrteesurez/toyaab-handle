<?php
/**
 * Authenticated area.
 *
 * Phase 2 ships a minimal dashboard proving the session works; profile editing
 * arrives in Phase 4.
 */

declare(strict_types=1);

require_once TH_ROOT . '/includes/auth.php';

function dashboard_index(): void
{
    $user = th_require_auth();

    th_view('dashboard/index', [
        'title'       => 'Dashboard - Toyaab Handle',
        'description' => 'Manage your Toyaab Handle account.',
        'user'        => $user,
    ]);
}
