<?php
/**
 * Homepage + static informational pages.
 */

declare(strict_types=1);

function home_faq_items(): array
{
    return [
        [
            'question' => 'What is Toyaab Handle?',
            'answer'   => 'Toyaab Handle is a standalone digital identity service where you can claim a unique @username and publish a fast, clean public profile page containing your name, bio, photos, contact options, website, social accounts, and custom links—without social feeds, follower counts, or distractions.',
        ],
        [
            'question' => 'How does Toyaab Handle work?',
            'answer'   => 'You create an account, claim an available @username, and customize your public profile from your dashboard. Once saved, your page is immediately reachable at a single memorable URL that you can share anywhere online.',
        ],
        [
            'question' => 'Is Toyaab Handle free to use?',
            'answer'   => 'Yes, it is currently free to create an account, claim an available handle, build your profile, add links, and customize your page theme. Future ecosystem features or optional plans have not been finalized and would be communicated clearly if introduced later.',
        ],
        [
            'question' => 'How do I create a Toyaab Handle?',
            'answer'   => 'Open the registration page, enter your name, desired @username, email address, and password, and verify your email if prompted. Once signed in, you can check availability if you have not claimed yet and complete your profile from the dashboard.',
        ],
        [
            'question' => 'Can I choose my own username?',
            'answer'   => 'Yes. You can pick any available username between 3 and 30 characters that starts with a letter and uses ASCII letters, numbers, or underscores. Uppercase display casing is preserved visually while uniqueness is enforced case-insensitively, excluding reserved system and brand names.',
        ],
        [
            'question' => 'What will my public profile URL look like?',
            'answer'   => 'Your public identity page uses the format ' . rtrim((string) th_config('app.handle_url', 'https://handle.toyaab.com'), '/') . '/@username — for example, ' . rtrim((string) th_config('app.handle_url', 'https://handle.toyaab.com'), '/') . '/@toheeb.',
        ],
        [
            'question' => 'Can I customise my profile?',
            'answer'   => 'Yes. From the Customize screen in your dashboard, you can choose between 5 color themes (Default, Clean, Professional, Creator, and Dark), 4 background styles, 4 button shapes, left or center text alignment, 3 avatar shapes, and 3 link card styles, alongside uploading your own photo and cover banner.',
        ],
        [
            'question' => 'Can I add social media links and websites?',
            'answer'   => 'Yes. You can add your primary website URL, connect up to 8 major social platforms (Facebook, X, Instagram, LinkedIn, GitHub, YouTube, TikTok, and WhatsApp), and manage up to 50 custom link cards with icons, ordering controls, and per-link show/hide toggles.',
        ],
        [
            'question' => 'Can I control what information is shown publicly?',
            'answer'   => 'Yes. Every descriptive profile field is optional, public contact email and phone numbers are only displayed if you explicitly check the setting to show them, and you can switch your overall profile visibility between Public and Unlisted or control search indexing independently.',
        ],
        [
            'question' => 'Can I change my username later?',
            'answer'   => 'Not through self-service settings at the moment. Currently, a handle is claimed once per account and remains permanent while handle-change and release rules are planned for a future phase.',
        ],
        [
            'question' => 'Can I delete or deactivate my account?',
            'answer'   => 'Self-service account deletion is not yet available directly inside Account Settings. At any time, you can switch your profile to Unlisted and clear optional details, or contact Support through the Contact page if you need your account deactivated or removed.',
        ],
        [
            'question' => 'Who can use Toyaab Handle?',
            'answer'   => 'Anyone who wants a clear online presence—including individuals, working professionals, freelancers, content creators, entrepreneurs, small businesses, students, and personal brands.',
        ],
        [
            'question' => 'Do I need to install an app?',
            'answer'   => 'No app installation is required. Both your public profile page and your management dashboard work directly in any modern mobile or desktop web browser.',
        ],
        [
            'question' => 'How do I contact support?',
            'answer'   => 'You can visit our Contact & Support page for account inquiries or use the public Reporting form (/report) to flag impersonation, spam, abusive content, or malicious links for moderation review.',
        ],
    ];
}

function home_index(): void
{
    $isAnonymous = !function_exists('th_auth_user') || th_auth_user() === null;
    if ($isAnonymous) {
        th_public_cache_headers(600);
    }

    $siteUrl  = th_url('/');
    $faqItems = home_faq_items();

    $faqEntities = [];
    foreach ($faqItems as $item) {
        $faqEntities[] = [
            '@type'          => 'Question',
            'name'           => $item['question'],
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text'  => $item['answer'],
            ],
        ];
    }

    $jsonLd = [
        '@context' => 'https://schema.org',
        '@graph'   => [
            [
                '@type'       => 'WebSite',
                'name'        => th_config('app.name', 'Toyaab Handle'),
                'url'         => $siteUrl,
                'description' => 'Claim your unique @username on Toyaab Handle and publish a fast, clean digital identity page with your bio, links, and privacy controls.',
                'potentialAction' => [
                    '@type'       => 'SearchAction',
                    'target'      => th_url('/search') . '?q={search_term_string}',
                    'query-input' => 'required name=search_term_string',
                ],
            ],
            [
                '@type'      => 'FAQPage',
                'mainEntity' => $faqEntities,
            ],
        ],
    ];

    th_view('home', [
        'title'           => 'Toyaab Handle - One Handle. Your Digital Identity.',
        'description'     => 'Claim your unique @username on Toyaab Handle. Build a fast, customizable public digital identity page for your bio, links, and contact details.',
        'canonical'       => $siteUrl,
        'og_type'         => 'website',
        'twitter_card'    => 'summary',
        'json_ld'         => $jsonLd,
        'home_styles'     => true,
        'home_scripts'    => true,
        'full_bleed_main' => true,
        'faq_items'       => $faqItems,
    ]);
}

function home_privacy(): void
{
    th_public_cache_headers(3600);

    th_view('legal/privacy', [
        'title'       => 'Privacy Policy - Toyaab Handle',
        'description' => 'Learn how Toyaab Handle handles account data, optional public contact fields, visibility controls, and uploaded media.',
        'canonical'   => th_url('/privacy'),
        'og_type'     => 'website',
    ]);
}

function home_terms(): void
{
    th_public_cache_headers(3600);

    th_view('legal/terms', [
        'title'       => 'Terms of Service - Toyaab Handle',
        'description' => 'Terms, handle ownership rules, acceptable use guidelines, and moderation policies for Toyaab Handle.',
        'canonical'   => th_url('/terms'),
        'og_type'     => 'website',
    ]);
}

function home_contact(): void
{
    th_public_cache_headers(3600);

    th_view('legal/contact', [
        'title'       => 'Contact & Support - Toyaab Handle',
        'description' => 'Get help with your Toyaab Handle account or submit a moderation report.',
        'canonical'   => th_url('/contact'),
        'og_type'     => 'website',
    ]);
}

/** Simple health check used during development and deployment. */
function home_health(): void
{
    $payload = [
        'app'      => th_config('app.name'),
        'status'   => 'ok',
        'database' => th_db_available() ? 'connected' : 'unavailable',
        'time'     => gmdate('c'),
    ];

    if (th_config('app.debug')) {
        $payload['env'] = th_config('app.env');
        $payload['php'] = PHP_VERSION;
    }

    th_json($payload);
}
