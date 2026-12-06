<?php
/**
 * Settings → Lan's Kitchen (QC-BACKEND BE-LK-01…03): store option lk_site_settings with the built-in defaults ONCE.
 *
 * The option is only added when it does not exist yet; values an administrator saved later are never overwritten.
 * Without the option the site already shows the same defaults (lk_core_settings()), so this step only makes the
 * values visible in wp-admin and in `wp option get lk_site_settings`.
 *
 * Run (seed/seed-after.sh does this):
 *   bash scripts/wp.sh lans-kitchen eval-file sites/lans-kitchen/seed/lib/site-settings.php
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'lk_core_settings_defaults' ) ) {
	WP_CLI::error( 'lk-core must be active.' );
}

if ( false === get_option( 'lk_site_settings', false ) ) {
	add_option( 'lk_site_settings', lk_core_settings_defaults() );
	WP_CLI::log( '• option lk_site_settings added with the default business details' );
} else {
	WP_CLI::log( '• option lk_site_settings already exists (kept as saved)' );
}
