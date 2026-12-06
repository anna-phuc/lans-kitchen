<?php
/**
 * DEFECT-2: missing meta description and Open Graph tags, bare title (before state only).
 *
 * The old site had two SEO plugins fighting each other and a theme override that removed their tags.
 * Simulated with an output buffer on front-end HTML pages, so both plugins can stay active.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'template_redirect', 'lk_legacy_start_head_buffer', 0 );

/**
 * Start buffering front-end HTML responses.
 */
function lk_legacy_start_head_buffer() {
	if ( is_admin() || is_feed() || is_robots() || is_embed() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	ob_start( 'lk_legacy_filter_html' );
}

/**
 * Strip SEO tags and lazy-loading attributes from the final HTML.
 *
 * @param string $html Full page HTML.
 * @return string
 */
function lk_legacy_filter_html( $html ) {
	if ( ! is_string( $html ) || false === stripos( $html, '<head' ) ) {
		return $html;
	}

	$rules = array(
		// DEFECT-2a: no meta description at all (both SEO plugins print one; the old theme removed them).
		'#<meta\s+name=["\']description["\'][^>]*>\s*#i'                              => '',
		// DEFECT-2b: no Open Graph / Twitter card tags, so shared links have no title, text or image.
		'#<meta\s+(?:property|name)=["\'](?:og|article|twitter):[^"\']*["\'][^>]*>\s*#i' => '',
		// DEFECT-2c: every page has the same bare title "Lans Kitchen" (no apostrophe, no page name).
		'#<title>[^<]*</title>#i'                                                     => '<title>Lans Kitchen</title>',
		// DEFECT-1g: some plugins add their own loading="lazy"; the old site had none anywhere.
		'#\sloading=["\']lazy["\']#i'                                                  => '',
	);
	$out   = preg_replace( array_keys( $rules ), array_values( $rules ), $html );
	if ( ! is_string( $out ) ) {
		return $html;
	}

	// DEFECT-1h: the old page-builder export printed images without width/height everywhere (widgets and
	// sliders too, not only post content), so the page jumps while the 3–5 MB originals arrive (CLS).
	$out2 = preg_replace_callback( '#<img\b[^>]*>#i', 'lk_legacy_strip_img_dimensions', $out );

	return is_string( $out2 ) ? $out2 : $out;
}

/**
 * Remove width and height attributes from one <img> tag.
 *
 * @param array $m Regex match, $m[0] is the tag.
 * @return string
 */
function lk_legacy_strip_img_dimensions( $m ) {
	$tag = preg_replace( '#\s(?:width|height)=["\']?\d+["\']?#i', '', $m[0] );

	return is_string( $tag ) ? $tag : $m[0];
}
