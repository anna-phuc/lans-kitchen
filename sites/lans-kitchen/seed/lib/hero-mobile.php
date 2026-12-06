<?php
/**
 * PLAN T23: phone crops of the Home hero image (LCP). Below 768 px the hero is shown 3:2 (object-fit: cover), but the
 * 4:5 file (768×960, 87 KB) was downloaded. This script adds two centre-cropped 3:2 WebP sub-sizes to the hero
 * attachment (meta lk_lcp = 1): `lk-hero-3x2` 720×480 and `lk-hero-3x2-sm` 480×320, made from the attachment's own
 * full-size file. lk-child serves them through <picture> on phones and preloads the matching file.
 * The 3:2 crops have another aspect ratio than the original, so WordPress keeps them out of the normal srcset.
 * Run by seed/perf.sh:  wp eval-file sites/lans-kitchen/seed/lib/hero-mobile.php
 * Idempotent: only missing sizes are written; existing files and sizes are never removed.
 *
 * @package lk
 */

defined( 'ABSPATH' ) || exit;

$lk_hero_ids = get_posts(
	array(
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'meta_key'       => 'lk_lcp', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One-off seed query.
		'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Same.
	)
);
if ( ! $lk_hero_ids ) {
	WP_CLI::error( 'No hero attachment (meta lk_lcp = 1). Run seed/import-optimized.sh first.' );
}
$lk_hero_id   = (int) $lk_hero_ids[0];
$lk_hero_meta = wp_get_attachment_metadata( $lk_hero_id );
$lk_hero_file = get_attached_file( $lk_hero_id );
if ( ! is_array( $lk_hero_meta ) || ! $lk_hero_file || ! is_readable( $lk_hero_file ) ) {
	WP_CLI::error( 'Hero attachment #' . $lk_hero_id . ' has no readable file.' );
}

$lk_hero_sizes = array(
	'lk-hero-3x2'    => array(
		'width'  => 720,
		'height' => 480,
		'crop'   => true,
	),
	'lk-hero-3x2-sm' => array(
		'width'  => 480,
		'height' => 320,
		'crop'   => true,
	),
);
$lk_hero_missing = array();
foreach ( $lk_hero_sizes as $lk_size => $lk_spec ) {
	$lk_have = isset( $lk_hero_meta['sizes'][ $lk_size ]['file'] )
		&& is_file( trailingslashit( dirname( $lk_hero_file ) ) . $lk_hero_meta['sizes'][ $lk_size ]['file'] );
	if ( ! $lk_have ) {
		$lk_hero_missing[ $lk_size ] = $lk_spec;
	}
}
if ( ! $lk_hero_missing ) {
	WP_CLI::log( 'hero phone crops: present (#' . $lk_hero_id . ')' );
	return;
}

$lk_editor = wp_get_image_editor( $lk_hero_file );
if ( is_wp_error( $lk_editor ) ) {
	WP_CLI::error( 'Image editor: ' . $lk_editor->get_error_message() );
}
$lk_editor->set_quality( 80 );
$lk_made = $lk_editor->multi_resize( $lk_hero_missing );
if ( ! $lk_made ) {
	WP_CLI::error( 'Could not create the hero crops.' );
}
if ( ! isset( $lk_hero_meta['sizes'] ) || ! is_array( $lk_hero_meta['sizes'] ) ) {
	$lk_hero_meta['sizes'] = array();
}
foreach ( $lk_made as $lk_size => $lk_info ) {
	$lk_hero_meta['sizes'][ $lk_size ] = $lk_info;
	WP_CLI::log( sprintf( '• hero #%d: %s %s (%dx%d, %d B)', $lk_hero_id, $lk_size, $lk_info['file'], $lk_info['width'], $lk_info['height'], isset( $lk_info['filesize'] ) ? (int) $lk_info['filesize'] : 0 ) );
}
wp_update_attachment_metadata( $lk_hero_id, $lk_hero_meta );
