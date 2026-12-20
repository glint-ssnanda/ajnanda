<?php
/**
 * AJNanda Site Kits.
 *
 * Site kits are derived from the single color-scheme registry
 * (ajnanda_get_color_schemes() in inc/color-schemes.php): 17 schemes
 * carry a kit_slug/font_pairing/mood, and a kit is that scheme plus its
 * font pairing plus a layout profile (radius/section-spacing tokens).
 * Style only: applying or previewing a kit never touches content,
 * menus, or the homepage (that is Starter Sites, a separate import).
 * The Site Kits admin page is the single preview-and-apply place.
 
 * @package AJNanda
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Layout profiles: the only layout a kit carries, as tokens. Standard
 * matches the pre-kit defaults (1.5rem card radius, 5rem sections), so
 * existing sites render identically until a kit is applied.
 *
 * @return array<string,array{label:string,radius:string,section_spacing:string}>
 */
function ajnanda_get_site_kit_layouts() {
    return array(
        'standard'  => array('label' => __('Standard', 'ajnanda'),  'radius' => '1.5rem',  'section_spacing' => '5rem'),
        'minimal'   => array('label' => __('Minimal', 'ajnanda'),   'radius' => '0.75rem', 'section_spacing' => '4rem'),
        'editorial' => array('label' => __('Editorial', 'ajnanda'), 'radius' => '0.5rem',  'section_spacing' => '5.5rem'),
        'bold'      => array('label' => __('Bold', 'ajnanda'),      'radius' => '0.25rem', 'section_spacing' => '4rem'),
        'rounded'   => array('label' => __('Rounded', 'ajnanda'),   'radius' => '2rem',    'section_spacing' => '4.5rem'),
        'technical' => array('label' => __('Technical', 'ajnanda'), 'radius' => '0.25rem', 'section_spacing' => '3.5rem'),
    );
}

/** Layout profile per font pairing, so kits stay derived, not duplicated. */
function ajnanda_site_kit_layout_for_pairing($pairing) {
    $map = array(
        'classic' => 'standard', 'modern-sans' => 'minimal',
        'elegant-serif' => 'editorial', 'bold-display' => 'bold',
        'playful-rounded' => 'rounded', 'developer-mono' => 'technical',
    );
    return isset($map[$pairing]) ? $map[$pairing] : 'standard';
}

function ajnanda_get_active_site_kit_layout_slug() {
    $layouts = ajnanda_get_site_kit_layouts();
    $slug = get_theme_mod('ajnanda_site_kit_layout', 'standard');
    return isset($layouts[$slug]) ? $slug : 'standard';
}

function ajnanda_output_site_kit_layout_css() {
    $layout = ajnanda_get_site_kit_layouts()[ajnanda_get_active_site_kit_layout_slug()];
    echo '<style id="ajnanda-site-kit-layout">:root{--ajn-kit-radius:' . esc_attr($layout['radius']) . ';--ajn-kit-section-spacing:' . esc_attr($layout['section_spacing']) . ';}</style>' . "\n";
}
add_action('wp_head', 'ajnanda_output_site_kit_layout_css');

/**
 * @return array<string,array{label:string,color_scheme:string,font_pairing:string,layout:string,dark_surface:bool,mood:string}>
 */
function ajnanda_get_site_kits() {
    $kits = array();
    if (!function_exists('ajnanda_get_color_schemes')) {
        return $kits;
    }
    foreach (ajnanda_get_color_schemes() as $scheme_slug => $scheme) {
        if (empty($scheme['kit_slug']) || empty($scheme['font_pairing'])) {
            continue;
        }
        $kits[$scheme['kit_slug']] = array(
            'label'        => preg_replace('/\s*\(.*\)$/', '', $scheme['label']),
            'color_scheme' => $scheme_slug,
            'font_pairing' => $scheme['font_pairing'],
            'layout'       => ajnanda_site_kit_layout_for_pairing($scheme['font_pairing']),
            'dark_surface' => !empty($scheme['dark_surface']),
            'mood'         => isset($scheme['mood']) ? $scheme['mood'] : '',
        );
    }
    return $kits;
}

