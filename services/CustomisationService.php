<?php
/**
 * Advanced Profile Customisation & Profile Sections Service (Phase 14.2).
 *
 * Preserves all 5 free Personal themes and 5 preset groups while adding:
 *   - 8 curated Pro/Business premium themes
 *   - Strict #RRGGBB custom colour overrides + auto-contrast ink helpers
 *   - Typography, spacing, container width, and avatar presentation controls
 *   - Structured custom profile sections (Pro: up to 5; Business: up to 15)
 *   - Zero arbitrary CSS/HTML/JS injection
 */

declare(strict_types=1);

require_once TH_ROOT . '/models/Profile.php';
require_once TH_ROOT . '/services/SubscriptionService.php';

// ------------------------------------------------------------ Theme Catalog --

/**
 * Built-in free themes available on every plan (Personal, Pro, Business).
 *
 * @return array<string,array{name:string,description:string,tier:string,font:string,preview:array{bg:string,card:string,accent:string,ink:string,line:string}}>
 */
function customisation_free_themes(): array
{
    return [
        'default' => [
            'name'        => 'Toyaab Default',
            'description' => 'Signature Toyaab electric blue with crisp white cards.',
            'tier'        => 'free',
            'font'        => 'system_sans',
            'preview'     => ['bg' => '#F8FAFC', 'card' => '#FFFFFF', 'accent' => '#2563EB', 'ink' => '#101828', 'line' => '#E2E8F0'],
        ],
        'clean' => [
            'name'        => 'Clean',
            'description' => 'Quiet monochrome clarity with generous white space.',
            'tier'        => 'free',
            'font'        => 'system_sans',
            'preview'     => ['bg' => '#FFFFFF', 'card' => '#FFFFFF', 'accent' => '#111827', 'ink' => '#111827', 'line' => '#ECECF1'],
        ],
        'professional' => [
            'name'        => 'Professional',
            'description' => 'Composed royal navy palette for work and leadership.',
            'tier'        => 'free',
            'font'        => 'system_sans',
            'preview'     => ['bg' => '#EFF6FF', 'card' => '#FFFFFF', 'accent' => '#1D3A8A', 'ink' => '#16233F', 'line' => '#DDE3F2'],
        ],
        'creator' => [
            'name'        => 'Creator',
            'description' => 'Warm terracotta accents for makers, artists, and writers.',
            'tier'        => 'free',
            'font'        => 'system_sans',
            'preview'     => ['bg' => '#FFF8F6', 'card' => '#FFFFFF', 'accent' => '#D9482B', 'ink' => '#221615', 'line' => '#F3DED7'],
        ],
        'dark' => [
            'name'        => 'Dark',
            'description' => 'Low-glare charcoal slate paired with crisp mint highlights.',
            'tier'        => 'free',
            'font'        => 'system_sans',
            'preview'     => ['bg' => '#0F141B', 'card' => '#151A23', 'accent' => '#4FD1A5', 'ink' => '#E8EEF5', 'line' => '#2A3340'],
        ],
    ];
}

/**
 * Curated premium themes unlocked by Pro and Business subscriptions.
 *
 * @return array<string,array{name:string,description:string,tier:string,font:string,preview:array{bg:string,card:string,accent:string,ink:string,line:string}}>
 */
