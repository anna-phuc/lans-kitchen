<?php
/**
 * DEFECT-3: broken mobile menu (before state only).
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_enqueue_scripts', 'lk_legacy_enqueue_assets', 100 );

/**
 * Load the old site's custom CSS/JS and drop the theme's menu toggle script.
 */
function lk_legacy_enqueue_assets() {
	// DEFECT-3a: the theme script that opens the mobile dropdown is removed, so the toggle button does nothing.
	wp_dequeue_script( 'hello-theme-frontend' );

	// DEFECT-3b: fixed 1100 px desktop menu that never wraps, so it overflows on phones.
	wp_enqueue_style( 'lk-legacy', LK_LEGACY_URL . 'assets/legacy.css', array(), LK_LEGACY_VERSION );

	// DEFECT-3c: old "mobile menu" script calls a jQuery plugin that no longer exists (console error).
	wp_enqueue_script( 'lk-legacy', LK_LEGACY_URL . 'assets/legacy.js', array( 'jquery' ), LK_LEGACY_VERSION, true );
}
