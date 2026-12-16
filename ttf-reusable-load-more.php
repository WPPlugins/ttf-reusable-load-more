<?php
/**
 * Plugin Name:       TTF Reusable Load More
 * Plugin URI:        https://thetechforever.com/plugins/reusable-load-more/
 * Description:       A reusable, multi-instance "Load More" button, accessible image lightbox, and basic WordPress post grid. Insert via shortcode, Gutenberg block, or PHP helper.
 * Version:           4.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            TheTechForever
 * Author URI:        https://thetechforever.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ttf-reusable-load-more
 */

if (!defined('ABSPATH')) {
    exit;
}

define('TTFRLM_VERSION', '4.0.0');
define('TTFRLM_OPTION', 'ttfrlm_settings');
define('TTFRLM_FILE', __FILE__);

/* =========================================================================
   DATA MODEL
========================================================================= */
function ttfrlm_default_instance()
{
    $defaults = [
        'id'              => '',
        'label'           => '',
        'target'          => '',
        'scope'           => '',
        'enable_loadmore' => 1,
        'visible'         => 6,
        'step'            => 6,
        'button_label'    => 'Load More',
        'enable_popup'    => 0,
        'popup_delegate'  => 'a',
        'animation'       => 'fade',   // fade | none (Pro adds slide)
        'align'           => 'center', // left | center | right
        'button_class'    => 'black-border-btn font-w600',
        'enabled'         => 1,
        // --- Basic Posts source ---
        'source'          => 'selector', // selector | posts
        'post_type'       => 'post',
        'posts_per_page'  => -1,
        'category'        => '',
        'tag'             => '',
        'no_results_text' => 'No posts found.',
        'order'           => 'DESC',
        'col_min'         => '280px',
        'col_gap'         => '',
    ];

    /**
     * Filter default section settings (used by Pro add-on to register extra fields).
     *
     * @since 4.0.0
     * @param array $defaults Default section array.
     */
    return apply_filters('ttfrlm_default_instance', $defaults);
}

function ttfrlm_default_settings()
{
    return [
        'instances' => [
            array_merge(ttfrlm_default_instance(), [
                'id'        => 'services',
                'label'     => 'Our Services',
                'target'    => '.services-grid-item',
                'scope'     => '.services-grid-wrap',
                'visible'   => 3,
                'step'      => 3,
                'animation' => 'fade',
            ]),
        ],
    ];
}

function ttfrlm_get_settings()
{
    $saved = get_option(TTFRLM_OPTION, []);
    if (!is_array($saved)) {
        $saved = [];
    }
    $s = wp_parse_args($saved, ttfrlm_default_settings());
    if (empty($s['instances']) || !is_array($s['instances'])) {
        $s['instances'] = [];
    }
    return $s;
}

function ttfrlm_get_instance($id)
{
    foreach (ttfrlm_get_settings()['instances'] as $inst) {
        if (isset($inst['id']) && $inst['id'] === $id) {
            return wp_parse_args($inst, ttfrlm_default_instance());
        }
    }
    return null;
}

register_activation_hook(__FILE__, function () {
    if (get_option(TTFRLM_OPTION) === false) {
        add_option(TTFRLM_OPTION, ttfrlm_default_settings());
    }
});

/* =========================================================================
   ADMIN CHOICE HELPERS
========================================================================= */
function ttfrlm_get_category_choices()
{
    $out = [];
    if (!function_exists('get_categories')) {
        return $out;
    }
    $terms = get_categories(['hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC']);
    if (empty($terms) || is_wp_error($terms)) {
        return $out;
    }
    foreach ($terms as $t) {
        $out[$t->slug] = $t->name . ' (' . (int) $t->count . ')';
    }
    return $out;
}

function ttfrlm_get_tag_choices()
{
    $out = [];
    if (!function_exists('get_tags')) {
        return $out;
    }
    $terms = get_tags(['hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC']);
    if (empty($terms) || is_wp_error($terms)) {
        return $out;
    }
    foreach ($terms as $t) {
        $out[$t->slug] = $t->name . ' (' . (int) $t->count . ')';
    }
    return $out;
}

