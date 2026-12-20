<?php
/**
 * AJNanda Color Schemes.
 *
 * AJNanda already has a real, native color system: 4 WP_Customize_Color_Control
 * pickers (Primary Color, Primary Hover Color, Secondary Color, Accent Color)
 * registered under the built-in Appearance → Customize → Colors panel
 * (functions.php, theme_primary_color / theme_primary_dark_color /
 * theme_secondary_color / theme_accent_color, output as :root custom
 * properties by ajnanda_customizer_css() on wp_head). That system already
 * gives unlimited custom colors via WordPress's native color picker — this
 * file does NOT duplicate it with a second setting. It:
 *
 *  1. Closes the one real gap in that system: ajnanda_customizer_css() only
 *     hooks `wp_head`, so its colors never reach the block editor's iframe
 *     — confirmed against a real AJNanda site (fed.ddev.site) whose actual
 *     brand color (#B45309) was correctly live on the frontend but the
 *     "Choose a pattern" modal still previewed default blue, because those
 *     previews render inside the iframed editor, which the frontend-only
 *     hook never reaches.
 *   2. Lets a single page in the Page Library use a different preset than
 *     the site-wide one, by wrapping that page's content in a matching
 *     .ajnanda-scheme-{slug} class (see style.css) — scoped to one page,
 *     with a warning that it won't match the rest of the site.
 *
 * @package AJNanda
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Named quick-fill presets for the theme's 4 real brand-color settings.
 * Primary/secondary/accent values reuse the theme's existing theme.json
 * palette colors (primary-blue, deep-blue, purple, gold, ink); "amber"
 * matches a real AJNanda site's existing hand-set brand color exactly.
 * Only the "-dark" hover shades are new, matching the theme's existing
 * practice of keeping hover shades in style.css rather than theme.json.
 *
 * @return array<string,array{label:string,swatch:string,primary:string,primary_dark:string,secondary:string,accent:string}>
 */
