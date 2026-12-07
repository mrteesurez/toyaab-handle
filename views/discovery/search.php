<?php /** Server-rendered discovery, usable without JavaScript. */ ?>
<section class="discovery" aria-labelledby="discovery-title">
    <h1 id="discovery-title">Find a Toyaab Handle</h1>
    <form class="discovery-form" method="get" action="<?= e(th_url('/search')) ?>" role="search">
        <label for="discovery-query">Handle</label>
        <div class="discovery-input-row">
            <input id="discovery-query" type="search" name="q" maxlength="31"
                   value="<?= e($response['query']) ?>" placeholder="@toheeb"
                   autocomplete="off" autocapitalize="none" spellcheck="false"
                   <?= $response['status'] === 'invalid' ? 'aria-invalid="true" aria-describedby="discovery-message"' : '' ?>>
            <button class="btn btn-primary" type="submit">Search</button>
        </div>
    </form>

    <?php if ($response['status'] === 'results'): ?>
        <ul class="discovery-results" aria-label="Public handle results">
            <?php foreach ($response['results'] as $result): ?>
                <li>
                    <a class="discovery-result" href="<?= e($result['profile_url']) ?>">
                        <span class="discovery-avatar" aria-hidden="true">
                            <?php if ($result['avatar_url'] !== null): ?>
                                <img src="<?= e($result['avatar_url']) ?>" alt="" width="56" height="56" loading="lazy" decoding="async">
                            <?php else: ?>
                                <?= e(profile_initials($result['display_name'])) ?>
                            <?php endif; ?>
                        </span>
                        <span class="discovery-result-text">
                            <span class="discovery-name"><?= e($result['display_name']) ?></span>
                            <?php if ($result['verification'] === 'email_verified'): ?>
                                <span class="discovery-verification" title="Email verified">&#10003; Email verified</span>
                            <?php endif; ?>
                            <span class="discovery-handle">@<?= e($result['username']) ?></span>
                            <?php if ($result['bio'] !== ''): ?>
                                <span class="discovery-bio"><?= e($result['bio']) ?></span>
                            <?php endif; ?>
                            <span class="discovery-open">View profile &rarr;</span>
                        </span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <div class="discovery-state" id="discovery-message" role="status">
            <?php if ($response['status'] === 'empty'): ?>
                <h2>Who are you looking for?</h2>
            <?php elseif ($response['status'] === 'no_results'): ?>
                <h2>No public handles found</h2>
                <p>No matches for @<?= e($response['query']) ?>.</p>
            <?php else: ?>
                <p><?= e($response['message']) ?></p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>