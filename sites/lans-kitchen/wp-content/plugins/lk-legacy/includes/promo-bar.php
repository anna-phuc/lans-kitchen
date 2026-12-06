<?php
/**
 * DEFECT-9: late announcement bar (before state only).
 *
 * The old site used an "announcement bar" script that waited for every image to finish loading and then
 * pushed a promo strip into the top of the page, so everything a visitor was reading jumped down
 * (Cumulative Layout Shift). Added in T06 calibration.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_enqueue_scripts', 'lk_legacy_enqueue_promo_bar', 101 );

/**
 * Load the old announcement bar script on front-end pages.
 */
function lk_legacy_enqueue_promo_bar() {
	// DEFECT-9: the bar is injected after window "load" at the top of <body>, with no space reserved for it.
	wp_enqueue_script( 'lk-legacy-promo', LK_LEGACY_URL . 'assets/promo-bar.js', array(), LK_LEGACY_VERSION, true );
	wp_localize_script(
		'lk-legacy-promo',
		'lkLegacyPromo',
		array(
			'text' => __( 'HOLIDAY CATERING IS OPEN !!! Call (714) 555-0142 to order party trays for 10 to 300 guests.', 'lk' ),
		)
	);
}
