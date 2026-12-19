<?php
/**
 * AJNanda admin: Theme Settings screen.
 *
 * Links out to the existing Customizer (header/footer/hero builder) and
 * the existing Appearance → Update AJNanda screen, which keeps working
 * exactly as it always has, "direct update" sidebar link included. The
 * one setting stored here is the 404 routing page + banner text
 * (theme_mods, saved via AJNanda_Admin::handle_save_404_settings).
 *
 * @package AJNanda
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap ajnanda-admin-wrap">
    <div class="ajnanda-admin-grid">
        <div class="ajnanda-admin-card">
            <h2><?php esc_html_e('Customizer', 'ajnanda'); ?></h2>
            <p><?php esc_html_e('Header and footer layout, hero defaults, and site identity.', 'ajnanda'); ?></p>
            <a class="button button-primary" href="<?php echo esc_url(admin_url('customize.php')); ?>"><?php esc_html_e('Open Customizer', 'ajnanda'); ?></a>
        </div>

        <div class="ajnanda-admin-card">
            <h2><?php esc_html_e('Colors', 'ajnanda'); ?></h2>
            <p><?php esc_html_e('Apply a color scheme site-wide, or browse the 20 presets first.', 'ajnanda'); ?></p>
            <div class="ajnanda-admin-actions">
                <a class="button" href="<?php echo esc_url(admin_url('customize.php?autofocus[section]=colors')); ?>"><?php esc_html_e('Open Colors', 'ajnanda'); ?></a>
                <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=ajnanda-color-schemes')); ?>"><?php esc_html_e('Browse Color Schemes', 'ajnanda'); ?></a>
            </div>
        </div>

        <div class="ajnanda-admin-card">
            <h2><?php esc_html_e('Theme Updates', 'ajnanda'); ?></h2>
            <p><?php esc_html_e('Check for and install AJNanda theme updates.', 'ajnanda'); ?></p>
            <a class="button" href="<?php echo esc_url(admin_url('themes.php?page=ajnanda-theme-updater')); ?>"><?php esc_html_e('Open Update AJNanda', 'ajnanda'); ?></a>
        </div>

        <div class="ajnanda-admin-card">
            <h2><?php esc_html_e('Menus', 'ajnanda'); ?></h2>
            <p><?php esc_html_e('Edit navigation menus created by a starter site import, or build your own.', 'ajnanda'); ?></p>
            <a class="button" href="<?php echo esc_url(admin_url('nav-menus.php')); ?>"><?php esc_html_e('Open Menus', 'ajnanda'); ?></a>
        </div>

        <div class="ajnanda-admin-card">
            <h2><?php esc_html_e('Reading Settings', 'ajnanda'); ?></h2>
            <p><?php esc_html_e('Choose or change the site homepage and posts page.', 'ajnanda'); ?></p>
            <a class="button" href="<?php echo esc_url(admin_url('options-reading.php')); ?>"><?php esc_html_e('Open Reading Settings', 'ajnanda'); ?></a>
        </div>

        <div class="ajnanda-admin-card">
            <h2><?php esc_html_e('Search & AI', 'ajnanda'); ?></h2>
            <p><?php esc_html_e('Search metadata, AI discovery, content access, discovery files, insights, and crawler visibility.', 'ajnanda'); ?></p>
            <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=ajnanda-search-ai')); ?>"><?php esc_html_e('Open Search & AI', 'ajnanda'); ?></a>
        </div>

        <div class="ajnanda-admin-card">
            <?php
            $ajn_404_page_id = (int) get_theme_mod('ajnanda_404_page', 0);
            $ajn_404_banner_text = get_theme_mod('ajnanda_404_banner_text', __('The page you are looking for is no longer on this website. It may have been a typo, or an old saved/bookmarked page. We have moved you to another page below that may help.', 'ajnanda'));
            ?>
            <?php if (isset($_GET['ajnanda_404_saved'])) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- saved-notice flag only. ?>
                <div class="notice notice-success inline"><p><?php esc_html_e('404 settings saved.', 'ajnanda'); ?></p></div>
            <?php endif; ?>
            <h2><?php esc_html_e('404 page', 'ajnanda'); ?></h2>
            <p><?php esc_html_e('Choose a published page to show below the 404 message, preceded by the banner text. The response still returns HTTP 404 (no redirect), so search engines and AI bots get the correct signal. Choose "None" to show only the 404 message.', 'ajnanda'); ?></p>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="ajnanda_save_404_settings">
                <?php wp_nonce_field(AJNanda_Admin::NONCE_ACTION); ?>
                <p>
                    <label for="ajnanda_404_page"><strong><?php esc_html_e('404 routing page', 'ajnanda'); ?></strong></label><br>
                    <select id="ajnanda_404_page" name="ajnanda_404_page">
                        <option value="0" <?php selected($ajn_404_page_id, 0); ?>><?php esc_html_e('— None (404 message only) —', 'ajnanda'); ?></option>
                        <?php foreach (get_pages(array('post_status' => 'publish', 'sort_column' => 'menu_order,post_title')) as $ajn_404_option) : ?>
                            <option value="<?php echo esc_attr($ajn_404_option->ID); ?>" <?php selected($ajn_404_page_id, $ajn_404_option->ID); ?>><?php echo esc_html(get_the_title($ajn_404_option)); ?></option>
                        <?php endforeach; ?>
                    </select>
                </p>
                <p>
                    <label for="ajnanda_404_banner_text"><strong><?php esc_html_e('404 banner text', 'ajnanda'); ?></strong></label><br>
                    <textarea id="ajnanda_404_banner_text" name="ajnanda_404_banner_text" rows="3" class="large-text"><?php echo esc_textarea($ajn_404_banner_text); ?></textarea>
                    <span class="description"><?php esc_html_e('Shown above the routing page content. Leave empty to show no banner.', 'ajnanda'); ?></span>
                </p>
                <?php submit_button(__('Save 404 settings', 'ajnanda')); ?>
            </form>
        </div>

        <div class="ajnanda-admin-card">
            <?php if (isset($_GET['ajnanda_dark_toggle_saved'])) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- saved-notice flag only. ?>
                <div class="notice notice-success inline"><p><?php esc_html_e('Dark theme toggle settings saved.', 'ajnanda'); ?></p></div>
            <?php endif; ?>
            <h2><?php esc_html_e('Dark theme toggle', 'ajnanda'); ?></h2>
            <p><?php esc_html_e('Show an opt-in sun/moon toggle in the header so visitors can switch between light and dark. Off by default; when off, no toggle, script, or dark styles are output. A visitor choice is remembered, and on a first visit the site dark mode or the system preference applies.', 'ajnanda'); ?></p>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="ajnanda_save_dark_toggle_settings">
                <?php wp_nonce_field(AJNanda_Admin::NONCE_ACTION); ?>
                <p>
                    <label for="ajnanda_dark_toggle">
                        <input type="checkbox" id="ajnanda_dark_toggle" name="ajnanda_dark_toggle" value="1" <?php checked(get_theme_mod('ajnanda_dark_toggle', false)); ?>>
                        <strong><?php esc_html_e('Enable visitor dark theme toggle', 'ajnanda'); ?></strong>
                    </label>
                </p>
                <?php submit_button(__('Save dark theme toggle settings', 'ajnanda')); ?>
            </form>
        </div>
    </div>
</div>
