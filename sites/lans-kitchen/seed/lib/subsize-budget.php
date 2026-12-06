<?php
/**
 * Keep every WebP sub-size of the AFTER images within the 150 KB budget (PLAN T15 / S4-AC11, QC r1 BUG-008).
 *
 * WordPress writes the srcset sub-sizes (768, 1024, 1536 px…) of the imported 1600 px WebP files with the image
 * editor's default quality, so a detailed photo can come out bigger than the budget (lk-dining-room-1536x1024.webp
 * was 157 338 B). For each attachment with an lk_seed_key "after-img-*", every sub-size file over the budget is
 * encoded again from the attachment's own file at a lower quality (82 → 50, first that fits) and written IN PLACE
 * (same name, same pixel size, so srcset and post content do not change); the filesize in the metadata is updated.
 * Files within the budget are not touched, so a second run changes nothing. Nothing is deleted.
 *
 * Run (seed/perf.sh does this):
 *   bash scripts/wp.sh lans-kitchen eval-file sites/lans-kitchen/seed/lib/subsize-budget.php
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once ABSPATH . 'wp-admin/includes/image.php';

$lk_budget = 150 * 1024;
$lk_ids    = get_posts(
	array(
		'post_type'        => 'attachment',
		'post_status'      => 'inherit',
		'post_mime_type'   => 'image/webp',
		'numberposts'      => 50,
		'fields'           => 'ids',
		'suppress_filters' => true,
		'meta_query'       => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			array(
				'key'     => 'lk_seed_key',
				'value'   => 'after-img-',
				'compare' => 'LIKE',
			),
		),
	)
);

$lk_fixed = 0;
$lk_seen  = 0;
foreach ( $lk_ids as $lk_id ) {
	$lk_file = get_attached_file( (int) $lk_id );
	$lk_meta = wp_get_attachment_metadata( (int) $lk_id );
	if ( ! $lk_file || ! is_readable( $lk_file ) || ! is_array( $lk_meta ) || empty( $lk_meta['sizes'] ) ) {
		continue;
	}
	$lk_dir     = dirname( $lk_file );
	$lk_changed = false;
	foreach ( $lk_meta['sizes'] as $lk_size => $lk_info ) {
		$lk_path = $lk_dir . '/' . $lk_info['file'];
		if ( ! is_file( $lk_path ) ) {
			continue;
		}
		++$lk_seen;
		$lk_bytes = (int) filesize( $lk_path );
		if ( $lk_bytes <= $lk_budget ) {
			continue;
		}
		$lk_done = false;
		foreach ( array( 82, 78, 74, 70, 66, 62, 58, 54, 50 ) as $lk_q ) {
			$lk_editor = wp_get_image_editor( $lk_file );
			if ( is_wp_error( $lk_editor ) ) {
				WP_CLI::error( "#$lk_id: " . $lk_editor->get_error_message() );
			}
			$lk_resized = $lk_editor->resize( (int) $lk_info['width'], (int) $lk_info['height'], false );
			if ( is_wp_error( $lk_resized ) ) {
				WP_CLI::error( "#$lk_id $lk_size: " . $lk_resized->get_error_message() );
			}
			// After resize(): WordPress resets the quality to its default for the new dimensions while resizing.
			$lk_editor->set_quality( $lk_q );
			// Fixed scratch name in the system temp folder, overwritten by every attempt.
			$lk_saved = $lk_editor->save( trailingslashit( get_temp_dir() ) . 'lk-subsize-' . (int) $lk_id . '.webp', 'image/webp' );
			if ( is_wp_error( $lk_saved ) ) {
				WP_CLI::error( "#$lk_id $lk_size: " . $lk_saved->get_error_message() );
			}
			$lk_new_bytes = (int) filesize( $lk_saved['path'] );
			if ( $lk_new_bytes <= $lk_budget ) {
				// Overwrite in place (same name and pixel size).
				rename( $lk_saved['path'], $lk_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename
				$lk_meta['sizes'][ $lk_size ]['filesize'] = $lk_new_bytes;
				WP_CLI::log( sprintf( '• %s: %d B → %d B (q%d)', $lk_info['file'], $lk_bytes, $lk_new_bytes, $lk_q ) );
				$lk_done    = true;
				$lk_changed = true;
				++$lk_fixed;
				break;
			}
		}
		if ( ! $lk_done ) {
			WP_CLI::warning( "{$lk_info['file']} is still over the budget at quality 50." );
		}
	}
	if ( $lk_changed ) {
		wp_update_attachment_metadata( (int) $lk_id, $lk_meta );
	}
}

WP_CLI::success( sprintf( 'WebP sub-sizes within %d KB: %d files checked, %d re-encoded.', $lk_budget / 1024, $lk_seen, $lk_fixed ) );
