<?php
/**
 * Dedicated Profile Customisation & Sections Studio (/dashboard/profile/customise - Phase 14.2).
 *
 * All users retain full control over the 5 free themes and basic style presets.
 * Pro and Business plans unlock 8 premium themes, validated custom hex colours,
 * typography/spacing/width controls, and structured profile sections (5 / 15 max).
 */

$errors              = th_errors();
$entitlements        = $entitlements ?? ['plan_slug' => 'personal', 'plan_name' => 'Personal', 'advanced_customisation' => false, 'max_sections' => 0];
$hasAdvanced         = !empty($entitlements['advanced_customisation']);
$maxSections         = (int) ($entitlements['max_sections'] ?? 0);
$planName            = (string) ($entitlements['plan_name'] ?? 'Personal');
$freeThemes          = $freeThemes ?? [];
$premiumThemes       = $premiumThemes ?? [];
$allThemes           = $allThemes ?? ($freeThemes + $premiumThemes);
$styleOptions        = $styleOptions ?? [];
$textAlignOptions    = $textAlignOptions ?? ['left' => 'Left aligned', 'center' => 'Centered'];
$fontOptions         = $fontOptions ?? [];
$titleSizes          = $titleSizes ?? [];
$spacingOptions      = $spacingOptions ?? [];
$widthOptions        = $widthOptions ?? [];
$avatarPresentations = $avatarPresentations ?? [];
$colorFields         = $colorFields ?? [];
$sectionTypes        = $sectionTypes ?? [];
$appearance          = $appearance ?? ['theme' => 'default', 'background_style' => 'plain', 'button_style' => 'rounded', 'text_align' => 'left', 'avatar_shape' => 'circle', 'card_style' => 'flat'];
$customisation       = $customisation ?? [];
$sections            = $sections ?? [];
$editingSectionId    = (int) ($editingSectionId ?? 0);
$previewSocial       = $previewSocial ?? [];
$previewCustom       = $previewCustom ?? [];

$old = static function (string $field, string $fallback = ''): string {
    $value = th_old($field, '__none__');

    return $value !== '__none__' ? $value : $fallback;
};

$activeThemeKey   = $old('theme', (string) ($appearance['theme'] ?? 'default'));
$activeThemeMeta  = $allThemes[$activeThemeKey] ?? reset($allThemes);
$activePreview    = $activeThemeMeta['preview'] ?? ['bg' => '#F8FAFC', 'card' => '#FFFFFF', 'accent' => '#2563EB', 'ink' => '#101828', 'line' => '#E2E8F0'];
$resolvedClass    = (string) ($resolvedStyleClass ?? 'theme-default');
$resolvedInline   = trim((string) ($resolvedInlineStyle ?? ''));
$sectionsUsed     = count($sections);

