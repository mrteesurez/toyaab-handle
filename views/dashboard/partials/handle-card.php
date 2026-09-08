<?php /** Reusable handle + public URL card with copy-to-clipboard. */ ?>
<section class="dash-card handle-card">
    <?php if (!empty($handle)): ?>
        <p class="dash-label">Your Toyaab Handle</p>
        <p class="handle-name">@<?= e((string) $handle) ?></p>

        <div class="copy-field">
            <input id="handle-url" class="copy-input" type="text" readonly
                   value="<?= e((string) $handleUrl) ?>" aria-label="Your public profile URL">
            <button class="btn btn-primary copy-btn" type="button"
                    data-copy-target="handle-url" data-copy-status="handle-url-status">Copy link</button>
        </div>
        <p id="handle-url-status" class="copy-status" role="status" aria-live="polite"></p>

        <div class="dash-actions">
            <a class="btn" href="<?= e((string) $handleUrl) ?>">View profile</a>
            <a class="btn" href="/dashboard/handle">Handle settings</a>
        </div>
    <?php else: ?>
        <p class="dash-label">Your Toyaab Handle</p>
        <p class="handle-name muted">Not claimed yet</p>
        <p class="muted">Claim one unique @username to get your permanent public address.</p>
        <div class="dash-actions">
            <a class="btn btn-primary" href="/claim">Claim your handle</a>
        </div>
    <?php endif; ?>
</section>