function ajnanda_get_color_schemes() {
    return array(
        'blue' => array('kit_slug' => 'corporate-blue', 'font_pairing' => 'classic', 'mood' => __('Blue and purple with an amber accent, and classic serif headings over a clean sans body.', 'ajnanda'), 'dark_surface' => false,
            'label' => __('Blue (Default)', 'ajnanda'), 'swatch' => '#2563eb',
            'primary' => '#2563eb', 'primary_dark' => '#1e40af', 'secondary' => '#7c3aed', 'accent' => '#f59e0b',
        ),
        'purple' => array(
            'label' => __('Purple', 'ajnanda'), 'swatch' => '#7c3aed',
            'primary' => '#7c3aed', 'primary_dark' => '#6d28d9', 'secondary' => '#2563eb', 'accent' => '#f59e0b',
        ),
        'gold' => array('kit_slug' => 'elegant-gold', 'font_pairing' => 'elegant-serif', 'mood' => __('Gold on near-black ink with a warm brown hover and serif headings.', 'ajnanda'), 'dark_surface' => false,
            'label' => __('Gold', 'ajnanda'), 'swatch' => '#f59e0b',
            'primary' => '#f59e0b', 'primary_dark' => '#b45309', 'secondary' => '#111827', 'accent' => '#92400e',
        ),
        'dark' => array('kit_slug' => 'dark-premium', 'font_pairing' => 'elegant-serif', 'mood' => __('Near-black ink with a gold accent and elegant serif headings.', 'ajnanda'), 'dark_surface' => false,
            'label' => __('Dark', 'ajnanda'), 'swatch' => '#111827',
            'primary' => '#111827', 'primary_dark' => '#000000', 'secondary' => '#f59e0b', 'accent' => '#f59e0b',
        ),
        'amber' => array('kit_slug' => 'family-warmth', 'font_pairing' => 'elegant-serif', 'mood' => __('Warm amber on deep brown with a blue accent and serif headings.', 'ajnanda'), 'dark_surface' => false,
            'label' => __('Amber', 'ajnanda'), 'swatch' => '#b45309',
            'primary' => '#b45309', 'primary_dark' => '#92400e', 'secondary' => '#111827', 'accent' => '#f59e0b',
        ),
        'teal' => array(
            'label' => __('Teal', 'ajnanda'), 'swatch' => '#0d9488',
            'primary' => '#0d9488', 'primary_dark' => '#0f766e', 'secondary' => '#111827', 'accent' => '#f59e0b',
        ),
        'emerald' => array('kit_slug' => 'kinetic-clinic', 'font_pairing' => 'bold-display', 'mood' => __('Emerald green with an amber accent and heavy display headings.', 'ajnanda'), 'dark_surface' => false,
            'label' => __('Emerald', 'ajnanda'), 'swatch' => '#059669',
            'primary' => '#059669', 'primary_dark' => '#047857', 'secondary' => '#111827', 'accent' => '#f59e0b',
        ),
        'red' => array(
            'label' => __('Red', 'ajnanda'), 'swatch' => '#dc2626',
            'primary' => '#dc2626', 'primary_dark' => '#b91c1c', 'secondary' => '#111827', 'accent' => '#f59e0b',
        ),
        'rose' => array(
            'label' => __('Rose', 'ajnanda'), 'swatch' => '#e11d48',
            'primary' => '#e11d48', 'primary_dark' => '#be123c', 'secondary' => '#111827', 'accent' => '#f59e0b',
        ),
        'pink' => array(
            'label' => __('Pink', 'ajnanda'), 'swatch' => '#db2777',
            'primary' => '#db2777', 'primary_dark' => '#be185d', 'secondary' => '#111827', 'accent' => '#f59e0b',
        ),
        'orange' => array('kit_slug' => 'bold-startup', 'font_pairing' => 'bold-display', 'mood' => __('Bright orange with a blue accent and heavy display headings.', 'ajnanda'), 'dark_surface' => false,
            'label' => __('Orange', 'ajnanda'), 'swatch' => '#ea580c',
            'primary' => '#ea580c', 'primary_dark' => '#c2410c', 'secondary' => '#111827', 'accent' => '#2563eb',
        ),
        'indigo' => array('kit_slug' => 'modern-tech', 'font_pairing' => 'modern-sans', 'mood' => __('Indigo with a gold accent and a modern all-sans pairing.', 'ajnanda'), 'dark_surface' => false,
            'label' => __('Indigo', 'ajnanda'), 'swatch' => '#4f46e5',
            'primary' => '#4f46e5', 'primary_dark' => '#4338ca', 'secondary' => '#7c3aed', 'accent' => '#f59e0b',
        ),
        'sky' => array('kit_slug' => 'developer-portfolio', 'font_pairing' => 'developer-mono', 'mood' => __('Deep blue with an amber accent and a mono, code-editor feel.', 'ajnanda'), 'dark_surface' => false,
            'label' => __('Sky', 'ajnanda'), 'swatch' => '#0284c7',
            'primary' => '#0284c7', 'primary_dark' => '#0369a1', 'secondary' => '#111827', 'accent' => '#f59e0b',
        ),
        'cyan' => array(
            'label' => __('Cyan', 'ajnanda'), 'swatch' => '#0891b2',
            'primary' => '#0891b2', 'primary_dark' => '#0e7490', 'secondary' => '#111827', 'accent' => '#f59e0b',
        ),
        'violet' => array('kit_slug' => 'deep-space', 'font_pairing' => 'elegant-serif', 'mood' => __('Violet on deep space-blue with an amber accent and serif headings, on a dark surface.', 'ajnanda'), 'dark_surface' => true,
            'label' => __('Violet', 'ajnanda'), 'swatch' => '#6d28d9',
            'primary' => '#6d28d9', 'primary_dark' => '#5b21b6', 'secondary' => '#2563eb', 'accent' => '#f59e0b',
        ),
        'fuchsia' => array('kit_slug' => 'lab-fluoro', 'font_pairing' => 'modern-sans', 'mood' => __('Fuchsia and lime on deep magenta with a modern all-sans pairing, on a dark surface.', 'ajnanda'), 'dark_surface' => true,
            'label' => __('Fuchsia', 'ajnanda'), 'swatch' => '#c026d3',
            'primary' => '#c026d3', 'primary_dark' => '#a21caf', 'secondary' => '#111827', 'accent' => '#f59e0b',
        ),
        'lime' => array(
            'label' => __('Lime', 'ajnanda'), 'swatch' => '#65a30d',
            'primary' => '#65a30d', 'primary_dark' => '#4d7c0f', 'secondary' => '#111827', 'accent' => '#f59e0b',
        ),
        'slate' => array('kit_slug' => 'minimal-slate', 'font_pairing' => 'modern-sans', 'mood' => __('Slate with an amber accent and a minimal all-sans pairing.', 'ajnanda'), 'dark_surface' => false,
            'label' => __('Slate', 'ajnanda'), 'swatch' => '#334155',
            'primary' => '#334155', 'primary_dark' => '#1e293b', 'secondary' => '#64748b', 'accent' => '#f59e0b',
        ),
        'navy' => array(
            'label' => __('Navy', 'ajnanda'), 'swatch' => '#1e3a8a',
            'primary' => '#1e3a8a', 'primary_dark' => '#172554', 'secondary' => '#2563eb', 'accent' => '#f59e0b',
        ),
        'crimson' => array(
            'label' => __('Crimson', 'ajnanda'), 'swatch' => '#991b1b',
            'primary' => '#991b1b', 'primary_dark' => '#7f1d1d', 'secondary' => '#111827', 'accent' => '#f59e0b',
        ),
        'neon-funk' => array('kit_slug' => 'neon-night', 'font_pairing' => 'bold-display', 'mood' => __('Hot pink on near-black with a mint accent and heavy display headings.', 'ajnanda'), 'dark_surface' => false,
            'label' => __('Neon Funk', 'ajnanda'), 'swatch' => '#d946ef',
            'primary' => '#d946ef', 'primary_dark' => '#a21caf', 'secondary' => '#22d3ee', 'accent' => '#facc15',
        ),
        'bubblegum' => array('kit_slug' => 'bubblegum-pop', 'font_pairing' => 'playful-rounded', 'mood' => __('Pink on deep rose with a mint accent and rounded, friendly type.', 'ajnanda'), 'dark_surface' => false,
            'label' => __('Bubblegum', 'ajnanda'), 'swatch' => '#f472b6',
            'primary' => '#f472b6', 'primary_dark' => '#db2777', 'secondary' => '#a78bfa', 'accent' => '#fbbf24',
        ),
        'nursery' => array('kit_slug' => 'little-one', 'font_pairing' => 'playful-rounded', 'mood' => __('Soft pastel pink and blue with a gold accent and rounded, friendly type.', 'ajnanda'), 'dark_surface' => false,
            'label' => __('Nursery', 'ajnanda'), 'swatch' => '#a5b4fc',
            'primary' => '#a5b4fc', 'primary_dark' => '#818cf8', 'secondary' => '#86efac', 'accent' => '#fde047',
        ),
        'aubergine' => array('kit_slug' => 'ubuntu-terminal', 'font_pairing' => 'developer-mono', 'mood' => __('Ubuntu aubergine with orange highlights and mono type, on a dark surface.', 'ajnanda'), 'dark_surface' => true,
            'label' => __('Aubergine', 'ajnanda'), 'swatch' => '#e9541d',
            'primary' => '#e9541d', 'primary_dark' => '#c2410c', 'secondary' => '#3b0764', 'accent' => '#f59e0b',
        ),
        'plain' => array('kit_slug' => 'plain', 'font_pairing' => 'classic', 'mood' => __('Plain black on white, no color at all.', 'ajnanda'), 'dark_surface' => false,
            'label' => __('Plain (Monochrome)', 'ajnanda'), 'swatch' => '#171717',
            'primary' => '#171717', 'primary_dark' => '#000000', 'secondary' => '#404040', 'accent' => '#737373',
        ),
        'white' => array('kit_slug' => 'white', 'font_pairing' => 'classic', 'mood' => __('White on white, barely-there and minimal.', 'ajnanda'), 'dark_surface' => false,
            'label' => __('White', 'ajnanda'), 'swatch' => '#ffffff',
            'primary' => '#ffffff', 'primary_dark' => '#f3f4f6', 'secondary' => '#ffffff', 'accent' => '#737373',
        ),
    );
}

