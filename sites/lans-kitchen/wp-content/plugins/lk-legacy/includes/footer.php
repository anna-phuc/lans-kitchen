<?php
/**
 * Old site footer strip (before state only): dated copyright line plus the portfolio demo notice
 * that every page must carry.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_footer', 'lk_legacy_footer_strip', 1 );

/**
 * Print the old footer strip at the end of the page.
 */
function lk_legacy_footer_strip() {
	if ( is_admin() ) {
		return;
	}
	?>
	<div class="lk-legacy-footer">
		<p><?php esc_html_e( 'Copyright 2019 Lans Kitchen. All Rights Reserved. 123 Demo Street, Westminster, CA 92683 · (714) 555-0142', 'lk' ); ?></p>
		<p class="lk-legacy-demo"><?php esc_html_e( 'Portfolio demo website – not a real business', 'lk' ); ?></p>
	</div>
	<?php
}
