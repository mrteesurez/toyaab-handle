<?php
$thFooterUser = function_exists('th_auth_user') ? th_auth_user() : null;
$isHomeFooter = !empty($home_styles);
$footerAnchor = static fn (string $anchor): string => $isHomeFooter ? $anchor : '/' . $anchor;
$handleBase   = rtrim((string) th_config('app.handle_url', 'https://handle.toyaab.com'), '/');
?>
</main>
<footer class="site-footer">
    <div class="site-footer-inner">
        <div class="site-footer-grid">
            <div class="footer-brand-col">
                <a class="brand footer-brand" href="/">
                    <span class="brand-mark" aria-hidden="true">@</span>
                    <span class="brand-name">Toyaab <strong>Handle</strong></span>
                </a>
                <p class="footer-tagline">
                    One permanent <code>@username</code> and clean public identity page for individuals, creators, professionals, and businesses.
                </p>
                <p class="footer-url-hint"><?= e($handleBase) ?>/@username</p>
            </div>

            <div class="footer-col">
                <h2 class="footer-heading">Product</h2>
                <ul class="footer-links">
                    <li><a href="/">Home</a></li>
                    <li><a href="<?= e($footerAnchor('#features')) ?>">Features</a></li>
                    <li><a href="/pricing">Pricing</a></li>
                    <li><a href="<?= e($footerAnchor('#how-it-works')) ?>">How It Works</a></li>
                    <li><a href="<?= e($footerAnchor('#faq')) ?>">FAQ</a></li>
                    <li><a href="/search">Find a Handle</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h2 class="footer-heading">Account</h2>
                <ul class="footer-links">
                    <?php if ($thFooterUser !== null): ?>
                        <li><a href="/dashboard">Dashboard</a></li>
                        <li><a href="/dashboard/profile">Edit Profile</a></li>
                        <li><a href="/dashboard/links">Manage Links</a></li>
                        <li><a href="/dashboard/profile/customise">Customise Look</a></li>
                    <?php else: ?>
                        <li><a href="/register">Create Your Handle</a></li>
                        <li><a href="/login">Sign In</a></li>
                        <li><a href="/forgot-password">Reset Password</a></li>
                    <?php endif; ?>
                </ul>
            </div>

            <div class="footer-col">
                <h2 class="footer-heading">Support &amp; Legal</h2>
                <ul class="footer-links">
                    <li><a href="/contact">Contact Support</a></li>
                    <li><a href="/report">Report a Profile</a></li>
                    <li><a href="/privacy">Privacy Policy</a></li>
                    <li><a href="/terms">Terms of Service</a></li>
                </ul>
            </div>
        </div>

        <div class="site-footer-bottom">
            <p>&copy; <?= date('Y') ?> Toyaab Handle. The identity layer of the Toyaab ecosystem.</p>
            <p class="footer-bottom-meta">Fast, lightweight digital identity pages.</p>
        </div>
    </div>
</footer>
<script src="<?= e(th_asset('/assets/js/main.js')) ?>" defer></script>
<?php if (!empty($home_scripts)): ?>
<script src="<?= e(th_asset('/assets/js/home.js')) ?>" defer></script>
<?php endif; ?>
<?php if (!empty($pricing_scripts)): ?>
<script src="<?= e(th_asset('/assets/js/pricing.js')) ?>" defer></script>
<?php endif; ?>
<?php if (!empty($analytics_scripts)): ?>
<script src="<?= e(th_asset('/assets/js/analytics.js')) ?>" defer></script>
<?php endif; ?>
<?php if (!empty($customise_scripts)): ?>
<script src="<?= e(th_asset('/assets/js/customise.js')) ?>" defer></script>
<?php endif; ?>
</body>
</html>