function customisation_premium_themes(): array
{
    return [
        'minimal' => [
            'name'        => 'Minimal',
            'description' => 'Swiss-grid stone neutrality with razor-sharp contrast.',
            'tier'        => 'pro',
            'font'        => 'geometric_sans',
            'preview'     => ['bg' => '#F5F5F4', 'card' => '#FFFFFF', 'accent' => '#18181B', 'ink' => '#18181B', 'line' => '#E4E4E7'],
        ],
        'executive' => [
            'name'        => 'Executive',
            'description' => 'Deep Royal Blue authority with subtle slate dividers.',
            'tier'        => 'pro',
            'font'        => 'modern_serif',
            'preview'     => ['bg' => '#EFF4FB', 'card' => '#FFFFFF', 'accent' => '#123B8A', 'ink' => '#0F172A', 'line' => '#CBD5E1'],
        ],
        'modern_gradient' => [
            'name'        => 'Modern Gradient',
            'description' => 'Luminous indigo-to-blue canvas with crisp elevated cards.',
            'tier'        => 'pro',
            'font'        => 'geometric_sans',
            'preview'     => ['bg' => '#EEF2FF', 'card' => '#FFFFFF', 'accent' => '#4F46E5', 'ink' => '#1E1B4B', 'line' => '#C7D2FE'],
        ],
        'elegant' => [
            'name'        => 'Elegant',
            'description' => 'Warm gallery ivory and espresso serif sophistication.',
            'tier'        => 'pro',
            'font'        => 'editorial_serif',
            'preview'     => ['bg' => '#FBF8F3', 'card' => '#FFFDF9', 'accent' => '#7C4A2D', 'ink' => '#2C1E16', 'line' => '#E7DDD0'],
        ],
        'portfolio' => [
            'name'        => 'Portfolio',
            'description' => 'Studio-inspired sky-blue showcase built for case studies.',
            'tier'        => 'pro',
            'font'        => 'humanist_sans',
            'preview'     => ['bg' => '#F1F5F9', 'card' => '#FFFFFF', 'accent' => '#0284C7', 'ink' => '#0F172A', 'line' => '#CBD5E1'],
        ],
        'creator_pro' => [
            'name'        => 'Creator Pro',
            'description' => 'Vibrant rose-indigo gradient energy for public creators.',
            'tier'        => 'pro',
            'font'        => 'humanist_sans',
            'preview'     => ['bg' => '#FDF2F8', 'card' => '#FFFFFF', 'accent' => '#DB2777', 'ink' => '#3B0764', 'line' => '#FBCFE8'],
        ],
        'professional_dark' => [
            'name'        => 'Professional Dark',
            'description' => 'Midnight obsidian surface with crisp electric sky accents.',
            'tier'        => 'pro',
            'font'        => 'technical_mono',
            'preview'     => ['bg' => '#0B1120', 'card' => '#111827', 'accent' => '#38BDF8', 'ink' => '#F1F5F9', 'line' => '#1E293B'],
        ],
        'business_modern' => [
            'name'        => 'Business Modern',
            'description' => 'Structured enterprise slate and emerald trust highlights.',
            'tier'        => 'business',
            'font'        => 'humanist_sans',
            'preview'     => ['bg' => '#F8FAFC', 'card' => '#FFFFFF', 'accent' => '#0F766E', 'ink' => '#0F172A', 'line' => '#CBD5E1'],
        ],
    ];
}

/** @return array<string,array<string,mixed>> */
function customisation_all_themes(): array
{
    return customisation_free_themes() + customisation_premium_themes();
}

function customisation_is_premium_theme(string $theme): bool
{
    $premium = customisation_premium_themes();

    return isset($premium[$theme]);
}

function customisation_is_dark_theme(string $theme): bool
{
    return in_array($theme, ['dark', 'professional_dark'], true);
}

// ------------------------------------------ Typography, Layout & Colour Spec --

/** @return array<string,array{label:string,description:string}> */
function customisation_font_options(): array
{
    return [
        'system_sans'     => ['label' => 'System Sans',     'description' => 'Crisp native device sans-serif (zero extra font weight).'],
        'geometric_sans'  => ['label' => 'Geometric Sans',  'description' => 'Clean modern geometric display and body proportions.'],
        'humanist_sans'   => ['label' => 'Humanist Sans',   'description' => 'Warm, readable editorial proportions for long bios.'],
        'editorial_serif' => ['label' => 'Editorial Serif', 'description' => 'Classic book serif headings paired with readable copy.'],
        'modern_serif'    => ['label' => 'Modern Serif',    'description' => 'Confident executive serif titles and structured body text.'],
        'technical_mono'  => ['label' => 'Technical Mono',  'description' => 'Precision monospace titles for builders and engineers.'],
    ];
}

/** @return array<string,string> */
function customisation_title_sizes(): array
{
    return [
        'sm' => 'Compact',
        'md' => 'Standard',
        'lg' => 'Bold Large',
    ];
}

/** @return array<string,string> */
function customisation_spacing_options(): array
{
    return [
        'compact'     => 'Compact',
        'comfortable' => 'Comfortable',
        'spacious'    => 'Spacious',
    ];
}

/** @return array<string,string> */
function customisation_width_options(): array
{
    return [
        'narrow'   => 'Narrow Focus (560px)',
        'standard' => 'Standard (680px)',
        'wide'     => 'Wide Showcase (820px)',
    ];
}

