<?php /** Handle claiming page. Expects $user and $suggested. */ ?>
<section class="panel panel-narrow">
    <h1>Claim your handle</h1>
    <p class="muted">One handle per account, and it becomes your public address on Toyaab.</p>

    <?php require th_config('paths.views') . '/partials/flash.php'; ?>

    <form class="form" method="post" action="/claim" novalidate>
        <?= th_csrf_field() ?>

        <label for="claim-handle">Handle</label>
        <div class="input-prefix">
            <span><?= e(preg_replace('#^https?://#', '', (string) th_config('app.handle_url'))) ?>/@</span>
            <input type="text" id="claim-handle" name="username"
                   value="<?= e(th_old('username', $suggested)) ?>"
                   data-handle-check="1" data-handle-hint="claim-handle-hint"
                   pattern="[A-Za-z][A-Za-z0-9_]{2,29}" maxlength="30"
                   autocomplete="off" spellcheck="false" required>
        </div>
        <p class="hint handle-status" id="claim-handle-hint">3-30 characters, starts with a letter. Letters, numbers and underscore.</p>

        <button class="btn btn-primary" type="submit">Claim this handle</button>
    </form>

    <p class="hint">Handles are permanent for now: renaming arrives in a later phase.</p>
</section>
<?php th_clear_old(); ?>
