<?php
/**
 * AJNanda Dark Surface Mode.
 *
 * The existing Color Scheme system (inc/color-schemes.php) only ever
 * touches 4 brand tokens (--primary/--primary-dark/--secondary/--accent) —
 * even the "Dark" preset just makes buttons/hero gradients dark, while
 * page backgrounds, cards, and borders stay on the light --white/--gray-*
 * ramp (theme.json + style.css :root). There was no way to get a genuinely
 * dark site (dark canvas, dark cards, light text) without hand-editing
 * CSS.
 *
 * This file adds exactly that, as a second, independent toggle: a
 * boolean Customizer setting that — when on — redefines the *neutral*
 * ramp (--white, --gray-50…--gray-900) to a mirrored-lightness dark
 * ramp. It intentionally does NOT touch --primary/--secondary/--accent;
 * those stay whatever Color Scheme is active, so any brand color scheme
 * can be combined with a light or dark surface. Nothing else in the
 * theme needs to change: --white/--gray-* were already the tokens
 * site.css's cards, sections, and text colors are built from (see the
 * "Token-based" comments on body/.builder-section/.feature-card/
 * .builder-card in style.css, and .is-style-ajnanda-card-* which were
 * already fully token-based) — this file only ever prints one more
 * `:root{...}` override, the same mechanism color-schemes.php already
 * uses for brand colors.
 *
 * Mirrored-lightness mapping (why these 9 values specifically): every
 * pair of tokens that reads as "light bg + dark text" or "dark accent +
 * light text" in the default ramp keeps that same *relationship* once
 * inverted — e.g. .builder-section-soft (bg: --gray-50) sits slightly
 * darker than .builder-section (bg: --white) in light mode; in dark mode
 * --gray-50 is mapped darker than --white too, so that same subtle
 * section-alternation rhythm survives untouched. The one deliberately
 * fixed-dark modifier this theme already had (.section-tone-dark /
 * .hero-tone-dark, style.css) reads --gray-900 background + --white/
 * --gray-300 text either way — with the ramp inverted it renders as a
 * bright "highlight" panel against an otherwise-dark site instead of
 * a dark panel against a light site, which is the correct emergent
 * behavior, not a bug: it stays the highest-contrast section on the
 * page in both modes.
 *
 * @package AJNanda
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * The dark-mode mirror of style.css's default --white/--gray-* ramp.
 * Keys match the CSS custom property names exactly (minus the `--`).
 *
 * @return array<string,string>
 */
function ajnanda_get_dark_surface_ramp() {
    return array(
        'white'    => '#1a1d24', // was #ffffff — card/element surfaces, one step lighter than the page canvas below.
        'gray-50'  => '#101216', // was #f9fafb — page canvas / .builder-section-soft, the darkest surface.
        'gray-100' => '#23262d', // was #f3f4f6 — subtle borders/hover backgrounds.
        'gray-200' => '#2d323b', // was #e5e7eb — card borders.
        'gray-300' => '#454b57', // was #d1d5db — light borders / dim text-on-dark.
        'gray-600' => '#9aa1ac', // was #4b5563 — muted secondary text.
        'gray-700' => '#c3c9d1', // was #374151 — secondary text.
        'gray-800' => '#e4e7eb', // was #1f2937 — default body text.
        'gray-900' => '#f7f8fa', // was #111827 — headings, highest-contrast text.
    );
}

/**
 * @return bool
 */
function ajnanda_is_dark_surface_mode_active() {
    return (bool) get_theme_mod('ajnanda_dark_surface_mode', false);
}

/**
 * Expose the site-wide dark surface as a body class. Plain/White dark
 * token flips in style.css key off body.site-dark (excluded when a
 * visitor explicitly chose light, html[data-theme="light"]) as well as
 * html[data-theme="dark"].
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function ajnanda_dark_surface_body_class($classes) {
    if (ajnanda_is_dark_surface_mode_active() && !in_array('site-dark', $classes, true)) {
        $classes[] = 'site-dark';
    }
    return $classes;
}
add_filter('body_class', 'ajnanda_dark_surface_body_class');

/**
 * @return string A `:root{...}` block redefining the neutral ramp, or ''
 *                when Dark Surface Mode is off.
 */
