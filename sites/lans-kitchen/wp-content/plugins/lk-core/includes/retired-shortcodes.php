<?php
/**
 * Retired slider shortcodes (PLAN T10).
 *
 * MetaSlider and Smart Slider 3 are deactivated during the plugin cleanup. Until the Home page is rebuilt
 * with a static hero (T14), its old content still holds their shortcodes; without the plugins WordPress
 * would print them as raw text. These fallbacks render nothing instead. They are only registered when the
 * original plugin is not active, so the "before" state (sliders on) is unchanged.
 * Same for [lk_legacy_reservation] (lk-legacy off in the after state: a phone line is shown if old content still holds
 * it; since T18 /reservations/ uses [lk_reservation_form]). [lk_newsletter_form] is registered by form-newsletter.php
 * since T19, so the empty fallback below is skipped for it (shortcode_exists).
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'lk_core_register_retired_shortcodes', 99 );

/**
 * Register empty fallbacks for slider shortcodes whose plugin is switched off.
 */
function lk_core_register_retired_shortcodes() {
	/**
	 * Filter the slider shortcodes that render nothing once their plugin is off.
	 *
	 * @param string[] $tags Shortcode tags.
	 */
	$tags = (array) apply_filters( 'lk_core_retired_shortcodes', array( 'metaslider', 'ml-slider', 'smartslider3', 'lk_legacy_reservation', 'lk_newsletter_form' ) );
	foreach ( $tags as $tag ) {
		if ( is_string( $tag ) && '' !== $tag && ! shortcode_exists( $tag ) ) {
			add_shortcode( $tag, 'lk_core_retired_shortcode' );
		}
	}
}

/**
 * Output of a retired shortcode: nothing (or a phone line instead of the old reservation form).
 *
 * @param array|string $atts    Unused.
 * @param string       $content Unused.
 * @param string       $tag     Shortcode tag.
 * @return string
 */
function lk_core_retired_shortcode( $atts = array(), $content = '', $tag = '' ) {
	unset( $atts, $content );
	if ( 'lk_legacy_reservation' === $tag && function_exists( 'lk_core_business' ) ) {
		$biz = lk_core_business();
		return '<p>' . esc_html__( 'To book a table, please call us:', 'lk' ) . ' <a href="' . esc_url( 'tel:' . $biz['phone_e164'] ) . '">' . esc_html( $biz['phone'] ) . '</a></p>';
	}
	return '';
}
