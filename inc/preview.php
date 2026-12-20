<?php
/**
 * AJNanda Preview — non-destructive visual preview for Section Patterns/
 * Page Designs (optionally in any Color Scheme) and, by extension, every
 * page inside a Starter Site (each one is just a page_design slug).
 *
 * Deliberately reuses the existing registries rather than introducing a
 * parallel preview/design system:
 *   - Content comes from ajnanda_get_pattern_content() (inc/page-designs.php),
 *     the exact same function the real importer/insert path uses.
 *   - Color overrides come from ajnanda_get_color_scheme_preset_css()
 *     (inc/color-schemes.php), the exact same 20-preset registry the
 *     Customizer swatches and Page Library picker use.
 *   - Page chrome comes from the theme's own get_header()/page.php/
 *     get_footer() — the same rendering path a real page uses — driven by
 *     an in-memory WP_Post that is never inserted into the database.
 *
 * Nothing here calls wp_insert_post(), update_option(), or set_theme_mod().
 * A preview request cannot change the site.
 *
 * @package AJNanda
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Build a nonce-protected preview URL for a registered pattern (a Section
 * Pattern, a Page Design, or — since Starter Site manifest pages are just
 * page_design references — any Starter Site page).
 *
 * @param string $pattern_slug  A slug registered in WP_Block_Patterns_Registry.
 * @param string $color_scheme  Optional color scheme slug (see ajnanda_get_color_schemes()).
 *                                Omit to preview with the site's real, current colors.
 * @param string $font_pairing    Optional font pairing slug (see ajnanda_get_font_pairings()).
 *                                  Omit to preview with the site's real, current fonts. Combine
 *                                  with $color_scheme to preview a full Site Kit (inc/site-kits.php).
 * @param array|null $starter_context  Optional array{starter:string,page_key:string,mode?:string}.
 *                                       When set, the rendered preview gets a connected
 *                                       click-through nav listing every other page in that Starter
 *                                       Site. `mode` is 'insite' (default — the starter's pages
 *                                       wrapped in this site's real header/menu/logo/footer) or
 *                                       'fresh' (a clean shell: the starter's own menu, no logo —
 *                                       what a brand-new install looks like). See
 *                                       ajnanda_get_starter_preview_url(), the normal way to build
 *                                       this rather than passing it by hand.
 * @return string
 */
function ajnanda_get_preview_url($pattern_slug, $color_scheme = '', $font_pairing = '', $starter_context = null) {
    $args = array(
        'action' => 'ajnanda_preview',
        'slug'   => $pattern_slug,
    );
    if ($color_scheme) {
        $args['scheme'] = $color_scheme;
    }
    if ($font_pairing) {
        $args['font'] = $font_pairing;
    }
    if (is_array($starter_context) && !empty($starter_context['starter']) && !empty($starter_context['page_key'])) {
        $args['starter']  = $starter_context['starter'];
        $args['page_key'] = $starter_context['page_key'];
        if (!empty($starter_context['mode']) && 'fresh' === $starter_context['mode']) {
            $args['preview_mode'] = 'fresh';
        }
    }
    return wp_nonce_url(
        add_query_arg($args, admin_url('admin-post.php')),
        'ajnanda_preview_' . $pattern_slug
    );
}

/**
 * Build the preview URL for one page within a Starter Site, pre-wired
 * into the connected click-through nav (every page in the starter links
 * to every other one while previewing). Omit $page_key to start on the
 * starter's home page.
 *
 * @param string $starter_slug  A slug from AJNanda_Starter_Sites::get_all().
 * @param string $page_key      A page 'key' from that starter's manifest, or '' for its home page.
 * @param string $color_scheme  Optional color scheme slug, carried to every page as you click through.
 *                                 Omit to use the starter's own paired Site Kit (manifest 'site_kit'
 *                                 key), if it has one — otherwise the site's real current colors.
 * @param string $font_pairing  Optional font pairing slug, carried to every page as you click through.
 *                                 Same paired-kit default as $color_scheme.
 * @param string $mode          'insite' (default) — the starter's pages wrapped in this site's real
 *                                 header, menu, logo and footer. 'fresh' — a clean shell with the
 *                                 starter's own menu and no logo, as a brand-new install would look.
 *                                 Carried to every page as you click through.
 * @return string|null Null if the starter slug or page key doesn't exist.
 */
