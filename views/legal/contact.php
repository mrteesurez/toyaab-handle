<?php $supportEmail = (string) th_config('mail.from_address', 'no-reply@toyaab.com'); ?>
<section class="legal-page">
    <div class="legal-head">
        <p class="eyebrow">Support</p>
        <h1>Contact &amp; Support</h1>
        <p class="muted">Get help with your Toyaab Handle account, report abuse, or find answers to common questions.</p>
    </div>

    <div class="legal-grid">
        <article class="legal-card">
            <h2>Account &amp; general help</h2>
            <p>
                Looking to recover access, ask about account deactivation, or get help configuring your public profile?
                Check our <a href="/#faq">Frequently Asked Questions</a> first, or sign in to update your profile,
                visibility, links, and password directly from your <a href="/dashboard">Dashboard</a>.
            </p>
            <p>
                Support correspondence address: <a href="mailto:<?= e($supportEmail) ?>"><?= e($supportEmail) ?></a>
            </p>
            <p>
                Forgot your login password? <a href="/forgot-password">Request a password reset</a>.
            </p>
        </article>

        <article class="legal-card">
            <h2>Report impersonation or abuse</h2>
            <p>
                If you encounter an account engaging in impersonation, spam, abusive content, inappropriate profile
                information, or malicious links, please submit a moderation report directly so our review team can inspect it.
            </p>
            <p>
                <a class="btn btn-primary" href="/report">Open Reporting Form</a>
            </p>
        </article>
    </div>

    <p class="legal-back"><a href="/">&larr; Back to homepage</a></p>
</section>
