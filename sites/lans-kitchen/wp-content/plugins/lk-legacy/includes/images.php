<?php
/**
 * DEFECT-1: heavy, unoptimised images (before state only).
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// DEFECT-1a: no native lazy-loading on images or iframes.
add_filter( 'wp_lazy_loading_enabled', '__return_false' );

// DEFECT-1b: no responsive srcset/sizes, browsers always download the full original.
add_filter( 'wp_img_tag_add_srcset_and_sizes_attr', '__return_false' );
add_filter( 'wp_calculate_image_srcset', '__return_false' );

// DEFECT-1c: no width/height attributes added to content images (layout shift).
add_filter( 'wp_img_tag_add_width_and_height_attr', '__return_false' );

// DEFECT-1d: 5000 px uploads are kept as they are (no "-scaled" copy).
add_filter( 'big_image_size_threshold', '__return_false' );

// DEFECT-1e: no intermediate sizes are generated on upload, so only the 3–5 MB original exists.
add_filter( 'intermediate_image_sizes_advanced', 'lk_legacy_no_image_sizes' );

/**
 * Drop every intermediate image size.
 *
 * @return array
 */
function lk_legacy_no_image_sizes() {
	return array();
}

// DEFECT-1f: never convert uploads to WebP (JPEG stays JPEG).
add_filter( 'image_editor_output_format', 'lk_legacy_no_webp' );

/**
 * Keep the original output format for every mime type.
 *
 * @return array
 */
function lk_legacy_no_webp() {
	return array();
}