function ajnanda_get_starter_preview_url($starter_slug, $page_key = '', $color_scheme = '', $font_pairing = '', $mode = 'insite') {
    if (!class_exists('AJNanda_Starter_Sites')) {
        return null;
    }
    $mode = 'fresh' === $mode ? 'fresh' : 'insite';

    $manifest = AJNanda_Starter_Sites::get($starter_slug);
    if (!$manifest || empty($manifest['pages'])) {
        return null;
    }

    // Default to the starter's own paired Site Kit, if it has one and the
    // caller didn't explicitly ask for something else — otherwise every
    // starter previews in whatever the site's real saved colors happen to
    // be (usually the default blue, until a kit is actually applied),
    // which defeats the point of a starter that was designed around a
    // specific look (e.g. "Neon Night" for a dark, high-energy DJ site).
    if (!$color_scheme && !$font_pairing && !empty($manifest['site_kit']) && function_exists('ajnanda_get_site_kits')) {
        $kits = ajnanda_get_site_kits();
        if (isset($kits[$manifest['site_kit']])) {
            $color_scheme = $kits[$manifest['site_kit']]['color_scheme'];
            $font_pairing = $kits[$manifest['site_kit']]['font_pairing'];
        }
    }

    if (!$page_key) {
        $page_key = !empty($manifest['home_page_key'])
            ? $manifest['home_page_key']
            : (isset($manifest['pages'][0]['key']) ? $manifest['pages'][0]['key'] : '');
    }

    foreach ($manifest['pages'] as $page) {
        if ($page['key'] === $page_key) {
            return ajnanda_get_preview_url(
                $page['page_design'],
                $color_scheme,
                $font_pairing,
                array('starter' => $starter_slug, 'page_key' => $page_key, 'mode' => $mode)
            );
        }
    }

    return null;
}

/**
 * 'Fresh install' preview shell. Registers read-only filters (never saved)
 * so the previewed page renders as if the site were brand new with this
 * starter active:
 *   - the primary navigation menu becomes the starter's own menu, each item
 *     linking to that page's fresh preview;
 *   - the footer navigation menu is emptied (a fresh install has none);
 *   - the custom logo is dropped, so the header/footer show the site title
 *     text the way a fresh install does.
 *
 * Deliberately does NOT touch the site title, footer widgets/builder, or
 * header widget cells — those still reflect this install. The Starter Sites
 * screen spells that caveat out next to the button.
 *
 * @param array  $manifest    A resolved starter manifest.
 * @param string $scheme_slug Active color scheme slug (carried into menu links).
 * @param string $font_slug   Active font pairing slug (carried into menu links).
 * @param string $active_key  The page key currently being previewed.
 */
function ajnanda_preview_apply_fresh_shell($manifest, $scheme_slug, $font_slug, $active_key) {
    add_filter('theme_mod_custom_logo', '__return_zero');

    $pages_by_key = array();
    foreach ($manifest['pages'] as $page) {
        $pages_by_key[$page['key']] = $page;
    }
    $menu_keys = !empty($manifest['menu']['pages'])
        ? $manifest['menu']['pages']
        : wp_list_pluck($manifest['pages'], 'key');

    add_filter('pre_wp_nav_menu', function ($output, $args) use ($manifest, $pages_by_key, $menu_keys, $scheme_slug, $font_slug, $active_key) {
        $location = isset($args->theme_location) ? $args->theme_location : '';

        // A fresh install has no footer menu assigned.
        if ('footer' === $location) {
            return '';
        }
        if ('primary' !== $location) {
            return $output;
        }

        $items = '';
        foreach ($menu_keys as $key) {
            if (empty($pages_by_key[$key])) {
                continue;
            }
            $page    = $pages_by_key[$key];
            $classes = 'menu-item menu-item-type-post_type menu-item-object-page';
            if ($key === $active_key) {
                $classes .= ' current-menu-item current_page_item';
            }
            $url = ajnanda_get_preview_url(
                $page['page_design'],
                $scheme_slug,
                $font_slug,
                array('starter' => $manifest['slug'], 'page_key' => $key, 'mode' => 'fresh')
            );
            $items .= '<li class="' . esc_attr($classes) . '"><a href="' . esc_url($url) . '">' . esc_html($page['title']) . '</a></li>';
        }
        if ('' === $items) {
            return $output;
        }

        $menu_id    = isset($args->menu_id) && $args->menu_id ? ' id="' . esc_attr($args->menu_id) . '"' : '';
        $menu_class = isset($args->menu_class) && $args->menu_class ? $args->menu_class : 'nav-menu';

        return '<ul' . $menu_id . ' class="' . esc_attr($menu_class) . '">' . $items . '</ul>';
    }, 10, 2);
}

/**
 * Render a preview page. Reached via a "Preview" link/button from the
 * Page Library, Starter Sites, or Color Schemes admin screens — never a
 * form submission, so this only ever reads state, it doesn't write any.
 */