/**
 * The theme's 4 real brand-color settings, as currently saved — same
 * theme_mod names and defaults as functions.php's ajnanda_customizer_css(),
 * so this always reflects exactly what the frontend already shows,
 * whether that came from a preset, the native color pickers, or a value
 * set before this file existed.
 *
 * @return array{primary:string,primary_dark:string,secondary:string,accent:string}
 */
function ajnanda_get_active_brand_colors() {
    return array(
        'primary'      => get_theme_mod('theme_primary_color', '#2563eb'),
        'primary_dark' => get_theme_mod('theme_primary_dark_color', '#1e40af'),
        'secondary'    => get_theme_mod('theme_secondary_color', '#7c3aed'),
        'accent'       => get_theme_mod('theme_accent_color', '#f59e0b'),
    );
}

/**
 * Which preset (if any) matches the current brand colors exactly.
 *
 * @return string A key from ajnanda_get_color_schemes(), or 'custom' if the
 *                 saved colors don't exactly match any preset (e.g. picked
 *                 by hand in the native color pickers).
 */
function ajnanda_get_active_color_scheme_slug() {
    $active = array_map('strtolower', ajnanda_get_active_brand_colors());

    foreach (ajnanda_get_color_schemes() as $slug => $scheme) {
        if (
            strtolower($scheme['primary']) === $active['primary']
            && strtolower($scheme['primary_dark']) === $active['primary_dark']
            && strtolower($scheme['secondary']) === $active['secondary']
            && strtolower($scheme['accent']) === $active['accent']
        ) {
            return $slug;
        }
    }

    return 'custom';
}

