<?php
/**
 * Profile presentation logic: completion scoring and display helpers.
 *
 * Completion is deliberately simple and transparent - each checklist item is
 * worth the same weight, so the dashboard can explain exactly what is missing.
 */

declare(strict_types=1);

require_once TH_ROOT . '/models/Profile.php';

/**
 * Build the completion checklist for a user.
 *
 * @return array{percent:int, done:int, total:int, items:array<int, array{key:string,label:string,done:bool,href:string}>}
 */
function profile_completion(array $user, ?array $profile, int $linkCount = 0): array
{
    $profile ??= [];

    $items = [
        [
            'key'   => 'account',
            'label' => 'Create your account',
            'done'  => true,
            'href'  => '/dashboard',
        ],
        [
            'key'   => 'handle',
            'label' => 'Claim your Toyaab Handle',
            'done'  => !empty($user['username']),
            'href'  => '/claim',
        ],
        [
            'key'   => 'email',
            'label' => 'Verify your email address',
            'done'  => !empty($user['email_verified_at']),
            'href'  => '/verify-email',
        ],
        [
            'key'   => 'display_name',
            'label' => 'Add a display name',
            'done'  => trim((string) ($profile['display_name'] ?? '')) !== '',
            'href'  => '/dashboard/profile',
        ],
        [
            'key'   => 'headline',
            'label' => 'Add a short headline',
            'done'  => trim((string) ($profile['headline'] ?? '')) !== '',
            'href'  => '/dashboard/profile',
        ],
        [
            'key'   => 'bio',
            'label' => 'Write your bio',
            'done'  => trim((string) ($profile['bio'] ?? '')) !== '',
            'href'  => '/dashboard/profile',
        ],
        [
            'key'   => 'avatar',
            'label' => 'Upload a profile picture',
            'done'  => trim((string) ($profile['avatar_path'] ?? '')) !== '',
            'href'  => '/dashboard/profile',
        ],
        [
            'key'   => 'links',
            'label' => 'Add at least one link',
            'done'  => $linkCount > 0,
            'href'  => '/dashboard/profile',
        ],
    ];

    $total = count($items);
    $done  = 0;
    foreach ($items as $item) {
        if ($item['done']) {
            $done++;
        }
    }

    return [
        'percent' => (int) round(($done / $total) * 100),
        'done'    => $done,
        'total'   => $total,
        'items'   => $items,
    ];
}

/** Name shown at the top of the dashboard and on the public profile. */
function profile_display_name(array $user, ?array $profile): string
{
    $name = trim((string) ($profile['display_name'] ?? ''));

    return $name !== '' ? $name : (string) $user['name'];
}

/** Up to two initials for the avatar placeholder (no image request needed). */
function profile_initials(string $name): string
{
    $parts    = preg_split('/\s+/', trim($name)) ?: [];
    $initials = '';
    foreach ($parts as $part) {
        if ($part === '') {
            continue;
        }
        $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        if (mb_strlen($initials) === 2) {
            break;
        }
    }

    return $initials !== '' ? $initials : '@';
}
