<?php /** 403 page - returned when an authenticated user lacks required permissions. */ ?>
<section class="panel center not-found" aria-labelledby="forbidden-title">
    <p class="not-found-code" aria-hidden="true">403</p>
    <h1 id="forbidden-title">Access denied</h1>
    <p class="muted">
        You do not have permission to access this area.
    </p>
    <p class="dash-actions">
        <a class="btn btn-primary" href="/dashboard">Back to dashboard</a>
        <a class="btn" href="/">Go home</a>
    </p>
</section>
