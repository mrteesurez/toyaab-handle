<?php /** Public handle placeholder. Expects $username. */ ?>
<section class="profile">
    <div class="avatar" aria-hidden="true"><?= e(strtoupper(substr($username, 0, 1))) ?></div>
    <h1>@<?= e($username) ?></h1>
    <p class="muted">
        This handle page is reserved by the routing foundation. Public profiles are
        built in Phase 4 and Phase 5.
    </p>
    <p class="handle-url"><?= e(th_handle_url($username)) ?></p>
    <p><a class="btn" href="/">Back to homepage</a></p>
</section>