function ajnanda_handle_preview_request() {
    if (!current_user_can('edit_theme_options')) {
        wp_die(esc_html__('You do not have permission to preview AJNanda content.', 'ajnanda'), '', array('response' => 403));
    }

    $slug = isset($_GET['slug']) ? sanitize_text_field(wp_unslash($_GET['slug'])) : '';

    if (!$slug || !isset($_GET['_wpnonce']) || !wp_verify_nonce(wp_unslash($_GET['_wpnonce']), 'ajnanda_preview_' . $slug)) {
        wp_die(esc_html__('This preview link has expired. Go back and open it again.', 'ajnanda'));
    }

    if (!class_exists('WP_Block_Patterns_Registry') || !WP_Block_Patterns_Registry::get_instance()->is_registered($slug)) {
        wp_die(esc_html__('Unknown pattern — it may have been renamed or removed.', 'ajnanda'));
    }

    // The admin toolbar's "Edit Page" node building (wp_admin_bar_edit_menu(),
    // wp-includes/admin-bar.php) does `if ( is_admin() ) { $current_screen =
    // get_current_screen(); ...->base }`. is_admin() is true for any
    // /wp-admin/ request including this one, but admin-post.php never calls
    // set_current_screen() the way a real admin *page* load does, so
    // get_current_screen() returns null there and that code throws a
    // "read property on null" warning once the toolbar renders in
    // wp_footer() later in this request. A lightweight 'front' screen
    // (matching neither the 'post' nor 'edit' branches it checks) is the
    // targeted fix — confirmed against the actual core source, not assumed.
    if (function_exists('set_current_screen')) {
        set_current_screen('front');
    }

    $pattern = WP_Block_Patterns_Registry::get_instance()->get_registered($slug);
    $title   = isset($pattern['title']) ? $pattern['title'] : $slug;
    $content = ajnanda_get_pattern_content($slug);

    $schemes     = function_exists('ajnanda_get_color_schemes') ? ajnanda_get_color_schemes() : array();
    $scheme_slug = isset($_GET['scheme']) ? sanitize_key(wp_unslash($_GET['scheme'])) : '';
    if ($scheme_slug && !isset($schemes[$scheme_slug])) {
        $scheme_slug = '';
    }

    // Font override: unlike color (4 separate settings, so a body-class +
    // CSS-class override), font pairing is a single theme_mod, so
    // filtering it directly is simpler and automatically flows through to
    // every place that reads it (header.php's font <link>, the wp_head
    // CSS var output) — no separate preview-only code path needed there.
    $pairings     = function_exists('ajnanda_get_font_pairings') ? ajnanda_get_font_pairings() : array();
    $pairing_slug = isset($_GET['font']) ? sanitize_key(wp_unslash($_GET['font'])) : '';
    if ($pairing_slug && isset($pairings[$pairing_slug])) {
        add_filter('theme_mod_theme_font_pairing', function () use ($pairing_slug) {
            return $pairing_slug;
        });
    } else {
        $pairing_slug = '';
    }

    // Dark Surface Mode override: no separate ?dark= query param — instead,
    // if the requested scheme+font combination exactly matches a registered
    // Site Kit (inc/site-kits.php) that has 'dark_surface' => true (e.g.
    // "Ubuntu Terminal"), preview it dark too. Same single-theme_mod filter
    // technique as the font pairing above, just conditioned on a kit lookup
    // instead of its own URL param, since dark surface only ever travels
    // bundled inside a kit here (a bare Color Scheme preview has no kit to
    // look up and stays light, matching its non-preview behavior).
    if ($scheme_slug && $pairing_slug && function_exists('ajnanda_get_site_kits')) {
        foreach (ajnanda_get_site_kits() as $kit) {
            if ($kit['color_scheme'] === $scheme_slug && $kit['font_pairing'] === $pairing_slug && !empty($kit['dark_surface'])) {
                add_filter('theme_mod_ajnanda_dark_surface_mode', '__return_true');
                break;
            }
        }
    }

    // Connected click-through nav: if this preview was reached via a
    // Starter Site's page (ajnanda_get_starter_preview_url()), build a
    // link to every other page in that same starter, carrying the same
    // scheme/font overrides forward — lets someone click Home → Music →
    // Shows → About like a real visitor before anything is imported.
    $starter_slug     = isset($_GET['starter']) ? sanitize_key(wp_unslash($_GET['starter'])) : '';
    $starter_page_key = isset($_GET['page_key']) ? sanitize_key(wp_unslash($_GET['page_key'])) : '';
    $starter_manifest = ($starter_slug && class_exists('AJNanda_Starter_Sites')) ? AJNanda_Starter_Sites::get($starter_slug) : null;
    $starter_nav       = array();

    // 'fresh' swaps in a clean shell (the starter's own menu, no logo) — what a
    // brand-new install with this starter looks like. 'insite' (default) keeps
    // this site's real header/menu/logo/footer around the starter's pages.
    $preview_mode = (isset($_GET['preview_mode']) && 'fresh' === sanitize_key(wp_unslash($_GET['preview_mode']))) ? 'fresh' : 'insite';

    if ($starter_manifest) {
        foreach ($starter_manifest['pages'] as $starter_page) {
            $starter_nav[] = array(
                'title'  => $starter_page['title'],
                'active' => $starter_page['key'] === $starter_page_key,
                'url'    => ajnanda_get_preview_url(
                    $starter_page['page_design'],
                    $scheme_slug,
                    $pairing_slug,
                    array('starter' => $starter_slug, 'page_key' => $starter_page['key'], 'mode' => $preview_mode)
                ),
            );
        }

        if ('fresh' === $preview_mode) {
            ajnanda_preview_apply_fresh_shell($starter_manifest, $scheme_slug, $pairing_slug, $starter_page_key);
        }
    }

    if ($scheme_slug) {
        // Reuses the exact same .ajnanda-scheme-{slug} classes style.css
        // already defines for the Page Library's per-page override — a
        // body class is all that's needed, no new CSS is generated here.
        add_filter('body_class', function ($classes) use ($scheme_slug) {
            $classes[] = 'ajnanda-preview';
            $classes = ajnanda_set_scheme_body_class($classes, $scheme_slug);
            return $classes;
        });
    } else {
        add_filter('body_class', function ($classes) {
            $classes[] = 'ajnanda-preview';
            return $classes;
        });
    }

    $fake_post = new WP_Post((object) array(
        'ID'                    => 0,
        'post_author'           => get_current_user_id(),
        'post_date'             => current_time('mysql'),
        'post_date_gmt'         => current_time('mysql', true),
        'post_content'          => $content,
        'post_title'            => $title,
        'post_excerpt'          => '',
        'post_status'           => 'publish',
        'comment_status'        => 'closed',
        'ping_status'           => 'closed',
        'post_password'         => '',
        'post_name'             => 'ajnanda-preview',
        'post_type'             => 'page',
        'post_mime_type'        => '',
        'comment_count'         => 0,
        'filter'                => 'raw',
    ));

    // WP_Query::the_post() (run inside page.php's have_posts()/the_post()
    // loop) reads query_vars['update_post_term_cache'/'update_post_meta_cache']
    // directly — normally defaulted inside WP_Query::get_posts(), which we
    // never call here since the post list is hand-built, not queried.
    // fill_query_vars() doesn't cover these two, so they're set explicitly.
    global $wp_query, $wp_the_query, $post;
    $wp_query = new WP_Query();
    $wp_query->query_vars = $wp_query->fill_query_vars(array('page_id' => 0));
    $wp_query->query_vars['update_post_term_cache'] = true;
    $wp_query->query_vars['update_post_meta_cache'] = true;
    $wp_query->post          = $fake_post;
    $wp_query->posts         = array($fake_post);
    $wp_query->post_count    = 1;
    $wp_query->current_post  = -1;
    $wp_query->found_posts   = 1;
    $wp_query->max_num_pages = 0;
    $wp_query->is_page       = true;
    $wp_query->is_singular   = true;
    $wp_query->queried_object    = $fake_post;
    $wp_query->queried_object_id = 0;
    // admin-post.php requests never run WP::main(), which is what
    // normally points $wp_the_query (the "main query" WordPress core code
    // like the admin bar reads directly) at the same object as $wp_query.
    // Without this, core code reading $wp_the_query sees the untouched,
    // empty default query instead of our populated one.
    $wp_the_query = $wp_query;
    $post = $fake_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride

    // page.php calls get_header()/get_footer() and its own have_posts()
    // loop itself — reuse it wholesale (same builder-canvas detection,
    // same wrappers a real page gets) rather than re-implementing a
    // simplified version of it here. The banner is injected via the
    // wp_body_open hook, header.php's own extension point for exactly
    // this kind of "right after <body>" insertion, instead of calling
    // get_header() a second time.
    add_action('wp_body_open', function () use ($title, $scheme_slug, $schemes, $pairing_slug, $pairings, $starter_manifest, $starter_nav, $preview_mode) {
        $back_url = admin_url($starter_manifest ? 'admin.php?page=ajnanda-starter-sites' : 'admin.php?page=ajnanda');
        ?>
        <div style="position:sticky;top:0;z-index:99999;background:#111827;color:#fff;font:600 13px/1.4 -apple-system,BlinkMacSystemFont,sans-serif;">
            <div style="padding:10px 20px;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
                <span>
                    🔍 <?php esc_html_e('AJNanda Preview', 'ajnanda'); ?> —
                    <?php if ($starter_manifest) : ?>
                        <?php echo esc_html($starter_manifest['label']); ?> — <?php echo esc_html($title); ?>
                    <?php else : ?>
                        <?php echo esc_html($title); ?>
                    <?php endif; ?>
                    <?php if ($scheme_slug) : ?> — <?php echo esc_html($schemes[$scheme_slug]['label']); ?> <?php esc_html_e('colors', 'ajnanda'); ?><?php endif; ?>
                    <?php if ($pairing_slug) : ?> — <?php echo esc_html($pairings[$pairing_slug]['label']); ?> <?php esc_html_e('fonts', 'ajnanda'); ?><?php endif; ?>
                    <?php if ($starter_manifest) : ?>
                        — <?php echo 'fresh' === $preview_mode ? esc_html__('viewing as a brand-new site', 'ajnanda') : esc_html__('viewing inside your current site', 'ajnanda'); ?>
                    <?php endif; ?>
                    — <?php esc_html_e('nothing here is saved', 'ajnanda'); ?>
                </span>
                <a data-ajnanda-preview-exit href="<?php echo esc_url($back_url); ?>" style="color:#fff;">← <?php esc_html_e('Back to AJNanda', 'ajnanda'); ?></a>
            </div>
            <?php if (!empty($starter_nav)) : ?>
                <div style="padding:6px 20px 10px;display:flex;flex-wrap:wrap;gap:8px;border-top:1px solid rgba(255,255,255,0.15);">
                    <?php foreach ($starter_nav as $nav_page) : ?>
                        <a
                            href="<?php echo esc_url($nav_page['url']); ?>"
                            style="text-decoration:none;font-weight:700;padding:4px 12px;border-radius:999px;<?php echo $nav_page['active'] ? 'color:#111827;background:#fbbf24;' : 'color:#fff;background:rgba(255,255,255,0.12);'; ?>"
                        ><?php echo esc_html($nav_page['title']); ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
    });

    include get_theme_file_path('page.php');

    wp_reset_postdata();
    exit;
}
add_action('admin_post_ajnanda_preview', 'ajnanda_handle_preview_request');
add_action('admin_post_nopriv_ajnanda_preview', function () {
    wp_die(esc_html__('You must be logged in to preview AJNanda content.', 'ajnanda'), '', array('response' => 403));
});

