<?php
/**
 * AJNanda admin: Font Pairings screen — the single place for site fonts.
 * Preview opens the real homepage in the pairing; Apply writes
 * theme_font_pairing (and clears legacy header/footer font pins).
 *
 * @package AJNanda
 * @var array<string,array> $pairings
 * @var string $active_slug
 */
if (!defined('ABSPATH')) {
    exit;
}
foreach (array_keys($pairings) as $pairing_slug) {
    echo '<link rel="stylesheet" href="' . esc_url(ajnanda_get_font_pairing_google_fonts_url($pairing_slug)) . '">' . "\n"; // phpcs:ignore WordPress.WP.EnqueuedResources
}
?>
<div class="wrap ajnanda-admin-wrap">
    <?php if (!empty($_GET['ajnanda_font_applied']) && isset($pairings[sanitize_key(wp_unslash($_GET['ajnanda_font_applied']))])) : ?>
        <div class="notice notice-success is-dismissible"><p><?php echo esc_html(sprintf(__('Applied the %s font pairing. Your site fonts have been updated.', 'ajnanda'), $pairings[sanitize_key(wp_unslash($_GET['ajnanda_font_applied']))]['label'])); ?></p></div>
    <?php elseif (!empty($_GET['ajnanda_font_error'])) : ?>
        <div class="notice notice-error is-dismissible"><p><?php esc_html_e('That font pairing could not be applied.', 'ajnanda'); ?></p></div>
    <?php endif; ?>
    <p><?php esc_html_e('Preview or apply a font pairing here — this is the single place for site fonts. Headings and body switch together, everywhere.', 'ajnanda'); ?></p>
    <div class="ajnanda-admin-grid">
        <?php foreach ($pairings as $slug => $pairing) : ?>
            <div class="ajnanda-admin-card">
                <h2 style="margin:0 0 6px;font-family:<?php echo esc_attr($pairing['heading_stack']); ?>;">
                    <?php echo esc_html($pairing['label']); ?>
                    <?php if ($slug === $active_slug) : ?>
                        <span class="ajnanda-admin-pill is-success"><?php esc_html_e('Active now', 'ajnanda'); ?></span>
                    <?php endif; ?>
                </h2>
                <p style="font-family:<?php echo esc_attr($pairing['body_stack']); ?>;margin:0 0 4px;">
                    <?php echo esc_html($pairing['heading_font'] . ' / ' . $pairing['body_font']); ?> — <?php echo esc_html($pairing['mood']); ?>
                </p>
                <p style="font-family:<?php echo esc_attr($pairing['heading_stack']); ?>;font-size:22px;margin:8px 0;">Aa Bb Cc 123</p>
                <div class="ajnanda-admin-actions">
                    <a class="button button-secondary" href="<?php echo esc_url(ajnanda_get_font_preview_url($slug)); ?>" target="_blank" rel="noopener"><?php esc_html_e('Preview', 'ajnanda'); ?></a>
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline;">
                        <input type="hidden" name="action" value="ajnanda_apply_font_pairing">
                        <input type="hidden" name="pairing" value="<?php echo esc_attr($slug); ?>">
                        <?php wp_nonce_field('ajnanda_apply_font_pairing_' . $slug); ?>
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
