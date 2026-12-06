<?php
/**
 * Regenerate the Elementor CSS files of the active Kit and of every page built with Elementor (PLAN T09).
 * Each file is rebuilt and overwritten in place; no cache is flushed and nothing is deleted.
 * Run through WP-CLI (from the project root):
 *   bash scripts/wp.sh lans-kitchen eval-file sites/lans-kitchen/seed/lib/elementor-regenerate-css.php --user=<admin>
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Elementor\Plugin' ) || ! class_exists( '\Elementor\Core\Files\CSS\Post' ) ) {
	WP_CLI::log( '• Elementor not active, CSS regeneration skipped' );
	return;
}

$lk_ids = get_posts(
	array(
		'post_type'      => 'any',
		'post_status'    => array( 'publish', 'private', 'draft' ),
		'posts_per_page' => 200,
		'fields'         => 'ids',
		'meta_key'       => '_elementor_edit_mode', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		'meta_value'     => 'builder', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
	)
);

$lk_kit = (int) get_option( 'elementor_active_kit' );
if ( $lk_kit && ! in_array( $lk_kit, $lk_ids, true ) ) {
	$lk_ids[] = $lk_kit;
}

$lk_done = 0;
foreach ( $lk_ids as $lk_id ) {
	$lk_css = \Elementor\Core\Files\CSS\Post::create( (int) $lk_id );
	$lk_css->update();
	++$lk_done;
}

WP_CLI::success( sprintf( 'Elementor CSS regenerated for %d documents (Elementor %s).', $lk_done, ELEMENTOR_VERSION ) );