/** @return array<string,string> */
function customisation_avatar_presentations(): array
{
    return [
        'standard' => 'Classic Frame',
        'ring'     => 'Accent Halo Ring',
        'elevated' => 'Elevated Shadow',
    ];
}

/** @return array<string,string> */
function customisation_text_align_options(bool $advancedAllowed): array
{
    $options = [
        'left'   => 'Left aligned',
        'center' => 'Centered',
    ];
    if ($advancedAllowed) {
        $options['right'] = 'Right aligned';
    }

    return $options;
}

/** @return array<string,array{label:string,hint:string,css_var:string,default_key:string}> */
function customisation_color_fields(): array
{
    return [
        'bg_color'      => ['label' => 'Page background',   'hint' => 'Canvas background behind your profile card', 'css_var' => '--p-page',   'default_key' => 'bg'],
        'accent_color'  => ['label' => 'Accent colour',     'hint' => 'Verified badge, highlights, and accent rings', 'css_var' => '--p-accent', 'default_key' => 'accent'],
        'text_color'    => ['label' => 'Primary text',      'hint' => 'Display name, headings, and body copy',     'css_var' => '--p-ink',    'default_key' => 'ink'],
        'button_color'  => ['label' => 'Button colour',     'hint' => 'Share button and primary action fills',     'css_var' => '--p-btn-bg', 'default_key' => 'accent'],
        'card_bg_color' => ['label' => 'Card background',   'hint' => 'Profile card, link cards, and sections',    'css_var' => '--p-card',   'default_key' => 'card'],
        'border_color'  => ['label' => 'Border & dividers', 'hint' => 'Card outlines and section separators',      'css_var' => '--p-line',   'default_key' => 'line'],
    ];
}

/** Default advanced customisation values. @return array<string,?string> */
function customisation_defaults(): array
{
    return [
        'font_family'         => 'system_sans',
        'title_size'          => 'md',
        'content_spacing'     => 'comfortable',
        'profile_width'       => 'standard',
        'avatar_presentation' => 'standard',
        'bg_color'            => null,
        'accent_color'        => null,
        'text_color'          => null,
        'button_color'        => null,
        'card_bg_color'       => null,
        'border_color'        => null,
    ];
}

/**
 * Strictly validate an optional #RRGGBB hex color.
 * Empty values return ['valid' => true, 'hex' => null] meaning "inherit theme default".
 *
 * @return array{valid:bool,hex:?string}
 */
function customisation_normalize_hex(?string $raw): array
{
    $clean = trim((string) ($raw ?? ''));
    if ($clean === '') {
        return ['valid' => true, 'hex' => null];
    }

    if (preg_match('/^#[0-9A-Fa-f]{6}$/', $clean) !== 1) {
        return ['valid' => false, 'hex' => null];
    }

    return ['valid' => true, 'hex' => strtoupper($clean)];
}

/** Return crisp #0F172A or #FFFFFF ink for maximum contrast against a #RRGGBB fill. */
function customisation_contrast_ink(string $hex): string
{
    if (preg_match('/^#([0-9A-Fa-f]{2})([0-9A-Fa-f]{2})([0-9A-Fa-f]{2})$/', $hex, $m) !== 1) {
        return '#FFFFFF';
    }

    $r = hexdec($m[1]) / 255;
    $g = hexdec($m[2]) / 255;
    $b = hexdec($m[3]) / 255;

    $lin = static fn (float $c): float => $c <= 0.03928 ? $c / 12.92 : pow(($c + 0.055) / 1.055, 2.4);
    $lum = 0.2126 * $lin($r) + 0.7152 * $lin($g) + 0.0722 * $lin($b);

    return $lum > 0.42 ? '#0F172A' : '#FFFFFF';
}

// ------------------------------------------------------ Entitlement Helpers --

/**
 * Resolve central Phase 13 entitlements for customisation & profile sections.
 *
 * @return array{plan_slug:string,plan_name:string,advanced_customisation:bool,max_sections:int}
 */