function ajnanda_get_dark_surface_css() {
    if (!ajnanda_is_dark_surface_mode_active()) {
        return '';
    }

    $props = '';
    foreach (ajnanda_get_dark_surface_ramp() as $token => $value) {
        $props .= '--' . $token . ':' . esc_attr($value) . ';';
    }

    return ':root{' . $props . '}';
}

/**
 * Prints after ajnanda_customizer_css() (which also hooks wp_head at the
 * default priority) — later source order wins for same-specificity :root
 * rules, and in any case these are different custom properties (surface
 * neutrals here vs. brand colors there), so the two never actually
 * conflict; the ordering just keeps this file visually "layered after"
 * the brand-color output for anyone reading View Source.
 */
function ajnanda_output_dark_surface_css() {
    $css = ajnanda_get_dark_surface_css();
    if ($css === '') {
        return;
    }
    echo '<style id="ajnanda-dark-surface-mode">' . $css . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- ajnanda_get_dark_surface_css() already escapes each value.
}
add_action('wp_head', 'ajnanda_output_dark_surface_css', 11);

/* -----------------------------------------------------------------------
 * Editor gap: same reasoning as color-schemes.php's identically-named
 * problem — ajnanda_output_dark_surface_css() only hooks wp_head, so the
 * iframed block editor canvas and the "Choose a pattern" modal's preview
 * thumbnails would otherwise never see it.
 * ------------------------------------------------------------------- */

function ajnanda_enqueue_dark_surface_editor_css() {
    $css = ajnanda_get_dark_surface_css();
    if ($css === '' || !wp_style_is('ajnanda-pro-editor-style', 'registered')) {
        return;
    }
    wp_add_inline_style('ajnanda-pro-editor-style', $css);
}
add_action('enqueue_block_editor_assets', 'ajnanda_enqueue_dark_surface_editor_css', 21);

function ajnanda_add_dark_surface_to_iframed_editor($settings) {
    $css = ajnanda_get_dark_surface_css();
    if ($css === '') {
        return $settings;
    }
    if (!isset($settings['styles']) || !is_array($settings['styles'])) {
        $settings['styles'] = array();
    }
    $settings['styles'][] = array('css' => $css);
    return $settings;
}
add_filter('block_editor_settings_all', 'ajnanda_add_dark_surface_to_iframed_editor');

/* -----------------------------------------------------------------------
 * Customizer control: one checkbox in the native Colors panel, right
 * under the Quick Kits / Quick presets swatches and above the 4 real
 * color pickers. Reuses functions.php's existing ajnanda_sanitize_checkbox()
 * and the native 'checkbox' control type — same pattern the theme already
 * uses for its other boolean settings (post-meta show/hide toggles etc.),
 * so no new custom control class is needed here.
 * ------------------------------------------------------------------- */

function ajnanda_register_dark_surface_control($wp_customize) {
    $wp_customize->add_setting('ajnanda_dark_surface_mode', array(
        'default'           => false,
        'sanitize_callback' => 'ajnanda_sanitize_checkbox',
    ));

    $wp_customize->add_control('ajnanda_dark_surface_mode', array(
        'label'       => __('Dark Mode (site-wide)', 'ajnanda'),
        'description' => __('Inverts backgrounds, cards, borders, and text everywhere — a genuinely dark UI, not just dark accent colors. Your Primary/Secondary/Accent colors below stay exactly as set.', 'ajnanda'),
        'section'     => 'colors',
        'type'        => 'checkbox',
        'priority'    => 1, // just under Quick Kits (-10) / Quick presets (0), above the 4 real color pickers.
    ));
}
add_action('customize_register', 'ajnanda_register_dark_surface_control');

