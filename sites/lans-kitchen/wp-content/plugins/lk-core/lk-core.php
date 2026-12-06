<?php
/**
 * Plugin Name:       Lan's Kitchen Core
 * Description:       Data and logic for Lan's Kitchen: dishes, courses, schema, forms, redirects and hardening. Theme-independent.
 * Version:           0.4.0
 * Requires at least: 6.8
 * Requires PHP:      8.2
 * Author:            Lan's Kitchen demo
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       lk
 * Update URI:        false
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LK_CORE_VERSION', '0.4.0' );
define( 'LK_CORE_FILE', __FILE__ );
define( 'LK_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'LK_CORE_URL', plugin_dir_url( __FILE__ ) );

/**
 * Load every module in includes/ (added task by task).
 */
function lk_core_load_modules() {
	$files = glob( LK_CORE_DIR . 'includes/*.php' );
	if ( ! $files ) {
		return;
	}
	sort( $files );
	foreach ( $files as $file ) {
		require_once $file;
	}
}
lk_core_load_modules();

/**
 * Load translations.
 */
function lk_core_load_textdomain() {
	load_plugin_textdomain( 'lk', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'init', 'lk_core_load_textdomain' );
