<?php
/**
 * Toyaab Handle - Professional SaaS Public Homepage (Phase 12).
 *
 * Sections A-I: Hero + interactive product preview, Trust comparison,
 * Features, How It Works, Who Is It For, Live Theme Showcase, Privacy & Control,
 * Accessible FAQ Accordion, and Final Conversion CTA.
 */

$handleBase = rtrim((string) th_config('app.handle_url', 'https://handle.toyaab.com'), '/');
$faqItems   = $faq_items ?? [];
?>

<!-- ========================================================= Section A: Hero -->
<section class="home-hero">
    <div class="home-container home-hero-grid">
        <div class="home-hero-copy">
            <p class="eyebrow">Toyaab Handle</p>
            <h1>One Handle. Your Digital Identity.</h1>
            <p class="home-hero-lead">
                Claim a unique <code>@username</code> and publish a fast, focused public profile with your bio,
                website, social links, custom cards, and contact options—all on one memorable link at
                <code><?= e($handleBase) ?>/@username</code>.
            </p>

            <form class="home-claim-form" action="/register" method="get" novalidate>
                <div class="home-claim-field">
                    <span class="home-claim-prefix" aria-hidden="true">handle.toyaab.com/@</span>
                    <label class="sr-only" for="claim-username">Choose your username</label>
                    <input type="text"
                           name="username"
                           id="claim-username"
                           placeholder="yourname"
                           data-handle-check="1"
                           data-handle-hint="claim-hint"
                           pattern="[A-Za-z][A-Za-z0-9_]{2,29}"
                           autocomplete="off"
                           autocapitalize="none"
                           spellcheck="false">
                </div>
                <button class="btn btn-primary home-claim-btn" type="submit">Create Your Free Handle</button>
            </form>
            <p class="claim-hint handle-status home-claim-status" id="claim-hint" role="status" aria-live="polite">
                Type a username (3–30 letters, numbers, or underscores) to check availability.
            </p>

            <div class="home-hero-actions">
                <a class="btn btn-secondary" href="#how-it-works">Explore How It Works</a>
                <a class="home-text-link" href="/search">Browse public directory &rarr;</a>
            </div>

            <ul class="home-hero-notes">
                <li>Free to get started</li>
                <li>No posts, feeds, or clutter</li>
                <li>Works in any mobile or desktop browser</li>
            </ul>
        </div>

        <!-- Visual Product Preview Mockup (Illustrative Profile Interface) -->
        <div class="home-hero-visual" aria-label="Illustrative Toyaab Handle profile interface preview">
            <div class="mockup-browser">
                <div class="mockup-bar" aria-hidden="true">
                    <span class="mockup-dots"><i></i><i></i><i></i></span>
                    <span class="mockup-url">handle.toyaab.com/@amara</span>
                </div>
                <div class="mockup-body">
                    <div class="mockup-cover"></div>
                    <div class="mockup-card">
                        <div class="mockup-head">
                            <div class="mockup-avatar" aria-hidden="true">AO</div>
                            <span class="mockup-share-btn" aria-hidden="true">Copy link</span>
                        </div>
                        <p class="mockup-name">
                            Amara Okafor
                            <span class="mockup-verified" title="Email verified">&#10003;</span>
                        </p>
                        <p class="mockup-handle">@amara &middot; she/her</p>
                        <p class="mockup-role">Product Designer &amp; Brand Consultant</p>
                        <p class="mockup-bio">
                            Helping digital products simplify onboarding, typography, and clear user journeys.
                        </p>
                        <div class="mockup-meta">
                            <span>Lagos</span>
                            <span>amara.design</span>
                        </div>
                        <div class="mockup-chips">
                            <span>LinkedIn</span>
                            <span>GitHub</span>
                            <span>Instagram</span>
                        </div>
                    </div>
                    <div class="mockup-links">
                        <div class="mockup-link-row">
                            <span>Design Portfolio &amp; Case Studies</span>
                            <span aria-hidden="true">&rarr;</span>
                        </div>
                        <div class="mockup-link-row">
                            <span>Book a 20-Min Intro Call</span>
                            <span aria-hidden="true">&rarr;</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ========================================== Section B: Trust & Comparison -->