/**
 * Visitor dark theme toggle (opt-in, default off).
 *
 * When the Theme Settings toggle is off, every function below returns or
 * prints nothing: no header button, no boot script, no CSS, no JS enqueue,
 * and no login styling. Brand/scheme tokens are never touched.
 */
function ajnanda_dark_toggle_enabled() {
    return (bool) get_theme_mod('ajnanda_dark_toggle', false);
}

/** Site-dark body class: Plain/White dark token flips (PR #6) key off this and html[data-theme="dark"], excluded for visitor light. */
function ajnanda_dark_surface_body_class($classes) {
    if (function_exists('ajnanda_is_dark_surface_mode_active') && ajnanda_is_dark_surface_mode_active() && !in_array('site-dark', (array) $classes, true)) {
        $classes[] = 'site-dark';
    }
    return $classes;
}
add_filter('body_class', 'ajnanda_dark_surface_body_class');

function ajnanda_get_dark_toggle_css() {
    if (!ajnanda_dark_toggle_enabled()) {
        return '';
    }
    $css = 'html[data-theme="dark"]{color-scheme:dark;';
    foreach (ajnanda_get_dark_surface_ramp() as $token => $value) {
        $css .= '--' . sanitize_key($token) . ':' . sanitize_hex_color($value) . ';';
    }
    $css .= '--header-bg:var(--white);--header-text:var(--gray-900);--header-border:var(--gray-200);--ajn-header-background:var(--white);--ajn-header-text-color:var(--gray-900);--ajn-header-submenu-background:var(--white);--ajn-header-submenu-text-color:var(--gray-900);';
    $css .= '--footer-bg:var(--gray-50);--footer-text:var(--gray-600);--footer-heading:var(--gray-900);--footer-border:var(--gray-200);--ajn-footer-background:var(--gray-50);--ajn-footer-text-color:var(--gray-600);--ajn-footer-submenu-background:var(--white);--ajn-footer-submenu-text-color:var(--gray-900);--ajn-footer-divider-color:var(--gray-200);';
    $css .= '--ast-global-color-3:var(--gray-900);--ast-global-color-4:var(--gray-100);--ast-global-color-5:var(--white);--ast-global-color-6:var(--gray-50);--ast-global-color-8:var(--gray-900);--ast-border-color:var(--gray-200);';
    $css .= '--ajp-bg:var(--gray-50);--ajp-surface:var(--white);--ajp-card:var(--white);--ajp-text:var(--gray-900);--ajp-muted:var(--gray-600);--ajp-border:var(--gray-200);';
    $css .= '--ajforms-bg:var(--white);--ajforms-surface:var(--white);--ajforms-input-bg:var(--gray-100);--ajforms-text:var(--gray-900);--ajforms-muted:var(--gray-600);--ajforms-border:var(--gray-200);';
    $css .= '--ajc-bg:var(--gray-50);--ajc-surface:var(--white);--ajc-text:var(--gray-900);--ajc-muted:var(--gray-600);--ajc-border:var(--gray-200);';
    $css .= '--ajmr-bg:var(--gray-50);--ajmr-surface:var(--white);--ajmr-text:var(--gray-900);--ajmr-muted:var(--gray-600);--ajmr-border:var(--gray-200);';
    $css .= '}';
    $css .= 'html[data-theme="dark"] body{background:var(--gray-50);color:var(--gray-900);}';
    $css .= 'html[data-theme="dark"] .site-header,html[data-theme="dark"] .header-builder{background:var(--header-bg);color:var(--header-text);border-color:var(--header-border);}';
    $css .= 'html[data-theme="dark"] .site-footer{background:var(--footer-bg);color:var(--footer-text);border-color:var(--footer-border);}';
    $css .= 'html[data-theme="dark"] input,html[data-theme="dark"] select,html[data-theme="dark"] textarea{background:var(--gray-100);color:var(--gray-900);border-color:var(--gray-200);}';
    $css .= 'html[data-theme="dark"] input::placeholder,html[data-theme="dark"] textarea::placeholder{color:var(--gray-400);}';
    $css .= 'html[data-theme="dark"] option{background:var(--white);color:var(--gray-900);}';
    $css .= 'html[data-theme="dark"] .ajcore-product,html[data-theme="dark"] .ajcore-products-wrap,html[data-theme="dark"] .ajcore-products-single,html[data-theme="dark"] .ajforms-frontend-form,html[data-theme="dark"] .ajp-product,html[data-theme="dark"] .ajp-product-card,html[data-theme="dark"] .ajp-cart,html[data-theme="dark"] .ajp-cart-item,html[data-theme="dark"] .ajp-dialog,html[data-theme="dark"] dialog,html[data-theme="dark"] .ajp-page,html[data-theme="dark"] .ajforms-form,html[data-theme="dark"] .ajc-card,html[data-theme="dark"] .ajmr-card{background:var(--white) !important;color:var(--gray-900) !important;border-color:var(--gray-200) !important;}';
    $css .= 'html[data-theme="dark"] dialog::backdrop{background:rgba(0,0,0,.6);}';
    $css .= 'html[data-theme="dark"] .ajp-product-description,html[data-theme="dark"] .ajp-product__description,html[data-theme="dark"] .product-description{color:var(--gray-700) !important;}';
    $css .= 'html[data-theme="dark"] .ajp-product-description h1,html[data-theme="dark"] .ajp-product-description h2,html[data-theme="dark"] .ajp-product-description h3,html[data-theme="dark"] .ajp-product-description strong{color:var(--gray-900) !important;}';
    $css .= 'html[data-theme="dark"] .ajp-product-description a{color:var(--accent) !important;}';
        // Explicit visitor-light override, printed only when site-dark is on, so a stored/system light choice beats the site-dark ramp. Plain/White body tokens (PR #6) still win for descendants and their dark flips exclude data-theme=light.
    if (function_exists('ajnanda_is_dark_surface_mode_active') && ajnanda_is_dark_surface_mode_active()) {
        $css .= 'html[data-theme="light"]{color-scheme:light;--white:#ffffff;--gray-50:#f9fafb;--gray-100:#f3f4f6;--gray-200:#e5e7eb;--gray-300:#d1d5db;--gray-600:#4b5563;--gray-700:#374151;--gray-800:#1f2937;--gray-900:#111827;--header-bg:#ffffff;--header-text:#1f2937;--header-border:#e5e7eb;--footer-bg:#111827;--footer-text:#f9fafb;--footer-heading:#ffffff;--ajn-header-background:#ffffff;--ajn-header-text-color:#1f2937;--ajn-footer-background:#111827;--ajn-footer-text-color:#f9fafb;--ast-global-color-3:#111827;--ast-global-color-4:#eef6ff;--ast-global-color-5:#ffffff;--ast-global-color-6:#f7fafc;--ast-global-color-8:#0f172a;--ajp-bg:var(--gray-50);--ajp-surface:var(--white);--ajp-card:var(--white);--ajp-text:var(--gray-900);--ajforms-bg:var(--white);--ajforms-surface:var(--white);--ajforms-input-bg:var(--white);--ajc-bg:var(--gray-50);--ajc-surface:var(--white);--ajc-text:var(--gray-900);--ajc-muted:var(--gray-600);--ajmr-bg:var(--gray-50);--ajmr-surface:var(--white);--ajmr-text:var(--gray-900);--ajmr-muted:var(--gray-600);}';
        $css .= 'html[data-theme="light"] body{background:var(--gray-50);color:var(--gray-800);}';
        $css .= 'html[data-theme="light"] .site-header,html[data-theme="light"] .header-builder{background:var(--header-bg);color:var(--header-text);}';
        $css .= 'html[data-theme="light"] .site-footer{background:var(--footer-bg);color:var(--footer-text);}';
        $css .= 'html[data-theme="light"] input,html[data-theme="light"] select,html[data-theme="light"] textarea{background:var(--white);color:var(--gray-900);border-color:var(--gray-300);}';
        $css .= 'html[data-theme="light"] option{background:var(--white);color:var(--gray-900);}';
    }
    return $css;
}

