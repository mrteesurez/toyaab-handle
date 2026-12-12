<?php
/**
 * Crawler directives and XML sitemap architecture (Phase 10.1).
 *
 *   GET /robots.txt
 *   GET /sitemap.xml                 Sitemap index
 *   GET /sitemap-static.xml          Core public site URLs
 *   GET /sitemap-profiles-{page}.xml Paginated indexable public profiles
 */

declare(strict_types=1);

require_once TH_ROOT . '/models/Profile.php';
require_once TH_ROOT . '/services/HandleService.php';

const TH_SITEMAP_PAGE_SIZE = 1000;

function seo_xml_escape(string $value): string
{
    return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function seo_robots_txt(): void
{
    if (!headers_sent()) {
        header_remove('Pragma');
        header_remove('Expires');
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: public, max-age=86400');
        header('X-Content-Type-Options: nosniff');
    }

    $sitemapUrl = th_url('/sitemap.xml');

    echo "User-agent: *\n"
        . "Allow: /\n"
        . "Disallow: /dashboard\n"
        . "Disallow: /admin\n"
        . "Disallow: /report\n"
        . "Disallow: /claim\n"
        . "Disallow: /login\n"
        . "Disallow: /register\n"
        . "Disallow: /forgot-password\n"
        . "Disallow: /reset-password\n"
        . "Disallow: /verify-email\n"
        . "Disallow: /logout\n"
        . "Disallow: /search\n"
        . "Disallow: /api/\n"
        . "Disallow: /health\n"
        . "Disallow: /downloads/\n"
        . "\n"
        . 'Sitemap: ' . $sitemapUrl . "\n";
}

function seo_sitemap_headers(): void
{
    if (!headers_sent()) {
        header_remove('Pragma');
        header_remove('Expires');
        header('Content-Type: application/xml; charset=utf-8');
        header('Cache-Control: public, max-age=3600, stale-while-revalidate=300');
        header('X-Content-Type-Options: nosniff');
    }
}

function seo_sitemap_index(): void
{
    seo_sitemap_headers();

    $profilePages = 0;
    if (th_db_configured()) {
        try {
            $total        = profile_sitemap_count(th_reserved_handles());
            $profilePages = $total > 0 ? (int) ceil($total / TH_SITEMAP_PAGE_SIZE) : 0;
        } catch (Throwable $e) {
            th_log('Sitemap index query failed (' . get_class($e) . ').', 'warning');
        }
    }

    echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
    echo "<sitemapindex xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
    echo "  <sitemap>\n";
    echo '    <loc>' . seo_xml_escape(th_url('/sitemap-static.xml')) . "</loc>\n";
    echo "  </sitemap>\n";

    for ($page = 1; $page <= $profilePages; $page++) {
        echo "  <sitemap>\n";
        echo '    <loc>' . seo_xml_escape(th_url('/sitemap-profiles-' . $page . '.xml')) . "</loc>\n";
        echo "  </sitemap>\n";
    }

    echo "</sitemapindex>\n";
}

function seo_sitemap_static(): void
{
    seo_sitemap_headers();

    $staticPages = [
        ['/', '1.0', 'weekly'],
        ['/pricing', '0.9', 'weekly'],
        ['/privacy', '0.4', 'monthly'],
        ['/terms', '0.4', 'monthly'],
        ['/contact', '0.5', 'monthly'],
    ];

    echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
    echo "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
    foreach ($staticPages as [$path, $priority, $freq]) {
        echo "  <url>\n";
        echo '    <loc>' . seo_xml_escape(th_url($path)) . "</loc>\n";
        echo '    <changefreq>' . $freq . "</changefreq>\n";
        echo '    <priority>' . $priority . "</priority>\n";
        echo "  </url>\n";
    }
    echo "</urlset>\n";
}

function seo_sitemap_profiles(string $pageStr): void
{
    $page = (int) $pageStr;
    if ($page < 1 || $page > 10000) {
        th_not_found();

        return;
    }

    $rows = [];
    if (th_db_configured()) {
        try {
            $offset = ($page - 1) * TH_SITEMAP_PAGE_SIZE;
            $rows   = profile_sitemap_page(TH_SITEMAP_PAGE_SIZE, $offset, th_reserved_handles());
        } catch (Throwable $e) {
            th_log('Sitemap profile query failed (' . get_class($e) . ').', 'warning');
        }
    }

    if ($page > 1 && $rows === []) {
        th_not_found();

        return;
    }

    seo_sitemap_headers();

    echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
    echo "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";

    foreach ($rows as $row) {
        $username = strtolower((string) ($row['username'] ?? ''));
        if (!handle_is_valid($username) || handle_is_reserved($username)) {
            continue;
        }

        echo "  <url>\n";
        echo '    <loc>' . seo_xml_escape(th_handle_url($username)) . "</loc>\n";
        if (!empty($row['updated_at'])) {
            $ts = strtotime((string) $row['updated_at']);
            if ($ts !== false) {
                echo '    <lastmod>' . gmdate('c', $ts) . "</lastmod>\n";
            }
        }
        echo "    <changefreq>weekly</changefreq>\n";
        echo "    <priority>0.8</priority>\n";
        echo "  </url>\n";
    }

    echo "</urlset>\n";
}