<section class="home-band home-band-alt" id="why-toyaab">
    <div class="home-container">
        <div class="home-section-head">
            <p class="eyebrow">Why Toyaab Handle</p>
            <h2>Your Online Identity Should Be Simple.</h2>
            <p class="home-section-lead">
                Your work, contact details, and links do not belong buried across half a dozen social bios.
                Give people one dependable address that stays accurate wherever you share it.
            </p>
        </div>

        <div class="compare-grid">
            <article class="compare-card compare-before">
                <h3>Scattered links everywhere</h3>
                <ul class="compare-list">
                    <li>Different usernames, bios, and contact notes across social networks and websites.</li>
                    <li>Resumes, email signatures, and business cards go stale whenever a link changes.</li>
                    <li>Social platforms distract visitors with feeds, ads, and suggested accounts.</li>
                    <li>Sharing your work means sending three separate URLs instead of one clear page.</li>
                </ul>
            </article>

            <article class="compare-card compare-after">
                <h3>One permanent Toyaab Handle</h3>
                <ul class="compare-list">
                    <li>A clean <code>@username</code> page dedicated exclusively to who you are and what you do.</li>
                    <li>Update your bio, theme, website, or link order once—every shared link reflects it right away.</li>
                    <li>Zero timeline noise, zero follower counters, and no distractions competing with your details.</li>
                    <li>Built-in privacy switches let you choose Public discovery, Unlisted access, and visible contact fields.</li>
                </ul>
            </article>
        </div>
    </div>
</section>

<!-- =================================================== Section C: Features -->
<section class="home-band" id="features">
    <div class="home-container">
        <div class="home-section-head">
            <p class="eyebrow">Platform Capabilities</p>
            <h2>Everything you need for a complete digital profile</h2>
            <p class="home-section-lead">
                Lightweight by design and structured around clear personal identity—fast to open on every connection.
            </p>
        </div>

        <div class="feature-grid">
            <article class="feature-card">
                <div class="feature-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-4 8"/></svg>
                </div>
                <h3>Unique Handle (<code>@username</code>)</h3>
                <p>Claim a 3–30 character handle reserved uniquely to your account, preserving your preferred capitalization while keeping URLs consistent.</p>
            </article>

            <article class="feature-card">
                <div class="feature-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="9" cy="10" r="2.2"/><path d="M5.5 16.5c.8-1.8 2.2-2.5 3.5-2.5s2.7.7 3.5 2.5"/><path d="M14.5 9.5h4"/><path d="M14.5 13h4"/></svg>
                </div>
                <h3>Complete Personal Profile</h3>
                <p>Present your display name, profile photo, cover image, headline, pronouns, professional title, location, and full bio in a clear layout.</p>
            </article>

            <article class="feature-card">
                <div class="feature-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                </div>
                <h3>One Shareable Link</h3>
                <p>Share <code>handle.toyaab.com/@username</code> in email signatures, social bios, or resumes, with one-tap Copy Link and Web Share actions.</p>
            </article>

            <article class="feature-card">
                <div class="feature-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16"/><path d="M4 12h16"/><path d="M4 17h10"/><circle cx="18" cy="17" r="2.5"/></svg>
                </div>
                <h3>Social &amp; Website Links</h3>
                <p>Connect your main website, 8 major social platforms, and up to 50 custom link cards with icons, ordering controls, and show/hide toggles.</p>
            </article>

            <article class="feature-card">
                <div class="feature-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.9 0 1.6-.7 1.6-1.6 0-.4-.2-.8-.4-1.1-.3-.3-.4-.7-.4-1.1 0-.9.7-1.6 1.6-1.6H16c3.3 0 6-2.7 6-6 0-4.9-4.5-8.6-10-8.6Z"/></svg>
                </div>
                <h3>Clean Profile Customisation</h3>
                <p>Select from 5 color themes, 4 background styles, 4 button shapes, text alignment, avatar frames, and card styles without touching CSS.</p>
            </article>

            <article class="feature-card">
                <div class="feature-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                </div>
                <h3>Privacy Controls</h3>
                <p>Switch visibility between Public and Unlisted, choose whether public email or phone show, and control search engine indexing separately.</p>
            </article>

            <article class="feature-card">
                <div class="feature-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                </div>
                <h3>Profile Discovery</h3>
                <p>Let visitors locate public handles quickly by exact handle or prefix via <a href="/search">Toyaab Search</a>, while unlisted profiles remain private.</p>
            </article>

            <article class="feature-card">
                <div class="feature-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a9 9 0 1 0 9 9"/><path d="M12 7v5l3 2"/><path d="m17 3 4 4"/><path d="M21 3h-4v4"/></svg>
                </div>
                <h3>Simple Account Management</h3>
                <p>Track profile completion, resize uploaded photos safely, manage password resets, and update your identity page anytime from any device.</p>
            </article>
        </div>
    </div>
