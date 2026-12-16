<?php
if (!defined('ABSPATH')) {
    exit;
}

/* Renders one instance editor card. $i = array index, $inst = data. */
function ttfrlm_render_instance_row($i, $inst)
{
    $inst  = wp_parse_args($inst, ttfrlm_default_instance());
    $name  = "ttfrlm_instances[$i]";
    $title = $inst['label'] ?: $inst['id'] ?: 'New section';
    $has_pro_posts = apply_filters('ttfrlm_admin_has_pro_posts', false);
    ?>
    <div class="rlm-instance is-collapsed" data-index="<?php echo esc_attr($i); ?>" data-original-id="<?php echo esc_attr($inst['id']); ?>">

        <div class="rlm-instance-head js-rlm-collapse">
            <span class="dashicons dashicons-arrow-down-alt2 rlm-chevron"></span>
            <span class="rlm-instance-title">
                <strong class="rlm-title-text"><?php echo esc_html($title); ?></strong>
                <?php if ($inst['id']) : ?><span class="rlm-badge rlm-badge-id"><?php echo esc_html($inst['id']); ?></span><?php endif; ?>
            </span>
            <label class="rlm-toggle" onclick="event.stopPropagation();">
                <input type="checkbox" name="<?php echo esc_attr($name); ?>[enabled]" value="1" <?php checked(1, (int) $inst['enabled']); ?>> Enabled
            </label>
            <?php do_action('ttfrlm_admin_instance_head_actions', $i, $inst); ?>
            <button type="button" class="button-link rlm-remove">
                <span class="dashicons dashicons-trash" style="font-size:16px;width:16px;height:16px;"></span> Remove
            </button>
        </div>

        <div class="rlm-instance-body">

            <fieldset class="rlm-fieldset">
                <legend>Identity &amp; Targeting</legend>

                <p class="rlm-mode-banner rlm-mode-posts" style="<?php echo ($inst['source'] === 'posts') ? '' : 'display:none;'; ?>">
                    <strong>Posts mode is ON.</strong> This section queries WordPress posts and builds the grid itself.
                    <strong>Target selector and Scope selector below are NOT used</strong> — you can leave them blank. Configure this section in the <em>Posts &amp; Card Template</em> box further down.
                </p>
                <p class="rlm-mode-banner rlm-mode-selector" style="<?php echo ($inst['source'] === 'posts') ? 'display:none;' : ''; ?>">
                    <strong>Selector mode is ON.</strong> This section does not query anything — it only reveals items that already exist on the page.
                    <strong>Target selector below is required.</strong> Tick "Render WordPress posts" in Features if you want the plugin to fetch posts instead.
                </p>

                <div class="rlm-grid">
                    <p class="rlm-field">
                        <label>Label <span class="rlm-hint">admin reference</span></label>
                        <input type="text" class="rlm-label" name="<?php echo esc_attr($name); ?>[label]" value="<?php echo esc_attr($inst['label']); ?>" placeholder="e.g. Project Gallery" autocomplete="off">
                        <span class="rlm-desc">A friendly name so you can recognise this section in the list above. Never shown on the website. <strong>The ID / Slug below is generated from this automatically</strong> — just type a label and you're done.</span>
                    </p>
                    <?php $ttfrlm_slug_mode = $inst['id'] ? 'locked' : 'auto'; ?>
                    <p class="rlm-field rlm-slug-field" data-slug-mode="<?php echo esc_attr($ttfrlm_slug_mode); ?>">
                        <label>
                            ID / Slug <span class="rlm-hint">auto from label</span>
                            <span class="rlm-slug-tools">
                                <button type="button" class="button-link rlm-slug-edit" title="Type a custom slug instead">Edit</button>
                                <button type="button" class="button-link rlm-slug-relink" title="Regenerate the slug from the Label">&#8635; Use label</button>
                            </span>
                        </label>
                        <input type="text" class="rlm-id" name="<?php echo esc_attr($name); ?>[id]" value="<?php echo esc_attr($inst['id']); ?>" placeholder="e.g. project-gallery (auto)" autocomplete="off"<?php echo $ttfrlm_slug_mode === 'auto' ? ' readonly' : ''; ?>>
                        <span class="rlm-slug-note rlm-slug-note-auto">Generated from the Label — no need to type it. Click <strong>Edit</strong> to set a custom slug.</span>
                        <span class="rlm-slug-note rlm-slug-note-locked">Locked to protect any shortcode already using it. Click <strong>Edit</strong> to change it.</span>
                        <span class="rlm-slug-note rlm-slug-note-manual">Custom slug: lowercase, no spaces (dashes/underscores allowed).</span>
                        <span class="rlm-slug-dupe" style="display:none;">&#9888; Another section already uses this slug — pick a different one.</span>
                        <span class="rlm-desc">Generated from the Label automatically (lowercase, dashes). This is what goes in the shortcode: <code>[ttfrlm_load_more id="your-slug"]</code>.</span>
                    </p>
                    <p class="rlm-field">
                        <label>Target selector <span class="rlm-hint">items to reveal</span></label>
                        <input type="text" name="<?php echo esc_attr($name); ?>[target]" value="<?php echo esc_attr($inst['target']); ?>" placeholder=".services-grid-item">
                        <span class="rlm-desc">
                            <span class="rlm-tag rlm-tag-selector">Selector mode only</span>
                            The CSS class of <em>one card/item</em> in your existing grid, starting with a dot — e.g. <code>.services-grid-item</code>.
                            <strong>Ignored completely when "Render WordPress posts" is ticked.</strong>
                        </span>
                    </p>
                    <p class="rlm-field">
                        <label>Scope selector <span class="rlm-hint">optional container</span></label>
                        <input type="text" name="<?php echo esc_attr($name); ?>[scope]" value="<?php echo esc_attr($inst['scope']); ?>" placeholder=".services-grid-wrap">
                        <span class="rlm-desc">
                            <span class="rlm-tag rlm-tag-selector">Selector mode only</span>
                            Optional. The CSS class of the container that wraps all those items — e.g. <code>.services-grid-wrap</code>.
                            <strong>Ignored completely when "Render WordPress posts" is ticked.</strong>
                        </span>
                    </p>
                </div>
            </fieldset>

            <fieldset class="rlm-fieldset rlm-features">
                <legend>Features</legend>
                <div class="rlm-grid">
                    <p class="rlm-field rlm-checks">
                        <label><input type="checkbox" class="rlm-feat-loadmore" name="<?php echo esc_attr($name); ?>[enable_loadmore]" value="1" <?php checked(1, (int) $inst['enable_loadmore']); ?>> <strong>Enable Load More</strong></label>
                        <span class="rlm-desc">Shows the button and reveals items in batches. Untick to show everything at once (no button).</span>

                        <label><input type="checkbox" class="rlm-feat-popup rlm-popup-toggle" name="<?php echo esc_attr($name); ?>[enable_popup]" value="1" <?php checked(1, (int) $inst['enable_popup']); ?>> <strong>Enable Popup (Lightbox)</strong></label>
                        <span class="rlm-desc">Opens images inside each item in a built-in accessible lightbox instead of navigating away. Configure it in the <em>Lightbox</em> box below.</span>

                        <label><input type="checkbox" class="rlm-source-toggle" name="<?php echo esc_attr($name); ?>[source]" value="posts" <?php checked('posts', $inst['source']); ?>> <strong>Render WordPress posts (template)</strong></label>
                        <span class="rlm-desc">
                            <strong>Ticked</strong> = the plugin queries WordPress posts and builds the grid for you.<br>
                            <strong>Unticked</strong> = reveals existing HTML items already on the page in batches.
                        </span>
                    </p>
                </div>
            </fieldset>

            <?php
            $ttfrlm_cat_choices = function_exists('ttfrlm_get_category_choices') ? ttfrlm_get_category_choices() : [];
            $ttfrlm_tag_choices = function_exists('ttfrlm_get_tag_choices')      ? ttfrlm_get_tag_choices()      : [];

            $ttfrlm_ctx         = $inst['query_context'] ?? 'manual';
            $ttfrlm_is_auto     = $has_pro_posts && ($ttfrlm_ctx === 'auto');
            $ttfrlm_manual_hide = $ttfrlm_is_auto ? 'display:none;' : '';

            $ttfrlm_cat_known   = ($inst['category'] !== '' && isset($ttfrlm_cat_choices[$inst['category']]));
            $ttfrlm_cat_manual  = ($inst['category'] !== '' && !$ttfrlm_cat_known);
            $ttfrlm_tag_known   = ($inst['tag'] !== '' && isset($ttfrlm_tag_choices[$inst['tag']]));
            $ttfrlm_tag_manual  = ($inst['tag'] !== '' && !$ttfrlm_tag_known);
            ?>
            <fieldset class="rlm-fieldset rlm-posts-fieldset" style="<?php echo ($inst['source'] === 'posts') ? '' : 'display:none;'; ?>">
                <legend>Posts &amp; Card Template</legend>
                <div class="rlm-grid">

                    <?php do_action('ttfrlm_admin_posts_top', $name, $inst); ?>

                    <p class="rlm-field">
                        <label>How many to load <span class="rlm-hint">-1 = all</span></label>
                        <input type="number" name="<?php echo esc_attr($name); ?>[posts_per_page]" value="<?php echo esc_attr($inst['posts_per_page']); ?>">
                        <span class="rlm-desc">Total posts fetched from the database — <em>not</em> how many are shown at once. Leave <code>-1</code> to load all and reveal gradually.</span>
                    </p>

                    <?php do_action('ttfrlm_admin_posts_cat_mode', $name, $inst); ?>

                    <p class="rlm-field rlm-manual-scope rlm-catfixed" style="<?php echo ($ttfrlm_is_auto || ($has_pro_posts && ($inst['cat_mode'] ?? 'fixed') === 'current')) ? 'display:none;' : ''; ?>">
                        <label>Category <span class="rlm-hint">from this site</span></label>
                        <select class="rlm-cat-select">
                            <option value="" <?php selected($inst['category'] === '' && !$ttfrlm_cat_manual); ?>>— All categories —</option>
                            <?php foreach ($ttfrlm_cat_choices as $ttfrlm_slug => $ttfrlm_lbl) : ?>
                                <option value="<?php echo esc_attr($ttfrlm_slug); ?>" <?php selected($ttfrlm_cat_known && $inst['category'] === $ttfrlm_slug); ?>><?php echo esc_html($ttfrlm_lbl); ?></option>
                            <?php endforeach; ?>
                            <option value="__manual__" <?php selected($ttfrlm_cat_manual); ?>>Enter slug / ID manually…</option>
                        </select>
                        <input type="text" class="rlm-cat-manual" name="<?php echo esc_attr($name); ?>[category]" value="<?php echo esc_attr($inst['category']); ?>" placeholder="category-slug or ID" style="margin-top:6px;<?php echo $ttfrlm_cat_manual ? '' : 'display:none;'; ?>">
                        <span class="rlm-desc">Filter posts by category, or leave on "All categories".</span>
                    </p>

                    <?php do_action('ttfrlm_admin_posts_tag_mode', $name, $inst); ?>

                    <p class="rlm-field rlm-manual-scope rlm-tagfixed" style="<?php echo ($ttfrlm_is_auto || ($has_pro_posts && ($inst['tag_mode'] ?? 'none') !== 'fixed')) ? 'display:none;' : ''; ?>">
                        <label>Tag <span class="rlm-hint">from this site</span></label>
                        <select class="rlm-tag-select">
                            <option value="" <?php selected($inst['tag'] === '' && !$ttfrlm_tag_manual); ?>>— All tags —</option>
                            <?php foreach ($ttfrlm_tag_choices as $ttfrlm_slug => $ttfrlm_lbl) : ?>
                                <option value="<?php echo esc_attr($ttfrlm_slug); ?>" <?php selected($ttfrlm_tag_known && $inst['tag'] === $ttfrlm_slug); ?>><?php echo esc_html($ttfrlm_lbl); ?></option>
                            <?php endforeach; ?>
                            <option value="__manual__" <?php selected($ttfrlm_tag_manual); ?>>Enter slug / ID manually…</option>
                        </select>
                        <input type="text" class="rlm-tag-manual" name="<?php echo esc_attr($name); ?>[tag]" value="<?php echo esc_attr($inst['tag']); ?>" placeholder="tag-slug or ID" style="margin-top:6px;<?php echo $ttfrlm_tag_manual ? '' : 'display:none;'; ?>">
                        <span class="rlm-desc">Filter posts by tag, or leave on "All tags".</span>
                    </p>

                    <?php do_action('ttfrlm_admin_posts_filters', $name, $inst); ?>

                    <p class="rlm-field">
                        <label>No-results text</label>
                        <input type="text" name="<?php echo esc_attr($name); ?>[no_results_text]" value="<?php echo esc_attr($inst['no_results_text']); ?>" placeholder="No posts found.">
                        <span class="rlm-desc">Shown when no posts match. Leave blank to show nothing.</span>
                    </p>
                    <p class="rlm-field">
                        <label>Order</label>
                        <select name="<?php echo esc_attr($name); ?>[order]">
                            <option value="DESC" <?php selected('DESC', $inst['order']); ?>>Newest first</option>
                            <option value="ASC" <?php selected('ASC', $inst['order']); ?>>Oldest first</option>
                        </select>
                        <span class="rlm-desc">Sorts posts by publish date.</span>
                    </p>

                    <?php do_action('ttfrlm_admin_posts_layout_before', $name, $inst); ?>

                    <p class="rlm-field rlm-colmin" style="<?php echo (!$has_pro_posts || ($inst['col_mode'] ?? 'auto') === 'auto') ? '' : 'display:none;'; ?>">
                        <label>Min card width <span class="rlm-hint">e.g. 280px</span></label>
                        <input type="text" name="<?php echo esc_attr($name); ?>[col_min]" value="<?php echo esc_attr($inst['col_min'] ?? '280px'); ?>" placeholder="280px">
                        <span class="rlm-desc">Cards are at least this wide and wrap automatically to fit the screen.</span>
                    </p>
                    <p class="rlm-field">
                        <label>Column gap <span class="rlm-hint">e.g. 24px or 1.5rem</span></label>
                        <input type="text" name="<?php echo esc_attr($name); ?>[col_gap]" value="<?php echo esc_attr($inst['col_gap']); ?>" placeholder="24px">
                        <span class="rlm-desc">Space between cards (defaults to <code>24px</code> when empty).</span>
                    </p>

                    <?php do_action('ttfrlm_admin_posts_layout_after', $name, $inst); ?>
                    <?php do_action('ttfrlm_admin_posts_card', $name, $inst); ?>

                    <?php if (!$has_pro_posts) : ?>
                        <p class="rlm-field rlm-span4 rlm-carddefault-note" style="grid-column:1 / -1;">
                            <span class="rlm-hint">
                                Posts are rendered using your active theme's post layout (<code>content.php</code>) or a clean built-in post card.
                            </span>
                        </p>
                    <?php endif; ?>
                </div>
            </fieldset>

            <fieldset class="rlm-fieldset">
                <legend>Behaviour</legend>
                <div class="rlm-grid">
                    <p class="rlm-field">
                        <label>Initial visible</label>
                        <input type="number" min="1" name="<?php echo esc_attr($name); ?>[visible]" value="<?php echo esc_attr($inst['visible']); ?>">
                        <span class="rlm-desc">How many cards are visible on initial page load.</span>
                    </p>
                    <p class="rlm-field">
                        <label>Per click</label>
                        <input type="number" min="1" name="<?php echo esc_attr($name); ?>[step]" value="<?php echo esc_attr($inst['step']); ?>">
                        <span class="rlm-desc">How many more items appear on each Load More click.</span>
                    </p>
                    <p class="rlm-field">
                        <label>Animation</label>
                        <?php
                        $ttfrlm_anims = apply_filters('ttfrlm_animation_options', [
                            'fade' => 'Fade',
                            'none' => 'None',
                        ]);
                        ?>
                        <select name="<?php echo esc_attr($name); ?>[animation]">
                            <?php foreach ($ttfrlm_anims as $val => $lbl) : ?>
                                <option value="<?php echo esc_attr($val); ?>" <?php selected($val, $inst['animation']); ?>><?php echo esc_html($lbl); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="rlm-desc">How newly revealed cards appear.</span>
                    </p>
                    <?php do_action('ttfrlm_admin_behaviour_fields', $name, $inst); ?>
                </div>
            </fieldset>

            <fieldset class="rlm-fieldset">
                <legend>Button</legend>
                <div class="rlm-grid">
                    <p class="rlm-field">
                        <label>Button label</label>
                        <input type="text" name="<?php echo esc_attr($name); ?>[button_label]" value="<?php echo esc_attr($inst['button_label']); ?>">
                        <span class="rlm-desc">The visible text on the button, e.g. "Load More".</span>
                    </p>
                    <p class="rlm-field">
                        <label>Alignment</label>
                        <select name="<?php echo esc_attr($name); ?>[align]">
                            <?php foreach (['left', 'center', 'right'] as $opt) : ?>
                                <option value="<?php echo esc_attr($opt); ?>" <?php selected($opt, $inst['align']); ?>><?php echo esc_html(ucfirst($opt)); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="rlm-desc">Where the button sits under the grid.</span>
                    </p>
                    <p class="rlm-field rlm-span2">
                        <label>Button CSS class</label>
                        <input type="text" name="<?php echo esc_attr($name); ?>[button_class]" value="<?php echo esc_attr($inst['button_class']); ?>">
                        <span class="rlm-desc">Your theme's button classes (no dot, space-separated).</span>
                    </p>
                    <?php do_action('ttfrlm_admin_button_fields', $name, $inst); ?>
                </div>
            </fieldset>

            <fieldset class="rlm-fieldset">
                <legend>Lightbox</legend>
                <div class="rlm-grid">
                    <p class="rlm-field rlm-span2 rlm-popup-delegate" style="<?php echo empty($inst['enable_popup']) ? 'display:none;' : ''; ?>">
                        <label>Image link selector <span class="rlm-hint">anchor inside each item that links to the full image</span></label>
                        <input type="text" name="<?php echo esc_attr($name); ?>[popup_delegate]" value="<?php echo esc_attr($inst['popup_delegate']); ?>" placeholder="a">
                        <span class="rlm-desc">Which link inside each card opens the lightbox instead of navigating away (e.g. <code>a</code> or <code>a.blog-img</code>).</span>
                    </p>
                    <p class="rlm-field rlm-popup-hint" style="<?php echo !empty($inst['enable_popup']) ? 'display:none;' : ''; ?>">
                        <span class="rlm-hint">Tick "Enable Popup" above to configure the lightbox.</span>
                    </p>
                </div>
            </fieldset>

            <div class="rlm-section-actions">
                <button type="button" class="button button-primary rlm-save-section">Save Changes</button>
                <span class="rlm-save-status" aria-live="polite"></span>
            </div>

        </div>

        <?php
        $ttfrlm_php_full = "<?php if (function_exists('ttfrlm_load_more')) { ttfrlm_load_more('" . $inst['id'] . "'); } ?>";
        ?>
        <div class="rlm-shortcode<?php echo $inst['id'] ? '' : ' is-empty'; ?>">
            <div class="rlm-usage">
                <div class="rlm-usage-row">
                    <span class="rlm-usage-label"><span class="dashicons dashicons-shortcode"></span> Shortcode</span>
                    <code class="rlm-sc-text">[ttfrlm_load_more id="<?php echo esc_attr($inst['id']); ?>"]</code>
                    <button type="button" class="button button-small rlm-copy rlm-copy-sc" data-copy='[ttfrlm_load_more id="<?php echo esc_attr($inst['id']); ?>"]'>Copy</button>
                    <span class="rlm-usage-hint">Pages, posts &amp; widgets</span>
                </div>
                <div class="rlm-usage-row">
                    <span class="rlm-usage-label"><span class="dashicons dashicons-editor-code"></span> PHP</span>
                    <code class="rlm-sc-php"><?php echo esc_html($ttfrlm_php_full); ?></code>
                    <button type="button" class="button button-small rlm-copy rlm-copy-php" data-copy="<?php echo esc_attr($ttfrlm_php_full); ?>">Copy</button>
                    <span class="rlm-usage-hint">Theme files (e.g. page.php)</span>
                </div>
            </div>
            <span class="rlm-sc-placeholder">Enter a Label above to generate the shortcode.</span>
            <span class="rlm-sc-unsaved">Not saved yet — save this section before using the shortcode.</span>
        </div>
    </div>
    <?php
}

