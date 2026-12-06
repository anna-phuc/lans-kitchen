<?php
/**
 * Media defaults of the "after" state (T15, spec step C4).
 *
 * The defect simulator (lk-legacy) switched off lazy-loading, srcset and sub-sizes; lk-core does not touch those
 * WordPress defaults, so with lk-legacy off they are back. Here only: sub-sizes generated from a JPEG upload are
 * written as WebP (smaller files, same srcset).
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'image_editor_output_format', 'lk_core_webp_output_format' );

/**
 * Write JPEG sub-sizes as WebP.
 *
 * @param array $formats Map of source MIME type => output MIME type.
 * @return array
 */
function lk_core_webp_output_format( $formats ) {
	if ( ! is_array( $formats ) ) {
		$formats = array();
	}
	if ( wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
		$formats['image/jpeg'] = 'image/webp';
	}
	return $formats;
}

add_filter( 'wp_editor_set_quality', 'lk_core_webp_quality', 10, 2 );

/**
 * WebP sub-sizes at quality 82 instead of WordPress' 86: same look, about 15 % smaller, so the srcset files stay within
 * the 150 KB budget (QC r1 BUG-008; seed/lib/subsize-budget.php re-encodes the files made before this filter).
 *
 * @param int    $quality   Quality 1–100.
 * @param string $mime_type Output MIME type.
 * @return int
 */
function lk_core_webp_quality( $quality, $mime_type = '' ) {
	if ( 'image/webp' === $mime_type ) {
		return min( (int) $quality, 82 );
	}
	return (int) $quality;
}
