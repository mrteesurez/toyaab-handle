<?php
/**
 * Profile domain logic: validation, saving, social links, completion scoring.
 *
 * Nothing here touches the request directly - controllers pass plain arrays in
 * so the same rules can later be reused by the REST API.
 */

declare(strict_types=1);

require_once TH_ROOT . '/models/Profile.php';
require_once TH_ROOT . '/includes/upload.php';

/**
 * Supported social platforms.
 * key => [label, url prefix hint, placeholder]
 */
function profile_platforms(): array
{
    return [
        'facebook' => ['Facebook',  'https://facebook.com/yourname'],
        'x'        => ['X (Twitter)', 'https://x.com/yourname'],
        'instagram'=> ['Instagram', 'https://instagram.com/yourname'],
        'linkedin' => ['LinkedIn',  'https://linkedin.com/in/yourname'],
        'github'   => ['GitHub',    'https://github.com/yourname'],
        'youtube'  => ['YouTube',   'https://youtube.com/@yourname'],
        'tiktok'   => ['TikTok',    'https://tiktok.com/@yourname'],
        'whatsapp' => ['WhatsApp',  'https://wa.me/2348000000000'],
        'custom'   => ['Custom link', 'https://yoursite.com'],
    ];
}

function profile_visibilities(): array
{
    return [
        'public'   => 'Public - anyone can find and open your profile',
        'unlisted' => 'Unlisted - reachable by direct link, hidden from Toyaab Search',
    ];
}

// ----------------------------------------------------------- validation -----

/** Normalise a user supplied URL, or return null when it is unusable. */
function profile_normalize_url(?string $value): ?string
{
    $value = th_clean($value);
    if ($value === '') {
        return null;
    }

    if (!preg_match('#^https?://#i', $value)) {
        $value = 'https://' . ltrim($value, '/');
    }

    if (!filter_var($value, FILTER_VALIDATE_URL) || mb_strlen($value) > 500) {
        return null;
    }

    $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
    if (!in_array($scheme, ['http', 'https'], true)) {
        return null;
    }

    return $value;
}

/**
 * Validate the profile details form.
 *
 * @param array<string,mixed> $input
 * @return array{data:array<string,mixed>, errors:array<string,string>}
 */
function profile_validate_details(array $input): array
{
    $errors = [];

    $displayName = th_clean((string) ($input['display_name'] ?? ''));
    $headline    = th_clean((string) ($input['headline'] ?? ''));
    $pronouns    = th_clean((string) ($input['pronouns'] ?? ''));
    $title       = th_clean((string) ($input['professional_title'] ?? ''));
    $bio         = trim((string) ($input['bio'] ?? ''));
    $location    = th_clean((string) ($input['location'] ?? ''));
    $website     = (string) ($input['website_url'] ?? '');
    $email       = strtolower(th_clean((string) ($input['public_email'] ?? '')));
    $phone       = th_clean((string) ($input['public_phone'] ?? ''));

    if ($displayName !== '' && mb_strlen($displayName) > 100) {
        $errors['display_name'] = 'Please keep the display name under 100 characters.';
    }
    if ($headline !== '' && mb_strlen($headline) > 160) {
        $errors['headline'] = 'Please keep the headline under 160 characters.';
    }
    if ($pronouns !== '' && mb_strlen($pronouns) > 40) {
        $errors['pronouns'] = 'Please keep pronouns under 40 characters.';
    }
    if ($title !== '' && mb_strlen($title) > 120) {
        $errors['professional_title'] = 'Please keep the title under 120 characters.';
    }
    if (mb_strlen($bio) > 1000) {
        $errors['bio'] = 'Please keep your bio under 1000 characters.';
    }
    if ($location !== '' && mb_strlen($location) > 120) {
        $errors['location'] = 'Please keep the location under 120 characters.';
    }

    $websiteUrl = null;
    if (th_clean($website) !== '') {
        $websiteUrl = profile_normalize_url($website);
        if ($websiteUrl === null) {
            $errors['website_url'] = 'That website address does not look valid.';
        }
    }

    if ($email !== '' && !th_is_valid_email($email)) {
        $errors['public_email'] = 'That email address does not look valid.';
    }
    if ($phone !== '' && !preg_match('/^[0-9+()\-.\s]{6,40}$/', $phone)) {
        $errors['public_phone'] = 'That phone number does not look valid.';
    }

    $visibility = (string) ($input['visibility'] ?? 'public');
    if (!array_key_exists($visibility, profile_visibilities())) {
        $visibility = 'public';
    }

    return [
        'errors' => $errors,
        'data'   => [
            'display_name'       => $displayName !== '' ? $displayName : null,
            'headline'           => $headline !== '' ? $headline : null,
            'pronouns'           => $pronouns !== '' ? $pronouns : null,
            'professional_title' => $title !== '' ? $title : null,
            'bio'                => $bio !== '' ? $bio : null,
            'location'           => $location !== '' ? $location : null,
            'website_url'        => $websiteUrl,
            'public_email'       => $email !== '' ? $email : null,
            'public_phone'       => $phone !== '' ? $phone : null,
            'show_email'         => !empty($input['show_email']) && $email !== '' ? 1 : 0,
            'show_phone'         => !empty($input['show_phone']) && $phone !== '' ? 1 : 0,
            'visibility'         => $visibility,
            'is_indexable'       => $visibility === 'public' && !empty($input['is_indexable']) ? 1 : 0,
        ],
    ];
}