</section>

<!-- =============================================== Section D: How It Works -->
<section class="home-band home-band-alt" id="how-it-works">
    <div class="home-container">
        <div class="home-section-head">
            <p class="eyebrow">How It Works</p>
            <h2>Three simple steps to launch your handle</h2>
            <p class="home-section-lead">
                Go from registration to a shareable public identity in just a few minutes—no coding or website setup needed.
            </p>
        </div>

        <ol class="steps-grid">
            <li class="step-card">
                <span class="step-num" aria-hidden="true">01</span>
                <h3>Choose Your Handle</h3>
                <p>Create your account, verify your email address, and claim an available <code>@username</code> to reserve your permanent URL.</p>
            </li>
            <li class="step-card">
                <span class="step-num" aria-hidden="true">02</span>
                <h3>Build Your Profile</h3>
                <p>Add your name, bio, photo, cover banner, social links, and custom link cards, then pick your preferred preset theme.</p>
            </li>
            <li class="step-card">
                <span class="step-num" aria-hidden="true">03</span>
                <h3>Share Your Identity</h3>
                <p>Place your single Toyaab Handle link in bios, portfolios, CVs, or signatures, knowing you can edit or unlist it anytime.</p>
            </li>
        </ol>
    </div>
</section>

<!-- ============================================= Section E: Who Is It For? -->
<section class="home-band" id="who-it-is-for">
    <div class="home-container">
        <div class="home-section-head">
            <p class="eyebrow">Built For Everyone</p>
            <h2>Who Toyaab Handle is made for</h2>
            <p class="home-section-lead">
                Whether you are presenting a career track record, a creative body of work, or a business contact point, one clean handle keeps everything organized.
            </p>
        </div>

        <div class="audience-grid">
            <article class="audience-card">
                <h3>Professionals</h3>
                <p>Share an up-to-date career summary, title, LinkedIn, website, and optional work email from a single signature link.</p>
            </article>
            <article class="audience-card">
                <h3>Freelancers</h3>
                <p>Route prospective clients straight to your portfolio, booking calendar, testimonials, and preferred contact channels.</p>
            </article>
            <article class="audience-card">
                <h3>Content Creators</h3>
                <p>Gather your YouTube, newsletter, podcast, social profiles, and featured links into one fast page visitors can bookmark.</p>
            </article>
            <article class="audience-card">
                <h3>Entrepreneurs</h3>
                <p>Introduce yourself alongside clean links to each product, company, or initiative you are building.</p>
            </article>
            <article class="audience-card">
                <h3>Small Businesses</h3>
                <p>Publish a lightweight online contact card featuring your website, store link, WhatsApp contact, and social channels.</p>
            </article>
            <article class="audience-card">
                <h3>Students</h3>
                <p>Combine your academic focus, GitHub projects, CV link, and internship contact information before stepping into interviews.</p>
            </article>
            <article class="audience-card audience-card-wide">
                <div>
                    <h3>Personal Brands</h3>
                    <p>Maintain a consistent <code>@username</code>, custom visual style, and clear narrative across speaking engagements, collaborations, and press bios.</p>
                </div>
                <a class="btn btn-secondary" href="/register">Claim your personal handle</a>
            </article>
        </div>
    </div>
