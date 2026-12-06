<?php
/**
 * Info shortcodes (QC-BACKEND BE-LK-01/02/04): the facts of Settings → Lan's Kitchen inside page content, so a
 * phone number, an address or the opening hours are never typed into a page again.
 *
 *   [lk_phone]                        (714) 555-0142            link="yes" → tel: link
 *   [lk_call class="btn"]…[/lk_call]  tel: link around any content (default content: the phone number)
 *   [lk_email]                        hello@example.com         link="yes" → mailto: link
 *   [lk_address]                      123 Demo Street, Westminster, CA 92683
 *                                     format="lines" (street<br>city, state ZIP), format="city" (Westminster, CA),
 *                                     name="yes" (restaurant name first)
 *   [lk_directions class="link-arrow"]…[/lk_directions]   directions link (new tab) around any content
 *   [lk_hours_text]                   Open Tuesday to Sunday, 11:00 AM to 9:00 PM    closed="yes" adds ". Closed Monday."
 *   [lk_last_seating]                 8:30 PM
 *   [lk_limit field="guests_min"]     10  (party_min, party_max, guests_min, guests_max, days_ahead)
 *   [lk_price_from]                   $24 (cheapest catering package per person)
 *
 * They work in the block editor (Shortcode block or paragraph), in Elementor Text Editor and Shortcode widgets and,
 * through the filter below, in Elementor HTML widgets.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'lk_core_register_info_shortcodes' );
add_filter( 'elementor/widget/render_content', 'lk_core_elementor_html_shortcodes', 10, 2 );

/**
 * Register the shortcodes.
 *
 * @return void
 */
function lk_core_register_info_shortcodes() {
	add_shortcode( 'lk_phone', 'lk_core_sc_phone' );
	add_shortcode( 'lk_call', 'lk_core_sc_call' );
	add_shortcode( 'lk_email', 'lk_core_sc_email' );
	add_shortcode( 'lk_address', 'lk_core_sc_address' );
	add_shortcode( 'lk_directions', 'lk_core_sc_directions' );
	add_shortcode( 'lk_hours_text', 'lk_core_sc_hours_text' );
	add_shortcode( 'lk_last_seating', 'lk_core_sc_last_seating' );
	add_shortcode( 'lk_limit', 'lk_core_sc_limit' );
	add_shortcode( 'lk_price_from', 'lk_core_sc_price_from' );
}

/**
 * Elementor's HTML widget prints its code as is; run our shortcodes in it too (only when it contains "[lk_").
 *
 * @param mixed $content Widget HTML.
 * @param mixed $widget  Widget instance.
 * @return mixed
 */
function lk_core_elementor_html_shortcodes( $content, $widget ) {
	if ( is_string( $content ) && str_contains( $content, '[lk_' ) && is_object( $widget ) && method_exists( $widget, 'get_name' ) && 'html' === $widget->get_name() ) {
		return do_shortcode( $content );
	}
	return $content;
}

/**
 * Shortcode attributes with defaults (non-array input → defaults).
 *
 * @param array        $defaults Defaults.
 * @param array|string $atts     Attributes.
 * @param string       $tag      Shortcode tag.
 * @return array
 */
function lk_core_sc_atts( $defaults, $atts, $tag ) {
	return shortcode_atts( $defaults, is_array( $atts ) ? $atts : array(), $tag );
}

/**
 * Space-separated CSS classes from an attribute.
 *
 * @param mixed $value Attribute.
 * @return string
 */
