<?php
/**
 * 404 Error Page Template
 *
 * @package NCLLC_Pro
 */

get_header(); ?>

<main id="main-content" class="site-main">
    <?php
    $ajn_404_slot = ajnanda_render_slot('404');
    if ('' !== $ajn_404_slot) :
        ?>
        <div class="entry-content ajn-slot-404 builder-canvas-content"><?php echo $ajn_404_slot; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
    <?php else : ?>
    <?php
    // When a routing page is chosen (Theme Settings → 404 page), compact the header
    // (error-404--compact) so the banner inside it and the routing content below are
    // not pushed below the fold by the full-height hero. This is not a redirect:
    // WordPress still sends a real HTTP 404 status for this template.
    $ajn_404_page_id = (int) get_theme_mod('ajnanda_404_page', 0);
    $ajn_404_page    = $ajn_404_page_id ? get_post($ajn_404_page_id) : null;
    $ajn_404_routing = $ajn_404_page && 'page' === $ajn_404_page->post_type && 'publish' === $ajn_404_page->post_status;
    $ajn_404_banner  = $ajn_404_routing ? trim((string) get_theme_mod(
        'ajnanda_404_banner_text',
        __('The page you are looking for is no longer on this website. It may have been a typo, or an old saved/bookmarked page. We have moved you to another page below that may help.', 'ajnanda')
    )) : '';
    ?>
<section class="error-404 not-found<?php echo $ajn_404_routing ? ' error-404--compact' : ''; ?>">
    <div class="container">
        <div class="error-404-inner">
            <h1 class="error-404-code">404</h1>
            <h2 class="error-404-title"><?php esc_html_e('Oops! Page Not Found', 'ajnanda'); ?></h2>
            <p class="error-404-message"><?php esc_html_e("The page you're looking for doesn't exist or has been moved. Let's get you back on track!", 'ajnanda'); ?></p>
            <?php if ('' !== $ajn_404_banner) : ?>
            <div class="error-404-banner"><p><?php echo esc_html($ajn_404_banner); ?></p></div>
            <?php endif; ?>
            <div class="error-404-actions">
                <a href="<?php echo esc_url(home_url('/')); ?>" class="btn btn-primary"><?php esc_html_e('Go Home', 'ajnanda'); ?></a>
                <button type="button" class="btn btn-outline" onclick="history.back()"><?php esc_html_e('Go Back', 'ajnanda'); ?></button>
            </div>
            <?php if (! $ajn_404_routing) : ?>
            <div class="error-404-search">
                <h3 class="error-404-search-label"><?php esc_html_e('Try searching:', 'ajnanda'); ?></h3>
                <?php get_search_form(); ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>
    <?php if ($ajn_404_routing) : ?>
        <?php setup_postdata($ajn_404_page); ?>
        <div class="entry-content error-404-routing-page"><?php echo apply_filters('the_content', $ajn_404_page->post_content); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the_content output, as in page.php. ?></div>
        <?php wp_reset_postdata(); ?>
    <?php endif; ?>
    <?php endif; ?>
</main>

<?php get_footer(); ?>