</section>

<!-- ============================== Section F: Interactive Profile Showcase -->
<section class="home-band home-band-alt" id="preview">
    <div class="home-container showcase-grid">
        <div class="showcase-copy">
            <p class="eyebrow">Live Interface Preview</p>
            <h2>Clean, structured, and easy to customise</h2>
            <p>
                Every Toyaab Handle public page renders cleanly without external bloat or heavy scripts.
                Switch themes below to preview how your profile adapts using built-in server-safe presets.
            </p>

            <div class="showcase-controls" role="group" aria-label="Preview profile theme">
                <button type="button" class="showcase-tab is-active" data-preview-theme="theme-default" aria-pressed="true">Default</button>
                <button type="button" class="showcase-tab" data-preview-theme="theme-clean" aria-pressed="false">Clean</button>
                <button type="button" class="showcase-tab" data-preview-theme="theme-professional" aria-pressed="false">Professional</button>
                <button type="button" class="showcase-tab" data-preview-theme="theme-creator" aria-pressed="false">Creator</button>
                <button type="button" class="showcase-tab" data-preview-theme="theme-dark" aria-pressed="false">Dark</button>
            </div>

            <ul class="showcase-points">
                <li><strong>5 cohesive themes</strong> paired with 4 background options and 4 button styles.</li>
                <li><strong>Fast on mobile networks</strong> with minimal CSS and optional uploaded images.</li>
                <li><strong>Built-in Copy &amp; Share</strong> right on your public card.</li>
            </ul>

            <div class="showcase-cta-row">
                <a class="btn btn-primary" href="/register">Create Your Handle</a>
                <a class="btn btn-secondary" href="/search">Try Handle Search</a>
            </div>
        </div>

        <div class="showcase-stage">
            <div class="identity showcase-identity theme-default bg-soft btns-rounded align-left avatar-rounded cards-elevated"
                 id="showcase-identity">
                <div class="identity-cover is-empty showcase-cover"></div>
                <div class="identity-card">
                    <div class="identity-head">
                        <div class="identity-avatar" aria-hidden="true"><span>DA</span></div>
                        <div class="identity-actions">
                            <span class="btn btn-secondary showcase-static-btn">Share profile</span>
                            <span class="btn showcase-static-btn">Copy link</span>
                        </div>
                    </div>
                    <p class="identity-name showcase-name">
                        Daniel Adeyemi
                        <span class="identity-badge" title="Email verified account">&#10003;</span>
                    </p>
                    <p class="identity-handle">@daniel_ux <span class="identity-pronouns">&middot; he/him</span></p>
                    <p class="identity-title">Senior UX Engineer</p>
                    <p class="identity-headline">Designing accessible web software and fast front-end architecture</p>
                    <p class="identity-bio">
                        Sharing portfolio notes, open-source UI kits, and consulting availability from one simple Toyaab Handle page.
                    </p>
                    <ul class="identity-meta">
                        <li>&#9906; Abuja / Remote</li>
                        <li>&#128279; danieladeyemi.dev</li>
                    </ul>
                    <ul class="identity-social">
                        <li><span class="social-chip">GitHub</span></li>
                        <li><span class="social-chip">LinkedIn</span></li>
                        <li><span class="social-chip">X (Twitter)</span></li>
                    </ul>
                </div>
                <div class="identity-links showcase-links">
                    <div class="identity-link">
                        <span class="identity-link-glyph" aria-hidden="true">&#128188;</span>
                        <span class="identity-link-label">Selected Case Studies</span>
                        <span class="identity-link-host">danieladeyemi.dev</span>
                    </div>
                    <div class="identity-link">
                        <span class="identity-link-glyph" aria-hidden="true">&#128221;</span>
                        <span class="identity-link-label">Accessibility Writing</span>
                        <span class="identity-link-host">notes.danieladeyemi.dev</span>
                    </div>
                    <div class="identity-link">
                        <span class="identity-link-glyph" aria-hidden="true">&#128197;</span>
                        <span class="identity-link-label">Schedule an Intro Call</span>
                        <span class="identity-link-host">cal.example.com</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ======================================== Section G: Privacy & Control -->