/* =========================================================================
   FRONT-END ASSETS
========================================================================= */
function ttfrlm_enqueue_assets()
{
    $base = plugin_dir_url(__FILE__);
    $path = plugin_dir_path(__FILE__);
    $s    = ttfrlm_get_settings();

    wp_enqueue_style('ttfrlm-load-more', $base . 'assets/load-more.css', [], filemtime($path . 'assets/load-more.css'));
    wp_enqueue_script('ttfrlm-load-more', $base . 'assets/load-more.js', [], filemtime($path . 'assets/load-more.js'), true);

    /**
     * Fires after core front-end assets are enqueued (allows Pro add-on to enqueue extensions).
     *
     * @since 4.0.0
     * @param array $s Plugin settings.
     */
    do_action('ttfrlm_enqueue_front_assets', $s);
}
add_action('wp_enqueue_scripts', 'ttfrlm_enqueue_assets', 30);

/* =========================================================================
   RENDER — by instance id, with optional inline overrides
========================================================================= */
function ttfrlm_load_more($id, $overrides = [])
{
    $inst = ttfrlm_get_instance($id);
    if (!$inst) {
        if (current_user_can('manage_options')) {
            echo '<!-- Load More: no instance "' . esc_html($id) . '" -->';
        }
        return;
    }
    if (empty($inst['enabled'])) {
        return;
    }
    $a = wp_parse_args($overrides, $inst);

    // --- POSTS SOURCE ---
    if (($a['source'] ?? 'selector') === 'posts') {
        /**
         * Allow Pro add-on to validate/short-circuit posts section rendering (e.g. missing inline/template card).
         *
         * @since 4.0.0
         * @param bool   $handled Whether rendering was already handled.
         * @param array  $a       Resolved section config.
         * @param string $id      Section ID.
         */
        if (apply_filters('ttfrlm_pre_render_posts_section', false, $a, $id)) {
            return;
        }
        ttfrlm_render_posts_section($a, $id);
        return;
    }

    // --- SELECTOR SOURCE (reveal items already on the page) ---
    if (empty($a['target'])) {
        return;
    }

    $do_more  = !empty($a['enable_loadmore']);
    $do_popup = !empty($a['enable_popup']);

    if (!$do_more && !$do_popup) {
        return;
    }

    if (!$do_more && $do_popup) {
        ?>
        <span class="js-rlm-popup" style="display:none;"
            data-lm-target="<?php echo esc_attr($a['target']); ?>"
            <?php if (!empty($a['scope'])) : ?>data-lm-scope="<?php echo esc_attr($a['scope']); ?>"<?php endif; ?>
            data-lm-popup-delegate="<?php echo esc_attr($a['popup_delegate'] ?: 'a'); ?>"></span>
        <?php
        return;
    }

    ttfrlm_render_button($a, $a['target'], $a['scope'], $do_popup);
}