/**
 * Color-scheme preview on the real site (home, service, about, contact...).
 *
 * The Color Schemes page links here instead of to a pattern preview: the
 * real homepage opens with the scheme's four brand theme_mods filtered
 * in for this request only, a banner explains nothing is saved, and
 * internal links carry the preview params so navigation stays recolored.
 * This file must therefore load on the frontend too (see site-builder.php).
 */
function ajnanda_get_scheme_preview_url($slug) {
    return add_query_arg(
        array(
            'ajnanda_scheme_preview' => $slug,
            '_wpnonce'               => wp_create_nonce('ajnanda_scheme_preview_' . $slug),
        ),
        home_url('/')
    );
}

function ajnanda_scheme_preview_slug() {
    if (is_admin() || empty($_GET['ajnanda_scheme_preview']) || !function_exists('ajnanda_get_color_schemes') || !current_user_can('edit_theme_options')) {
        return '';
    }
    $slug = sanitize_key(wp_unslash($_GET['ajnanda_scheme_preview']));
    if (empty($_GET['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'ajnanda_scheme_preview_' . $slug)) {
        return '';
    }
    $schemes = ajnanda_get_color_schemes();
    return isset($schemes[$slug]) ? $slug : '';
}

add_action('after_setup_theme', function () {
    $slug = ajnanda_scheme_preview_slug();
    if (!$slug) {
        return;
    }
    $scheme = ajnanda_get_color_schemes()[$slug];
    $mods   = array(
        'theme_primary_color'      => $scheme['primary'],
        'theme_primary_dark_color' => $scheme['primary_dark'],
        'theme_secondary_color'    => $scheme['secondary'],
        'theme_accent_color'       => $scheme['accent'],
    );
    foreach ($mods as $mod => $value) {
        add_filter('theme_mod_' . $mod, function () use ($value) {
            return $value;
        });
    }
    // Resolve the site host and path before registering the link filters
// below. The callback must never call the home URL helper itself:
// doing so from the home_url filter would recurse until memory runs out.
$site_url  = home_url();
$site_host = wp_parse_url($site_url, PHP_URL_HOST);
$site_path = wp_parse_url($site_url, PHP_URL_PATH);
$site_path = $site_path ? '/' . trim($site_path, '/') . '/' : '/';
$site_path = '//' === $site_path ? '/' : $site_path;
$add_preview_params = function ($url) use ($slug, $site_host, $site_path) {
        if (!is_string($url) || '' === $url || false !== strpos($url, 'ajnanda_scheme_preview=')) {
            return $url;
        }
        $host = wp_parse_url($url, PHP_URL_HOST);
        if ($host && $site_host && strtolower($host) !== strtolower($site_host)) {
            return $url;
        }
        $url_scheme = wp_parse_url($url, PHP_URL_SCHEME);
    if (0 === strpos($url, '#') || ($url_scheme && !in_array(strtolower($url_scheme), array('http', 'https'), true))) {
        return $url;
    }
    // Leave _wpnonce/action URLs (logout, handlers, ...) untouched.
    $query_string = wp_parse_url($url, PHP_URL_QUERY);
    if ($query_string) {
        parse_str($query_string, $query_args);
        if (isset($query_args['_wpnonce']) || isset($query_args['action'])) {
            return $url;
        }
    }
    // Exclude admin/login endpoints relative to the site path, so
    // subdirectory installs are handled as well as root installs.
    $path          = wp_parse_url($url, PHP_URL_PATH);
    $path          = $path ? '/' . ltrim($path, '/') : '/';
    $relative_path = $path;
    if ('/' !== $site_path && 0 === strpos($path, $site_path)) {
        $relative_path = '/' . substr($path, strlen($site_path));
    }
    $segments = array_values(array_filter(explode('/', $relative_path), 'strlen'));
    $basename = $segments ? end($segments) : '';
    if ((isset($segments[0]) && 'wp-admin' === $segments[0]) || in_array($basename, array('wp-login.php', 'admin-post.php', 'admin-ajax.php'), true)) {
        return $url;
    }
    return add_query_arg(
        array(
            'ajnanda_scheme_preview' => $slug,
                '_wpnonce'               => wp_create_nonce('ajnanda_scheme_preview_' . $slug),
            ),
            $url
        );
    };
    foreach (array('page_link', 'post_link', 'post_type_link', 'term_link', 'author_link', 'the_permalink') as $link_filter) {
        add_filter($link_filter, $add_preview_params);
    }
    // home_url is deliberately NOT in the list above. Core permalink
    // builders call home_url($path) first and user_trailingslashit()
    // second (see _get_page_link() and get_permalink() in
    // wp-includes/link-template.php), and trailingslashit() blindly
    // appends '/' to the whole string. Adding the preview query inside
    // home_url therefore produced /about?ajnanda_scheme_preview=gold&
    // _wpnonce=XXX/ — the slash corrupts the nonce, verification fails,
    // and the next page renders in the saved scheme. The permalink
    // filters above run after the trailing slash is settled, so they
    // produce /about/?ajnanda_scheme_preview=gold&_wpnonce=XXX.
    // Only the site root is handled here, so logo/home links keep the
    // preview server-side; hardcoded home_url('/path/') anchors are
    // covered by the wp_footer script below.
    add_filter('home_url', function ($url, $path) use ($add_preview_params) {
        if ('' !== $path && '/' !== $path) {
            return $url;
        }
        return $add_preview_params($url);
    }, 10, 2);
    add_filter('wp_nav_menu_objects', function ($items) use ($add_preview_params) {
        foreach ($items as $item) {
            if (!empty($item->url)) {
                $item->url = $add_preview_params($item->url);
            }
        }
        return $items;
    });
    // Client-side counterpart for links the filters above did not touch,
// with the same exclusions, relative to the site path.
add_action('wp_footer', function () use ($slug, $site_host, $site_path) {
$config = wp_json_encode(array(
'slug' => $slug,
'nonce' => wp_create_nonce('ajnanda_scheme_preview_' . $slug),
'host' => $site_host,
'basePath' => $site_path,
));
?>
<script>
(function () {
var config = <?php echo $config; ?>;
if (!config || !config.host) { return; }
document.querySelectorAll('a[href]:not([data-ajnanda-preview-exit])').forEach(function (link) {
var raw = link.getAttribute('href');
if (!raw || raw.charAt(0) === '#') { return; }
var url;
try { url = new URL(link.href, window.location.href); } catch (e) { return; }
if ((url.protocol !== 'http:' && url.protocol !== 'https:') || url.hostname.toLowerCase() !== String(config.host).toLowerCase()) { return; }
if (url.searchParams.has('ajnanda_scheme_preview') || url.searchParams.has('_wpnonce') || url.searchParams.has('action')) { return; }
var basePath = config.basePath || '/';
var relativePath = url.pathname;
if (basePath !== '/' && relativePath.indexOf(basePath) === 0) {
relativePath = '/' + relativePath.slice(basePath.length);
}
var segments = relativePath.split('/').filter(function (segment) { return segment.length > 0; });
var basename = segments.length ? segments[segments.length - 1] : '';
if (segments[0] === 'wp-admin' || basename === 'wp-login.php' || basename === 'admin-post.php' || basename === 'admin-ajax.php') { return; }
url.searchParams.set('ajnanda_scheme_preview', config.slug);
url.searchParams.set('_wpnonce', config.nonce);
link.href = url.toString();
});
})();
</script>
<?php
});
add_action('wp_body_open', function () use ($scheme) {
        $back_url = admin_url('admin.php?page=ajnanda-color-schemes');
        $exit_url = remove_query_arg(array('ajnanda_scheme_preview', '_wpnonce'));
        ?>
        <div style="position:sticky;top:0;z-index:99999;background:#111827;color:#fff;font:600 13px/1.4 -apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;">
            <div style="padding:10px 20px;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
                <span><?php esc_html_e('AJNanda Preview', 'ajnanda'); ?> - <?php echo esc_html($scheme['label']); ?> <?php esc_html_e('color scheme on your real site - nothing here is saved', 'ajnanda'); ?></span>
                <span style="display:flex;gap:16px;">
                    <a data-ajnanda-preview-exit href="<?php echo esc_url($exit_url); ?>" style="color:#fff;"><?php esc_html_e('Exit preview', 'ajnanda'); ?></a>
                    <a data-ajnanda-preview-exit href="<?php echo esc_url($back_url); ?>" style="color:#fff;"><?php esc_html_e('Back to Color Schemes', 'ajnanda'); ?></a>
                </span>
            </div>
        </div>
        <?php
    });
});


/**
 * Font-pairing preview on the real site, mirroring the color-scheme
 * preview above but with the link handling the color preview needed a
 * follow-up fix for: permalink filters only (they run after core's
 * trailing slash is settled, so the nonce is never corrupted by a
 * slash appended after it), home_url handled for the site root only,
 * and the banner exit links marked data-ajnanda-preview-exit so the
 * client-side rewriter skips them.
 */
function ajnanda_get_font_preview_url($slug) {
    return add_query_arg(
        array(
            'ajnanda_font_preview' => $slug,
            '_wpnonce'             => wp_create_nonce('ajnanda_font_preview_' . $slug),
        ),
        home_url('/')
    );
}

function ajnanda_get_site_kit_preview_url($slug) {
    return add_query_arg(
        array(
            'ajnanda_kit_preview' => $slug,
            '_wpnonce'            => wp_create_nonce('ajnanda_kit_preview_' . $slug),
        ),
        home_url('/')
    );
}

function ajnanda_site_kit_preview_slug() {
    if (is_admin() || empty($_GET['ajnanda_kit_preview']) || !function_exists('ajnanda_get_site_kits') || !current_user_can('edit_theme_options')) {
        return '';
    }
    $slug = sanitize_key(wp_unslash($_GET['ajnanda_kit_preview']));
    if (empty($_GET['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'ajnanda_kit_preview_' . $slug)) {
        return '';
    }
    $kits = ajnanda_get_site_kits();
    return isset($kits[$slug]) ? $slug : '';
}

function ajnanda_font_preview_slug() {
    if (is_admin() || empty($_GET['ajnanda_font_preview']) || !function_exists('ajnanda_get_font_pairings') || !current_user_can('edit_theme_options')) {
        return '';
    }
    $slug = sanitize_key(wp_unslash($_GET['ajnanda_font_preview']));
    if (empty($_GET['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'ajnanda_font_preview_' . $slug)) {
        return '';
    }
    $pairings = ajnanda_get_font_pairings();
    return isset($pairings[$slug]) ? $slug : '';
}

add_action('after_setup_theme', function () {
    // One engine, two entries: font pairing alone, or a full Site Kit
    // (color + font + layout + dark surface). Kit wins if both present.
    $kit_slug = ajnanda_site_kit_preview_slug();
    $kit = $kit_slug ? ajnanda_get_site_kits()[$kit_slug] : null;
    $slug = $kit ? $kit['font_pairing'] : ajnanda_font_preview_slug();
    if (!$slug) {
        return;
    }
    $pairing = ajnanda_get_font_pairings()[$slug];
    $param = $kit ? 'ajnanda_kit_preview' : 'ajnanda_font_preview';
    $preview_slug = $kit ? $kit_slug : $slug;
    // Single theme_mod drives header.php's Google Fonts link and the
    // wp_head CSS vars, so filtering it previews fonts everywhere.
    add_filter('theme_mod_theme_font_pairing', function () use ($slug) {
        return $slug;
    });
    if ($kit) {
        $scheme = ajnanda_get_color_schemes()[$kit['color_scheme']];
        foreach (array('theme_primary_color' => 'primary', 'theme_primary_dark_color' => 'primary_dark', 'theme_secondary_color' => 'secondary', 'theme_accent_color' => 'accent') as $mod => $role) {
            $value = $scheme[$role];
            add_filter('theme_mod_' . $mod, function () use ($value) { return $value; });
        }
        $dark = !empty($kit['dark_surface']);
        add_filter('theme_mod_ajnanda_dark_surface_mode', function () use ($dark) { return $dark; });
        $layout_slug = $kit['layout'];
        add_filter('theme_mod_ajnanda_site_kit_layout', function () use ($layout_slug) { return $layout_slug; });
        if (in_array($kit['color_scheme'], array('plain', 'white'), true)) {
            $scheme_slug = $kit['color_scheme'];
            add_filter('body_class', function ($classes) use ($scheme_slug) {
                return ajnanda_set_scheme_body_class($classes, $scheme_slug);
            });
        }
    }

    // Resolve host/path before registering filters; callbacks must
    // never call home_url() themselves (recursion via home_url filter).
    $site_url  = home_url();
    $site_host = wp_parse_url($site_url, PHP_URL_HOST);
    $site_path = wp_parse_url($site_url, PHP_URL_PATH);
    $site_path = $site_path ? '/' . trim($site_path, '/') . '/' : '/';
    $site_path = '//' === $site_path ? '/' : $site_path;

    $add_font_params = function ($url) use ($param, $preview_slug, $site_host, $site_path) {
        if (!is_string($url) || '' === $url || false !== strpos($url, $param . '=')) {
            return $url;
        }
        $host = wp_parse_url($url, PHP_URL_HOST);
        if ($host && $site_host && strtolower($host) !== strtolower($site_host)) {
            return $url;
        }
        $url_scheme = wp_parse_url($url, PHP_URL_SCHEME);
        if (0 === strpos($url, '#') || ($url_scheme && !in_array(strtolower($url_scheme), array('http', 'https'), true))) {
            return $url;
        }
        $query_string = wp_parse_url($url, PHP_URL_QUERY);
        if ($query_string) {
            parse_str($query_string, $query_args);
            if (isset($query_args['_wpnonce']) || isset($query_args['action'])) {
                return $url;
            }
        }
        $path          = wp_parse_url($url, PHP_URL_PATH);
        $path          = $path ? '/' . ltrim($path, '/') : '/';
        $relative_path = $path;
        if ('/' !== $site_path && 0 === strpos($path, $site_path)) {
            $relative_path = '/' . substr($path, strlen($site_path));
        }
        $segments = array_values(array_filter(explode('/', $relative_path), 'strlen'));
        $basename = $segments ? end($segments) : '';
        if ((isset($segments[0]) && 'wp-admin' === $segments[0]) || in_array($basename, array('wp-login.php', 'admin-post.php', 'admin-ajax.php'), true)) {
            return $url;
        }
        return add_query_arg(
            array(
                $param     => $preview_slug,
                '_wpnonce' => wp_create_nonce($param . '_' . $preview_slug),
            ),
            $url
        );
    };

    // Permalink filters run after user_trailingslashit(), unlike
    // home_url which core calls before appending the slash — adding
    // the query there produced /about?...&_wpnonce=XXX/ and broke
    // verification. Root-only home_url keeps logo/home links previewed.
    foreach (array('page_link', 'post_link', 'post_type_link', 'term_link', 'author_link', 'the_permalink') as $link_filter) {
        add_filter($link_filter, $add_font_params);
    }
    add_filter('home_url', function ($url, $path) use ($add_font_params) {
        if ('' !== $path && '/' !== $path) {
            return $url;
        }
        return $add_font_params($url);
    }, 10, 2);
    add_filter('wp_nav_menu_objects', function ($items) use ($add_font_params) {
        foreach ($items as $item) {
            if (!empty($item->url)) {
                $item->url = $add_font_params($item->url);
            }
        }
        return $items;
    });

    add_action('wp_footer', function () use ($param, $preview_slug, $site_host, $site_path) {
        $config = wp_json_encode(array(
            'param'    => $param,
            'slug'     => $preview_slug,
            'nonce'    => wp_create_nonce($param . '_' . $preview_slug),
            'host'     => $site_host,
            'basePath' => $site_path,
        ));
        ?>
<script>
(function () {
var config = <?php echo $config; ?>;
if (!config || !config.host) { return; }
document.querySelectorAll('a[href]:not([data-ajnanda-preview-exit])').forEach(function (link) {
var raw = link.getAttribute('href');
if (!raw || raw.charAt(0) === '#') { return; }
var url;
try { url = new URL(link.href, window.location.href); } catch (e) { return; }
if ((url.protocol !== 'http:' && url.protocol !== 'https:') || url.hostname.toLowerCase() !== String(config.host).toLowerCase()) { return; }
if (url.searchParams.has(config.param) || url.searchParams.has('_wpnonce') || url.searchParams.has('action')) { return; }
var basePath = config.basePath || '/';
var relativePath = url.pathname;
if (basePath !== '/' && relativePath.indexOf(basePath) === 0) {
relativePath = '/' + relativePath.slice(basePath.length);
}
var segments = relativePath.split('/').filter(function (segment) { return segment.length > 0; });
var basename = segments.length ? segments[segments.length - 1] : '';
if (segments[0] === 'wp-admin' || basename === 'wp-login.php' || basename === 'admin-post.php' || basename === 'admin-ajax.php') { return; }
url.searchParams.set(config.param, config.slug);
url.searchParams.set('_wpnonce', config.nonce);
link.href = url.toString();
});
})();
</script>
        <?php
    });

    add_action('wp_body_open', function () use ($pairing, $kit, $param) {
        $back_url = admin_url('admin.php?page=' . ($kit ? 'ajnanda-site-kits' : 'ajnanda-font-pairings'));
        $exit_url = remove_query_arg(array($param, '_wpnonce'));
        ?>
        <div style="position:sticky;top:0;z-index:99999;background:#111827;color:#fff;font:600 13px/1.4 -apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;">
            <div style="padding:10px 20px;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;">
                <span><?php esc_html_e('AJNanda Preview', 'ajnanda'); ?> - <?php echo esc_html($kit ? $kit['label'] . ' ' . __('site kit', 'ajnanda') : $pairing['label'] . ' ' . __('fonts', 'ajnanda')); ?> <?php esc_html_e('on your real site - nothing here is saved', 'ajnanda'); ?></span>
                <span style="display:flex;gap:16px;">
                    <a data-ajnanda-preview-exit href="<?php echo esc_url($exit_url); ?>" style="color:#fff;"><?php esc_html_e('Exit preview', 'ajnanda'); ?></a>
                    <a data-ajnanda-preview-exit href="<?php echo esc_url($back_url); ?>" style="color:#fff;"><?php echo $kit ? esc_html__('Back to Site Kits', 'ajnanda') : esc_html__('Back to Font Pairings', 'ajnanda'); ?></a>
                </span>
            </div>
        </div>
        <?php
    });
});