function ttfrlm_render_admin()
{
    if (!current_user_can('manage_options')) {
        return;
    }
    $s = ttfrlm_get_settings();
    ?>
    <div class="wrap rlm-wrap">

        <div class="rlm-header">
            <span class="rlm-logo"><span class="dashicons dashicons-update"></span></span>
            <div>
                <h1><?php echo esc_html(apply_filters('ttfrlm_admin_title', 'TTF Reusable Load More')); ?></h1>
                <p>Add a section for any grid or list, point it at your items, and drop in the shortcode.</p>
            </div>
        </div>

        <?php settings_errors('ttfrlm'); ?>

        <h2 class="nav-tab-wrapper rlm-tabs">
            <a href="#tab-sections" class="nav-tab nav-tab-active">Sections</a>
            <?php do_action('ttfrlm_admin_tabs', $s); ?>
            <a href="#tab-help" class="nav-tab">Help</a>
        </h2>

        <form method="post">
            <?php wp_nonce_field('ttfrlm_save', 'ttfrlm_nonce'); ?>

            <!-- SECTIONS -->
            <div class="rlm-tab-panel" id="tab-sections">
                <div class="rlm-sections-toolbar">
                    <p class="description" style="margin:0;">Click a section header to open it (others close automatically). Save a single section with its own button, or save everything at once.</p>
                    <?php do_action('ttfrlm_admin_toolbar_actions', $s); ?>
                    <button type="button" class="button button-primary rlm-save-all-sticky" id="rlm-save-all">Save All Sections</button>
                </div>

                <div id="rlm-instances">
                    <?php
                    if (!empty($s['instances'])) {
                        foreach ($s['instances'] as $i => $inst) {
                            ttfrlm_render_instance_row($i, $inst);
                        }
                    }
                    ?>
                </div>

                <p><button type="button" class="button" id="rlm-add">+ Add Section</button></p>

                <script type="text/template" id="rlm-template">
                    <?php ttfrlm_render_instance_row('__INDEX__', ttfrlm_default_instance()); ?>
                </script>
            </div>

            <?php do_action('ttfrlm_admin_tab_panels', $s); ?>

            <!-- HELP -->
            <div class="rlm-tab-panel" id="tab-help" style="display:none;">
                <div class="rlm-help">
                    <h3>Two modes — pick one per section</h3>
                    <ul>
                        <li><strong>Selector mode</strong> (Render WordPress posts unchecked): reveals existing DOM items on the page in batches using <code>Target selector</code> and optional <code>Scope selector</code>.</li>
                        <li><strong>Posts mode</strong> (Render WordPress posts checked): queries WordPress posts (with optional category/tag filter and auto-grid layout) and renders them using your theme's template or the built-in post card.</li>
                    </ul>

                    <h3>Shortcode &amp; PHP helper</h3>
                    <pre>[ttfrlm_load_more id="services"]</pre>
                    <pre>&lt;?php if (function_exists('ttfrlm_load_more')) { ttfrlm_load_more('services'); } ?&gt;</pre>

                    <h3>Block &amp; Classic Editor</h3>
                    <p>Use the <strong>Load More</strong> Gutenberg block or the <strong>Insert Load More</strong> dropdown above the Classic Editor toolbar.</p>

                    <?php do_action('ttfrlm_admin_help_after_sections'); ?>

                    <?php if (!apply_filters('ttfrlm_admin_has_pro_posts', false)) : ?>
                        <h3>Pro Add-on Available</h3>
                        <p>Need Custom Post Types, Auto archive context, Author filters, Server-side AJAX paging, Inline HTML / Theme template parts, Bootstrap/custom-% grids, Auto-load on scroll, Button icons, Section cloning, or JSON Import/Export? Get <strong>TTF Reusable Load More Pro</strong> at <a href="https://thetechforever.com/plugins/reusable-load-more/" target="_blank" rel="noopener noreferrer">thetechforever.com/plugins/reusable-load-more</a>.</p>
                    <?php endif; ?>
                </div>
            </div>

        </form>
    </div>
    <?php
}