/* Renders the Load More button. $extra_attrs (optional) supplied by Pro (e.g. AJAX paging). */
function ttfrlm_render_button($a, $target, $scope, $do_popup, $ajax = null)
{
    $align_class = 'lm-align-' . sanitize_html_class($a['align'] ?? 'center');
    $is_ajax     = is_array($ajax);
    $hide_now    = $is_ajax && empty($ajax['has_more']);

    $data_attrs = [
        'data-lm-target'         => $target,
        'data-lm-visible'        => (string) max(1, (int) ($a['visible'] ?? 6)),
        'data-lm-step'           => (string) max(1, (int) ($a['step'] ?? 6)),
        'data-lm-animation'      => $a['animation'] ?? 'fade',
        'data-lm-duration'       => '350',
        'data-lm-popup'          => $do_popup ? '1' : '0',
        'data-lm-popup-delegate' => !empty($a['popup_delegate']) ? $a['popup_delegate'] : 'a',
        'data-lm-label'          => $a['button_label'] ?? 'Load More',
    ];
    if (!empty($scope)) {
        $data_attrs['data-lm-scope'] = $scope;
    }
    if ($is_ajax) {
        $data_attrs['data-lm-ajax']     = '1';
        $data_attrs['data-lm-token']    = $ajax['token'];
        $data_attrs['data-lm-nonce']    = $ajax['nonce'];
        $data_attrs['data-lm-append']   = $ajax['append'];
        $data_attrs['data-lm-page']     = '1';
        $data_attrs['data-lm-has-more'] = !empty($ajax['has_more']) ? '1' : '0';
    }

    /**
     * Filter button HTML data-* attributes (used by Pro for autoload, duration, etc.).
     *
     * @since 4.0.0
     */
    $data_attrs = apply_filters('ttfrlm_button_data_attrs', $data_attrs, $a, $do_popup);

    $icon_html = apply_filters('ttfrlm_button_icon_html', '', $a);
    $icon_pos  = (isset($a['icon_pos']) && $a['icon_pos'] === 'after') ? 'after' : 'before';
    ?>
    <div class="load-more-wrap <?php echo esc_attr($align_class); ?>">
        <a class="js-load-more <?php echo esc_attr($a['button_class']); ?><?php echo $hide_now ? ' lm-btn-hidden' : ''; ?>"
            href="javascript:void(0);"
            role="button"
            <?php foreach ($data_attrs as $attr_k => $attr_v) : ?>
                <?php echo esc_attr($attr_k); ?>="<?php echo esc_attr($attr_v); ?>"
            <?php endforeach; ?>
            aria-live="polite">
            <?php if ($icon_html && $icon_pos === 'before') : ?>
                <?php echo wp_kses_post($icon_html); ?>
            <?php endif; ?>
            <span class="lm-btn-text"><?php echo esc_html($a['button_label']); ?></span>
            <?php if ($icon_html && $icon_pos === 'after') : ?>
                <?php echo wp_kses_post($icon_html); ?>
            <?php endif; ?>
        </a>
    </div>
    <?php
}

/* Compute grid/item classes + inline styles for a Posts-mode section. */
function ttfrlm_build_posts_layout($a)
{
    $min = !empty($a['col_min']) ? $a['col_min'] : '280px';
    $gap = !empty($a['col_gap']) ? $a['col_gap'] : '24px';

    $grid_style = 'display:grid;grid-template-columns:repeat(auto-fill,minmax(min(' . $min . ',100%),1fr));gap:' . $gap . ';';

    $layout = [
        'grid_class' => 'rlm-posts-wrap',
        'grid_style' => $grid_style,
        'item_class' => 'rlm-post-item',
        'item_style' => '',
        'card_source' => 'wp_default',
    ];

    /**
     * Filter computed Posts layout (allows Pro to apply Bootstrap classes, % width, padding/margin, or custom card source).
     *
     * @since 4.0.0
     * @param array $layout Layout array.
     * @param array $a      Section settings.
     */
    return apply_filters('ttfrlm_posts_layout', $layout, $a);
}

/* Render the inner card for the current post, per the layout config. */
function ttfrlm_render_card_inner($layout)
{
    /**
     * Allow Pro add-on to render custom inline or theme-template-part cards.
     *
     * @since 4.0.0
     * @param bool  $rendered Whether Pro already echoed the card.
     * @param array $layout   Layout configuration.
     */
    if (apply_filters('ttfrlm_render_card_inner', false, $layout)) {
        return;
    }
    ttfrlm_render_default_layout();
}

/* Echo the item wrappers + card content for every post in $q. */
function ttfrlm_render_post_items($q, $layout)
{
    while ($q->have_posts()) {
        $q->the_post();
        echo '<div class="' . esc_attr($layout['item_class']) . '"'
            . (!empty($layout['item_style']) ? ' style="' . esc_attr($layout['item_style']) . '"' : '')
            . '>';
        ttfrlm_render_card_inner($layout);
        echo '</div>';
    }
}