function customisation_user_entitlements(int $userId): array
{
    if ($userId <= 0) {
        return [
            'plan_slug'              => 'personal',
            'plan_name'              => 'Personal',
            'advanced_customisation' => false,
            'max_sections'           => 0,
        ];
    }

    $plan        = th_user_plan($userId);
    $hasAdvanced = th_user_has_feature($userId, 'advanced_customisation');
    $maxSections = $hasAdvanced
        ? max(0, th_user_feature_limit($userId, 'max_profile_sections', 5))
        : 0;

    return [
        'plan_slug'              => strtolower((string) ($plan['slug'] ?? 'personal')),
        'plan_name'              => (string) ($plan['name'] ?? 'Personal'),
        'advanced_customisation' => $hasAdvanced,
        'max_sections'           => $maxSections,
    ];
}

// ----------------------------------------- Validation & Persistence Layer ----

/**
 * Validate combined basic presets + Pro/Business customisation fields.
 *
 * @param array<string,mixed> $input
 * @return array{errors:array<string,string>,appearance:array<string,string>,customisation:?array<string,?string>,entitlement_blocked:bool}
 */
function customisation_validate_submission(int $userId, array $input): array
{
    $entitlements = customisation_user_entitlements($userId);
    $hasAdvanced  = $entitlements['advanced_customisation'];
    $freeThemes   = customisation_free_themes();
    $allThemes    = customisation_all_themes();
    $styleSpecs   = profile_style_options();

    $errors  = [];
    $blocked = false;

    $rawTheme = th_clean(th_str($input['theme'] ?? null, 'default'));
    if (!isset($allThemes[$rawTheme])) {
        $rawTheme = 'default';
    }
    if (!$hasAdvanced && customisation_is_premium_theme($rawTheme)) {
        $blocked = true;
        $errors['theme'] = 'Premium themes require a Pro or Business subscription.';
        $rawTheme = 'default';
    }

    $appearance = ['theme' => isset($freeThemes[$rawTheme]) || $hasAdvanced ? $rawTheme : 'default'];
    foreach ($styleSpecs as $col => $spec) {
        $val = th_clean(th_str($input[$col] ?? null));
        if ($col === 'text_align') {
            $allowedAligns = customisation_text_align_options($hasAdvanced);
            if ($val === 'right' && !$hasAdvanced) {
                $blocked = true;
                $errors['text_align'] = 'Right-aligned editorial layout requires Pro or Business.';
                $val = $spec['default'];
            }
            $appearance[$col] = isset($allowedAligns[$val]) ? $val : $spec['default'];
        } else {
            $appearance[$col] = isset($spec['options'][$val]) ? $val : $spec['default'];
        }
    }

    // Check if a Personal user attempted to submit non-default advanced fields or colors.
    $defaults     = customisation_defaults();
    $fonts        = customisation_font_options();
    $titleSizes   = customisation_title_sizes();
    $spacings     = customisation_spacing_options();
    $widths       = customisation_width_options();
    $avatarPres   = customisation_avatar_presentations();

    $fontFamily         = th_clean(th_str($input['font_family'] ?? null, $defaults['font_family']));
    $titleSize          = th_clean(th_str($input['title_size'] ?? null, $defaults['title_size']));
    $contentSpacing     = th_clean(th_str($input['content_spacing'] ?? null, $defaults['content_spacing']));
    $profileWidth       = th_clean(th_str($input['profile_width'] ?? null, $defaults['profile_width']));
    $avatarPresentation = th_clean(th_str($input['avatar_presentation'] ?? null, $defaults['avatar_presentation']));

    $fontFamily         = isset($fonts[$fontFamily]) ? $fontFamily : $defaults['font_family'];
    $titleSize          = isset($titleSizes[$titleSize]) ? $titleSize : $defaults['title_size'];
    $contentSpacing     = isset($spacings[$contentSpacing]) ? $contentSpacing : $defaults['content_spacing'];
    $profileWidth       = isset($widths[$profileWidth]) ? $profileWidth : $defaults['profile_width'];
    $avatarPresentation = isset($avatarPres[$avatarPresentation]) ? $avatarPresentation : $defaults['avatar_presentation'];

    $colors = [];
    foreach (customisation_color_fields() as $field => $meta) {
        $useDefaultFlag = !empty($input[$field . '_default']);
        if ($useDefaultFlag) {
            $colors[$field] = null;
            continue;
        }
        $norm = customisation_normalize_hex(th_str($input[$field] ?? null));
        if (!$norm['valid']) {
            $errors[$field] = $meta['label'] . ' must be a valid 6-digit hex colour such as #2563EB, or left blank for theme default.';
        }
        $colors[$field] = $norm['hex'];
    }

    if (!$hasAdvanced) {
        $touchedAdvanced = ($fontFamily !== $defaults['font_family'])
            || ($titleSize !== $defaults['title_size'])
            || ($contentSpacing !== $defaults['content_spacing'])
            || ($profileWidth !== $defaults['profile_width'])
            || ($avatarPresentation !== $defaults['avatar_presentation']);

        foreach ($colors as $hex) {
            if ($hex !== null) {
                $touchedAdvanced = true;
                break;
            }
        }

        if ($touchedAdvanced) {
            $blocked = true;
            $errors['advanced'] = 'Custom colours, typography, and layout width controls require Pro or Business.';
        }

        return [
            'errors'              => $errors,
            'appearance'          => $appearance,
            'customisation'       => null,
            'entitlement_blocked' => $blocked,
        ];
    }

    return [
        'errors'              => $errors,
        'appearance'          => $appearance,
        'customisation'       => array_merge([
            'font_family'         => $fontFamily,
            'title_size'          => $titleSize,
            'content_spacing'     => $contentSpacing,
            'profile_width'       => $profileWidth,
            'avatar_presentation' => $avatarPresentation,
        ], $colors),
        'entitlement_blocked' => $blocked,
    ];
}

