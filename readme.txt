=== TTF Reusable Load More ===
Contributors: thetechforever
Tags: load more, pagination, lightbox, post grid, shortcode
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 4.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Multi-instance Load More button, built-in accessible lightbox, and basic WordPress post grid via shortcode, Gutenberg block, or PHP helper.

== Description ==

TTF Reusable Load More gives you an easy, multi-instance "Load More" button, a built-in accessible image lightbox, and a basic responsive WordPress post grid builder.
Configure unlimited named sections from the WordPress admin, then insert them anywhere using the `[ttfrlm_load_more]` shortcode, Gutenberg block, Classic Editor button, or the `ttfrlm_load_more()` PHP helper.

== Installation ==

1. Upload the `ttf-reusable-load-more` folder to `/wp-content/plugins/`, or install through the WordPress plugins screen.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Navigate to **Load More** in the admin menu to create your first section.

== Features ==

* Unlimited named sections, each with its own target, scope, and CSS classes.
* **Enable Load More**: reveal items in configurable batches with Fade or instant reveal, custom button text, alignment, and theme button CSS classes.
* **Enable Popup (Lightbox)**: built-in accessible vanilla-JS image lightbox with keyboard navigation and custom image link selector.
* **Render WordPress posts (basic)**: query WordPress posts with optional category and tag filters, sort order, no-results message, and responsive auto-grid layout rendered with your theme's post template or a built-in card.
* Insert anywhere via `[ttfrlm_load_more id="..."]` shortcode, Gutenberg **Load More** block, Classic Editor insert dropdown, or `ttfrlm_load_more()` PHP helper.

== Pro Add-on ==

Looking for advanced capabilities? **TTF Reusable Load More Pro** is available as a separate add-on plugin at [TheTechForever Plugins](https://thetechforever.com/plugins/reusable-load-more/) and adds:

* Custom Post Types (CPTs), Auto archive context, current-page auto-detection, Author filters, and Exclude current post.
* Server-side AJAX loading (`Load via AJAX`) for large archives.
* Inline HTML card templates with placeholders and custom theme template-part rendering.
* Framework (Bootstrap) grid classes, custom percentage column widths, and card padding/margin controls.
* Infinite auto-load on scroll, Slide-up animation with custom duration, and Media Library button icons.
* Admin workflow tools: section search, section cloning, and JSON configuration import/export.

== Usage ==

The section ID / slug is generated automatically from each section's Label. Always pass the slug to the shortcode or PHP helper:

Shortcode:
`[ttfrlm_load_more id="services"]`

PHP helper:
`<?php if (function_exists('ttfrlm_load_more')) { ttfrlm_load_more('services'); } ?>`

Re-initialize after external AJAX updates:
`if (window.TTFRLM) { window.TTFRLM.init(container); }`

== Changelog ==

= 4.0.0 =

* Modularized core plugin into a clean, lightweight Basic release with full WordPress.org extension hooks for the separate Pro add-on (`TTF Reusable Load More Pro`).
* Retains core Enable Load More (Selector & basic Posts modes), Enable Popup (built-in Lightbox), basic Post Grid rendering, Gutenberg block, Classic Editor button, and shortcode/PHP helper.

= 3.7.0 =

* Initial WordPress.org release as TTF Reusable Load More.

== Upgrade Notice ==

= 4.0.0 =

Version 4.0.0 streamlines the free plugin to core Load More, Lightbox, and Basic Post Grid features while moving advanced query, AJAX paging, custom card template, infinite scroll, and import/export features into the separate TTF Reusable Load More Pro add-on.
