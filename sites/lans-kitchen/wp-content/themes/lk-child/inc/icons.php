<?php
/**
 * SVG icon sprite (drawn for this project, Lucide style, design/icons) printed once after <body>.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Icon paths used by the theme templates and the Home layout.
 *
 * @return array<string,string>
 */
function lk_child_icon_paths() {
	return array(
		'alert-circle'  => '<circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/>',
		'arrow-right'   => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'arrow-up'      => '<path d="M12 19V5M6 11l6-6 6 6"/>',
		'bowl'          => '<path d="M3 12h18a9 9 0 0 1-18 0z"/><path d="M9 4c-1 1.2 1 2.3 0 3.5M14 4c-1 1.2 1 2.3 0 3.5"/>',
		'check'         => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
		'chevron-down'  => '<path d="m6 9 6 6 6-6"/>',
		'clock'         => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'close'         => '<path d="M6 6l12 12M18 6L6 18"/>',
		'external-link' => '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
		'heart'         => '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/>',
		'leaf'          => '<path d="M5 19C5 10 10 5 20 4c0 10-4 15-13 15z"/><path d="M5 19c2-5 5-8 9-10"/>',
		'mail'          => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
		'map-pin'       => '<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
		'menu'          => '<path d="M4 6h16M4 12h16M4 18h16"/>',
		'phone'         => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
		'search'        => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
		'star'          => '<path d="M12 3l2.6 5.6 6.1.7-4.5 4.1 1.3 6.1L12 16.4 6.5 19.5l1.3-6.1-4.5-4.1 6.1-.7z"/>',
		'users'         => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M18 14.5a6.5 6.5 0 0 1 3.5 5.5"/>',
	);
}

/**
 * Print the hidden sprite.
 */
function lk_child_print_sprite() {
	$symbols = '';
	foreach ( lk_child_icon_paths() as $name => $paths ) {
		$symbols .= '<symbol id="i-' . esc_attr( $name ) . '" viewBox="0 0 24 24">' . $paths . '</symbol>';
	}
	echo '<svg xmlns="http://www.w3.org/2000/svg" style="display:none" aria-hidden="true" focusable="false">' . $symbols . '</svg>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG paths defined above.
}
add_action( 'wp_body_open', 'lk_child_print_sprite', 1 );

/**
 * Markup of one sprite icon (decorative).
 *
 * @param string $name      Icon name.
 * @param string $css_class Extra class.
 * @return string
 */
function lk_child_icon( $name, $css_class = '' ) {
	return '<svg class="' . esc_attr( trim( 'icon ' . $css_class ) ) . '" aria-hidden="true" focusable="false"><use href="#i-' . esc_attr( $name ) . '"/></svg>';
}

/**
 * Brand mark (bowl with steam), colours for a light or a dark background.
 *
 * @param bool $dark True on the dark footer.
 * @return string
 */
function lk_child_brand_mark( $dark = false ) {
	$rim   = $dark ? '#F4EBDD' : '#2B1D16';
	$steam = $dark ? '#F2B33D' : '#2F5D3A';
	return '<svg viewBox="0 0 48 48" aria-hidden="true" focusable="false"><path d="M6 26h36a18 18 0 0 1-36 0z" fill="#B22D1B"/><path d="M4 26h40" stroke="' . esc_attr( $rim ) . '" stroke-width="3" stroke-linecap="round"/><path d="M17 8c-3 3 3 5 0 9M25 5c-3 3 3 5 0 9M33 8c-3 3 3 5 0 9" fill="none" stroke="' . esc_attr( $steam ) . '" stroke-width="2.4" stroke-linecap="round"/></svg>';
}