// ------------------------------------------- Resolved Profile Visual Output --

/**
 * Resolve stored customisation row for a profile, respecting owner's active plan
 * while preserving underlying database rows intact if a user ever downgrades.
 *
 * @return array{appearance:array<string,string>,customisation:array<string,?string>,style_class:string,style_inline:string,entitled:bool}
 */
function customisation_resolve_for_profile(?array $profile, ?int $userId = null): array
{
    $profile  ??= [];
    $profileId = (int) ($profile['id'] ?? 0);
    $ownerId   = $userId ?? (int) ($profile['user_id'] ?? 0);
    $entitled  = $ownerId > 0 ? th_user_has_feature($ownerId, 'advanced_customisation') : false;

    $rawTheme   = (string) ($profile['theme'] ?? 'default');
    $freeThemes = customisation_free_themes();
    $allThemes  = customisation_all_themes();

    if ($entitled) {
        $resolvedTheme = isset($allThemes[$rawTheme]) ? $rawTheme : 'default';
    } else {
        $resolvedTheme = isset($freeThemes[$rawTheme]) ? $rawTheme : 'default';
    }

    $appearance = ['theme' => $resolvedTheme];
    foreach (profile_style_options() as $column => $spec) {
        $val = (string) ($profile[$column] ?? '');
        if ($column === 'text_align') {
            $opts = customisation_text_align_options($entitled);
            $appearance[$column] = isset($opts[$val]) ? $val : $spec['default'];
        } else {
            $appearance[$column] = isset($spec['options'][$val]) ? $val : $spec['default'];
        }
    }

    $custom = customisation_defaults();
    if ($entitled && $profileId > 0) {
        $stored = profile_customisation_find($profileId);
        if (is_array($stored)) {
            $fonts      = customisation_font_options();
            $sizes      = customisation_title_sizes();
            $spacings   = customisation_spacing_options();
            $widths     = customisation_width_options();
            $avatars    = customisation_avatar_presentations();

            if (isset($fonts[(string) ($stored['font_family'] ?? '')])) {
                $custom['font_family'] = (string) $stored['font_family'];
            }
            if (isset($sizes[(string) ($stored['title_size'] ?? '')])) {
                $custom['title_size'] = (string) $stored['title_size'];
            }
            if (isset($spacings[(string) ($stored['content_spacing'] ?? '')])) {
                $custom['content_spacing'] = (string) $stored['content_spacing'];
            }
            if (isset($widths[(string) ($stored['profile_width'] ?? '')])) {
                $custom['profile_width'] = (string) $stored['profile_width'];
            }
            if (isset($avatars[(string) ($stored['avatar_presentation'] ?? '')])) {
                $custom['avatar_presentation'] = (string) $stored['avatar_presentation'];
            }
            foreach (customisation_color_fields() as $field => $meta) {
                $norm = customisation_normalize_hex(isset($stored[$field]) ? (string) $stored[$field] : null);
                $custom[$field] = ($norm['valid'] && $norm['hex'] !== null) ? $norm['hex'] : null;
            }
        }
    }

    $classes = [
        'theme-' . $appearance['theme'],
        'bg-' . $appearance['background_style'],
        'btns-' . $appearance['button_style'],
        'align-' . $appearance['text_align'],
        'avatar-' . $appearance['avatar_shape'],
        'cards-' . $appearance['card_style'],
        'font-' . $custom['font_family'],
        'title-' . $custom['title_size'],
        'space-' . $custom['content_spacing'],
        'width-' . $custom['profile_width'],
        'avatarfx-' . $custom['avatar_presentation'],
    ];

    if ($entitled && $custom['bg_color'] !== null) {
        $classes[] = 'has-custom-bg';
    }

    $inlineStyle = $entitled ? customisation_build_inline_css_vars($custom) : '';

    return [
        'appearance'    => $appearance,
        'customisation' => $custom,
        'style_class'   => implode(' ', $classes),
        'style_inline'  => $inlineStyle,
        'entitled'      => $entitled,
    ];
}

