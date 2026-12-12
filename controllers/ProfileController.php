<?php
/**
 * Public handle route: /@username
 *
 * Phase 10.1 adds full SEO metadata (Open Graph, Twitter/X, canonical URL,
 * Schema.org ProfilePage JSON-LD), HTTP cache validation for anonymous visits,
 * 404 for unknown/private/inactive handles, and 410 Gone for permanently
 * deleted public profiles without leaking private or personal information.
 */

declare(strict_types=1);

require_once TH_ROOT . '/services/HandleService.php';
require_once TH_ROOT . '/services/ProfileService.php';
require_once TH_ROOT . '/services/AnalyticsService.php';

function profile_show(string $username): void
{
    if (!handle_is_valid($username) || handle_is_reserved($username)) {
        th_not_found();

        return;
    }

    $lookup = profile_lookup_public_or_gone($username);

    if ($lookup['state'] === 'gone') {
        th_gone();

        return;
    }

    $record = $lookup['record'];
    if ($record === null) {
        th_not_found();

        return;
    }

    $view     = profile_public_view($record);
    $links    = profile_public_links((int) $record['id']);
    $sections = customisation_public_sections((int) $record['id'], (int) ($record['user_id'] ?? 0));
    $seo      = profile_seo_metadata($view, $links);

    if ($view['unlisted'] && !headers_sent()) {
        header('X-Robots-Tag: noindex, nofollow');
    }

    // Cache public profiles for anonymous visitors (no active auth cookie/session).
    $isAnonymous = !function_exists('th_auth_user') || th_auth_user() === null;
    if ($isAnonymous && !$view['unlisted']) {
        $lastMod = !empty($view['updated_at']) ? strtotime((string) $view['updated_at']) : false;
        $etag    = '"' . substr(hash('sha256', implode('|', [
            $view['canonical_url'],
            (string) ($view['updated_at'] ?? ''),
            $view['style_class'] ?? '',
            $view['style_inline'] ?? '',
            (string) count($links['social']),
            (string) count($links['custom']),
            (string) count($sections),
        ])), 0, 24) . '"';

        if (th_public_cache_headers(300, $etag, $lastMod !== false ? $lastMod : null)) {
            return;
        }
    }

    try {
        analytics_record_profile_view($record);
    } catch (Throwable $e) {
        // Analytics storage outages or pending migrations must never block public profile views.
    }

    th_view('profile/public', [
        'title'                => $seo['title'],
        'description'          => $seo['description'],
        'canonical'            => $seo['canonical'],
        'robots'               => $seo['robots'],
        'og_type'              => $seo['og_type'],
        'profile_username'     => $seo['profile_username'],
        'og_image'             => $seo['og_image'],
        'og_image_alt'         => $seo['og_image_alt'],
        'twitter_card'         => $seo['twitter_card'],
        'json_ld'              => $seo['json_ld'],
        'profile_theme_styles' => true,
        'view'                 => $view,
        'social'               => $links['social'],
        'custom'               => $links['custom'],
        'sections'             => $sections,
    ]);
}
