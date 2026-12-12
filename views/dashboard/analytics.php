<?php
/**
 * Authenticated Profile Visitor Analytics Dashboard (/dashboard/analytics - Phase 14.1).
 *
 * Strictly server-gated to Pro and Business plans via `advanced_analytics`.
 * Shows real zero/empty states when traffic is absent and never fabricates data.
 */

$hasAnalytics = !empty($hasAnalytics) && !empty($analytics['allowed']);
$rangeSpec    = $rangeSpec ?? ['range' => '30d', 'start' => '', 'end' => '', 'label' => 'Last 30 days', 'error' => null];
$activeRange  = (string) ($rangeSpec['range'] ?? '30d');
$planName     = (string) ($plan['name'] ?? 'Personal');
$summary      = $analytics['summary'] ?? ['total_views' => 0, 'views_today' => 0, 'views_7d' => 0, 'views_30d' => 0, 'views_90d' => 0, 'total_clicks' => 0];
$rangeTotals  = $analytics['range_totals'] ?? ['views' => 0, 'unique_visitors' => 0, 'link_clicks' => 0, 'ctr' => null];
$series       = $analytics['series'] ?? [];
$sources      = $analytics['sources'] ?? [];
$devices      = $analytics['devices'] ?? [];
$topLinks     = $analytics['top_links'] ?? [];

$profileVisibility = strtolower((string) ($profile['visibility'] ?? 'public'));
$modStatus         = strtolower((string) ($profile['moderation_status'] ?? 'approved'));
$profileNotice     = null;
if (empty($handle)) {
    $profileNotice = 'Claim your unique @username first so visitors can open your public profile and start generating insights.';
} elseif (in_array($modStatus, ['hidden', 'removed'], true)) {
    $profileNotice = 'Your public profile is currently hidden by moderation, so public views and clicks are paused.';
} elseif ($profileVisibility === 'private') {
    $profileNotice = 'Your profile visibility is set to Private. Switch to Public or Unlisted when you are ready for visitors.';
}

// Compute SVG geometry server-side for crisp zero-dependency rendering.
$svgWidth   = 720;
$svgHeight  = 240;
$padLeft    = 46;
$padRight   = 18;
$padTop     = 18;
$padBottom  = 34;
$plotW      = $svgWidth - $padLeft - $padRight;
$plotH      = $svgHeight - $padTop - $padBottom;

$seriesCount  = count($series);
$maxVal       = 0;
$hasAnySeries = false;
foreach ($series as $pt) {
    $v = (int) ($pt['views'] ?? 0);
    $c = (int) ($pt['clicks'] ?? 0);
    if ($v > 0 || $c > 0) {
        $hasAnySeries = true;
    }
    if ($v > $maxVal) {
        $maxVal = $v;
    }
    if ($c > $maxVal) {
        $maxVal = $c;
    }
}
$yMax = max(4, (int) ceil($maxVal * 1.15));
if ($yMax % 2 !== 0) {
    $yMax++;
}
$yMid = (int) ($yMax / 2);

$viewPoints  = [];
$clickPoints = [];
$plotNodes   = [];

if ($seriesCount > 0) {
    foreach ($series as $idx => $pt) {
        $x = $seriesCount === 1
            ? $padLeft + ($plotW / 2)
            : $padLeft + (($idx / ($seriesCount - 1)) * $plotW);
        $v  = (int) ($pt['views'] ?? 0);
        $c  = (int) ($pt['clicks'] ?? 0);
        $yV = $padTop + $plotH - (($v / $yMax) * $plotH);
        $yC = $padTop + $plotH - (($c / $yMax) * $plotH);

        $viewPoints[]  = round($x, 1) . ',' . round($yV, 1);
        $clickPoints[] = round($x, 1) . ',' . round($yC, 1);

        $plotNodes[] = [
            'idx'    => $idx,
            'x'      => round($x, 1),
            'yV'     => round($yV, 1),
            'yC'     => round($yC, 1),
            'date'   => (string) ($pt['date'] ?? ''),
            'short'  => (string) ($pt['short_label'] ?? ''),
            'views'  => $v,
            'unique' => (int) ($pt['unique_visitors'] ?? 0),
            'clicks' => $c,
        ];
    }
}