/**
 * Emit strictly validated #RRGGBB CSS custom properties for .identity.
 * Only hardcoded property names and /^#[0-9A-Fa-f]{6}$/ values can ever pass.
 *
 * @param array<string,?string> $custom
 */
function customisation_build_inline_css_vars(array $custom): string
{
    $pairs = [];

    foreach (customisation_color_fields() as $field => $meta) {
        $norm = customisation_normalize_hex($custom[$field] ?? null);
        if (!$norm['valid'] || $norm['hex'] === null) {
            continue;
        }
        $hex     = $norm['hex'];
        $pairs[] = $meta['css_var'] . ':' . $hex;

        if ($field === 'accent_color') {
            $pairs[] = '--p-accent-ink:' . customisation_contrast_ink($hex);
        } elseif ($field === 'button_color') {
            $pairs[] = '--p-btn-ink:' . customisation_contrast_ink($hex);
        } elseif ($field === 'text_color') {
            $pairs[] = '--p-soft:color-mix(in srgb,' . $hex . ' 72%,transparent)';
        }
    }

    return $pairs !== [] ? implode(';', $pairs) : '';
}

// ------------------------------------------------- Profile Sections Domain ----

/** @return array<string,array{label:string,description:string,placeholder:string,item_hint:string}> */
function customisation_section_types(): array
{
    return [
        'about_me' => [
            'label'       => 'About Me',
            'description' => 'Extended personal introduction, ethos, or focus areas.',
            'placeholder' => 'Tell visitors more about what drives your work or craft.',
            'item_hint'   => 'Optional bullet highlights (Label | Detail | Optional https://link)',
        ],
        'biography' => [
            'label'       => 'Biography',
            'description' => 'Longer career story, background, or founder note.',
            'placeholder' => 'Share your career journey or notable turning points.',
            'item_hint'   => 'Optional milestones (Year | Milestone | Optional https://link)',
        ],
        'services' => [
            'label'       => 'Services',
            'description' => 'Consulting packages, retainers, or client deliverables.',
            'placeholder' => 'Summarise how clients or teams can work with you.',
            'item_hint'   => 'One per line: Service Name | Scope or pricing note | Optional https://link',
        ],
        'skills' => [
            'label'       => 'Skills & Stack',
            'description' => 'Core disciplines, technologies, or certifications.',
            'placeholder' => 'Brief summary of your primary craft.',
            'item_hint'   => 'One per line: Skill Name | Level or focus (e.g. Product Strategy | 8+ yrs)',
        ],
        'portfolio' => [
            'label'       => 'Portfolio',
            'description' => 'Selected works, case studies, or shipped launches.',
            'placeholder' => 'Introduce your featured work.',
            'item_hint'   => 'One per line: Project Title | Role & outcome | https://example.com',
        ],
        'featured_links' => [
            'label'       => 'Featured Links',
            'description' => 'Curated articles, press interviews, or flagship tools.',
            'placeholder' => 'Highlight essential external reading or media.',
            'item_hint'   => 'One per line: Title | Publisher or context | https://example.com',
        ],
        'achievements' => [
            'label'       => 'Achievements',
            'description' => 'Awards, talks, fellowships, and published milestones.',
            'placeholder' => 'Notable recognition or honours.',
            'item_hint'   => 'One per line: Award or Talk | Issuer & year | Optional https://link',
        ],
        'education' => [
            'label'       => 'Education',
            'description' => 'Academic degrees, fellowships, or executive credentials.',
            'placeholder' => 'Formal academic background.',
            'item_hint'   => 'One per line: Degree or Programme | Institution & years',
        ],
        'experience' => [
            'label'       => 'Experience',
            'description' => 'Leadership positions, roles held, and advisory boards.',
            'placeholder' => 'Overview of current and past roles.',
            'item_hint'   => 'One per line: Role & Organisation | Dates & highlight | Optional https://link',
        ],
        'projects' => [
            'label'       => 'Projects',
            'description' => 'Ongoing products, initiatives, or open-source software.',
            'placeholder' => 'Active ventures and side projects.',
            'item_hint'   => 'One per line: Project Name | Status or summary | https://example.com',
        ],
        'contact_info' => [
            'label'       => 'Contact & Availability',
            'description' => 'Office hours, booking channels, or studio desk details.',
            'placeholder' => 'Share response hours or collaboration criteria.',
            'item_hint'   => 'One per line: Channel or Hours | Detail | Optional https://booking-link',
        ],
    ];
}

