<?php
/**
 * AFTER state, part 1 (PLAN T11): the 16 dishes of seed/data/menu.json as lk_dish posts in four lk_course terms.
 *
 * Run inside WordPress (seed/seed-after.sh does this):
 *   bash scripts/wp.sh lans-kitchen eval-file sites/lans-kitchen/seed/lib/seed-dishes.php
 *
 * Idempotent: dishes are found by the post meta lk_seed_key ("dish-<key>"), terms by slug; a field is only written
 * when it differs. The featured image is attached when the optimized WebP (T15, lk_seed_key "after-img-<name>")
 * is already in the Media Library. Every dish is authored by the fictional editor lan.nguyen. Nothing is deleted.
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! post_type_exists( 'lk_dish' ) || ! taxonomy_exists( 'lk_course' ) ) {
	WP_CLI::error( 'lk_dish / lk_course are not registered: activate the lk-core plugin first.' );
}

$lk_menu = json_decode( (string) file_get_contents( dirname( __DIR__ ) . '/data/menu.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
if ( ! is_array( $lk_menu ) || empty( $lk_menu['dishes'] ) ) {
	WP_CLI::error( 'Cannot read seed/data/menu.json' );
}
$lk_author = get_user_by( 'login', 'lan.nguyen' );
if ( ! $lk_author ) {
	WP_CLI::error( 'User lan.nguyen is missing, run seed/setup.sh first.' );
}

/**
 * Find a post by its seed key.
 *
 * @param string $post_type Post type.
 * @param string $key       Seed key.
 * @return int
 */
function lk_seed_dishes_find( $post_type, $key ) {
	$ids = get_posts(
		array(
			'post_type'        => $post_type,
			'post_status'      => 'any',
			'meta_key'         => 'lk_seed_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'       => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			'numberposts'      => 1,
			'fields'           => 'ids',
			'suppress_filters' => true,
		)
	);
	return $ids ? (int) $ids[0] : 0;
}

$lk_changed = 0;

// 1) Courses.
$lk_terms = array();
foreach ( $lk_menu['courses'] as $lk_course ) {
	$lk_term = get_term_by( 'slug', $lk_course['slug'], 'lk_course' );
	$lk_note = isset( $lk_course['note'] ) ? (string) $lk_course['note'] : '';
	if ( ! $lk_term ) {
		$lk_new = wp_insert_term(
			$lk_course['name'],
			'lk_course',
			array(
				'slug'        => $lk_course['slug'],
				'description' => $lk_note,
			)
		);
		if ( is_wp_error( $lk_new ) ) {
			WP_CLI::error( $lk_course['slug'] . ': ' . $lk_new->get_error_message() );
		}
		$lk_term_id = (int) $lk_new['term_id'];
		WP_CLI::log( "• course {$lk_course['slug']} created" );
		++$lk_changed;
	} else {
		$lk_term_id = (int) $lk_term->term_id;
		if ( $lk_term->name !== $lk_course['name'] || $lk_term->description !== $lk_note ) {
			wp_update_term(
				$lk_term_id,
				'lk_course',
				array(
					'name'        => $lk_course['name'],
					'description' => $lk_note,
				)
			);
			++$lk_changed;
		}
	}
	if ( (string) get_term_meta( $lk_term_id, 'lk_order', true ) !== (string) $lk_course['order'] ) {
		update_term_meta( $lk_term_id, 'lk_order', (int) $lk_course['order'] );
	}
	$lk_terms[ $lk_course['slug'] ] = $lk_term_id;
}