/**
 * Set the scheme body class, stripping any existing ajnanda-scheme-*
 * class first so the active, previewed and validated schemes can never
 * conflict (e.g. body.ajnanda-scheme-white.ajnanda-scheme-plain).
 * Plain and White need the class: their surfaces, links and buttons are
 * re-pointed by scoped tokens in style.css, not by the 4 brand variables
 * alone (white brand colors would be white-on-white; Plain must stay
 * grayscale with filled buttons in light and dark).
 *
 * @param string[] $classes Body classes.
 * @param string   $scheme_slug Scheme slug, or '' to only strip.
 * @return string[]
 */
function ajnanda_set_scheme_body_class($classes, $scheme_slug) {
    $classes = array_values(array_filter((array) $classes, function ($class) {
        return 0 !== strpos($class, 'ajnanda-scheme-');
    }));
    if ($scheme_slug) {
        $classes[] = 'ajnanda-scheme-' . sanitize_html_class($scheme_slug);
    }
    return $classes;
}

function ajnanda_active_scheme_body_class($classes) {
    $scheme = ajnanda_get_active_color_scheme_slug();
    if (in_array($scheme, array('plain', 'white'), true)) {
        return ajnanda_set_scheme_body_class($classes, $scheme);
    }
    return $classes;
}
add_filter('body_class', 'ajnanda_active_scheme_body_class');

/**
 * @param array{primary:string,primary_dark:string,secondary:string,accent:string} $c
 * @return string A `:root{...}` CSS custom-property override.
 */
function ajnanda_format_brand_colors_css(array $c) {
    return sprintf(
        ':root{--primary:%1$s;--primary-dark:%2$s;--secondary:%3$s;--accent:%4$s;}',
        esc_attr($c['primary']),
        esc_attr($c['primary_dark']),
        esc_attr($c['secondary']),
        esc_attr($c['accent'])
    );
}

/**
 * @return string A `:root{...}` CSS custom-property override for the
 *                theme's 4 real brand-color settings, from their current
 *                saved values (not tied to a preset).
 */
function ajnanda_get_active_brand_colors_css() {
    return ajnanda_format_brand_colors_css(ajnanda_get_active_brand_colors());
}

/**
 * Same idea as ajnanda_get_active_brand_colors_css(), but for any named
 * preset regardless of what's currently saved — used by the non-destructive
 * preview system (inc/preview.php) so a scheme can be previewed without
 * changing the site's actual colors.
 *
 * @param string $slug A key from ajnanda_get_color_schemes().
 * @return string `:root{...}` CSS, or '' for an unknown slug.
 */
function ajnanda_get_color_scheme_preset_css($slug) {
    $schemes = ajnanda_get_color_schemes();
    if (!isset($schemes[$slug])) {
        return '';
    }
    return ajnanda_format_brand_colors_css($schemes[$slug]);
}

/**
 * Wrap a block of page content in a per-page color-preset class. Used by
 * the Page Library "Add as New Page" action when the chosen preset differs
 * from the site's current brand colors. No-op when it matches, to avoid an
 * unnecessary wrapper group on the common path.
 *
 * @param string $content Composed block markup.
 * @param string $slug    Color scheme slug.
 * @return string
 */