/* Return the relative path of the theme's standard content part, or '' if none. */
function ttfrlm_locate_default_content_part()
{
    $format     = function_exists('get_post_format') ? get_post_format() : false;
    $candidates = [];
    if ($format) {
        $candidates[] = 'template-parts/content-' . $format . '.php';
    }
    $candidates[] = 'template-parts/content.php';
    if ($format) {
        $candidates[] = 'content-' . $format . '.php';
    }
    $candidates[] = 'content.php';

    foreach ($candidates as $rel) {
        if (locate_template($rel, false)) {
            return $rel;
        }
    }
    return '';
}

/* Built-in, theme-independent post card used when the theme has no content part. */
function ttfrlm_render_default_card()
{
    ?>
    <article <?php post_class('rlm-default-card'); ?>>
        <?php if (has_post_thumbnail()) : ?>
            <a class="rlm-default-thumb" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
                <?php the_post_thumbnail('large'); ?>
            </a>
        <?php endif; ?>
        <div class="rlm-default-body">
            <h2 class="rlm-default-title">
                <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
            </h2>
            <div class="rlm-default-meta">
                <?php echo esc_html(get_the_date()); ?>
                <?php $ttfrlm_author = get_the_author(); if ($ttfrlm_author) : ?>
                    <span class="rlm-default-sep">&middot;</span> <?php echo esc_html($ttfrlm_author); ?>
                <?php endif; ?>
            </div>
            <div class="rlm-default-excerpt">
                <?php echo esc_html(wp_trim_words(get_the_excerpt(), 25)); ?>
            </div>
            <a class="rlm-default-more" href="<?php the_permalink(); ?>">
                <?php echo esc_html__('Read More', 'ttf-reusable-load-more'); ?> &raquo;
            </a>
        </div>
    </article>
    <?php
}

/* Render one post using the theme's default layout (part) or the built-in card. */
function ttfrlm_render_default_layout()
{
    $rel = ttfrlm_locate_default_content_part();
    if ($rel !== '') {
        $slug = preg_replace('/\.php$/', '', $rel);
        get_template_part($slug);
        return;
    }
    ttfrlm_render_default_card();
}

