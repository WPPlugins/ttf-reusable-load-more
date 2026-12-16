=== TTF Reusable Load More ===
Contributors: thetechforever
Tags: load more, pagination, infinite scroll, ajax posts, lightbox
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 3.7.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Multi-instance Load More, built-in lightbox, and dynamic post grids for any theme via shortcode, Gutenberg block, or PHP helper.

== Description ==

TTF Reusable Load More is a multi-instance "Load More" button, accessible image lightbox, and dynamic post grid builder for any WordPress theme.
Configure unlimited named sections from the WordPress admin, then insert them anywhere using the shortcode, Gutenberg block, Classic Editor button, or the `ttfrlm_load_more()` PHP helper.

== Installation ==

1. Upload the `ttf-reusable-load-more` folder to `/wp-content/plugins/`, or install through the WordPress plugins screen.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Navigate to **Load More** in the admin menu to create your first section.

== Features ==

* Unlimited named sections, each with its own target, scope, and CSS classes.
* Per-section toggles: Enable Load More, Enable Popup (built-in accessible image lightbox), and Render Posts.
* Selector mode: reveal items already on the page in smooth batches.
* Posts mode: query and render WordPress posts through the active theme template part, a built-in responsive card layout, or an HTML card template with placeholders (`{permalink}`, `{title}`, `{excerpt}`, `{thumbnail}`, `{thumbnail_url}`, `{date}`, `{author}`).
* Query filters: manual Post Type / Category / Tag / Author dropdowns or **Auto** archive mode that follows the current category, tag, author, date, search, or custom post type archive.
* Animation controls: fade, slide, or none, plus optional auto-load on scroll.
* Insert anywhere via `[ttfrlm_load_more id="..."]` shortcode, Gutenberg **Load More** block, Classic Editor insert dropdown, or `ttfrlm_load_more()` PHP helper.
* Optional server-side AJAX loading for large archives.
* Admin tools: section search, cloning, per-section AJAX save, and JSON configuration import/export.

== Usage ==

The section ID / slug is generated automatically from each section's Label. Always pass the slug (not the label) to the shortcode or PHP helper:

Shortcode:
`[ttfrlm_load_more id="all-blogs"]`

PHP helper:
`<?php if (function_exists('ttfrlm_load_more')) { ttfrlm_load_more('all-blogs'); } ?>`

Re-initialize after external AJAX updates:
`if (window.TTFRLM) { window.TTFRLM.init(container); }`

== Changelog ==

= 3.7.0 =

* Initial WordPress.org release as TTF Reusable Load More.
* Includes Gutenberg block, Classic Editor insert button, section cloning, optional AJAX loading for Posts mode, built-in accessible lightbox, and full `ttfrlm_` prefixing.

== Upgrade Notice ==

= 3.7.0 =

Initial WordPress.org release.