$editingSection = null;
if ($editingSectionId > 0) {
    foreach ($sections as $candidate) {
        if ((int) ($candidate['id'] ?? 0) === $editingSectionId) {
            $editingSection = $candidate;
            break;
        }
    }
}
?>
<section class="dash dash-customise">
    <?php require th_config('paths.views') . '/partials/flash.php'; ?>

    <header class="dash-head customise-head-row">
        <div class="dash-head">
            <?php if (!empty($avatarUrl)): ?>
                <img class="avatar avatar-sm avatar-img" src="<?= e($avatarUrl) ?>" alt="Your profile photo">
            <?php else: ?>
                <div class="avatar avatar-sm" aria-hidden="true"><?= e($initials) ?></div>
            <?php endif; ?>
            <div>
                <h1 class="dash-title">Customise profile</h1>
                <p class="muted dash-sub">Design your theme, palette, typography, layout spacing, and profile sections.</p>
            </div>
        </div>
        <?php if (!empty($handleUrl)): ?>
            <a class="btn btn-secondary btn-sm" href="<?= e($handleUrl) ?>" target="_blank" rel="noopener">View public profile &#8599;</a>
        <?php endif; ?>
    </header>

    <?php require th_config('paths.views') . '/dashboard/partials/nav.php'; ?>

    <!-- ---------------------------------------------- Entitlement Summary -->
    <div class="customise-plan-bar">
        <div>
            <p class="customise-plan-title">Current Plan: <?= e($planName) ?></p>
            <p class="customise-plan-meta">
                <?php if ($hasAdvanced): ?>
                    All 13 themes, custom colour overrides, typography, layout sizing, and up to <?= $maxSections ?> custom profile sections unlocked (<?= $sectionsUsed ?> of <?= $maxSections ?> used).
                <?php else: ?>
                    5 free built-in themes and 5 core presets active forever. Upgrade to Pro ($2.99/mo) or Business ($7.99/mo) for 8 premium themes, custom colours, typography, and custom sections.
                <?php endif; ?>
            </p>
        </div>
        <div class="dash-actions">
            <?php if (!$hasAdvanced): ?>
                <a class="btn btn-primary btn-sm" href="/pricing">Compare Plans</a>
                <a class="btn btn-sm" href="/dashboard/subscription">Upgrade</a>
            <?php else: ?>
                <a class="btn btn-sm" href="/dashboard/subscription">Manage Plan</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="customise-studio">
        <!-- ============================================ LEFT: CONTROLS & CRUD -->
        <div class="customise-controls-col">
            <form method="post" action="/dashboard/profile/customise" id="customise-style-form">
                <?= th_csrf_field() ?>

                <!-- ---------------------------------------- Free Themes (5) -->
                <section class="dash-card">
                    <div class="customise-section-head">
                        <h2>Core themes</h2>
                        <span class="tier-tag">Included on all plans</span>
                    </div>
                    <?php if (isset($errors['theme'])): ?>
                        <p class="field-error"><?= e($errors['theme']) ?></p>
                    <?php endif; ?>

                    <ul class="theme-studio-grid">
                        <?php foreach ($freeThemes as $key => $meta): ?>
                            <?php $pv = $meta['preview']; ?>
                            <li>
                                <label class="theme-studio-card<?= $activeThemeKey === $key ? ' is-active' : '' ?>">
                                    <span class="theme-studio-swatch" aria-hidden="true">
                                        <span style="background: <?= e($pv['bg']) ?>"></span>
                                        <span style="background: <?= e($pv['card']) ?>"></span>
                                        <span style="background: <?= e($pv['accent']) ?>"></span>
                                        <span style="background: <?= e($pv['ink']) ?>"></span>
                                    </span>
                                    <span class="theme-studio-top">
                                        <span class="theme-studio-label">
                                            <input type="radio" name="theme" value="<?= e($key) ?>" <?= $activeThemeKey === $key ? 'checked' : '' ?>>
                                            <span><?= e($meta['name']) ?></span>
                                        </span>
                                        <span class="tier-tag">Free</span>
                                    </span>
                                    <span class="theme-note muted"><?= e($meta['description']) ?></span>
                                </label>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>

                <!-- ------------------------------------- Premium Themes (8) -->
                <section class="dash-card">
                    <div class="customise-section-head">
                        <h2>Premium themes</h2>
                        <span class="tier-tag is-pro">Pro &amp; Business</span>
                    </div>

                    <?php if (!$hasAdvanced): ?>
                        <p class="muted hint">Click <strong>Preview</strong> on any premium theme to test it live. Upgrade to Pro or Business to save and publish premium themes.</p>
                    <?php endif; ?>

                    <ul class="theme-studio-grid">
                        <?php foreach ($premiumThemes as $key => $meta): ?>
                            <?php
                            $pv       = $meta['preview'];
                            $isActive = $hasAdvanced && $activeThemeKey === $key;
                            $tierLbl  = ($meta['tier'] ?? 'pro') === 'business' ? 'Pro / Business' : 'Pro & Business';
                            ?>
                            <li>
                                <div class="theme-studio-card<?= $isActive ? ' is-active' : '' ?><?= !$hasAdvanced ? ' is-locked' : '' ?>">
                                    <label class="theme-studio-hit">
                                        <span class="theme-studio-swatch" aria-hidden="true">
                                            <span style="background: <?= e($pv['bg']) ?>"></span>
                                            <span style="background: <?= e($pv['card']) ?>"></span>
                                            <span style="background: <?= e($pv['accent']) ?>"></span>
                                            <span style="background: <?= e($pv['ink']) ?>"></span>
                                        </span>
                                        <span class="theme-studio-top">
                                            <span class="theme-studio-label">
                                                <input type="radio"
                                                       name="theme"
                                                       value="<?= e($key) ?>"
                                                       <?= $isActive ? 'checked' : '' ?>
                                                       <?= !$hasAdvanced ? 'disabled' : '' ?>>
                                                <span><?= e($meta['name']) ?></span>
                                            </span>
                                            <span class="tier-tag is-pro"><?= e($tierLbl) ?></span>
                                        </span>
                                        <span class="theme-note muted"><?= e($meta['description']) ?></span>
                                    </label>
                                    <?php if (!$hasAdvanced): ?>
                                        <button type="button"
                                                class="customise-swatch-btn"
                                                data-preview-theme="<?= e($key) ?>"
                                                data-preview-label="<?= e($meta['name']) ?>">Preview live</button>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>

                <!-- ------------------------------------- Core Layout Presets -->
                <section class="dash-card">
                    <div class="customise-section-head">
                        <h2>Core style presets</h2>
                        <span class="tier-tag">Included on all plans</span>
                    </div>

                    <?php foreach ($styleOptions as $col => $spec): ?>
                        <?php
                        $opts    = $col === 'text_align' ? ['left' => 'Left aligned', 'center' => 'Centered', 'right' => 'Right aligned (Pro)'] : $spec['options'];
                        $current = $old($col, (string) ($appearance[$col] ?? $spec['default']));
                        ?>
                        <div class="field">
                            <label><?= e($spec['label']) ?></label>
                            <ul class="preset-row-grid">
                                <?php foreach ($opts as $optKey => $optLabel): ?>
                                    <?php
                                    $isRightLocked = ($col === 'text_align' && $optKey === 'right' && !$hasAdvanced);
                                    $displayLbl    = ($col === 'text_align' && $optKey === 'right' && $hasAdvanced) ? 'Right aligned' : $optLabel;
                                    ?>
                                    <li>
                                        <label class="preset-pill-option<?= $current === $optKey ? ' is-active' : '' ?><?= $isRightLocked ? ' is-locked' : '' ?>">
                                            <input type="radio"
                                                   name="<?= e($col) ?>"
                                                   value="<?= e($optKey) ?>"
                                                   <?= $current === $optKey ? 'checked' : '' ?>
                                                   <?= $isRightLocked ? 'disabled' : '' ?>>
                                            <span><?= e($displayLbl) ?></span>
                                        </label>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endforeach; ?>
                </section>

                <!-- ------------------------------------- Custom Hex Colours -->
                <section class="dash-card">
                    <div class="customise-section-head">
                        <h2>Custom colour palette</h2>
                        <span class="tier-tag is-pro">Pro &amp; Business</span>
                    </div>
                    <?php if (isset($errors['advanced'])): ?>
                        <p class="field-error"><?= e($errors['advanced']) ?></p>
                    <?php endif; ?>
                    <p class="muted hint">
                        Override individual theme colours using 6-digit hex values (for example <code>#2563EB</code>), or check <strong>Use theme default</strong> to inherit the active theme.
                    </p>

                    <div class="color-grid">
                        <?php foreach ($colorFields as $field => $meta): ?>
                            <?php
                            $storedHex   = $customisation[$field] ?? null;
                            $rawVal      = $old($field, is_string($storedHex) ? $storedHex : '');
                            $defaultKey  = $meta['default_key'];
                            $pickerInit  = preg_match('/^#[0-9A-Fa-f]{6}$/', $rawVal) === 1
                                ? strtoupper($rawVal)
                                : ($activePreview[$defaultKey] ?? '#2563EB');
                            $isDefault   = ($rawVal === '');
                            ?>
                            <div class="color-control"
                                 data-color-field="<?= e($field) ?>"
                                 data-css-var="<?= e($meta['css_var']) ?>">
                                <div class="color-control-head">
                                    <label for="hex-<?= e($field) ?>"><?= e($meta['label']) ?></label>
                                    <label class="color-default-toggle">
                                        <input type="checkbox"
                                               name="<?= e($field) ?>_default"
                                               value="1"
                                               data-color-default="1"
                                               <?= $isDefault ? 'checked' : '' ?>
                                               <?= !$hasAdvanced ? 'disabled' : '' ?>>
                                        <span>Use theme default</span>
                                    </label>
                                </div>
                                <div class="color-input-row">
                                    <input class="color-picker"
                                           type="color"
                                           value="<?= e($pickerInit) ?>"
                                           aria-label="<?= e($meta['label']) ?> colour picker"
                                           data-color-picker="1"
                                           <?= !$hasAdvanced ? 'disabled' : '' ?>>
                                    <input class="color-hex-input"
                                           id="hex-<?= e($field) ?>"
                                           type="text"
                                           name="<?= e($field) ?>"
                                           maxlength="7"
                                           placeholder="<?= e($pickerInit) ?>"
                                           value="<?= e($rawVal) ?>"
                                           data-color-hex="1"
                                           <?= !$hasAdvanced ? 'disabled' : '' ?>>
                                </div>
                                <p class="muted hint"><?= e($meta['hint']) ?></p>
                                <?php if (isset($errors[$field])): ?>
                                    <p class="field-error"><?= e($errors[$field]) ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>

                <!-- ---------------------------------- Typography & Proportions -->
                <section class="dash-card">
                    <div class="customise-section-head">
                        <h2>Typography &amp; layout proportions</h2>
                        <span class="tier-tag is-pro">Pro &amp; Business</span>
                    </div>

                    <div class="layout-options-grid">
                        <div class="field">
                            <label for="font-family-select">Font pairing</label>
                            <select id="font-family-select" name="font_family" <?= !$hasAdvanced ? 'disabled' : '' ?>>
                                <?php $curFont = $old('font_family', (string) ($customisation['font_family'] ?? 'system_sans')); ?>
                                <?php foreach ($fontOptions as $fKey => $fMeta): ?>
                                    <option value="<?= e($fKey) ?>" <?= $curFont === $fKey ? 'selected' : '' ?>>
                                        <?= e($fMeta['label']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="muted hint">Native zero-latency font stacks tuned for clarity and fast mobile loading.</p>
                        </div>

                        <div class="field">
                            <label for="title-size-select">Profile title size</label>
                            <select id="title-size-select" name="title_size" <?= !$hasAdvanced ? 'disabled' : '' ?>>
                                <?php $curTitle = $old('title_size', (string) ($customisation['title_size'] ?? 'md')); ?>
                                <?php foreach ($titleSizes as $tKey => $tLabel): ?>
                                    <option value="<?= e($tKey) ?>" <?= $curTitle === $tKey ? 'selected' : '' ?>>
                                        <?= e($tLabel) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="field">
                            <label for="spacing-select">Section &amp; card spacing</label>
                            <select id="spacing-select" name="content_spacing" <?= !$hasAdvanced ? 'disabled' : '' ?>>
                                <?php $curSpace = $old('content_spacing', (string) ($customisation['content_spacing'] ?? 'comfortable')); ?>
                                <?php foreach ($spacingOptions as $sKey => $sLabel): ?>
                                    <option value="<?= e($sKey) ?>" <?= $curSpace === $sKey ? 'selected' : '' ?>>
                                        <?= e($sLabel) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="field">
                            <label for="width-select">Profile container width</label>
                            <select id="width-select" name="profile_width" <?= !$hasAdvanced ? 'disabled' : '' ?>>
                                <?php $curWidth = $old('profile_width', (string) ($customisation['profile_width'] ?? 'standard')); ?>
                                <?php foreach ($widthOptions as $wKey => $wLabel): ?>
                                    <option value="<?= e($wKey) ?>" <?= $curWidth === $wKey ? 'selected' : '' ?>>
                                        <?= e($wLabel) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="field">
                            <label for="avatar-pres-select">Avatar presentation</label>
                            <select id="avatar-pres-select" name="avatar_presentation" <?= !$hasAdvanced ? 'disabled' : '' ?>>
                                <?php $curAv = $old('avatar_presentation', (string) ($customisation['avatar_presentation'] ?? 'standard')); ?>
                                <?php foreach ($avatarPresentations as $aKey => $aLabel): ?>
                                    <option value="<?= e($aKey) ?>" <?= $curAv === $aKey ? 'selected' : '' ?>>
                                        <?= e($aLabel) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="customise-actions-bar">
                        <button class="btn btn-primary" type="submit">Save customisation</button>
                        <?php if (!empty($handleUrl)): ?>
                            <a class="btn btn-secondary" href="<?= e($handleUrl) ?>" target="_blank" rel="noopener">Open live profile</a>
                        <?php endif; ?>
                    </div>
                </section>
            </form>

            <form method="post"
                  action="/dashboard/profile/customise/reset"
                  class="customise-reset-form"
                  data-confirm="Reset theme, custom colour overrides, typography, and layout options back to defaults?">
                <?= th_csrf_field() ?>
                <button class="btn btn-sm" type="submit">Reset appearance to defaults</button>
            </form>

            <!-- ==================================== CUSTOM PROFILE SECTIONS -->
            <section class="dash-card" id="sections-manager">
                <div class="customise-section-head">
                    <h2>Additional profile sections</h2>
                    <span class="tier-tag is-pro">
                        <?= $hasAdvanced ? $sectionsUsed . ' / ' . $maxSections . ' used' : 'Pro (5) & Business (15)' ?>
                    </span>
                </div>

                <?php if (!$hasAdvanced): ?>
                    <p class="muted">
                        Personal profiles include your core header, bio, contact details, social accounts, and custom links.
                        Upgrade to <strong>Pro ($2.99/mo)</strong> to add up to 5 structured sections (Services, Skills, Portfolio, Experience, Education, Projects, Achievements, and Featured Links) or <strong>Business ($7.99/mo)</strong> for up to 15 sections.
                    </p>
                    <div class="dash-actions">
                        <a class="btn btn-primary btn-sm" href="/pricing">Explore Pro &amp; Business</a>
                        <a class="btn btn-sm" href="/dashboard/subscription">Manage Subscription</a>
                    </div>
                <?php else: ?>
                    <?php
                    $isEditing   = $editingSection !== null;
                    $formAction  = $isEditing ? '/dashboard/profile/customise/sections/update' : '/dashboard/profile/customise/sections/add';
                    $curSecType  = $old('section_type', $isEditing ? (string) $editingSection['section_type'] : 'services');
                    $curSecTitle = $old('title', $isEditing ? (string) $editingSection['title'] : '');
                    $curSecSub   = $old('subtitle', $isEditing ? (string) ($editingSection['subtitle'] ?? '') : '');
                    $curSecBody  = $old('body', $isEditing ? (string) ($editingSection['body'] ?? '') : '');
                    $curSecItems = $old('items_text', $isEditing ? customisation_format_items_text($editingSection['items_json'] ?? null) : '');
                    $curSecVis   = $isEditing ? !empty($editingSection['is_visible']) : true;
                    $canAddMore  = $sectionsUsed < $maxSections;
                    $activeHint  = $sectionTypes[$curSecType]['item_hint'] ?? 'Optional lines: Title | Detail | Optional https://link';
                    ?>

                    <?php if ($isEditing || $canAddMore): ?>
                        <form method="post" action="<?= e($formAction) ?>" class="link-form">
                            <?= th_csrf_field() ?>
                            <?php if ($isEditing): ?>
                                <input type="hidden" name="id" value="<?= (int) $editingSection['id'] ?>">
                            <?php endif; ?>

                            <h3><?= $isEditing ? 'Edit section' : 'Add a profile section' ?></h3>

                            <div class="layout-options-grid">
                                <div class="field">
                                    <label for="section-type-select">Section type</label>
                                    <select id="section-type-select" name="section_type">
                                        <?php foreach ($sectionTypes as $tKey => $tMeta): ?>
                                            <option value="<?= e($tKey) ?>"
                                                    data-item-hint="<?= e($tMeta['item_hint']) ?>"
                                                    <?= $curSecType === $tKey ? 'selected' : '' ?>>
                                                <?= e($tMeta['label']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if (isset($errors['section_type'])): ?>
                                        <p class="field-error"><?= e($errors['section_type']) ?></p>
                                    <?php endif; ?>
                                </div>

                                <div class="field">
                                    <label for="section-title-input">Section heading</label>
                                    <input id="section-title-input"
                                           type="text"
                                           name="title"
                                           maxlength="120"
                                           required
                                           placeholder="e.g. Selected Case Studies"
                                           value="<?= e($curSecTitle) ?>">
                                    <?php if (isset($errors['title'])): ?>
                                        <p class="field-error"><?= e($errors['title']) ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="field">
                                <label for="section-subtitle-input">Optional subtitle</label>
                                <input id="section-subtitle-input"
                                       type="text"
                                       name="subtitle"
                                       maxlength="160"
                                       placeholder="Short context or availability note"
                                       value="<?= e($curSecSub) ?>">
                                <?php if (isset($errors['subtitle'])): ?>
                                    <p class="field-error"><?= e($errors['subtitle']) ?></p>
                                <?php endif; ?>
                            </div>

                            <div class="field">
                                <label for="section-body-input">Summary / Narrative text</label>
                                <textarea id="section-body-input"
                                          name="body"
                                          rows="3"
                                          maxlength="2000"
                                          placeholder="Plain descriptive text shown cleanly on your public page."><?= e($curSecBody) ?></textarea>
                                <?php if (isset($errors['body'])): ?>
                                    <p class="field-error"><?= e($errors['body']) ?></p>
                                <?php endif; ?>
                            </div>

                            <div class="field">
                                <label for="section-items-input">Structured items (optional, one per line)</label>
                                <textarea id="section-items-input"
                                          name="items_text"
                                          rows="4"
                                          maxlength="3000"
                                          placeholder="Brand Strategy | Consulting & workshops | https://example.com"><?= e($curSecItems) ?></textarea>
                                <p class="muted hint" id="section-items-hint"><?= e($activeHint) ?></p>
                                <?php if (isset($errors['items_text'])): ?>
                                    <p class="field-error"><?= e($errors['items_text']) ?></p>
                                <?php endif; ?>
                            </div>

                            <label class="check">
                                <input type="checkbox" name="is_visible" value="1" <?= $curSecVis ? 'checked' : '' ?>>
                                <span>Display this section on my public profile</span>
                            </label>

                            <div class="customise-actions-bar">
                                <button class="btn btn-primary btn-sm" type="submit">
                                    <?= $isEditing ? 'Save section changes' : 'Add profile section' ?>
                                </button>
                                <?php if ($isEditing): ?>
                                    <a class="btn btn-sm" href="/dashboard/profile/customise#sections-manager">Cancel edit</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-warn">
                            You have reached your <?= e($planName) ?> limit of <?= $maxSections ?> custom sections. Remove a section below or upgrade to Business for up to 15 sections.
                        </div>
                    <?php endif; ?>

                    <?php if ($sections === []): ?>
                        <p class="muted dash-sub">No custom sections added yet. Use the form above to add Services, Skills, Portfolio, Experience, or other structured blocks.</p>
                    <?php else: ?>
                        <ul class="section-manager-list">
                            <?php $secTotal = count($sections); ?>
                            <?php foreach ($sections as $idx => $sec): ?>
                                <?php
                                $sId      = (int) $sec['id'];
                                $sType    = (string) ($sec['section_type'] ?? 'about_me');
                                $sVisible = !empty($sec['is_visible']);
                                $sItems   = customisation_decode_section_items(isset($sec['items_json']) ? (string) $sec['items_json'] : null);
                                ?>
                                <li class="section-manager-item<?= $sVisible ? '' : ' is-hidden' ?>">
                                    <div class="section-manager-top">
                                        <div>
                                            <span class="tier-tag"><?= e($sectionTypes[$sType]['label'] ?? $sType) ?></span>
                                            <?php if (!$sVisible): ?>
                                                <span class="link-tag">Hidden</span>
                                            <?php endif; ?>
                                            <h3 class="section-manager-title"><?= e((string) $sec['title']) ?></h3>
                                            <?php if (!empty($sec['subtitle'])): ?>
                                                <p class="section-manager-sub"><?= e((string) $sec['subtitle']) ?></p>
                                            <?php endif; ?>
                                            <?php if (!empty($sec['body'])): ?>
                                                <p class="section-manager-sub"><?= e(th_truncate((string) $sec['body'], 140)) ?></p>
                                            <?php endif; ?>
                                            <?php if ($sItems !== []): ?>
                                                <p class="section-manager-sub"><?= count($sItems) ?> structured <?= count($sItems) === 1 ? 'item' : 'items' ?></p>
                                            <?php endif; ?>
                                        </div>

                                        <div class="section-manager-actions">
                                            <form method="post" action="/dashboard/profile/customise/sections/move">
                                                <?= th_csrf_field() ?>
                                                <input type="hidden" name="id" value="<?= $sId ?>">
                                                <input type="hidden" name="direction" value="up">
                                                <button class="btn btn-icon btn-sm" type="submit" title="Move up"
                                                        aria-label="Move <?= e((string) $sec['title']) ?> up"
                                                        <?= $idx === 0 ? 'disabled' : '' ?>>&#9650;</button>
                                            </form>
                                            <form method="post" action="/dashboard/profile/customise/sections/move">
                                                <?= th_csrf_field() ?>
                                                <input type="hidden" name="id" value="<?= $sId ?>">
                                                <input type="hidden" name="direction" value="down">
                                                <button class="btn btn-icon btn-sm" type="submit" title="Move down"
                                                        aria-label="Move <?= e((string) $sec['title']) ?> down"
                                                        <?= $idx === $secTotal - 1 ? 'disabled' : '' ?>>&#9660;</button>
                                            </form>
                                            <form method="post" action="/dashboard/profile/customise/sections/toggle">
                                                <?= th_csrf_field() ?>
                                                <input type="hidden" name="id" value="<?= $sId ?>">
                                                <button class="btn btn-sm" type="submit"><?= $sVisible ? 'Hide' : 'Show' ?></button>
                                            </form>
                                            <a class="btn btn-sm" href="/dashboard/profile/customise?edit_section=<?= $sId ?>#sections-manager">Edit</a>
                                            <form method="post"
                                                  action="/dashboard/profile/customise/sections/delete"
                                                  data-confirm="Delete section &quot;<?= e((string) $sec['title']) ?>&quot;?">
                                                <?= th_csrf_field() ?>
                                                <input type="hidden" name="id" value="<?= $sId ?>">
                                                <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                                            </form>
                                        </div>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        </div>

        <!-- ============================================== RIGHT: LIVE PREVIEW -->
        <aside class="customise-preview-col" aria-label="Live profile preview">
            <div class="preview-panel-card">
                <div class="preview-panel-head">
                    <h2>Live profile preview</h2>
                    <div class="preview-viewport-tabs" role="group" aria-label="Preview viewport width">
                        <button type="button" class="preview-viewport-btn is-active" data-preview-viewport="desktop" aria-pressed="true">Desktop</button>
                        <button type="button" class="preview-viewport-btn" data-preview-viewport="mobile" aria-pressed="false">Mobile</button>
                    </div>
                </div>

                <div class="preview-frame" id="customise-preview-frame">
                    <section class="identity <?= e($resolvedClass) ?>"
                             id="customise-live-preview"
                             <?= $resolvedInline !== '' ? 'style="' . e($resolvedInline) . '"' : '' ?>
                             aria-label="Live preview of your public profile">

                        <div class="identity-cover<?= empty($coverUrl) ? ' is-empty' : '' ?>">
                            <?php if (!empty($coverUrl)): ?>
                                <img src="<?= e($coverUrl) ?>" alt="">
                            <?php endif; ?>
                        </div>

                        <div class="identity-card">
                            <div class="identity-head">
                                <div class="identity-avatar" aria-hidden="true">
                                    <?php if (!empty($avatarUrl)): ?>
                                        <img src="<?= e($avatarUrl) ?>" alt="">
                                    <?php else: ?>
                                        <span><?= e($initials) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="identity-actions">
                                    <span class="btn btn-secondary btn-sm">Share</span>
                                    <span class="btn btn-sm">Copy link</span>
                                </div>
                            </div>

                            <h3 class="identity-name"><?= e($displayName) ?></h3>
                            <p class="identity-handle">@<?= e((string) ($handle ?: 'yourhandle')) ?></p>
                            <?php if (!empty($profile['headline'])): ?>
                                <p class="identity-headline"><?= e((string) $profile['headline']) ?></p>
                            <?php elseif (!empty($profile['bio'])): ?>
                                <p class="identity-bio"><?= e(th_truncate((string) $profile['bio'], 110)) ?></p>
                            <?php else: ?>
                                <p class="identity-headline">Your bio, role, links, and sections render here.</p>
                            <?php endif; ?>

                            <?php if ($previewSocial !== []): ?>
                                <ul class="identity-social">
                                    <?php foreach (array_slice($previewSocial, 0, 3) as $link): ?>
                                        <li><span class="social-chip"><?= e((string) $link['label']) ?></span></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>

                        <div class="identity-links">
                            <?php if ($previewCustom !== []): ?>
                                <?php foreach (array_slice($previewCustom, 0, 2) as $link): ?>
                                    <div class="identity-link">
                                        <span class="identity-link-label"><?= e((string) $link['label']) ?></span>
                                        <span class="identity-link-host"><?= e((string) $link['host']) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="identity-link">
                                    <span class="identity-link-label">Portfolio &amp; Website</span>
                                    <span class="identity-link-host">example.com</span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php
                        $visiblePreviewSections = array_values(array_filter(
                            $sections,
                            static fn (array $s): bool => !empty($s['is_visible'])
                        ));
                        ?>
                        <?php if ($hasAdvanced && $visiblePreviewSections !== []): ?>
                            <div class="identity-sections">
                                <?php foreach (array_slice($visiblePreviewSections, 0, 2) as $sec): ?>
                                    <article class="identity-section">
                                        <header class="identity-section-head">
                                            <p class="identity-section-kicker"><?= e($sectionTypes[$sec['section_type']]['label'] ?? 'Section') ?></p>
                                            <h4 class="identity-section-title"><?= e((string) $sec['title']) ?></h4>
                                        </header>
                                        <?php if (!empty($sec['body'])): ?>
                                            <p class="identity-section-body"><?= e(th_truncate((string) $sec['body'], 90)) ?></p>
                                        <?php endif; ?>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>
                </div>

                <p class="preview-lock-banner" id="customise-preview-lock-banner" hidden></p>
            </div>
        </aside>
    </div>
</section>
