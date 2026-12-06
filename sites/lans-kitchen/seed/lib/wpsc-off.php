<?php
/**
 * PLAN T24 (state.sh before): switch WP Super Cache caching OFF without deactivating the plugin.
 * The "before" site had a cache plugin installed but never switched on, so the rebuilt before state must not serve
 * cached pages. Deactivating WP Super Cache is avoided on purpose: its deactivation hook deletes the whole
 * wp-content/cache folder and edits wp-config.php. wp_cache_disable() only writes `$cache_enabled = false` in
 * wp-content/wp-cache-config.php; seed/lib/wpsc-config.php (state.sh after) switches it on again.
 * Idempotent. Run: wp eval-file sites/lans-kitchen/seed/lib/wpsc-off.php
 *
 * @package lk
 */

defined( 'ABSPATH' ) || exit;

global $cache_enabled;

if ( ! function_exists( 'wp_cache_disable' ) ) {
	WP_CLI::log( 'wp-super-cache: not active, nothing to switch off' );
	return;
}
if ( $cache_enabled ) {
	wp_cache_disable();
	WP_CLI::log( '• wp-super-cache: caching switched off (plugin stays active, settings kept)' );
}
WP_CLI::log( 'wp-super-cache: OFF' );
