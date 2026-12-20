<?php
/**
 * AJNanda admin: Site Kits screen — the single preview-and-apply place
 * for kits (inc/site-kits.php: color scheme + font pairing + layout
 * profile, style only, content untouched). Preview opens the real
 * homepage in the kit; Apply writes the style theme_mods. Fonts alone
 * live on Font Pairings, colors alone on Color Schemes.
 *
 * @package AJNanda
 * @var array<string,array> $kits
 * @var array<string,array> $pairings
 * @var string $active_kit
 * @var string $active_font
 * @var string $preview_page
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap ajnanda-admin-wrap">
    <?php if (!empty($_GET['ajnanda_kit_applied']) && isset($kits[sanitize_key(wp_unslash($_GET['ajnanda_kit_applied']))])) : ?>
        <div class="notice notice-success is-dismissible"><p><?php echo esc_html(sprintf(__('Applied the %s site kit. Colors, fonts and layout updated; content unchanged.', 'ajnanda'), $kits[sanitize_key(wp_unslash($_GET['ajnanda_kit_applied']))]['label'])); ?></p></div>
    <?php elseif (!empty($_GET['ajnanda_kit_error'])) : ?>
        <div class="notice notice-error is-dismissible"><p><?php esc_html_e('That site kit could not be applied.', 'ajnanda'); ?></p></div>
    <?php endif; ?>
    <p><?php esc_html_e('Preview or apply a site kit here — colors, fonts and layout in one click. Your content, menus and homepage do not change.', 'ajnanda'); ?></p>
    <div class="ajnanda-admin-grid">
        <?php foreach ($kits as $slug => $kit) :
            $color_schemes = function_exists('ajnanda_get_color_schemes') ? ajnanda_get_color_schemes() : array();
            $scheme  = isset($color_schemes[$kit['color_scheme']]) ? $color_schemes[$kit['color_scheme']] : null;
            $pairing = isset($pairings[$kit['font_pairing']]) ? $pairings[$kit['font_pairing']] : null;
            if (!$scheme || !$pairing) {
                continue;
            }
        ?>
            <div class="ajnanda-admin-card">
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;">
                    <span style="display:inline-block;width:32px;height:32px;border-radius:50%;background:<?php echo esc_attr($scheme['swatch']); ?>;border:2px solid #fff;box-shadow:0 0 0 1px #dcdcde;flex-shrink:0;" aria-hidden="true"></span>
                    <h2 style="margin:0;font-family:<?php echo esc_attr($pairing['heading_stack']); ?>;">
                        <?php echo esc_html($kit['label']); ?>
                        <?php if ($slug === $active_kit) : ?>
                            <span class="ajnanda-admin-pill is-success"><?php esc_html_e('Active now', 'ajnanda'); ?></span>
                        <?php endif; ?>
                    </h2>
                </div>

                <p class="description"><?php echo esc_html($kit['mood']); ?></p>

                <div style="display:flex;gap:6px;margin-bottom:8px;">
                    <?php foreach (array('primary', 'primary_dark', 'secondary', 'accent') as $role) : ?>
                        <span
                            title="<?php echo esc_attr(ucwords(str_replace('_', ' ', $role)) . ': ' . $scheme[$role]); ?>"
                            style="display:inline-block;width:100%;height:20px;border-radius:4px;background:<?php echo esc_attr($scheme[$role]); ?>;"
                        ></span>
                    <?php endforeach; ?>
                </div>
                <p class="description"><?php echo esc_html($scheme['label']); ?> + <?php echo esc_html($pairing['label']); ?> + <?php echo esc_html(ajnanda_get_site_kit_layouts()[$kit['layout']]['label']); ?> <?php esc_html_e('layout', 'ajnanda'); ?><?php echo !empty($kit['dark_surface']) ? ' + ' . esc_html__('dark surface', 'ajnanda') : ''; ?></p>

                <div class="ajnanda-admin-actions">
                    <a
                        class="button button-primary ajnanda-preview-link"
                        target="_blank"
                        rel="noopener"
                        href="<?php echo esc_url(ajnanda_get_site_kit_preview_url($slug)); ?>"
                    ><?php esc_html_e('Preview', 'ajnanda'); ?> ↗</a>
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline;">
                        <input type="hidden" name="action" value="ajnanda_apply_site_kit">
                        <input type="hidden" name="kit" value="<?php echo esc_attr($slug); ?>">
                        <?php wp_nonce_field('ajnanda_apply_site_kit_' . $slug); ?>
                        <?php if ($slug === $active_kit) : ?>
                            <button type="submit" class="button button-primary" disabled><?php esc_html_e('Applied', 'ajnanda'); ?></button>
                        <?php else : ?>
                            <button type="submit" class="button button-primary"><?php esc_html_e('Apply', 'ajnanda'); ?></button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

</div>