/**
 * Which kit (if any) matches the site's current, actually-saved color
 * scheme AND font pairing. Same idea as
 * ajnanda_get_active_color_scheme_slug() — returns 'custom' the moment
 * either half has been hand-tuned away from a registered kit.
 *
 * @return string A key from ajnanda_get_site_kits(), or 'custom'.
 */
function ajnanda_get_active_site_kit_slug() {
    $active_color = function_exists('ajnanda_get_active_color_scheme_slug') ? ajnanda_get_active_color_scheme_slug() : '';
    $active_font  = function_exists('ajnanda_get_active_font_pairing_slug') ? ajnanda_get_active_font_pairing_slug() : '';
    $active_dark  = function_exists('ajnanda_is_dark_surface_mode_active') ? ajnanda_is_dark_surface_mode_active() : false;
    $active_layout = ajnanda_get_active_site_kit_layout_slug();

    foreach (ajnanda_get_site_kits() as $slug => $kit) {
        $kit_dark = !empty($kit['dark_surface']);
        if ($kit['color_scheme'] === $active_color && $kit['font_pairing'] === $active_font && $kit_dark === $active_dark && $kit['layout'] === $active_layout) {
            return $slug;
        }
    }

    return 'custom';
}

/**
 * Apply a kit's underlying color scheme + font pairing to the real, saved
 * site settings — the one implementation used by the Site Kits admin
 * page Apply button, `wp ajnanda site-kit set`, and the Starter Sites
 * import form's opt-in "Apply this Site Kit" checkbox. Style only:
 * color/font/layout/dark-surface theme_mods, never content.
 *
 * @param string $kit_slug A key from ajnanda_get_site_kits().
 * @return bool True on success, false for an unknown kit or color scheme.
 */
function ajnanda_apply_site_kit($kit_slug) {
    $kits = ajnanda_get_site_kits();
    if (!isset($kits[$kit_slug])) {
        return false;
    }

    $kit     = $kits[$kit_slug];
    $schemes = function_exists('ajnanda_get_color_schemes') ? ajnanda_get_color_schemes() : array();
    if (!isset($schemes[$kit['color_scheme']])) {
        return false;
    }

    $scheme = $schemes[$kit['color_scheme']];
    set_theme_mod('theme_primary_color', $scheme['primary']);
    set_theme_mod('theme_primary_dark_color', $scheme['primary_dark']);
    set_theme_mod('theme_secondary_color', $scheme['secondary']);
    set_theme_mod('theme_accent_color', $scheme['accent']);
    set_theme_mod('theme_font_pairing', $kit['font_pairing']);
    set_theme_mod('ajnanda_site_kit_layout', $kit['layout']);
    // Legacy header/footer font pins would keep old fonts under the kit.
    foreach (array('header_font_family', 'footer_font_family') as $pin) {
        if (in_array(get_theme_mod($pin), array('Inter', 'Poppins'), true)) {
            remove_theme_mod($pin);
        }
    }
    // Explicitly set (not skipped when absent) so applying a kit is fully
    // deterministic — a kit with no 'dark_surface' key means "light
    // surfaces," the same as every kit defined before this setting existed.
    set_theme_mod('ajnanda_dark_surface_mode', !empty($kit['dark_surface']));

    return true;
}

add_action('admin_post_ajnanda_apply_site_kit', function () {
    if (!current_user_can('edit_theme_options')) {
        wp_die(esc_html__('You do not have permission to apply a site kit.', 'ajnanda'));
    }
    $slug = isset($_POST['kit']) ? sanitize_key(wp_unslash($_POST['kit'])) : '';
    check_admin_referer('ajnanda_apply_site_kit_' . $slug);
    $applied = ajnanda_apply_site_kit($slug);
    wp_safe_redirect(add_query_arg(
        $applied ? array('page' => 'ajnanda-site-kits', 'ajnanda_kit_applied' => $slug) : array('page' => 'ajnanda-site-kits', 'ajnanda_kit_error' => '1'),
        admin_url('admin.php')
    ));
    exit;
});