function lk_core_sc_classes( $value ) {
	if ( ! is_string( $value ) ) {
		return '';
	}
	return implode( ' ', array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', trim( $value ) ) ) ) );
}

/**
 * Opening <a> tag with an optional class attribute.
 *
 * @param string $url     URL.
 * @param string $classes Classes.
 * @param string $extra   Extra attributes (already safe).
 * @return string
 */
function lk_core_sc_link_open( $url, $classes, $extra = '' ) {
	return '<a' . ( '' !== $classes ? ' class="' . esc_attr( $classes ) . '"' : '' ) . ' href="' . esc_url( $url ) . '"' . $extra . '>';
}

/**
 * [lk_phone link="no"].
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function lk_core_sc_phone( $atts ) {
	$atts = lk_core_sc_atts( array( 'link' => 'no' ), $atts, 'lk_phone' );
	$biz  = lk_core_business();
	if ( 'yes' === $atts['link'] ) {
		return '<a href="' . esc_url( 'tel:' . $biz['phone_e164'] ) . '">' . esc_html( $biz['phone'] ) . '</a>';
	}
	return esc_html( $biz['phone'] );
}

/**
 * [lk_call class=""]content[/lk_call]: tel: link around the content (trusted page content, shortcodes inside run).
 *
 * @param array|string $atts    Attributes.
 * @param string|null  $content Enclosed content.
 * @return string
 */
function lk_core_sc_call( $atts, $content = null ) {
	$atts  = lk_core_sc_atts( array( 'class' => '' ), $atts, 'lk_call' );
	$biz   = lk_core_business();
	$inner = is_string( $content ) && '' !== trim( $content ) ? do_shortcode( $content ) : esc_html( $biz['phone'] );
	return lk_core_sc_link_open( 'tel:' . $biz['phone_e164'], lk_core_sc_classes( $atts['class'] ) ) . $inner . '</a>';
}

/**
 * [lk_email link="no"].
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function lk_core_sc_email( $atts ) {
	$atts  = lk_core_sc_atts( array( 'link' => 'no' ), $atts, 'lk_email' );
	$email = lk_core_business()['email'];
	if ( 'yes' === $atts['link'] ) {
		return '<a href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a>';
	}
	return esc_html( $email );
}

/**
 * [lk_address format="line|lines|city" name="no"].
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function lk_core_sc_address( $atts ) {
	$atts = lk_core_sc_atts(
		array(
			'format' => 'line',
			'name'   => 'no',
		),
		$atts,
		'lk_address'
	);
	$biz  = lk_core_business();
	$town = $biz['city'] . ', ' . $biz['region'];
	switch ( $atts['format'] ) {
		case 'city':
			$parts = array( $town );
			break;
		case 'lines':
			$parts = array( $biz['street'], $town . ' ' . $biz['postal'] );
			break;
		default:
			$parts = array( lk_core_address_line( $biz ) );
	}
	if ( 'yes' === $atts['name'] ) {
		array_unshift( $parts, $biz['name'] );
	}
	return implode( 'lines' === $atts['format'] ? '<br>' : ', ', array_map( 'esc_html', $parts ) );
}

/**
 * [lk_directions class="" newtab="yes"]content[/lk_directions].
 *
 * @param array|string $atts    Attributes.
 * @param string|null  $content Enclosed content.
 * @return string
 */
function lk_core_sc_directions( $atts, $content = null ) {
	$atts  = lk_core_sc_atts(
		array(
			'class'  => '',
			'newtab' => 'yes',
		),
		$atts,
		'lk_directions'
	);
	$inner = is_string( $content ) && '' !== trim( $content ) ? do_shortcode( $content ) : esc_html__( 'Get directions', 'lk' );
	$extra = 'yes' === $atts['newtab'] ? ' target="_blank" rel="noopener"' : '';
	return lk_core_sc_link_open( lk_core_business()['directions'], lk_core_sc_classes( $atts['class'] ), $extra ) . $inner . '</a>';
}

/**
 * [lk_hours_text closed="no"].
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function lk_core_sc_hours_text( $atts ) {
	$atts = lk_core_sc_atts( array( 'closed' => 'no' ), $atts, 'lk_hours_text' );
	return esc_html( lk_core_hours_text( 'yes' === $atts['closed'] ) );
}

/**
 * [lk_last_seating].
 *
 * @return string
 */
function lk_core_sc_last_seating() {
	return esc_html( lk_core_format_time( lk_core_opening_hours()['last_seating'] ) );
}

/**
 * [lk_limit field="guests_min"].
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function lk_core_sc_limit( $atts ) {
	$atts    = lk_core_sc_atts( array( 'field' => '' ), $atts, 'lk_limit' );
	$allowed = array( 'party_min', 'party_max', 'guests_min', 'guests_max', 'days_ahead' );
	if ( ! in_array( $atts['field'], $allowed, true ) ) {
		return '';
	}
	switch ( $atts['field'] ) {
		case 'party_min':
		case 'party_max':
			$value = lk_core_reservation_party_limits()[ substr( $atts['field'], 6 ) ];
			break;
		case 'guests_min':
		case 'guests_max':
			$value = lk_core_catering_guest_limits()[ substr( $atts['field'], 7 ) ];
			break;
		default:
			$value = lk_core_reservation_days_ahead();
	}
	return esc_html( number_format( (int) $value ) );
}

/**
 * [lk_price_from] "$24".
 *
 * @return string
 */
function lk_core_sc_price_from() {
	return esc_html( '$' . number_format( lk_core_catering_price_from() ) );
}