/**
 * Validate the social links form.
 *
 * @param array<string,string> $urls  platform key => url (blank clears it)
 * @return array{links:array<string,array{label:string,url:string}>, remove:array<int,string>, errors:array<string,string>}
 */
function profile_validate_links(array $urls, array $labels = []): array
{
    $links  = [];
    $remove = [];
    $errors = [];
    foreach (profile_platforms() as $key => [$label]) {
        $raw = th_clean((string) ($urls[$key] ?? ''));
        if ($raw === '') {
            $remove[] = $key;
            continue;
        }

        $url = profile_normalize_url($raw);
        if ($url === null) {
            $errors['link_' . $key] = 'That ' . $label . ' link does not look valid.';
            continue;
        }

        $customLabel = th_clean((string) ($labels[$key] ?? ''));
        $links[$key] = [
            'label' => $customLabel !== '' ? mb_substr($customLabel, 0, 80) : $label,
            'url'   => $url,
        ];
    }

    return ['links' => $links, 'remove' => $remove, 'errors' => $errors];
}

// --------------------------------------------------------------- saving -----

/** Persist validated details and refresh the stored completion score. */
function profile_save_details(array $user, array $profile, array $data): void
{
    profile_update((int) $profile['id'], $data);
    profile_refresh_completion($user, (int) $profile['id']);
}

/** Persist validated social links. */
function profile_save_links(array $user, array $profile, array $links, array $remove): void
{
    $profileId = (int) $profile['id'];
    $position  = 0;
    foreach ($links as $platform => $link) {
        profile_link_save($profileId, $platform, $link['label'], $link['url'], $position++);
    }
    foreach ($remove as $platform) {
        profile_link_delete($profileId, $platform);
    }

    profile_refresh_completion($user, $profileId);
}

/** Handle an avatar / cover upload end to end. Returns an error message or null. */
function profile_save_image(array $user, array $profile, array $file, string $kind): ?string
{
    $result = th_store_image($file, $kind);
    if (empty($result['ok'])) {
        return (string) ($result['error'] ?? 'The image could not be uploaded.');
    }

    // Remove the previous files only after the new one is safely stored.
    $oldPath  = $kind === 'cover' ? ($profile['cover_path'] ?? null) : ($profile['avatar_path'] ?? null);
    $oldThumb = $kind === 'cover' ? ($profile['cover_thumb_path'] ?? null) : ($profile['avatar_thumb_path'] ?? null);

    profile_update_image((int) $profile['id'], $kind, $result['path'], $result['thumb'] ?? null);

    th_delete_upload($oldPath);
    th_delete_upload($oldThumb);

    profile_refresh_completion($user, (int) $profile['id']);

    return null;
}

function profile_remove_image(array $user, array $profile, string $kind): void
{
    $path  = $kind === 'cover' ? ($profile['cover_path'] ?? null) : ($profile['avatar_path'] ?? null);
    $thumb = $kind === 'cover' ? ($profile['cover_thumb_path'] ?? null) : ($profile['avatar_thumb_path'] ?? null);

    profile_update_image((int) $profile['id'], $kind, null, null);
    th_delete_upload($path);
    th_delete_upload($thumb);

    profile_refresh_completion($user, (int) $profile['id']);
}

function profile_refresh_completion(array $user, int $profileId): void
{
    $fresh      = profile_find($profileId);
    $completion = profile_completion($user, $fresh, profile_link_count($profileId));
    profile_store_completion($profileId, (int) $completion['percent']);
}

// ----------------------------------------------------------- completion -----

/**
 * Build the completion checklist for a user.
 *
 * @return array{percent:int, done:int, total:int, items:array<int, array{key:string,label:string,done:bool,href:string}>}
 */