function customisation_clean_multiline(?string $raw, int $maxLen): string
{
    $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string) ($raw ?? '')) ?? '';
    $clean = str_replace(["\r\n", "\r"], "\n", $clean);
    $clean = trim($clean);
    if (mb_strlen($clean) > $maxLen) {
        $clean = mb_substr($clean, 0, $maxLen);
    }

    return $clean;
}

/**
 * Parse multiline structured section items (`Title | Detail | https://url`).
 *
 * @return array{items:array<int,array{label:string,meta:?string,url:?string}>,error:?string}
 */
function customisation_parse_items_text(?string $raw): array
{
    $clean = customisation_clean_multiline($raw, 3000);
    if ($clean === '') {
        return ['items' => [], 'error' => null];
    }

    $lines = preg_split('/\n+/', $clean) ?: [];
    $items = [];
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '') {
            continue;
        }
        $parts = array_map('trim', explode('|', $trimmed, 3));
        $label = th_clean($parts[0] ?? '');
        $meta  = isset($parts[1]) ? th_clean($parts[1]) : '';
        $rawUrl = isset($parts[2]) ? trim($parts[2]) : '';

        if ($label === '') {
            continue;
        }
        if (mb_strlen($label) > 100) {
            $label = mb_substr($label, 0, 100);
        }
        if (mb_strlen($meta) > 140) {
            $meta = mb_substr($meta, 0, 140);
        }

        $safeUrl = null;
        if ($rawUrl !== '') {
            $safeUrl = profile_normalize_url($rawUrl);
            if ($safeUrl === null) {
                return [
                    'items' => [],
                    'error' => 'Any link URL inside section items must start with https:// or http://.',
                ];
            }
        }

        $items[] = [
            'label' => $label,
            'meta'  => $meta !== '' ? $meta : null,
            'url'   => $safeUrl,
        ];

        if (count($items) >= 12) {
            break;
        }
    }

    return ['items' => $items, 'error' => null];
}

/**
 * Turn stored `items_json` back into clean editable text lines.
 */
function customisation_decode_section_items(?string $itemsJson): array
{
    if ($itemsJson === null || trim($itemsJson) === '') {
        return [];
    }

    $decoded = json_decode($itemsJson, true);
    if (!is_array($decoded)) {
        return [];
    }

    $safe = [];
    foreach ($decoded as $item) {
        if (!is_array($item)) {
            continue;
        }
        $label = th_clean(isset($item['label']) ? (string) $item['label'] : '');
        if ($label === '') {
            continue;
        }
        $meta = isset($item['meta']) ? th_clean((string) $item['meta']) : '';
        $url  = isset($item['url']) && is_string($item['url']) ? profile_normalize_url($item['url']) : null;
        $safe[] = [
            'label' => mb_substr($label, 0, 100),
            'meta'  => $meta !== '' ? mb_substr($meta, 0, 140) : null,
            'url'   => $url,
        ];
    }

    return $safe;
}

