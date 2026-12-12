<?php /** Admin single report review & resolution (Phase 11.1). */ ?>
<section class="admin-shell">
    <?php require th_config('paths.views') . '/partials/flash.php'; ?>

    <header class="admin-head">
        <div>
            <p class="dash-label"><a href="/admin/reports">&larr; Back to reports</a></p>
            <h1 class="admin-title">Report #<?= (int) $report['id'] ?> &mdash; @<?= e((string) $report['reported_handle']) ?></h1>
            <p class="muted dash-sub">Submitted <?= e((string) $report['created_at']) ?></p>
        </div>
    </header>

    <?php require th_config('paths.views') . '/admin/partials/nav.php'; ?>

    <div class="admin-grid-2">
        <section class="dash-card">
            <h2>Report details</h2>
            <dl class="detail-grid">
                <dt>Reported handle</dt>
                <dd>@<?= e((string) $report['reported_handle']) ?></dd>
                <dt>Reason</dt>
                <dd><?= e($categories[$report['category']] ?? (string) $report['category']) ?></dd>
                <dt>Current status</dt>
                <dd><span class="admin-badge"><?= e($statuses[$report['status']] ?? (string) $report['status']) ?></span></dd>
                <dt>Reporter</dt>
                <dd>
                    <?php if (!empty($report['reporter_user_id'])): ?>
                        <a href="/admin/users/view?id=<?= (int) $report['reporter_user_id'] ?>">
                            #<?= (int) $report['reporter_user_id'] ?>
                            <?= !empty($report['reporter_username']) ? '@' . e((string) $report['reporter_username']) : e((string) ($report['reporter_email'] ?? '')) ?>
                        </a>
                    <?php else: ?>
                        Anonymous visitor
                    <?php endif; ?>
                    <?php if ($ip = th_format_ip($report['reporter_ip'] ?? null)): ?>
                        <span class="muted">(<?= e($ip) ?>)</span>
                    <?php endif; ?>
                </dd>
                <dt>Details</dt>
                <dd><?= !empty($report['description']) ? nl2br(e((string) $report['description'])) : '<span class="muted">No additional notes provided.</span>' ?></dd>
                <?php if (!empty($report['reviewed_at'])): ?>
                    <dt>Reviewed</dt>
                    <dd><?= e((string) $report['reviewed_at']) ?> by <?= e((string) ($report['reviewer_name'] ?? 'admin')) ?></dd>
                <?php endif; ?>
                <?php if (!empty($report['resolution_note'])): ?>
                    <dt>Resolution note</dt>
                    <dd><?= e((string) $report['resolution_note']) ?></dd>
                <?php endif; ?>
            </dl>

            <div class="dash-actions">
                <?php if (!empty($report['reported_profile_id'])): ?>
                    <a class="btn btn-primary btn-sm" href="/admin/profiles/view?id=<?= (int) $report['reported_profile_id'] ?>">Inspect &amp; moderate profile</a>
                <?php endif; ?>
                <?php if (!empty($report['reported_user_id'])): ?>
                    <a class="btn btn-sm" href="/admin/users/view?id=<?= (int) $report['reported_user_id'] ?>">Inspect account</a>
                <?php endif; ?>
                <a class="btn btn-sm" href="/admin/handles?lookup=<?= rawurlencode((string) $report['reported_handle']) ?>">Inspect handle</a>
            </div>
        </section>

        <section class="dash-card">
            <h2>Update report &amp; take action</h2>
            <form method="post" action="/admin/reports/update">
                <?= th_csrf_field() ?>
                <input type="hidden" name="report_id" value="<?= (int) $report['id'] ?>">

                <div class="field">
                    <label for="rep-status">Report status</label>
                    <select id="rep-status" name="status">
                        <?php foreach ($statuses as $k => $lbl): ?>
                            <option value="<?= e($k) ?>"<?= $report['status'] === $k ? ' selected' : '' ?>><?= e($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="rep-mod">Optional enforcement action</label>
                    <select id="rep-mod" name="moderation_action">
                        <option value="none">Update report status only</option>
                        <?php if (!empty($report['reported_profile_id'])): ?>
                            <option value="flag_profile">Flag profile for closer review</option>
                            <option value="hide_profile">Hide public profile immediately</option>
                        <?php endif; ?>
                        <?php if (!empty($report['reported_user_id'])): ?>
                            <option value="suspend_user">Suspend user account</option>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="rep-note">Resolution note</label>
                    <textarea id="rep-note" name="resolution_note" rows="3" maxlength="500"
                              placeholder="Document moderation decision..."><?= e((string) ($report['resolution_note'] ?? '')) ?></textarea>
                </div>

                <button class="btn btn-primary" type="submit">Save report decision</button>
            </form>
        </section>
    </div>
</section>