function profile_completion(array $user, ?array $profile, int $linkCount = 0): array
{
    $profile ??= [];
    $filled = static fn (string $key): bool => trim((string) ($profile[$key] ?? '')) !== '';

    $items = [
        ['key' => 'account',      'label' => 'Create your account',          'done' => true,                              'href' => '/dashboard'],
        ['key' => 'handle',       'label' => 'Claim your Toyaab Handle',     'done' => !empty($user['username']),         'href' => '/claim'],
        ['key' => 'email',        'label' => 'Verify your email address',    'done' => !empty($user['email_verified_at']),'href' => '/verify-email'],
        ['key' => 'display_name', 'label' => 'Add a display name',           'done' => $filled('display_name'),           'href' => '/dashboard/profile'],
        ['key' => 'headline',     'label' => 'Add a short headline',         'done' => $filled('headline'),               'href' => '/dashboard/profile'],
        ['key' => 'bio',          'label' => 'Write your bio',               'done' => $filled('bio'),                    'href' => '/dashboard/profile'],
        ['key' => 'avatar',       'label' => 'Upload a profile picture',     'done' => $filled('avatar_path'),            'href' => '/dashboard/profile'],
        ['key' => 'cover',        'label' => 'Add a cover image',            'done' => $filled('cover_path'),             'href' => '/dashboard/profile'],
        ['key' => 'location',     'label' => 'Say where you are based',      'done' => $filled('location'),               'href' => '/dashboard/profile'],
        ['key' => 'links',        'label' => 'Add at least one link',        'done' => $linkCount > 0,                    'href' => '/dashboard/profile'],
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

/** Best available avatar URL (optimised copy first), or null for initials. */
function profile_avatar_url(?array $profile): ?string
{
    $profile ??= [];

    return th_upload_url($profile['avatar_thumb_path'] ?? $profile['avatar_path'] ?? null);
}

function profile_cover_url(?array $profile): ?string
{
    $profile ??= [];

    return th_upload_url($profile['cover_thumb_path'] ?? $profile['cover_path'] ?? null);
}

// ------------------------------------------------------- public profile -----

/**
 * Split a profile's stored links into social platforms and custom links for
 * the public page. Each entry carries a pre-computed host for display.
 *
 * @return array{social:array<int,array{platform:string,label:string,url:string,host:string}>,
 *               custom:array<int,array{platform:string,label:string,url:string,host:string}>}
 */
function profile_public_links(int $profileId): array
{
    $social = [];
    $custom = [];

    foreach (profile_links($profileId) as $link) {
        $url = (string) ($link['url'] ?? '');
        if ($url === '') {
            continue;
        }

        $entry = [
            'platform' => (string) ($link['icon'] ?? ''),
            'label'    => (string) ($link['label'] ?? ''),
            'url'      => $url,
            'host'     => profile_link_host($url),
        ];

        if ($entry['platform'] === 'custom') {
            $custom[] = $entry;
        } else {
            $social[] = $entry;
        }
    }

    return ['social' => $social, 'custom' => $custom];
}

/** Bare host of a link URL, for compact display on the public profile. */
function profile_link_host(string $url): string
{
    $host = (string) parse_url($url, PHP_URL_HOST);

    return preg_replace('/^www\./i', '', $host) ?? $host;
}

/**
 * Shape the data the public profile view needs. Private fields (email, phone)
 * are only included when their visibility switch is on, and unlisted profiles
 * are flagged so search engines are asked not to index them.
 *
 * @return array<string,mixed>
 */
function profile_public_view(array $record): array
{
    $displayName = trim((string) ($record['display_name'] ?? ''));
    if ($displayName === '') {
        $displayName = (string) $record['account_name'];
    }

    $handle = (string) ($record['username_display'] ?? $record['username']);

    return [
        'handle'       => $handle,
        'handle_url'   => th_handle_url($handle),
        'display_name' => $displayName,
        'initials'     => profile_initials($displayName),
        'verified'     => !empty($record['email_verified_at']),
        'pronouns'     => $record['pronouns'] ?? null,
        'title'        => $record['professional_title'] ?? null,
        'headline'     => $record['headline'] ?? null,
        'bio'          => $record['bio'] ?? null,
        'location'     => $record['location'] ?? null,
        'website'      => $record['website_url'] ?? null,
        'email'        => !empty($record['show_email']) ? ($record['public_email'] ?? null) : null,
        'phone'        => !empty($record['show_phone']) ? ($record['public_phone'] ?? null) : null,
        'avatar_url'   => profile_avatar_url($record),
        'cover_url'    => profile_cover_url($record),
        'unlisted'     => ($record['visibility'] ?? 'public') === 'unlisted',
    ];
}
