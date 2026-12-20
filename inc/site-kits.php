<?php
/**
 * AJNanda Site Kits.
 *
 * Site kits are derived from the single color-scheme registry
 * (ajnanda_get_color_schemes() in inc/color-schemes.php): 17 schemes
 * carry a kit_slug/font_pairing/mood, and a kit is that scheme plus its font pairing.
 
 * @package AJNanda
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * @return array<string,array{label:string,color_scheme:string,font_pairing:string,mood:string}>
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

    foreach (ajnanda_get_site_kits() as $slug => $kit) {
        $kit_dark = !empty($kit['dark_surface']);
        if ($kit['color_scheme'] === $active_color && $kit['font_pairing'] === $active_font && $kit_dark === $active_dark) {
            return $slug;
        }
    }

    return 'custom';
}

/**
 * Apply a kit's underlying color scheme + font pairing to the real, saved
 * site settings — the one implementation used by `wp ajnanda site-kit
 * set` and the Starter Sites import form's opt-in "Apply this Site Kit"
 * checkbox — the two places that *do* mean to commit the change immediately.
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
    // Explicitly set (not skipped when absent) so applying a kit is fully
    // deterministic — a kit with no 'dark_surface' key means "light
    // surfaces," the same as every kit defined before this setting existed.
    set_theme_mod('ajnanda_dark_surface_mode', !empty($kit['dark_surface']));

    return true;
}
