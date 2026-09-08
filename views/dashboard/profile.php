<?php /** Profile details - read-only in Phase 3.2; editing arrives in Phase 4. */ ?>
<section class="dash">
    <?php require th_config('paths.views') . '/partials/flash.php'; ?>

    <header class="dash-head">
        <div class="avatar avatar-sm" aria-hidden="true"><?= e($initials) ?></div>
        <div>
            <h1 class="dash-title">Edit profile</h1>
            <p class="muted dash-sub"><?= e($displayName) ?></p>
        </div>
    </header>

    <?php require th_config('paths.views') . '/dashboard/partials/nav.php'; ?>

    <section class="dash-card">
        <h2>Public details</h2>
        <dl class="detail-grid">
            <dt>Display name</dt>
            <dd><?= trim((string) ($profile['display_name'] ?? '')) !== '' ? e((string) $profile['display_name']) : '<span class="muted">Not set</span>' ?></dd>
            <dt>Headline</dt>
            <dd><?= trim((string) ($profile['headline'] ?? '')) !== '' ? e((string) $profile['headline']) : '<span class="muted">Not set</span>' ?></dd>
            <dt>Bio</dt>
            <dd><?= trim((string) ($profile['bio'] ?? '')) !== '' ? nl2br(e((string) $profile['bio'])) : '<span class="muted">Not set</span>' ?></dd>
            <dt>Location</dt>
            <dd><?= trim((string) ($profile['location'] ?? '')) !== '' ? e((string) $profile['location']) : '<span class="muted">Not set</span>' ?></dd>
            <dt>Website</dt>
            <dd><?= trim((string) ($profile['website'] ?? '')) !== '' ? e((string) $profile['website']) : '<span class="muted">Not set</span>' ?></dd>
            <dt>Picture</dt>
            <dd><?= trim((string) ($profile['avatar_path'] ?? '')) !== '' ? 'Uploaded' : '<span class="muted">Using your initials</span>' ?></dd>
            <dt>Links</dt>
            <dd><?= (int) $linkCount ?></dd>
        </dl>
        <p class="hint">Editing your picture, bio and links opens in Phase 4. Everything above is already
            reserved for you.</p>
    </section>
</section>