function ajnanda_wrap_content_with_color_scheme($content, $slug) {
    $schemes = ajnanda_get_color_schemes();
    if (!isset($schemes[$slug]) || $slug === ajnanda_get_active_color_scheme_slug()) {
        return $content;
    }

    $class = 'ajnanda-scheme-' . $slug;

    return '<!-- wp:group {"className":"' . $class . '","layout":{"type":"constrained"}} -->'
        . '<div class="wp-block-group ' . $class . '">' . $content . '</div>'
        . '<!-- /wp:group -->';
}

/* -----------------------------------------------------------------------
 * Close the editor gap: push the theme's real, already-saved brand colors
 * into the classic editor stylesheet and the iframed editor/pattern
 * previews. Does not touch the frontend — ajnanda_customizer_css() already
 * covers it on wp_head, this would just be a redundant duplicate there.
 * ------------------------------------------------------------------- */

function ajnanda_enqueue_color_scheme_editor_css() {
    if (!wp_style_is('ajnanda-pro-editor-style', 'registered')) {
        return;
    }
    wp_add_inline_style('ajnanda-pro-editor-style', ajnanda_get_active_brand_colors_css());
}
add_action('enqueue_block_editor_assets', 'ajnanda_enqueue_color_scheme_editor_css', 20);

/**
 * Reaches the iframed block editor canvas and, critically, the "Choose a
 * pattern" modal's own preview thumbnails — neither is covered by a normal
 * enqueued stylesheet, only by being added to the editor's own settings.
 */
function ajnanda_add_color_scheme_to_iframed_editor($settings) {
    if (!isset($settings['styles']) || !is_array($settings['styles'])) {
        $settings['styles'] = array();
    }
    $settings['styles'][] = array('css' => ajnanda_get_active_brand_colors_css());
    return $settings;
}
add_filter('block_editor_settings_all', 'ajnanda_add_color_scheme_to_iframed_editor');

/**
 * Apply a color scheme: write its four brand colors to theme_mods.
 * Used by the Apply button on the Color Schemes admin page, the single place for scheme colors.
 *
 */
function ajnanda_apply_color_scheme($slug) {
    $schemes = ajnanda_get_color_schemes();
    if (!isset($schemes[$slug])) {
        return false;
    }
    $scheme = $schemes[$slug];
    set_theme_mod('theme_primary_color', $scheme['primary']);
    set_theme_mod('theme_primary_dark_color', $scheme['primary_dark']);
    set_theme_mod('theme_secondary_color', $scheme['secondary']);
    set_theme_mod('theme_accent_color', $scheme['accent']);
    return true;
}

add_action('admin_post_ajnanda_apply_color_scheme', function () {
    if (!current_user_can('edit_theme_options')) {
        wp_die(esc_html__('You do not have permission to apply a color scheme.', 'ajnanda'));
    }
    $slug = isset($_POST['scheme']) ? sanitize_key(wp_unslash($_POST['scheme'])) : '';
    check_admin_referer('ajnanda_apply_color_scheme_' . $slug);
    $applied = ajnanda_apply_color_scheme($slug);
    $redirect = add_query_arg(
        $applied ? array('page' => 'ajnanda-color-schemes', 'ajnanda_scheme_applied' => $slug) : array('page' => 'ajnanda-color-schemes', 'ajnanda_scheme_error' => '1'),
        admin_url('admin.php')
    );
    wp_safe_redirect($redirect);
    exit;
});



/**
 * Print the brand vars on login_head and point WordPress's own login
 * controls at them. ajnanda_customizer_css() only hooks wp_head, so the
 * login screen never saw --primary/--primary-dark/--secondary/--accent
 * and kept WordPress's default blue button/links/focus rings under every
 * scheme. White's brand colors are white-on-white, so on login they are
 * printed as ink tones instead (same idea as the Plain/White scoped
 * tokens in style.css); Gold/Plain print their saved brand colors as-is.
 * Login link/text/surface/border/button colors go through the same
 * --ajn-* semantic tokens as the frontend: light values on body.login,
 * dark values under html[data-theme="dark"] (Plain/White near-white
 * links, other schemes a color-mix() lightened brand link).
 */
