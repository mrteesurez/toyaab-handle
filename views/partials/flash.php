<?php /** Renders one-shot success/error messages. */ ?>
<?php if ($thFlashSuccess = th_flash('success')): ?>
    <p class="alert alert-success" role="status"><?= e($thFlashSuccess) ?></p>
<?php endif; ?>
<?php if ($thFlashError = th_flash('error')): ?>
    <p class="alert alert-error" role="alert"><?= e($thFlashError) ?></p>
<?php endif; ?>
