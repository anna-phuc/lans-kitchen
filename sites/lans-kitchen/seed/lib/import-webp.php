<?php
/**
 * Import the optimized WebP images into the Media Library (PLAN T15). Run by seed/import-optimized.sh:
 *   bash scripts/wp.sh lans-kitchen eval-file sites/lans-kitchen/seed/lib/import-webp.php
 *
 * One attachment per row of seed/data/images-after.tsv (size given in the "import" column), lk_seed_key
 * "after-img-<name>", English alt text, author lan.nguyen. WordPress creates the srcset sub-sizes (lk-legacy must
 * be off). The Home hero gets the meta lk_lcp = 1 (the child theme gives it fetchpriority="high", no lazy-load).
 * Idempotent; the heavy BEFORE originals stay in seed/originals/ and in the Media Library. Nothing is deleted.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( function_exists( 'lk_legacy_no_image_sizes' ) ) {
	WP_CLI::error( 'lk-legacy is active (no sub-sizes, no srcset). Deactivate it first (seed/seed-after.sh does).' );
}
$lk_author = get_user_by( 'login', 'lan.nguyen' );
if ( ! $lk_author ) {
	WP_CLI::error( 'User lan.nguyen is missing, run seed/setup.sh first.' );
}

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$lk_seed  = dirname( __DIR__ );
$lk_rows  = file( $lk_seed . '/data/images-after.tsv', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES );
$lk_new   = 0;
$lk_total = 0;
foreach ( $lk_rows as $lk_line ) {
	if ( '#' === $lk_line[0] ) {
		continue;
	}
	list( $lk_name, $lk_size, $lk_alt ) = array_pad( explode( "\t", $lk_line ), 3, '' );
	$lk_alt = '-' === $lk_alt ? '' : $lk_alt;
	$lk_key = 'after-img-' . $lk_name;
	$lk_ids = get_posts(
		array(
			'post_type'        => 'attachment',
			'post_status'      => 'inherit',
			'meta_key'         => 'lk_seed_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'       => $lk_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			'numberposts'      => 1,
			'fields'           => 'ids',
			'suppress_filters' => true,
		)
	);
	$lk_id  = $lk_ids ? (int) $lk_ids[0] : 0;
	if ( ! $lk_id ) {
		$lk_src = "$lk_seed/images/$lk_name-$lk_size.webp";
		if ( ! is_readable( $lk_src ) ) {
			WP_CLI::error( "Missing seed/images/$lk_name-$lk_size.webp, run seed/build-optimized.sh first." );
		}
		$lk_tmp = wp_tempnam( basename( $lk_src ) );
		copy( $lk_src, $lk_tmp );
		$lk_id = media_handle_sideload(
			array(
				'name'     => "lk-$lk_name.webp",
				'tmp_name' => $lk_tmp,
			),
			0,
			ucfirst( str_replace( '-', ' ', $lk_name ) ),
			array( 'post_author' => (int) $lk_author->ID )
		);
		if ( is_wp_error( $lk_id ) ) {
			WP_CLI::error( $lk_name . ': ' . $lk_id->get_error_message() );
		}
		update_post_meta( $lk_id, 'lk_seed_key', $lk_key );
		WP_CLI::log( "• media $lk_name-$lk_size.webp imported (#$lk_id)" );
		++$lk_new;
	}
	if ( get_post_meta( $lk_id, '_wp_attachment_image_alt', true ) !== $lk_alt ) {
		update_post_meta( $lk_id, '_wp_attachment_image_alt', $lk_alt );
	}
	if ( 'hero-family-table' === $lk_name && '1' !== get_post_meta( $lk_id, 'lk_lcp', true ) ) {
		update_post_meta( $lk_id, 'lk_lcp', '1' );
	}
	++$lk_total;
}
WP_CLI::success( sprintf( 'Optimized images in Media: %d (%d new)', $lk_total, $lk_new ) );
