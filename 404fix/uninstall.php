<?php
/**
 * 404Fix uninstall cleanup.
 *
 * Runs when the plugin is deleted from the WordPress admin. Removes ALL data
 * the plugin ever stored, including:
 *
 * - Every 404fix_* option: the encrypted API key (404fix_api_key), debug logs
 *   (404fix_debug_logs), usage stats (404fix_usage_stats), all current
 *   settings, AND the legacy pre-2.0 licensing options (404fix_license_key,
 *   404fix_license_tier, 404fix_license_expires, 404fix_ai_mode).
 * - All 404fix transients: rate-limiter counters/blocks (404fix_rl_*) and any
 *   legacy license transients (e.g. 404fix_license_status).
 * - The custom tables {prefix}404fix_logs and {prefix}404fix_redirects.
 * - All generated pages (404fix_page posts) and their post meta.
 *
 * @package 404Fix
 */

// Exit if not called by WordPress during plugin deletion.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Remove all plugin data for the current site.
 *
 * @return void
 */
function fourohfourfix_uninstall_site() {
	global $wpdb;

	// 1. Delete all generated pages (and their meta) without loading the CPT class.
	$page_ids = $wpdb->get_col(
		$wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", '404fix_page' )
	);

	foreach ( $page_ids as $page_id ) {
		wp_delete_post( (int) $page_id, true );
	}

	// 2. Drop the custom tables.
	// phpcs:disable WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}404fix_logs" );
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}404fix_redirects" );
	// phpcs:enable

	// 3. Delete every 404fix_* option and transient. This covers:
	//    - all current options (404fix_api_key, 404fix_ai_provider,
	//      404fix_ai_model, 404fix_ai_base_url, 404fix_usage_stats,
	//      404fix_global_daily_limit, 404fix_cover_image_mode,
	//      404fix_cover_image_id, 404fix_debug_logs, selections, ...)
	//    - legacy pre-2.0 options (404fix_license_key, 404fix_license_tier,
	//      404fix_license_expires, 404fix_ai_mode, ...)
	//    - transients: _transient_404fix_* / _transient_timeout_404fix_*
	//      (rate limiter 404fix_rl_* keys and legacy license transients).
	$like_option    = $wpdb->esc_like( '404fix_' ) . '%';
	$like_transient = $wpdb->esc_like( '_transient_404fix_' ) . '%';
	$like_timeout   = $wpdb->esc_like( '_transient_timeout_404fix_' ) . '%';

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
			$like_option,
			$like_transient,
			$like_timeout
		)
	);

	wp_cache_flush();
}

if ( is_multisite() ) {
	$fourohfourfix_site_ids = get_sites( array( 'fields' => 'ids' ) );

	foreach ( $fourohfourfix_site_ids as $fourohfourfix_site_id ) {
		switch_to_blog( (int) $fourohfourfix_site_id );
		fourohfourfix_uninstall_site();
		restore_current_blog();
	}

	// Site transients live in sitemeta on multisite.
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s OR meta_key LIKE %s",
			$wpdb->esc_like( '_site_transient_404fix_' ) . '%',
			$wpdb->esc_like( '_site_transient_timeout_404fix_' ) . '%'
		)
	);
} else {
	fourohfourfix_uninstall_site();
}