/* Renders a posts grid (queried) + the Load More button. */
function ttfrlm_render_posts_section($a, $id)
{
    // Basic free version queries standard WordPress posts; Pro add-on can extend post_type.
    $post_type = apply_filters('ttfrlm_resolved_post_type', 'post', $a);

    if (!post_type_exists($post_type)) {
        if (current_user_can('manage_options')) {
            echo '<div class="rlm-admin-warning" style="border:1px solid #dba617;background:#fcf9e8;padding:12px 16px;border-radius:8px;margin:10px 0;font-size:13px;line-height:1.6;">'
                . '<strong>Load More (visible to administrators only):</strong> section <code>' . esc_html($id) . '</code> is set to post type <code>' . esc_html($post_type) . '</code>, which is not registered on this site.'
                . '</div>';
        } elseif (!empty($a['no_results_text'])) {
            echo '<p class="rlm-no-results text-center">' . esc_html($a['no_results_text']) . '</p>';
        }
        return;
    }

    $args = [
        'post_type'           => $post_type,
        'posts_per_page'      => (int) ($a['posts_per_page'] ?? -1),
        'orderby'             => 'date',
        'order'               => ($a['order'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC',
        'ignore_sticky_posts' => true,
    ];

    if (!empty($a['category'])) {
        if (is_numeric($a['category'])) {
            $args['cat'] = (int) $a['category'];
        } else {
            $args['category_name'] = sanitize_title($a['category']);
        }
    }

    if (!empty($a['tag'])) {
        if (is_numeric($a['tag'])) {
            $args['tag_id'] = (int) $a['tag'];
        } else {
            $args['tag'] = sanitize_title($a['tag']);
        }
    }

    /**
     * Filter WP_Query arguments for Posts mode (allows Pro to apply Auto archive context, Author filter, Exclude current, etc.).
     *
     * @since 4.0.0
     * @param array  $args Query args.
     * @param array  $a    Section settings.
     * @param string $id   Section ID.
     */
    $args = apply_filters('ttfrlm_posts_query_args', $args, $a, $id);

    $resolved_args = $args;

    $do_more = !empty($a['enable_loadmore']);

    /**
     * Allow Pro add-on to cap initial query for server-side AJAX paging.
     *
     * @since 4.0.0
     */
    $args = apply_filters('ttfrlm_pre_query_args', $args, $a, $do_more);

    $q = new WP_Query($args);
    if (!$q->have_posts()) {
        wp_reset_postdata();
        if (!empty($a['no_results_text'])) {
            echo '<p class="rlm-no-results text-center">' . esc_html($a['no_results_text']) . '</p>';
        }
        return;
    }

    $wrap_id = 'rlm-posts-' . sanitize_html_class($id);
    $layout  = ttfrlm_build_posts_layout($a);

    /**
     * Allow Pro add-on to return AJAX metadata when Load via AJAX is active.
     *
     * @since 4.0.0
     */
    $ajax_data = apply_filters('ttfrlm_ajax_section_data', null, $a, $q, $resolved_args, $wrap_id, $do_more);
    ?>
    <div id="<?php echo esc_attr($wrap_id); ?>" class="<?php echo esc_attr($layout['grid_class']); ?>"<?php echo !empty($layout['grid_style']) ? ' style="' . esc_attr($layout['grid_style']) . '"' : ''; ?>>
        <?php ttfrlm_render_post_items($q, $layout); ?>
    </div>
    <?php
    wp_reset_postdata();

    if ($do_more) {
        ttfrlm_render_button($a, '.rlm-post-item', '#' . $wrap_id, !empty($a['enable_popup']), $ajax_data);
    }
}

/* Shortcode: [ttfrlm_load_more id="services"] (+ basic override attributes) */
function ttfrlm_shortcode($atts)
{
    $atts = is_array($atts) ? $atts : [];
    $atts = array_change_key_case($atts, CASE_LOWER);

    $id = isset($atts['id']) ? sanitize_key($atts['id']) : '';
    unset($atts['id']);

    $known     = ttfrlm_default_instance();
    $overrides = [];
    foreach ($atts as $k => $v) {
        if (is_string($k) && array_key_exists($k, $known) && $v !== '' && $v !== null) {
            $overrides[$k] = sanitize_text_field($v);
        }
    }

    ob_start();
    if ($id) {
        ttfrlm_load_more($id, $overrides);
    } elseif (current_user_can('manage_options')) {
        echo '<!-- Load More: shortcode has no id, e.g. [ttfrlm_load_more id="my-section"] -->';
    }
    return ob_get_clean();
}
add_shortcode('ttfrlm_load_more', 'ttfrlm_shortcode');

/* =========================================================================
   BLOCK EDITOR (Gutenberg) — dynamic block
========================================================================= */
add_action('init', 'ttfrlm_register_block');
function ttfrlm_register_block()
{
    if (!function_exists('register_block_type')) {
        return;
    }
    register_block_type('ttfrlm/load-more', [
        'api_version'     => 2,
        'attributes'      => ['sectionId' => ['type' => 'string', 'default' => '']],
        'render_callback' => 'ttfrlm_block_render',
    ]);
}

function ttfrlm_block_render($attrs)
{
    $id = isset($attrs['sectionId']) ? sanitize_key($attrs['sectionId']) : '';
    if ($id === '') {
        return current_user_can('edit_posts') ? '<!-- Load More block: no section selected -->' : '';
    }
    return do_shortcode('[ttfrlm_load_more id="' . $id . '"]');
}

add_action('enqueue_block_editor_assets', 'ttfrlm_block_editor_assets');
function ttfrlm_block_editor_assets()
{
    $base = plugin_dir_url(__FILE__);
    $path = plugin_dir_path(__FILE__);
    wp_enqueue_script(
        'ttfrlm-block',
        $base . 'assets/block.js',
        ['wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n'],
        filemtime($path . 'assets/block.js'),
        true
    );
    wp_localize_script('ttfrlm-block', 'TTFRLM_BLOCK', [
        'sections' => ttfrlm_get_block_section_list(),
        'label'    => 'Load More',
    ]);
}

function ttfrlm_get_block_section_list()
{
    $out = [];
    foreach (ttfrlm_get_settings()['instances'] as $s) {
        if (empty($s['id'])) {
            continue;
        }
        $out[] = ['id' => $s['id'], 'label' => ($s['label'] !== '' ? $s['label'] : $s['id'])];
    }
    return $out;
}

/* =========================================================================
   CLASSIC EDITOR — Insert Load More control
========================================================================= */
add_action('media_buttons', 'ttfrlm_classic_insert_button');
function ttfrlm_classic_insert_button($editor_id)
{
    $sections = ttfrlm_get_block_section_list();
    if (empty($sections)) {
        return;
    }
    wp_enqueue_script(
        'ttfrlm-classic-editor',
        plugin_dir_url(__FILE__) . 'assets/classic-editor.js',
        [],
        TTFRLM_VERSION,
        true
    );
    ?>
    <span class="rlm-classic-insert" style="display:inline-block;margin:0 0 0 6px;vertical-align:middle;">
        <select class="rlm-classic-select" style="max-width:220px;vertical-align:middle;">
            <option value="">— Load More section —</option>
            <?php foreach ($sections as $s) : ?>
                <option value="<?php echo esc_attr($s['id']); ?>"><?php echo esc_html($s['label'] . ' (' . $s['id'] . ')'); ?></option>
            <?php endforeach; ?>
        </select>
        <button type="button" class="button rlm-classic-insert-btn">Insert Load More</button>
    </span>
    <?php
}

/* =========================================================================
   ADMIN
========================================================================= */
function ttfrlm_admin_menu()
{
    add_menu_page('Load More', 'Load More', 'manage_options', 'ttfrlm-dashboard', 'ttfrlm_render_admin', 'dashicons-update', 81);
    add_submenu_page('ttfrlm-dashboard', 'Load More', 'Dashboard & Settings', 'manage_options', 'ttfrlm-dashboard', 'ttfrlm_render_admin');
}
add_action('admin_menu', 'ttfrlm_admin_menu');

add_filter('plugin_action_links_' . plugin_basename(__FILE__), function ($links) {
    array_unshift($links, '<a href="' . esc_url(admin_url('admin.php?page=ttfrlm-dashboard')) . '">Settings</a>');
    return $links;
});

function ttfrlm_admin_assets($hook)
{
    if ($hook !== 'toplevel_page_ttfrlm-dashboard') {
        return;
    }
    $base = plugin_dir_url(__FILE__);
    $path = plugin_dir_path(__FILE__);
    wp_enqueue_style('ttfrlm-admin', $base . 'assets/admin.css', [], filemtime($path . 'assets/admin.css'));
    wp_enqueue_script('ttfrlm-admin', $base . 'assets/admin.js', [], filemtime($path . 'assets/admin.js'), true);

    $admin_data = apply_filters('ttfrlm_admin_localize_data', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('ttfrlm_ajax_save'),
    ]);
    wp_localize_script('ttfrlm-admin', 'TTFRLM_ADMIN', $admin_data);

    /**
     * Fires on plugin admin screen after core admin assets are enqueued.
     *
     * @since 4.0.0
     * @param string $hook Admin page hook suffix.
     */
    do_action('ttfrlm_admin_enqueue_assets', $hook);
}
add_action('admin_enqueue_scripts', 'ttfrlm_admin_assets');

/* AJAX: save a single section */
add_action('wp_ajax_ttfrlm_save_section', 'ttfrlm_ajax_save_section');
function ttfrlm_ajax_save_section()
{
    if (!current_user_can('manage_options') || !check_ajax_referer('ttfrlm_ajax_save', 'nonce', false)) {
        wp_send_json_error(['message' => 'Permission denied.'], 403);
    }

    $section = isset($_POST['section']) && is_array($_POST['section']) ? map_deep(wp_unslash($_POST['section']), 'wp_kses_post') : [];
    $inst    = ttfrlm_sanitize_instance($section);
    if ($inst['id'] === '') {
        wp_send_json_error(['message' => 'Add a Label first — the ID / Slug is generated from it.']);
    }

    $original_id = isset($_POST['original_id']) ? sanitize_key(wp_unslash($_POST['original_id'])) : '';
    $mode        = isset($_POST['mode']) ? sanitize_key(wp_unslash($_POST['mode'])) : '';

    $settings = ttfrlm_get_settings();

    $idx_new = null;
    $idx_old = null;
    foreach ($settings['instances'] as $i => $existing) {
        if ($existing['id'] === $inst['id'] && $idx_new === null) {
            $idx_new = $i;
        }
        if ($original_id !== '' && $existing['id'] === $original_id && $idx_old === null) {
            $idx_old = $i;
        }
    }

    $is_rename = ($original_id !== '' && $original_id !== $inst['id'] && $idx_old !== null);

    if ($is_rename) {
        if ($idx_new !== null && $idx_new !== $idx_old) {
            wp_send_json_error(['message' => 'Another section already uses the ID “' . $inst['id'] . '”. Choose a different one.']);
        }

        if ($mode === 'duplicate') {
            $settings['instances'][] = $inst;
            update_option(TTFRLM_OPTION, $settings);
            wp_send_json_success([
                'message' => 'New section created.',
                'id'      => $inst['id'],
                'created' => true,
                'reload'  => true,
            ]);
        }

        $settings['instances'][$idx_old] = $inst;
        update_option(TTFRLM_OPTION, $settings);
        wp_send_json_success([
            'message' => 'Section renamed to “' . $inst['id'] . '”.',
            'id'      => $inst['id'],
            'renamed' => true,
        ]);
    }

    if ($idx_new !== null) {
        $settings['instances'][$idx_new] = $inst;
    } else {
        $settings['instances'][] = $inst;
    }

    update_option(TTFRLM_OPTION, $settings);
    wp_send_json_success(['message' => 'Section saved.', 'id' => $inst['id']]);
}

/* AJAX: delete a single section */
add_action('wp_ajax_ttfrlm_delete_section', 'ttfrlm_ajax_delete_section');
function ttfrlm_ajax_delete_section()
{
    if (!current_user_can('manage_options') || !check_ajax_referer('ttfrlm_ajax_save', 'nonce', false)) {
        wp_send_json_error(['message' => 'Permission denied.'], 403);
    }

    $id = isset($_POST['id']) ? sanitize_key(wp_unslash($_POST['id'])) : '';
    if ($id === '') {
        wp_send_json_error(['message' => 'No section ID supplied.']);
    }

    $settings = ttfrlm_get_settings();
    $before   = count($settings['instances']);

    $settings['instances'] = array_values(array_filter(
        $settings['instances'],
        function ($existing) use ($id) {
            return $existing['id'] !== $id;
        }
    ));

    if (count($settings['instances']) === $before) {
        wp_send_json_success(['message' => 'Section was not saved yet.', 'id' => $id]);
    }

    update_option(TTFRLM_OPTION, $settings);
    wp_send_json_success(['message' => 'Section deleted.', 'id' => $id]);
}

/* Save handler */
function ttfrlm_maybe_save()
{
    if (!isset($_POST['ttfrlm_nonce']) || !current_user_can('manage_options')) {
        return;
    }
    if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['ttfrlm_nonce'])), 'ttfrlm_save')) {
        return;
    }

    /**
     * Allow Pro add-on to intercept form submission (e.g. JSON Import).
     *
     * @since 4.0.0
     * @param bool $handled Return true if save already handled.
     */
    if (apply_filters('ttfrlm_maybe_save_intercept', false)) {
        return;
    }

    $out = ['instances' => []];

    if (!empty($_POST['ttfrlm_instances']) && is_array($_POST['ttfrlm_instances'])) {
        $seen = [];
        foreach (map_deep(wp_unslash($_POST['ttfrlm_instances']), 'wp_kses_post') as $row) {
            $inst = ttfrlm_sanitize_instance($row);
            if ($inst['id'] === '') {
                continue;
            }
            $base_id = $inst['id'];
            $n       = 2;
            while (in_array($inst['id'], $seen, true)) {
                $inst['id'] = $base_id . '-' . $n++;
            }
            $seen[]            = $inst['id'];
            $out['instances'][] = $inst;
        }
    }

    update_option(TTFRLM_OPTION, $out);
    add_settings_error('ttfrlm', 'ttfrlm_saved', 'Settings saved.', 'updated');
}
add_action('admin_init', 'ttfrlm_maybe_save');