$areaPath = '';
if ($plotNodes !== []) {
    $firstX   = $plotNodes[0]['x'];
    $lastX    = $plotNodes[count($plotNodes) - 1]['x'];
    $bottomY  = $padTop + $plotH;
    $areaPath = 'M ' . $firstX . ' ' . $bottomY . ' L ' . implode(' L ', $viewPoints) . ' L ' . $lastX . ' ' . $bottomY . ' Z';
}
?>
<section class="dash dash-analytics">
    <?php require th_config('paths.views') . '/partials/flash.php'; ?>

    <header class="dash-head analytics-head-row">
        <div class="dash-head">
            <?php if (!empty($avatarUrl)): ?>
                <img class="avatar avatar-sm avatar-img" src="<?= e($avatarUrl) ?>" alt="Your profile photo">
            <?php else: ?>
                <div class="avatar avatar-sm" aria-hidden="true"><?= e($initials) ?></div>
            <?php endif; ?>
            <div>
                <h1 class="dash-title">Visitor analytics</h1>
                <p class="muted dash-sub">
                    <?= !empty($handle) ? '@' . e((string) $handle) . ' · ' : '' ?>Privacy-first profile views, link clicks, sources, and devices
                </p>
            </div>
        </div>
        <?php if (!empty($handleUrl)): ?>
            <a class="analytics-profile-pill" href="<?= e((string) $handleUrl) ?>" target="_blank" rel="noopener">
                View public profile &rarr;
            </a>
        <?php endif; ?>
    </header>

    <?php require th_config('paths.views') . '/dashboard/partials/nav.php'; ?>

    <?php if (!$hasAnalytics): ?>
        <section class="dash-card analytics-upgrade-card">
            <p class="analytics-upgrade-eyebrow">Pro &amp; Business Feature</p>
            <h2>Unlock privacy-first Profile Visitor Analytics</h2>
            <p>
                Your account is currently on the <strong><?= e($planName) ?></strong> plan.
                Upgrade to <strong>Pro ($2.99/mo)</strong> or <strong>Business ($7.99/mo)</strong> to view real visitor activity on your public Toyaab Handle page without invasive cookies or tracking scripts.
            </p>
            <ul class="analytics-upgrade-list">
                <li><strong>Profile views &amp; trends:</strong> All-time totals plus Today, 7-day, 30-day, 90-day, and custom date breakdowns.</li>
                <li><strong>Estimated unique visitors:</strong> Daily rotating privacy-safe hashes—zero cookies, zero third-party trackers, zero raw IP logs.</li>
                <li><strong>Link click attribution:</strong> Discover which social profiles and custom links get the most clicks and highest click-through rate.</li>
                <li><strong>Traffic sources &amp; devices:</strong> Broad source categories (Direct, Search, Social, External) and Mobile/Desktop/Tablet breakdown.</li>
            </ul>
            <div class="dash-actions">
                <a class="btn btn-primary" href="/dashboard/subscription#upgrade-plans">Upgrade to unlock analytics</a>
                <a class="btn btn-secondary" href="/pricing#compare-plans">Compare all plans</a>
            </div>
        </section>
    <?php else: ?>
        <?php if ($profileNotice !== null): ?>
            <div class="alert alert-warn"><?= e($profileNotice) ?></div>
        <?php endif; ?>

        <?php if (!empty($rangeSpec['error'])): ?>
            <div class="alert alert-warn"><?= e((string) $rangeSpec['error']) ?></div>
        <?php endif; ?>

        <?php if (!empty($analytics['error'])): ?>
            <div class="alert alert-error"><?= e((string) $analytics['error']) ?></div>
        <?php endif; ?>

        <!-- ------------------------------------------------- Filter Toolbar -->
        <section class="dash-card analytics-toolbar" aria-label="Date range controls">
            <div class="analytics-toolbar-top">
                <div class="analytics-presets" role="group" aria-label="Preset time windows">
                    <?php
                    $presets = [
                        'today' => 'Today',
                        '7d'    => '7 days',
                        '30d'   => '30 days',
                        '90d'   => '90 days',
                    ];
                    foreach ($presets as $pKey => $pLabel):
                        $isCur = ($activeRange === $pKey);
                    ?>
                        <a href="/dashboard/analytics?range=<?= rawurlencode($pKey) ?>"
                           class="analytics-preset-btn<?= $isCur ? ' is-active' : '' ?>"
                           <?= $isCur ? 'aria-current="page"' : '' ?>><?= e($pLabel) ?></a>
                    <?php endforeach; ?>

                    <button type="button"
                            class="analytics-preset-btn<?= $activeRange === 'custom' ? ' is-active' : '' ?>"
                            data-analytics-custom-toggle
                            aria-expanded="<?= $activeRange === 'custom' ? 'true' : 'false' ?>"
                            aria-controls="analytics-custom-form">
                        Custom dates
                    </button>
                </div>

                <p class="analytics-range-meta">
                    Showing: <strong><?= e((string) ($rangeSpec['label'] ?? 'Last 30 days')) ?></strong>
                    (<?= e((string) ($rangeSpec['start'] ?? '')) ?> to <?= e((string) ($rangeSpec['end'] ?? '')) ?> UTC)
                </p>
            </div>

            <form method="get"
                  action="/dashboard/analytics"
                  id="analytics-custom-form"
                  class="analytics-custom-form"
                  <?= $activeRange === 'custom' ? '' : 'hidden' ?>>
                <input type="hidden" name="range" value="custom">
                <div class="analytics-custom-field">
                    <label for="analytics-start">Start date (UTC)</label>
                    <input id="analytics-start" type="date" name="start"
                           value="<?= e((string) ($rangeSpec['start'] ?? '')) ?>"
                           max="<?= e(gmdate('Y-m-d')) ?>" required>
                </div>
                <div class="analytics-custom-field">
                    <label for="analytics-end">End date (UTC)</label>
                    <input id="analytics-end" type="date" name="end"
                           value="<?= e((string) ($rangeSpec['end'] ?? '')) ?>"
                           max="<?= e(gmdate('Y-m-d')) ?>" required>
                </div>
                <div class="analytics-custom-actions">
                    <button class="btn btn-primary" type="submit">Apply range</button>
                </div>
            </form>
        </section>

        <!-- ------------------------------------------------------ KPI Cards -->
        <section class="analytics-kpi-grid" aria-label="Selected range summary">
            <article class="analytics-kpi-card">
                <p class="analytics-kpi-label">Profile views (in range)</p>
                <p class="analytics-kpi-value"><?= e(number_format((int) ($rangeTotals['views'] ?? 0))) ?></p>
                <p class="analytics-kpi-sub">All-time total: <?= e(number_format((int) ($summary['total_views'] ?? 0))) ?></p>
            </article>

            <article class="analytics-kpi-card">
                <p class="analytics-kpi-label">Est. unique visitors</p>
                <p class="analytics-kpi-value"><?= e(number_format((int) ($rangeTotals['unique_visitors'] ?? 0))) ?></p>
                <p class="analytics-kpi-sub">Sum of daily rotating visitor estimates</p>
            </article>

            <article class="analytics-kpi-card">
                <p class="analytics-kpi-label">Link clicks (in range)</p>
                <p class="analytics-kpi-value"><?= e(number_format((int) ($rangeTotals['link_clicks'] ?? 0))) ?></p>
                <p class="analytics-kpi-sub">All-time total: <?= e(number_format((int) ($summary['total_clicks'] ?? 0))) ?></p>
            </article>

            <article class="analytics-kpi-card">
                <p class="analytics-kpi-label">Click-through rate</p>
                <p class="analytics-kpi-value">
                    <?= $rangeTotals['ctr'] !== null ? e(number_format((float) $rangeTotals['ctr'], 1)) . '%' : '—' ?>
                </p>
                <p class="analytics-kpi-sub">Link clicks divided by range views</p>
            </article>
        </section>

        <section class="analytics-snapshot-strip" aria-label="Quick view windows">
            <div class="analytics-snap-item">
                <span class="analytics-snap-label">Views today (UTC)</span>
                <span class="analytics-snap-val"><?= e(number_format((int) ($summary['views_today'] ?? 0))) ?></span>
            </div>
            <div class="analytics-snap-item">
                <span class="analytics-snap-label">Last 7 days</span>
                <span class="analytics-snap-val"><?= e(number_format((int) ($summary['views_7d'] ?? 0))) ?></span>
            </div>
            <div class="analytics-snap-item">
                <span class="analytics-snap-label">Last 30 days</span>
                <span class="analytics-snap-val"><?= e(number_format((int) ($summary['views_30d'] ?? 0))) ?></span>
            </div>
            <div class="analytics-snap-item">
                <span class="analytics-snap-label">Last 90 days</span>
                <span class="analytics-snap-val"><?= e(number_format((int) ($summary['views_90d'] ?? 0))) ?></span>
            </div>
        </section>

        <!-- ---------------------------------------------- Views & Clicks SVG -->
        <section class="dash-card" data-analytics-chart>
            <div class="analytics-card-head">
                <div>
                    <h2>Views &amp; link clicks over time</h2>
                    <p class="muted dash-sub">Daily UTC totals across the selected date window.</p>
                </div>
                <div class="analytics-legend" aria-label="Chart series">
                    <span class="analytics-legend-item"><span class="analytics-swatch analytics-swatch-views" aria-hidden="true"></span> Profile views</span>
                    <span class="analytics-legend-item"><span class="analytics-swatch analytics-swatch-clicks" aria-hidden="true"></span> Link clicks</span>
                </div>
            </div>

            <?php if (!$hasAnySeries): ?>
                <div class="analytics-empty">
                    <p>
                        No profile views or link clicks have been recorded for this date window yet.
                        Share your <code><?= !empty($handleUrl) ? e((string) $handleUrl) : '@username' ?></code> link to begin collecting privacy-first insights.
                    </p>
                </div>
            <?php else: ?>
                <?php
                $defaultReadout = 'Hover or focus a day on the chart to inspect views, unique estimates, and clicks.';
                ?>
                <div id="analytics-chart-readout"
                     class="analytics-chart-readout"
                     aria-live="polite"
                     data-default-readout="<?= e($defaultReadout) ?>"><?= e($defaultReadout) ?></div>

                <div class="analytics-chart-wrap">
                    <svg class="analytics-chart-svg"
                         viewBox="0 0 <?= $svgWidth ?> <?= $svgHeight ?>"
                         role="img"
                         aria-label="Daily profile views and link clicks chart">
                        <!-- Horizontal grid lines + Y labels -->
                        <?php
                        $yTicks = [
                            [$padTop, $yMax],
                            [$padTop + ($plotH / 2), $yMid],
                            [$padTop + $plotH, 0],
                        ];
                        foreach ($yTicks as [$yPos, $yVal]):
                        ?>
                            <line class="analytics-gridline"
                                  x1="<?= $padLeft ?>" y1="<?= round($yPos, 1) ?>"
                                  x2="<?= $svgWidth - $padRight ?>" y2="<?= round($yPos, 1) ?>"></line>
                            <text class="analytics-axis-label"
                                  x="<?= $padLeft - 8 ?>" y="<?= round($yPos + 4, 1) ?>"
                                  text-anchor="end"><?= e((string) $yVal) ?></text>
                        <?php endforeach; ?>

                        <?php if ($areaPath !== '' && count($viewPoints) > 1): ?>
                            <path class="analytics-area-views" d="<?= e($areaPath) ?>"></path>
                        <?php endif; ?>

                        <?php if (count($viewPoints) > 1): ?>
                            <polyline class="analytics-line-views" points="<?= e(implode(' ', $viewPoints)) ?>"></polyline>
                            <polyline class="analytics-line-clicks" points="<?= e(implode(' ', $clickPoints)) ?>"></polyline>
                        <?php endif; ?>

                        <?php
                        $bandWidth  = $seriesCount > 1 ? max(8.0, $plotW / $seriesCount) : 44.0;
                        $labelEvery = max(1, (int) ceil($seriesCount / 6));
                        foreach ($plotNodes as $node):
                            $showDot   = $seriesCount <= 45 || $node['views'] > 0 || $node['clicks'] > 0;
                            $showLabel = ($node['idx'] === 0)
                                || ($node['idx'] === $seriesCount - 1)
                                || ($node['idx'] % $labelEvery === 0 && ($seriesCount - 1 - $node['idx']) > ($labelEvery * 0.45));
                            $bx = max($padLeft, $node['x'] - ($bandWidth / 2));
                        ?>
                            <?php if ($showLabel): ?>
                                <text class="analytics-axis-label"
                                      x="<?= $node['x'] ?>" y="<?= $svgHeight - 10 ?>"
                                      text-anchor="middle"><?= e($node['short']) ?></text>
                            <?php endif; ?>

                            <?php if ($showDot): ?>
                                <circle class="analytics-dot-views" cx="<?= $node['x'] ?>" cy="<?= $node['yV'] ?>" r="3.2"></circle>
                                <circle class="analytics-dot-clicks" cx="<?= $node['x'] ?>" cy="<?= $node['yC'] ?>" r="2.8"></circle>
                            <?php endif; ?>

                            <rect class="analytics-hit-band"
                                  x="<?= round($bx, 1) ?>" y="<?= $padTop ?>"
                                  width="<?= round($bandWidth, 1) ?>" height="<?= $plotH ?>"
                                  tabindex="0"
                                  data-analytics-day="1"
                                  data-analytics-date="<?= e($node['date']) ?>"
                                  data-analytics-views="<?= (int) $node['views'] ?>"
                                  data-analytics-unique="<?= (int) $node['unique'] ?>"
                                  data-analytics-clicks="<?= (int) $node['clicks'] ?>"
                                  aria-label="<?= e($node['date'] . ': ' . $node['views'] . ' views, ' . $node['unique'] . ' unique visitors, ' . $node['clicks'] . ' link clicks') ?>"></rect>
                        <?php endforeach; ?>
                    </svg>
                </div>
            <?php endif; ?>
        </section>

        <!-- ----------------------------------------- Sources & Devices Split -->
        <div class="analytics-split-grid">
            <section class="dash-card">
                <h2>Traffic sources</h2>
                <?php
                $hasSourceHits = false;
                foreach ($sources as $sRow) {
                    if ((int) ($sRow['hits'] ?? 0) > 0) {
                        $hasSourceHits = true;
                        break;
                    }
                }
                ?>
                <?php if (!$hasSourceHits): ?>
                    <div class="analytics-empty">
                        <p>No categorised referrer activity recorded in this window yet.</p>
                    </div>
                <?php else: ?>
                    <ul class="analytics-bar-list">
                        <?php foreach ($sources as $src): ?>
                            <li class="analytics-bar-row">
                                <div class="analytics-bar-head">
                                    <span class="analytics-bar-label"><?= e((string) $src['label']) ?></span>
                                    <span class="analytics-bar-nums">
                                        <?= e(number_format((int) $src['hits'])) ?> (<?= e(number_format((float) $src['percent'], 1)) ?>%)
                                    </span>
                                </div>
                                <progress class="analytics-meter" value="<?= e((string) $src['percent']) ?>" max="100"></progress>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <p class="analytics-foot-note">
                    Grouped from sanitised referrer domain types only. Full referring URLs and query parameters are discarded before storage.
                </p>
            </section>

            <section class="dash-card">
                <h2>Device categories</h2>
                <?php
                $hasDeviceHits = false;
                foreach ($devices as $dRow) {
                    if ((int) ($dRow['hits'] ?? 0) > 0) {
                        $hasDeviceHits = true;
                        break;
                    }
                }
                ?>
                <?php if (!$hasDeviceHits): ?>
                    <div class="analytics-empty">
                        <p>No visitor device activity recorded in this window yet.</p>
                    </div>
                <?php else: ?>
                    <ul class="analytics-bar-list">
                        <?php foreach ($devices as $dev): ?>
                            <li class="analytics-bar-row">
                                <div class="analytics-bar-head">
                                    <span class="analytics-bar-label"><?= e((string) $dev['label']) ?></span>
                                    <span class="analytics-bar-nums">
                                        <?= e(number_format((int) $dev['hits'])) ?> (<?= e(number_format((float) $dev['percent'], 1)) ?>%)
                                    </span>
                                </div>
                                <progress class="analytics-meter analytics-meter-secondary" value="<?= e((string) $dev['percent']) ?>" max="100"></progress>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <p class="analytics-foot-note">
                    Visitors are grouped into broad device classes (Mobile, Desktop, Tablet, Unknown); raw browser User-Agent strings are never saved.
                </p>
            </section>
        </div>

        <!-- ------------------------------------------------- Popular Links -->
        <section class="dash-card">
            <div class="analytics-card-head">
                <div>
                    <h2>Popular profile links</h2>
                    <p class="muted dash-sub">Top-performing social and custom links clicked during this date range.</p>
                </div>
                <a class="btn btn-secondary btn-sm" href="/dashboard/links">Manage links</a>
            </div>

            <?php if ($topLinks === []): ?>
                <div class="analytics-empty">
                    <p>No link clicks were recorded in this period. Once visitors click your social or custom links, they will rank here by click volume.</p>
                </div>
            <?php else: ?>
                <div class="analytics-table-wrap">
                    <table class="analytics-table">
                        <thead>
                            <tr>
                                <th scope="col">Link</th>
                                <th scope="col">Type</th>
                                <th scope="col" class="is-num">Clicks</th>
                                <th scope="col" class="is-num">Share</th>
                                <th scope="col" class="is-num">CTR</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topLinks as $link): ?>
                                <tr>
                                    <td class="analytics-link-name"><?= e((string) $link['label']) ?></td>
                                    <td class="muted"><?= e((string) $link['type']) ?></td>
                                    <td class="is-num"><strong><?= e(number_format((int) $link['clicks'])) ?></strong></td>
                                    <td class="is-num"><?= e(number_format((float) $link['share_pct'], 1)) ?>%</td>
                                    <td class="is-num"><?= $link['ctr'] !== null ? e(number_format((float) $link['ctr'], 1)) . '%' : '—' ?></td>
                                    <td>
                                        <?php if (empty($link['is_live'])): ?>
                                            <span class="sub-badge is-neutral">Removed</span>
                                        <?php elseif (!empty($link['is_visible'])): ?>
                                            <span class="sub-badge is-ok">Visible</span>
                                        <?php else: ?>
                                            <span class="sub-badge is-warn">Hidden</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <!-- ---------------------------------------------- Privacy Disclosure -->
        <section class="dash-card">
            <h2>How privacy-first measurement works</h2>
            <ul class="analytics-privacy-list">
                <li><strong>Clean traffic filtering:</strong> Visits from you (while signed in), administrators, search crawlers, bots, and browser prefetches are automatically excluded.</li>
                <li><strong>Refresh protection:</strong> Repeated page refreshes within 15 minutes and rapid double-clicks within 5 seconds are deduplicated.</li>
                <li><strong>No cookies or plain IP logs:</strong> Unique visitor counts are approximate daily estimates derived from daily rotating pseudonymous hashes.</li>
                <li><strong>Bounded retention:</strong> Raw deduplication records expire automatically after 90 days while compact daily totals remain available.</li>
                <li><strong>No location tracking:</strong> Geographic country or city estimates are intentionally omitted to avoid storing visitor IP locations or relying on external GeoIP lookups.</li>
            </ul>
        </section>
    <?php endif; ?>
</section>