function ajnanda_print_login_brand_css() {
    $scheme = ajnanda_get_active_color_scheme_slug();
    $colors = ajnanda_get_active_brand_colors();
    if ('white' === $scheme) {
        $colors = array(
            'primary'      => '#111111',
            'primary_dark' => '#000000',
            'secondary'    => '#404040',
            'accent'       => $colors['accent'],
        );
    }
    echo '<style id="ajnanda-login-brand">';
    echo ajnanda_format_brand_colors_css($colors); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- esc_attr() inside.
    echo 'body.login{--ajn-link:var(--primary);--ajn-link-hover:var(--primary-dark);--ajn-text:#1f2937;--ajn-surface:#ffffff;--ajn-border:#e5e7eb;--ajn-button-bg:var(--primary);--ajn-button-bg-hover:var(--primary-dark);--ajn-button-text:#ffffff;--ajn-button-border:var(--secondary);background:var(--ajn-surface);color:var(--ajn-text);}'
        . 'body.login form{background:var(--ajn-surface);border-color:var(--ajn-border);color:var(--ajn-text);}'
        . 'body.login form .input{background:var(--ajn-surface);border-color:var(--ajn-border);color:var(--ajn-text);}'
        . 'body.login.wp-core-ui .button-primary{background:var(--ajn-button-bg);border-color:var(--ajn-button-border);color:var(--ajn-button-text);box-shadow:none;text-shadow:none;}'
        . 'body.login.wp-core-ui .button-primary:hover,body.login.wp-core-ui .button-primary:focus,body.login.wp-core-ui .button-primary:active{background:var(--ajn-button-bg-hover);border-color:var(--ajn-button-border);color:var(--ajn-button-text);}'
        . 'body.login.wp-core-ui .button-secondary{color:var(--ajn-link);border-color:var(--ajn-link);}'
        . 'body.login.wp-core-ui .button-secondary:hover,body.login.wp-core-ui .button-secondary:focus{color:var(--ajn-link-hover);border-color:var(--ajn-link-hover);}'
        . 'body.login #nav a,body.login #backtoblog a,body.login .privacy-policy-page-link a{color:var(--ajn-link);}'
        . 'body.login #nav a:hover,body.login #backtoblog a:hover,body.login .privacy-policy-page-link a:hover,body.login a:focus{color:var(--ajn-link-hover);}'
        . 'body.login form .input:focus,body.login input[type="checkbox"]:focus{border-color:var(--ajn-link);box-shadow:0 0 0 1px var(--ajn-link);outline:2px solid transparent;}'
        . 'body.login input[type="checkbox"],body.login input[type="radio"]{accent-color:var(--ajn-link);}'
        . 'body.login .message,body.login .notice{border-left-color:var(--accent);}'
        . 'body.login .wp-pwd .button{color:var(--ajn-link);}'
        . 'html[data-theme="dark"] body.login{--ajn-link:color-mix(in srgb, var(--primary) 55%, #ffffff);--ajn-link-hover:color-mix(in srgb, var(--primary) 35%, #ffffff);--ajn-text:#e4e7eb;--ajn-surface:#1a1d24;--ajn-border:#2d323b;}'
        . 'html[data-theme="dark"] body.login form .input:focus,html[data-theme="dark"] body.login input[type="checkbox"]:focus{border-color:var(--ajn-link);box-shadow:0 0 0 1px var(--ajn-link);}'
        . 'html[data-theme="dark"] body.login.wp-core-ui .button-secondary{color:var(--ajn-link);border-color:var(--ajn-link);}';
    if ('plain' === $scheme) {
        echo 'html[data-theme="dark"] body.login{--ajn-link:#fafafa;--ajn-link-hover:#d4d4d4;--ajn-text:#e4e7eb;--ajn-surface:#1a1d24;--ajn-border:#2d323b;--ajn-button-bg:#fafafa;--ajn-button-bg-hover:#d4d4d4;--ajn-button-text:#171717;--ajn-button-border:#fafafa;}';
    } elseif ('white' === $scheme) {
        echo 'html[data-theme="dark"] body.login{--ajn-link:#fafafa;--ajn-link-hover:#d4d4d4;--ajn-text:#e4e7eb;--ajn-surface:#1a1d24;--ajn-border:#2d323b;--ajn-button-bg:#171717;--ajn-button-bg-hover:#262626;--ajn-button-text:#fafafa;--ajn-button-border:#fafafa;}';
    }
    echo '</style>' . "\n";
}
add_action('login_head', 'ajnanda_print_login_brand_css', 20);
    