<section class="home-band" id="privacy">
    <div class="home-container privacy-grid">
        <div class="privacy-intro">
            <p class="eyebrow">Privacy &amp; Safety</p>
            <h2>Your Identity. Your Information. Your Control.</h2>
            <p>
                A public digital identity works best when you stay firmly in charge of what appears on your page,
                who can find it in search, and how visitors reach you.
            </p>
            <a class="home-text-link" href="/privacy">Read our Privacy Policy &rarr;</a>
        </div>

        <div class="privacy-pillars">
            <article class="privacy-item">
                <h3>Public or Unlisted visibility</h3>
                <p>Keep your handle discoverable in Toyaab Search, or switch to Unlisted so only people with your direct link can open it.</p>
            </article>
            <article class="privacy-item">
                <h3>Opt-in public contact details</h3>
                <p>Your private login email is never exposed. Optional contact email and phone numbers stay hidden unless you explicitly toggle them on.</p>
            </article>
            <article class="privacy-item">
                <h3>Independent search engine opt-in</h3>
                <p>Unlisted pages emit <code>noindex, nofollow</code> tags automatically, and public pages include a dedicated switch for external crawler indexing.</p>
            </article>
            <article class="privacy-item">
                <h3>Link checks, EXIF stripping &amp; reporting</h3>
                <p>Only standard web links are accepted, uploaded photos are re-encoded to strip metadata, and abuse or impersonation can be reported at <a href="/report">/report</a>.</p>
            </article>
        </div>
    </div>
</section>

<!-- =================================================== Section H: FAQ -->
<section class="home-band home-band-alt" id="faq">
    <div class="home-container">
        <div class="home-section-head home-section-head-center">
            <p class="eyebrow">Common Questions</p>
            <h2>Frequently Asked Questions</h2>
            <p class="home-section-lead">
                Clear, honest answers about handles, customization, privacy controls, and managing your account.
            </p>
        </div>

        <div class="faq-list" data-faq-accordion>
            <?php foreach ($faqItems as $index => $item): ?>
                <?php
                $num     = $index + 1;
                $btnId   = 'faq-trigger-' . $num;
                $panelId = 'faq-panel-' . $num;
                $isFirst = $index === 0;
                ?>
                <div class="faq-item<?= $isFirst ? ' is-open' : '' ?>">
                    <h3 class="faq-question">
                        <button type="button"
                                class="faq-trigger"
                                id="<?= e($btnId) ?>"
                                aria-expanded="<?= $isFirst ? 'true' : 'false' ?>"
                                aria-controls="<?= e($panelId) ?>">
                            <span class="faq-q-text"><?= e($item['question']) ?></span>
                            <span class="faq-chevron" aria-hidden="true"></span>
                        </button>
                    </h3>
                    <div class="faq-panel"
                         id="<?= e($panelId) ?>"
                         role="region"
                         aria-labelledby="<?= e($btnId) ?>">
                        <div class="faq-answer">
                            <p><?= e($item['answer']) ?></p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- =============================================== Section I: Final CTA -->
<section class="home-cta-band" id="get-started">
    <div class="home-container home-cta-inner">
        <p class="eyebrow home-cta-eyebrow">Get Started Today</p>
        <h2>Your Digital Identity Starts Here.</h2>
        <p class="home-cta-lead">
            Reserve your <code>@username</code>, organize your links and bio in minutes, and share one clean page everywhere online.
        </p>
        <div class="home-cta-actions">
            <a class="btn btn-cta-light" href="/register">Create Your Free Handle</a>
            <a class="home-cta-login" href="/login">Already have an account? Log in &rarr;</a>
        </div>
    </div>
</section>