function ttfrlm_sanitize_css_length($val, $default = '')
{
    $val = trim(sanitize_text_field((string) $val));
    if ($val === '') {
        return $default;
    }
    if (preg_match('/^\d+(?:\.\d+)?(?:px|rem|em|%|vw|vh)(?:\s+\d+(?:\.\d+)?(?:px|rem|em|%|vw|vh)){0,3}$/', $val)) {
        return $val;
    }
    return $default;
}

function ttfrlm_sanitize_instance($row)
{
    $d = ttfrlm_default_instance();

    $id    = isset($row['id']) ? sanitize_title($row['id']) : '';
    $label = isset($row['label']) ? sanitize_text_field($row['label']) : '';
    if ($id === '' && $label !== '') {
        $id = sanitize_title($label);
    }

    $allowed_animations = apply_filters('ttfrlm_allowed_animations', ['fade', 'none']);

    $clean = [
        'id'              => $id,
        'label'           => $label,
        'target'          => isset($row['target']) ? sanitize_text_field($row['target']) : '',
        'scope'           => isset($row['scope']) ? sanitize_text_field($row['scope']) : '',
        'enable_loadmore' => !empty($row['enable_loadmore']) ? 1 : 0,
        'visible'         => isset($row['visible']) ? max(1, (int) $row['visible']) : $d['visible'],
        'step'            => isset($row['step']) ? max(1, (int) $row['step']) : $d['step'],
        'button_label'    => isset($row['button_label']) ? sanitize_text_field($row['button_label']) : $d['button_label'],
        'enable_popup'    => !empty($row['enable_popup']) ? 1 : 0,
        'popup_delegate'  => isset($row['popup_delegate']) && $row['popup_delegate'] !== '' ? sanitize_text_field($row['popup_delegate']) : 'a',
        'animation'       => in_array(($row['animation'] ?? ''), $allowed_animations, true) ? $row['animation'] : 'fade',
        'align'           => in_array(($row['align'] ?? ''), ['left', 'center', 'right'], true) ? $row['align'] : 'center',
        'button_class'    => isset($row['button_class']) ? sanitize_text_field($row['button_class']) : $d['button_class'],
        'enabled'         => !empty($row['enabled']) ? 1 : 0,
        'source'          => in_array(($row['source'] ?? ''), ['selector', 'posts'], true) ? $row['source'] : 'selector',
        'post_type'       => 'post',
        'posts_per_page'  => isset($row['posts_per_page']) ? (int) $row['posts_per_page'] : -1,
        'category'        => isset($row['category']) ? sanitize_text_field($row['category']) : '',
        'tag'             => isset($row['tag']) ? sanitize_text_field($row['tag']) : '',
        'no_results_text' => isset($row['no_results_text']) ? sanitize_text_field($row['no_results_text']) : 'No posts found.',
        'order'           => in_array(strtoupper($row['order'] ?? ''), ['ASC', 'DESC'], true) ? strtoupper($row['order']) : 'DESC',
        'col_min'         => isset($row['col_min']) ? ttfrlm_sanitize_css_length($row['col_min'], '280px') : '280px',
        'col_gap'         => isset($row['col_gap']) ? ttfrlm_sanitize_css_length($row['col_gap']) : '',
    ];

    /**
     * Filter sanitized section data (allows Pro add-on to sanitize and store its fields).
     *
     * @since 4.0.0
     * @param array $clean Sanitized base fields.
     * @param array $row   Raw submitted fields.
     * @param array $d     Default fields.
     */
    return apply_filters('ttfrlm_sanitize_instance', $clean, $row, $d);
}

require plugin_dir_path(__FILE__) . 'admin-page.php';
