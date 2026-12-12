<?php /** Public abuse and profile report form (Phase 11.1). */ ?>
<section class="panel panel-narrow">
    <h1>Report a profile</h1>
    <p class="muted">
        Help keep Toyaab Handle safe. Reports are reviewed by moderators and never
        expose whether a private profile exists.
    </p>

    <?php require th_config('paths.views') . '/partials/flash.php'; ?>

    <?php if (!empty($submitted)): ?>
        <p class="dash-actions">
            <a class="btn btn-primary" href="/">Return home</a>
            <a class="btn" href="/search">Browse handles</a>
        </p>
    <?php else: ?>
        <?php
        $handleValue   = th_old('handle', $prefill ?? '');
        $categoryValue = th_old('category', '');
        $detailsValue  = th_old('description', '');
        ?>
        <form class="form" method="post" action="/report" novalidate>
            <?= th_csrf_field() ?>

            <label for="report-handle">Profile handle</label>
            <div class="input-prefix">
                <span>@</span>
                <input id="report-handle" type="text" name="handle" maxlength="30"
                       value="<?= e($handleValue) ?>"
                       placeholder="username" required autocomplete="off" spellcheck="false">
            </div>
            <?php if ($err = th_error('handle')): ?>
                <p class="field-error"><?= e($err) ?></p>
            <?php endif; ?>

            <label for="report-category">Reason for report</label>
            <select id="report-category" name="category" required>
                <option value="">Select a reason...</option>
                <?php foreach ($categories as $key => $label): ?>
                    <option value="<?= e($key) ?>"<?= $categoryValue === $key ? ' selected' : '' ?>>
                        <?= e($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if ($err = th_error('category')): ?>
                <p class="field-error"><?= e($err) ?></p>
            <?php endif; ?>

            <label for="report-description">Additional details <span class="muted">(optional)</span></label>
            <textarea id="report-description" name="description" rows="4" maxlength="1000"
                      placeholder="Include the impersonated brand/person, malicious link, or abusive content so moderators can review faster."><?= e($detailsValue) ?></textarea>
            <?php if ($err = th_error('description')): ?>
                <p class="field-error"><?= e($err) ?></p>
            <?php endif; ?>

            <button class="btn btn-primary" type="submit">Submit report</button>
        </form>
        <?php th_clear_old(); ?>
    <?php endif; ?>
</section>
