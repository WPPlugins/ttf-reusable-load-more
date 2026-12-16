<?php
/**
 * Runs only when the plugin is deleted from the WordPress admin.
 * Removes the plugin's saved settings and any leftover query transients.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Remove the single settings option.
delete_option('ttfrlm_settings');

// Remove any lingering AJAX query transients (ttfrlm_ajq_*). These normally expire
// on their own; this is a belt-and-braces cleanup on delete.
global $wpdb;
if (isset($wpdb)) {
    $ttfrlm_like = $wpdb->esc_like('_transient_ttfrlm_ajq_') . '%';
    $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $ttfrlm_like)
    );
    $ttfrlm_like_to = $wpdb->esc_like('_transient_timeout_ttfrlm_ajq_') . '%';
    $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $ttfrlm_like_to)
    );
}