function customisation_format_items_text(?string $itemsJson): string
{
    $lines = [];
    foreach (customisation_decode_section_items($itemsJson) as $item) {
        $parts = [$item['label']];
        if (!empty($item['meta'])) {
            $parts[] = $item['meta'];
        } elseif (!empty($item['url'])) {
            $parts[] = '';
        }
        if (!empty($item['url'])) {
            $parts[] = $item['url'];
        }
        $lines[] = implode(' | ', $parts);
    }

    return implode("\n", $lines);
}

/**
 * Validate add/update profile section form submission.
 *
 * @param array<string,mixed> $input
 * @return array{0:array<string,string>,1:array<string,mixed>}
 */
function customisation_validate_section(array $input): array
{
    $types  = customisation_section_types();
    $errors = [];

    $type     = th_clean(th_str($input['section_type'] ?? null));
    $title    = th_clean(th_str($input['title'] ?? null));
    $subtitle = th_clean(th_str($input['subtitle'] ?? null));
    $body     = customisation_clean_multiline(isset($input['body']) ? (string) $input['body'] : null, 2000);
    $parsed   = customisation_parse_items_text(isset($input['items_text']) ? (string) $input['items_text'] : null);

    if (!isset($types[$type])) {
        $errors['section_type'] = 'Select a supported section type.';
    }

    if ($title === '') {
        $errors['title'] = 'Give this section a heading.';
    } elseif (mb_strlen($title) > 120) {
        $errors['title'] = 'Keep section headings to 120 characters or fewer.';
    }

    if (mb_strlen($subtitle) > 160) {
        $errors['subtitle'] = 'Keep the subtitle to 160 characters or fewer.';
    }

    if ($parsed['error'] !== null) {
        $errors['items_text'] = $parsed['error'];
    }

    if ($body === '' && $parsed['items'] === [] && !isset($errors['items_text'])) {
        $errors['body'] = 'Add summary text or at least one structured item so the section is not empty.';
    }

    $itemsJson = $parsed['items'] !== []
        ? json_encode($parsed['items'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        : null;

    return [$errors, [
        'section_type' => isset($types[$type]) ? $type : 'about_me',
        'title'        => mb_substr($title, 0, 120),
        'subtitle'     => $subtitle !== '' ? mb_substr($subtitle, 0, 160) : null,
        'body'         => $body !== '' ? $body : null,
        'items_json'   => is_string($itemsJson) ? $itemsJson : null,
        'is_visible'   => !empty($input['is_visible']),
    ]];
}

function customisation_section_move(int $profileId, int $sectionId, string $direction): bool
{
    $sections = profile_sections_all($profileId);
    $ids      = array_map(static fn (array $row): int => (int) $row['id'], $sections);
    $index    = array_search($sectionId, $ids, true);

    if ($index === false) {
        return false;
    }

    $target = $direction === 'up' ? $index - 1 : $index + 1;
    if ($target < 0 || $target >= count($ids)) {
        return false;
    }

    [$ids[$index], $ids[$target]] = [$ids[$target], $ids[$index]];
    foreach ($ids as $pos => $id) {
        profile_section_set_position($id, $profileId, $pos);
    }

    return true;
}

/** Shape visible sections for public rendering, respecting plan allowance. */
function customisation_public_sections(int $profileId, int $userId): array
{
    if ($profileId <= 0 || $userId <= 0) {
        return [];
    }

    $ent = customisation_user_entitlements($userId);
    if (!$ent['advanced_customisation'] || $ent['max_sections'] <= 0) {
        return [];
    }

    $types   = customisation_section_types();
    $rows    = array_slice(profile_sections_visible($profileId), 0, $ent['max_sections']);
    $shaped  = [];

    foreach ($rows as $row) {
        $type = (string) ($row['section_type'] ?? 'about_me');
        $shaped[] = [
            'id'         => (int) $row['id'],
            'type'       => isset($types[$type]) ? $type : 'about_me',
            'type_label' => $types[$type]['label'] ?? 'Section',
            'title'      => (string) ($row['title'] ?? ''),
            'subtitle'   => !empty($row['subtitle']) ? (string) $row['subtitle'] : null,
            'body'       => !empty($row['body']) ? (string) $row['body'] : null,
            'items'      => customisation_decode_section_items(isset($row['items_json']) ? (string) $row['items_json'] : null),
        ];
    }

    return $shaped;
}