// 2) Dishes.
foreach ( $lk_menu['dishes'] as $lk_pos => $lk_dish ) {
	$lk_key  = 'dish-' . $lk_dish['key'];
	$lk_id   = lk_seed_dishes_find( 'lk_dish', $lk_key );
	$lk_post = array(
		'post_type'      => 'lk_dish',
		'post_status'    => 'publish',
		'post_title'     => $lk_dish['name_en'],
		'post_name'      => $lk_dish['key'],
		'post_content'   => $lk_dish['description'],
		'post_excerpt'   => isset( $lk_dish['short'] ) ? $lk_dish['short'] : '',
		'post_author'    => (int) $lk_author->ID,
		'menu_order'     => ( $lk_pos + 1 ) * 10,
		'comment_status' => 'closed',
		'ping_status'    => 'closed',
	);
	if ( ! $lk_id ) {
		$lk_id = wp_insert_post( wp_slash( $lk_post ), true );
		if ( is_wp_error( $lk_id ) ) {
			WP_CLI::error( $lk_dish['key'] . ': ' . $lk_id->get_error_message() );
		}
		update_post_meta( $lk_id, 'lk_seed_key', $lk_key );
		WP_CLI::log( "• dish {$lk_dish['key']} created (#$lk_id)" );
		++$lk_changed;
	} else {
		$lk_cur  = get_post( $lk_id );
		$lk_diff = false;
		foreach ( array( 'post_status', 'post_title', 'post_name', 'post_content', 'post_excerpt', 'menu_order' ) as $lk_field ) {
			if ( (string) $lk_cur->$lk_field !== (string) $lk_post[ $lk_field ] ) {
				$lk_diff = true;
			}
		}
		if ( $lk_diff || (int) $lk_cur->post_author !== (int) $lk_author->ID ) {
			wp_update_post( wp_slash( array_merge( $lk_post, array( 'ID' => $lk_id ) ) ) );
			WP_CLI::log( "• dish {$lk_dish['key']} updated" );
			++$lk_changed;
		}
	}

	$lk_meta = array(
		'lk_price'    => lk_core_sanitize_price( $lk_dish['price'] ),
		'lk_name_vi'  => $lk_dish['name_vi'],
		'lk_dietary'  => lk_core_sanitize_dietary( $lk_dish['dietary'] ),
		'lk_featured' => ! empty( $lk_dish['featured'] ),
	);
	foreach ( $lk_meta as $lk_mkey => $lk_value ) {
		$lk_have = get_post_meta( $lk_id, $lk_mkey, true );
		if ( 'lk_price' === $lk_mkey ) {
			$lk_same = '' !== $lk_have && number_format( (float) $lk_have, 2, '.', '' ) === number_format( $lk_value, 2, '.', '' );
		} elseif ( is_bool( $lk_value ) ) {
			$lk_same = (string) $lk_have === ( $lk_value ? '1' : '' );
		} else {
			$lk_same = (string) $lk_have === (string) $lk_value;
		}
		if ( ! $lk_same ) {
			update_post_meta( $lk_id, $lk_mkey, $lk_value );
			++$lk_changed;
		}
	}

	$lk_course_id = $lk_terms[ $lk_dish['course'] ];
	$lk_have      = wp_get_object_terms( $lk_id, 'lk_course', array( 'fields' => 'ids' ) );
	if ( is_wp_error( $lk_have ) || array( $lk_course_id ) !== array_map( 'intval', $lk_have ) ) {
		wp_set_object_terms( $lk_id, array( $lk_course_id ), 'lk_course' );
		++$lk_changed;
	}

	if ( '' !== $lk_dish['image'] ) {
		$lk_img = lk_seed_dishes_find( 'attachment', 'after-img-' . pathinfo( $lk_dish['image'], PATHINFO_FILENAME ) );
		if ( $lk_img && (int) get_post_thumbnail_id( $lk_id ) !== $lk_img ) {
			set_post_thumbnail( $lk_id, $lk_img );
			++$lk_changed;
		}
	}
}

// 3) Summary per course.
$lk_counts = array();
foreach ( $lk_terms as $lk_slug => $lk_term_id ) {
	$lk_counts[] = $lk_slug . ' ' . count(
		get_posts(
			array(
				'post_type'   => 'lk_dish',
				'post_status' => 'publish',
				'numberposts' => -1,
				'fields'      => 'ids',
				'tax_query'   => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					array(
						'taxonomy' => 'lk_course',
						'terms'    => $lk_term_id,
					),
				),
			)
		)
	);
}
WP_CLI::success( sprintf( 'Dishes ready (%d changes): %s', $lk_changed, implode( ', ', $lk_counts ) ) );
