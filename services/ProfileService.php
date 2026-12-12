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
require_once TH_ROOT . '/services/CustomisationService.php';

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
        // Free-form links live in their own manager (Phase 6.1), not here.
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

/** Protocols that must never be stored or rendered as a profile link. */
const TH_BLOCKED_URL_SCHEMES = [
    'javascript', 'data', 'vbscript', 'file', 'about', 'blob', 'jar',
    'ftp', 'php', 'chrome', 'chrome-extension', 'intent', 'ms-msdt',
];

/**
 * Normalise a user supplied URL, or return null when it is unusable.
 *
 * Only http and https survive. Anything that looks like a script or data
 * protocol is rejected outright - before any prefixing happens - so tricks
 * such as "JaVaScript:alert(1)", "java\nscript:..." or "data:text/html,..."
 * cannot slip through and become a clickable link on a public profile.
 */
function profile_normalize_url(?string $value): ?string
{
    // Strip control characters (including embedded newlines/tabs) first.
    $value = th_clean($value);
    $value = trim(str_replace(["\u{200B}", "\u{FEFF}"], '', $value));
    if ($value === '') {
        return null;
    }

    // Any scheme-looking prefix is checked against the block list.
    if (preg_match('#^\s*([a-z][a-z0-9+.\-]*)\s*:#i', $value, $m)) {
        $scheme = strtolower($m[1]);
        if (in_array($scheme, TH_BLOCKED_URL_SCHEMES, true)) {
            return null;
        }
        if (!in_array($scheme, ['http', 'https'], true) && !preg_match('#^[a-z0-9.\-]+:\d+#i', $value)) {
            return null;
        }
    }

    if (!preg_match('#^https?://#i', $value)) {
        $value = 'https://' . ltrim($value, '/');
    }

    if (mb_strlen($value) > 500 || !filter_var($value, FILTER_VALIDATE_URL)) {
        return null;
    }

    $parts  = parse_url($value);
    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    $host   = (string) ($parts['host'] ?? '');

    if (!in_array($scheme, ['http', 'https'], true) || isset($parts['user']) || isset($parts['pass'])) {
        return null;
    }
    // A real, dotted host (or localhost) - rejects "https://javascript:alert(1)".
    if ($host === '' || (!str_contains($host, '.') && strtolower($host) !== 'localhost')) {
        return null;
    }
    if (!preg_match('/^[a-z0-9.\-_\x{00a1}-\x{ffff}]+$/iu', $host)) {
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

    $displayName = th_clean(th_str($input['display_name'] ?? null));
    $headline    = th_clean(th_str($input['headline'] ?? null));
    $pronouns    = th_clean(th_str($input['pronouns'] ?? null));
    $title       = th_clean(th_str($input['professional_title'] ?? null));
    $bio         = trim(th_str($input['bio'] ?? null));
    $location    = th_clean(th_str($input['location'] ?? null));
    $website     = th_str($input['website_url'] ?? null);
    $email       = strtolower(th_clean(th_str($input['public_email'] ?? null)));
    $phone       = th_clean(th_str($input['public_phone'] ?? null));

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

    $visibility = th_str($input['visibility'] ?? null, 'public');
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
        $raw = th_clean(th_str($urls[$key] ?? null));
        if ($raw === '') {
            $remove[] = $key;
            continue;
        }

        $url = profile_normalize_url($raw);
        if ($url === null) {
            $errors['link_' . $key] = 'That ' . $label . ' link does not look valid.';
            continue;
        }

        $customLabel = th_clean(th_str($labels[$key] ?? null));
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
        ['key' => 'links',        'label' => 'Add at least one link',        'done' => $linkCount > 0,                    'href' => '/dashboard/links'],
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

    foreach (profile_visible_links($profileId) as $link) {
        $url = (string) ($link['url'] ?? '');
        // Re-check the stored value: a link is only rendered when it still
        // passes today's safety rules, so nothing unsafe can survive in data.
        if ($url === '' || profile_normalize_url($url) === null) {
            continue;
        }

        $isSocial = !empty($link['is_social']);

        $entry = [
            'id'       => (int) ($link['id'] ?? 0),
            'platform' => (string) ($link['icon'] ?? ''),
            'label'    => (string) ($link['label'] ?? ''),
            'url'      => $url,
            'host'     => profile_link_host($url),
            'glyph'    => profile_link_glyph((string) ($link['icon'] ?? '')),
        ];

        if ($isSocial) {
            $social[] = $entry;
        } else {
            $custom[] = $entry;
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

    $handle       = (string) ($record['username_display'] ?? $record['username']);
    $canonicalRaw = strtolower((string) ($record['username'] ?? $handle));
    $resolved     = customisation_resolve_for_profile($record);

    return [
        'handle'        => $handle,
        'handle_url'    => th_handle_url($handle),
        'canonical_url' => th_handle_url($canonicalRaw),
        'display_name'  => $displayName,
        'initials'      => profile_initials($displayName),
        'verified'      => !empty($record['email_verified_at']),
        'pronouns'      => $record['pronouns'] ?? null,
        'title'         => $record['professional_title'] ?? null,
        'headline'      => $record['headline'] ?? null,
        'bio'           => $record['bio'] ?? null,
        'location'      => $record['location'] ?? null,
        'website'       => !empty($record['website_url']) ? profile_normalize_url((string) $record['website_url']) : null,
        'email'         => !empty($record['show_email']) ? ($record['public_email'] ?? null) : null,
        'phone'         => !empty($record['show_phone']) ? ($record['public_phone'] ?? null) : null,
        'avatar_url'    => profile_avatar_url($record),
        'cover_url'     => profile_cover_url($record),
        'unlisted'      => ($record['visibility'] ?? 'public') === 'unlisted',
        'indexable'     => ($record['visibility'] ?? 'public') === 'public' && !empty($record['is_indexable']),
        'updated_at'    => $record['profile_updated_at'] ?? $record['updated_at'] ?? null,
        // Phase 6.2 & Phase 14.2: whitelisted classes + strictly #RRGGBB-validated variables.
        'appearance'    => $resolved['appearance'],
        'customisation' => $resolved['customisation'],
        'style_class'   => $resolved['style_class'],
        'style_inline'  => $resolved['style_inline'],
    ];
}

/**
 * Build search-engine & social-sharing metadata strictly from public identity fields.
 * Never includes private profile fields or hidden contact info.
 *
 * @return array<string,mixed>
 */
function profile_seo_metadata(array $view, array $links): array
{
    $handle       = strtolower((string) $view['handle']);
    $displayName  = (string) $view['display_name'];
    $canonicalUrl = (string) ($view['canonical_url'] ?? th_handle_url($handle));
    $headline     = trim((string) ($view['headline'] ?? ''));
    $titleField   = trim((string) ($view['title'] ?? ''));
    $location     = trim((string) ($view['location'] ?? ''));
    $bio          = trim((string) ($view['bio'] ?? ''));

    // Optimal concise <title> (preferring Display Name (@handle) - Toyaab Handle).
    $baseTitle = $displayName . ' (@' . $view['handle'] . ')';
    $title     = mb_strlen($baseTitle) <= 44
        ? $baseTitle . ' - Toyaab Handle'
        : th_truncate($baseTitle, 60);

    // Build compelling meta description strictly from public fields (120-160 chars target).
    $summaryParts = array_values(array_filter([
        $bio !== '' ? $bio : ($headline !== '' ? $headline : $titleField),
        ($bio === '' && $location !== '') ? 'Based in ' . $location . '.' : '',
    ]));
    $rawDesc = $summaryParts !== []
        ? implode(' ', $summaryParts)
        : $displayName . ' (@' . $view['handle'] . ') — view public bio, website, and verified links on Toyaab Handle.';
    $description = th_truncate($rawDesc, 160);

    $ogImage    = $view['cover_url'] ?? $view['avatar_url'];
    $ogImageAlt = null;
    if ($view['cover_url'] !== null) {
        $ogImageAlt = $displayName . ' (@' . $view['handle'] . ') profile cover image';
    } elseif ($view['avatar_url'] !== null) {
        $ogImageAlt = $displayName . ' (@' . $view['handle'] . ') profile photo';
    }

    $unlisted = !empty($view['unlisted']);
    $jsonLd   = null;

    if (!$unlisted) {
        $sameAs = [];
        if (!empty($view['website'])) {
            $sameAs[] = (string) $view['website'];
        }
        foreach (array_merge($links['social'] ?? [], $links['custom'] ?? []) as $item) {
            if (!empty($item['url'])) {
                $sameAs[] = (string) $item['url'];
            }
        }
        $sameAs = array_values(array_unique(array_slice($sameAs, 0, 20)));

        $person = [
            '@type'         => 'Person',
            'name'          => $displayName,
            'alternateName' => '@' . $handle,
            'identifier'    => $handle,
            'url'           => $canonicalUrl,
            'description'   => $description,
        ];
        if (!empty($view['avatar_url'])) {
            $person['image'] = (string) $view['avatar_url'];
        }
        if ($titleField !== '') {
            $person['jobTitle'] = $titleField;
        }
        if ($location !== '') {
            $person['homeLocation'] = [
                '@type' => 'Place',
                'name'  => $location,
            ];
        }
        if ($sameAs !== []) {
            $person['sameAs'] = $sameAs;
        }

        $jsonLd = [
            '@context'   => 'https://schema.org',
            '@type'      => 'ProfilePage',
            'url'        => $canonicalUrl,
            'name'       => $title,
            'mainEntity' => $person,
        ];
        if (!empty($view['updated_at'])) {
            $ts = strtotime((string) $view['updated_at']);
            if ($ts !== false) {
                $jsonLd['dateModified'] = gmdate('c', $ts);
            }
        }
    }

    return [
        'title'            => $title,
        'description'      => $description,
        'canonical'        => $canonicalUrl,
        'robots'           => $unlisted ? 'noindex, nofollow' : null,
        'og_type'          => 'profile',
        'profile_username' => $unlisted ? null : $handle,
        'og_image'         => $ogImage,
        'og_image_alt'     => $ogImageAlt,
        'twitter_card'     => $view['cover_url'] !== null ? 'summary_large_image' : 'summary',
        'json_ld'          => $jsonLd,
    ];
}

// ------------------------------------------------- profile links manager -----

/**
 * Icon keys a user can pick for a link. Text glyphs only - no icon font and no
 * images, so the manager and the public profile stay fast on slow connections.
 *
 * @return array<string,array{0:string,1:string}> key => [label, glyph]
 */
function profile_link_icons(): array
{
    return [
        'link'      => ['Link',      '&#128279;'],
        'website'   => ['Website',   '&#127760;'],
        'store'     => ['Store',     '&#128717;'],
        'business'  => ['Business',  '&#128188;'],
        'portfolio' => ['Portfolio', '&#127912;'],
        'document'  => ['Document',  '&#128196;'],
        'video'     => ['Video',     '&#9654;'],
        'music'     => ['Music',     '&#9835;'],
        'chat'      => ['Chat',      '&#128172;'],
        'phone'     => ['Phone',     '&#128222;'],
        'email'     => ['Email',     '&#9993;'],
        'calendar'  => ['Calendar',  '&#128197;'],
    ];
}

/** HTML entity glyph for an icon key (already safe to print unescaped). */
function profile_link_glyph(?string $icon): string
{
    $icons = profile_link_icons();
    $key   = (string) $icon;

    return $icons[$key][1] ?? $icons['link'][1];
}

function profile_link_icon_is_valid(?string $icon): bool
{
    return $icon !== null && $icon !== '' && isset(profile_link_icons()[$icon]);
}

/**
 * Validate one add/edit link submission.
 *
 * @param array<string,mixed> $input
 * @return array{0:array<string,string>,1:array{label:string,url:string,icon:string,is_visible:bool}}
 */
function profile_validate_link(array $input): array
{
    $errors = [];

    $label = th_clean(th_str($input['label'] ?? null));
    $url   = profile_normalize_url(th_str($input['url'] ?? null));
    $icon  = th_clean(th_str($input['icon'] ?? null, 'link'));

    if ($label === '') {
        $errors['label'] = 'Give the link a title, for example "My Store".';
    } elseif (mb_strlen($label) > 80) {
        $errors['label'] = 'Keep the title to 80 characters or fewer.';
    }

    if ($url === null) {
        $errors['url'] = 'Enter a valid web address starting with https:// or http://.';
    }

    if (!profile_link_icon_is_valid($icon)) {
        $icon = 'link';
    }

    return [$errors, [
        'label'      => mb_substr($label, 0, 80),
        'url'        => (string) $url,
        'icon'       => $icon,
        'is_visible' => !empty($input['is_visible']),
    ]];
}

/**
 * Apply an explicit order (array of link ids) to a profile's user links.
 * Ids that do not belong to the profile are ignored.
 *
 * @param array<int,mixed> $orderedIds
 */
function profile_links_reorder(int $profileId, array $orderedIds): void
{
    $owned = [];
    foreach (profile_custom_links($profileId) as $link) {
        $owned[(int) $link['id']] = true;
    }

    $position = 0;
    $seen     = [];
    foreach ($orderedIds as $rawId) {
        $id = (int) $rawId;
        if ($id <= 0 || !isset($owned[$id]) || isset($seen[$id])) {
            continue;
        }
        $seen[$id] = true;
        profile_link_set_position($id, $profileId, $position++);
    }

    // Anything not listed keeps a stable spot at the end.
    foreach (array_keys($owned) as $id) {
        if (!isset($seen[$id])) {
            profile_link_set_position($id, $profileId, $position++);
        }
    }
}

/**
 * Move one link one step up or down by swapping it with its neighbour.
 * $direction is 'up' or 'down'.
 */
function profile_link_move(int $profileId, int $linkId, string $direction): bool
{
    $links = profile_custom_links($profileId);
    $ids   = array_map(static fn (array $l): int => (int) $l['id'], $links);
    $index = array_search($linkId, $ids, true);

    if ($index === false) {
        return false;
    }

    $target = $direction === 'up' ? $index - 1 : $index + 1;
    if ($target < 0 || $target >= count($ids)) {
        return false;
    }

    [$ids[$index], $ids[$target]] = [$ids[$target], $ids[$index]];
    profile_links_reorder($profileId, $ids);

    return true;
}

// -------------------------------------- Phase 6.2: profile customization ----
//
// Customization is deliberately a short list of presets. Users pick a key and
// nothing else: no colour pickers, no custom CSS, no HTML. Every key below is
// validated against these whitelists before it is stored, and the public page
// only ever turns a key into a predefined CSS class. That keeps the styling
// system safe, consistent and cheap to render on slow connections.

/** @return array<string,array{0:string,1:string}> key => [name, description] */
function profile_themes(): array
{
    return [
        'default'      => ['Toyaab Default', 'The familiar Toyaab look - warm, friendly and readable.'],
        'clean'        => ['Clean',          'Plenty of white space and quiet typography.'],
        'professional' => ['Professional',   'Calm navy tones for work and business profiles.'],
        'creator'      => ['Creator',        'Bolder accents for artists, makers and personalities.'],
        'dark'         => ['Dark',           'Low-light palette that is easy on the eyes.'],
    ];
}

/**
 * The remaining style presets.
 *
 * @return array<string,array{label:string,options:array<string,string>,default:string}>
 */
function profile_style_options(): array
{
    return [
        'background_style' => [
            'label'   => 'Background style',
            'default' => 'plain',
            'options' => [
                'plain'    => 'Plain',
                'soft'     => 'Soft tint',
                'gradient' => 'Gradient',
                'dots'     => 'Subtle pattern',
            ],
        ],
        'button_style' => [
            'label'   => 'Button style',
            'default' => 'rounded',
            'options' => [
                'rounded' => 'Rounded',
                'pill'    => 'Pill',
                'square'  => 'Square',
                'outline' => 'Outline',
            ],
        ],
        'text_align' => [
            'label'   => 'Text alignment',
            'default' => 'left',
            'options' => [
                'left'   => 'Left aligned',
                'center' => 'Centered',
            ],
        ],
        'avatar_shape' => [
            'label'   => 'Profile image shape',
            'default' => 'circle',
            'options' => [
                'circle'  => 'Circle',
                'rounded' => 'Rounded square',
                'square'  => 'Square',
            ],
        ],
        'card_style' => [
            'label'   => 'Link card style',
            'default' => 'flat',
            'options' => [
                'flat'     => 'Flat',
                'outline'  => 'Outlined',
                'elevated' => 'Elevated',
            ],
        ],
    ];
}

/**
 * Validate a customization submission. Unknown or missing values silently fall
 * back to the preset default, so a tampered form can never store a stray class.
 *
 * @param array<string,mixed> $input
 * @return array<string,string>
 */
function profile_validate_appearance(array $input): array
{
    $theme = th_clean(th_str($input['theme'] ?? null, 'default'));
    if (!isset(profile_themes()[$theme])) {
        $theme = 'default';
    }

    $data = ['theme' => $theme];

    foreach (profile_style_options() as $column => $spec) {
        $value = th_clean(th_str($input[$column] ?? null));
        $data[$column] = isset($spec['options'][$value]) ? $value : $spec['default'];
    }

    return $data;
}

/** The stored (or default) preset keys for a profile. @return array<string,string> */
function profile_appearance(?array $profile): array
{
    $profile ??= [];
    $theme     = (string) ($profile['theme'] ?? 'default');
    $values    = ['theme' => isset(profile_themes()[$theme]) ? $theme : 'default'];

    foreach (profile_style_options() as $column => $spec) {
        $value           = (string) ($profile[$column] ?? '');
        $values[$column] = isset($spec['options'][$value]) ? $value : $spec['default'];
    }

    return $values;
}

/** Predefined CSS classes for a profile's presets - never raw user input. */
function profile_appearance_classes(?array $profile): string
{
    $a = profile_appearance($profile);

    return implode(' ', [
        'theme-' . $a['theme'],
        'bg-' . $a['background_style'],
        'btns-' . $a['button_style'],
        'align-' . $a['text_align'],
        'avatar-' . $a['avatar_shape'],
        'cards-' . $a['card_style'],
    ]);
}
