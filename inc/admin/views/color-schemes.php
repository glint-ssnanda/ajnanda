<?php
/**
 * AJNanda admin: Color Schemes screen — visual reference for the presets
 * in ajnanda_get_color_schemes() (inc/color-schemes.php), with a
 * non-destructive live preview link for each (inc/preview.php).
 *
 * Preview opens the real homepage recolored per request; Apply writes
 * the scheme's four brand theme_mods. For the same scheme plus a font
 * pairing, use Quick Kits in Appearance > Customize > Colors (Publish
 * to save).
 *
 * @package AJNanda
 * @var array<string,array> $schemes
 * @var string $active_slug
 * @var string $preview_page
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap ajnanda-admin-wrap">
    <?php if (!empty($_GET['ajnanda_scheme_applied']) && isset($schemes[sanitize_key(wp_unslash($_GET['ajnanda_scheme_applied']))])) : ?>
        <div class="notice notice-success is-dismissible"><p><?php echo esc_html(sprintf(__('Applied the %s color scheme. Your site colors have been updated.', 'ajnanda'), $schemes[sanitize_key(wp_unslash($_GET['ajnanda_scheme_applied']))]['label'])); ?></p></div>
    <?php elseif (!empty($_GET['ajnanda_scheme_error'])) : ?>
        <div class="notice notice-error is-dismissible"><p><?php esc_html_e('That color scheme could not be applied.', 'ajnanda'); ?></p></div>
    <?php endif; ?>
    <p><?php esc_html_e('Preview or apply colors alone here. For the same scheme plus a font pairing, use', 'ajnanda'); ?> <a href="<?php echo esc_url(admin_url('customize.php?autofocus[section]=colors')); ?>"><?php esc_html_e('Quick Kits in the Customizer', 'ajnanda'); ?></a> <?php esc_html_e('(Publish to save).', 'ajnanda'); ?></p>
    <?php if (class_exists('AJNanda_Color_Validator')) : ?>
        <section class="ajnanda-admin-card ajnanda-cv" id="ajnanda-cv">
            <h2><?php esc_html_e('Color Scheme Validator', 'ajnanda'); ?></h2>
            <form class="ajnanda-cv-controls" onsubmit="return false;">
                <label><?php esc_html_e('Baseline', 'ajnanda'); ?>
                    <select name="baseline"><?php foreach ($schemes as $slug => $scheme) : ?><option value="<?php echo esc_attr($slug); ?>" <?php selected($slug, AJNanda_Color_Validator::BASELINE); ?>><?php echo esc_html($scheme['label']); ?></option><?php endforeach; ?></select>
                </label>
                <label><?php esc_html_e('Compare with', 'ajnanda'); ?>
                    <select name="comparison"><?php foreach ($schemes as $slug => $scheme) : ?><option value="<?php echo esc_attr($slug); ?>" <?php selected($slug, AJNanda_Color_Validator::COMPARISON); ?>><?php echo esc_html($scheme['label']); ?></option><?php endforeach; ?></select>
                </label>
                <label><?php esc_html_e('Articles sampled', 'ajnanda'); ?>
                    <input type="number" name="articles" value="5" min="1" max="50" style="width:70px">
                </label>
                <label class="ajnanda-cv-check"><input type="checkbox" name="mobile_all"> <?php esc_html_e('Mobile on every page', 'ajnanda'); ?></label>
                <button type="button" class="button button-primary" data-cv-run><?php esc_html_e('Generate Validation Report', 'ajnanda'); ?></button>
                <button type="button" class="button" data-cv-download hidden><?php esc_html_e('Download Report', 'ajnanda'); ?></button>
            </form>
            <div class="ajnanda-cv-progress" hidden><progress max="100" value="0"></progress> <span data-cv-status></span></div>
            <details class="ajnanda-cv-help"><summary><?php esc_html_e('How it works', 'ajnanda'); ?></summary>
                <p><?php esc_html_e('Read-only. Scans theme files and saved styles/content for literal colors, then renders the Corporate Home demo through the existing preview and every public page with the brand colors swapped for this request only (the same four theme_mods a real apply writes). Computed colors are compared role by role; nothing is saved and the active scheme is not changed.', 'ajnanda'); ?></p>
            </details>
            <div class="ajnanda-cv-report" data-cv-report></div>
            <div class="ajnanda-cv-stage" data-cv-stage aria-hidden="true"></div>
        </section>
    <?php endif; ?>
    <div class="ajnanda-admin-grid">
        <?php foreach ($schemes as $slug => $scheme) : ?>
            <div class="ajnanda-admin-card">
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;">
                    <span style="display:inline-block;width:32px;height:32px;border-radius:50%;background:<?php echo esc_attr($scheme['swatch']); ?>;border:2px solid #fff;box-shadow:0 0 0 1px #dcdcde;flex-shrink:0;" aria-hidden="true"></span>
                    <h2 style="margin:0;">
                        <?php echo esc_html($scheme['label']); ?>
                        <?php if ($slug === $active_slug) : ?>
                            <span class="ajnanda-admin-pill is-success"><?php esc_html_e('Active now', 'ajnanda'); ?></span>
                        <?php endif; ?>
                    </h2>
                </div>

                <div style="display:flex;gap:6px;margin-bottom:12px;">
                    <?php foreach (array('primary', 'primary_dark', 'secondary', 'accent') as $role) : ?>
                        <span
                            title="<?php echo esc_attr(ucwords(str_replace('_', ' ', $role)) . ': ' . $scheme[$role]); ?>"
                            style="display:inline-block;width:100%;height:24px;border-radius:4px;background:<?php echo esc_attr($scheme[$role]); ?>;"
                        ></span>
                    <?php endforeach; ?>
                </div>

                <div class="ajnanda-admin-actions">
                    <a class="button button-secondary" href="<?php echo esc_url(ajnanda_get_scheme_preview_url($slug)); ?>" target="_blank" rel="noopener"><?php esc_html_e('Preview', 'ajnanda'); ?></a>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline;">
                    <input type="hidden" name="action" value="ajnanda_apply_color_scheme">
                    <input type="hidden" name="scheme" value="<?php echo esc_attr($slug); ?>">
                    <?php wp_nonce_field('ajnanda_apply_color_scheme_' . $slug); ?>
                    <?php if ($slug === $active_slug) : ?>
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