function ajnanda_dark_toggle_boot_script() {
    if (!ajnanda_dark_toggle_enabled()) {
        return;
    }
    $site_dark = function_exists('ajnanda_is_dark_surface_mode_active') && ajnanda_is_dark_surface_mode_active();
    ?>
    <script>(function(){try{var stored=window.localStorage.getItem('ajnanda-theme');var theme=(stored==='dark'||stored==='light')?stored:(<?php echo $site_dark ? 'true' : 'false'; ?>?'dark':((window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches)?'dark':'light'));document.documentElement.setAttribute('data-theme',theme);}catch(e){document.documentElement.setAttribute('data-theme','<?php echo $site_dark ? 'dark' : 'light'; ?>');}})();</script>
    <?php
}
add_action('wp_head', 'ajnanda_dark_toggle_boot_script', 1);
add_action('login_head', 'ajnanda_dark_toggle_boot_script', 1);

function ajnanda_output_dark_toggle_css() {
    $css = ajnanda_get_dark_toggle_css();
    if ('' === $css) {
        return;
    }
    echo '<style id="ajnanda-dark-toggle-css">' . $css . '</style>' . "
"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS built from sanitized ramp values.
}
add_action('wp_head', 'ajnanda_output_dark_toggle_css', 12);

function ajnanda_output_dark_toggle_login_css() {
    $css = ajnanda_get_dark_toggle_css();
    if ('' === $css) {
        return;
    }
    $css .= 'html[data-theme="dark"] body.login{background:var(--gray-50);color:var(--gray-900);}';
    $css .= 'html[data-theme="dark"] body.login form,html[data-theme="dark"] #loginform{background:var(--white);color:var(--gray-900);border-color:var(--gray-200);}';
    $css .= 'html[data-theme="dark"] body.login label{color:var(--gray-700);}';
    $css .= 'html[data-theme="dark"] body.login input,html[data-theme="dark"] body.login select{background:var(--gray-100);color:var(--gray-900);border-color:var(--gray-200);}';
    $css .= 'html[data-theme="dark"] body.login #nav a,html[data-theme="dark"] body.login #backtoblog a{color:var(--gray-600);}';
    $css .= 'html[data-theme="dark"] body.login #nav a:hover,html[data-theme="dark"] body.login #backtoblog a:hover{color:var(--accent);}';
    $css .= 'html[data-theme="dark"] body.login .message,html[data-theme="dark"] body.login .notice,html[data-theme="dark"] body.login .success{background:var(--white);color:var(--gray-900);border-left-color:var(--accent);}';
    echo '<style id="ajnanda-dark-toggle-login-css">' . $css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS built from sanitized ramp values.
}
add_action('login_head', 'ajnanda_output_dark_toggle_login_css', 12);

function ajnanda_enqueue_dark_toggle() {
    if (!ajnanda_dark_toggle_enabled()) {
        return;
    }
    wp_enqueue_script('ajnanda-dark-toggle', get_template_directory_uri() . '/js/dark-toggle.js', array(), ajnanda_asset_version('js/dark-toggle.js'), true);
}
add_action('wp_enqueue_scripts', 'ajnanda_enqueue_dark_toggle');

function ajnanda_render_dark_toggle() {
    if (!ajnanda_dark_toggle_enabled()) {
        return;
    }
    ?>
    <button type="button" class="ajn-dark-toggle" aria-pressed="false" aria-label="<?php esc_attr_e('Toggle dark theme', 'ajnanda'); ?>">
        <svg class="ajn-dark-toggle__sun" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"></path></svg>
        <svg class="ajn-dark-toggle__moon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
    </button>
    <?php
}
